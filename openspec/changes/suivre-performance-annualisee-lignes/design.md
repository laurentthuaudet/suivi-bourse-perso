# Design

## Context

Voir `proposal.md` (Why, Impact) et les deltas `01-import-operations`, `02-performance-lignes`, `03-cours-en-ligne`.

État actuel : squelette Symfony 8.1 / PHP 8.5 sans aucune entité (seule migration : `messenger_messages`), `openspec/specs/` vide. Doctrine ORM 3 + PostgreSQL 18, Twig + Turbo, Form, Validator, HttpClient installés. `symfony/lock` n'est pas installé. Extensions PHP disponibles utiles : `bcmath`, `zip`, `xmlreader`, `dom`, `intl`.

Ce qui justifie l'avis technique : premier schéma de données, lecture de fichiers .xlsx, deux intégrations HTTP externes (cours d'actions, taux de change) sous la contrainte « gratuit, sans compte ni clé », calcul XIRR.

Constats techniques sur les fichiers d'exemple (structure seulement) :

- Un seul onglet par fichier, chaînes en ligne (`t="str"`, pas de table de chaînes partagées), dates en numéro de série Excel avec format date (ex. 44201 = 05/01/2021).
- « Quantité » et « Quantité (EUR) » sont des cellules numériques (flottants : `-2705.4`), sauf le « - » textuel des transferts entrants. « Cours » est un texte `"<nombre> <DEVISE>"` avec point décimal.
- Les opérations sur titres n'ont pas d'identifiant.

## Goals / Non-Goals

**Goals:**

- Un modèle de données minimal, normalisé, qui permette de recalculer toute performance à partir des opérations brutes (aucun agrégat stocké).
- Un import strictement tout ou rien, y compris quand un taux de change doit être récupéré en ligne (RG-03, RG-07).
- Isoler chaque source externe derrière une interface du domaine ; aucun appel réseau dans la suite de tests.
- Un XIRR déterministe, borné en itérations, qui renvoie « pas de solution » plutôt qu'une valeur fausse (RG-13).

**Non-Goals:**

- Suppression d'un import (Q15) : le modèle la rend possible (table `import`), mais rien n'est développé.
- Actualisation automatique ou asynchrone des cours (Q8) : pas de Messenger ni de Scheduler.
- Historique des cours : seul le dernier cours connu par ligne est conservé.
- Multi-utilisateur, authentification : hors du besoin (utilisateur unique).

## Decisions

### D1 — Lecture des .xlsx : `openspout/openspout` 5.x

| Option | Pour | Contre |
|--------|------|--------|
| **openspout/openspout ^5.15** (retenu) | Lecture en flux (XMLReader), faible mémoire ; contrainte `php ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0` explicite ; outillage du projet identique (PHPStan 2, PHPUnit 13) ; extensions requises (`dom`, `filter`, `libxml`, `xmlreader`, `zip`) toutes présentes ; MIT, maintenu (5.15.x) | Pas de moteur de formules (inutile ici) |
| phpoffice/phpspreadsheet 5.x | Très répandu, maintenu (5.12, nov. 2026) | Charge tout le classeur en mémoire ; 6 dépendances transitives (`markbaker/*`, `maennchen/zipstream-php`, `phpoffice/wmf`, `composer/pcre`, `psr/simple-cache`) et `ext-gd` pour un besoin de lecture seule |
| Lecture manuelle du ZIP + XML | Aucune dépendance | Réinventer numéros de série de date (1900/1904), styles, chaînes partagées : à proscrire |

Mise en œuvre :

- `composer require openspout/openspout` ; déclarer aussi `ext-bcmath`, `ext-zip`, `ext-xmlreader` dans `composer.json` (dépendances réelles du code).
- Lecteur ouvert avec l'option de conservation des lignes vides (`shouldPreserveEmptyRows`) pour que le numéro « ligne <n> du fichier » (RG-03) corresponde au numéro de ligne Excel (en-tête = ligne 1). Le développeur vérifie ce point par un test.
- Les cellules date sont rendues en `DateTimeImmutable` par openspout ; une chaîne `JJ/MM/AAAA` est aussi acceptée (cas limite RG-01). Toute autre forme → refus RG-03.
- Reconnaissance du type d'export par les en-têtes de la ligne 1 du premier onglet : normalisation (trim, apostrophe typographique `’` → `'`, Unicode NFC), puis comparaison à l'ensemble attendu. Les colonnes sont repérées par leur nom, pas par leur position.
- Garde-fous : taille maximale du fichier (contrainte `File` et contrôle du lecteur, 2 Mo = 2 097 152 octets, cohérent avec `upload_max_filesize = 2M` du PHP local ; un refus de PHP `UPLOAD_ERR_INI_SIZE`/`FORM_SIZE` affiche le même message RG-20), longueurs maximales des cellules (RG-29, comptées en caractères) et nombre maximal de lignes lues (10 000) pour se prémunir d'une archive malveillante ; libxml ≥ 2.9 ne charge pas les entités externes (pas de XXE).

**Point d'attention** : `vendor/` contient déjà `phpoffice/phpspreadsheet` et `phpoffice/wmf` (présents dans `vendor/composer/installed.json`) alors qu'ils ne figurent ni dans `composer.json` ni dans `composer.lock`. Le `vendor/` local est désynchronisé : un code qui les utiliserait passerait en local et casserait après `composer install`. À nettoyer (`composer install`) avant le développement ; ne pas s'en servir.

### D2 — Montants et quantités en décimal exact (`BcMath\Number`)

- Colonnes PostgreSQL `NUMERIC` (type Doctrine `decimal`, hydraté en `string`), manipulées en PHP avec `BcMath\Number` (PHP 8.4+, extension `bcmath` présente). Pas de `brick/math` : la classe native suffit.
- Conversion des cellules numériques : `new Number((string) $float)` (PHP 8 produit la représentation la plus courte : `-2705.4`), puis arrondi à 2 décimales pour les montants. Jamais de calcul monétaire en `float`.
- Montant d'un transfert entrant (RG-07) : `quantité × cours` en exact ; hors euro, `quantité × cours ÷ taux BCE` (la BCE publie « devises pour 1 EUR », d'où la division), arrondi une seule fois, au centime, à la fin (arrondi « au plus proche, moitié vers le haut »). Le taux utilisé est stocké sur l'opération pour traçabilité.
- Le XIRR seul travaille en `float` (méthode numérique), sur des montants convertis au dernier moment.

### D3 — Modèle de données

Quatre tables, une migration unique générée par `make:migration` (réversible : `down()` supprime les tables dans l'ordre inverse). Base vide : aucune reprise de données.

**`ligne`** (entité `Ligne`) — une action, identifiée par son ISIN (RG-05)

| Colonne | Type | Remarque |
|---------|------|----------|
| `id` | identity | |
| `isin` | `CHAR(12)` UNIQUE | clé métier |
| `instrument` | `VARCHAR(255)` | nom affiché (RG-05) |
| `instrument_date` | `DATE` | date de l'opération qui a fourni ce nom : le nom n'est remplacé que par une opération **plus récente**, pas par un import plus récent (ré-import d'un vieux fichier) |
| `symbole` | `VARCHAR(32)` NULL | ex. `NVDA:xnas`, même règle de fraîcheur (sert à RG-16) |
| `cours_eur` | `NUMERIC(18,6)` NULL | dernier cours connu converti (RG-11, RG-17) |
| `cours_date` | `DATE` NULL | colonne « Cours du » |
| `cours_devise_valeur`, `cours_devise`, `cours_taux` | `NUMERIC(18,6)`, `CHAR(3)`, `NUMERIC(18,8)` NULL | cours d'origine et taux appliqué (traçabilité RG-18) |

Le dernier cours est porté par la ligne, **en colonnes directes de l'entité `Ligne`** (`cours_eur`, `cours_date`, `cours_devise_valeur`, `cours_devise`, `cours_taux`, toutes nullables ; pas d'embeddable : un embeddable Doctrine ne peut pas être nul et n'apportait rien) plutôt que par une table d'historique : RG-16/17 ne demandent que le dernier cours connu, et un échec d'actualisation n'a simplement rien à écrire.

**`import`** (entité `Import`) — journal d'un fichier importé : `id`, `type` (enum `operations` / `operations_sur_titres`), `nom_fichier`, `importe_le` (`TIMESTAMP`), `nb_importees`, `nb_ignorees`. Sert à l'ordre « du fichier » (RG-14) et préparera la suppression d'un import (Q15) sans migration de données.

**`operation`** (entité `Operation`)

| Colonne | Type | Remarque |
|---------|------|----------|
| `id` | identity | |
| `ligne_id` | FK → `ligne` NOT NULL | index `(ligne_id, date)` |
| `import_id` | FK → `import` NOT NULL | |
| `ligne_fichier` | `INT` | n° de ligne Excel ; ordre à date égale = `(import_id, ligne_fichier)` (RG-14) |
| `type` | `VARCHAR(20)` + enum PHP `TypeOperation` | `ACHAT`, `VENTE`, `TRANSFERT_ENTRANT`, `DIVIDENDE`, `DIVISION` |
| `date` | `DATE` | `date_immutable` |
| `id_courtier` | `VARCHAR(32)` NULL, UNIQUE | « ID d'opération » (RG-04) ; PostgreSQL autorise plusieurs NULL |
| `quantite` | `NUMERIC(18,6)` NULL | signée comme dans le fichier (négative pour une vente) ; NULL pour dividende/division |
| `cours`, `devise_cours` | `NUMERIC(18,6)`, `CHAR(3)` NULL | cours affiché dans l'historique (RG-14) |
| `montant_eur` | `NUMERIC(14,2)` NULL | flux en euros (RG-06, RG-07) ; NULL pour une division |
| `taux_change` | `NUMERIC(18,8)` NULL | transfert entrant hors euro uniquement |
| `ratio_division` | `NUMERIC(12,6)` NULL | saisi par l'utilisateur (RG-09) ; un ratio par division |

Le ratio est porté par l'opération « Division d'actions » et non par la ligne : une ligne peut connaître plusieurs divisions. La saisie du ratio impose un petit formulaire (non listé dans les écrans de l'Impact de la proposition, mais requis par RG-09) : validation `Positive`.

Aucun agrégat (quantité détenue, totaux, XIRR) n'est stocké : tout est recalculé à l'affichage (voir D8), ce qui évite toute incohérence après un import ou une saisie de ratio.

### D4 — Import tout ou rien

Pipeline en trois phases, dans un service `ImportOperations` appelé par un contrôleur fin (Form + `FileType`, POST + CSRF, redirection + message flash) :

1. **Lecture et validation intégrale en mémoire** : chaque ligne du fichier devient un DTO `readonly` ou une erreur RG-03 (exception de domaine portant le n° de ligne et le motif) ; la première erreur arrête tout. Rien n'est écrit.
2. **Résolution des dépendances externes** : pour les transferts entrants hors euro, collecte des couples (devise, date) distincts puis récupération des taux (D6). Un taux manquant → refus du fichier (RG-07, Q17), toujours sans écriture. Les appels réseau ont lieu **hors transaction** pour ne pas tenir une transaction ouverte pendant un appel HTTP.
3. **Écriture** dans `EntityManager::wrapInTransaction()` : création/mise à jour des lignes, détection des doublons, insertion, un seul `flush`. Toute exception → rollback complet.

Doublons (RG-04) :

- Export « Opérations » : `id_courtier` déjà présent (chargés en une requête `WHERE id_courtier IN (...)`). La contrainte UNIQUE garantit l'intégrité en dernier recours.
- Export « Opérations sur titres » : clé (date, ISIN, type, montant). Pas de contrainte unique possible (deux dividendes identiques dans un même fichier sont tous deux importés). Comparaison **en multi-ensemble** : pour une clé, on n'importe que l'excédent du fichier sur la base (base 2, fichier 2 → 0 importé ; base 0, fichier 2 → 2 importés). Ce choix satisfait les deux cas limites de la proposition ; le cas de recouvrement partiel est soumis au donneur d'ordre (question QT-4).

Concurrence : un double envoi simultané (double clic) pourrait importer deux fois des opérations sur titres. Le bouton est désactivé à l'envoi et l'import prend un verrou exclusif `symfony/lock` (`LockFactory`, store `flock`, ressource `import-operations`) ; `composer require symfony/lock`. Le même verrou n'est pas nécessaire pour l'actualisation des cours (écriture idempotente).

### D5 — Source des cours d'actions : API « chart » de Yahoo Finance, derrière `FournisseurCours`

Contrainte Q11 : gratuit, sans compte ni clé, clôture de la veille acceptée. Couverture nécessaire : places européennes et américaines.

| Option | Sans clé | Couverture EU + US | Stabilité / CGU |
|--------|----------|--------------------|-----------------|
| **Yahoo Finance, `query1.finance.yahoo.com/v8/finance/chart/{symbole}`** (retenu) | Oui | Oui (Paris `.PA`, Xetra `.DE`, Amsterdam `.AS`, Milan `.MI`, Madrid `.MC`, Londres `.L`, Nasdaq/NYSE sans suffixe…) ; recherche par ISIN disponible | **API non officielle et non documentée** ; les CGU de Yahoo n'autorisent pas formellement l'accès automatisé ; quotas non publiés (blocage HTTP 429 possible) ; exige un en-tête `User-Agent` |
| Stooq (CSV) | Oui en principe, mais téléchargements de plus en plus soumis à une clé | Partielle sur Euronext | Non officiel également |
| Site Euronext / Boursorama (extraction HTML) | Oui | Europe seulement / partielle | Extraction de pages : plus fragile encore, CGU restrictives |
| Alpha Vantage, Twelve Data, Finnhub, FMP, EODHD, Marketstack | **Non** (clé obligatoire, même en gratuit) | Variable | Officiels, documentés : exclus par Q11 |

Aucune source **officielle** ne satisfait « sans compte ni clé » pour des actions européennes et américaines : le choix d'une source non officielle est une conséquence directe de Q11. Yahoo est la moins mauvaise : une seule source pour les deux continents, réponse JSON stable depuis des années, et un usage très faible (un appel par ligne détenue, uniquement sur clic).

Mise en œuvre :

- Interface du domaine `FournisseurCours::coursDe(Ligne): ?CoursObtenu` (valeur, devise, date) ; implémentation `YahooFournisseurCours` (HttpClient, `#[AsAlias]`). Toute erreur (réseau, HTTP ≠ 200, JSON inattendu, symbole inconnu) → `null` = « cours indisponible » (RG-17). Aucune exception ne remonte à l'écran.
- Symbole (Q12) : `NVDA:xnas` → table de correspondance code MIC → suffixe Yahoo (`xpar`→`.PA`, `xnas`/`xnys`→ aucun, `xetr`→`.DE`, `xams`→`.AS`, `xbru`→`.BR`, `xmil`→`.MI`, `xmad`→`.MC`, `xlon`→`.L`, `xswx`→`.SW`…). Place inconnue ou symbole sans réponse → secours par ISIN (`/v1/finance/search?q=<ISIN>`, premier résultat de type action) → nouvel appel « chart ».
- Valeur retenue : `meta.regularMarketPrice`, date = `meta.regularMarketTime` ramenée au fuseau de la place (`meta.exchangeTimezoneName`) ; devise = `meta.currency` (et non la devise du fichier). Cas particulier Londres : devise `GBp` (pence) → division par 100 et devise `GBP`.
- Interface par lot : `FournisseurCours::coursDes(list<Ligne>): array<ISIN, CoursObtenu>`. Appels HTTP en parallèle (HttpClient asynchrone, `max_host_connections` limité à 4) : à chaque étape (chart par symbole, puis recherche par ISIN, puis chart des symboles trouvés), toutes les requêtes sont lancées avant de lire les réponses. L'actualisation entière est bornée à **10 s** : chaque requête reçoit en `timeout`/`max_duration` le temps restant, et une étape qui commence après l'échéance n'est pas lancée (ses lignes sont « cours indisponible », RG-17). Actualisation synchrone dans la requête du clic.
- Configuration (URL de base, en-tête `User-Agent` générique, délais) dans un client HTTP nommé (`framework.http_client.scoped_clients`), pas en dur.

### D6 — Taux de change : API de données de la BCE, derrière `FournisseurTauxChange`

| Option | Sans clé | Historique | Statut |
|--------|----------|------------|--------|
| **BCE, `data-api.ecb.europa.eu/service/data/EXR/D.{DEV}.EUR.SP00.A`** (retenu) | Oui | Depuis 1999 | **Officiel**, documenté, réutilisation libre avec mention de la source |
| Frankfurter (`api.frankfurter.dev`) | Oui | Oui | Service tiers bénévole qui republie les taux BCE |
| Yahoo `EURUSD=X` | Oui | Oui | Mêmes risques que D5 ; mettrait les deux usages dans le même panier |

La BCE est la source la plus stable pour un usage qui **bloque un import** (RG-07). **Une requête par couple (devise, date)**, sur une fenêtre de **14 jours** se terminant à la date demandée (`startPeriod`/`endPeriod`, format `csvdata`) ; le dernier taux publié de la fenêtre est retenu (`SerieTaux`, QT-1) : 14 jours couvrent largement les fermetures TARGET (4 jours consécutifs au plus, à Pâques). Le résultat est mémorisé pour la durée de la requête HTTP (plusieurs lignes d'une même devise et d'une même date : un seul appel). Taux exprimés en devise pour 1 EUR, d'où la division en D2.

- Interface `FournisseurTauxChange::taux(string $devise, DateTimeImmutable $jour): ?Number` ; implémentation `BceFournisseurTauxChange`. EUR → taux 1 sans appel.
- La BCE ne publie pas de taux les samedis, dimanches et jours fériés TARGET (1er janvier, Vendredi et Lundi saints, 1er mai, 25 et 26 décembre), et publie le taux du jour vers 16 h (heure de Paris). Le comportement pour ces jours relève du métier : question **QT-1**, bloquante.
- RG-18 : un appel par couple (devise, date du cours) distinct, mémorisé ; pas de requête multi-devises (volume négligeable : quelques lignes détenues).

### D7 — Tests sans réseau

- En environnement `test`, `framework.http_client.mock_response_factory` pointe vers une fabrique qui **lève une exception** : tout appel réseau oublié fait échouer le test.
- Les adaptateurs Yahoo et BCE sont testés unitairement avec `MockHttpClient` et des réponses JSON/CSV enregistrées dans `tests/Fixtures/` (réponses nominales, symbole inconnu, 429, JSON tronqué, jour sans taux).
- Les tests fonctionnels utilisent des doublures en mémoire de `FournisseurCours` et `FournisseurTauxChange` (services `#[When('test')]` remplaçant l'alias), pilotables depuis le test.
- Fichiers .xlsx de test générés par le test lui-même avec le writer d'openspout (données fictives), ou fixtures synthétiques versionnées. Les fichiers de `.exemple/` ne sont ni copiés ni versionnés.

### D8 — Calculs : quantité détenue et XIRR

Service pur `CalculPerformance` (sans Doctrine), testable en `tests/Unit/` :

- **Quantité détenue (RG-09)** : opérations triées par (date, import, ligne du fichier) ; somme des quantités signées ; une division multiplie la quantité cumulée à sa date. Les achats/ventes d'un même jour qu'une division posent une question métier (QT-2).
- **Flux** : `montant_eur` des achats, ventes, transferts, dividendes ; regroupés par jour (RG-12) ; plus, pour une ligne détenue valorisée, `quantité × cours_eur` à `cours_date`.
- **XIRR** : résoudre `f(r) = Σ cᵢ · (1 + r)^(−dᵢ/365) = 0`, `dᵢ` = jours calendaires depuis le premier flux (`DateTimeImmutable::diff()->days`, dates sans heure, donc insensible à l'heure d'été et juste pour les années bissextiles).
  1. Préconditions → « pas de solution » (affiché « — ») : moins de deux dates distinctes, ou pas au moins un flux strictement positif et un strictement négatif (RG-13). Un aller-retour acheté et vendu le même jour tombe ici.
  2. Newton-Raphson depuis `r₀ = 0,1` (convention tableur), dérivée analytique, arrêt si `|Δr| < 1e-10` et `|f(r)| < 1e-6 × Σ|cᵢ|`, au plus 50 itérations ; on rejette toute itération qui sort de `]−1 ; +∞[` ou produit `NAN`/`INF`.
  3. Si Newton échoue : recherche d'un intervalle de changement de signe sur une grille logarithmique de `r ∈ ]−0,999999 ; 10⁶]`, puis bissection (convergence garantie, 200 itérations max).
  4. Aucun changement de signe trouvé → « pas de solution » → « — ».
  - Plusieurs racines (flux qui changent plusieurs fois de signe) : la racine retenue est celle trouvée par Newton depuis 10 %, comme les tableurs. Écart possible avec un autre outil dans ces cas rares.
  - Validation : le scénario RG-12 (−1 000 € le 01/01/2025, +1 100 € le 01/01/2026 → 10,00 %) et des cas comparés à la fonction XIRR d'un tableur.
- **Atténuation (RG-19)** : écart en jours entre le premier flux et le dernier flux ou la date du cours < 365.
- Résultat exposé en `?float` ; arrondi et formatage (« 10,00 % », « -12,35 % ») dans une extension/filtre Twig avec `NumberFormatter` (`intl`).

### D9 — Performance

Volumétrie attendue : quelques dizaines de lignes, quelques centaines d'opérations.

- Liste : **deux requêtes** (lignes ; toutes les opérations triées), regroupement en mémoire, aucun N+1. XIRR : O(nombre de flux × itérations), négligeable.
- Pas de cache applicatif des performances : recalcul à chaque affichage, simple et toujours juste. À revoir seulement au-delà de quelques milliers d'opérations.
- Import : doublons cherchés par lot (une requête par type de clé), un seul `flush`.
- Actualisation : appels parallèles et bornés en durée (D5) ; c'est le seul point lent, borné à ~10 s.

## Risks / Trade-offs

- **[Yahoo coupe ou restreint l'API non officielle (429, exigence de cookie/« crumb », changement de format)]** → toutes les lignes passent en « cours indisponible » (RG-17) : derniers cours conservés, l'application reste utilisable. Adaptateur isolé derrière `FournisseurCours` : remplacement par une autre source sans toucher au domaine. Si plus aucune source sans clé ne fonctionne, il faudra revenir sur Q11 (source avec clé gratuite) — décision du donneur d'ordre.
- **[CGU de Yahoo : usage automatisé non formellement autorisé]** → usage personnel, un appel par ligne et par clic, aucune redistribution. Risque juridique faible mais réel, à accepter explicitement par le donneur d'ordre (QT-5).
- **[ISIN de secours renvoyant une autre cotation que celle détenue (autre place, autre devise)]** → la devise est lue dans la réponse et convertie : la valeur reste juste à l'écart de cotation près. Accepté.
- **[Import dépendant d'internet]** → seul un transfert entrant hors euro déclenche un appel ; tout autre fichier s'importe hors ligne. Panne BCE → refus de fichier (Q17), réessayable.
- **[Jours sans taux BCE]** → voir QT-1 : selon la réponse, des imports légitimes peuvent être refusés et des cours en dollars déclarés indisponibles certains jours.
- **[Format d'export du courtier qui change (libellés d'en-têtes, de types)]** → fichier refusé avec le message RG-02/RG-03, rien n'est importé ; adaptation de la table de correspondance.
- **[Précision des flottants du fichier]** → conversion immédiate en décimal exact et arrondi au centime (D2).
- **[`vendor/` désynchronisé (phpspreadsheet fantôme)]** → `composer install` avant de coder (D1).
- **[Upload de fichier]** → validation `File` (extension, type MIME `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` ou `application/zip`, 2 Mo), lecture depuis le fichier temporaire sans le conserver, CSRF actif, limites de lignes (D1).
- **Effets de bord sur d'autres capacités** : aucun (aucune capacité existante).

## Migration Plan

1. `composer install` (nettoyage du `vendor/`), puis `composer require openspout/openspout symfony/lock` ; ajout de `ext-bcmath`, `ext-zip`, `ext-xmlreader` dans `require`.
2. Entités `Ligne` (dernier cours en colonnes), `Import`, `Operation`, enums `TypeOperation` et `TypeImport` ; `php bin/console make:migration` ; relire le SQL (index `(ligne_id, date)`, UNIQUE `isin`, UNIQUE `id_courtier`, FK) et la méthode `down()`.
3. `doctrine:migrations:migrate -n` en dev et en test ; vérifier la réversibilité par `doctrine:migrations:migrate prev -n` puis re-migration.
4. Retour arrière : `migrate prev` supprime les trois tables ; aucune donnée préexistante n'est concernée.

## Open Questions

Questions métier pour le donneur d'ordre (le lead-tech ne les tranche pas). QT-1 est bloquante : sa réponse change RG-07 et RG-18 et les tests.

- **QT-1 (bloquante) — Jour sans taux de change publié.** La source officielle (BCE) ne publie aucun taux les week-ends et jours fériés (1er janvier, Vendredi et Lundi saints, 1er mai, 25 et 26 décembre), ni le taux du jour avant 16 h. Pour un transfert entrant hors euro daté d'un tel jour (RG-07), et pour un cours en dollars daté d'un tel jour (RG-18 — les bourses américaines ouvrent le Lundi de Pâques, le 1er mai et le 26 décembre) :
  - A : utiliser le dernier taux publié à cette date ou avant (ex. le vendredi pour un samedi) ;
  - B : appliquer strictement « le taux du jour » : transfert → fichier refusé (Q17) ; cours → cours indisponible (RG-17).
- **QT-2 (non bloquante) — Achat ou vente le même jour qu'une division d'actions.** La quantité achetée ce jour-là est-elle multipliée par le ratio (comptée avant la division) ou non (comptée après) ? Proposition technique par défaut : comptée après (non multipliée), puisque le cas limite « achat après une division » n'est pas multiplié.
- **QT-3 (non bloquante) — Date du cours antérieure au dernier flux.** Le cours de clôture de la veille peut être daté d'avant un achat fait aujourd'hui. RG-12 place alors la valeur actuelle avant l'achat. Faut-il dater la valeur actuelle de la date du cours (texte actuel) ou du plus tardif des deux (date du cours, date du dernier flux) ? Même question pour l'atténuation RG-19.
- **QT-4 (non bloquante) — Opérations sur titres identiques, recouvrement partiel.** Si la base contient déjà un dividende (date, ISIN, montant) et qu'un nouveau fichier en contient deux identiques, faut-il en importer un (comptage, retenu par défaut, D4) ou aucun ?
- **QT-5 (à acter) — Source de cours non officielle.** Aucune source gratuite, sans compte ni clé, n'est officielle pour les actions européennes et américaines. Le donneur d'ordre accepte-t-il Yahoo Finance (API non documentée, CGU n'autorisant pas formellement l'accès automatisé, coupure possible sans préavis) ? Sinon, il faut revenir sur Q11 (source officielle avec clé gratuite).
- **QT-6 (non bloquante) — Total portefeuille avec une division sans ratio.** RG-15 ne met « — » que si une ligne détenue n'a pas de valeur actuelle. Une ligne détenue dont une division n'a pas de ratio a une quantité, donc une valeur actuelle, fausses : le total doit-il aussi afficher « — » dans ce cas ?
- **QT-7 (non bloquante) — Numérotation « ligne <n> du fichier ».** Retenu par défaut : numéro de ligne tel qu'affiché dans Excel (en-tête = ligne 1). À confirmer, car le scénario RG-03 ne précise pas.
- **QT-8 (non bloquante) — Fichier trop volumineux.** Un fichier de plus de 5 Mo ou de plus de 10 000 lignes est refusé par sécurité. Proposition : réutiliser le message RG-02. Un message dédié est-il souhaité ?
