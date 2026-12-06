## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes) et les deltas de `02-performance-lignes` (RG-93 à RG-98, RG-100, RG-14, RG-37, RG-90) et de `01-import-operations` (RG-99, RG-45).

État actuel du code utile à l'approche :

- Rien n'est stocké des calculs (D8 de `suivre-performance-annualisee-lignes`) : tout part des opérations lues en base, à chaque affichage.
- **`App\Performance\Portefeuille` est le seul endroit qui lit les opérations pour calculer** : `lignes()` (liste, chiffres clés, tri, et `lignesDetenues()` utilisé par `ActualisationCours`) via `OperationRepository::toutesTriees()`, et `panneau()` via `deLaLigne()`. Les calculateurs (`CalculPerformance::ligne`, `QuantiteDetenue`, `PeriodesDetention`, `FluxRetenu`) sont des fonctions pures sur une `list<Operation>` ; en production, seuls `Portefeuille` et `CalculPerformance` les appellent.
- L'import écrit les opérations par SQL brut (`OperationRepository::inserer`, `INSERT … SELECT FROM json_to_recordset`), sans passer par l'ORM, avec une liste de colonnes explicite.
- La déduplication (RG-04) lit la table `operation` sans filtre : `idsCourtierExistants()` (ID du courtier, contrainte unique) et `operationsSurTitres()` (comptage par date, ISIN, type, montant).
- La suppression d'un import (`SuppressionImport`, sous le verrou des imports) supprime ses opérations par DQL `DELETE`, puis les lignes sans opération (RG-33).
- La saisie du ratio d'une division (`LigneController::ratioDivision`) est le précédent d'une écriture depuis le panneau : jeton CSRF avec `PageExpiree::MESSAGE`, ligne absente → RG-37, opération absente → message et retour au panneau, opération d'une autre ligne → 404, puis redirection vers `ligne_panneau` visitée par Turbo en `replace` (D3 de `refondre-page-ligne`), qui rend la liste à jour et le panneau ouvert.

## Goals / Non-Goals

**Goals**

- Un seul point du code où les opérations exclues sont écartées, de sorte qu'aucun calcul actuel ou futur ne puisse les compter par oubli.
- Une écriture atomique et idempotente (double clic, deux onglets, import supprimé entre-temps).
- Aucune requête supplémentaire sur la liste des lignes ni sur le panneau.

**Non-Goals**

- Aucune modification de la déduplication à l'import, de la suppression d'un import ni du verrou des imports (D3 de `importer-plusieurs-fichiers`).
- Pas d'historique des exclusions (qui, quand) : un simple état sur l'opération.

## Decisions

### D1 — Modélisation : une colonne booléenne `exclue_du_calcul` sur `operation`

- Entité `Operation` : propriété `bool $exclueDuCalcul = false`, `#[ORM\Column(options: ['default' => false])]`, lisible publiquement (`public private(set)`), modifiée seulement par le dépôt (D4).
- `NOT NULL DEFAULT false` **en base** est obligatoire, pas seulement dans PHP : `OperationRepository::inserer()` n'énumère pas cette colonne et doit continuer à produire des opérations incluses. On garde l'`INSERT` inchangé et on s'appuie sur le défaut de la base ; un test d'import vérifie que les opérations importées sont incluses. L'option `default` dans le mapping garde `doctrine:schema:validate` (dans `composer lint`) en accord avec la migration.
- **Pas d'index** : la colonne n'est jamais un critère de recherche seul. Les calculs lisent toutes les opérations (D2) ; le seul filtre SQL (RG-99) est `import_id = ? AND exclue_du_calcul`, servi par l'index existant `IDX_…(import_id)`.

Alternatives écartées :
- **Table `exclusion(operation_id)`** : jointure ou requête de plus sur chaque affichage, et une suppression en cascade à gérer ; aucun avantage pour un état binaire qui vit et meurt avec l'opération.
- **Date d'exclusion nullable** au lieu d'un booléen : information non demandée ; un booléen suffit et se lit sans ambiguïté.

### D2 — Point unique de filtrage : `OperationsLigne`, construit par `Portefeuille`

Nouvel objet de valeur `App\Performance\OperationsLigne` (`final readonly`) :

- `toutes` : `list<Operation>`, dans l'ordre du dépôt (date, import, ligne du fichier) ;
- `retenues` : les mêmes sans les opérations exclues, ordre conservé ;
- `nombreExclues` : `int`.

Construit par une seule fabrique `OperationsLigne::depuis(list<Operation>)`, **seul endroit du code de calcul qui lit `exclueDuCalcul`**.

- `CalculPerformance::ligne(Ligne, OperationsLigne)` : la signature change pour recevoir l'objet, plus une liste. Il calcule sur `retenues` et transmet `nombreExclues` à `PerformanceLigne` (nouvelle propriété, pour RG-97). Appeler le calcul de la ligne avec une liste non filtrée devient impossible, le type l'interdit.
- `Portefeuille::lignes()` regroupe par ligne comme aujourd'hui, puis construit un `OperationsLigne` par ligne (une ligne sans aucune opération donne un objet vide).
- `Portefeuille::panneau()` construit un `OperationsLigne` depuis `deLaLigne()` et passe : `retenues` à `PeriodesDetention::calculer` et à `FluxRetenu::depuis` ; `toutes` aux éléments des « Opérations importées » (RG-14, RG-96). Les chiffres clés du panneau et ceux de la liste viennent du même `CalculPerformance::ligne` sur le même `OperationsLigne` : RG-83 et le cas limite « chiffres clés du panneau identiques à la liste » sont garantis par construction.
- `QuantiteDetenue`, `PeriodesDetention`, `FluxRetenu` gardent leur signature `list<Operation>` et ne connaissent pas l'exclusion : ce sont des calculs purs sur « les opérations retenues » (docblock `@param` à préciser en ce sens). Leurs tests unitaires restent inchangés.
- `ActualisationCours`, le tri par défaut (RG-26), le tri par colonne, les chiffres clés du portefeuille (`CalculPerformance::portefeuille`) et la date des derniers cours consomment des `PerformanceLigne` : ils suivent les exclusions sans modification.

Cas aux limites vérifiés sur le code actuel, sans adaptation des calculateurs :
- toutes les opérations exclues : quantité 0 (« Soldée »), totaux 0, flux vides, `Xirr::calculer([])` renvoie `null` (« — »), gain `0` (RG-59 : 0 + 0 − 0), périodes vides, capital max 0 ;
- portefeuille entièrement exclu : aucune ligne détenue, valeur actuelle `0.00`, performance `null` ; le message « Aucune ligne… » dépend du nombre de lignes, inchangé ;
- division sans ratio exclue : absente de `retenues`, donc `divisionARenseigner` et `calculable` ne sont plus touchés.

Alternatives écartées :
- **Filtrer dans le dépôt** (`toutesTriees()` sans les exclues) : le panneau a besoin de toutes les opérations (RG-14) et la liste du nombre d'exclues (RG-97) ; deux méthodes presque identiques se côtoieraient et la tentation d'en employer une pour l'autre est réelle. Surtout, les méthodes de déduplication du même dépôt doivent, elles, **ne pas** filtrer (D5).
- **Filtrer dans chaque calculateur** : quatre endroits à tenir à jour, plus tout calcul futur ; c'est exactement l'oubli que ce lot veut rendre impossible.
- **Changer aussi la signature de `QuantiteDetenue`, `PeriodesDetention`, `FluxRetenu`** : ils ne sont appelés qu'avec `retenues` par `CalculPerformance` et `Portefeuille` ; la garantie par le type est déjà portée par `CalculPerformance::ligne`, le coût (une vingtaine de tests à reprendre) n'apporte rien de plus.

`ElementHistorique` reçoit l'opération pour chaque type (aujourd'hui seulement pour une division), afin que le gabarit connaisse son identifiant et son état (colonne « Calcul », montant sans couleur, RG-96).

### D3 — Migration

Une migration générée par `make:migration`, puis relue :

- `up` : `ALTER TABLE operation ADD exclue_du_calcul BOOLEAN DEFAULT false NOT NULL` ;
- `down` : `ALTER TABLE operation DROP exclue_du_calcul`.

Toutes les opérations existantes valent « non exclue » : aucun chiffre ne change à la mise en production. Sous PostgreSQL 11 et plus, l'ajout d'une colonne à défaut constant ne réécrit pas la table : instantané quel que soit le volume. **Réversible avec perte** : `down` efface les exclusions saisies (annoncé dans la proposition, section Impact). Aucune reprise de données.

### D4 — Écriture : deux routes, état cible, mise à jour atomique

- Deux routes `POST`, qui fixent un **état cible** et non une bascule : `ligne_operation_exclure` (`/ligne/{id}/operation/{operation}/exclusion`) et `ligne_operation_reintegrer` (`…/reintegration`). Une bascule inverserait l'état au second clic rapide ou depuis un second onglet ; l'état cible rend les deux actions idempotentes (RG-93, RG-94 : « même message, aucune erreur »).
- Chaque bouton est un petit formulaire Symfony (type dédié, `csrf_message` = `PageExpiree::MESSAGE`), sous un nom de formulaire **constant** : un seul jeton pour tous les boutons du panneau, quel que soit le nombre d'opérations. Le tri et la recherche (`EtatListe::parametres()`) sont dans l'adresse d'action, comme pour le ratio.
- Ordre des contrôles, calqué sur `ratioDivision` : ligne absente → RG-37 (liste, sans panneau) ; opération absente → RG-98 (panneau, message d'erreur) ; opération d'une autre ligne → 404 ; jeton invalide → rien n'est modifié, message `PageExpiree::MESSAGE` dans le panneau.
- L'écriture est une **requête `UPDATE` unique du dépôt** (`OperationRepository::definirExclusion(Operation, bool): bool`, DQL `UPDATE … SET exclueDuCalcul = :etat WHERE id = :id AND ligne = :ligne`), qui renvoie `false` si aucune ligne n'a été touchée : l'opération a disparu entre la lecture et l'écriture (suppression d'import concurrente) → RG-98. PostgreSQL compte une ligne retrouvée même si sa valeur ne change pas : le cas « déjà exclue » répond bien comme un succès.
- Pas de verrou des imports : la requête est atomique ; prendre ce verrou ferait attendre une exclusion pendant tout un import de plusieurs fichiers. Un import concurrent n'insère que des opérations nouvelles, sans toucher celle-ci.
- `Operation` n'a pas de méthode publique `exclure()` : l'écriture passe uniquement par le dépôt, ce qui évite un `flush()` ORM qui, sur une opération supprimée entre-temps, n'écrirait rien sans le signaler. L'entité lue dans la requête est périmée après l'`UPDATE` DQL ; sans effet, la réponse étant une redirection.

Alternative écartée : charger l'entité, modifier, `flush()` — un `UPDATE` sur une ligne disparue passe sous silence chez Doctrine (pas de verrouillage optimiste ici), et RG-98 ne serait pas tenue dans la fenêtre de concurrence.

### D5 — Réimport et suppression d'un import

- **Déduplication (RG-04) inchangée et volontairement non filtrée** : `idsCourtierExistants()` et `operationsSurTitres()` comptent les opérations exclues, qui restent « déjà importées » (RG-95). Un réimport sans suppression les ignore, elles restent exclues (cas limite RG-93). Docblock de ces deux méthodes à compléter pour interdire tout filtre sur l'exclusion ; un test fonctionnel le verrouille (dividende exclu réimporté : ignoré, toujours exclu).
- **Suppression d'un import** : le `DELETE` des opérations emporte leur état ; rien à ajouter (« pas de mémorisation », décision du donneur d'ordre). Le réimport recrée des opérations neuves, incluses par le défaut de la base (D1).
- `LigneRepository::nombreSansAutreOperation()` (RG-31) et `supprimerSansOperation()` (RG-33) comptent toute opération, exclue ou non : une ligne dont il ne reste que des opérations exclues n'est pas supprimée, conformément à RG-95 (« jamais supprimée de ce fait »).
- **RG-99** : nouvelle méthode `OperationRepository::nombreExcluesDeLImport(Import)` (`COUNT` sur `import_id` et `exclue_du_calcul`), appelée par `ImportsController::confirmation` à côté de `nombreRatiosDeLImport` ; une requête de plus, sur la seule page de confirmation.

### D6 — Retour dans le panneau après l'écriture

On reprend le chemin du ratio (D3 de `refondre-page-ligne`) plutôt que de remplacer le seul cadre `panneau` : redirection vers `ligne_panneau` avec `tri` et `q`, visite Turbo en `replace`, qui rend la liste **à jour** derrière le panneau ouvert, sans le message dans la liste (RG-80, cas limite RG-93 « à la fermeture, chiffres à jour »). Remplacer le seul cadre laisserait la liste derrière avec les chiffres d'avant l'exclusion.

La sélection clavier doit aller sur le bouton de la même opération (« Réintégrer » après une exclusion, « Exclure » après une réintégration) : l'identifiant de l'opération est transmis à la page rendue (paramètre d'adresse ou donnée de session à usage unique, au choix du développeur) et le contrôleur Stimulus du panneau y place le focus à l'ouverture au lieu de « Fermer ». Les erreurs réseau et 5xx d'une soumission depuis le panneau doivent afficher les messages des cas limites de RG-93 dans le panneau ouvert : à brancher sur les événements de soumission de Turbo, comme `boite_controller.js` le fait pour la boîte du ratio. La page de secours (RG-82) n'a besoin de rien : formulaire classique, redirection, rechargement.

### D7 — Tests

- Unitaires : `OperationsLigne::depuis` (ordre conservé, compte) ; `CalculPerformance::ligne` avec opérations exclues pour chaque type (achat, transfert, vente, dividende, division avec et sans ratio), toutes exclues ; exclure puis réintégrer redonne exactement les mêmes chiffres (comparaison des `PerformanceLigne` et `PanneauLigne`).
- Fonctionnels : les deux routes (succès, idempotence, RG-37, RG-98, 404 autre ligne, jeton invalide), mise à jour de la liste, du panneau, des chiffres clés et de `lignesDetenues()` (actualisation des cours) ; import après exclusion (RG-04) ; suppression puis réimport (revient incluse) ; RG-99 dans la confirmation.
- Navigateur (`composer test:navigateur`) : exclusion depuis le panneau, qui reste ouvert avec le message, focus sur « Réintégrer », liste à jour à la fermeture.

## Risks / Trade-offs

- [Un futur calcul lit les opérations sans passer par `Portefeuille`] → `CalculPerformance::ligne` exige un `OperationsLigne` ; le docblock de `Portefeuille` et de `OperationsLigne` le désigne comme seul point d'entrée. Le contrôleur vérifie qu'aucun nouvel appel à `toutesTriees()` / `deLaLigne()` ne contourne ce point.
- [Quelqu'un ajoute un filtre sur l'exclusion dans la déduplication] → un réimport recréerait l'opération exclue en doublon et fausserait tous les chiffres. Docblocks explicites et test fonctionnel de non-régression (D5).
- [`INSERT` de l'import sans la colonne] → dépend du `DEFAULT false` en base ; si le défaut disparaît, l'import échoue franchement (violation `NOT NULL`), sans donnée fausse. Test d'import qui vérifie l'état « incluse ».
- [Concurrence avec une suppression d'import] → `UPDATE` atomique et compte des lignes touchées (D4) : jamais de « Opération exclue » annoncé à tort.
- [Ligne sans opération retenue : état nouveau pour les gabarits] → aucune ligne n'existait jusqu'ici avec zéro flux ; vérifier dans les tests que liste, panneau et tri l'affichent sans erreur (RG-100, cas limites RG-95).
- [Performance] → nulle sur la liste et le panneau : la colonne est hydratée avec l'entité par les requêtes existantes, le filtrage et le comptage se font en mémoire, une passe par ligne. Une requête `COUNT` de plus sur la seule confirmation de suppression d'un import, indexée par `import_id`. Migration instantanée (D3).
- [Focus après la visite en `replace`] → point le plus fragile côté navigateur ; couvert par un test navigateur.
- [Retour arrière de la migration] → perte des exclusions saisies ; aucune autre donnée touchée.

## Migration Plan

1. `php bin/console doctrine:migrations:migrate -n`, puis la même commande avec `--env=test`, puis avec `--env=test` et `TEST_TOKEN=_navigateur`.
2. Aucune reprise : toutes les opérations existantes sont incluses, aucun chiffre ne change.
3. Retour arrière : `doctrine:migrations:migrate prev` (supprime la colonne et les exclusions saisies), puis retour au code précédent.
