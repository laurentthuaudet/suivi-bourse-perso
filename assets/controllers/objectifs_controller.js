import { Controller } from '@hotwired/stimulus';

/* stimulusFetch: 'lazy' */

/*
 * Page « Objectifs de cours » (RG-147) : cocher « N/A » rend aussitôt les trois champs de la ligne non modifiables, décocher les rend modifiables.
 * Les champs passent en lecture seule, jamais « disabled » : un champ désactivé n'est pas envoyé, le serveur le lirait comme vidé
 * et effacerait des objectifs que « N/A » doit conserver. L'écart, la fourchette et les chiffres clés ne changent qu'à l'enregistrement (RG-146).
 */
export default class extends Controller {
    // La ligne (`data-objectifs-target="ligne"`) se retrouve par closest() depuis la case cochée : elle n'est donc pas déclarée comme cible.
    static targets = ['champ'];

    // Marque le cadre une fois connecté : les tests attendent ce signal avant de cocher (le code du contrôleur est chargé à la demande).
    connect() {
        this.element.dataset.pret = 'true';
    }

    basculer(event) {
        const case_ = event.target;
        const ligne = case_.closest('[data-objectifs-target="ligne"]');
        if (!ligne) {
            return;
        }
        ligne.classList.toggle('non-applicable', case_.checked);
        for (const champ of this.champTargets.filter((cible) => ligne.contains(cible))) {
            champ.readOnly = case_.checked;
            if (case_.checked) {
                champ.setAttribute('aria-disabled', 'true');
            } else {
                champ.removeAttribute('aria-disabled');
            }
        }
    }
}
