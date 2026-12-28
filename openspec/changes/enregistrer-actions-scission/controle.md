# Contrôle — enregistrer-actions-scission (itération 1, partiel : groupe 1)

**Verdict du groupe 1 (schéma et quantités) : CONFORME**

Les groupes 2 à 10 ne sont pas codés et ne sont pas jugés ici : ce verdict ne vaut pas pour le changement entier.

## Preuves

- `composer quality`, étapes lancées à part par le coordinateur, journaux relus : lint, cs, phpstan et `openspec validate --all --strict` en code 0 ; PHPUnit 2545 tests, 10583 assertions, code 0.
- Relancés par le contrôleur : `ActionsRecuesQuantitesTest` (30 tests), `ActionsRecuesCalculTest` (5), `ActionsRecuesSchemaTest` et `DivisionNonSuivieTest` (20 ensemble), tous verts.
- Tests navigateur ciblés : sans objet, ni page ni JavaScript touchés.
- `openspec validate enregistrer-actions-scission --strict` : valide.
- Tâches : 7/7 cochées pour le groupe 1 (7/40 au total).
- Calcul indépendant des quantités : 60 000 lignes tirées au hasard (chaînes de 0 à 2 anciens titres, divisions, effets, réceptions, exclusions, dates souvent communes), aucun écart sur les quantités après achats et en fin de jour, les périodes, le capital max, les événements en attente et les nombres à vérifier. Sur les mêmes lignes sans réception, parcours identique à celui d'avant le changement ; flux et totaux identiques avec et sans réception.
- Neuf erreurs introduites volontairement, hors du dépôt, dans l'ordre du jour, le choix du titre, `avec()`, les distributions et l'exclusion : toutes détectées par les tests unitaires du groupe.
- Migration jouée `down` puis `up` sur `app_test`, dans une transaction annulée : seuls la table, la ligne sans opération et son rattachement disparaissent ; opérations et autres lignes intactes. Schéma et entités synchronisés, `app_test` et `app_test_navigateur` à jour.

## Couverture

Règles du groupe 1 (RG-09, RG-223, RG-255, RG-256) : scénarios 6/6 ; cas limites 10/10 (C37 à C46). L'affichage de ces chiffres à l'écran relève de la tâche 10.1.

Aucun manque.

## À corriger

Aucun point bloquant.

## Remarques non bloquantes

- [C1] `src/Portefeuille/Portefeuille.php:184` — le commentaire de `detenues()` dit qu'« une ligne sans aucune opération n'est pas détenue » : c'est faux depuis les actions reçues, et le test de lecture du portefeuille prouve le contraire. À reformuler : « sans opération ni action reçue ».
- [C2] `tasks.md`, annexe — elle compte 58 cas limites, la proposition en a 59 : « RG-261 — plusieurs réceptions le même jour » (C59) n'est rattaché à aucune tâche. À ajouter à la tâche 6.2 ; la tâche 6.1 renvoie encore à un écart sur leur ordre, tranché depuis. À faire avant le groupe 6.
- [C3] `tests/Unit/Portefeuille/Titres/ActionsRecuesQuantitesTest.php` — C40 cite « effet ou rattachement postérieur » : seul l'effet a un test de recalcul. Le code est commun et le calcul indépendant couvre les deux ; un cas de rattachement recalculé compléterait la preuve.
- [C4] `src/Repository/ActionsRecuesRepository.php:32` — la relecture en base écrase une modification non enregistrée d'une réception, de sa scission ou des deux titres. Aucun chemin actuel n'est concerné : le nettoyage des objectifs enregistre avant de relire, et les autres écritures lisent avant de modifier. À respecter dans les groupes 3 et 4 : `flush()` avant tout nouvel appel à `chaines()`.

## Écarts fonctionnels

Aucun.
