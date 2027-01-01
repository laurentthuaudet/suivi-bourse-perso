## ADDED Requirements

### Requirement: RG-273 Numéro démesuré dans une adresse
Un numéro trop grand pour exister, dans l'adresse d'une page ou d'un envoi, SHALL être traité comme celui d'un élément qui n'existe plus, quel que soit son nombre de chiffres et sans erreur interne : ligne (RG-37), division d'actions (RG-38), opération à exclure ou à réintégrer (RG-98), événement, effet, rattachement ou actions reçues (RG-238), import à supprimer (RG-35) ou à consulter (RG-140).

#### Scenario: Ligne au numéro démesuré
- **WHEN** l'utilisateur ouvre l'adresse du panneau d'une ligne avec le numéro 99999999999
- **THEN** la liste des lignes est affichée, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

#### Scenario: Suppression d'un import au numéro démesuré
- **WHEN** l'utilisateur ouvre l'adresse de suppression d'un import avec le numéro 99999999999
- **THEN** la page « Imports » est affichée avec le message « Cet import a déjà été supprimé. » et rien n'est supprimé

### Requirement: RG-274 Contraste de l'icône du menu et du contour de sélection
Dans les deux thèmes (RG-68), l'icône du bouton du menu (RG-161), au repos comme au survol, et le contour de sélection au clavier des liens du menu latéral SHALL avoir un contraste d'au moins 3 pour 1 avec leur fond.

#### Scenario: Navigation au clavier en thème sombre
- **WHEN** le thème sombre est affiché et l'utilisateur atteint le lien « Imports » du menu latéral avec la touche Tabulation
- **THEN** un contour entoure le lien, avec un contraste d'au moins 3 pour 1 avec le fond du menu
