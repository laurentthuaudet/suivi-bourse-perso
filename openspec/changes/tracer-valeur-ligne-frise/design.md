# Design — Tracer la valeur de la ligne sur la frise

## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes, Impact). Règles : deltas `specs/02-performance-lignes/spec.md` (RG-173, RG-176 à RG-179, RG-187 à RG-189) et `specs/03-cours-en-ligne/spec.md` (RG-180 à RG-186, RG-190).

État actuel utile au choix technique :

- **Actualisation** (`ActualisationCours::actualiser()`) : `ActualisationCw8::lancer()` envoie les demandes du CW8, puis `FournisseurCours::coursDes()` (bloquant) récupère le dernier cours des lignes détenues (`/v8/finance/chart/<ticker>?range=5d`, symbole puis code ISIN par `/v1/finance/search` en secours, délai global de 10 s), convertit en euros par `FournisseurTauxChange::taux()` (BCE, appel synchrone par devise et par jour), `flush()`, puis `ActualisationCw8::terminer()` lit, détecte la rupture, écrit en une transaction et rend l'avertissement RG-107.
- **Mécanisme CW8** (archive `2026-12-08-charger-cw8-jours-manquants`) : classe pure `PlanHistoriqueCw8` (cas Rien / Complet / Courant, présent, remontée, marge de 14 jours, 90 jours), `RuptureHistoriqueCw8::existe()` (20 %), `CoursCw8Repository::remplacer()` (`INSERT … SELECT FROM json_to_recordset … ON CONFLICT DO UPDATE`), `EtatHistoriqueCw8` (une rangée, date du dernier rechargement complet). Aucune écriture avant que toutes les réponses soient lues.
- **Frise** (archive `2026-12-09-afficher-frise-operations`) : `FriseLigne::calculer()`, calcul pur en `Number`, transmis en numéros de jour et centimes entiers ; courbe CW8 en deux tableaux parallèles `j`/`c`, marches `stepped: 'after'` ; messages et légende rendus par Twig ; `--frise-valeur` (violet) est déjà la couleur du point « Valeur actuelle ».
- **Quantité** : `QuantiteDetenue::calculer()` (RG-09) et `PeriodesDetention::calculer()` (RG-87) parcourent les opérations retenues jour par jour (divisions avec ratio d'abord, puis achats, puis ventes) mais ne rendent que le résultat final ou les périodes, pas la quantité jour par jour. Le ratio d'une division du courtier est saisi par l'utilisateur (RG-24), `NUMERIC(18, 6)`.
- **Suppression d'une ligne** : `LigneRepository::supprimerSansOperation()` est un `DELETE` DQL, qui ne déclenche aucune cascade de l'ORM.
- **Tests** : aucun appel réseau (`ReseauInterdit` en `when@test`), doublures en mémoire des fournisseurs, `MockHttpClient` + `MockClock` pour les fournisseurs Yahoo et BCE. Aucune fixture de réponse Yahoo réelle (les réponses sont construites dans les tests).

### Ce que Yahoo renvoie réellement (vérifié le 09/12/2026, appels manuels)

Appel `v8/finance/chart/NVDA?period1=…&period2=…&interval=1d&events=split` autour de la division 10:1 du 10/06/2024 :

- `indicators.quote[0].close` est **corrigé des divisions** : le 07/06/2024 (coté environ 1 208 USD) est rendu `120.888…`. Il n'est **pas** corrigé des dividendes ; `indicators.adjclose` l'est (divisions et dividendes) et ne doit jamais être lu.
- `events.splits` donne chaque division comprise dans la période demandée : `{"date": 1718026200, "numerator": 10.0, "denominator": 1.0, "splitRatio": "10:1"}`, `date` étant l'horodatage de la barre du jour de la division (déjà cotée après division). Clé de l'objet et `date` peuvent différer (`interval=3mo` : clé = début du trimestre, `date` = jour réel) : seule `date` est lue.
- **Une période qui se termine avant la division rend quand même des cours corrigés, sans l'événement** (demande du 01/06 au 07/06/2024 : `close` = `120.888…`, pas de `events`). La correction porte sur toutes les divisions jusqu'à aujourd'hui, quelle que soit la période.
- `meta` contient `currency`, `exchangeTimezoneName`, `regularMarketPrice`, `regularMarketTime` et `firstTradeDate` quelle que soit la période.
- Volume : historique quotidien de NVDA du 01/01/2009 à décembre 2026, 515 Ko bruts, **155 Ko compressés** (HttpClient demande gzip quand zlib est chargé), avec ses deux divisions (4:1 du 20/07/2021, 10:1 du 10/06/2024). Le client HTTP de Symfony négocie HTTP/2 par défaut en HTTPS, et le cURL de PHP le gère.
- BCE (`csvdata`, USD, année 2024) : 257 lignes, 2 Ko compressés ; environ 40 Ko compressés pour 18 ans. Une demande de 18 ans a échoué une fois (délai), réussi ensuite sur un an.
- Base de développement : une seule division du courtier, NVIDIA ratio 10 le 10/06/2024, même date que chez Yahoo.

## Goals / Non-Goals

**Goals**

- Retrouver le cours tel que coté chaque jour à partir des données de Yahoo, de façon exacte et testable sans réseau.
- Contrôler les divisions du courtier face à celles de Yahoo et recaler les dates à l'affichage, sans toucher aux données conservées ni aux chiffres clés.
- Réutiliser le mécanisme du CW8 (plan pur, rupture, écriture unique après lecture) pour chaque ligne, sans changer le comportement du CW8.
- Ne rien changer au chemin du dernier cours (RG-16 à RG-18) : ni requêtes, ni messages, ni tests existants.
- À l'ouverture du panneau : trois lectures indexées de plus (cours, divisions de Yahoo de la ligne, taux de sa devise), aucun appel réseau.

**Non-Goals**

- Corriger le CW8 des divisions (fonds sans division, RG-160 couvre le cas).
- Utiliser l'historique ou les divisions de Yahoo pour la quantité détenue, la valeur actuelle, les performances ou RG-18 (proposition : aucun calcul existant ne change).
- Réviser périodiquement les taux de la BCE (publiés une fois, jamais corrigés en pratique).
- Signaler les divisions de Yahoo sur la frise autrement que par le message de RG-189 (pas de point dédié).
- Sous-échantillonnage de la courbe, outil de test JavaScript.
- Verrou entre deux actualisations simultanées (un seul utilisateur, écritures idempotentes, comme pour le CW8).

## Decisions

### D1 — Cours tels que cotés : reconstitués avec les divisions de Yahoo telles que publiées, demande jusqu'à aujourd'hui

Pour chaque jour `d` rendu par Yahoo : `coté(d) = close(d) × Π (numerator ÷ denominator)` sur les divisions de `events.splits` **de la même réponse** dont le jour (horodatage converti dans le fuseau de la place, comme les barres) est **strictement postérieur** à `d` ; la barre du jour de la division est déjà cotée après division. Un regroupement (`1:10`) donne un facteur inférieur à 1 sans traitement particulier.

- **Divisions de Yahoo, à leur date de Yahoo, avant tout recalage.** La reconstitution défait exactement la correction que Yahoo a appliquée, avec ses dates et ses ratios : le cours conservé est celui coté chaque jour selon Yahoo. Les divisions du courtier n'interviennent jamais ici ; le recalage de RG-187 est fait au calcul de la courbe (D8), réversible, et suit un ratio modifié par l'utilisateur sans actualiser les cours.
- **Condition d'exactitude** : la réponse doit contenir toutes les divisions postérieures à chaque jour rendu. Comme Yahoo corrige jusqu'à aujourd'hui quelle que soit la période (vérifié), **toute demande d'historique d'une ligne porte du début voulu jusqu'à demain** (`period2` = maintenant + 1 jour, `interval=1d`, `events=split`), puis la réponse est filtrée côté application sur la période du plan (`[du, au[`).
- Calcul en `Number` en trois temps : la clôture lue (`Decimal::depuisNombre()`) est d'abord ramenée à **7 chiffres significatifs**, ce qui élimine le bruit des flottants simple précision de Yahoo (≈ 7,2 chiffres) ; elle est ensuite multipliée par les ratios des divisions postérieures (numérateur ÷ dénominateur, lus de même) ; le cours coté est enfin conservé arrondi à 6 décimales (`120.888000488…` → `120.8880` → `× 10` → `1208.880000`). L'erreur relative est d'au plus 5 × 10⁻⁷, de l'ordre de la précision de la source ; la valeur décimale exacte est retrouvée chaque fois que le cours corrigé a 7 chiffres significatifs ou moins (cours à 2 décimales, facteur en puissances de 2 et de 5).
- Unité : `GBp`/`GBX` ramenés en livres (÷ 100), comme `YahooFournisseurCours::enUniteMonetaire()`, à factoriser. La devise retenue est celle de `meta.currency` de la réponse.
- Les divisions de la réponse sont rendues avec les cours, pour être conservées (RG-190, D2, D7).

Options écartées :

- **Conserver les cours corrigés de Yahoo et exprimer la quantité dans les unités d'aujourd'hui** : les cours conservés changeraient à chaque nouvelle division (contraire au cas limite de RG-180) ; une division de ratio inférieur à 1,25 passerait sous le seuil de rupture.
- **Reconstituer avec les divisions déjà recalées sur les dates du courtier** : les cours conservés dépendraient des opérations importées et des ratios saisis à la date de l'actualisation ; une correction de ratio ou une exclusion imposerait de recharger l'historique. Le recalage au calcul (D8) donne la même courbe sans ce couplage.
- **Période courte + point d'ancrage**, ou **deuxième demande `interval=3mo&events=split`** : économisent le volume des remontées, mais l'ancre rend la rupture indétectable ; inutile depuis RG-186, qui espace les remontées sans résultat.
- **`adjclose`** : corrigé aussi des dividendes, contraire au cas limite « dividende : ne modifie pas la courbe ».

Conséquence voulue : une nouvelle division publiée par Yahoo ne modifie pas les cours conservés et ne déclenche pas de rupture (le cours coté du dernier jour est inchangé, cas limite RG-185).

### D2 — Schéma : séries, divisions de Yahoo et état par ligne

| Table | Colonnes | Clé, index, contraintes | Volume |
|-------|----------|-------------------------|--------|
| `cours_ligne` | `ligne_id INT NOT NULL`, `jour DATE NOT NULL`, `cloture NUMERIC(18, 6) NOT NULL` (devise de cotation, cours coté) | clé primaire `(ligne_id, jour)` ; clé étrangère vers `ligne(id)` **`ON DELETE CASCADE`** | ≈ 3 200 jours cotés par ligne de 2009, ≈ 130 000 à 180 000 rangées, ≈ 8 Mo + 5 Mo d'index |
| `division_cours_ligne` | `ligne_id INT NOT NULL`, `jour DATE NOT NULL`, `numerateur NUMERIC(18, 6) NOT NULL`, `denominateur NUMERIC(18, 6) NOT NULL` | clé primaire `(ligne_id, jour)` ; clé étrangère `ON DELETE CASCADE` ; `CHECK (numerateur > 0 AND denominateur > 0)` | quelques rangées par ligne au plus |
| `etat_historique_ligne` | `ligne_id INT NOT NULL`, `devise VARCHAR(3) NULL`, `dernier_rechargement_complet DATE NULL`, `couvert_jusqu_au DATE NULL`, `sans_resultat_le DATE NULL` | clé primaire `ligne_id`, clé étrangère `ON DELETE CASCADE` | une rangée par ligne |
| `taux_change` | `devise VARCHAR(3) NOT NULL`, `jour DATE NOT NULL`, `taux NUMERIC(18, 8) NOT NULL` (devise pour 1 €, comme `operation.taux_change`) | clé primaire `(devise, jour)` | ≈ 4 600 rangées par devise utilisée |

- Entités Doctrine mappées pour `doctrine:schema:validate` et `make:migration` (identité composite avec l'association `ligne` en `#[ORM\Id]`, `#[ORM\JoinColumn(onDelete: 'CASCADE')]`), jamais hydratées : lecture et écriture en SQL direct dans les repositories, comme `CoursCw8Repository` (`json_to_recordset`, `ON CONFLICT … DO UPDATE`).
- **`ON DELETE CASCADE` en base** et non en cascade de l'ORM : la suppression d'une ligne passe par un `DELETE` DQL (RG-32, RG-37) ; cours, divisions de Yahoo et état disparaissent avec elle (cas limites RG-37, RG-190) ; réimportée, la ligne a un nouvel identifiant et tout est redemandé.
- **Divisions de Yahoo : table à part plutôt que colonnes sur `cours_ligne`** (un ratio sur la rangée du jour de la division) : la date d'une division de Yahoo n'est pas toujours un jour dont le cours est conservé (division antérieure à la plus ancienne opération mais dans la marge, ou jour sans clôture rendue) ; une colonne presque toujours vide sur 180 000 rangées ; lecture par ligne en une requête minuscule. **Numérateur et dénominateur** plutôt qu'un ratio arrondi : un regroupement 1:3 garde sa valeur exacte ; le ratio (numérateur ÷ dénominateur, échelle 12) est calculé à la lecture pour la comparaison de RG-187.
- **Devise sur l'état de la ligne**, pas sur chaque cours : une réponse de Yahoo n'a qu'une devise. Une devise différente de celle conservée déclenche le rechargement de RG-185.
- **`couvert_jusqu_au`** : dernier jour pour lequel une demande a abouti, borné à la veille du jour même (choix par défaut RG-180 : ligne soldée couverte même sans cours le jour de sa dernière opération ; un jour n'est couvert qu'à partir du lendemain).
- **`sans_resultat_le`** : jour (Paris) de la dernière demande aboutie sans résultat utile (RG-186), nul sinon ; remis à nul par une demande qui obtient un cours au plus tard le jour de la plus ancienne opération.
- `taux_change` est une table commune à toutes les lignes d'une devise ; ses bornes se lisent par `MIN`/`MAX(jour)` sans état.

Options écartées : colonnes sur `ligne` (entité gérée par l'ORM et `flush()` dans la même actualisation : risque d'écrasement croisé avec l'écriture SQL) ; identifiant technique + contrainte d'unicité comme `cours_cw8` (un index de plus sur 180 000 rangées pour rien) ; taux convertis à l'écriture (`cloture_eur`) : un taux manquant ou corrigé imposerait de réécrire les cours, et RG-178 doit distinguer cours et taux manquants.

### D3 — Plan par ligne : généralisation du plan du CW8

Les classes pures du CW8 sont généralisées, sans changement de comportement pour le CW8 (ses tests restent verts, seuls les noms changent) :

- `PlanHistoriqueCw8` → `PlanHistorique`, avec des entrées de plus : `?\DateTimeImmutable $finDemandee` (dernière opération d'une ligne soldée, exclues comprises ; nul = jusqu'au jour même), `bool $rechargementPeriodique` (faux pour une ligne soldée, RG-182), `?\DateTimeImmutable $couvertJusquAu`, `?\DateTimeImmutable $sansResultatLe`. Le CW8 l'appelle avec `null`, `true`, `null`, `null`.
- `PeriodeCw8` → `PeriodeHistorique`, `CasPlanCw8` → `CasPlanHistorique`, `RuptureHistoriqueCw8` → `RuptureHistorique` (même seuil, même calcul sans division).

| Ligne | Cas | Demandes |
|-------|-----|----------|
| sans opération | Rien | aucune |
| soldée, `couvert_jusqu_au ≥ dernière opération`, sans remontée due | Rien | aucune (RG-180) |
| aucun cours conservé et `sans_resultat_le` daté de 90 jours ou moins | Rien | aucune (RG-186) |
| aucun cours conservé ; ou détenue et rechargement dû (jamais, ou > 90 jours) | Complet | de la plus ancienne opération − 14 jours à la fin demandée |
| sinon | Courant | présent : du dernier jour conservé, inclus, à la fin demandée (omis pour une soldée couverte) ; remontée si une opération précède le plus ancien cours conservé **et** `sans_resultat_le` est nul ou daté de plus de 90 jours (RG-181, RG-186) |

Les 90 jours de RG-186 se comptent comme ceux de RG-182 (dates « AAAA-MM-JJ » en UTC, `diff()->days > 90`). Un rechargement périodique (RG-182) reste dû même pendant l'attente de RG-186 : il porte de toute façon sur toute la période.

Entrées lues en trois requêtes pour toutes les lignes : bornes des opérations par ligne (`MIN`/`MAX(date)` groupés, exclues comprises), bornes des cours conservés par ligne avec la clôture du dernier jour (`DISTINCT ON (ligne_id)`), états. Détenue ou soldée : `Portefeuille::lignes()`, déjà calculé pour RG-16 (l'actualisation ne l'appelle plus qu'une fois au lieu de passer par `lignesDetenues()`).

Le « jour même » est celui de Paris (choix par défaut RG-180), comme pour le CW8.

### D4 — Orchestration : `ActualisationHistoriqueLignes`, en deux temps comme le CW8

Nouveau service à côté d'`ActualisationCw8` (pas de fusion : messages, stockage et cardinalité diffèrent), appelé par `ActualisationCours` :

1. **`lancer()`**, juste après `ActualisationCw8::lancer()` et **avant** `coursDes()` : plans de toutes les lignes ; une demande par ligne qui en a une (D5) ; demandes de taux pour les devises déjà connues (D6). Elles progressent pendant la récupération des derniers cours.
2. **`terminer()`**, après `ActualisationCw8::terminer()` :
   - lecture de chaque réponse : cours cotés (D1), divisions, devise, filtrage sur les périodes du plan ;
   - rupture (RG-185, lignes détenues en cas courant seulement) : réponse contenant le dernier jour conservé et cours coté obtenu qui s'en écarte de plus de 20 %, ou devise différente → une demande complète par ligne en rupture, **toutes en parallèle**, lues ensuite ;
   - sans résultat (RG-186) : action inconnue, ou complet / remontée sans aucun cours au plus tard le jour de la plus ancienne opération → `sans_resultat_le` = jour même ; les cours obtenus (complet commençant trop tard, présent) restent conservés ;
   - demandes de taux pour les devises apparues dans ces réponses et pas encore demandées (première actualisation d'une ligne soldée hors euro), en parallèle, lues ;
   - écriture (D7). Rend **rien** : aucun message (RG-183) ; le nombre « <n> sur <total> » de RG-16 reste calculé sur les seuls derniers cours.

Cas par ligne, alignés sur `ActualisationCw8` :

- Complet obtenu (au moins un cours) → remplace l'historique et les divisions, date du rechargement = jour même, devise, `couvert_jusqu_au` ; en échec → rien, redemandé au clic suivant (RG-183).
- Courant sans rupture → présent et remontée obtenus écrits, avec leurs divisions (le présent gagne pour un même jour) ; un échec de l'un n'empêche pas l'écriture de l'autre.
- Rupture + complet obtenu → le complet seul ; rupture + complet en échec → **rien** de cette ligne (RG-185), le dernier cours de RG-16 étant déjà écrit par son propre `flush()`.

Ordre de lancement : CW8, puis présents des lignes détenues, remontées, lignes soldées, complets en dernier, pour que les petites demandes passent devant si la connexion sérialise (voir Risques). Aucun plafond par clic (choix par défaut RG-182). Les lignes non abouties ne demandent aucune file de reprise : leur état inchangé redonne le même plan au clic suivant.

### D5 — Fournisseur : `FournisseurHistoriqueLigne`, distinct du dernier cours

Nouvelle interface `FournisseurHistoriqueLigne::demander(Ligne, PeriodeHistorique): HistoriqueLigneAttendu` (lecture différée, comme `HistoriqueCw8Attendu`), implémentée par `YahooHistoriqueLigne` :

- ticker par le symbole et la place (`YahooFournisseurCours::ticker()`), sinon recherche par code ISIN lancée dans `demander()` et demande « chart » lancée à la lecture, dans le temps restant ; la résolution (`ticker()`, `tickerDeRecherche()`, unité monétaire) est extraite dans une classe commune `TickerYahoo` sans changer `YahooFournisseurCours` ;
- requête `period1` = début à 00:00 Europe/Paris, `period2` = maintenant + 1 jour, `interval=1d`, `events=split`, jamais `range` ;
- délai propre de 10 s par demande (`max_duration`), courant en parallèle de celui des derniers cours ;
- résultat à trois issues, pour RG-183 et RG-186 :
  - **obtenu** : `{devise, cours: array<'AAAA-MM-JJ', Number> cotés, divisions: array<'AAAA-MM-JJ', {numerateur, denominateur}>}` ;
  - **sans résultat** : HTTP 404 de « chart » (action inconnue ou retirée de la cote), recherche ISIN sans action, réponse lisible sans aucun cours ;
  - **échec** : injoignable, délai dépassé, 429, autre erreur HTTP, réponse illisible.
- Un jour sans clôture ou à clôture non positive est ignoré (cas limite RG-180) ; une division à numérateur ou dénominateur non positif ou illisible est ignorée **et** rend la réponse en échec (la reconstitution serait fausse) : redemandée au clic suivant.

**Pas de fusion avec la demande du dernier cours.** La réponse d'une demande d'historique contient bien `meta.regularMarketPrice` (vérifié) et pourrait servir RG-16, mais :

- une demande complète (jusqu'à 515 Ko) qui échoue ou dépasse le délai ferait aussi échouer le dernier cours, avec le message de RG-17, à la mise en service et à chaque rechargement ;
- RG-16 à RG-18, leur code et leurs tests restent intacts ;
- le coût est une petite demande de plus par ligne détenue (quelques jours, 1 à 2 Ko), sans effet notable sur la limitation de débit à ce volume (≈ 20 à 40 demandes par clic).

### D6 — Taux de la BCE : série conservée par devise

- Nouvelle interface `FournisseurHistoriqueTaux::demander(string $devise, \DateTimeImmutable $du): TauxAttendus` (même API BCE `EXR/D.<devise>.EUR.SP00.A`, `startPeriod`/`endPeriod`, `csvdata`, requête asynchrone avec délai de 10 s), lecture du CSV extraite de `BceFournisseurTauxChange::lireCsv()` dans une classe commune ; `BceFournisseurTauxChange` (RG-18) inchangé dans son comportement.
- Période par devise, sans état propre : besoin = plus ancien premier jour de détention − 14 jours parmi les lignes de cette devise (les mêmes 14 jours que `JOURS_EN_ARRIERE`, pour trouver le dernier taux publié avant) ; demande du dernier jour conservé, inclus, à aujourd'hui, plus une remontée jusqu'à la veille du plus ancien jour conservé si le besoin le précède. Taux écrits par `ON CONFLICT DO UPDATE`.
- Devises connues dès `lancer()` : `etat_historique_ligne.devise` et `ligne.cours_devise`, hors `EUR` ; les autres sont demandées dans `terminer()` (D4).
- **Jour sans taux** (week-end, férié TARGET) : rien n'est conservé ce jour-là ; la lecture prend le dernier taux publié avant (RG-184), par la même recherche dichotomique que les cours (D8). Devise sans série BCE : réponse vide, rien de conservé, redemandée à chaque clic (demande courte) ; RG-178 s'applique.

Options écartées : appeler `FournisseurTauxChange::taux()` jour par jour (milliers d'appels synchrones) ; convertir à l'écriture (D2) ; demander les taux à l'ouverture du panneau (appel réseau à l'affichage, panneau dépendant de la BCE).

### D7 — Écriture

Après lecture de toutes les réponses et décisions prises (rien à annuler, comme RG-160), une transaction **par ligne** :

- complet : `DELETE` des cours **et des divisions** de la ligne, puis insertion (RG-182 et RG-190 : un jour ou une division absents de la réponse ne sont plus conservés) ;
- présent et remontée : `INSERT … ON CONFLICT (ligne_id, jour) DO UPDATE` des cours et des divisions ; seules les divisions datées à partir du début de la période demandée sont conservées (cas limite RG-190 : division antérieure à la période non conservée), celles postérieures à la fenêtre d'une remontée (rendues parce que la demande va jusqu'à aujourd'hui) étant simplement réécrites à l'identique ;
- mise à jour de l'état dans la même transaction.

Une transaction par devise pour les taux. Une ligne en erreur de base n'empêche pas l'écriture des autres ; elle redemande au clic suivant.

Cohérence cours / divisions : les cours d'un jour `d` ont été reconstitués avec les divisions de Yahoo postérieures à `d` connues lors de leur demande. Une division publiée après leur demande est sans effet sur eux : `close(d)` n'en était pas encore corrigé quand ils ont été obtenus, et la demande suivante (présent), qui va jusqu'à aujourd'hui, la contient et reconstitue correctement les jours qu'elle rend. Une division que Yahoo **retire ou redate** après coup laisse des cours et des divisions conservés cohérents entre eux mais faux : ils sont tous remplacés au rechargement périodique suivant (≤ 90 jours), ou plus tôt si le dernier jour s'en trouve décalé de plus de 20 % (RG-185).

Au premier clic, ≈ 40 insertions de ≤ 4 500 rangées en JSON (≈ 200 Ko chacune) : quelques dizaines de millisecondes par ligne.

### D8 — Calcul de la courbe dans `FriseLigne`

Entrées nouvelles, lues par `Portefeuille::panneau()` (trois requêtes indexées, ≈ 4 ms chacune au plus) : `SerieJournaliere` des cours cotés de la ligne, devise, liste des divisions de Yahoo de la ligne, et `SerieJournaliere` des taux de cette devise (nulle en euros).

- **`SerieJournaliere`** : la recherche dichotomique et le parcours d'intervalle de `SerieCw8` (`coursAu()`, `cotationsEntre()`) extraits dans une classe générique ; `SerieCw8` la compose sans changer son API (ses tests restent verts).
- **Quantité jour par jour** : nouvelle méthode `QuantiteDetenue::parJour(list<Operation>): array<'AAAA-MM-JJ', Number>` (quantité à la fin de chaque jour d'opération), écrite sur la même boucle que `calculer()`, et `calculer()` réécrit pour l'utiliser : une seule définition de RG-09. Opérations retenues seulement (RG-95). Quantité ≤ 0 → valeur 0 (RG-87).

**Concordance des divisions (RG-187 à RG-189)** : nouvelle classe pure `ConcordanceDivisions::calculer(list<division du courtier>, list<division de Yahoo>): ConcordanceDivisions`, testée sans noyau.

- Divisions du courtier : non exclues (retenues), avec ratio (sans ratio, RG-179 a déjà retiré la courbe). Divisions de Yahoo : toutes celles conservées pour la ligne, ratio = numérateur ÷ dénominateur à l'échelle 12.
- Paires candidates : même ratio (`|ratio courtier − ratio Yahoo| ≤ 0,000001`) et écart de 0 à 7 jours calendaires, bornes comprises (numéros de jour, sans fuseau).
- **Appariement un à un, glouton** sur les paires triées par écart croissant, puis date de Yahoo la plus ancienne, puis date du courtier la plus ancienne : une division déjà appariée d'un côté ou de l'autre est sautée. Cela donne « la plus proche en date, la plus ancienne à écart égal » dans les deux sens (cas limites RG-187). Avec quelques divisions par ligne, le coût est négligeable.
- Résultat : paires `(jourCourtier, jourYahoo, ratio Yahoo)` ; divisions du courtier sans paire ; divisions de Yahoo sans paire.

**Division du courtier postérieure au dernier jour d'historique conservé** (choix par défaut RG-188) : comptée sans paire, même si une division de Yahoo concorderait, avant même l'appariement, pour qu'elle ne capte pas une division de Yahoo qui relèverait sinon de RG-189. Le dernier jour conservé est lu sur la série des cours. Effet : courbe retirée jusqu'à l'actualisation qui obtient les cours de ces jours et, le cas échéant, la division de Yahoo.

**Ordre des contrôles** (un seul message parmi les trois premiers, choix par défaut RG-188) :

1. division non exclue sans ratio (`divisionARenseigner`) → RG-179, courbe retirée ;
2. premier jour de détention sans cours au plus tard ce jour-là → RG-178 cours ; sinon sans taux au plus tard **le jour du cours retenu pour ce premier jour** → RG-178 taux, à la date du premier jour de détention ; courbe retirée. Les deux séries prenant le dernier connu avant, si le premier jour de détention a un cours et que le jour de ce cours a un taux, tous les jours suivants en ont : un seul contrôle de chaque ;
3. division du courtier sans paire → RG-188, date de la plus ancienne, courbe retirée ;
4. courbe tracée ; division de Yahoo sans paire datée pendant une période de détention (`PeriodesDetention`, du début à la fin inclus ; période en cours jusqu'à la fin de l'axe) → RG-189, date de la plus ancienne, en plus de la courbe. Jamais avec 1 à 3, la courbe n'étant alors pas tracée.

Le message de RG-171 (CW8) est indépendant et précède toujours ces messages.

**Recalage (RG-187)** : chaque paire d'écart non nul donne un intervalle et un facteur appliqués au cours coté conservé :

- Yahoo plus tôt (`jourYahoo < jourCourtier`) : pour `jourYahoo ≤ d < jourCourtier`, cours × ratio (le cours est déjà divisé, la quantité pas encore) ;
- Yahoo plus tard (`jourCourtier < jourYahoo`) : pour `jourCourtier ≤ d < jourYahoo`, cours ÷ ratio ;
- ratio de Yahoo (numérateur ÷ dénominateur), qui défait exactement le pas de Yahoo ; il ne diffère de celui du courtier que sous le millionième.

`coursAjuste(d) = coursCote(d) × Π facteurs des intervalles contenant d`, évalué au jour du cours retenu **et** au jour `d` du point : le facteur dépend du jour `d` (unité de la quantité ce jour-là), le cours étant celui du dernier jour coté au plus tard `d`. Les intervalles ne changent que les points de ces quelques jours ; les cours conservés, la quantité détenue et la valeur actuelle sont inchangés (cas limite RG-187).

**Points** : premier jour de détention ; chaque jour coté de la ligne pendant une période de détention ; chaque jour d'opération qui change la quantité (marche au samedi) ; chaque borne d'intervalle de recalage ; un seul point 0 au jour de la vente totale, puis rien jusqu'au rachat ; dernier jour. Valeur = quantité × cours ajusté ÷ taux (échelle 12), **arrondie au centime une seule fois** ; le taux est celui du jour du cours retenu (dernier jour coté au plus tard le jour du point), ou du dernier publié avant (RG-184).

**Fin** : ligne détenue valorisée → dernier point à la date de la valeur actuelle, montant **exactement** égal à la valeur actuelle (RG-11, même lue en pleine séance), points postérieurs écartés ; détenue sans valeur actuelle → plus tardif du dernier cours conservé et du dernier flux retenu ; soldée → fin de l'axe.

**Données et messages** :

- JSON : seulement la clé `ligne: {j: list<int>, c: list<int>} | null` (la clé `valeur` est déjà prise par le point « Valeur actuelle ») ; RG-187 à RG-189 n'ajoutent rien au JSON : le recalage est déjà dans les centimes, RG-188 donne `null` comme RG-178 et RG-179.
- Messages : deux propriétés publiques de `FriseLigne`, rendues par Twig après le message de RG-171 : `courbeLigneAbsente` (type RG-179 / RG-178 cours / RG-178 taux / RG-188, avec la date et, pour le taux, la devise) et `divisionNonSuivie` (date de RG-189, ou nulle). Les textes sont ceux des deltas, en constantes de `FriseLigne` comme `SANS_FLUX`.
- Légende : `'ligne' => 'Valeur de la ligne'` entre `argent` et `cw8` (RG-176), absente quand `ligne` est nul.

### D9 — Dessin et poids du panneau

- `frise_controller.js` : jeu de données `ligne` en `stepped: 'after'`, `pointRadius: 0`, entre l'argent net engagé et le CW8 ; infobulle (RG-173) : « Valeur de la ligne : … » entre les deux, seulement si le jour survolé est entre le premier et le dernier point de la série (même recherche que la courbe CW8). Couleur par une variable `--frise-ligne` dans les trois blocs de thème de `app.css` (clair, sombre explicite, sombre système), contraste ≥ 3:1 (RG-68). Aucun changement pour RG-187 à RG-189 côté navigateur.
- Poids : ≈ 3 200 points cotés pour une ligne de 2009, soit ≈ 40 Ko de plus dans l'attribut, ≈ 80 Ko au total avec la courbe CW8 ; pas de compression avec `php -S`. Acceptable en local (même raisonnement que la décision 3 de la frise). Repli si une mesure le contredit : jours en écarts successifs (≈ 2 caractères au lieu de 6) pour les deux séries, sans effet sur ce qui est lu.

### D10 — Tests

- **Fixtures** (`tests/Fixtures/yahoo/`, réponses « chart » réelles réduites, aucun nouvel appel réseau nécessaire pour les deux premières, déjà observées) :
  - NVDA du 03/06 au 14/06/2024 avec `events.splits` 10:1 (division le 10/06) ;
  - NVDA réduite à quelques jours autour du 20/07/2021 et du 10/06/2024 avec les deux divisions (4:1 et 10:1) : facteur cumulé 40 avant 2021 ;
  - réponse sans `events` (période sans division) ;
  - construites à partir de la même forme (le comportement est celui de Yahoo, les valeurs inventées) : regroupement 1:10, division 3:2, action de Londres en `GBp`, 404 « chart » (`{"chart":{"result":null,"error":{…}}}`), division à dénominateur nul ;
  - `tests/Fixtures/bce/` : extrait `csvdata` réel.
- **Unitaires sans noyau** :
  - reconstitution (division avant / le jour même / après la période, deux divisions cumulées, regroupement, pence, jour sans clôture, `adjclose` ignoré, division illisible → échec) ;
  - `YahooHistoriqueLigne` (paramètres `period1`/`period2`/`events`, filtrage sur la période, divisions rendues, ISIN en secours, trois issues obtenu / sans résultat / échec) avec `MockHttpClient` et `MockClock` ;
  - `PlanHistorique` : nouveaux cas (soldée couverte, samedi, soldée jamais rechargée, 90/91 jours de RG-182 et de RG-186, opération plus ancienne importée pendant l'attente) en plus des cas CW8 existants ; `RuptureHistorique` (inchangé) ;
  - `ConcordanceDivisions` : tous les cas limites de RG-187 à RG-189 (7 / 8 jours, week-end, 1,5 contre 3:2, 10 contre 5:1, regroupement, deux candidates de chaque côté, écart égal, division exclue, postérieure au dernier jour conservé) ;
  - lecteur CSV BCE et période par devise ; `SerieJournaliere` ; `QuantiteDetenue::parJour()` ;
  - `FriseLigne` : un test par cas limite de RG-173, RG-176 à RG-179, RG-184, RG-187 à RG-189 (scénario LVMH de RG-187 : 7 000,00 € les 10, 11 et 12/03/2025 ; ordre des messages), dont 4 500 jours avec borne de temps large.
- **Fonctionnels** : doublures `HistoriqueLigneEnMemoire` (périodes demandées enregistrées, scénario par demande : obtenu avec cours et divisions, sans résultat, échec, cours différents pour simuler une rupture) et `HistoriqueTauxEnMemoire`, branchées en `when@test` ; actualisation (RG-180 à RG-186, RG-190 : divisions conservées, remplacées au complet, non conservées avant la période ; messages de RG-16/RG-17 inchangés) ; suppression d'une ligne et de son import (cascade des trois tables) ; panneau (données `ligne` décodées, messages RG-178, RG-179, RG-188, RG-189, légende) ; ratio modifié (RG-24) puis panneau rouvert sans actualisation : recalage et contrôles refaits.
- **Navigateur ciblés** : `FriseLigneTest` étendu (courbe dessinée, infobulle d'un jour de détention, avant la détention, après la valeur actuelle, courbe absente avec message RG-188, message RG-189 sous une courbe tracée, changement de thème) ; commande `composer test:navigateur -- --filter 'FriseLigneTest|ThemeTest'`.

## Risks / Trade-offs

- [Yahoo change le format de `events.splits`] → divisions illisibles traitées en échec (D5), historique conservé inchangé ; une division nouvelle absente parce qu'illisible ne peut donc pas fausser les cours.
- [Yahoo corrige ses cours sans publier la division] → cours conservés non reconstitués avant cette division ; si le courtier l'a, RG-188 retire la courbe (cas prévu) ; s'il ne l'a pas non plus, quantité et cours sont tous deux dans l'unité d'après : la courbe est juste.
- [Division du courtier à plus de 7 jours de celle de Yahoo, ou ratio saisi faux] → RG-188 retire la courbe et RG-189 n'est pas affiché pour la division de Yahoo (cas limite) ; l'utilisateur corrige le ratio (RG-24), effet à l'ouverture suivante.
- [Recalage appliqué à tort : deux divisions de même ratio, l'une chez le courtier, l'autre chez Yahoo, réellement distinctes mais à moins de 7 jours] → improbable ; appariement documenté et testé.
- [Division Yahoo retirée ou redatée après coup] → cours et divisions conservés faux jusqu'au rechargement périodique (≤ 90 jours) ; voir D7.
- [Mise en service et rechargements périodiques : 40 historiques complets (≈ 6 Mo compressés) dans la même fenêtre de 10 s que les derniers cours] → HTTP/2 multiplexé négocié par défaut par le client de Symfony (à confirmer côté Yahoo par `getInfo('http_version')` ; en HTTP/1.1, `max_host_connections: 4` ferait attendre les derniers cours derrière les historiques, RG-17) ; ordre de lancement (D4) ; les lignes non abouties reprennent au clic suivant.
- [Limitation de débit (HTTP 429) à la mise en service] → traitée comme un échec (pas « sans résultat ») : silencieuse (RG-183), reprise au clic suivant.
- [Une 404 passagère de Yahoo comptée « sans résultat »] → la ligne n'est redemandée que 91 jours plus tard (RG-186). Seule la 404 de « chart » et la recherche vide comptent ; tout autre code d'erreur est un échec.
- [Rechargements périodiques groupés le même jour tous les 91 jours (cas limite accepté)] → même volume que la mise en service, quatre fois par an.
- [Durée de l'actualisation] → derniers cours ≤ 10 s, historiques en parallèle ; s'ajoutent, rarement, une rupture (≤ 10 s) et des taux de devises nouvelles (≤ 10 s). Cas courant : environ une seconde de plus pour lire et écrire.
- [Mémoire] → réponses lues une à une puis libérées ; 515 Ko de JSON décodé ≈ quelques Mo de tableaux PHP, sous la limite de 128 Mo.
- [Données de Londres en pence mêlées de livres chez Yahoo (erreurs connues de la source)] → saut d'un facteur 100 sur un jour ; au dernier jour conservé, déclenche RG-185 ; ailleurs, visible sur la courbe.
- [Régression du CW8 par la généralisation du plan, de la rupture et de la série] → renommage et extraction sans changement de comportement ; tests unitaires et fonctionnels du CW8 relancés sans autre modification que les noms.
- [Effets sur d'autres capacités] → RG-16 à RG-18 : code inchangé, un seul calcul de `Portefeuille::lignes()` ; import (RG-32, RG-36, RG-37) : cascade en base ; RG-24 : aucun effet sur les données conservées ; performances, liste, portefeuille actuel, objectifs : n'utilisent pas les nouvelles tables.

## Migration Plan

1. Migration générée par `make:migration` : `CREATE TABLE cours_ligne`, `division_cours_ligne`, `etat_historique_ligne`, `taux_change` avec clés primaires, contrôle de `division_cours_ligne` et clés étrangères `ON DELETE CASCADE` ; `down()` : `DROP TABLE` des quatre (clés étrangères d'abord). Aucune donnée insérée : sans historique, la frise affiche le message de RG-178 jusqu'au premier « Actualiser les cours ».
2. Aucune reprise ni réécriture de `ligne`, `operation`, `cours_cw8`, `etat_historique_cw8`.
3. Appliquer sur `app`, `app_test` et `app_test_navigateur` selon `CLAUDE.md`.
4. Retour arrière : `doctrine:migrations:migrate prev` puis code précédent ; seuls les historiques et divisions de Yahoo sont perdus, récupérables à la réinstallation (une nouvelle mise en service).

## Open Questions

Aucune. La période de détention de RG-189 compte son jour de début et son jour de fin (choix par défaut RG-189 de la proposition), comme en D8.
