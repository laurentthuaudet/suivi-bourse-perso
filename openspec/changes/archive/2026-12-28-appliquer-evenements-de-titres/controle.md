# Contrôle — appliquer-evenements-de-titres (itération 2 du contrôle final)

**Verdict : CONFORME**

## Preuves
- composer quality : `lint`, `cs`, `phpstan` et `test` lus dans les journaux du coordinateur, postérieurs aux corrections, tous en code 0 (2 537 tests, 10 615 assertions). Relancés par le contrôleur : `tests/Unit` (1 456 tests) et les classes fonctionnelles du changement (108 tests), verts.
- Tests navigateur ciblés relancés après les corrections, tous verts : `BoutonsDuPanneauTest` (2), `PanneauLigneTest` (28), `PanneauImportTest` (27), `PresentationTest` (37, en trois motifs). Verts à l'itération 1 et non relancés : `SaisieEffetBoiteTest`, `EcrituresPanneauEffetTest`, `RattachementNavigationTest`, `TriRechercheListeTest`, `ExclusionOperationTest`, `ResultatDesActionsTest`, `FriseLigneTest`, `FrisePortefeuilleTest`.
- openspec validate --strict : valide.
- Tâches : 62/62 cochées.
- Calculs (itération 1 ; les classes de calcul des quantités n'ont pas changé depuis) : 60 000 séries sans saisie comparées à l'ancien code et 60 000 portefeuilles avec saisies comparés à un calcul indépendant, aucune divergence. 14 parcours au hasard par l'interface : chiffres égaux au calcul indépendant après chaque action, état de départ rendu une fois tout annulé.

## Couverture
Scénarios : 36/36 ; cas limites : 78/78.

Aucun manque.

## À corriger
Rien.

Points résolus :
- [C1], [C4], [C5], [C6] — contrôles intermédiaires.
- [C7] — « action » et « remplacée » au singulier en dessous de 2, 1,5 compris ; pluriel à 2 (`testRG230Accord`, quatre cas).
- [C8] — le test pose l'objectif, vérifie sa présence, puis sa disparition ; il échoue si la suppression est neutralisée.
- [C10] — boutons entiers, alignés et espacés. À 1280 px, avec les noms longs du test, le tableau demande 612 px au minimum pour 646 disponibles : 34 px de marge, test non fragile.
- [C11] — « Tout réintégrer » est séparé du tableau.
- [C13] — `courtierSansPaire` retiré ; les tests gardent les mêmes valeurs attendues, déduites des paires, et vérifient en plus le premier changement sans paire.
- [C14] — page expirée testée sur « Marquer comme traité », « Annuler l'effet » et « Annuler le rattachement ».
- [C15] — virgule ajoutée au delta de RG-32.

## Remarques non bloquantes
- [C9] Erreurs et aide de la date non reliées à leur champ pour les lecteurs d'écran, comme dans le reste de l'application. Laissé volontairement.
- [C12] « Titre rattaché à Beta Corp.. » : double point quand le nom finit par un point, conforme au delta. Laissé volontairement.
- [C16] Avec un montant de plus de 100 000 € et une quantité à 6 décimales, le tableau des opérations dépasse de 12 px à 1280 px et défile dans son cadre ; rien n'est perdu.
- [C17] Le texte du tableau des opérations passe de 16 à 14 px, la mention « Ancien titre » à 11,9 px : lisible, mais plus petit que le tableau des flux juste au-dessus (16 px). Les autres tableaux, panneau d'un import compris, ne changent pas.

## Écarts fonctionnels
Aucun.
