# Contrôle — alleger-accueil (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0 ; lint, PHP-CS-Fixer (337 fichiers) et PHPStan sans erreur ; 2 503 tests, 10 483 assertions, 4 min 43.
- Tests navigateur ciblés : `LignesACorrigerTest` relancé après les corrections, 23 tests verts. Les 11 autres classes, vertes à l'itération 1, n'ont pas été relancées : depuis, le seul code modifié est la visibilité de `typeDePoint()`.
- openspec validate --strict : valide.
- Tâches : 28/28 cochées.
- Tests corrigés mis à l'épreuve (copies hors dépôt, comportement altéré dans Chrome) :
  - sans repli sur le champ de recherche : `testRG248LigneRattachee` et `testRG248LigneMasqueeParLaRecherche` échouent ;
  - sans dépliage du message : `testRG248LignePasseeAuDelaDeLaCinquieme` échoue ;
  - liste qui perd son filtre à la fermeture du panneau : `testRG248LigneMasqueeParLaRecherche` échoue.
- Sondes de l'itération 1, sur 1 500 lignes tirées au hasard : frise d'une ligne identique à `main`, argent net engagé égal à un calcul indépendant.

## Couverture
Scénarios : 17/17 ; cas limites : 50/50.

Aucun manque.

## À corriger
Aucun point ouvert. Résolus :
- [C1] cas limite du rattachement depuis le message : `testRG248LigneRattachee`.
- [C2] liste toujours filtrée, panneau ouvert, après la saisie et après la fermeture : `testRG248LigneMasqueeParLaRecherche`.
- [C3] nombre à vérifier et quantité négative : `testRG247NombreAVerifierEtQuantiteNegative`.
- [C4] `typeDePoint()` privé ; `testRG167TypeDePoint` passe par `calculer()`, valeurs attendues inchangées.
- [C5] commentaire de `DivisionNonSuivieTest` corrigé.

## Remarques non bloquantes
- [C6] `assets/controllers/panneau_controller.js` — stockage refusé par le navigateur : « × » ne ferme pas le panneau, « Précédent » le ferme. Défaut déjà présent dans `main`, reporté à un `/feature`.

## Écarts fonctionnels
Aucun ouvert. [E1] tranché par l'analyste : le message se déplie et le reste (cas limite ajouté, test `testRG248LignePasseeAuDelaDeLaCinquieme`).
