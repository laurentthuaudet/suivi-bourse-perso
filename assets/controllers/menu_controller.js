import { Controller } from '@hotwired/stimulus';
import { oublierLeDepliage } from './lignes_a_corriger_controller.js';

/*
 * Menu latéral (RG-161 à RG-165). L'état « ouvert » ou « ferme » est l'attribut data-menu de <html> : il est posé par un script de <head>
 * avant le premier rendu (RG-164) et survit aux visites Turbo, qui n'échangent que le <body>. La feuille de style en tire tout l'affichage
 * (glissement, page resserrée, voile), y compris la réduction des animations (RG-165).
 * - Fenêtre large (1024 pixels et plus, RG-162) : seul le bouton ouvre et ferme le menu ; le choix est retenu dans localStorage (clé « menu »),
 *   et chaque page, chaque rechargement, chaque retour d'un autre onglet s'affiche dans cet état, sans animation. Stockage refusé : le
 *   choix vaut pour la page en cours, puis le menu est ouvert.
 * - Fenêtre étroite (RG-163) : chaque page s'affiche menu fermé ; ouvert, le menu est par-dessus la page, rendue inerte (Tab reste dans le menu).
 *   Un lien, Échap, un clic sur le voile ou le bouton le ferment ; le clic sur le voile n'atteint pas la page. Cet état n'est jamais retenu.
 * Aucun rechargement : la page garde son tri, sa recherche, sa saisie, son message et sa position.
 * Le menu dit aussi quand la liste des lignes est quittée (une autre de ses pages s'affiche, ou clic sur « Lignes ») : le message des lignes à
 * corriger est alors de nouveau replié (RG-251).
 */
const CLE = 'menu';
const LARGE = '(min-width: 1024px)';
const racine = document.documentElement;

const large = () => window.matchMedia(LARGE).matches;

function retenu() {
    try {
        return localStorage.getItem(CLE) === 'ferme' ? 'ferme' : 'ouvert';
    } catch {
        return 'ouvert';
    }
}

// Sans animation : la transition est coupée le temps que le style de l'état soit appliqué.
function poser(etat, instantane = false) {
    if (racine.dataset.menu === etat) {
        return;
    }

    if (instantane) {
        racine.dataset.menuInstantane = '';
    }
    racine.dataset.menu = etat;
    if (instantane) {
        requestAnimationFrame(() => requestAnimationFrame(() => delete racine.dataset.menuInstantane));
    }
}

const etatAffiche = () => (large() ? retenu() : 'ferme');

export default class extends Controller {
    static targets = ['ouvreur', 'fermeur'];

    #media = window.matchMedia(LARGE);
    #inertes = [];
    #observateur = new MutationObserver(() => this.#refleter());
    #avantAffichage = () => this.#synchroniser();
    #avantCache = () => {
        this.#leverLInertie();
        if (!large()) {
            poser('ferme', true);
        }
    };
    #retourDeCache = (event) => {
        if (event.persisted) {
            this.#synchroniser();
        }
    };
    #seuil = () => this.#synchroniser();
    #touche = (event) => {
        if (event.key === 'Escape' && !large() && racine.dataset.menu === 'ouvert') {
            event.preventDefault();
            this.#changer('ferme');
        }
    };

    connect() {
        document.addEventListener('turbo:before-render', this.#avantAffichage);
        document.addEventListener('turbo:before-cache', this.#avantCache);
        document.addEventListener('keydown', this.#touche);
        window.addEventListener('pageshow', this.#retourDeCache);
        this.#media.addEventListener('change', this.#seuil);
        this.#observateur.observe(racine, { attributes: true, attributeFilter: ['data-menu'] });
        // Une page qui s'affiche menu ouvert sur fenêtre étroite (retour par l'historique) est ramenée à l'état fermé.
        this.#synchroniser();
        const courante = this.element.querySelector('nav a[aria-current="page"]');
        if (courante && courante.id !== 'menu-lignes') {
            oublierLeDepliage();
        }
        // Le premier affichage, comme tout affichage de page, se fait sans animation.
        requestAnimationFrame(() => requestAnimationFrame(() => delete racine.dataset.menuInstantane));
    }

    disconnect() {
        document.removeEventListener('turbo:before-render', this.#avantAffichage);
        document.removeEventListener('turbo:before-cache', this.#avantCache);
        document.removeEventListener('keydown', this.#touche);
        window.removeEventListener('pageshow', this.#retourDeCache);
        this.#media.removeEventListener('change', this.#seuil);
        this.#observateur.disconnect();
        this.#leverLInertie();
    }

    // Bouton « Afficher le menu » / « Masquer le menu » et voile (fenêtre étroite).
    basculer() {
        this.#changer(racine.dataset.menu === 'ouvert' ? 'ferme' : 'ouvert');
    }

    // Clic sur un lien du menu : sur fenêtre étroite, le menu se ferme et la page demandée s'affiche menu fermé (RG-163).
    lien(event) {
        // RG-251 : « Lignes » réaffiche le message replié ; un clic qui ouvre un autre onglet ne touche pas à la page en cours.
        if (event.target.closest('#menu-lignes') && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            oublierLeDepliage();
        }
        if (!large() && event.target.closest('a')) {
            poser('ferme');
            this.#refleter();
        }
    }

    // État affiché par la page, sans animation. L'inertie suit même quand l'attribut ne change pas (menu ouvert sur fenêtre étroite, puis fenêtre large et état retenu « ouvert »).
    #synchroniser() {
        poser(etatAffiche(), true);
        this.#refleter();
    }

    #changer(etat) {
        poser(etat);
        if (large()) {
            try {
                localStorage.setItem(CLE, etat);
            } catch {
                // Rien n'est retenu : menu ouvert à la page suivante, sans message (RG-164).
            }
        }
        this.#refleter();

        if ('ferme' === etat) {
            this.ouvreurTarget.focus({ preventScroll: true });
        } else if (large()) {
            this.fermeurTarget.focus();
        } else {
            (this.element.querySelector('nav a[aria-current="page"]') ?? this.element.querySelector('nav a')).focus();
        }
    }

    #refleter() {
        const ouvert = racine.dataset.menu === 'ouvert';
        this.ouvreurTarget.setAttribute('aria-expanded', String(ouvert));
        this.fermeurTarget.setAttribute('aria-expanded', String(ouvert));

        this.#leverLInertie();
        if (ouvert && !large()) {
            this.#inertes = [...document.body.children].filter((enfant) => enfant !== this.element && !enfant.inert);
            for (const enfant of this.#inertes) {
                enfant.inert = true;
            }
        }
    }

    #leverLInertie() {
        for (const enfant of this.#inertes) {
            enfant.inert = false;
        }
        this.#inertes = [];
    }
}
