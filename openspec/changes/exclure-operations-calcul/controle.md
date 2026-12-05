# Contrôle — exclure-operations-calcul (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0 (lint OK, CS 0 fichier à corriger, PHPStan sans erreur, PHPUnit OK 910 tests, 3558 assertions), relancé par le contrôleur.
- composer test:navigateur : code de sortie 0, OK 264 tests, 1357 assertions (10 min 18 s), relancé par le contrôleur.
- openspec validate exclure-operations-calcul --strict : « Change 'exclure-operations-calcul' is valid ».
- Tâches : 37/37 cochées.

## Couverture
Scénarios : 16/16 ; cas limites : 52/52.

Aucun manque.

## Points de l'itération 1
- [C1] Résolu : position de la liste mémorisée à l'envoi (sessionStorage), rétablie à l'arrivée ; `tests/Navigateur/ExclusionOperationTest::testRG93PositionDeLaListeConservee` vérifie la position après l'exclusion et après la fermeture.
- [C2] Résolu : `role="status"` retiré de `#messages-panneau`, région `#annonce-panneau` (`sr-only`) servie vide puis remplie par le contrôleur ; vérifiée vide côté serveur (test fonctionnel) et remplie dans Chrome (test navigateur).
- [C3] Résolu : injoignable et erreur interne testés pour « Exclure » et « Réintégrer » (fournisseur de données).
- [C4] Résolu : « Modifier le ratio » d'une division exclue, tri par colonne, symbole inchangé, capital max après un seul achat exclu (trois tests fonctionnels).
- [C5] Laissé (voir ci-dessous).
- [C6] Résolu : `PerformanceLigne::$nombreExclues` sans défaut, aides de test mises à jour.
- [C7] Laissé, accepté (focus par donnée de session à usage unique).
- [C8] Laissé (lisibilité).

## À corriger
Aucun.

## Remarques non bloquantes
- [C5] Le test d'opacité de RG-96 lit `app.css` par expression régulière : il ne prouve pas le contraste de 4,5 pour 1 ; à confirmer en recette (mode clair et sombre, mention en italique).
- [C8] `ElementHistorique::$division` duplique `$operation` pour une division. Lisibilité seulement.
- [C9] `assets/controllers/panneau_controller.js` — la clé `panneau-defilement` n'est retirée qu'à la prochaine ouverture du panneau avec la page. Si l'envoi échoue (application injoignable, erreur interne) ou aboutit à la liste sans panneau (RG-37), elle reste en sessionStorage : un rechargement ultérieur d'une page de panneau, dans le même onglet, défilera la liste à cette ancienne position. Sans perte ni erreur ; la retirer aussi dans `#afficherUneErreur` et quand le contrôleur se connecte sans panneau ouvert suffirait.

## Écarts fonctionnels
Aucun.
