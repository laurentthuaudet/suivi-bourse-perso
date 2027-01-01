# Besoin

Exprimé par le donneur d'ordre le 01/01/2027 :

> Petites règles à compléter : double point dans « Titre rattaché à », adresse avec un numéro démesuré, contraste des icônes à 3:1, position de la liste conservée après une écriture dans le panneau

## Contexte (remarques de contrôle ouvertes, notées par le coordinateur)

1. **Double point** (C12, événements de titres) : « Titre rattaché à Beta Corp.. » quand le nom du titre finit par un point. Conforme au texte actuel de RG-227, qu'il faut donc modifier. Code : `src/Controller/EffetTitresController.php`.
2. **Adresse avec un numéro démesuré** (C9, suppression d'import) : `/ligne/99999999999` et `/imports/99999999999/suppression` donnent une erreur 500. Inaccessible depuis l'interface. Le comportement attendu n'est pas décrit.
3. **Contraste des icônes** (R2, couverture) : l'icône du menu et le contour de sélection sont testés à 3:1 (WCAG 1.4.11), mais RG-68 ne fixe que 4,5:1 pour le texte. Le seuil existe dans `tests/Navigateur/MenuLateralTest.php`, pas dans les specs.
4. **Position de la liste** (position liste) : après une écriture dans le panneau (par exemple exclure une opération), la liste garde sa position de défilement derrière le panneau. Le comportement existe (`assets/controllers/panneau_controller.js`), mais n'est écrit que dans la recette d'`exclure-operations-calcul`, pas dans RG-93.

## Réponses du donneur d'ordre

- 01/01/2027 — Conserver aussi la position de la liste après l'enregistrement d'une boîte de dialogue ouverte depuis le panneau ? « Non, décrire l'existant (Recommandé) » (l'option précisait : la liste continue de revenir en haut après une boîte de dialogue, et l'écart avec RG-80 reste ouvert dans `suivi.md`).
