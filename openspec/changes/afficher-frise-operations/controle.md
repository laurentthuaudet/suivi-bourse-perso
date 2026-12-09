# Contrôle — afficher-frise-operations (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0 ; lint OK, cs : 0 fichier sur 236 à corriger, phpstan : aucune erreur, PHPUnit : OK (1682 tests, 6482 assertions).
- Tests navigateur ciblés (`TEST_TOKEN=_navigateur php bin/phpunit --testsuite navigateur --filter …`) :
  - `FriseLigneTest`, 6 passages de suite après correction : 6 verts (15 tests, 91 assertions chacun) ; aucun chromedriver résiduel avant les passages.
  - `PanneauLigneTest|ExclusionOperationTest|PageDeSecoursTest|ThemeTest` : OK (79 tests, 303 assertions) à l'itération 1 ; aucun fichier les concernant n'a changé depuis (seuls `tests/Navigateur/FriseLigneTest.php` et `design.md` ont été modifiés).
- openspec validate --strict : `Change 'afficher-frise-operations' is valid`.
- Tâches : 46/46 cochées.

## Couverture
Scénarios : 15/15 ; cas limites : 70/70.

Aucun manque.

Vérifications demandées à l'itération 1, toujours valables : non-régression RG-101 à RG-105 (tests CW8 existants inchangés et verts, `PlacementCw8` reprend le même calcul) ; concordance chiffre clé CW8 / frise (mêmes parts, même date de fin que RG-102) ; textes conformes aux deltas ; sans JavaScript et échec du dessin ; thèmes ; écran de 360 pixels ; accessibilité.

## Points résolus
- [C1] Résolu : `attendrePanneauOuvert()` (boîte `dialog.panneau` ouverte) avant tout geste dans le panneau, y compris dans `testRG166DeuxPanneauxSuccessifs` ; 6 passages verts sur 6 (4 échecs sur 7 à l'itération 1).
- [C2] Résolu : achat de « Deuxans » daté d'aujourd'hui (Paris) moins 23 mois ; le test ne dépend plus de la date du jour.
- [C3] Résolu : avec Chart.js bloqué, « Exclure » puis « Réintégrer » (message et nombre de flux vérifiés), puis « Saisir le ratio » sur une ligne avec division sans ratio (boîte ouverte attendue).
- [C6] Résolu : « aujourd'hui » du test pris à l'heure de Paris, comme l'application.
- [C8] Résolu : section « Écarts constatés à l'implémentation » dans `design.md` (ordre des échelles, repérage manuel des points, `clip: false`, conteneur caché, forme vide de `donnees()`).

## Remarques non bloquantes
- [C4] RG-172, courbe non tracée : l'absence de la ligne « CW8 à flux identiques » dans l'infobulle du point « Valeur actuelle » est prouvée côté données seulement (test unitaire, `cw8: null`) ; la branche de `infobulleDeLaValeur()` n'est pas exercée dans le navigateur.
- [C5] RG-168 (« Elle disparaît comme celle de RG-129 ») : la fermeture quand la souris quitte la frise n'est pas testée ; le toucher ailleurs et le maintien après relâchement tactile le sont.
- [C7] `src/Portefeuille/Panneau/Frise/FriseLigne.php:139` : le calcul instancie `App\Twig\FormatExtension` pour les formats `montant` et `actions` ; permis par le design, mais une petite classe de formats partagée découplerait le calcul de Twig.

## Écarts fonctionnels
Aucun.
