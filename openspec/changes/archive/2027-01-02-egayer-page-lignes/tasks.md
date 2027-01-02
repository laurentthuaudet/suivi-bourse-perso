# Tasks

Pas de `design.md` : aucun changement de schéma, aucune dépendance ; longueurs, initiales et couleur sont calculées côté serveur et passées au style par des variables CSS (comme la fourchette des objectifs).

## 1. Calculs de présentation

- [x] 1.1 Objets `Barre`, `BarresPerformance` et `EchelleRendements` dans `src/Portefeuille/Liste/`, sur les valeurs arrondies comme à l'affichage (RG-300, RG-301, RG-302, RG-303) ; vérifié par les tests unitaires de 1.3 et 1.4
- [x] 1.2 Objet `PastilleInitiales` : initiales (noms annotés par le courtier compris) et couleur tirée du code ISIN ; barre et pastille portées par `LigneListee` (RG-302, RG-304, RG-305, RG-310) ; vérifié par les tests de 1.5
- [x] 1.3 Test RG-300 et RG-301 : `tests/Unit/Portefeuille/Liste/BarresPerformanceTest.php`
- [x] 1.4 Test RG-302 et RG-303 : `tests/Unit/Portefeuille/Liste/EchelleRendementsTest.php`
- [x] 1.5 Test RG-304, RG-305 et RG-310 : `tests/Unit/Portefeuille/Liste/PastilleInitialesTest.php`

## 2. Page « Lignes »

- [x] 2.1 Bloc unique des chiffres clés, nouvel ordre, mise en avant et barres de performance (RG-61, RG-299, RG-300, RG-301) ; vérifié par les tests de 2.4
- [x] 2.2 Tableau : pastille devant le nom, barre sous le rendement, colonne des noms (RG-302, RG-303, RG-304, RG-306, RG-308) ; vérifié par les tests de 2.4
- [x] 2.3 Styles dans les deux thèmes, montants non coupés, sans toucher au style partagé avec le panneau et les objectifs (RG-299, RG-305, RG-306, RG-307, RG-309) ; vérifié par les tests du groupe 3
- [x] 2.4 Tests fonctionnels RG-61, RG-299, RG-300, RG-301, RG-302, RG-303, RG-304, RG-305, RG-308, RG-310 : `tests/Functional/PageLignesVisuelleTest.php` ; tests existants adaptés au nouvel ordre sans affaiblir les valeurs ; témoin « Depuis le début » inchangé

## 3. Rendu dans le navigateur

- [x] 3.1 Test RG-68 et RG-309 des couleurs de la feuille de style, dans les deux thèmes : `tests/Unit/Format/ContrasteFeuilleDeStyleTest.php`
- [x] 3.2 Tests navigateur RG-61, RG-68, RG-299, RG-300, RG-302, RG-303, RG-304, RG-306, RG-307, RG-308, RG-309 : `tests/Navigateur/PageLignesVisuelleTest.php` ; contrôle visuel en clair et sombre à 1440, 1024 et 360 px

## 4. Vérification d'ensemble

- [x] 4.1 Tests navigateur ciblés verts (liste, clic sur la ligne, menu latéral, présentation, lignes à corriger, position de la liste)
- [x] 4.2 `openspec validate egayer-page-lignes --strict` et `composer quality` verts

## 5. Retours du contrôle (itération 1)

- [x] 5.1 C1 : barres du bloc visibles quand les signes sont opposés et qu'une performance est très petite, même zéro, sans débordement (RG-300) ; test navigateur `testRG300TresPetiteBarre`
- [x] 5.2 C2 : neuf colonnes sans défilement à 1440 px menu ouvert, colonne des noms à 256 px au moins (RG-306, RG-307) ; test navigateur `testRG306NeufColonnesA1440`
- [x] 5.3 C3 : largeur minimale d'une barre de rendement ramenée à 4 px (RG-303)
- [x] 5.4 C4 et C5 : tests renforcés (cours actualisés, exclusion et réintégration ; très petite barre négative à l'écran) (RG-302, RG-303)
- [x] 5.5 Tests navigateur ciblés, `openspec validate egayer-page-lignes --strict` et `composer quality` verts
