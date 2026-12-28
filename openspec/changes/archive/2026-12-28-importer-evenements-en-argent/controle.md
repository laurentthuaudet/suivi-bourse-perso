# Contrôle — importer-evenements-en-argent (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : vert, chaque étape en code 0, lancée par le coordinateur et relue dans ses journaux (`lint`, `cs`, `phpstan`, `test` : 2 342 tests, 9 015 assertions).
- Tests navigateur ciblés, lancés par le contrôleur, tous verts :
  - itération 2, après la correction de style : `PanneauLigneTest::` (28), `PanneauImportTest::` (27) ;
  - itération 1, non relancés : `FriseLigneTest::` (28), `FrisePortefeuilleTest::` (8), `ExclusionOperationTest` (9) et 12 cas de `PresentationTest` (RG-67, RG-68).
- openspec validate --strict : valide.
- Tâches : 35/36 cochées ; la 7.3 (passage final des preuves, vert) reste à cocher avant l'archivage.
- Mutations, sur une copie hors dépôt, tests unitaires seuls : 18 détectées sur 20. Les deux autres (comptage d'un événement exclu, ou d'un événement avec montant) sont visées par `AffichageEvenementsTest`, relu mais non rejoué sur la mutation.

## Couverture
Scénarios : 33/33 ; cas limites : 42/42.

Aucun manque.

## À corriger
Rien. Points de l'itération 1 :
- [C1] Résolu : le montant d'exemple est désormais 23,70 € dans la proposition, les deltas et les tests.
- [C2] Résolu : `testRG169ScissionAvecMontant` et `testRG200ScissionAvecMontant` échouent si une scission avec montant est écartée des courbes.
- [C3] Case 7.3 : voir « Preuves ».
- [C4] Résolu : à 1 280 et 360 px, dates, mots, montants et boutons des tableaux des panneaux ne se coupent plus ; un tableau trop large défile dans son cadre, ni la page ni le panneau ne défilent (RG-67). Les règles ne visent que les panneaux.
- [C5] Résolu : le test du nombre de requêtes porte sur des lignes qui ont un événement de titres.
- [C6] Résolu : `README.md` cite les nouveaux événements.

## Remarques non bloquantes
- Aucune.

## Écarts fonctionnels
- Aucun.
