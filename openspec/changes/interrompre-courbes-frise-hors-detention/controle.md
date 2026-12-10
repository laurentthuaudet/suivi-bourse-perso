# Contrôle — interrompre-courbes-frise-hors-detention (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0 — lint, cs, phpstan (niveau max) verts, PHPUnit OK (1934 tests, 7483 assertions, 3 min 35 s)
- Tests navigateur ciblés : `--filter 'FriseLigneTest'` lancé 2 fois, 2 × OK (25 tests, 172 assertions, ~34 s) ; `--filter 'PanneauLigneTest'` (le panneau charge le contrôleur de la frise) : OK (25 tests, 107 assertions). `ThemeTest` non lancé : il ne touche pas la frise (thème de la frise couvert dans `FriseLigneTest`, RG-91). Itération 1 : `FriseLigneTest` 3 × OK.
- openspec validate --strict : « Change 'interrompre-courbes-frise-hors-detention' is valid », code 0
- Tâches : 23/23 cochées

## Couverture
Scénarios : 16/16 ; cas limites : 48/48.

Aucun manque.

Cas limite RG-171 « flux sans cours du CW8 hors de toute période (dividende après la vente totale) » : l'exemple est impossible (après une période dont les flux ont un cours du CW8, tout jour a le cours du dernier jour coté avant) ; l'équivalent retenu, un dividende sans cours avant le premier achat (`testRG171FluxSansCoursHorsPeriode`, `testRG171ChiffreCleSansCoursCourbeTracee`), prouve la même règle. Accepté.

## Points de l'itération 1
- [C1] Résolu — `tests/Functional/FriseLigneTest::testRG195ChiffresClesInchanges` lit à l'écran le chiffre clé « CW8 à flux identiques » d'une ligne à deux périodes et le compare au taux recalculé sur le placement de tous les flux (827,27 €), en vérifiant qu'il diffère de celui du bout de la courbe (1 300 €, aussi vérifié) ; total investi, total perçu et capital max vérifiés. Vente totale à 1 200 € au lieu des 1 500 € du scénario : accepté, car avec 1 500 € le placement de tous les flux a des parts négatives et le chiffre clé vaut « — » quel que soit le calcul, ce qui ne prouverait rien ; la partie frise du scénario à 1 500 € reste prouvée par `FriseCourbesParPeriodeTest::testRG191DeuxPeriodes`. `testRG171ChiffreCleSansCoursCourbeTracee` prouve « — » et « Cours du CW8 inconnu au 01/06/2024 » au chiffre clé, courbe tracée et aucun message sur la frise.
- [C2] Résolu — `tests/Navigateur/FriseLigneTest::testRG194FriseSansPeriode` : frise dessinée (jeu « dividende » seul), message RG-194, pas de message RG-175, aucune infobulle des courbes ni sur la rangée hors d'un point, infobulle du dividende conservée.
- [C3] Résolu — ligne « Rachat » soldée le 01/09/2025 : axe fixe, les tests qui l'utilisent restent valides (une seule coupure, au 04/03/2025).
- [C4] Résolu — `FriseLigne::apres()` publique, réutilisée dans `ValeurDeLaLigne::courbe()`.
- [C5] Résolu — `testRG191TroisPeriodes` vérifie aussi la valeur de la ligne (deux coupures, six valeurs) ; `testRG191OperationExclue` couvre aussi la fusion (vente totale exclue) et le raccourcissement (premier achat exclu).

## À corriger
Aucun point.

## Remarques non bloquantes
- [C6] `testRG195ChiffresClesInchanges` ne lit pas à l'écran la performance annualisée, le gain ni l'écart au CW8 de la ligne. Sans conséquence : aucun fichier de `src/Portefeuille/Performance/` ni de ses tests n'est modifié par le changement, et ces chiffres restent couverts par leurs tests existants.

## Écarts fonctionnels
Aucun.
