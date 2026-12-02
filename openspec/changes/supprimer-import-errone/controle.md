# Contrôle — supprimer-import-errone (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0 (lint, cs, PHPStan max sans erreur, 332 tests, 1288 assertions)
- openspec validate --strict : valide (changement, et `--all` : 4/4)
- Tâches : 13/13 cochées

## Couverture
Scénarios : 13/13 ; cas limites : 37/37. Aucun manque.

## Points de l'itération 1
- [C1] Résolu : `testRG32ReimportDivisionSansRatio` (ratio 10 saisi, suppression, réimport : 1 importée, 0 ignorée, division sans ratio).
- [C2] Résolu : `testRG30FichierRefuse` en trois jeux (RG-02, RG-03, RG-20).
- [C3] Résolu : « Supprimer » et « Annuler » sont de vrais boutons (formulaires GET, sans effet) ; tests adaptés.
- [C4] Résolu : doublon RG-05 retiré, `ImportTest::testRG05DeuxAchatsDuMemeTitre` reste.
- [C5] Résolu : `testRG32FluxRestantsAvecTaux` (20,00 %).
- [C6] Résolu : `testRG32ImportToutIgnore` (0 et 0, 9 opérations de l'autre import conservées).
- [C7] Résolu : `idsLignesDeLImport` lève une exception si un identifiant n'est pas entier.
- [C8] Résolu : `TypeImport::libelle()`, docblock d'`importNvidia`, import de `DataProvider`.

## À corriger
Aucun. Pas de régression trouvée dans les corrections.

## Remarques non bloquantes
- [C9] Adresse forgée avec un identifiant hors des bornes de PostgreSQL : erreur 500, confirmée en environnement de test (GET seuls) sur `/imports/99999999999/suppression` et `/ligne/99999999999`. Sur `main`, `/ligne/{id}` passe par le même résolveur Doctrine, qui échoue pendant la requête, avant de tenir compte de l'argument nullable : comportement préexistant (par lecture, `main` non exécutée). Inaccessible depuis l'interface ; à traiter à part si souhaité, pour toutes les routes.

## Écarts fonctionnels
Aucun
