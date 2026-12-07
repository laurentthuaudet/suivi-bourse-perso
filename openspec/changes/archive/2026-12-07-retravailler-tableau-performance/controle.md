# Contrôle — retravailler-tableau-performance (itération 1)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0 — lint (container, YAML, Twig, mapping) OK, PHP-CS-Fixer 0 fichier à corriger sur 161, PHPStan max « No errors », PHPUnit OK (1091 tests, 4063 assertions)
- composer test:navigateur (suite complète, lancée seule) : code de sortie 0 — OK (284 tests, 1506 assertions, 10 min 51 s), dont `ClicSurLaLigneTest` et `PanneauLigneTest::testRG82PageDeSecours` (7 tuiles)
- openspec validate --strict : « Change 'retravailler-tableau-performance' is valid »
- Tâches : 33/33 cochées (`openspec instructions apply`)
- Maquette : aucune image versionnée ni présente dans l'arbre de travail (`git ls-files` et `git status --ignored` sans .png/.jpg/.gif/.webp)
- Aucun `@phpstan-ignore`, `@var` de complaisance, cast dans `src/`, `dump`, `console.log` ni secret dans le diff ; les `(string) $crawler->attr()` des tests reprennent un usage déjà présent sur `main`

## Couverture
Scénarios : 20/20 ; cas limites : 46/46.

Aucun manque.

Points vérifiés à la lecture des tests :
- RG-112 « +69,4 pts » (Sumitomo, 86,13 % / 16,74 %) : la valeur exacte est prouvée par `tests/Unit/Twig/EcartCw8Test` (RG-103, même filtre `ecart` / `tendance_ecart`) ; la liste est prouvée sur « +10,0 pts » en vert, « -5,0 pts », « 0,0 pts », avec égalité au panneau (`ColonnesListeTest::testRG112Ecart`). Accepté : le scénario porte sur le mécanisme, la valeur est déjà couverte.
- RG-113 : clic sur case chiffrée, pastille, sous-ligne et marges de case, Ctrl/Cmd/clic du milieu (`window.open` intercepté, adresse avec tri), sélection à la souris, en-tête, Tab (3 appuis, 3 noms, `tr.tabIndex = -1`), Entrée puis fermeture, fermeture après clic hors du nom, historique (même nombre d'entrées), page de secours, sans JavaScript (`ClicSurLaLigneTest`, `ColonnesListeTest::testRG113*`).
- RG-114 : aucune bordure gauche/droite calculée sur `th`/`td`/`#lignes` dans les deux thèmes, traits horizontaux visibles, colonne figée à 360 px sans trait et masquant les cases (`ClicSurLaLigneTest::testRG114*`, `PresentationTest::testRG114SansBordureVerticale`).
- RG-68 : `.pastille.detenue`, `.pastille.soldee`, `td.rendement.*`, `td.statut .a-renseigner` ajoutés au test de contraste (`Navigateur/PresentationTest`). Contrôle à la main : détenue 9,1:1 (clair) / 8,9:1 (sombre), soldée 11,3:1 / 8,9:1.

## À corriger
Aucun point bloquant.

## Remarques non bloquantes
- [C1] `src/Performance/PerformanceLigne.php:38-39` — `joursDetention = 0` et `ecartCw8 = null` par défaut, renseignés après coup par `avecIndicateursListe()`. Aujourd'hui sans effet : le seul appelant de la liste (`LigneController::rendreLaListe`) passe par `Portefeuille::lignesDeLaListe()`, et `TriLignes`/`ListeLignes` ne reçoivent que ces lignes. Mais une `PerformanceLigne` issue de `Portefeuille::lignes()` affiche « moins d'un jour » et « — » sans erreur, et trie toutes les durées à égalité : même risque d'oubli silencieux que la remarque C3 du changement précédent. Suggestion : `?int $joursDetention = null` qui fait échouer `dureeTotale()` s'il n'est pas renseigné, ou un objet « ligne de la liste » distinct qui porte ces deux valeurs.
- [C2] `src/Performance/Portefeuille.php:50-56` — le docblock dit « la série du CW8 n'étant lue qu'une fois », mais la page de la liste la lit deux fois (`lignesDeLaListe()` puis `comparaisonCw8()`), trois fois avec un panneau ouvert (`panneau()`) : `SELECT jour, cloture FROM cours_cw8` complet à chaque fois. Coût faible à l'échelle annoncée, mais le commentaire est faux. Suggestion : lire la série une fois dans le contrôleur ou la garder dans `Portefeuille` le temps de la requête, sinon corriger le commentaire.
- [C3] `assets/controllers/liste_controller.js:115-125` — la garde de sélection ne vaut que pour le glisser. Un **double-clic** sur le code ISIN pour le sélectionner ouvre le panneau dès le premier clic, puisqu'aucun texte n'est encore sélectionné à ce moment. Le cas limite décrit la sélection « à la souris » et le test la prouve en glissant : conforme à la lettre, mais l'utilisateur peut être surpris. À regarder pendant la recette ; y remédier (attendre le délai du double-clic) retarderait chaque ouverture.
- [C4] `assets/controllers/liste_controller.js:120-123` — tout clic gauche avec un modificateur autre que Ctrl/Cmd (Maj, Alt) ouvre aussi un nouvel onglet. Sur le nom, Maj + clic ouvre une nouvelle fenêtre et Alt + clic télécharge le lien sous Windows. Écart minime, non décrit par les specs ; la tâche 4.1 mentionne Maj, pas Alt. Suggestion : limiter `window.open` à `ctrlKey || metaKey || shiftKey`.
- [C5] `garderLeClicDuMilieu` (mousedown) : jugé correct. Le `preventDefault` sur le bouton du milieu, hors lien et bouton, empêche seulement le défilement automatique, et le `auxclick` qui suit ouvre bien l'onglet (prouvé dans Chrome par `testRG113NouvelOnglet` « clic du milieu »). Rien à faire.

## Écarts fonctionnels
Aucun.
