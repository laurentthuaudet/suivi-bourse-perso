# Contrôle — rendre-accueil-lisible (itération 3)

**Verdict : CONFORME**

## Preuves

- `composer quality` : code 0, 575 tests, 2161 assertions (relancé par le coordinateur, `var/quality.log`).
- `composer test:navigateur` : code 0 trois fois de suite, 164 tests (relancé par le coordinateur, `var/navigateur-1.log` à `-3.log`).
- `openspec validate rendre-accueil-lisible --strict` : valide (relancé par le contrôleur).
- Tâches : 50/50 cochées (groupes 1 à 10).
- Mutations du CSS rejouées par le contrôleur : une copie de `tests/Navigateur/PresentationTest.php` placée hors du dépôt injecte une règle mutante dans chaque page (base `app_test_navigateur` seule). Le témoin, une règle sans effet, laisse passer les 9 tests visés. Chaque mutant fait échouer le test de son point :
  - C12, nom du fichier choisi estompé pendant le traitement : `testRG68PendantLeTraitement` échoue (import, thème clair).
  - C14, fond trop clair au survol de « Confirmer la suppression » : `testRG68ContrastesAuSurvol` échoue dans les deux thèmes (3,24).
  - C15, plus de coupure du nom de fichier dans le tableau « Imports » : `testRG67NomDeFichierDansLeTableauDesImports` échoue (2 lignes au lieu de plus de 3).
- Mutants de `CalculPerformance` (itération 2) : tous détectés.

## Couverture

Scénarios : 26/26 ; cas limites : 46/46.

Aucun manque.

## À corriger

Aucun point bloquant.

## Points des itérations précédentes

- C1, C2, C5 à C11 : résolus (itération 2).
- C3 : résolu, RG-67 et RG-68 compris (mutations ci-dessus).
- C4 : résolu, le survol est mesuré (`testRG68ContrastesAuSurvol`).
- C12 : résolu, seul `::file-selector-button` est estompé.
- C13 : résolu ; `PannesEtTraitementTest::testRG68BoutonsRedevenusActifs` couvre le refus (boîte d'import), l'absence de réponse et l'erreur interne (trois boîtes), dans les deux thèmes.
- C14 : résolu, couleurs de survol explicites, plus de filtre.
- C15 : résolu.
- C16 : résolu.

## Remarques non bloquantes

- [C17] Tests navigateur, attente de fin des actions. Les trois nouveaux tests sont sûrs quand ils passent : seul `testRG68PendantLeTraitement` déclenche une vraie action, et il attend `attendreBoiteFermee()`, donc la réponse du serveur. `testRG68BoutonsRedevenusActifs` n'envoie à l'application qu'un refus immédiat, les pannes vont au faux serveur. `testRG68ContrastesAuSurvol` survole sans rien envoyer. Mais si une vérification échoue avant cette attente, l'action continue sur le serveur et le `TRUNCATE` du test suivant s'interbloque avec elle (reproduit par mutation : DeadlockException dans le test suivant).
  - Une erreur réelle de ce type figure dans `var/log/test.log` à 17:35:41 (heure de Paris) : suppression de l'import n° 2 interbloquée.
  - À ce moment, `src/Performance/*.php` avait été réécrit (17:35:00), et des captures ont été prises à 17:37 : un autre processus touchait probablement la même base. Cause non établie.
  - Piste : attendre la fin des requêtes du serveur avant d'effacer la base (verrou ou attente dans `setUp`/`tearDown`), et ne jamais lancer deux processus sur `app_test_navigateur` en même temps.
- [C18] `contrastesInsuffisants` lit les couleurs calculées sans tenir compte de `filter` : un éclaircissement par filtre passerait inaperçu. Il n'y en a plus dans `app.css`.

## Écarts fonctionnels

Aucun.
