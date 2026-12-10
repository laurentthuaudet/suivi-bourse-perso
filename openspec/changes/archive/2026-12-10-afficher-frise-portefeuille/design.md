# Design — Afficher la frise du portefeuille dans la liste des lignes

## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes, Impact). Règles : delta `specs/02-performance-lignes/spec.md` (RG-196 à RG-213, RG-76 modifiée). Conception de la frise d'une ligne : archives `2026-12-09-afficher-frise-operations`, `2026-12-09-tracer-valeur-ligne-frise` et `2026-12-10-interrompre-courbes-frise-hors-detention` (`design.md`).

État actuel utile au choix technique :

- **Liste des lignes** : `LigneController::rendreLaListe()` appelle `Portefeuille::lignesDeLaListe()` (une lecture hydratée de toutes les opérations, `CalculPerformance::ligne()` par ligne, une lecture de la série du CW8), puis `CalculPerformance::portefeuille()` et `comparaisonCw8()` (seconde lecture du CW8). Les `OperationsLigne` construites dans `Portefeuille::lignes()` sont **jetées** après le calcul : `PerformanceLigne` ne les garde pas. La même liste est rendue derrière le panneau ouvert par son adresse ou sur sa page de secours (RG-81, RG-82) ; ouvert par le cadre Turbo (`Turbo-Frame: panneau`), le panneau ne calcule pas la liste.
- **Frise d'une ligne** (`src/Portefeuille/Panneau/Frise/`) : `FriseLigne::calculer()` (axe, bandes, points groupés par jour, escalier, courbe CW8 par tronçon, valeur actuelle, légende), `TronconDeFrise::decouper()` (un tronçon par période, sans les ventes du jour qui la clôt), `ValeurDeLaLigne::calculer()` (contrôles RG-178, RG-179, RG-188, recalage RG-187, alerte RG-189, courbe par période en centimes), `PlacementCw8::apres()` (parts d'un flux), `SerieJournaliere` (dichotomie), `QuantiteDetenue::parJour()`. Tout est pur, en `Number`, transmis en numéros de jour et centimes entiers. Les fonctions qui produisent l'escalier, la courbe CW8, la légende et les textes d'infobulle sont **privées** à `FriseLigne`.
- **Lectures des cours** : `CoursLigneRepository::serie($id)` et `divisions($id)`, `EtatHistoriqueLigneRepository::deLaLigne($id)`, `TauxChangeRepository::serie($devise)` : une requête par ligne. `EtatHistoriqueLigneRepository::tous()` existe déjà (une requête).
- **Dessin** : `frise_controller.js` (paresseux, Chart.js importé à la connexion) lit `data-frise-donnees-value` ; le libellé « Valeur de la ligne » de l'infobulle des courbes est une constante de `assets/portefeuille/frise.js`. Le getter de valeur Stimulus **reparse le JSON à chaque lecture** (vérifié dans `assets/vendor/@hotwired/stimulus`) ; le contrôleur lit `this.donneesValue` à chaque `pointermove`, chaque dessin des bandes et chaque infobulle. Le gabarit du panneau porte des identifiants fixes (`#frise`, `#frise-infobulle`, `#frise-legende`, `#frise-indisponible`…) sur lesquels s'appuient les tests fonctionnels et navigateur ; `FriseLigneTest` (navigateur) vérifie qu'un seul graphique Chart.js existe panneau ouvert (`Object.keys(Chart.instances).length === 1`).
- **Turbo** : aucun `turbo-prefetch` désactivé hors des liens de panneau ; un lien de menu vers la liste survolé déclenche un `GET /` en préchargement. `php -S` traite une requête à la fois.

### Mesures (10/12/2026, PHP 8.5.12 CLI, opcache CLI inactif, base de dev en lecture seule)

- **Base de dev** : 5 lignes, 20 opérations, 4 404 cours de lignes (148 à 1 482 par ligne), 1 529 cours du CW8 (depuis le 22/12/2020), 995 taux, 4 divisions publiées. Coût attendu de la frise : quelques dizaines de millisecondes.
- **Pire cas « cours »** (synthétique, scripts du bloc-notes, aucun accès à la base) : 40 lignes détenues chacune 4 563 jours cotés (16/06/2009 au 10/12/2026), une sur deux en USD :
  - `FriseLigne::calculer()` complet par ligne : 45 ms ; ×40 : 1,8 s ;
  - `ValeurDeLaLigne::calculer()` seul : 32 ms par ligne, **1,3 s pour 40 lignes** (182 000 points) ; le coût est dominé par les `DateTimeImmutable` créés à chaque point (`valeur()`, `jourAu()`, `Jours::numero()` : ≈ 3,5 µs sur ≈ 7 µs par point), le calcul en `Number` ne pesant que ≈ 0,4 µs ;
  - 182 000 cours chargés en `Number` avec leurs jours : ≈ 87 Mo de mémoire ; lecture SQL estimée à 150-200 ms (≈ 1 µs par rangée, mesure de 2026-12-09).
- **Pire cas « opérations »** (`suivi.md` : 129 987 opérations sur 300 lignes fictives sans cours, liste à 3,3 s et 301 Mo avant la frise) : regroupement par jour, tri par instrument et textes des 10 premières opérations de chaque jour : 340 à 410 ms ; +5 à +26 Mo ; JSON des points de 185 Ko (250 jours d'opérations) à 3,3 Mo (4 500 jours), soit 4,0 Mo une fois échappé dans l'attribut HTML. Ces 300 lignes sans cours sont écartées dès le premier contrôle de `ValeurDeLaLigne` : la valeur ne coûte presque rien.
- **Courbes** : 4 563 points en `{j, c}` ≈ 62 Ko par courbe ; deux courbes (valeur, CW8) et l'escalier ≈ 150 Ko.

## Goals / Non-Goals

**Goals**

- Calculer la frise du portefeuille **en réutilisant** le calcul par ligne, de sorte qu'une ligne soit « écartée » (RG-204) exactement quand sa frise n'a pas de valeur tracée, et que, pour une seule ligne et une seule période, les trois courbes du portefeuille soient identiques à celles de sa frise.
- Aucune requête de plus par ligne : un nombre de requêtes constant quel que soit le nombre de lignes.
- Ne rien recalculer de ce que la liste calcule déjà (opérations, performances, périodes, série du CW8).
- Un seul contrôleur de dessin pour les deux frises, sans changer le format des données ni le gabarit du panneau.
- Aucun changement de schéma, aucune dépendance nouvelle.

**Non-Goals**

- Cache, chargement différé ou route JSON (décision D5).
- Optimisation de la boucle de `ValeurDeLaLigne` : levier documenté (D5), non nécessaire au volume réel ; déclenché par mesure seulement.
- Supprimer la seconde lecture du CW8 par `comparaisonCw8()` : hors sujet (≈ 2 ms).
- Sous-échantillonnage des courbes, outil de test JavaScript (mêmes raisons que les archives).
- Calcul de la frise sur les autres pages : `Portefeuille::lignes()` (portefeuille actuel, objectifs, actualisation) reste inchangé.

## Decisions

### D1 — Une classe pure `FrisePortefeuille` qui compose les briques de la frise d'une ligne

Nouvelle classe `readonly` (emplacement indicatif `src/Portefeuille/Liste/Frise/FrisePortefeuille.php`), calcul pur testé sans noyau, même forme publique que `FriseLigne` : `donnees()` au **même format `Donnees`**, drapeaux et messages (`sansFlux`, `sansPeriode`, `jourSansCours`, lignes écartées, divisions non suivies), `legende`. Entrées : pour chaque ligne, sa `PerformanceLigne`, ses `OperationsLigne` et son `ValeurDeLaLigne` (ou rien sans flux retenu) ; la `SerieCw8` ; aujourd'hui ; les chiffres clés (`PerformancePortefeuille`, pour RG-207).

Réutilisation, sans changement de comportement de la frise d'une ligne (ses tests restent verts sans modification) :

| Brique existante | Usage pour le portefeuille | Changement |
|------------------|---------------------------|------------|
| `ValeurDeLaLigne::calculer()` | valeur de chaque ligne, contrôles RG-178/179/188 (RG-204), alerte RG-189 (RG-213) | aucun ; appelée par une fabrique unique `FriseLigne::valeurDeLaLigne(PerformanceLigne, OperationsLigne, CoursDeLaLigne, aujourd'hui)` qui fixe `finAxe` et `dernierFlux` comme aujourd'hui, utilisée par les deux frises : « non tracée sur sa frise » est vrai par construction |
| `TronconDeFrise` | un tronçon par période **du portefeuille**, avec les flux des lignes prises en compte, sans les ventes du jour qui clôt la période (RG-203) | extraire `TronconDeFrise::pourPeriodes(list<PeriodeDetention>, list<array{Operation, Flux}>, finAxe)` ; `decouper()` la délègue |
| escalier, courbe CW8, `valeurAu`, `centimes`, `apres`, légende | argent net engagé (RG-200), placement CW8 unique (RG-202), point de valeur actuelle (RG-207), légende (RG-212) | passer de `private` à `public static` (ou classe `CourbesDeFrise` à côté) ; la légende reçoit le libellé de la clé `ligne` (« Valeur de la ligne » / « Valeur du portefeuille ») |
| texte d'une opération (`FriseLigne::texte()`) | infobulle d'un point avec l'instrument (RG-199) | paramètre instrument facultatif ; le libellé de division est construit à part (« Division d'actions de <instrument> (ratio …) ») |
| `PlacementCw8`, `SerieCw8`, `Flux::parJour()`, `FormatExtension` | inchangés | — |

Option écartée : *additionner les `FriseLigne` complètes des lignes*. Chaque ligne repart de zéro à sa vente totale et a son propre placement CW8, contraire à la décision « remise à zéro quand le portefeuille est vide » (RG-197, RG-200, RG-202) ; et calcul de 40 courbes CW8 inutiles (+0,5 s au pire cas).

### D2 — Algorithme

1. **Lignes prises en compte (RG-204)** : sans flux retenu → ignorée, non signalée. Sinon écartée si `ValeurDeLaLigne->absente` est non nul (raison « valeur », prioritaire, RG-205), sinon si la série du CW8 n'est pas vide et que le plus ancien flux retenu de la ligne lui est antérieur (raison « CW8 », date de ce flux). Série du CW8 vide : aucun écartement pour cette raison (RG-206).
2. **Périodes du portefeuille (RG-197)** : union des `PerformanceLigne->periodes` des lignes prises en compte (déjà calculées par la liste ; une ligne non calculable est écartée par RG-179). Triées par début, deux périodes `[d1, f1]` et `[d2, f2]` fusionnent si `d2 ≤ f1` (achat le jour d'une vente totale : une seule période) ; `d2 = f1 + 1` donne deux périodes. Une période en cours (fin nulle) absorbe toute période qui commence après son début.
3. **Tronçons** (D1) puis **escalier** et **courbe CW8** par les fonctions de la frise d'une ligne. Invariant : le premier jour d'une période du portefeuille est le jour d'un achat d'une ligne prise en compte, donc d'un flux qui a un cours du CW8 (sinon la ligne serait écartée) ; l'exception `LogicException` existante reste un garde-fou. Fin de la période en cours (RG-202) : date de la valeur actuelle la plus récente des lignes détenues (même date que `ComparaisonCw8::portefeuille()`), sinon plus récent cours du CW8 ou dernier flux retenu s'il est plus récent.
4. **Valeur du portefeuille (RG-201, RG-203)** : somme, jour par jour, des courbes `ValeurDeLaLigne` des lignes prises en compte, **en centimes entiers**, par cumul de variations (`array<int jour, int delta>`, un parcours, O(nombre total de points)) :
   - entre deux points d'une ligne, la valeur du point précédent ; avant son premier point, à une coupure (`null`) et après la fin d'une période close : 0 ;
   - au dernier jour d'une période close de la ligne : la valeur « avant les ventes » de la frise de la ligne **seulement si ce jour clôt aussi la période du portefeuille** (RG-203) ; sinon 0, la ligne ne comptant plus dès la fin de ce jour (cas limite RG-201) ;
   - ligne détenue : sa dernière valeur (valeur actuelle, ou dernier cours conservé sans valeur actuelle) jusqu'à la fin de la période en cours ; un point postérieur à cette fin est ignoré ;
   - points émis : jours de changement compris dans une période du portefeuille, premier et dernier jour de chaque période, marqueur de coupure `c = null` au lendemain de la fin d'une période suivie d'une autre (format D2 de l'archive « interrompre »).
   Arrondi : chaque valeur de ligne est arrondie au centime par `ValeurDeLaLigne` (une fois), le portefeuille additionne ces centimes. Conséquences voulues : la courbe du portefeuille est exactement la somme des courbes des frises des lignes, et son dernier point vaut exactement le chiffre clé « Valeur actuelle » (RG-27, qui additionne aussi des valeurs arrondies). L'écart avec l'arrondi de la somme exacte est d'au plus un demi-centime par ligne.
5. **Points et infobulles (RG-198, RG-199)** : opérations retenues de **toutes** les lignes ayant au moins un flux retenu (écartées comprises ; une ligne sans flux retenu n'a ni point ni place sur l'axe, même avec une division non exclue : RG-198, RG-204), groupées par jour ; types dédoublonnés ; opérations du jour triées par `Collator('fr_FR')` sur l'instrument (comme `CalculPerformance::trier()`), puis ISIN, puis ordre d'entrée (celui de `OperationRepository::ORDRE`) ; **seules les 10 premières (9 + « Et <n> autres opérations. ») sont mises en texte et transmises** : le poids est borné par le nombre de jours d'opérations, pas par le nombre d'opérations.
6. **Valeur actuelle (RG-207)** : si une ligne est détenue, que le chiffre clé a une valeur et qu'aucune ligne n'est écartée : `{j: date la plus récente, c: centimes du chiffre clé, cw8: valeurAu(courbe CW8, j)}`.
7. **Messages** : ordre RG-210, RG-206, RG-205 (instrument puis ISIN), RG-213 (une par ligne prise en compte, date de `divisionNonSuivie`) ; rendus par Twig, textes en constantes de `FrisePortefeuille` (fournis par les deltas).

### D3 — Chargement : tout depuis la liste, lectures groupées

- `Portefeuille::lignes()` est découpée : une méthode privée rend, pour chaque ligne, `PerformanceLigne` **et** `OperationsLigne` (déjà construites, aujourd'hui jetées). `lignes()` garde sa signature et son comportement pour les autres pages.
- Nouvelle méthode pour la page « Lignes » (nom indicatif `Portefeuille::liste(): ListeDuPortefeuille`, remplaçant `lignesDeLaListe()`) : lignes de la liste avec leurs indicateurs, chiffres clés (`CalculPerformance::portefeuille()`, aujourd'hui appelé par le contrôleur) et frise, avec **une seule** lecture des opérations et **une seule** série du CW8 partagée par les indicateurs et la frise. Le contrôleur ne fait plus que la passer au gabarit.
- Lectures nouvelles, en nombre constant :
  - `CoursLigneRepository::series(): array<int, SerieJournaliere>` : `SELECT ligne_id, jour, cloture FROM cours_ligne ORDER BY ligne_id, jour`, une requête, sans hydratation, découpée par ligne en PHP (clé primaire `(ligne_id, jour)` : parcours d'index ou tri de 180 000 rangées au plus) ;
  - `CoursLigneRepository::divisionsParLigne(): array<int, list<DivisionPubliee>>` : une requête ;
  - `EtatHistoriqueLigneRepository::tous()` (existant) : devise de chaque ligne ;
  - `TauxChangeRepository::serie($devise)` une fois par **devise distincte** (quelques-unes), mémorisée dans la méthode.
- Chaque `ValeurDeLaLigne` est calculée puis la série de la ligne libérée (`unset`) ; la frise ne garde que des tableaux d'entiers.
- Le panneau ouvert par le cadre Turbo n'appelle pas cette méthode : aucun coût ajouté à l'ouverture d'un panneau depuis la liste.

Options écartées : *une requête par ligne* (`serie($id)`, N+1 : 40 à 300 requêtes) ; *relire les opérations pour la frise* (seconde hydratation, +1 à 2 s au pire cas « opérations ») ; *lecture en flux par générateur, calcul ligne par ligne pendant le parcours* : économise ≈ 80 Mo au pire cas « cours » hypothétique mais couple le dépôt et le calcul ; à reprendre seulement si une mesure de mémoire le demande (limite actuelle 512 Mo).

### D4 — Transmission : même attribut Stimulus, même format

- `data-frise-donnees-value="{{ frise.donnees|json_encode }}"`, format `Donnees` inchangé (la clé `ligne` porte la valeur du portefeuille) : aucune adaptation du dessin des courbes, bandes, points.
- Poids : quelques Ko en dev ; ≈ 150 Ko de courbes au pire cas « cours » ; points bornés à 10 textes par jour d'opérations, de 0,2 à 4 Mo d'attribut au pire cas « opérations » (synthétique : 30 opérations par jour ouvré pendant 17 ans). Accepté en local, sans réseau. Replis documentés, sans effet sur ce qui est lu : JSON dans un `<script type="application/json">` (supprime l'échappement `&quot;`, −20 %), puis textes d'infobulle demandés au survol.

### D5 — Coût : calcul synchrone à chaque affichage, sans cache ni chargement différé

Ajout estimé à l'affichage de la liste : ≈ 30 ms aujourd'hui ; ≈ +0,5 s au pire cas « opérations » (3,3 s → ≈ 3,8 s) ; ≈ +1,6 s au pire cas « cours » hypothétique (40 lignes détenues 17 ans), sans optimisation.

Choix : **calcul synchrone dans la requête de la liste**, la solution la plus simple qui tient le pire cas de référence (`suivi.md`).

Options écartées :

- *Cadre Turbo paresseux* (`<turbo-frame loading="lazy" src>`) *ou route JSON lue par le contrôleur* : la seconde requête recalcule toute la liste (lecture et hydratation de toutes les opérations : 3,3 s au pire cas, doublées) ; `php -S` la traite pendant que l'utilisateur clique sur une ligne, dont le panneau attend derrière ; il faut un état de chargement, un échec de chargement à rattacher à RG-211, le cas RG-209 sans JavaScript (rendu par la page) et la page de secours. Plus de code et plus de calcul pour un affichage plus tôt du seul tableau.
- *Cache* : clé dépendant des opérations, exclusions, ratios, imports, cours de lignes, taux, CW8 et de la date du jour ; autant de chemins d'écriture à invalider (import, suppression d'un import, exclusion, ratio, actualisation des cours) ; risque de frise périmée contraire au cas limite RG-196 (« la frise affichée ensuite en tient compte »).
- *Calcul dans le navigateur* : contraire au principe des archives (montants calculés une fois, en décimal, côté serveur).

Levier si une mesure réelle dépasse +0,5 s du fait de la valeur des lignes (à consigner dans `suivi.md`, nouveau changement technique) : boucle de `ValeurDeLaLigne` sans `DateTimeImmutable` par point (jours « AAAA-MM-JJ » et numéros entiers calculés par `gmmktime`, curseur croissant sur les séries au lieu de la dichotomie), gain attendu ×2 à ×4, au bénéfice des deux frises ; la frise du portefeuille n'en dépend pas. En dernier recours seulement, le cadre Turbo paresseux, le gabarit de la frise étant déjà un fichier à part (D6).

### D6 — Gabarit et dessin : un contrôleur pour deux frises

- **Gabarit** : section `<section id="frise-portefeuille" aria-labelledby="titre-frise-portefeuille">` entre `#chiffres-cles` et `#liste-lignes` (hors du contrôleur `liste` : la recherche et le tri n'y touchent pas, RG-76), dans un fichier à part `templates/ligne/_frise_portefeuille.html.twig`. Même structure que la frise du panneau (graphique caché jusqu'au dessin, messages, légende, message de RG-211 caché, `<noscript>`), RG-209 sans contrôleur ni `<noscript>`. **Tous les identifiants préfixés `frise-portefeuille-`** ; classes `.frise*` partagées. Le gabarit du panneau n'est pas modifié (ses identifiants restent uniques sur la page de secours). La duplication d'une trentaine de lignes est préférée à une macro commune qui toucherait le panneau et ses tests.
- **`frise_controller.js`**, deux changements, bénéfiques aux deux frises :
  1. valeur Stimulus `libelleValeur` (défaut « Valeur de la ligne ») passée à `infobulleDuJour()` de `frise.js` ; la liste donne « Valeur du portefeuille » ; le panneau ne change pas ;
  2. **données lues une fois** à la connexion (`#donnees = this.donneesValue`) au lieu de `this.donneesValue` à chaque survol et à chaque dessin des bandes, qui reparse le JSON (jusqu'à 4 Mo au pire cas).
- Deux instances indépendantes : chacune son graphique, son `MutationObserver` de thème (RG-91 : les deux redessinées), son écouteur `pointerdown` sur le document (toucher ailleurs ferme sa propre infobulle), son message d'échec (RG-211 : chacune le sien, texte pris dans son gabarit). `Chart.register()` est idempotent. Panneau ouvert (`showModal()`), la liste est inerte : la frise du portefeuille ne reçoit aucun événement.
- Dessin : ≈ 4 500 points par courbe et quelques milliers de points d'opérations avec `parsing: false`, `animation: false` : quelques millisecondes ; le repérage du point le plus proche parcourt les jours d'opérations à chaque survol (≈ 0,1 ms pour 4 500 jours).
- Chart.js (212 Ko, local) est désormais chargé à chaque affichage de la liste, plus seulement à l'ouverture d'un panneau.
- Sécurité : instruments et textes passent par l'échappement de Twig (attribut, messages) et par `textContent` dans l'infobulle ; aucune route nouvelle, aucune entrée utilisateur.

### D7 — Tests

- **Unitaires** (sans noyau) :
  - `FrisePortefeuille` : un test par cas limite de RG-196 à RG-213 de la proposition (périodes : même jour / lendemain / rachat pendant une autre détention ; ventes et dividendes en cours de période ; RG-203 deux lignes vendues le même jour, samedi ; écartements et priorité des raisons ; RG-206 ; RG-209/210 ; tri, 10 et 11 opérations, textes ; ordre des messages ; légende) ;
  - **concordances** : une seule ligne, une seule période → escalier, courbe CW8 et valeur identiques à `FriseLigne::calculer()` de cette ligne ; deux lignes en cours, aucune écartée → dernier point de la valeur = chiffre clé « Valeur actuelle », dernier point CW8 = parts de `PlacementCw8::depuis()` (flux de toutes les lignes) × cours final ;
  - refactorisations (`TronconDeFrise::pourPeriodes()`, fonctions rendues publiques, fabrique `valeurDeLaLigne`) : tests existants de `FriseLigne`, `TronconDeFrise`, `ValeurDeLaLigne`, `ComparaisonCw8` inchangés et verts ;
  - garde de régression de volume : 10 lignes × 4 563 jours, borne large (≈ 3 s), nombre de points vérifié.
- **Fonctionnels** (`tests/Functional/FrisePortefeuilleTest.php`) : ordre des sections (`#chiffres-cles`, `#frise-portefeuille`, `#recherche`) ; données décodées ; messages RG-205, RG-206, RG-209 (sans toile ni `<noscript>`), RG-210, RG-213 et leur ordre ; `<noscript>` RG-211 ; légende ; `?q=sanofi` → mêmes données (RG-76) ; exclusion, ratio, import → liste suivante à jour ; page de secours `/ligne/{id}` : deux frises, identifiants distincts ; panneau par le cadre : pas de frise du portefeuille ; **nombre de requêtes** de `GET /` identique avec 1 et 3 lignes ayant des cours (collecteur `db` du profileur, `enableProfiler()`, déjà disponible en test). Tests existants de la liste et du panneau verts sans modification d'identifiants.
- **Navigateur ciblés** (nouveau `tests/Navigateur/FrisePortefeuilleTest.php`, lecture par `Chart.getChart('#frise-portefeuille canvas')`) : dessin et légende ; infobulle d'un point regroupant deux lignes, au survol et au toucher ; infobulle des courbes un jour de détention et entre deux périodes ; recherche puis effacement : même instance de graphique, non redessinée ; panneau ouvert par-dessus : deux graphiques, frise du panneau dessinée ; changement de thème panneau ouvert : les deux redessinées, infobulles fermées ; Chart.js bloqué : les deux messages, tableau et recherche utilisables ; 360 px sans défilement horizontal ; menu latéral ouvert. À adapter : `FriseLigneTest::nombreDeGraphiques()` (2 instances sur la liste ; compter celle du panneau). Motif du circuit : `composer test:navigateur -- --filter 'FrisePortefeuilleTest|FriseLigneTest|TriRechercheListeTest|PageDeSecoursTest|ThemeTest|PresentationTest|MenuLateralTest'`, à réduire selon ce que le développeur touche réellement.
- **Mesure** consignée dans `tasks.md` : temps de `GET /` en dev avec et sans la frise sur la base de dev, et durée de la garde de volume.

## Risks / Trade-offs

- [Liste plus lente à chaque affichage, derrière chaque panneau ouvert par son adresse, après « Importer » et « Actualiser les cours »] → ≈ 30 ms au volume réel, ≈ +0,5 s au pire cas de `suivi.md` ; levier documenté (D5) et mesure consignée ; ligne de `suivi.md` « Mesure (plusieurs fichiers) » à compléter.
- [Préchargement Turbo au survol d'un lien de menu vers la liste : calcul complet pendant que `php -S` est occupé] → existant, aggravé de la même durée ; si gênant, `data-turbo-prefetch="false"` sur ce lien (ajustement technique, sans effet sur le comportement).
- [Mémoire : ≈ 87 Mo de séries au pire cas « cours » hypothétique, ≈ +26 Mo de textes au pire cas « opérations » (301 Mo avant)] → sous la limite de 512 Mo ; libération des séries après usage ; lecture en flux en repli (D3).
- [Attribut HTML de plusieurs Mo au pire cas « opérations »] → borne de 10 textes par jour, lecture unique dans le contrôleur ; replis D4.
- [Régression de la frise d'une ligne par les extractions de `FriseLigne` et `TronconDeFrise`, et par les deux changements du contrôleur] → extractions sans changement de résultat, tests existants inchangés ; `FriseLigneTest` navigateur relancé.
- [Collision d'identifiants entre les deux frises sur la page de secours] → préfixe `frise-portefeuille-`, test fonctionnel dédié.
- [Écart entre la courbe et le chiffre clé] → par construction nul en fin de courbe (D2, point 4) ; parts du CW8 par `PlacementCw8` comme RG-105 ; tests de concordance.
- [Points superposés illisibles sur un historique long] → décision du donneur d'ordre (points par jour) ; le point le plus proche du pointeur l'emporte, comme sur la frise d'une ligne.
- [Effets sur d'autres capacités] → portefeuille actuel, objectifs, actualisation : `Portefeuille::lignes()` inchangée ; panneau : seulement les extractions et le contrôleur ; aucune écriture.

## Migration Plan

Aucune migration : ni schéma, ni donnée reprise, ni dépendance (`importmap.php` et `assets/vendor/` inchangés). Retour arrière : revert du code.

## Open Questions

Aucune bloquante : toutes les règles RG-196 à RG-213 sont réalisables avec le code existant, sans contradiction. Points pour l'analyste, sans effet sur l'approche ni sur le découpage des tâches :

1. (niveau 2) RG-202, RG-207 : « valeur actuelle la plus récente des lignes » — l'implémentation prend toutes les lignes détenues, écartées comprises, comme le chiffre clé de RG-105. Une ligne écartée dont la valeur actuelle serait la plus récente prolonge alors la courbe jusqu'à sa date. À confirmer ou à restreindre aux lignes prises en compte.
2. (niveau 2) RG-202, scénario « Concordance avec le chiffre clé » : il ne tient que si tous les flux retenus sont datés de l'unique période. Un dividende retenu d'une ligne dont les achats sont tous exclus, perçu avant la première période, entre dans le chiffre clé (RG-105) mais pas dans la courbe (RG-200). Préciser le scénario et le cas limite (« … et aucun flux retenu hors de cette période »).

## Écarts d'implémentation

Sans effet sur le comportement décrit par les deltas :

- Classes ajoutées : `LigneDeFrise` (performance, opérations, valeur d'une ligne) et `ListeDuPortefeuille` (lignes, chiffres clés, comparaison CW8, frise).
- `Portefeuille::liste()` remplace `lignesDeLaListe()` et `comparaisonCw8()`, supprimées : la série du CW8 et les opérations ne sont lues qu'une fois pour les indicateurs, les chiffres clés et la frise.
- `TronconDeFrise::paires()` et `pourPeriodes()` extraites de `decouper()`, qui leur délègue.
- Méthodes de `FriseLigne` rendues publiques et statiques pour être réutilisées : `valeurDeLaLigne()` (nouvelle), `texte()`, `escalier()`, `courbe()`, `valeurAu()`, `legende()`.
- Points de la courbe de valeur : union des jours des points des lignes (et non seulement les jours de changement).
- Comptage des requêtes : le test fonctionnel compte les `SELECT` qui suivent un repère posé avant la requête et échoue si la page écrit en base.
