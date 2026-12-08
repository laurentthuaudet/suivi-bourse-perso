import { Controller } from '@hotwired/stimulus';

/*
 * Rangées cliquables de la page « Imports » (RG-130) : un clic n'importe où sur la rangée d'un import a l'effet d'un clic sur le nom du fichier,
 * qui ouvre son panneau. Le nom lui-même, « Supprimer » et tout autre lien ou bouton agissent seuls, et une sélection de texte n'ouvre rien.
 * Comme pour une ligne (RG-113), le clic du milieu ouvre l'adresse du panneau dans un nouvel onglet.
 * Posé sur le <tbody> ; le nom du fichier (a[data-panneau-lien]) est le seul élément de la rangée atteint avec Tab, avec « Supprimer ».
 */
const sansModificateur = (event) => event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

const lienDeLaRangee = (cible) => (cible instanceof Element ? cible.closest('tr')?.querySelector('a[data-panneau-lien]') : null);

export default class extends Controller {
    connect() {
        this.element.classList.add('cliquable');
    }

    ouvrir(event) {
        const lien = lienDeLaRangee(event.target);
        if (!lien || event.target.closest('a, button') || (window.getSelection()?.toString() ?? '') !== '') {
            return;
        }
        if (sansModificateur(event)) {
            lien.click();
        } else if (event.button === 0) {
            window.open(lien.href, '_blank', 'noopener');
        }
    }

    // Sans cela, le clic du milieu, si la page défile, entrerait en défilement automatique.
    garderLeClicDuMilieu(event) {
        if (event.button === 1 && lienDeLaRangee(event.target) && !event.target.closest('a, button')) {
            event.preventDefault();
        }
    }

    ouvrirAilleurs(event) {
        const lien = lienDeLaRangee(event.target);
        if (event.button !== 1 || !lien || event.target.closest('a, button')) {
            return;
        }
        event.preventDefault();
        window.open(lien.href, '_blank', 'noopener');
    }
}
