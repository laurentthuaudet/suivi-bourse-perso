# Contrôle — affiner-fourchette-objectifs (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0, 1504 tests, 5795 assertions (lint, cs, phpstan, test) ; durée 250 s (PHPUnit 4 min 01 s).
- Tests navigateur ciblés : motif `ObjectifsCoursTest` (couvre `tests/Navigateur/ObjectifsCoursTest.php`, seul fichier navigateur modifié, la page `/objectifs` et son contrôleur Stimulus `objectifs`) : OK (9 tests, 164 assertions), code 0, 23 s (PHPUnit 20,6 s).
- openspec validate --strict : `Change 'affiner-fourchette-objectifs' is valid`, code 0.
- Tâches : 16/16 cochées.

## Couverture
Scénarios : 8/8 ; cas limites : 42/42.

Aucun manque.

## Points de l'itération 1
- [C1] Résolu — `tests/Functional/ObjectifsCoursTest.php::testRG157ChiffreCleDeLaMaquette` : quinze lignes, deux « N/A », douze centraux sur treize (8 894 € sur 10 000 €), vérifie « 12 / 13 » et « 88,94 % de la valeur concernée · 2 lignes non applicables » par la page.
- [C2] Résolu — `templates/objectifs/page.html.twig` émet le repère haut avant le central ; `tests/Navigateur/ObjectifsCoursTest.php::testRG149RG155EmpilementDesReperes` (central = haut = 46,8) vérifie par `elementFromPoint` que le central est au premier plan (l'ancien ordre rendait `fourchette-haut`).
- [C3] Résolu — jeu 10,005 € / 10,004 € de `TableauObjectifsTest::parts` : 50,02 % au centime, 50,00 % sans arrondi ; le jeu distingue bien les deux.
- [C5] Résolu — trait émis avant la barre ; le même test navigateur vérifie la barre au premier plan sur son bout et le trait visible au-delà.
- [C6] Résolu — `testRG149RG68Themes` compare la couleur calculée du point à `var(--accent)` lue par un élément témoin, dans les deux thèmes.

## À corriger
Aucun.

## Remarques non bloquantes
- [C4] Distance minimale (RG-155) : trait d'environ 4 px entre le point et le bout de la barre quand le cours est juste hors de la fourchette ; conforme au texte, à faire apprécier en recette (cours 10,79 € pour un bas de 10,8).
- [C7] Cas limite RG-149 « cours “—” faute de devise connue » : pas de test dédié à la fourchette (bas et haut saisis, point absent) ; même chemin que « cours absent » (`TableauObjectifs.php`, cours `null`), lui testé.
- [C8] Dossier `.maquettes/` à la racine non suivi ; à ne pas commiter avec le code (les maquettes sont dans le dossier du changement).

Revue du diff relue en entier sans autre remarque : les corrections portent sur l'ordre des éléments du gabarit et sur les tests ; calculs, sécurité (aucun `|raw`, styles en variables CSS numériques) et performance (aucune requête ajoutée) inchangés depuis l'itération 1.

## Écarts fonctionnels
Aucun.
