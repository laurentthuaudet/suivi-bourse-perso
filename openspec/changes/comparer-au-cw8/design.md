# Design

## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes, Impact) et les deltas de `02-performance-lignes` (RG-101 à RG-105, RG-61, RG-76, RG-83, RG-95) et de `03-cours-en-ligne` (RG-106, RG-107).

État actuel du code utile à l'approche :

- **Aucun historique de cours n'est stocké** : le dernier cours d'une ligne est porté par l'entité `Ligne` (`coursEur`, `coursDate`…). Les taux de change sont lus à la demande à la BCE, sans stockage (`BceFournisseurTauxChange`, choix du taux applicable par `SerieTaux::applicable`, parcours linéaire).
- **Actualisation** : `ActualisationCours::actualiser()` demande à `FournisseurCours::coursDes()` le cours des lignes détenues. L'implémentation `YahooFournisseurCours` lance toutes les requêtes « chart » ensemble (HttpClient asynchrone, client `yahoo.client`), `range=5d&interval=1d`, et borne l'ensemble à `DUREE_MAX` = 10 s (D5 de `suivre-performance-annualisee-lignes` ; borne de conception, pas de règle de spec).
- **Calculs purs, rien de stocké** (D8) : `CalculPerformance::ligne()` produit les flux d'une ligne (opérations retenues, puis valeur actuelle en dernier) et leur XIRR (`Xirr::calculer`, qui regroupe les flux par jour via `Flux::parJour`) ; `CalculPerformance::portefeuille()` concatène les flux de toutes les lignes. `Portefeuille` est le seul point qui charge les opérations (deux requêtes pour la liste, D9 ; une pour le panneau) et le seul qui passe par `OperationsLigne` (RG-95).
- **Tests** : aucun appel réseau en test (D7) : `ReseauInterdit` fait échouer toute requête HTTP oubliée ; `FournisseurCours` est remplacé par le double `tests/Double/CoursEnMemoire` (état statique) dans `config/services.yaml` (`when@test`). `YahooFournisseurCoursTest` teste l'analyse des réponses avec `MockHttpClient`.

### Vérification de la source (requêtes réelles du 06/12/2026)

Requêtes faites sur `https://query1.finance.yahoo.com/v8/finance/chart/CW8.PA`, sans cookie ni jeton, avec l'en-tête `User-Agent` du client existant :

| Requête | Résultat |
|---------|----------|
| `period1=0&period2=9999999999&interval=1d` | HTTP 200, **4 474 cours quotidiens du 16/06/2009 au 04/12/2026**, 463 Ko (139 Ko compressé en gzip), 0,2 à 0,4 s |
| `period1=<03/02/2020>&period2=<aujourd'hui>&interval=1d` | HTTP 200, 1 754 cours à partir du 03/02/2020, 180 Ko, 0,17 s |
| `range=max&interval=1d` | HTTP 200 mais **cours mensuels** (211 points, granularité imposée par Yahoo) : inutilisable |

Constats sur la série complète :

- `meta.firstTradeDate` = 16/06/2009 : Yahoo **chaîne l'ancien fonds** (FR0010756098) et l'actuel (LU1681043599) sous le même symbole. Aucun saut de cours supérieur à 15 % d'un jour à l'autre, notamment en 2018 : la série est continue. La profondeur réelle est donc **2009**, pas 2018 comme l'envisageait la proposition ; seuls des flux antérieurs au 16/06/2009 tombent sous RG-104.
- Un point par jour coté, horodaté à 09:00 heure de Paris (`exchangeTimezoneName` = `Europe/Paris`), jamais deux points le même jour.
- 3 jours ont une clôture `null` (2010-01-13, 2013-01-10, 2013-04-10) : ils doivent être ignorés, le jour précédent prend le relais (RG-101).
- `close` = `adjclose` partout (fonds de capitalisation, sans dividende) ; les valeurs sont des flottants simple précision (`83.919998168945` pour 83,92).
- Pendant la séance, le dernier point est le cours du moment, pas encore la clôture.

## Goals / Non-Goals

**Goals**

- Conserver l'historique du CW8 en base, une ligne par jour, réécrit en une seule requête à chaque actualisation.
- Ne pas allonger la durée maximale de « Actualiser les cours » (10 s) : la requête du CW8 part en même temps que celles des lignes.
- Aucune requête par ligne : la série du CW8 est lue en une requête par page, la recherche d'un cours est logarithmique.
- Réutiliser `Xirr` et `Flux::parJour` tels quels.

**Non-Goals**

- Pas de série générique « indice de référence » (symbole en colonne, plusieurs indices) : hors périmètre (proposal, What Changes) ; la table pourra être généralisée par un futur changement.
- Pas de récupération incrémentale (seulement les jours manquants) : la série complète est rechargée à chaque fois (D3).
- Pas de mise en cache applicative des calculs (D8 inchangé).

## Decisions

### D1 — Stockage : table `cours_cw8`, un cours par jour, unicité sur la date

Entité `App\Entity\CoursCw8` : `id` (identifiant technique), `jour` (`DATE_IMMUTABLE`, **contrainte unique**), `cloture` (`DECIMAL(14, 4)`). Repository `CoursCw8Repository` :

- `remplacer(array<string, Number> $cours): void` — **une seule requête** `INSERT … SELECT FROM json_to_recordset(CAST(:cours AS json)) … ON CONFLICT (jour) DO UPDATE SET cloture = EXCLUDED.cloture`, sur le modèle de `OperationRepository::inserer` (paramètre JSON unique, nombres en chaînes). Un cours déjà conservé est remplacé (RG-106) ; une requête est atomique, deux actualisations simultanées ne peuvent pas créer de doublon.
- `serie(): SerieCw8` — tous les cours triés par jour, en une requête DBAL (`fetchAllKeyValue`), sans hydratation d'entités.
- `dernierJour(): ?\DateTimeImmutable` — pour le message de RG-107.

Clôture arrondie à **4 décimales** à l'écriture : élimine le bruit des flottants simple précision de Yahoo (83,919998… → 83,9200) sans tronquer les rares valeurs anciennes à plus de 2 décimales. L'effet sur un XIRR est nul à l'affichage.

Alternatives écartées :
- **Clé primaire sur `jour`** : naturelle, mais une date comme identifiant Doctrine expose à des erreurs de la carte d'identité de l'ORM ; un `id` technique et une contrainte unique ne coûtent rien.
- **`persist()` de 4 500 entités puis `flush()`** : 4 500 `INSERT`/`UPDATE` et autant d'objets en mémoire, une à deux secondes ; l'upsert en une requête prend quelques millisecondes.
- **Colonne `symbole`** (table générique) : non demandé (Non-Goals).

### D2 — Source : `FournisseurHistoriqueCw8`, requête lancée avant celles des lignes, lue après

Nouvelle interface `App\Cours\FournisseurHistoriqueCw8` et son implémentation `YahooHistoriqueCw8` (`#[AsAlias]`, même client `yahoo.client`). Deux temps :

1. `demander(\DateTimeImmutable $depuis)` lance la requête et rend un objet en attente (ou une fermeture) ; HttpClient l'envoie aussitôt sans bloquer.
2. `ActualisationCours` appelle ensuite `FournisseurCours::coursDes()` comme aujourd'hui : en attendant les réponses des lignes, le multiplexeur curl du client fait aussi progresser le transfert du CW8.
3. La lecture de l'objet en attente rend `array<string, Number>` (cours par jour `AAAA-MM-JJ`) ou `null` si la source est injoignable, en erreur, illisible ou sans aucun cours exploitable (RG-107).

Requête : `GET /v8/finance/chart/CW8.PA?period1=<depuis − 14 jours, minuit Europe/Paris>&period2=<maintenant + 1 jour>&interval=1d`. **Jamais `range=max`** (cours mensuels, voir Context). Limite propre de 10 s (`max_duration`) comptée depuis le lancement : comme elle court en parallèle de celle des lignes, la durée maximale de l'actualisation reste 10 s.

Lecture : `timestamp[i]` converti dans le fuseau `meta.exchangeTimezoneName` pour obtenir le jour ; points à `close` nul ou non positif ignorés ; devise `meta.currency` contrôlée (`EUR`, sinon réponse rejetée : le CW8.PA coté en euros est un invariant de RG-106). Les aides `lire()` et `chemin()` de `YahooFournisseurCours` sont extraites dans une petite classe commune (`ReponseYahoo`) plutôt que dupliquées.

Marge de 14 jours avant la plus ancienne opération : nécessaire pour RG-101, un flux daté d'un samedi ou d'un lundi férié prend la clôture du dernier jour coté **avant** ; sans marge, la plus ancienne opération d'un week-end tomberait à tort sous RG-104. Même fenêtre que `BceFournisseurTauxChange::JOURS_EN_ARRIERE`. Voir la question ouverte Q-A.

Alternatives écartées :
- **Ajouter le CW8 à `FournisseurCours::coursDes()`** : mélange dernier cours et historique dans une interface dont le contrat est « cours par ISIN des lignes ».
- **Requête du CW8 après celles des lignes, avec sa propre limite** : simple, mais durée maximale portée à 20 s si Yahoo ne répond pas.
- **Partager le `$fin` interne de `YahooFournisseurCours`** : couplerait les deux classes pour un gain nul par rapport au lancement anticipé.

### D3 — Orchestration dans `ActualisationCours`, série rechargée en entier

`ActualisationCours::actualiser()` :

1. `OperationRepository::plusAncienneDate()` — `MIN(date)` **sans filtre d'exclusion** (RG-106 « exclues comprises »). `null` → aucune demande CW8, aucun message (RG-106).
2. Si une date existe : `demander()` du CW8, puis le traitement actuel des lignes détenues (y compris quand il n'y en a aucune).
3. Lecture du CW8 : cours obtenus → `CoursCw8Repository::remplacer()` ; `null` → `ResultatActualisation` porte un avertissement CW8 calqué sur RG-17 (`dernierJour()` ou « aucun cours connu »), affiché après le message RG-16 (le contrôleur ajoute déjà les avertissements dans l'ordre ; l'avertissement CW8 vient après ceux des lignes).

Historique partiel (ne remonte pas jusqu'à la date demandée) : conservé sans avertissement (RG-107, cas limite).

La série complète est redemandée à chaque fois plutôt que les seuls jours manquants : 0,2 à 0,4 s et 140 Ko compressés pour 17 ans, une seule requête ; cela couvre sans code supplémentaire le remplacement des cours (RG-106), la clôture définitive d'un jour lu en cours de séance, l'import d'opérations plus anciennes et toute correction rétroactive de Yahoo.

### D4 — Calcul : `SerieCw8` à recherche dichotomique, `ComparaisonCw8` pure, série passée par `Portefeuille`

- **`App\Performance\SerieCw8`** (objet valeur immuable) : jours triés (`list<string>`) et clôtures (`list<Number>`). `coursAu(\DateTimeImmutable $jour): ?Number` par **recherche dichotomique** du dernier jour ≤ jour demandé ; `null` avant le premier cours. **Ne pas réutiliser `SerieTaux::applicable`**, linéaire : 4 500 cours × ~2 000 recherches (flux des lignes, puis du portefeuille) ≈ 9 millions de comparaisons, perceptible sur chaque affichage.
- **`App\Performance\ComparaisonCw8`** (fonctions pures) : à partir des flux des **opérations retenues** (sans le flux « valeur actuelle »), d'une date de valorisation et de la série :
  - pour chaque flux, `parts -= montant / cours` (BcMath, échelle 12, sans arrondi intermédiaire) : un flux négatif achète, un flux positif vend, le solde peut devenir négatif (RG-101) ; un flux sans cours → résultat « cours inconnu au <date du plus ancien flux sans cours> » (RG-104) ;
  - flux de fin = `parts × cours au jour de valorisation` (positif ou négatif) ;
  - `Xirr::calculer()` sur les flux d'origine plus ce flux de fin. `Flux::parJour` additionne déjà les flux d'un même jour : le cas d'une ligne soldée dont la valorisation tombe le jour de la dernière vente (scénario « Ligne soldée plus rentable que le CW8 ») est traité sans code particulier, et l'ordre des flux d'un même jour n'influe pas (cas limite RG-101).
  - Résultat : `performance: ?float` et `jourSansCours: ?\DateTimeImmutable`. L'écart (RG-103) est calculé à l'affichage, sur les valeurs non arrondies.
- **Flux des opérations séparés** : `PerformanceLigne::flux` contient la valeur actuelle en dernier. `CalculPerformance::ligne()` conserve la liste des flux d'opérations avant d'y ajouter la valeur actuelle (nouvelle propriété ou calcul de la comparaison au même endroit) ; ne pas « retirer le dernier flux » après coup.
- **Date de valorisation** : ligne détenue → `dateValeurActuelle` ; soldée → date du dernier flux retenu ; portefeuille → plus récente `dateValeurActuelle` des lignes détenues, sinon dernier flux retenu (RG-105).
- **Branchement** : `CalculPerformance::ligne()` et `::portefeuille()` reçoivent la `SerieCw8` en paramètre et restent purs. `Portefeuille::lignes()` et `Portefeuille::panneau()` lisent la série (une requête chacun). Le contrôleur appelle aujourd'hui `CalculPerformance::portefeuille($toutes)` directement : il faut lui fournir la série, de préférence par une méthode de `Portefeuille` (`chiffresCles(list<PerformanceLigne>)`) plutôt qu'en injectant le repository dans le contrôleur.
- **Conditions de « — »** évaluées dans cet ordre : performance de la ligne « — » (RG-104, premier cas) → cours manquant (avec date) → XIRR sans solution. Pour le portefeuille, voir la question ouverte Q-B.

Coût : une requête de plus par page (≈ 4 500 lignes de deux colonnes, quelques millisecondes), aucune par ligne ; N+1 XIRR de plus (un par ligne, un pour le portefeuille) sur des listes de flux de même taille que les calculs existants. Volume inchangé en ordre de grandeur. `Portefeuille::lignesDetenues()` (appelé par l'actualisation) calculera aussi la comparaison, inutilement mais pour un coût négligeable ; à défaut, lui faire passer une série vide.

Alternatives écartées :
- **Stocker les parts CW8 ou la performance CW8** : contredit D8 (tout est recalculé) et devrait être invalidé à chaque import, exclusion, saisie de ratio ou actualisation.
- **Série chargée par une requête « dernier cours ≤ date » par flux** : N+1 requêtes.

### D5 — Migration

`make:migration` génère la création de `cours_cw8` (identifiant, `jour DATE NOT NULL`, `cloture NUMERIC(14, 4) NOT NULL`, index unique sur `jour`) ; `down()` supprime la table. Aucune reprise de données : la table est vide jusqu'à la première actualisation, la comparaison affiche « — » et « Cours du CW8 inconnu au <date> » partout d'ici là (proposal, Impact). À appliquer sur `app`, `app_test` et `app_test_navigateur`.

### D6 — Tests

- **Double** `tests/Double/HistoriqueCw8EnMemoire` (état statique remis à zéro par chaque test, comme `CoursEnMemoire`) : cours définis par le test, mode « indisponible », date `depuis` reçue enregistrée pour vérifier la règle « exclues comprises » et l'absence de demande sans opération. Alias dans `config/services.yaml` (`when@test`) : `App\Cours\FournisseurHistoriqueCw8: '@App\Tests\Double\HistoriqueCw8EnMemoire'`. `ReseauInterdit` continue de garantir qu'aucune requête ne part.
- **Unitaires `YahooHistoriqueCw8Test`** (`MockHttpClient`, réponses construites dans le test sur le modèle de la réponse réelle, quelques jours) : paramètres envoyés (`period1` = jour − 14 jours, `interval=1d`, pas de `range`), conversion du fuseau, clôture `null` ignorée, devise autre que l'euro rejetée, réponse vide, HTTP 500, JSON illisible, délai dépassé → `null`.
- **Unitaires purs** : `SerieCw8` (jour coté, week-end, jour férié, premier jour, avant le premier jour, série vide) ; `ComparaisonCw8` sur chaque scénario et cas limite de RG-101 à RG-105 (parts négatives, dividende, transfert entrant, plusieurs flux le même jour dans les deux ordres, division sans effet, ligne soldée, portefeuille à dates de valorisation différentes).
- **Fonctionnels** : `CoursCw8Repository::remplacer()` (un jour remplacé, pas de doublon) en `KernelTestCase` ; `CoursTest` pour RG-106 et RG-107 (avec et sans historique, sans opération, sans ligne détenue, CW8 seul indisponible) ; `PanneauLigneTest` et `ListeLignesTest` pour l'affichage, l'écart, « — » et la sous-ligne ; `ExclusionOperationTest` pour RG-95 ; `JeuDEssai` complété d'une aide qui remplit `cours_cw8`.
- **Navigateur** : le panneau et la liste gagnent une tuile ; lancer `composer test:navigateur` (grille des chiffres clés, RG-83).

## Risks / Trade-offs

- [Source non officielle : format modifié, `429`, exigence de cookie ou de jeton, comme Yahoo l'a déjà fait] → RG-107 : historique déjà conservé gardé, avertissement ; la comparaison reste calculée avec l'existant. La lecture rejette toute réponse incomplète plutôt que de conserver des cours douteux. Risque déjà accepté par le donneur d'ordre pour les cours des lignes (QT-5) et pour le CW8 (Q1).
- [Série Yahoo chaînée : avant 2018 les cours sont ceux de l'ancien fonds FR0010756098] → la série est continue et c'est celle du symbole choisi par le donneur d'ordre (Q1) ; information à lui donner à la validation (le CW8 actuel n'existe que depuis 2018). Pas de question bloquante.
- [Clôture du jour lue en cours de séance] → la valeur est provisoire jusqu'à la prochaine actualisation, qui la remplace (RG-106) ; même comportement que le dernier cours des lignes.
- [Réponse de 460 Ko pour un portefeuille démarré en 2009] → 0,2 à 0,4 s, 140 Ko compressés (HttpClient curl demande gzip, extensions `curl` et `zlib` présentes) ; décodage JSON et upsert de 4 500 lignes en quelques dizaines de millisecondes. Marge large sous les 10 s.
- [Concurrence avec les requêtes des lignes : `max_host_connections: 4` sur le même hôte] → une connexion de plus parmi quatre, transferts multiplexés ; négligeable pour un portefeuille personnel. Ne pas augmenter la limite.
- [Données faussées par une réponse partielle (série tronquée au milieu)] → seuls les jours reçus sont remplacés, les autres restent ; aucun cours n'est supprimé. Revers : un cours erroné publié puis retiré par Yahoo resterait en base ; accepté.
- [Flottants simple précision] → arrondi à 4 décimales à l'écriture (D1).
- [Coût de calcul sur chaque affichage] → une requête de plus et N+1 XIRR, recherche dichotomique (D4) ; à surveiller si la série dépasse quelques dizaines de milliers de jours, ce qui n'arrivera pas.
- [Panneau ouvert depuis la liste rechargée : `lignes()` puis `panneau()` lisent chacun la série] → deux requêtes identiques de quelques millisecondes ; mémorisation non justifiée.

## Migration Plan

1. Migration `cours_cw8` (D5), appliquée sur `app`, `app_test`, `app_test_navigateur` ; réversible par `doctrine:migrations:migrate prev` (suppression de la table, aucune autre donnée touchée).
2. Après déploiement : un clic sur « Actualiser les cours » remplit l'historique ; d'ici là, « — » et « Cours du CW8 inconnu au <date> ».
3. Retour arrière : revenir au code précédent puis `migrate prev` ; seuls les cours du CW8 sont perdus, ils se récupèrent par une nouvelle actualisation.

## Open Questions

Les deux points suivants relèvent de l'analyste (je ne les tranche pas) ; aucun ne remet en cause l'approche technique, seul Q-B peut changer un chiffre affiché.

- **Q-A (niveau 2 présumé) — Début de l'historique récupéré.** RG-106 dit « du jour de la plus ancienne opération importée ». Appliqué à la lettre, une plus ancienne opération datée d'un samedi ou d'un jour férié n'aurait pas de cours « du dernier jour coté avant » (RG-101) et tomberait sous RG-104. D2 récupère 14 jours de plus. Proposition : ajuster la formulation de RG-106 (par exemple « depuis le dernier jour coté précédant la plus ancienne opération importée ») ou confirmer qu'elle reste exacte au sens de l'utilisateur.
- **Q-B (niveau 1 présumé, à défaut 2) — Portée de « ligne non comparable » pour le chiffre clé du portefeuille (Q7, RG-105).** RG-104 rend une ligne « — » aussi quand sa propre performance est « — » parce que le XIRR n'a pas de solution, ou parce que toutes ses opérations sont exclues (aucun flux). Avec Q7 appliqué à ces cas, **exclure toutes les opérations d'une ligne mettrait le chiffre clé CW8 du portefeuille à « — »**, alors que RG-95 traite une opération exclue « comme si elle n'avait pas été importée » et que la « Performance annualisée » du portefeuille (RG-15) reste calculée dans ces cas. Recommandation technique : ne rendre le portefeuille « — » que pour une donnée manquante (valeur actuelle absente, division sans ratio, cours du CW8 manquant pour un flux, XIRR du portefeuille sans solution), comme RG-15. À trancher ; dans les deux cas l'implémentation est simple. Accessoirement (niveau 2/3) : le chiffre clé du portefeuille affiche-t-il aussi la sous-ligne « Cours du CW8 inconnu au <date> » ? RG-105 (« cas de RG-104 appliqués au portefeuille ») le laisse entendre sans le dire.
