# Design

## Context

Voir `proposal.md`. Ce qui oriente la solution :

- `Portefeuille` est le seul point d'entrée des calculs. Liste, portefeuille actuel, objectifs et actualisation des cours partent de `lignes()` ou `liste()` ; le panneau, de `panneau()` ; le nettoyage des objectifs, de `detenues()`. Tout y passe par `OperationsLigne`.
- La quantité est parcourue jour par jour à **deux** endroits, avec la même règle : `QuantiteDetenue::parcourir()` et `PeriodesDetention::calculer()`.
- Cours, historique, divisions publiées et objectifs sont liés à `ligne.id`, avec `ON DELETE CASCADE`.
- Toute écriture d'opérations passe par `EcritureOperations` : verrou, transaction, puis nettoyage des objectifs (RG-153).
- Volume : un utilisateur, moins de dix saisies au total.

## Goals / Non-Goals

**Goals:** une opération n'est jamais modifiée ni déplacée ; un seul endroit décide qui fait partie d'une ligne ; un seul parcours des quantités ; un nombre constant de lectures en plus par page (une à trois), aucune par ligne.

**Non-Goals:** les actions reçues lors d'une scission et le rattachement à un titre sans ligne. Aucune colonne, aucun type ni aucune méthode en prévision (voir D8).

Vocabulaire du code : un **titre** est une rangée de `ligne` (un code ISIN) ; une **ligne affichée** est un titre sans successeur, avec tous ses anciens titres.

## Decisions

### D1 — Une table `effet_titres` pour les effets et les rattachements

| Colonne | Type | Rôle |
|---|---|---|
| `id` | identité | |
| `operation_id` | FK `operation`, nullable, unique, `CASCADE` | l'événement ; `NULL` pour un rattachement sans événement (RG-227) |
| `ligne_id` | FK `ligne`, `CASCADE` | le titre dont les actions sont remplacées |
| `ligne_cible_id` | FK `ligne`, nullable, `CASCADE` | le nouveau titre ; `NULL` pour « Même titre » |
| `date` | `DATE` | date de l'événement ou date saisie |
| `quantite_avant` | `NUMERIC(18,6)` | quantité détenue avant, au moment de la saisie (RG-231) |
| `quantite_apres` | `NUMERIC(18,6)` | nombre saisi |

Contraintes en base :

- un seul effet par événement : `operation_id` unique ;
- un seul successeur par titre : index unique partiel sur `ligne_id` où `ligne_cible_id IS NOT NULL` ;
- `CHECK` : quantités strictement positives, `ligne_cible_id <> ligne_id`, et `operation_id` ou `ligne_cible_id` renseigné.

`ligne_id` et `date` répètent ceux de l'événement. C'est voulu : l'index partiel et le regroupement en ont besoin, et une opération importée ne change jamais de titre ni de date.

L'entité `EffetTitres` n'a **pas** de côté inverse sur `Operation` : un `OneToOne` inverse déclencherait une requête par opération.

Écarté :

- *deux tables, effet et rattachement* : une fusion est les deux à la fois ; il faudrait les tenir synchronisées ;
- *colonnes sur `operation`* : impossible sans événement (RG-227) ;
- *colonne `successeur_id` sur `ligne`* : la date et les quantités devraient vivre ailleurs ;
- *déplacer les opérations vers le nouveau titre* : annulation impossible, et la déduplication par code ISIN (RG-04) serait faussée ;
- *stocker un ratio* : 1 000 → 142 après un regroupement à 7 pour 1 n'est pas représentable exactement.

### D2 — La marque « traité » est un booléen de `operation`

`evenement_traite BOOLEAN DEFAULT false NOT NULL`, sur le modèle de `exclue_du_calcul`, avec la même écriture par une requête d'état cible. L'insertion par lots n'y touche pas. Elle disparaît avec l'opération.

Écarté : une rangée d'`effet_titres` aux quantités vides. Elle mêlerait deux états et rendrait les quantités facultatives partout.

États exclusifs, garantis sous le verrou : saisir un effet efface la marque ; un événement exclu ne reçoit ni effet ni marque ; un événement avec effet ne s'exclut pas (RG-93). « En attente » (RG-223) se déduit, rien n'est stocké.

### D3 — Pas de boucle : la cible est toujours une ligne affichée

Un titre peut être choisi comme cible s'il n'a pas de successeur et n'est pas le titre lui-même. Relier un titre sans successeur à une racine autre que lui ne peut pas créer de boucle : aucun parcours de graphe n'est nécessaire à la saisie. En modification, le rattachement modifié est ignoré pour ce calcul et sa cible actuelle reste admise (question 1).

La règle est écrite une fois (`ChainesDeTitres::ciblesPossibles()`), sert à remplir la liste du formulaire et est revérifiée sous le verrou.

Écarté : un déclencheur ou une requête récursive en base, disproportionnés pour un seul point d'écriture sous verrou.

### D4 — Le regroupement se fait dans `Portefeuille`, avant tout calcul

Nouvelle classe pure `App\Portefeuille\Titres\ChainesDeTitres`, construite à partir de **tous** les effets, lus en une requête :

- `racine(Ligne)` : la ligne affichée d'un titre ;
- `titres(Ligne $racine)` : ses anciens titres, puis elle-même ;
- `operationsLigne(Ligne $racine, …)` : les opérations de ces titres, triées par date puis anciens titres d'abord (tri stable, RG-230), avec leurs effets.

`OperationsLigne::depuis($operations, $effets = [])` transporte le tout. Le second argument facultatif laisse inchangés les appels existants et leurs tests.

| Consommateur | Ce qui change |
|---|---|
| `Portefeuille::analyser()` : liste, chiffres clés, frise du portefeuille, portefeuille actuel, objectifs, actualisation | n'itère que sur les racines |
| `Portefeuille::panneau()` | lit les opérations de tous les titres de la ligne, en une requête |
| `Portefeuille::detenues()` : nettoyage des objectifs | ne répond que pour les racines (D7) |
| CW8, XIRR, gain, capital max, tri, durée | rien : ils partent des opérations déjà regroupées |
| Recherche (RG-73) | le texte cherché ajoute les anciens titres ; le navigateur utilise ce même texte |

`PerformanceLigne` transporte les anciens titres, le nombre d'événements en attente et les saisies à vérifier.

Une requête sur l'adresse d'un ancien titre (RG-81) est redirigée vers celle de sa racine, paramètres de liste conservés. Une action sur une opération est acceptée si l'opération et la ligne de l'adresse ont la **même racine** ; aujourd'hui, `LigneController` exige l'égalité des lignes et renverrait une 404.

Écarté :

- *vue SQL ou `COALESCE(successeur, ligne)` dans chaque requête* : copie de la règle, et chaînes à plusieurs maillons à résoudre partout ;
- *regrouper les `PerformanceLigne` après calcul* : un XIRR ou une période de détention ne s'additionne pas.

### D5 — Un seul parcours des quantités, avec un solde par titre

Nouvelle classe pure `Detention\ParcoursQuantites`, utilisée par `QuantiteDetenue`, `PeriodesDetention` et `ValeurDeLaLigne`. Elle remplace les deux boucles actuelles. Chaque titre a un solde ; un titre rattaché partage ensuite celui de sa cible.

Pour chaque jour :

1. les divisions avec ratio multiplient le solde de leur titre ;
2. les effets s'appliquent, ceux des événements dans l'ordre des opérations importées, puis les rattachements sans événement par identifiant. Le solde du titre devient le nombre obtenu ; avec une cible, il est ajouté au solde de la cible et les deux ne font plus qu'un ;
3. les achats et transferts entrants, puis les ventes, s'appliquent au solde courant de leur titre.

La quantité de la ligne est la somme des soldes distincts. Les règles de RG-225 et RG-229 en découlent sans cas particulier : divisions antérieures sur les seules actions du titre, postérieures sur tout, opérations sous l'ancien code après la date comptées telles quelles, chaînes dont les dates ne sont pas dans l'ordre.

Une division du nouveau titre datée **du jour** du rattachement ne s'applique pas aux actions venues de l'ancien, comme le dit l'aide de RG-227.

Le parcours renvoie, pour chaque jour, la quantité après les achats et après les ventes ; et, pour chaque effet, la quantité avant, le nombre obtenu et « à vérifier ».

### D6 — Nombre obtenu exact, proportion seulement si l'avant a changé

- Avant, arrondi à 6 décimales, égal à `quantite_avant` : le nombre saisi est appliqué **tel quel**.
- Sinon : `quantite_apres × avant ÷ quantite_avant`, multiplication d'abord, division à 12 décimales, arrondi à 6 ; l'effet est « à vérifier ».

Rien n'est réécrit en base : « à vérifier » se déduit à chaque lecture et disparaît seul si la quantité d'avant revient (RG-231). `quantite_avant` strictement positive exclut la division par zéro. Tout est en `BcMath\Number`.

La quantité d'avant affichée et contrôlée à la saisie (RG-224, RG-234) vient du même parcours, avec un effet provisoire non enregistré. Aucun second calcul « quantité à une date ».

### D7 — Cours et objectifs : rien n'est déplacé ni copié

- **Actualisation (RG-239)** : `ActualisationCours` et `ActualisationHistoriqueLignes` reçoivent les seules lignes affichées, et `bornesParLigne()` groupe déjà par titre. Aucun changement de code attendu, seulement des tests. Après une annulation, l'historique conservé de l'ancien titre reprend à son dernier jour.
- **CW8 (RG-106)** : `plusAncienneDate()` porte déjà sur toutes les opérations.
- **Objectifs (RG-241)** : la rangée reste sur l'ancien titre. `detenues()` omet les anciens titres, donc `NettoyageObjectifs` ne les supprime pas ; le tableau, construit sur les lignes affichées, ne les montre pas. L'annulation passe par `EcritureOperations`, qui réapplique RG-153.
- **Frise (RG-236)** : `ValeurDeLaLigne` s'arrête, après le contrôle du ratio manquant (RG-179) et celui de l'absence de période (RG-194), sur un nouveau cas de `CourbeLigneAbsente`. La frise du portefeuille écarte alors la ligne par son mécanisme actuel (RG-204).
- **Divisions publiées (RG-237)** : `ConcordanceDivisions` reçoit une liste de changements attendus au lieu d'un ratio par jour. Chacun porte son jour, son libellé et sa règle de concordance : même ratio au millionième pour une division, moins d'une action d'écart pour un effet. Les effets « Même titre » au nombre inchangé n'y entrent pas.

### D8 — La seconde étape s'ajoutera sans refaire ce schéma

Des actions reçues sont un **ajout** sur un autre titre, sans remplacement ni successeur. Elles auront leur propre table (événement, titre qui reçoit, quantité), et une variation de plus à l'étape 3 de D5. `effet_titres` ne changera pas. Rien n'est créé maintenant.

Écarté : une colonne « nature » dans `effet_titres`, dont une seule valeur servirait et qui compliquerait l'index partiel.

### D9 — Suppression d'un import : les clés étrangères font le travail

`SuppressionImport` ne change pas. Ses deux `DELETE` déclenchent les cascades :

| Supprimé | Conséquence |
|---|---|
| l'événement | son effet et son rattachement ; la marque part avec l'opération |
| un titre sans opération, ancien ou nouveau | tout rattachement qui le cite ; un événement conservé redevient en attente |

`<x>` (RG-31) est calculé avant, par une requête : marques de l'import, plus effets dont l'événement est dans l'import **ou** dont l'un des titres n'a aucune opération hors de l'import. Un test compare ce nombre à ce qui disparaît réellement.

### D10 — Écritures dans un service, écrans dans un contrôleur à part

`SaisieEffets` (`src/Portefeuille/Titres/`) porte enregistrer, annuler, marquer et remettre à traiter, chacun dans `EcritureOperations::executer()`. Sous le verrou, il relit les effets et les opérations en base, revérifie l'état et renvoie un **résultat** (fait, élément disparu, titre refusé, aucune action). Pas d'exception pour un refus : `wrapInTransaction` fermerait l'`EntityManager`. Le contrôle « pas d'effet saisi » s'ajoute aussi à l'exclusion.

`EffetTitresController` porte les nouvelles routes. Un seul type de formulaire, avec date facultative selon le cas, sur le modèle de `RatioDivisionType`, dont le contrôle du nombre est partagé.

### D11 — Le complément de libellé vient d'un seul endroit

Le complément de RG-242 (« (1 000 → 142 actions) », « (traité) ») est produit par une méthode, à partir du résultat du parcours. Les trois endroits qui composent un libellé (`ElementHistorique`, `FluxRetenu`, `FriseLigne::texte`) l'ajoutent après le libellé, avant « · <instrument> » (RG-222).

## Règles au coût disproportionné

| Règle | Coût | Variante plus simple |
|---|---|---|
| RG-242 dans le **panneau d'un import** | Il lit les opérations d'un import, sans aucun calcul. Afficher `<q>` et `<n>` à jour impose d'y charger et parcourir toutes les lignes concernées. | Y garder le libellé de RG-221 : ce panneau montre ce que le fichier a créé. **Conseillée** (question 3). |
| RG-237 | Seule raison de modifier `ConcordanceDivisions`, avec deux règles de concordance et un texte variable, pour une courbe. | Ne pas tracer la valeur d'une ligne dont un effet change le nombre d'actions, comme RG-236. Mais un simple regroupement perdrait sa courbe et sortirait la ligne de la frise du portefeuille : règle **conservée** dans ce design ; l'abandonner serait un choix de niveau 1. |

RG-231 paraît lourde mais ne l'est pas : elle tient dans D6, et la quantité d'avant est de toute façon calculée.

## Risks / Trade-offs

- [Remplacer les deux boucles de quantité touche tous les chiffres] → première tâche, à comportement constant, avec les tests actuels de quantité, périodes et capital max verts avant d'ajouter le moindre effet.
- [Une page oublie le regroupement et compte deux fois un ancien titre] → `Portefeuille` reste le seul point d'entrée ; un test vérifie, sur une chaîne de trois titres, que liste, panneau, portefeuille actuel, objectifs et actualisation voient la même ligne et la même quantité.
- [Une annulation ne rend pas exactement l'état d'avant] → aucune opération, aucun cours ni objectif n'est modifié ; un test compare tous les chiffres avant et après. Limite : un effet saisi **pendant** le rattachement sur toute la quantité est ensuite recalculé en proportion et signalé (RG-231).
- [Effet saisi alors qu'une division antérieure n'a pas de ratio] → la saisie ultérieure du ratio change l'avant : nombre recalculé et « à vérifier ». Conforme à RG-231, à couvrir par un test.
- [Concordance de RG-237 trop tolérante sur de très petites quantités : 2 → 1 action concorde avec presque tout regroupement] → n'affecte que le recalage de la courbe sur 7 jours au plus, aucun chiffre clé.
- [Entités périmées après les cascades de la base ou les requêtes DQL] → lectures sous verrou avec `HINT_REFRESH`, comme `desLignes()`.
- [`panneau_controller.js` retient l'identifiant de la ligne ouverte ; après un rattachement, le panneau passe de l'ancien titre au nouveau et la rangée d'origine n'existe plus] → test navigateur : saisie, redirection, fermeture, emplacement de la sélection clavier, rechargement.
- [Sécurité] → rien de nouveau : jeton CSRF sur chaque écriture, identifiants contrôlés sous le verrou, aucun appel externe ajouté.

## Migration Plan

Une seule migration.

1. `up` : ajoute `operation.evenement_traite` (`DEFAULT false`), crée `effet_titres`, ses clés étrangères, index et `CHECK`. Aucune reprise de données : sans saisie, aucun chiffre ne change.
2. Les `CHECK` n'existent que dans la migration, comme pour `division_cours_ligne`. L'index partiel est décrit dans le mapping avec l'option `where` écrite `(ligne_cible_id IS NOT NULL)`, telle que PostgreSQL la restitue. Vérifier ensuite que `doctrine:migrations:diff` ne propose rien de plus pour `effet_titres`.
3. `down` : supprime la table et la colonne. Opérations, cours et objectifs restent intacts ; **seules les saisies d'effets, de rattachements et de marques sont perdues**, et les anciens titres redeviennent des lignes. Au prochain nettoyage, les objectifs d'un ancien titre non détenu sont supprimés (RG-153).
4. Passer la migration sur `app`, `app_test` et `app_test_navigateur`, et tester `up`, `down`, `up` sur `app_test`. Aucune base n'est recréée.

## Questions ouvertes

Aucune. Les cinq points ci-dessous, de niveau 2, sont **tranchés** (28/12/2026) : les réponses par défaut sont retenues (voir « Décisions » de `proposal.md`).

1. **RG-226, RG-230** — Chaîne A → B → C, « Modifier » sur A → B : B, déjà rattaché, n'est pas proposé, donc le formulaire ne peut pas être prérempli. Par défaut : le titre actuel du rattachement est proposé en plus. **Tranchée** : réponse par défaut (RG-243).
2. **RG-227, RG-230** — En modification, « Actions détenues aujourd'hui » n'a pas de sens pour un ancien titre, qui n'en a plus. Par défaut : « Actions détenues avant le <date> : <q>. » **Tranchée** : réponse par défaut (RG-243).
3. **RG-242, RG-132** — Le panneau d'un import affiche-t-il le complément de libellé ? Par défaut : non. **Tranchée** : réponse par défaut (RG-242).
4. **RG-236, RG-194, RG-204** — Ligne avec un ancien titre, des flux, mais aucune période de détention. Par défaut : RG-194 prime, sans autre message, et la ligne n'est pas signalée comme écartée. **Tranchée** : réponse par défaut (RG-236).
5. **RG-232, RG-238** — Double clic sur « Marquer comme traité ». Par défaut : le second clic réussit sans effet, comme pour « Exclure ». **Tranchée** : réponse par défaut (RG-238).
