# Design

## Context

Voir `proposal.md`. La liste calcule aujourd'hui, pour la frise du portefeuille, la courbe de valeur de **toutes** les lignes (tous les cours, toutes les divisions publiées, tous les états, un taux par devise). RG-249 n'a besoin que d'une date par ligne détenue, et seulement si la source des cours a publié une division pour elle.

## Goals / Non-Goals

**Goals:** une seule définition de RG-189 pour la frise d'une ligne et le message ; une liste au nombre de requêtes constant et jamais plus lente qu'aujourd'hui ; retour de la sélection clavier qui survit au remplacement de la page par une écriture du panneau.

**Non-Goals:** aucun changement de schéma, aucune valeur mise en cache ou stockée, aucune modification de la frise d'une ligne à l'écran.

## Decisions

### D1 — RG-249 : le diagnostic de `ValeurDeLaLigne`, sans la courbe

`ValeurDeLaLigne` est coupée en deux : les contrôles (ratio manquant, aucune période, ancien titre, cours, taux, concordance des divisions) puis le tracé. Une méthode publique `divisionNonSuivie(...): ?\DateTimeImmutable` enchaîne les contrôles et la recherche de la plus ancienne division sans paire pendant une détention, sans tracer. `calculer()` (frise d'une ligne) passe par les mêmes. « Courbe absente » implique donc « pas de motif » sans règle recopiée.

Écartés : recalculer la courbe complète pour chaque ligne (le coût d'aujourd'hui, inutile) ; refaire la comparaison des divisions dans le service du message (deux définitions de RG-189) ; stocker la date à l'actualisation (schéma, et elle périme à chaque import, exclusion ou effet saisi).

### D2 — Lire les cours des seules lignes candidates

Candidate : détenue, sans événement de titres en attente, **avec au moins une division publiée**. Ordre des lectures : `divisionsParLigne()` (1 requête) ; sans candidate, rien d'autre ; sinon `series(list<int> $ids)` (1 requête, `WHERE ligne_id IN (:ids)`), `EtatHistoriqueLigneRepository::tous()` (1), un taux par devise étrangère des candidates. Le nombre de requêtes ne dépend pas du nombre de lignes. La série d'une ligne est libérée après son diagnostic.

Écarté : lire seulement les bornes (`bornes()`) ; le contrôle du taux porte sur le jour du cours retenu au début de la détention, qu'elles ne donnent pas.

### D3 — Motifs : calcul pur, à part du contrôleur et du gabarit

`App\Portefeuille\Liste\Intervention\LignesACorriger::composer(list<PerformanceLigne>, array<int, \DateTimeImmutable> $divisionsNonSuivies)` (clé `spl_object_id` de la ligne) rend les lignes qui ont un motif, triées (RG-250), chacune avec ses motifs en texte dans l'ordre de RG-246. `ListeDuPortefeuille::$aCorriger` remplace `$frise`. La comparaison de RG-247 (au moins 0,01 action manquante, quantité <= -0,01) va dans `QuantiteDetenue::manqueDesActions()`, seule classe qui compare une quantité.

### D4 — RG-250 : tout est rendu par le serveur, masqué par CSS

Le serveur rend toutes les lignes et le bouton. Sous `@media (scripting: enabled)`, les lignes au-delà de la cinquième sont masquées tant que le bloc n'a pas la classe `tout-affiche`, que pose un petit contrôleur `lignes_a_corriger_controller.js`. Sans JavaScript, tout est visible et le bouton ne l'est pas. Pas de saut à l'affichage, et la position de défilement rétablie par le panneau ne dépend pas du moment où Stimulus se connecte.

Écartés : masquer au `connect()` (la liste entière apparaît puis se replie) ; `<details>` (ce n'est pas le bouton de RG-250, et son libellé reste une fois ouvert).

RG-251 : le dépliage est retenu en `sessionStorage` (`lignes-a-corriger-depliees`) et réappliqué à la connexion du contrôleur ; il survit ainsi aux écritures du panneau, à « Actualiser les cours », à « Importer » et au rechargement. Le contrôleur `menu`, présent sur chaque page, l'efface quand une autre entrée du menu porte `aria-current` et au clic sur « Lignes » ; les pages de secours, sans entrée courante, ne l'effacent pas. Stockage refusé : le dépliage vaut pour la page en cours. Écarté : un paramètre d'adresse, que chaque formulaire et redirection devrait reporter.

### D5 — RG-248 : l'origine est retenue en `sessionStorage`

Au clic sur un nom du message, `panneau_controller.js` retient l'identifiant de la ligne cliquée (`panneau-message`) ; un clic ailleurs sur un lien de panneau l'efface, comme une page servie sans panneau ouvert. La clé survit au remplacement de la page (exclusion, ratio, effet saisi), pas la valeur en mémoire du contrôleur.

À la fermeture, si la clé est là : nom dans le message (le bloc est déplié si ce nom est masqué), sinon nom dans le tableau, sinon champ « Rechercher une ligne » (ligne masquée par la recherche, ou disparue par rattachement : le panneau affiche alors une autre ligne, c'est pourquoi on retient la ligne **cliquée**). La clé est alors effacée.

Sans la clé, le nom cherché est **hors** du message : le sélecteur actuel `a[data-panneau-lien][data-panneau-id]` prendrait sinon le lien du message, placé avant le tableau.

Écarté : `history.state`, que Turbo réécrit à chaque remplacement.

## Risks / Trade-offs

- [Le message et la frise divergent] → un seul code (D1) et un test fonctionnel qui compare leurs dates.
- [Beaucoup de lignes candidates : lecture de plusieurs années de cours] → au pire le coût actuel, sans le tracé.
- [`scripting: enabled` mais contrôleur en échec : le bouton ne répond pas] → les lignes restent dans le tableau.
- [Une division à ratio non entier laisse un résidu de quantité négatif infime] → RG-247 ne signale qu'à partir de 0,01 action manquante ; le statut « Soldée » ne change pas.
