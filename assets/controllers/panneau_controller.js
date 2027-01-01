import { Controller } from '@hotwired/stimulus';
import * as Turbo from '@hotwired/turbo';

/*
 * Panneau d'une ligne (RG-79 à RG-82) et d'un import (RG-130, RG-137, RG-138) : un <dialog> modal natif qui contient un <turbo-frame id="panneau">.
 * Le contenu vient du serveur. Ce contrôleur ouvre et ferme le panneau et tient l'adresse :
 * - à l'ouverture depuis la liste, l'adresse du panneau est poussée dans l'historique (history.pushState, sans clé « turbo » : Turbo ne
 *   revisite rien et la liste, avec son tri, sa recherche, son défilement et son message, reste telle quelle) ; la clé de cette entrée
 *   est gardée en sessionStorage, ce qui dit plus tard que la liste la précède ;
 * - « Fermer », Échap et un clic hors du panneau reviennent à l'entrée précédente (history.back) si elle a été poussée, sinon l'adresse
 *   est remplacée par celle de la liste ; « Précédent » ferme le panneau. Tant que le panneau est ouvert, Turbo n'écoute plus « popstate » :
 *   il rechargerait la liste en revenant à son entrée, et le message d'action de la liste (RG-78, RG-79) serait perdu.
 * - exclusion et réintégration d'une opération (RG-93, RG-94) : le formulaire de la colonne « Calcul » (data-panneau-ecriture) remplace la page
 *   par le panneau à jour ; la sélection clavier va sur le bouton marqué data-panneau-focus, et une panne ou une erreur interne de l'envoi
 *   affiche son message dans le panneau resté ouvert.
 *   Turbo fait défiler la page en haut : la position de la liste (sessionStorage) est rétablie à l'arrivée.
 * - le message d'action est recopié, après l'ouverture, dans une région d'annonce vide (une région insérée remplie n'est pas lue).
 * Sans <dialog> ou sans JavaScript, l'attribut data-secours laisse le panneau affiché comme une page (RG-82).
 * Le contrôleur sert les deux pages : l'adresse d'un panneau (expression régulière, un groupe pour l'identifiant) vient de la valeur
 * data-panneau-adresse-value, et le lien à refocaliser à la fermeture porte le même identifiant dans data-panneau-id.
 * Un panneau ouvert depuis le message des lignes à corriger (RG-248) rend la sélection au nom dans ce message ; la ligne cliquée est retenue en
 * sessionStorage, qui survit au remplacement de la page par une écriture du panneau.
 */
const MESSAGE = '#lignes-a-corriger';
const CLE_MESSAGE = 'panneau-message';

const CLE_POUSSE = 'panneau-pousse';
const CLE_DEFILEMENT = 'panneau-defilement';

// Stockage refusé par le navigateur : les valeurs sont gardées en mémoire le temps de la page, et le panneau s'ouvre et se ferme comme d'habitude.
const secours = new Map();

// Une valeur « null » oublie la clé.
function retenir(cle, valeur) {
    try {
        if (null === valeur) {
            sessionStorage.removeItem(cle);
        } else {
            sessionStorage.setItem(cle, valeur);
        }
    } catch {
        if (null === valeur) {
            secours.delete(cle);
        } else {
            secours.set(cle, valeur);
        }
    }
}

function retenu(cle) {
    try {
        return sessionStorage.getItem(cle);
    } catch {
        return secours.get(cle) ?? null;
    }
}

// Turbo n'écoute plus « popstate » (voir plus haut) : l'état doit survivre à un remplacement de page, donc le contrôleur.
let historiqueArrete = false;

const sansModificateur = (event) => event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

export default class extends Controller {
    static values = {
        adresse: String,
        ouvert: Boolean,
        injoignable: String,
        erreur: String,
        injoignableEcriture: String,
        erreurEcriture: String,
    };

    static targets = ['message', 'fermer', 'annonce'];

    #ecouteurs = [];
    #adresse = null;
    #id = null;
    #aPousser = false;
    // Panneau ouvert du point de vue du contrôleur : il reste vrai tant que la fermeture n'est pas terminée, même si le <dialog> s'est déjà fermé.
    #ouvert = false;
    #retourEnAttente = false;

    connect() {
        this.#ecouter(document, 'click', (event) => this.#clic(event));
        // Réponse sans le cadre du panneau (ligne supprimée, page d'une boîte ouverte par la page de secours) : elle est affichée telle quelle.
        this.#ecouter(document, 'turbo:frame-missing', (event) => this.#cadreAbsent(event));
        // Sans <dialog> pris en charge : le panneau reste la page de secours (RG-82), le lien « Fermer » est un lien.
        if (!this.#priseEnCharge()) {
            return;
        }

        this.#ecouter(document, 'submit', (event) => this.#envoiEnCours(event), true);
        this.#ecouter(document, 'turbo:frame-render', (event) => this.#cadreRendu(event));
        this.#ecouter(document, 'turbo:before-fetch-response', (event) => this.#reponseRecue(event));
        this.#ecouter(document, 'turbo:fetch-request-error', (event) => this.#requeteEnErreur(event));
        this.#ecouter(document, 'turbo:before-cache', () => this.#fermerSansHistorique());
        this.#ecouter(window, 'pagehide', () => this.#fermerSansHistorique());
        this.#ecouter(window, 'popstate', (event) => this.#retourArriere(event));
        // Chrome ne rend « cancel » annulable qu'après une action de l'utilisateur sur la page (Échap juste après un rechargement) :
        // le <dialog> se ferme alors seul. « close » rattrape tous les cas.
        this.#ecouter(this.element, 'cancel', (event) => this.#demandeDeFermeture(event));
        this.#ecouter(this.element, 'close', () => this.#demandeDeFermeture());
        this.#ecouter(this.fermerTarget, 'click', (event) => this.#demandeDeFermeture(event));

        if (!this.#cadre) {
            this.#recreerLeCadre();
        }

        // Le panneau est servi ouvert (rechargement, favori) : le drapeau d'une ouverture précédente se garde, il dit si la liste précède.
        this.element.removeAttribute('data-secours');
        if (this.ouvertValue) {
            this.#id = this.#adresseDuPanneau.exec(window.location.pathname)?.[1] ?? null;
            this.#ouvrirLeDialogue();
            this.#donnerLaSelection();
            this.#restaurerLeDefilement();
            this.#annoncer();
        } else {
            // Page sans panneau ouvert (liste, ou liste qui remplace la page ouverte, RG-37) : Turbo doit de nouveau écouter « popstate ».
            this.#reprendreLHistorique();
            retenir(CLE_POUSSE, null);
            retenir(CLE_MESSAGE, null);
            // Ligne supprimée entre-temps (RG-37) : la position retenue pour un panneau qui ne s'ouvre pas est périmée.
            retenir(CLE_DEFILEMENT, null);
        }
    }

    disconnect() {
        for (const [cible, type, fonction, capture] of this.#ecouteurs) {
            cible.removeEventListener(type, fonction, capture);
        }
        this.#ecouteurs = [];
    }

    #ecouter(cible, type, fonction, capture = false) {
        cible.addEventListener(type, fonction, capture);
        this.#ecouteurs.push([cible, type, fonction, capture]);
    }

    // Le panneau ouvert, Turbo ne doit plus voir « popstate » (voir plus haut).
    #ouvrirLeDialogue() {
        this.element.showModal();
        this.#ouvert = true;
        if (!historiqueArrete) {
            Turbo.session.history.stop();
            historiqueArrete = true;
        }
    }

    #reprendreLHistorique() {
        if (historiqueArrete && this.#historiqueArretable()) {
            historiqueArrete = false;
            Turbo.session.history.start();
        }
    }

    // Une version de Turbo sans ces deux méthodes (API interne) ne permet pas de garder la liste : le panneau reste alors la page de secours (RG-82).
    #historiqueArretable() {
        const historique = Turbo.session?.history;

        return typeof historique?.stop === 'function' && typeof historique?.start === 'function';
    }

    #priseEnCharge() {
        return typeof HTMLDialogElement !== 'undefined' && typeof this.element.showModal === 'function' && this.#historiqueArretable();
    }

    get #adresseDuPanneau() {
        return new RegExp(this.adresseValue);
    }

    get #cadre() {
        return this.element.querySelector('turbo-frame#panneau');
    }

    #deLeCadre(element) {
        return element instanceof Element && element.id === 'panneau' && this.element.contains(element);
    }

    // RG-79 : un clic sur le nom de l'instrument charge le cadre avec le tri et la recherche courants de la liste.
    #clic(event) {
        const lien = event.target instanceof Element ? event.target.closest('a[data-panneau-lien]') : null;
        if (!lien || !sansModificateur(event) || this.element.open) {
            return;
        }
        event.preventDefault();
        const url = new URL(lien.href);
        url.search = window.location.search;
        if (!this.#priseEnCharge()) {
            window.location.assign(url.pathname + url.search);

            return;
        }
        this.#id = lien.dataset.panneauId;
        retenir(CLE_MESSAGE, lien.closest(MESSAGE) ? this.#id : null);
        this.#adresse = url.pathname + url.search;
        this.#aPousser = true;
        this.#message('');
        this.#cadre.src = this.#adresse;
    }

    #cadreRendu(event) {
        if (!this.#deLeCadre(event.target)) {
            return;
        }
        this.#message('');
        if (!this.element.open) {
            this.#ouvrirLeDialogue();
            if (this.#aPousser) {
                history.pushState({ panneau: true }, '', this.#adresse);
                retenir(CLE_POUSSE, this.#cleDeLEntree());
            }
            this.#aPousser = false;
        }
        this.#donnerLaSelection();
    }

    // Sélection initiale : le bouton de l'opération qui vient d'être exclue ou réintégrée (RG-93, RG-94), sinon « Fermer ».
    #donnerLaSelection() {
        (this.#cadre?.querySelector('[data-panneau-focus]') ?? this.element.querySelector('[data-panneau-focus]') ?? this.fermerTarget).focus({ preventScroll: true });
    }

    // Bouton du panneau sans boîte de dialogue (RG-79) : la position de la liste derrière le panneau est retenue avant le remplacement de la page.
    #envoiEnCours(event) {
        if (this.#deLEcriture(event.target)) {
            retenir(CLE_DEFILEMENT, String(window.scrollY));
        }
    }

    // Turbo fait défiler la page en haut une fois la visite rendue : la position est rétablie à la fin de la visite.
    #restaurerLeDefilement() {
        const position = retenu(CLE_DEFILEMENT);
        retenir(CLE_DEFILEMENT, null);
        if (null === position) {
            return;
        }
        const retablir = () => window.scrollTo(0, Number(position));
        retablir();
        document.addEventListener('turbo:load', retablir, { once: true });
    }

    // Le message d'action du panneau est lu par les lecteurs d'écran : copié après l'ouverture dans la région d'annonce, vide jusque-là.
    #annoncer() {
        const message = this.element.querySelector('#messages-panneau p');
        if (!this.hasAnnonceTarget || !message) {
            return;
        }
        setTimeout(() => {
            this.annonceTarget.textContent = message.textContent.trim();
        }, 100);
    }

    #deLEcriture(element) {
        return element instanceof HTMLFormElement && element.hasAttribute('data-panneau-ecriture') && this.element.contains(element);
    }

    // Ligne supprimée (RG-37) : la réponse est la liste avec son message, sans cadre ; elle est affichée telle quelle.
    #cadreAbsent(event) {
        if (!this.#deLeCadre(event.target)) {
            return;
        }
        event.preventDefault();
        this.#aPousser = false;
        event.detail.visit(event.detail.response);
    }

    // Erreur interne à l'ouverture (RG-79) : le panneau s'ouvre avec le message, « Fermer » reste utilisable.
    #reponseRecue(event) {
        if (this.#deLEcriture(event.target) && event.detail.fetchResponse.serverError) {
            event.preventDefault();
            this.#afficherUneErreur(this.erreurEcritureValue);

            return;
        }
        if (!this.#deLeCadre(event.target)) {
            return;
        }
        if (event.detail.fetchResponse.serverError) {
            event.preventDefault();
            this.#afficherUneErreur(this.erreurValue);
        }
    }

    #requeteEnErreur(event) {
        if (this.#deLEcriture(event.target)) {
            event.preventDefault();
            this.#afficherUneErreur(this.injoignableEcritureValue);
        } else if (this.#deLeCadre(event.target)) {
            event.preventDefault();
            this.#afficherUneErreur(this.injoignableValue);
        }
    }

    #afficherUneErreur(texte) {
        this.#aPousser = false;
        // L'envoi a échoué : la page n'est pas remplacée, la position retenue ne servirait qu'à un rechargement ultérieur.
        retenir(CLE_DEFILEMENT, null);
        this.#message(texte);
        if (!this.element.open) {
            this.#ouvrirLeDialogue();
        }
        this.fermerTarget.focus({ preventScroll: true });
    }

    #message(texte) {
        if (this.hasMessageTarget) {
            this.messageTarget.textContent = texte;
        }
    }

    // RG-80 : « Fermer », Échap et clic hors du panneau (événement « cancel ») ont le même effet.
    #demandeDeFermeture(event) {
        event?.preventDefault();
        if (!this.#ouvert || this.#retourEnAttente) {
            return;
        }
        if (!this.#adresseDuPanneau.test(window.location.pathname)) {
            this.#vider();

            return;
        }
        if (retenu(CLE_POUSSE) === this.#cleDeLEntree()) {
            // La fermeture s'achève à l'arrivée de « popstate », que Turbo ne voit pas.
            this.#retourEnAttente = true;
            history.back();

            return;
        }
        // Panneau ouvert par son adresse : rien ne le précède, l'entrée devient la liste.
        history.replaceState(history.state, '', new URL(this.fermerTarget.href).pathname + new URL(this.fermerTarget.href).search);
        this.#vider();
    }

    // Identifiant de l'entrée d'historique : il survit à un rechargement et à un remplacement d'adresse, pas à une autre entrée de même adresse.
    #cleDeLEntree() {
        return window.navigation?.currentEntry?.key ?? window.location.pathname;
    }

    // « Précédent » ferme le panneau ; « Suivant » vers l'entrée poussée le rouvre.
    #retourArriere(event) {
        const liste = new URL(this.fermerTarget.href).pathname;
        if (this.#ouvert && window.location.pathname === liste) {
            event.stopImmediatePropagation();
            this.#vider();
        } else if (this.#ouvert) {
            // Retour vers une autre page de l'application : Turbo n'a pas vu l'événement, la page est chargée.
            this.#fermerSansHistorique();
            window.location.reload();
        } else if (event.state?.panneau && this.#adresseDuPanneau.test(window.location.pathname)) {
            this.#id = this.#adresseDuPanneau.exec(window.location.pathname)[1];
            this.#aPousser = false;
            retenir(CLE_POUSSE, this.#cleDeLEntree());
            this.#cadre.src = window.location.pathname + window.location.search;
        }
    }

    // La copie de page en cache et le cache de navigation arrière ne doivent jamais contenir le panneau ouvert.
    #fermerSansHistorique() {
        this.#ouvert = false;
        this.#retourEnAttente = false;
        if (this.element.open) {
            this.element.close();
        }
        this.#reprendreLHistorique();
        this.#recreerLeCadre();
    }

    #vider() {
        this.#fermerSansHistorique();
        this.#message('');
        retenir(CLE_POUSSE, null);
        this.#rendreLaSelection();
    }

    // RG-80, RG-137 : la sélection clavier est sur le lien de l'élément (nom de l'instrument, nom du fichier), à sa place dans la page.
    // RG-248 : ouvert depuis le message, sur le nom dans le message ; à défaut dans le tableau ; à défaut (ligne masquée par la recherche, ou disparue
    // parce que rattachée à une autre) sur le champ de recherche.
    // RG-295 : ligne absente du tableau (masquée par la période) : le champ de recherche, ou « Début » quand la période les masque toutes.
    #rendreLaSelection() {
        const origine = retenu(CLE_MESSAGE);
        retenir(CLE_MESSAGE, null);
        const liens = (id) => [...document.querySelectorAll(`a[data-panneau-lien][data-panneau-id="${id}"]`)];
        const horsDuMessage = (id) => liens(id).find((lien) => !lien.closest(MESSAGE));
        const champ = () => document.getElementById('recherche-texte') ?? document.getElementById('periode-debut');
        if (null === origine) {
            (horsDuMessage(this.#id) ?? champ())?.focus({ preventScroll: true });

            return;
        }

        let cible = liens(origine).find((lien) => lien.closest(MESSAGE));
        if (cible && null === cible.offsetParent) {
            // La ligne est au-delà de la cinquième d'un message replié (RG-250) : il se déplie.
            cible.dispatchEvent(new CustomEvent('panneau:montrer', { bubbles: true }));
        }
        cible ??= horsDuMessage(origine);
        if (!cible || cible.closest('[hidden]')) {
            cible = champ();
        }
        cible?.focus({ preventScroll: true });
    }

    #recreerLeCadre() {
        this.#cadre?.remove();
        const cadre = document.createElement('turbo-frame');
        cadre.id = 'panneau';
        cadre.setAttribute('target', '_top');
        this.element.append(cadre);
    }
}
