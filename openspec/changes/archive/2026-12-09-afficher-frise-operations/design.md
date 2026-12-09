# Design — Afficher la frise des opérations d'une ligne

## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes) ; règles : delta `specs/02-performance-lignes/spec.md` (RG-166 à RG-176).

État actuel utile au choix technique :

- **Panneau d'une ligne** : `LigneController::panneau()` rend le seul cadre `<turbo-frame id="panneau">` (`templates/ligne/panneau.html.twig`) quand l'en-tête `Turbo-Frame: panneau` est présent ; sinon la liste entière avec le panneau ouvert (rechargement RG-81, page de secours RG-82, retour d'une exclusion ou d'une réintégration RG-93/94). Le cadre est rendu dans un `<dialog>` fermé, que `panneau_controller.js` ouvre (`showModal()`) sur `turbo:frame-render`.
- **Contenu** : `Portefeuille::panneau()` construit `PanneauLigne` à partir d'une lecture des opérations (`OperationsLigne` : `toutes`, `retenues`) et d'une lecture de la série du CW8 (`CoursCw8Repository::serie()`, table entière, sans hydratation).
- **Placement CW8** : `ComparaisonCw8::calculer()` convertit chaque flux retenu en parts (`Number`, échelle 12), au cours `SerieCw8::coursAu()` (jour ou dernier jour coté avant, recherche dichotomique), puis valorise les parts à la date de RG-102 et calcule un XIRR. Il ne produit qu'une performance, pas de valeur quotidienne, et rend « — » sans rien calculer quand la performance de la ligne est « — ».
- **Chart.js 4.6.3** est dans `importmap.php` et `assets/vendor/` (bundle ESM jsDelivr complet de 212 Ko, avec `LineController`, `ScatterController`, `LinearScale`, `TimeScale`, `Decimation`). `portefeuille_controller.js` (contrôleur `lazy`) le charge par `import('chart.js')` dynamique, enregistre les seuls composants utiles, suit le thème (`MutationObserver` sur `data-theme` + `matchMedia`), et bascule sur un message en cas d'échec ; un `<noscript>` couvre l'absence de JavaScript (RG-127, RG-128).
- **`TimeScale` exige un adaptateur de dates** (« This method is not implemented: Check that a complete date adapter is provided »), absent du projet.
- **Mesures (base de dev, 1 528 cours du CW8 du 22/12/2020 au 08/12/2026)** : `serie()` 1,2 à 1,6 ms ; extrapolé à 4 500 cours, environ 4 ms. Calcul de 4 500 valeurs quotidiennes en `Number` puis JSON : 2 à 3 ms chacun. JSON de 4 500 points : 107 Ko en paires `["AAAA-MM-JJ", montant]`, 39 Ko en format compact (décalages entiers + centimes), 18 Ko compressé.

## Goals / Non-Goals

**Goals**

- Calculer côté serveur, en `Number`, tout ce que l'utilisateur lit en chiffres (montants des infobulles, argent net engagé, valeur du placement CW8, textes des opérations), le navigateur ne faisant que placer et retrouver des valeurs déjà arrondies.
- Partager avec `ComparaisonCw8` le calcul des parts, pour qu'un même flux donne les mêmes parts dans le chiffre clé et sur la frise.
- Aucune lecture de base supplémentaire à l'ouverture du panneau, aucune requête HTTP supplémentaire, aucune dépendance nouvelle.
- Frise isolée dans son propre contrôleur Stimulus, chargé à la demande, sans toucher à `panneau_controller.js`.

**Non-Goals**

- Frise du portefeuille (changement séparé) : le découpage proposé la rend possible plus tard, sans la préparer.
- Réduire les trois lectures de la série du CW8 de la page de secours (commentaire de `Portefeuille::lignesDeLaListe()`) : coût mesuré négligeable, hors sujet.
- Sous-échantillonnage des données (voir décision 3).
- Test unitaire JavaScript : le projet n'a pas d'outil de test JS ; la logique côté navigateur est volontairement réduite et couverte par les tests navigateur.

## Decisions

### 1. Calcul des séries : nouvelle classe pure `FriseLigne`, à côté du panneau

`src/Portefeuille/Panneau/Frise/` (nom indicatif) :

- `FriseLigne::calculer(PerformanceLigne, OperationsLigne, SerieCw8, \DateTimeImmutable $aujourdhui): FriseLigne` — calcul pur, sans service ni base, comme `ComparaisonCw8`. Produit un objet `readonly` : bornes de l'axe (RG-166, minimum 30 jours), bandes (périodes de `PeriodesDetention`, vides si non calculables), points d'opérations groupés par jour avec leurs lignes de texte (RG-167, RG-168), marches de l'argent net engagé (RG-169), série du placement CW8 ou date du flux sans cours (RG-170, RG-171), valeur actuelle et valeur CW8 à sa date (RG-172), indicateur « sans flux retenu » (RG-174), éléments de légende (RG-176).
- `PanneauLigne` reçoit une propriété `frise` ; `Portefeuille::panneau()` passe **la même** `SerieCw8` à `ComparaisonCw8::ligne()` et à `FriseLigne::calculer()` : aucune lecture de plus.
- **Parts du placement** : extraire de `ComparaisonCw8::calculer()` la conversion flux → parts (et la détection du plus ancien flux sans cours) dans une petite classe partagée (`PlacementCw8`, nom indicatif). `ComparaisonCw8` l'utilise sans changer de comportement (ses tests existants doivent rester verts sans modification) ; la frise l'utilise jour par jour. La frise ne passe **pas** par `ComparaisonCw8::ligne()`, qui court-circuite le calcul quand la performance de la ligne est « — » alors que RG-170 trace la courbe dans ce cas.
- **`SerieCw8`** : ajouter une méthode qui rend les jours cotés et clôtures compris entre deux dates (même dichotomie que `coursAu()`, factorisée dans un `indiceAu()` privé), pour parcourir la période sans 4 500 recherches.
- **Points de la courbe CW8** : chaque jour coté entre le premier flux retenu et la fin de la courbe (RG-170), plus chaque jour de flux non coté (marche au samedi) et le jour de fin s'il n'est pas coté (valeur actuelle datée après le dernier cours conservé). Les parts cumulées sont mises à jour flux par flux, comme dans `ComparaisonCw8` ; valeur du jour = parts × clôture du jour ou du dernier jour coté avant, **arrondie au centime** côté serveur.
- **Textes des infobulles d'opérations** (RG-168) : composés en PHP, avec les mêmes formats que les filtres Twig `montant` et `nombre` (classe d'extension Twig existante ou fonction partagée), pour que la frise affiche exactement les montants des tableaux du panneau. Le libellé de division reprend `ElementHistorique::libelleDivision()`.

Options écartées :
- *Calcul en JavaScript à partir des flux et des cours bruts* : il faudrait transmettre toute la série du CW8 et refaire en flottants un calcul que le serveur fait en décimal ; risque d'écart au centime avec le reste du panneau.
- *Réutiliser `ComparaisonCw8::ligne()` tel quel* : ne couvre pas RG-170 (courbe tracée quand la performance est « — ») ni la valeur quotidienne.

### 2. Précision : `Number` jusqu'au centime, entiers ensuite

Tous les cumuls (parts, argent net engagé) restent en `BcMath\Number`. Chaque montant transmis est arrondi à 2 décimales puis converti en **centimes entiers** (exacts en JavaScript jusqu'à 2^53, soit 90 000 milliards d'euros). Le navigateur formate les centimes avec `formaterMontant()` de `assets/portefeuille/repartition.js` (BigInt), qui produit le même texte que le filtre Twig `montant` (espace simple des milliers, virgule, « € », pas de « -0,00 »). Aucun montant affiché n'est donc issu d'un calcul flottant ; les flottants ne servent qu'à la position des tracés.

### 3. Transmission : JSON dans le gabarit, format compact, sans sous-échantillonnage

- Les données de la frise sont rendues dans le cadre du panneau, en valeur Stimulus (`data-frise-donnees-value="{{ panneau.frise.donnees|json_encode }}"`, échappée par Twig dans l'attribut), produites par une méthode `donnees(): array` de `FriseLigne` testable unitairement.
- **Format compact** : jours en entiers (nombre de jours depuis le 01/01/1970, sans fuseau), montants en centimes ; série CW8 en deux tableaux parallèles (jours, centimes). Environ 40 Ko pour 4 500 points, 107 Ko en paires date/montant : le compact est retenu, sans complexité de plus côté navigateur.
- **Pas de requête séparée** : elle ajouterait une route, une seconde requête (et un second calcul des performances) à chaque ouverture, un état de chargement et une panne de plus à traiter (RG-175), et devrait aussi servir la page de secours ; le gain (40 Ko en local, sans compression avec `php -S`) ne le justifie pas.
- **Pas de sous-échantillonnage** : 4 500 points sur une toile de 360 à 900 pixels se dessinent en quelques millisecondes avec `parsing: false`, `normalized: true`, `pointRadius: 0` et `animation: false`. Si une mesure le contredisait, le greffon `Decimation` de Chart.js (algorithme `min-max`, qui garde les extrêmes de chaque pixel) peut être activé sur la seule courbe CW8 sans rien changer à ce que l'utilisateur lit, puisque les infobulles lisent les tableaux complets (décision 5).

### 4. Axe du temps : échelle linéaire sur des numéros de jour, sans adaptateur

- Axe `x` de type `linear`, valeurs = numéros de jour (décision 3). Les graduations sont posées par le contrôleur dans `afterBuildTicks` : 1er janvier de chaque année au-delà de deux ans, 1er de chaque mois sinon (RG-166, choix par défaut) ; libellés par `Intl.DateTimeFormat('fr-FR', { … timeZone: 'UTC' })` (« 2021 », « mars 2026 »). Le saut automatique des libellés trop serrés (`autoSkip`) reste actif.
- Dates des infobulles : formatées « JJ/MM/AAAA » par `Intl` en UTC à partir du numéro de jour, ou fournies par le serveur pour les points d'opérations.

Options écartées :
- *`TimeScale` + `chartjs-adapter-date-fns` (+ `date-fns`)* : deux paquets nouveaux par `importmap:require`, une dépendance à tenir à jour, pour deux formats de graduation. Les dates en `Date` locales y réintroduisent aussi les questions de fuseau et d'heure d'été que les numéros de jour évitent.
- *Adaptateur Luxon* : même objection, paquet plus lourd.

**Aucune dépendance nouvelle.**

### 5. Dessin : un contrôleur `frise_controller.js` paresseux, infobulle HTML

- Nouveau contrôleur `assets/controllers/frise_controller.js`, marqué `/* stimulusFetch: 'lazy' */` : son code n'est chargé que si un panneau contient une frise ; il charge Chart.js par `import('chart.js')` à sa connexion et enregistre `LineController`, `ScatterController`, `LineElement`, `PointElement`, `LinearScale` (enregistrement idempotent, sans effet sur le camembert). Les fonctions pures (graduations, recherche du jour, format des dates) vont dans `assets/portefeuille/frise.js`, comme `repartition.js`.
- **Structure du graphique** : deux échelles `y` empilées (option `stack` de Chart.js 4) : en haut les montants (escalier pointillé et courbe CW8 en `stepped: 'after'`, point « Valeur actuelle »), en bas une rangée étroite sans graduation pour les points d'opérations (`scatter`, une couleur et une taille par type). Les bandes de détention sont peintes par un petit greffon `beforeDatasetsDraw` (largeur minimale de 2 pixels, RG-166). L'axe des montants inclut zéro et trace le trait du zéro (`grid.color` par fonction).
- **Infobulles en HTML, pas l'infobulle de Chart.js** : un élément du gabarit (`role="tooltip"`, caché) est rempli et positionné par le contrôleur sur `pointermove` / `pointerdown` : point d'opération ou de valeur actuelle touché (via `getElementsAtEventForMode(…, 'nearest', { intersect: true })`) → ses lignes ; sinon jour sous le pointeur (`scales.x.getValueForPixel`) → recherche dichotomique dans les marches et la série CW8 (RG-173). Raisons : RG-168 et RG-173 demandent deux comportements différents (point touché ou jour quelconque, y compris non coté) que le mode d'interaction unique de Chart.js rend mal ; l'élément HTML prend ses couleurs des variables CSS du thème (contraste RG-68 sans code), et les tests navigateur lisent son texte. Fermeture : toucher ailleurs, sortie du pointeur, changement de thème (RG-91), comme `#fermerInfobulle` du camembert.
- **Thème** : couleurs lues par `getComputedStyle` sur des variables CSS propres à la frise (`--frise-*`, définies pour les deux thèmes dans `assets/styles/app.css`) ; redessin par `update('none')` sur changement de `data-theme` ou de `prefers-color-scheme`, copie du mécanisme du camembert.
- **Taille** : conteneur de hauteur fixe en CSS, `responsive: true`, `maintainAspectRatio: false` ; la largeur suit le panneau (RG-67). Légende en HTML sous la toile (RG-176), rendue par Twig à partir de `FriseLigne` (elle ne dépend que des données), pas par Chart.js : elle passe à la ligne naturellement sur écran étroit.
- **Accessibilité** : `<canvas role="img" aria-label="Frise des opérations de …">`, points non atteignables au clavier (choix par défaut de la proposition).

### 6. Sans JavaScript, échec du dessin, page de secours, Turbo

- **Gabarit** (section entre `#chiffres-ligne` et `#periodes`) : sans flux retenu, seul le message de RG-174 est rendu, sans contrôleur. Sinon : la toile cachée par défaut, le message de RG-175 dans un `<noscript>`, une copie cachée du même message que le contrôleur révèle en cas d'échec, et le message de RG-171 rendu par Twig quand il s'applique. Même schéma que le camembert (RG-127, RG-128) ; un `<noscript>` inséré par Turbo dans un document où JavaScript est actif n'est pas affiché.
- **Échec** : import refusé, contexte de dessin absent (`!graphique.ctx`), exception au dessin ou au redessin → destruction du graphique, toile cachée, message révélé. Le reste du panneau ne dépend pas de ce contrôleur.
- **Turbo et `<dialog>`** : le contrôleur se connecte à l'insertion du cadre, éventuellement avant `showModal()` ; Chart.js est importé de façon asynchrone et son `ResizeObserver` redimensionne la toile dès que le dialogue est visible. Le remplacement du cadre (exclusion, réintégration, saisie d'un ratio, `turbo:before-cache` qui recrée le cadre) déconnecte le contrôleur : `disconnect()` détruit le graphique et retire les écouteurs posés sur `document`. Après un `await`, le contrôleur vérifie `this.element.isConnected` avant de dessiner (comme le camembert).
- **Page de secours** (RG-82) : même gabarit inclus dans la liste, même contrôleur ; rien de spécifique.

### 7. Tests

- **Unitaires (`tests/Unit/Portefeuille/…`)** : `SerieCw8` (nouvelle méthode de parcours, bornes, jour non coté) ; `PlacementCw8` (extraction) ; `FriseLigne` : un test par cas limite des RG-166 à RG-174 et RG-176 de la proposition (axe, 30 jours, bandes, points, groupement par jour, textes, escalier, courbe CW8 dont samedi, fin de courbe selon détenue/soldée/sans valeur actuelle, valeurs négatives, flux sans cours, valeur actuelle et sa valeur CW8, légende), avec l'horloge passée en argument. `ComparaisonCw8Test` existant inchangé et vert. Volume : un test de 4 500 jours qui vérifie le nombre de points et une borne de temps large (par exemple < 200 ms) pour détecter une régression d'algorithme, pas une performance fine.
- **Fonctionnels (`tests/Functional/`)** : panneau par le cadre et page de secours : ordre des sections, valeur `data-frise-donnees-value` décodée (structure et quelques valeurs), `<noscript>` de RG-175, message de RG-171 et de RG-174 (sans toile ni `<noscript>`), légende ; exclusion puis panneau à jour (RG-167).
- **Navigateur, ciblés** : un nouveau `tests/Navigateur/FriseLigneTest.php`, lisant le graphique par l'API publique de Chart.js (`Chart.getChart(canvas)`, `getPixelForValue`) et l'infobulle par son texte HTML : dessin et légende ; infobulle d'un point (survol puis toucher) ; infobulle de courbe sur un jour coté, un jour non coté et après la fin de la courbe ; deux opérations le même jour ; changement de thème panneau ouvert (redessin, infobulle fermée) ; Chart.js bloqué (`Network.setBlockedURLs`) → message, boutons « Exclure » utilisables ; page de secours avec JavaScript ; largeur 360 px sans défilement horizontal. Environ 8 à 10 tests, estimés à 1 à 2 minutes. Commande du circuit : `composer test:navigateur -- --filter 'FriseLigneTest|PanneauLigneTest|PageDeSecoursTest|ThemeTest'` (le panneau et le thème sont touchés ; à ajuster selon ce que le développeur modifie réellement). L'absence de JavaScript est couverte par les tests fonctionnels (contenu du `<noscript>`).

## Risks / Trade-offs

- [Écart d'un centime entre le chiffre clé et la frise] → parts calculées par le même code (`PlacementCw8`), arrondi au centime une seule fois, côté serveur.
- [Régression de RG-101 à RG-105 par l'extraction de `PlacementCw8`] → refactorisation sans changement de comportement, tests unitaires et fonctionnels existants du CW8 relancés sans modification.
- [Poids du panneau pour une ligne ancienne (≈ 40 Ko d'attribut)] → format compact ; mesuré négligeable en local ; décimation `min-max` disponible sans effet sur ce qui est lu.
- [Toile dessinée dans un `<dialog>` encore fermé (largeur nulle)] → import asynchrone et `ResizeObserver` de Chart.js ; cas vérifié par le test navigateur d'ouverture.
- [Fuites d'écouteurs ou de graphiques à chaque ouverture de panneau] → `disconnect()` détruit le graphique et retire les écouteurs de `document` ; test navigateur ouvrant deux panneaux successivement.
- [Dates décalées d'un jour par le fuseau ou l'heure d'été] → numéros de jour entiers et formatage `Intl` en UTC ; aucune `Date` locale.
- [Graduations illisibles sur écran étroit] → `autoSkip` de Chart.js ; voir le point ouvert 2.
- [Effet sur la liste derrière le panneau] → aucun à l'ouverture par le cadre (seul le cadre est calculé) ; sur la page de secours et après une exclusion, la frise s'ajoute à un calcul de liste existant pour quelques millisecondes.
- [Turbo `noscript`] → rendu inerte quand JavaScript est actif ; vérifié par le test navigateur qui contrôle l'absence du message quand le dessin réussit.

## Migration Plan

Aucune migration : pas de changement de schéma, aucune donnée reprise, aucune dépendance nouvelle (`importmap.php` et `assets/vendor/` inchangés). Retour arrière : revert du code.

## Open Questions

Aucune question bloquante sur la faisabilité : toutes les règles RG-166 à RG-176 sont réalisables avec Chart.js déjà présent, sans contradiction avec le code existant. Points fonctionnels relevés pour l'analyste (niveau probable entre parenthèses), sans effet sur l'approche :

1. (2) RG-173 : survol de la rangée des points d'opérations hors d'un point : infobulle des courbes pour ce jour, ou aucune infobulle.
2. (2) RG-166 : sur écran étroit, les graduations mensuelles (jusqu'à 24) ne tiennent pas toutes ; confirmer que des libellés peuvent être sautés (un sur deux, un sur trois…) tant que les graduations restent régulières.
3. (2) RG-171 / RG-104 : quand la performance de la ligne est « — », le chiffre clé « CW8 à flux identiques » affiche « — » sans « Cours du CW8 inconnu au … », alors que la frise affiche son message RG-171 pour la même ligne. Cohérence acceptée ou non.
4. (2) RG-170 : la courbe CW8 est tracée en marches (valeur constante jusqu'au jour coté suivant, marche le jour d'un flux non coté). Confirmer que ce rendu en escalier fin, peu visible à l'échelle de plusieurs années, convient plutôt qu'une courbe lissée entre jours cotés.
5. (3) RG-166 : libellé des graduations de mois (« mars 2026 » complet ou « mars 26 » abrégé sur écran étroit).

## Écarts constatés à l'implémentation

Écarts à la décision 5 et à la décision 1, sans effet sur les règles :

- **Ordre des échelles** : `yOps` (rangée des points d'opérations) est déclarée avant `y` (montants), Chart.js empilant les échelles de bas en haut dans l'ordre de déclaration ; la rangée des points est ainsi sous les courbes.
- **Repérage des points à la main** : le contrôleur calcule la distance au pointeur de chaque point d'opération et du point de valeur actuelle, au lieu de `getElementsAtEventForMode`, qui rend mal des points superposés (RG-167). Les événements de Chart.js sont coupés (`events: []`) ; les écouteurs `pointermove`, `pointerdown` et `pointerleave` sont posés sur la toile.
- **`clip: false`** sur les points d'opérations et le point de valeur actuelle, pour qu'un point situé au bord de l'axe ne soit pas coupé.
- **Conteneur caché** : la toile, le message de RG-171 et la légende sont dans un conteneur caché jusqu'à la réussite du dessin ; en cas d'échec (ou sans JavaScript), seul le message de RG-175 est visible.
- **Forme vide de `donnees()`** : sans flux retenu (RG-174), `donnees()` renvoie la même forme avec des valeurs vides plutôt qu'un tableau vide, pour garder un type unique.
