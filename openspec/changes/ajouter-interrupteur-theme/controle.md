# Contrôle — ajouter-interrupteur-theme (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0 — lint, cs, phpstan verts ; PHPUnit OK (837 tests, 3043 assertions)
- composer test:navigateur : relancé sur `ThemeTest`, code 0 (28 tests, 131 assertions) ; suite complète verte selon le coordinateur (257 tests, 1333 assertions) ; `PresentationTest` vert à l'itération 1 (36 tests), seuls des TestDox y ont changé depuis
- openspec validate ajouter-interrupteur-theme --strict : valide
- Tâches : 16/16 cochées

## Couverture
Scénarios : 4/4 ; cas limites : 27/27.

Aucun manque.

## Points de l'itération 1
- [C1] Résolu — `ThemeTest::testRG91ContrastesDuContourDuChamp` mesure la bordure du champ et le contour de sélection au clavier (4,5 pour 1 avec le fond) dans les quatre cas (appareil clair, appareil sombre, et chaque choix opposé à l'appareil) ; le TestDox de `PresentationTest::testRG68ContrastesThemeChoisi` ne promet plus le contour.
- [C2] Résolu — `ThemeTest::testRG92PassageDUnePageALAutre` couvre le retour après « Importer » (Turbo.visit en remplacement), avec le journal `data-theme` et l'échantillonnage du fond du `<body>`.
- [C3] Résolu — `assertGreaterThan(0, $defilement)` ajouté avant le choix.
- [C4] Laissé pour la recette (menu centré entre « Portefeuille » et le champ « Thème » sur grand écran).
- [C5] Résolu — plus aucune apostrophe typographique dans les TestDox.

## À corriger
Aucun.

## Remarques non bloquantes
- [C4] `assets/styles/app.css` `.entete` (`justify-content: space-between`) : sur grand écran, le menu n'est plus à droite mais centré ; à montrer au donneur d'ordre pendant la recette.

## Écarts fonctionnels
Aucun.
