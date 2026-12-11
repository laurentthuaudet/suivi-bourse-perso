import { Controller } from '@hotwired/stimulus';
import * as Turbo from '@hotwired/turbo';

/*
 * Boîte de dialogue commune (RG-41 à RG-44, RG-48 à RG-50) : un <dialog> natif qui contient un <turbo-frame id="boite">.
 * Aucune boîte n'a de code propre : le contenu vient du serveur, les textes viennent du Twig (valeurs data-boite-*).
 */
export default class extends Controller {
    static values = {
        traitement: String,
        injoignable: String,
        erreur: String,
    };

    static targets = ['message'];

    #opener = null;
    #verrouille = false;
    #focusApresFin = false;
    #ecouteurs = [];

    connect() {
        this.#ecouter(document, 'turbo:frame-render', (event) => this.#cadreRendu(event));
        this.#ecouter(document, 'turbo:frame-missing', (event) => this.#cadreAbsent(event));
        this.#ecouter(document, 'turbo:submit-start', (event) => this.#envoiCommence(event));
        this.#ecouter(document, 'turbo:submit-end', () => this.#envoiTermine());
        this.#ecouter(document, 'turbo:before-fetch-response', (event) => this.#reponseRecue(event));
        this.#ecouter(document, 'turbo:fetch-request-error', (event) => this.#requeteEnErreur(event));
        this.#ecouter(document, 'turbo:before-cache', () => this.#fermer());
        this.#ecouter(window, 'pagehide', () => this.#fermer());
        this.#ecouter(document, 'keydown', (event) => this.#touche(event), true);
        this.#ecouter(this.element, 'close', () => this.#vider());
        // En phase de capture : le cadre Turbo prend les envois de formulaire avant qu'ils remontent jusqu'à la boîte.
        this.#ecouter(this.element, 'submit', (event) => this.#annuler(event), true);

        // Page de secours (RG-43) : sans <dialog> pris en charge, ou si la page porte déjà le cadre, aucun cadre n'est créé
        // et un bouton d'ouverture ouvre la page elle-même.
        if (this.#priseEnCharge() && !document.getElementById('boite')) {
            this.#creerCadre();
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

    #priseEnCharge() {
        return typeof HTMLDialogElement !== 'undefined' && typeof this.element.showModal === 'function';
    }

    get #cadre() {
        return this.element.querySelector('turbo-frame#boite');
    }

    #creerCadre() {
        const cadre = document.createElement('turbo-frame');
        cadre.id = 'boite';
        this.element.append(cadre);
    }

    #deLaBoite(element) {
        return element instanceof Element && element.closest('dialog') === this.element;
    }

    #ouvertureDepuis(element) {
        return element instanceof HTMLFormElement && element.dataset.turboFrame === 'boite' && !this.#deLaBoite(element);
    }

    // Ouverture (D2 point 1) et sélection initiale.
    #cadreRendu(event) {
        if (!this.#deLaBoite(event.target) || event.target.id !== 'boite') {
            return;
        }
        this.#deverrouiller();
        this.#ecrire('');
        if (!this.element.open) {
            this.element.showModal();
        } else {
            event.target.querySelector('[autofocus]')?.focus();
        }
    }

    // Réponse sans cadre : succès, page expirée, import déjà supprimé… (D2 point 4) ; la réponse déjà reçue est affichée.
    #cadreAbsent(event) {
        if (event.target.id !== 'boite') {
            return;
        }
        event.preventDefault();
        if (document.querySelector('dialog.panneau[open]')) {
            this.#remplacerLaPage(event.detail.response);

            return;
        }
        event.detail.visit(event.detail.response);
    }

    // Boîte ouverte au-dessus du panneau d'une ligne (RG-47, RG-80) : la page à jour prend la place de l'entrée d'historique du panneau,
    // pour que « Précédent » ne le rouvre pas.
    async #remplacerLaPage(reponse) {
        const html = await reponse.clone().text();
        Turbo.visit(reponse.url, { action: 'replace', response: { redirected: reponse.redirected, statusCode: reponse.status, responseHTML: html } });
    }

    #envoiCommence(event) {
        const formulaire = event.detail.formSubmission.formElement;
        if (this.#deLaBoite(formulaire)) {
            this.#verrouiller();
        } else if (this.#ouvertureDepuis(formulaire)) {
            this.#opener = event.detail.formSubmission.submitter ?? document.activeElement;
        }
    }

    #envoiTermine() {
        if (this.#focusApresFin) {
            this.#focusApresFin = false;
            this.#donnerLaSelectionALAction();
        }
    }

    // Erreur interne (RG-50), avant tout remplacement de la page ; réponse coupée en cours de route (RG-48).
    #reponseRecue(event) {
        const reponse = event.detail.fetchResponse;
        if (this.#ouvertureDepuis(event.target)) {
            // Réponse coupée à l'ouverture (RG-43) : Turbo n'émet pas d'erreur, la page de secours prend le relais.
            // Ce catch pourrait réagir à une requête annulée par Turbo (autre bouton d'ouverture cliqué pendant la réception). Cela ne se produit
            // pas avec Turbo 8.0.23 : FormSubmission.stop() n'annule que si l'état n'est ni « stopping » ni « stopped », or requestFinished passe
            // l'état à « stopped » dans le finally de perform(), juste après turbo:before-fetch-response, sans attendre la lecture du corps ; une requête
            // annulée l'est donc toujours avant la pose du catch. À revérifier à chaque mise à jour de Turbo.
            const formulaire = event.target;
            reponse.responseHTML.catch(() => window.location.assign(formulaire.action));

            return;
        }
        if (!this.#deLaBoite(event.target)) {
            return;
        }
        if (reponse.serverError) {
            event.preventDefault();
            this.#afficherUneErreur(this.erreurValue);

            return;
        }
        reponse.responseHTML.catch(() => this.#afficherUneErreur(this.injoignableValue));
    }

    #requeteEnErreur(event) {
        if (this.#deLaBoite(event.target)) {
            event.preventDefault();
            this.#afficherUneErreur(this.injoignableValue);
        } else if (this.#ouvertureDepuis(event.target)) {
            // Panne au clic d'ouverture (RG-43) : la page de secours, ou la page d'erreur du navigateur.
            event.preventDefault();
            window.location.assign(event.target.action);
        }
    }

    #afficherUneErreur(texte) {
        this.#deverrouiller();
        this.#ecrire(texte);
        this.#focusApresFin = true;
        this.#donnerLaSelectionALAction();
    }

    // Traitement en cours (RG-49, D3).
    #verrouiller() {
        this.#verrouille = true;
        this.element.setAttribute('closedby', 'none');
        if (this.#cadre) {
            this.#cadre.inert = true;
        }
        this.#ecrire(this.traitementValue);
    }

    #deverrouiller() {
        this.#verrouille = false;
        this.element.setAttribute('closedby', 'closerequest');
        if (this.#cadre) {
            this.#cadre.inert = false;
        }
    }

    #touche(event) {
        if (this.#verrouille && event.key === 'Escape') {
            event.preventDefault();
        }
    }

    #donnerLaSelectionALAction() {
        this.#cadre?.querySelector('[data-boite-action]:not(:disabled)')?.focus({ preventScroll: true });
    }

    #ecrire(texte) {
        if (this.hasMessageTarget) {
            this.messageTarget.textContent = texte;
        }
    }

    // « Annuler » dans la boîte ferme sans rien envoyer (RG-42) ; sur la page de secours c'est un lien vers la page d'origine.
    #annuler(event) {
        if (event.target.matches('[data-boite-annuler]')) {
            event.preventDefault();
            event.stopPropagation();
            this.element.close();
        }
    }

    // Le vidage est direct : l'événement close est asynchrone, et la copie en cache de la page doit déjà être vide (D2 point 11).
    #fermer() {
        this.#deverrouiller();
        if (this.element.open) {
            this.element.close();
        }
        this.#vider();
    }

    #vider() {
        this.#focusApresFin = false;
        this.#deverrouiller();
        this.#ecrire('');
        this.#cadre?.remove();
        if (this.#priseEnCharge() && !document.getElementById('boite')) {
            this.#creerCadre();
        }
        if (this.#opener?.isConnected) {
            this.#opener.focus({ preventScroll: true });
        }
        this.#opener = null;
    }
}
