# Contrôle — importer-plusieurs-fichiers (itération 2)

**Verdict : CONFORME**

## Preuves

Relancées par le contrôleur le 02/12/2026, après les corrections, sans rien en parallèle hormis des lectures de fichiers.

- `composer quality` (17:47) : code 0 ; 501 tests, 1 905 assertions, PHPStan et style sans erreur.
- `openspec validate importer-plusieurs-fichiers --strict` : valide ; `--all --strict` : 5/5.
- Tâches : 42/42 cochées.
- `composer test:navigateur`, 124 tests. Tous les passages complets du contrôleur :

| Itération | Heure | Code | Résultat |
|---|---|---|---|
| 1 | 16:55 | 2 | `ResultatDesActionsTest::testRG44RatioRefuse` (« 0 ») : délai dépassé ; commandes de lecture lancées en même temps |
| 1 | 17:02 | 2 | `PageDeSecoursTest::testRG43SecoursSuppression` : délai dépassé ; `monolog.yaml` modifié pendant le passage |
| 1 | 17:07 | 0 | 430 assertions |
| 2 | 17:49 | 0 | 430 assertions |
| 2 | 17:53 | 0 | 430 assertions |

- **Nombre de tests** : 495 avant les corrections, 501 après, soit 4 cas ajoutés pour C1 et 2 pour C7. Aucun test disparu. Le « 493 » du développeur ne correspond à aucune mesure du contrôleur ni du coordinateur.
- **Nombre d'assertions navigateur** (430 ici, 431 et 432 chez le développeur) : `PannesEtTraitementTest::observerPendant()` affirme à chaque tour d'une boucle d'environ 250 ms, pendant une durée fixe. Le nombre de tours dépend de la vitesse de la machine (42 et 44 assertions pour les deux tests les plus longs). Explication tirée de la lecture : les trois passages verts du contrôleur ont le même nombre d'assertions test par test. Ce fichier n'est pas modifié par ce changement, et la condition vérifiée est toujours la même.
- `config/packages/monolog.yaml` : commité à part par `f5ebde4`, hors de ce changement. `doctrine.yaml`, la page « Imports » et l'historique ne sont pas modifiés.

### Essai de charge (non relancé : accord pour un essai unique)

Chiffres **du développeur** (`tasks.md` 7.1) : 13 fichiers, 129 987 opérations, 300 codes ISIN, 6 060 665 octets.

| | Durée | Mémoire utilisée (pic) | Mémoire réservée (pic) |
|---|---|---|---|
| 1er envoi | 25,6 s | 187 Mo | 358 Mo |
| 2e envoi, tout ignoré | 20,9 s | 179 Mo | 200 Mo |

- **Méthode** : recevable. Le chiffre à comparer au seuil de 450 Mo et à `memory_limit` (512 Mo) est la mémoire **réservée**, 358 Mo, car c'est elle que PHP limite. Seuil respecté, marge de 92 Mo.
- **Recoupé par le contrôleur** (itération 1, en lecture seule) : durées d'environ 25 s et 20 s par l'index du profileur et `dev.log` ; liste des lignes à 3,2 s et 308 Mo ; lignes d'index des deux envois présentes, donc profils enregistrés ; aucune ligne « ZZ… » dans `app`.
- **Non recoupé** : la mémoire des deux envois, le développeur ayant supprimé leurs fichiers de profil ; la suppression des données fictives dans `app_test_navigateur`, que les tests navigateur vident.
- **Non mesuré** : 15 fichiers, plus de 300 codes ISIN, transferts en devise, envoi proche de 8 Mo.
- `OrdreDeTraitement` a changé depuis l'essai (C4, comparaison des empreintes) : sans effet sur ces mesures.

## Couverture

Scénarios : 12/12 ; cas limites : 34/34.

Aucun manque.

## À corriger

Rien.

Points de l'itération 1, vérifiés dans le code et les tests :

- [C1] Résolu : `testRG54PremierSansSymboleSecondPlusAncien` et `testRG54PremierAvecSymboleSecondPlusRecent`, dans les deux ordres d'envoi, distinguent le premier remplacement, la fusion des fichiers et l'ordre inversé ; suppression préalable ajoutée au test d'équivalence.
- [C2] Résolu : le verrou est observé avant les lots et au dernier enregistrement, après les lots.
- [C4] Résolu : `strcmp()` sur les empreintes.
- [C6] Résolu : `tasks.md` 7.1 déclare le troisième POST et la suppression des profils par le développeur.
- [C7] Résolu : les deux ordres de traitement sont exercés, avec les nombres par import.
- [C8] Résolu : `id_courtier` est comparé, sans son préfixe.

Déclarations du développeur, non refaites par le contrôleur (elles demandent de modifier le code) : sur un code volontairement cassé, 7 échecs (nom à remplacer réinitialisé entre fichiers), 32 échecs (ordre inversé) et un échec (verrou libéré avant le dernier enregistrement) ; code restauré, contrôlé par md5sum. La relecture de `ImportOperations.php` et `OrdreDeTraitement.php` ne montre aucun reste de ces essais.

## Remarques non bloquantes

- [C3] Tests navigateur : deux échecs par délai dépassé à l'itération 1, cause **non établie**, non reproduits ensuite (trois passages verts de suite du contrôleur ; deux du développeur, selon lui). Aucun passage de comparaison sur `main`. À surveiller.
- [C5] `LigneRepository::parIsin()` reçoit les codes ISIN de tout l'envoi, un paramètre chacun ; PostgreSQL en accepte 65 535 par requête. Au-delà, erreur attendue et rien d'importé. Non essayé, irréaliste pour un portefeuille.
- [C9] `testEquivalenceAvecDesImportsSuccessifs` : le dernier fichier (2027, avec nom et symbole) écrase l'effet de RG-39 et RG-40 sur l'état final comparé. Sans conséquence, les deux tests de C1 les couvrent.

## Écarts à design.md déclarés par le développeur

Tous acceptés : `OrdreDeTraitement` ; `ControleFichier` avec `mimeTypesMessage` (RG-02) ; `ErreursFormulaire::effacerLesErreursDuChamp()` ; `OperationLue::cle()` avec des chaînes ; concurrence testée sans HTTP, le verrou étant dans le service.

## Écarts fonctionnels

Aucun.
