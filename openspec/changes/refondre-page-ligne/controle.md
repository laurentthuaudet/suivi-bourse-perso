# Contrôle — refondre-page-ligne (itération 3)

**Verdict : CONFORME**, avec une réserve : l'instabilité de l'ouverture des boîtes dans la suite navigateur (voir « Réserve »).

## Preuves
- composer quality : code de sortie 0 (lint OK, CS 0/132, PHPStan « No errors », PHPUnit OK 809 tests, 2854 assertions), relancé par le contrôleur.
- openspec validate --all --strict : 6 passés, 0 échec.
- Tâches : 39/39 cochées.
- composer test:navigateur : non relancé en entier (consigne) ; vert selon le coordinateur (218 tests, 1087 assertions). Relancés par le contrôleur : `testRG80RatioSurLigneSupprimee` et `testRG73EntreeAvecJavaScript`, OK (2 tests, 15 assertions).

## Couverture
Scénarios : 32/32 ; cas limites : 81/81.

Aucun manque.

## Points des itérations précédentes
- [C1] Résolu (itération 2) : `testRG80EchapApresRechargement` suit le chemin du défaut (`cancel` non annulable mesuré) et échouait sur l'ancien code.
- [C2] Résolu : le code (itération 2) et maintenant le test (C7).
- [C3] à [C6] Résolus (itération 2).
- [C7] Résolu : `testRG80RatioSurLigneSupprimee` vérifie le titre « Imports », l'absence de `#liste-lignes` et `#menu-imports[aria-current=page]`. Ce sont exactement les éléments qui distinguent le défaut (adresse `/imports` mais liste toujours affichée, mesuré en itération 2). Le développeur l'a vu échouer avec le défaut.
- [C8] Résolu : commentaire corrigé.

## Diagnostic laissé dans `NavigateurTestCase::ouvrir()`
Propre et sans effet sur ce qui est vérifié :
- même enchaînement qu'avant : `attendreBoitePrete()` puis clic, comme `cliquerOuvreur()` ;
- aucune pause fixe ;
- écouteurs en capture qui ne font qu'écrire, sans `preventDefault` ;
- journal en `sessionStorage`, qui survit justement à un chargement complet de `/import` ;
- l'exception d'origine est conservée en `previous`.

La clé `journal` n'entre en conflit avec aucune clé de l'application (seule `panneau-pousse` existe).

## Réserve : instabilité de l'ouverture des boîtes
- **Aucune transmission d'état d'une classe de tests à l'autre.** Panther quitte le navigateur à la fin de chaque classe (`PantherTestCaseTrait::stopWebServer()` → `quit()`), donc `sessionStorage`, l'historique et l'état de Turbo repartent à neuf.
- **Ni d'un test à l'autre dans une même classe.** Chaque test commence par un chargement complet (`remettreLeNavigateurAZero()` → `request('/imports')`), qui réévalue les modules : `historiqueArrete` et `Turbo.session.history` repartent à neuf. Le drapeau `panneau-pousse` est lié à la clé d'une entrée d'historique et ne peut pas correspondre à une nouvelle entrée.
- **Code relu.**
  - Le seul chemin qui charge entièrement `/import` est le repli RG-43 de `boite_controller.js:134` (`responseHTML.catch(() => location.assign(...))`, réponse coupée). Il est antérieur au changement (commit 6692a5d).
  - `#remplacerLaPage` n'agit que si le panneau est ouvert, sur `turbo:frame-missing` du cadre `boite`.
  - Les écouteurs de `panneau_controller.js` filtrent sur le cadre `panneau`.
  - Rien n'annule une requête du cadre `boite`.
- **Mesure (test jetable hors dépôt, supprimé), 210 ouvertures par `ouvrir()`, 0 échec :**
  - 120 ouvertures des trois boîtes (import depuis la liste, ratio depuis le panneau, suppression) ;
  - 90 ouvertures juste après un panneau ouvert, sans fermeture ou fermé par Échap.
- **Écart branche / main pas significatif.** Avec un échec par suite sur quatre environ côté branche, zéro échec en quatre suites sur main arrive environ une fois sur trois par hasard.
- **Conclusion.** Aucune cause liée au changement n'est trouvée. L'hypothèse la plus plausible est une réponse coupée par le serveur de test, qui déclenche le repli RG-43 existant. Le journal laissé dans `ouvrir()` permettra de la confirmer au prochain échec : `turbo:before-fetch-response` puis `beforeunload`, sans `turbo:frame-render`.

## À corriger
Aucun.

## Remarques non bloquantes
- [C9] Si l'instabilité réapparaît, joindre le journal du message d'échec et traiter la cause dans un changement séparé, en circuit court. Garder le diagnostic tant qu'elle n'est pas expliquée.
- [C10] L'annonce prématurée de `liste_controller.js` (`saisie()` n'annule pas le minuteur de la première annonce) est antérieure au changement, à traiter en `/feature`.

## Écarts fonctionnels
Aucun.
