# Contrôle — comparer-au-cw8 (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0, OK (1005 tests, 3805 assertions), relancé par le coordinateur ; à l'itération 1 relancé par moi, code 0 (lint, CS, PHPStan niveau max sans erreur, 1004 tests)
- composer test:navigateur : code de sortie 0, OK (265 tests, 1357 assertions, 10 min 24), suite complète lancée seule
- openspec validate comparer-au-cw8 --strict : « Change 'comparer-au-cw8' is valid »
- Tâches : 39/39 cochées
- Schéma en phase, migration `Version20261206085409` réversible (`down` = `DROP TABLE cours_cw8`) ; aucun appel réseau en test ; aucun `@phpstan-ignore`, `@var` ou cast de complaisance dans `src/` ; aucun `dump` ni secret (vérifiés à l'itération 1, non touchés depuis)

## Couverture
Scénarios : 17/17 ; cas limites : 40/40.

Aucun manque.

## Points de l'itération 1
- [C0] Résolu : `composer test:navigateur` vert en suite complète (lancé seul). Les deux rouges de l'itération 1 (`ResultatDesActionsTest`, `turbo:fetch-request-error` à l'envoi du ratio, chemin sans code du changement) ne se reproduisent pas ; le développeur rapporte 2/2 verts sur la branche et 2/2 sur `main`. Instabilité intermittente rattachée à C9 de `suivi.md`.
- [C1] Résolu : `ComparaisonCw8Test::testRG108XirrDuPortefeuilleSansSolution` (flux de signes opposés sans solution : « — », sans écart ni date).
- [C2] Résolu : `TriFiltreListeTest::chiffres()` compare aussi `cw8`.
- [C3] Résolu : `PerformanceLigne::fluxOperations` obligatoire.
- [C4] Résolu : `design.md` a une section « Écarts d'implémentation » et ses Open Questions sont soldées.
- [C5] Résolu : branche défensive commentée.
- [C6] Sans objet : couverture assurée par `YahooHistoriqueCw8Test::testRG106Requete` avec le test fonctionnel, justification notée dans `design.md` (D6).

## À corriger
Aucun.

## Remarques non bloquantes
- [C7] `composer test:navigateur` : deux suites complètes rouges sur trois à mon poste pour ce changement (itération 1), puis verte. L'échec touche un chemin qui n'exécute pas le code du changement ; le développeur a eu 2 suites vertes sur 2 sur `main` comme sur la branche, donc le lien avec le changement n'est pas établi, mais l'instabilité n'est pas expliquée non plus. À suivre par C9 de `suivi.md` (traitement par `/feature`), hors de ce changement.

## Écarts fonctionnels
Aucun.
