import { Controller } from '@hotwired/stimulus';

/*
 * Choix du thème (RG-91, RG-92) : un <select> « Thème » dans l'en-tête. Le choix « Clair » ou « Sombre » est posé dans l'attribut
 * data-theme de <html> et gardé dans localStorage (clé « theme ») ; « Comme l'appareil » retire l'attribut et la clé.
 * Aucun rechargement : la page garde son tri, sa recherche, sa saisie, son message et sa position.
 * Le stockage peut être refusé : le choix s'applique alors à la page en cours, sans message, et rien n'est retenu.
 * Le champ est masqué dans le HTML : il n'apparaît que si ce script s'exécute (RG-92, scripts désactivés).
 * Le script de <head> pose le thème avant le premier rendu ; ici on réaligne <html> et le champ à chaque affichage de page.
 */
const CLE = 'theme';
const CHOIX = ['clair', 'sombre'];

function lire() {
    try {
        const valeur = localStorage.getItem(CLE);

        return CHOIX.includes(valeur) ? valeur : '';
    } catch {
        return '';
    }
}

function appliquer(theme) {
    // Un thème déjà posé n'est pas reposé : aucun changement visible ni observable.
    if ((document.documentElement.dataset.theme ?? '') === theme) {
        return;
    }

    if (CHOIX.includes(theme)) {
        document.documentElement.dataset.theme = theme;
    } else {
        delete document.documentElement.dataset.theme;
    }
}

export default class extends Controller {
    static targets = ['champ', 'choix'];

    #avantAffichage = () => appliquer(lire());

    connect() {
        // Autre onglet : son choix s'applique au prochain affichage de page, avant l'échange du <body> (pas de rechargement ici).
        document.addEventListener('turbo:before-render', this.#avantAffichage);
        // Le choix du stockage fait foi à chaque affichage ; stockage refusé : « Comme l'appareil ».
        appliquer(lire());
        this.choixTarget.value = lire();
        this.champTarget.hidden = false;
    }

    disconnect() {
        document.removeEventListener('turbo:before-render', this.#avantAffichage);
    }

    choisir() {
        const theme = this.choixTarget.value;
        // Reprendre le choix en cours n'a aucun effet.
        if ((document.documentElement.dataset.theme ?? '') === theme) {
            return;
        }

        appliquer(theme);
        try {
            if (theme === '') {
                localStorage.removeItem(CLE);
            } else {
                localStorage.setItem(CLE, theme);
            }
        } catch {
            // Rien n'est retenu : « Comme l'appareil » à la page suivante, sans message (RG-92).
        }
    }
}
