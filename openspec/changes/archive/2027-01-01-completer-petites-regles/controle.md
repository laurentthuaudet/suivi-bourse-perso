# Contrôle — completer-petites-regles (itération 1)

**Verdict : CONFORME**

## Preuves

- `composer quality`, lancé par le coordinateur, journal relu (non relancé) : code 0 ; lint, cs et phpstan sans erreur, 2943 tests, 14048 assertions.
- Tests ciblés relancés par le contrôleur (`NumeroDemesureTest|PointFinalTest|SaisieEffetsTest|AnnulationActionsRecuesTest`) : 118 tests, 1562 assertions, verts.
- Tests navigateur ciblés, motif `PositionDeLaListeTest|MenuLateralTest|ExclusionOperationTest|EcrituresPanneauEffetTest|BoutonsDuPanneauTest` : 66 tests, 394 assertions, code 0.
- `openspec validate completer-petites-regles --strict` et `--all --strict` : valides (8/8).
- Tâches : 7/7 cochées.
- Défauts introduits volontairement, puis retirés (empreintes de `git diff` et des fichiers nouveaux identiques avant et après), tous détectés :
  - RG-273 : écouteur neutralisé (17 échecs) ; paramètre `reception` oublié (1 échec) ;
  - RG-227, RG-258 : point toujours ajouté (7 échecs, sur les deux messages) ;
  - RG-274 : icône peu contrastée menu fermé, icône peu contrastée au survol, fond du menu trop proche du contour : échec dans les deux thèmes à chaque fois ;
  - RG-79 : position non retenue ; ancienne position rétablie après la suppression de la ligne.

## Couverture

Scénarios : 7/7 ; cas limites : 20/20.

Aucun manque.

## Revue

- RG-273 : les 16 routes à numéro de `src/Controller/` sont couvertes et testées, GET et POST, ainsi que `effet` et `reception`, seuls numéros lus après le « ? ». L'écouteur passe après le routage et avant la lecture en base. Numéros existants, numéros précédés de zéros et valeurs non numériques : inchangés. Jeton des boutons et des formulaires : non touché, contrôlé dans le même ordre. Page d'erreur (sans paramètres de route) et profileur (jeton de six caractères) : non concernés.
- RG-227, RG-258 : ce sont les deux seuls messages où un nom d'instrument est directement suivi d'un point.
- `PositionDeLaListeTest` : attend la fin de la visite, sans délai fixe.

## À corriger

Aucun point.

## Remarques non bloquantes

- [C1] `tests/Navigateur/ExclusionOperationTest.php`, `testRG93PositionDeLaListeConservee` : fait désormais double emploi avec `PositionDeLaListeTest`, qui couvre « Exclure » et tous les autres boutons. Il peut être supprimé.
- [C2] `tests/Navigateur/PositionDeLaListeTest.php` : la position après fermeture du panneau n'est vérifiée qu'une fois, à la fin de l'enchaînement, et non après chaque bouton. Suffisant, car la fermeture est la même pour tous.
- [C3] `assets/controllers/panneau_controller.js:222` : le commentaire ne cite que l'exclusion et la réintégration, alors que le code vaut pour tous les boutons sans boîte de dialogue. Antérieur au changement.

## Écarts fonctionnels

Aucun. L'écart avec RG-80 après une boîte de dialogue est hors périmètre, sur décision du donneur d'ordre.
