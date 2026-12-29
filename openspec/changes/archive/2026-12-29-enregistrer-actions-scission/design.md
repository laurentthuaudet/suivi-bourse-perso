# Design

## Context

Voir `proposal.md`. Ce qui oriente la solution :

- `Portefeuille` est le seul point d'entrée des calculs, `ChainesDeTitres` le seul endroit qui compose une ligne, `ParcoursQuantites` le seul parcours des quantités (design de `appliquer-evenements-de-titres`, D4, D5 et D8).
- Aujourd'hui, une ligne naît avec sa première opération et disparaît avec la dernière. Ce changement remplace cet invariant par : **une ligne a au moins une opération ou une réception d'actions**.
- Toute écriture passe par `EcritureOperations` : verrou partagé avec l'import, transaction, nettoyage des objectifs.
- Volume : un utilisateur, moins de dix saisies.

Vocabulaire du code : un **titre** est une rangée de `ligne` ; l'**événement** est la scission ; une **réception** est vue du titre reçu, une **distribution** de l'événement. C'est la même rangée.

## Goals / Non-Goals

**Goals:** aucune opération ni aucun flux fictif ; aucune formule de performance, de gain ou de CW8 modifiée ; une seule définition d'une ligne vide ; une requête de plus par lecture des chaînes, aucune par ligne.

**Non-Goals:** plusieurs titres reçus par événement, une valeur de réception, une réception sans événement. Rien n'est prévu pour eux dans le schéma.

## Decisions

### D1 — Une table `actions_recues`

| Colonne | Type | Rôle |
|---|---|---|
| `id` | identité | distingue une saisie annulée puis refaite dans un autre onglet (RG-238) |
| `operation_id` | FK `operation`, non nul, **unique**, `ON DELETE CASCADE` | la scission |
| `ligne_id` | FK `ligne`, non nul, indexée, **sans cascade** | le titre reçu |
| `quantite` | `NUMERIC(18,6)`, `CHECK (quantite > 0)` | nombre saisi |

- La date n'est pas répétée : c'est celle de l'événement, toujours présent. `ActionsRecuesRepository::toutes()` joint l'événement, son titre et le titre reçu, en une requête.
- `ligne_id` sans cascade : aucune règle ne supprime un titre qui a encore des actions reçues (RG-33). Un chemin oublié échoue et annule la transaction, au lieu de perdre une saisie en silence.
- `ligne_id` peut être le titre de l'événement (RG-253) : pas de `CHECK` contraire.
- Pas de côté inverse sur `Operation` ni sur `Ligne`.

Écarté :

- *`effet_titres` avec une colonne « nature »* : un effet remplace une quantité et exige `quantite_avant > 0` ; ici, on ajoute, souvent à zéro ;
- *une opération « réception » dans `operation`* : elle exigerait un import et un numéro de ligne fictifs, serait comptée et supprimée avec un import, et entrerait dans la déduplication ;
- *des colonnes sur `operation`* : elles seraient vides pour toutes les autres opérations.

### D2 — Un événement a une seule saisie, garantie par le type et le verrou

- Effet et actions reçues ne peuvent pas coexister : `accepteUnEffet()` est faux pour `Scission`, et une nouvelle méthode `distribueDesActions()` n'est vraie que pour elle. Le type d'une opération ne change jamais.
- Marque « traité » : enregistrer l'efface, dans la même transaction ; marquer est refusé si une saisie existe.
- Exclusion : refusée si une saisie existe (RG-93). Un événement avec actions reçues n'est donc jamais exclu, et le calcul n'a pas à traiter ce cas.

`ChainesDeTitres::estPourvu(Operation)` couvre les deux tables et remplace `EffetTitresRepository::existePourEvenement()`. L'exclusion et la marque l'appellent sous le verrou.

Écarté : un déclencheur en base, pour un seul point d'écriture déjà sous verrou.

### D3 — Les réceptions entrent par `ChainesDeTitres`, à l'étape des achats

`Portefeuille::chaines()` lit aussi les actions reçues et les passe à `ChainesDeTitres`. `operationsLigne()` en tire deux listes pour `OperationsLigne` :

- **réceptions** : le titre reçu est l'un des titres de la ligne. Elles vont au parcours et à la section de RG-260 ;
- **distributions** : l'événement est sur l'un des titres de la ligne. Elles servent à « en attente » (RG-223) et au libellé (RG-259).

Une scission inscrite sur le titre reçu est dans les deux listes. RG-260 et RG-261 ne retiennent que les réceptions dont l'événement est hors de la ligne.

Dans `ParcoursQuantites`, les réceptions ajoutent leurs jours à l'agenda. À l'étape 3, avant les achats ou après eux mais toujours avant les ventes, chacune s'ajoute au solde **courant de son titre**, comme un achat. En découlent sans cas particulier : l'ancien titre d'une chaîne, avant ou après son rattachement ; la division postérieure ; l'effet postérieur recalculé (RG-231) ; la période de détention, ouverte avec un capital de 0.

Deux pièges :

- `ChainesDeTitres::avec()` reconstruit l'objet : il doit transmettre les réceptions, sinon la quantité d'avant de RG-234 est fausse ;
- `JourDeParcours` prend sa date dans une opération ou un effet : un jour qui n'a qu'une réception prend celle-ci.

Écarté : ajouter la quantité après le parcours (faux dès qu'une division, un effet ou une vente suit) ; créer un `Achat` à 0 € en mémoire (il apparaîtrait dans les opérations, les flux et la frise).

### D4 — Une seule définition d'une ligne vide

Une ligne est vide sans opération **ni** réception. `LigneRepository` porte cette règle :

- `idsSupprimesAvecLImport(Import)` : les titres qui ont une opération ou une réception issue de l'import, et aucune d'un autre import. Il remplace `nombreSansAutreOperation()` et donne `<l>` (RG-31) ;
- `supprimerVides(ids)` remplace `supprimerSansOperation()` et revérifie les deux conditions dans son `DELETE`.

Suppression d'un import :

1. **avant** tout `DELETE`, relever les titres des opérations de l'import et ceux qui ont reçu des actions de ses scissions ;
2. supprimer les opérations ; la cascade retire leurs actions reçues ;
3. supprimer les lignes vides parmi les deux groupes ;
4. ne marquer « nom à remplacer » (RG-36) que les titres du premier groupe.

Sans l'étape 1, une ligne créée par la saisie resterait orpheline : elle n'a aucune opération dans l'import.

`EffetTitresRepository::nombreSupprimesAvecLImport()` doit changer. Il tient pour supprimé tout titre sans opération **hors** de l'import : un rattachement vers une ligne sans opération serait annoncé pour n'importe quel import. Il utilisera `idsSupprimesAvecLImport()` et ajoutera les actions reçues de l'import.

### D5 — Créer et supprimer la ligne sous le verrou de l'import

`SaisieActionsRecues` (`src/Portefeuille/Titres/`) enregistre, modifie et annule, dans `EcritureOperations::executer()`. Sous le verrou, il relit l'état, contrôle, puis écrit. Un refus est un résultat, sans exception, et rien n'est persisté avant le dernier contrôle.

- **Création** : le code ISIN est normalisé, puis cherché de nouveau sous le verrou. Un import simultané est fini ou n'a pas commencé : soit le code est connu et la saisie est refusée (RG-257), soit l'import trouvera la ligne par `parIsin()`. L'unicité de `ligne.isin` reste le dernier garde-fou.
- **Nom provisoire** : la ligne est créée sans symbole, puis `remplacerInstrumentAuProchainImport()` est appelé. RG-36, RG-39 et RG-218 s'appliquent sans code nouveau dans l'import.
- **Annulation ou changement de titre** : `flush()`, puis `supprimerVides([ancien titre])`. Sans ce `flush()`, le `DELETE` voit encore la réception. Cours, objectifs et rattachements partent par les cascades existantes.

`ActionsRecuesController` et `ActionsRecuesType` sont distincts de ceux des effets : champs, contrôles et messages diffèrent. Sont partagés, pas copiés : le contrôle du nombre (`RatioDivisionType::nombreAccepte()`), la recherche de l'événement sur la ligne (aujourd'hui privée dans `SaisieEffets`), le gabarit des champs. Le code ISIN est contrôlé par la contrainte `Isin` de Symfony, clé comprise.

Écarté : créer la ligne sans verrou et rattraper la violation d'unicité, ce qui ferme l'`EntityManager`.

### D6 — Lignes sans opération : ce qui change, endroit par endroit

| Endroit | Constat | Action |
|---|---|---|
| `Portefeuille::analyser()`, `detenues()`, `panneau()` | partent des lignes ; une liste d'opérations vide est admise | aucune, hors D3 |
| `CalculPerformance`, `Xirr`, `ComparaisonCw8` | sans flux ou tous positifs : « — » | tests seulement |
| Liste, tri, recherche | aucune hypothèse | tests seulement |
| Message de l'accueil | « aucun cours connu » déjà prévu | tests seulement |
| Portefeuille actuel, objectifs | filtrent sur « détenue » | tests seulement |
| Nettoyage des objectifs | passe par `detenues()` | aucune |
| `FriseLigne::calculer()` | axe tiré des seules opérations : la bande de détention commencerait avant l'axe | ajouter les dates des réceptions, puis leurs points, après ceux des opérations du jour |
| Même méthode, sans flux | rend déjà le texte de RG-174 | aucune |
| `ValeurDeLaLigne`, `TronconDeFrise` | partent des périodes | tests seulement |
| Panneau, « Opérations importées » | tableau vide | texte de RG-264 ; le bouton « Rattacher » reste |
| `OperationRepository::bornesParLigne()` | ligne absente du résultat, donc historique jamais demandé | D7 |
| `ActualisationCours` | part des lignes détenues | aucune |
| `plusAncienneDate()` (CW8) | la scission est une opération : date déjà couverte | aucune |
| Import (`parIsin()`, déduplication) | trouve la ligne ; la jointure sur `operation` ne concerne que des opérations | aucune |
| `idsLignesDeLImport()`, `nombreSansAutreOperation()`, `supprimerSansOperation()`, `nombreSupprimesAvecLImport()` | supposent une opération | D4 |
| Panneau d'un import | part des opérations | aucune (RG-132) |

### D7 — Cours : la recherche par code ISIN existe, vérifiée dans le code

L'affirmation de RG-254 est exacte :

- **dernier cours** (`YahooFournisseurCours::coursDes()`) : sans symbole, ou si le symbole ne donne rien, recherche par code ISIN, puis cours de la première action trouvée ;
- **historique** (`YahooHistoriqueLigne::chaine()`) : même secours ;
- **devise** : lue dans la réponse, jamais dans la ligne ni dans une opération.

Aucun code à écrire. Pour RG-262, `bornesParLigne()` réunit les dates des opérations et celles des réceptions, **par titre reçu** : un ancien titre ne modifie pas les bornes de sa ligne (RG-239). `PlanHistorique` et la remontée (RG-181) ne changent pas.

Limites, déjà vraies aujourd'hui pour un symbole inconnu : seul un résultat de type « action » est retenu, donc un BSA n'a pas de cours ; la place de cotation n'est pas choisie, et peut changer quand un import apporte le symbole (RG-185 recharge alors l'historique si la devise change ou si l'écart dépasse 20 %).

### D8 — Libellé : même point unique

`ComplementLibelle::de()` reçoit aussi la distribution de l'événement. Ses trois appelants (`ElementHistorique` par `Portefeuille::panneau()`, `FluxRetenu`, `FriseLigne::texte()`) la lui passent. Une scission avec rompus porte ainsi son complément dans les flux retenus.

## Règles au coût disproportionné

Aucune. Variante retenue pour RG-254 (proposition validée le 28/12/2026) : « Nom du titre » et « Code ISIN » sont toujours affichés, avec l'aide « Seulement pour un titre absent de la liste. ». Ni contrôleur Stimulus ni test navigateur propre à ces champs.

| Règle | Coût | Variante |
|---|---|---|
| RG-252, « Modifier » | préremplissage, changement de titre, nettoyage de l'ancien | seulement « Annuler », puis saisir de nouveau. Gain faible, l'annulation faisant déjà le nettoyage : règle conservée |

La clé du code ISIN (RG-257) et le point de la frise (RG-261) ne coûtent presque rien : la contrainte existe, et l'axe doit changer de toute façon.

## Risks / Trade-offs

- [Une ligne vide reste après une suppression, ou une ligne avec des actions reçues disparaît] → D4 et clé étrangère sans cascade ; un test compare, pour chaque cas de RG-33 et RG-240, le nombre annoncé et ce qui disparaît.
- [Le parcours des quantités touche tous les chiffres] → paramètre facultatif ; les tests actuels passent sans modification avant l'ajout des réceptions.
- [Un titre reçu sans cours, un BSA par exemple, met « — » à la valeur, au gain et à la performance de **tout** le portefeuille] → règle actuelle (RG-15, RG-27, RG-60). Seul recours : annuler la saisie. Voir la question 2.
- [Titre coté seulement après la date de la scission] → valeur non tracée (RG-178), remontée retentée au bout de 90 jours (RG-186). Aucun chiffre clé touché.
- [Entités périmées après un `DELETE` ou une cascade] → relecture avec `HINT_REFRESH`, comme `EffetTitresRepository::tous()`.
- [Nouvelles méthodes d'écriture appelées hors du verrou] → les ajouter à la liste de `EcritureOperationsGardeTest`.
- [Sécurité] → jeton CSRF sur chaque écriture ; identifiants contrôlés sous le verrou ; nom échappé par Twig ; seul le code ISIN part vers la source des cours, comme aujourd'hui.

## Migration Plan

Une seule migration, générée puis complétée du `CHECK`.

1. `up` : crée `actions_recues`, ses clés étrangères, ses index et le `CHECK`. Aucune donnée existante n'est lue ni modifiée ; aucun chiffre ne change avant la première saisie.
2. `down` : supprime la table, **puis** les lignes sans opération. Sont perdus : les actions reçues, les lignes créées par elles, avec leurs cours, leurs objectifs et les rattachements qui les citent. Opérations, imports et autres lignes restent intacts. L'ordre compte : la clé étrangère sans cascade bloquerait l'inverse.
3. Tester `up`, `down`, `up` sur `app_test`, avec une ligne sans opération présente avant `down`. Vérifier que `doctrine:migrations:diff` ne propose rien pour la table.
4. Passer la migration sur `app`, `app_test` et `app_test_navigateur`. Aucune base n'est recréée.

## Questions ouvertes

Aucune.

1. **Tranchée selon son défaut — RG-257, RG-258.** Pour le nom seul, « Annuler les actions reçues », puis saisir de nouveau ; « Modifier » ne corrige que le code ISIN.
2. **Signalée au donneur d'ordre — RG-15, RG-254.** Des actions reçues encore détenues et sans cours trouvé masquent la valeur, le gain et la performance de tout le portefeuille. RG-15 est inchangée ; la boîte de saisie affiche l'avertissement de RG-265 et annuler la saisie rétablit les chiffres.
