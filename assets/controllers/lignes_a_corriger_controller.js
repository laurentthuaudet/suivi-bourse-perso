import { Controller } from '@hotwired/stimulus';

/*
 * Message des lignes à corriger (RG-250, RG-251). Le serveur rend toutes les lignes ; la feuille de style masque celles au-delà de la cinquième tant que
 * le bloc n'a pas la classe « tout-affiche ». Le dépliage est retenu dans sessionStorage : il survit aux écritures du panneau, à « Actualiser les cours »,
 * à « Importer » et au rechargement. Le contrôleur « menu » l'oublie quand la liste des lignes est quittée. Stockage refusé : le dépliage vaut pour la
 * page en cours, sans message.
 */
const CLE = 'lignes-a-corriger-depliees';
const VISIBLES = 5;

export function oublierLeDepliage() {
    try {
        sessionStorage.removeItem(CLE);
    } catch {
        // Rien n'a été retenu.
    }
}

function depliageRetenu() {
    try {
        return sessionStorage.getItem(CLE) !== null;
    } catch {
        return false;
    }
}

export default class extends Controller {
    connect() {
        if (depliageRetenu()) {
            this.deplier();
        }
    }

    deplier() {
        this.element.classList.add('tout-affiche');
        try {
            sessionStorage.setItem(CLE, '1');
        } catch {
            // Rien n'est retenu : message replié à la page suivante.
        }
    }

    // Le bouton disparaît : la sélection clavier passe sur la première ligne qu'il a fait apparaître.
    afficher() {
        this.deplier();
        this.element.querySelectorAll('li a')[VISIBLES]?.focus();
    }
}
