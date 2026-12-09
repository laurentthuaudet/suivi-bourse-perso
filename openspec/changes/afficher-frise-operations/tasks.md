## 1. Socle partagé : SerieCw8 et PlacementCw8 (RG-101 à RG-105 inchangées)

- [x] 1.1 Ajouter à `SerieCw8` une méthode rendant les jours cotés et clôtures entre deux dates, en factorisant la dichotomie de `coursAu()` dans un `indiceAu()` privé (design, décision 1) — sert RG-170
- [x] 1.2 Test unitaire `SerieCw8` : parcours entre deux dates, bornes incluses, borne non cotée, intervalle sans cotation, intervalle hors historique ; `coursAu()` inchangé — sert RG-170, RG-173
- [x] 1.3 Extraire de `ComparaisonCw8::calculer()` la conversion flux → parts et la détection du plus ancien flux sans cours dans `PlacementCw8` (`src/Portefeuille/Performance/`), `ComparaisonCw8` l'utilise sans changement de comportement — sert RG-101, RG-104, RG-170, RG-171
- [x] 1.4 Test unitaire `PlacementCw8` : parts d'un flux au jour coté, au samedi (cours du vendredi), flux sans cours, parts négatives sur vente, calcul pour flux de même signe — sert RG-101, RG-104, RG-170, RG-171
- [x] 1.5 Non-régression RG-101 à RG-105 : relancer `tests/Unit/Portefeuille/Performance/ComparaisonCw8Test.php`, `tests/Functional/ComparaisonCw8Test.php` et `tests/Functional/ExclusionOperationTest.php` **sans les modifier**, tous verts (sortie citée dans le rapport) — sert RG-101, RG-102, RG-103, RG-104, RG-105

## 2. Calcul : FriseLigne (`src/Portefeuille/Panneau/Frise/`)

- [x] 2.1 `FriseLigne::calculer(PerformanceLigne, OperationsLigne, SerieCw8, \DateTimeImmutable $aujourdhui)`, objet `readonly` : axe (fin selon détenue/soldée, minimum 30 jours en reculant le début, début à la division antérieure aux flux), bandes (vides si périodes non calculables RG-89, tracées si la division sans ratio est exclue RG-95) — sert RG-166
- [x] 2.2 Points d'opérations groupés par jour (opérations exclues écartées, division renseignée ou non en gris, transfert entrant comme achat, dividende plus petit), textes d'infobulle (montant signé, quantité de l'export non multipliée, pluriel de RG-109, libellé de division d'`ElementHistorique::libelleDivision()`, ordre d'import, formats des filtres `montant` et `nombre` partagés avec l'extension Twig) — sert RG-167, RG-168
- [x] 2.3 Marches de l'argent net engagé (opposé du cumul des flux retenus, une marche par jour, aucune pour division ou exclue, négatif possible, ne repart pas de zéro après vente totale), en `Number` puis centimes — sert RG-169
- [x] 2.4 Série du placement CW8 : jours cotés + jours de flux non cotés + jour de fin non coté, valeur arrondie au centime côté serveur, fin selon détenue valorisée / soldée / sans valeur actuelle / division sans ratio, valeurs négatives, indisponible avec date du plus ancien flux sans cours ou premier flux retenu si aucun cours conservé — sert RG-170, RG-171
- [x] 2.5 Valeur actuelle (point à la date de RG-11 et valeur CW8 à cette date ; absente si soldée ou sans valeur actuelle), indicateur « sans flux retenu » (division seule non retenue), éléments de légende dans l'ordre de RG-176 — sert RG-172, RG-174, RG-176
- [x] 2.6 `FriseLigne::donnees(): array` au format compact (numéros de jour entiers, centimes, séries CW8 en tableaux parallèles) — sert RG-166 à RG-173
- [x] 2.7 Ajouter `frise` à `PanneauLigne` ; `Portefeuille::panneau()` passe la même `SerieCw8` à `ComparaisonCw8::ligne()` et à `FriseLigne::calculer()` (aucune lecture supplémentaire) — sert RG-166

## 3. Tests unitaires de FriseLigne (`tests/Unit/Portefeuille/Panneau/Frise/`, un test par cas limite, cités par RG, horloge en argument)

- [x] 3.1 RG-166 : ligne détenue, soldée, soldée puis rachetée (deux bandes), un seul flux achat du jour (30 jours), axe < 30 jours étendu, période d'un jour, division sans ratio (aucune bande), division sans ratio exclue, graduations années/mois (seuil de deux ans), début à une division antérieure aux flux — scénarios CA « Ligne soldée » et « Ligne détenue »
- [x] 3.2 RG-167 : exclue de tout type dont division, transfert entrant orange, division renseignée ou non grise, achat + dividende le même jour (un groupe, deux lignes) — scénario « Dividende exclu »
- [x] 3.3 RG-168 : vente 30 actions, achat 1 action (-700,00 €), 1,5 et 2,5, transfert entrant, dividende, division avec et sans ratio, achat avant division non multiplié, jour avec une opération exclue, deux opérations non exclues dans l'ordre d'import — scénarios « Survol d'une vente » et « Survol d'une division »
- [x] 3.4 RG-169 : achat/dividende/achat (1 000, 900, 1 100), vente totale en plus-value (-500,00 €), rachat sans retour à zéro, deux flux le même jour, division, exclue, dividendes seuls (achats exclus) — scénarios « Achat puis dividende » et « Vente avec plus-value »
- [x] 3.5 RG-170 : flux un samedi, jour non coté en cours d'historique, détenue valorisée (arrêt à la date de valeur actuelle), valeur actuelle datée après le dernier cours (dernier cours conservé), soldée (arrêt au dernier flux), soldée meilleure que le CW8 (-400,00 €), détenue sans cours, division sans ratio, flux de même signe ou sans solution (RG-13), marches entre deux cotations — scénarios « Achat puis dividende » et « Ligne détenue jamais valorisée »
- [x] 3.6 RG-171 : flux antérieur à l'historique (date du flux), aucun cours conservé (date du premier flux), seul flux sans cours exclu (courbe tracée), performance « — » avec flux sans cours (RG-104 inchangée, message de frise) — scénario « Flux antérieur à l'historique du CW8 »
- [x] 3.7 RG-172 : détenue valorisée avec valeur CW8, courbe non tracée (sans ligne CW8), détenue sans valeur actuelle, soldée, valeur actuelle datée du jour d'un achat (deux groupes distincts) — scénario « Comparaison au bout de la frise »
- [x] 3.8 RG-173 (données servant aux infobulles de courbe) : jour antérieur au premier flux, jour après la fin de la courbe (argent net seul), jour non coté (dernier cours avant), courbe non tracée — scénario « Survol d'un jour entre deux opérations »
- [x] 3.9 RG-174 : toutes les opérations exclues, division seule non exclue — scénario « Toutes les opérations exclues »
- [x] 3.10 RG-176 : soldée sans division, sans dividende, uniquement transferts entrants (« Achat ou transfert entrant »), division sans ratio (pas de « Période de détention »), courbe non tracée (pas de « CW8 à flux identiques »), détenue sans valeur actuelle — scénario « Ligne soldée sans division »
- [x] 3.11 `donnees()` : structure compacte et décodage (jours entiers, centimes, tableaux parallèles) ; volume de 4 500 jours : nombre de points et borne large (< 200 ms) — sert RG-170, RG-173

## 4. Gabarit, Stimulus et styles

- [x] 4.1 Section « Frise des opérations » dans `templates/ligne/panneau.html.twig`, entre `#chiffres-ligne` et `#periodes` : toile `role="img"` et `aria-label="Frise des opérations de <nom>"`, `data-frise-donnees-value`, `<noscript>` et copie cachée du message de RG-175, message de RG-171 rendu par Twig, message seul de RG-174 (sans toile ni `<noscript>`), légende HTML de RG-176 et élément d'infobulle `role="tooltip"` caché — sert RG-166, RG-171, RG-174, RG-175, RG-176
- [x] 4.2 `assets/portefeuille/frise.js` : fonctions pures (graduations années/mois, recherche dichotomique du jour, formatage des dates en UTC par `Intl`, lecture des centimes avec `formaterMontant()`) — sert RG-166, RG-173
- [x] 4.3 `assets/controllers/frise_controller.js` (`stimulusFetch: 'lazy'`) : import dynamique de Chart.js, échelle linéaire sur numéros de jour, deux échelles `y` empilées, escalier pointillé, courbe CW8 en marches, point de valeur actuelle, points d'opérations par type, greffon des bandes (2 px minimum), zéro marqué, `animation: false`, graduations régulières avec libellés sautés sur écran étroit — sert RG-166 à RG-172
- [x] 4.4 Infobulle HTML : point touché (survol et toucher), sinon jour sous le pointeur (dichotomie), rangée des points hors d'un point, fermeture comme `#fermerInfobulle` du camembert (toucher ailleurs, sortie du pointeur, changement de thème) — sert RG-168, RG-172, RG-173
- [x] 4.5 Échec du dessin (import refusé, `!graphique.ctx`, exception) : graphique détruit, toile cachée, message révélé ; `disconnect()` détruit le graphique et retire les écouteurs de `document` ; vérification de `isConnected` après chaque `await` — sert RG-175
- [x] 4.6 Variables CSS `--frise-*` dans `assets/styles/app.css` pour les deux thèmes (contraste ≥ 4,5 pour 1 en sombre), redessin par `update('none')` au changement de `data-theme` ou de `prefers-color-scheme`, hauteur fixe, largeur du panneau, légende qui passe à la ligne à 360 px — sert RG-67, RG-68, RG-91, RG-166, RG-176

## 5. Tests fonctionnels (`tests/Functional/`, WebTestCase)

- [x] 5.1 RG-166, RG-176 : par le cadre `Turbo-Frame: panneau` et par la page de secours, la section est entre `#chiffres-ligne` et `#periodes`, `data-frise-donnees-value` décodé (structure, quelques valeurs), légende dans l'ordre — scénarios « Ligne soldée », « Ligne détenue », « Ligne soldée sans division »
- [x] 5.2 RG-167, RG-169 : exclusion puis réintégration d'une opération, puis enregistrement d'un ratio de division : le panneau à jour reflète points, escalier, bandes et valeur actuelle — scénario « Dividende exclu »
- [x] 5.3 RG-171 : message « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. » rendu, courbe absente des données, « CW8 à flux identiques » absent de la légende ; chiffre clé « — » sans message pour performance « — » (RG-104 inchangée)
- [x] 5.4 RG-174, RG-175 : sans flux retenu, message de RG-174 seul (ni toile, ni `<noscript>`, ni légende) ; sinon `<noscript>` portant le message de RG-175 sur le panneau et sur la page de secours, tout le reste du panneau présent — scénarios « Toutes les opérations exclues » et « JavaScript désactivé »
- [x] 5.5 RG-172 : valeur actuelle présente dans les données d'une ligne détenue, absente d'une ligne soldée ou sans valeur actuelle
- [x] 5.6 Non-régression : `PanneauLigneTest` et `ThemeTest` fonctionnels existants restent verts

## 6. Tests navigateur ciblés (`tests/Navigateur/FriseLigneTest.php`)

- [x] 6.1 Créer `FriseLigneTest` lisant le graphique par `Chart.getChart(canvas)` et l'infobulle par son texte HTML : dessin, légende et absence du message de RG-175 quand le dessin réussit — sert RG-166, RG-175, RG-176
- [x] 6.2 Infobulle d'un point au survol puis au toucher (vente, division, deux opérations le même jour, valeur actuelle avec et sans ligne CW8), fermeture au toucher ailleurs — sert RG-168, RG-172
- [x] 6.3 Infobulle des courbes : jour coté, jour non coté, après la fin de la courbe, avant le premier flux (aucune), rangée des points hors d'un point, courbe non tracée — sert RG-173, RG-171
- [x] 6.4 Changement de thème panneau ouvert : frise redessinée sans rechargement, infobulle fermée, contraste des graduations, légende et infobulle en sombre — sert RG-68, RG-91
- [x] 6.5 Chart.js bloqué (`Network.setBlockedURLs`) : message de RG-175 affiché, boutons « Exclure », « Réintégrer » et « Saisir le ratio » utilisables — sert RG-175
- [x] 6.6 Page de secours avec JavaScript : frise dessinée ; deux panneaux ouverts successivement sans fuite de graphique — sert RG-175, RG-82
- [x] 6.7 Largeur 360 px : aucun défilement horizontal, légende passée à la ligne, 24 graduations mensuelles régulières sans libellés qui se chevauchent — sert RG-67, RG-166
- [x] 6.8 Lancer **uniquement** `composer test:navigateur -- --filter 'FriseLigneTest|PanneauLigneTest|PageDeSecoursTest|ThemeTest'` (panneau, page de secours et thème touchés ; jamais la suite complète), sortie et durée dans le rapport

## 7. Contrôles finaux

- [x] 7.1 Relire les cas limites de chaque RG de `proposal.md` et vérifier qu'un test les couvre avant de cocher les groupes 3, 5 et 6
- [x] 7.2 `openspec validate afficher-frise-operations --strict` vert
- [x] 7.3 `composer quality` vert (lint, cs, phpstan niveau max, phpunit), sortie et durée dans le rapport
