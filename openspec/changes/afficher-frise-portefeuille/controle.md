# Contrôle — afficher-frise-portefeuille (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0. Lint OK ; CS : 0 fichier à corriger sur 288 ; PHPStan max sans erreur ; PHPUnit OK (2041 tests, 7848 assertions).
- Tests navigateur ciblés : pas relancés à l'itération 2. Depuis l'itération 1, seuls trois fichiers ont changé, aucun touchant le JS, le CSS ou les gabarits :
  - `src/Portefeuille/Liste/Frise/FrisePortefeuille.php` (un commentaire, aucun changement de code) ;
  - `tests/Functional/FrisePortefeuilleTest.php` ;
  - `tests/Unit/Portefeuille/Liste/Frise/FrisePortefeuilleAxeEtPointsTest.php`.
- Rappel de l'itération 1, une classe par appel, toutes en code 0 : `FrisePortefeuilleTest` (7), `FriseLigneTest` (25), `TriRechercheListeTest` (31), `ThemeTest` (28), `PageDeSecoursTest` (18).
- openspec validate afficher-frise-portefeuille --strict : valide.
- Tâches : 30/30 cochées.
- `git stash -u` du développeur (itération 1) : aucune perte. Le stash `e34ee9c` est identique à l'arbre de travail, et ses fichiers non suivis sont présents dans une version plus récente.

## Couverture
Scénarios : 29/29 ; cas limites : 99/99. Aucun manque.

Partiels acceptés à l'itération 1, toujours valables (contrôleur de dessin et CSS communs aux deux frises, testés par `FriseLigneTest`) :
- RG-208, survols dans le navigateur ;
- RG-67 et RG-68, graduations sautées et contrastes ;
- RG-76, tri et rétablissement de l'ordre (la frise est hors du contrôleur `liste`, et le tri se fait par `replaceState`, sans visite) ;
- RG-211, panneau ouvert après l'échec du chargement.

Non-régression de la frise d'une ligne et des chiffres clés, et absence de requête par ligne : vérifiées à l'itération 1 (extractions à l'identique, tests existants inchangés et verts, lectures groupées) ; rien n'a changé depuis.

## Points de l'itération 1
- [E1] Résolu, par décision de l'analyste (niveau 2), notée dans `proposal.md`, sans changement de code :
  - RG-198 porte sur les « lignes ayant au moins un flux retenu » ;
  - scénario « Division d'une ligne sans flux retenu » ajouté ;
  - cas limites RG-196 et RG-204 précisés ;
  - D2.5 du design aligné.
  - Concordance vérifiée entre les deltas, le code (filtre `$avecFlux`, commenté) et les tests : `testRG198DivisionDUneLigneSansFluxRetenu` (un seul point, axe au 02/01/2024 : le scénario mot pour mot) et `testRG198DivisionDUneLigneAvecUnDividendeRetenu` (axe à la division, cas limite RG-196).
- [C1] Résolu : section « Écarts d'implémentation » ajoutée à `design.md`.
- [C2] Résolu : le comptage part d'une requête-repère (`SELECT 1 AS …`) et échoue sur toute requête autre qu'un SELECT et sur un comptage nul. Si le repère est absent (noyau redémarré), toutes les requêtes du profil sont comptées, ce qui reste strict.

## À corriger
Aucun.

## Remarques non bloquantes
- [C3] Cas limite RG-196 « import » : l'import d'un nouveau fichier n'est pas testé par sa route. Comme il n'y a aucun cache, le risque est nul.
- [C4] Mesure du développeur : +44 ms à l'affichage de la liste en dev, contre environ 30 ms prévus par D5. Elle reste sous le seuil de +0,5 s du levier documenté. Non remesurée par le contrôleur.

## Écarts fonctionnels
Aucun.
