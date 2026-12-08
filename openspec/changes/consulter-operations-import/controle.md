# Contrôle — consulter-operations-import (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0, 1244 tests (relancé par le coordinateur pour cette itération ; le contrôleur l'avait relancé en itération 1).
- openspec validate consulter-operations-import --strict : « Change 'consulter-operations-import' is valid ».
- Tâches : 47/47 cochées (`openspec instructions apply` : « All tracked tasks are complete »).
- Tests navigateur ciblés (`--testsuite navigateur --filter 'PanneauImportTest|PanneauLigneTest'`, base `app_test_navigateur`) : OK, 49 tests, 283 assertions. Cela comprend `testRG130ContenuPlusHautQueLEcran`, `testRG79ContenuPlusHautQueLEcran` et les tests de fermeture RG-137 (position conservée).
- composer test:navigateur complet : OK, 361 tests, 2167 assertions, code de sortie 0 (14 min 15 s), relancé par le contrôleur.
- Migration `Version20261208071812` : inchangée depuis l'itération 1 (réversible, vérifiée à blanc).
- Fichiers modifiés depuis l'itération 1 : `assets/styles/app.css`, `tests/Functional/OperationsIgnoreesTest.php`, `tests/Functional/PanneauImportTest.php`, `tests/Navigateur/PanneauImportTest.php`, `tests/Navigateur/PanneauLigneTest.php`. Ni `src/`, ni `templates/`, ni la proposition, ni les deltas n'ont changé.

## Couverture
Scénarios : 15/15 ; cas limites : 57/57.

Aucun manque.

## Points de l'itération 1
- [C1] Résolu : `html:has(dialog.panneau:modal) { overflow: hidden; }` (`assets/styles/app.css:691`). Les deux tests navigateur vérifient d'abord que la page est plus haute que la fenêtre. Ils envoient ensuite une vraie molette CDP sur le voile (20, 150), hors du panneau calé à droite, et vérifient que `window.scrollY` ne change pas. C'est la sonde qui, en itération 1, faisait passer `scrollY` de 0 à 600. Le panneau d'une ligne (RG-79) est couvert par la même règle. RG-137 reste vert.
- [C2] Résolu : `tests/Functional/PanneauImportTest::testRG131EnTeteOperationsSurTitres` vérifie « Opérations sur titres · Importé le 02/12/2026 14:05 » (13:05 UTC, heure de Paris).
- [C3] Résolu : `testRG135ImportAncienAvecIgnorees` vérifie le texte exact de `.explication` et son ordre avant `.vide-section`.
- [C6] Résolu : requête paramétrée (`WHERE import_id = ?`) dans `OperationsIgnoreesTest::testRG32SuppressionAvecLeDetail`.

## À corriger
Aucun.

## Remarques non bloquantes
- [C4] Volume : 10 000 opérations donnent environ 7 Mo de HTML et 2,7 s dans Chrome. La proposition accepte un affichage plus lent sans pagination ; ce temps est à montrer au donneur d'ordre à la recette.
- [C5] `templates/imports/liste.html.twig` : la classe `page-sous-panneau` est toujours posée sur chaque élément de premier niveau, et non sur un conteneur commun (D6). Un élément ajouté plus tard sans cette classe resterait visible sur la page de secours (RG-139). Suggestion : un `<div class="page-sous-panneau">` englobant.
- [C8] `overflow: hidden` sur `html` retire la barre de défilement de la page tant que le panneau est ouvert. Sous Windows, où la barre prend de la place, la page estompée se décale d'environ 15 pixels vers la droite à l'ouverture, puis revient à la fermeture. Ce décalage reste sous le voile et n'est contraire à aucune règle. `scrollbar-gutter: stable` sur `html` le supprimerait. Il est à juger à la recette.

## Écarts fonctionnels
Aucun.
