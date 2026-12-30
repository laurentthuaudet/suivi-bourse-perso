# Contrôle — alerter-ventes-et-quantites-incoherentes (itération 1, changement entier)

**Verdict : CONFORME**

## Preuves

- `composer quality` : lancé par le coordinateur, journal relu (postérieur à la dernière modification du code et des tests) : lint, cs et phpstan sans erreur, 2896 tests, 13217 assertions, code 0.
- Tests navigateur ciblés, lancés par le contrôleur : `LignesACorrigerPresentationTest`, 5 tests, 43 assertions, code 0. `PanneauLigneTest` et `LignesACorrigerTest`, lancés par le développeur, non relancés.
- `openspec validate alerter-ventes-et-quantites-incoherentes --strict` : valide ; `--all --strict` : 8/8.
- Tâches : 10/10 cochées.
- Sondes du contrôleur, hors du dépôt, données inventées :
  - 20 000 lignes tirées au hasard (exclusions, transferts avec ou sans montant, divisions, effets, actions reçues, ancien titre), comparées à un calcul indépendant de RG-270, RG-271, RG-247 et de leur masquage : aucun écart de motif, de date ni d'ordre ;
  - mêmes 20 000 lignes avec le code d'avant le changement : quantité, totaux, valeur, gain, performance, flux et périodes identiques ;
  - 15 erreurs introduites volontairement dans le calcul et les motifs : 14 détectées par les tests unitaires, voir [C1] ;
  - textes de RG-270, RG-271 et RG-272 identiques aux deltas au caractère près.
- Requêtes : aucun dépôt ni service d'accès aux données modifié ; les deux calculs ne lisent que des opérations déjà chargées. Temps, mesuré sur le calcul seul et non sur la page : 1,5 ms de plus pour 1 000 opérations d'une ligne, sur environ 20 ms.
- Accueil et panneau : même calcul (`CalculPerformance::ligne`), donc même date.
- Rendu, captures à 1280 et 360 pixels (accueil, panneau) : aucun débordement, texte lisible ; contraste de l'explication suffisant dans le thème sombre, seul mesuré.

## Couverture

Scénarios : 6/6 ; cas limites : 37/37.

Aucun manque.

Tests existants modifiés : dans `LignesACorrigerTest`, les deux seuls cas « vente antérieure à l'achat » prévus par la proposition. `LignesACorrigerPresentationTest` reçoit un test de plus.

## À corriger

Aucun point.

## Remarques non bloquantes

- [C1] `src/Portefeuille/Performance/VenteSansAchat.php:34` — un achat ou un transfert sans montant n'est pas compté comme un achat à 0,00 €, ce qui est juste, mais aucun test unitaire du changement ne le fixe : compter un montant absent pour 0 n'en fait échouer aucun. Ce cas n'est pas dans la proposition. Suggestion : un cas « transfert entrant sans montant » dans `testRG270`.
- [C2] À 360 pixels, le « ; » entre deux motifs peut se trouver en début de ligne. Séparateur existant, non modifié par ce changement.

## Écarts fonctionnels

Aucun.
