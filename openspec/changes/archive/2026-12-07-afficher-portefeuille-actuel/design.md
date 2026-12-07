## Context

Pour la motivation et le périmètre, voir `proposal.md` (Why, What Changes) et les deltas `06-portefeuille-actuel` (RG-115 à RG-129) et `05-presentation` (RG-65).

Ce qui, dans le code actuel, conditionne l'approche :

- **Front** : AssetMapper (pas de Node, pas de build), `importmap.php` avec Stimulus 3.2.2 et Turbo 8.0.23, StimulusBundle (contrôleurs de `assets/controllers/` enregistrés automatiquement, chargement différé `/* stimulusFetch: 'lazy' */` pris en charge par `StimulusLoaderJavaScriptCompiler`). `assets/vendor/` n'est **pas versionné** (`.gitignore`) : `importmap:install` (auto-script de `composer install`) le remplit depuis jsDelivr, comme aujourd'hui pour Stimulus et Turbo.
- **Turbo Drive** est actif : les liens du menu sont des visites Turbo, donc `<head>` et l'import map ne sont chargés qu'une fois. La liste des lignes désactive déjà le cache Turbo (`turbo-cache-control: no-cache`).
- **Thème** (RG-68, RG-91, RG-92) : couleurs en propriétés personnalisées CSS dans `app.css`, en trois blocs (`:root` clair, `:root[data-theme="sombre"]`, `@media (prefers-color-scheme: dark) :root:not([data-theme="clair"])`). `theme_controller.js` pose ou retire `data-theme` sur `<html>` et le garde dans `localStorage` (clé `theme`), avec `try/catch` si le stockage est refusé. C'est le précédent à suivre pour le masquage.
- **Précédent « calcul serveur, rendu navigateur »** : `liste_controller.js` trie et filtre sans requête à partir d'attributs `data-*` calculés par le serveur (positions, rang, texte normalisé), pour obtenir dans le navigateur exactement le résultat du serveur.
- **Valorisation** : `Portefeuille::lignes()` est le seul point d'entrée des calculs (deux requêtes) ; `PerformanceLigne::valeurActuelle` est un `BcMath\Number` **déjà arrondi à 2 décimales** (`CalculPerformance::valeurActuelle`), `null` pour une ligne soldée, sans cours ou avec une division sans ratio (`divisionARenseigner`). `CalculPerformance::portefeuille()` donne `dateDerniersCours` (RG-63) et `PerformanceLigne::coursPlusAncienQue()` la mention RG-64. Le filtre Twig `montant` groupe les milliers par une **espace ordinaire** et met la virgule décimale.
- **Tests navigateur** : `NavigateurTestCase` (Panther, Chrome) sait injecter un script avant chargement, envoyer des commandes CDP, émuler `prefers-color-scheme`, mesurer des contrastes, vider `localStorage` entre deux tests. Aucun outil de test JavaScript isolé (pas de Node dans la chaîne de qualité).

## Goals / Non-Goals

**Goals**

- Chart.js servi par l'application, version épinglée, téléchargé par le navigateur sur la seule page « Portefeuille actuel ».
- Mêmes chiffres au serveur et au navigateur : une part affichée ne dépend pas de l'endroit où elle est calculée (arrondi exact, sans flottant).
- Masquage appliqué avant le premier dessin, par construction et non par une course entre scripts.
- Page entièrement lisible si Chart.js manque ou si JavaScript est coupé (RG-127, RG-128).
- Tout le comportement vérifiable par PHPUnit (unitaire, fonctionnel, Panther), sans outil de test JavaScript nouveau.

**Non-Goals**

- Pas de `symfony/ux-chartjs` (voir D1), pas de second paquet JS (étiquettes : D7).
- Pas de synchronisation instantanée entre onglets (`storage` event) : la spec demande seulement le rechargement (cas limite RG-123).
- Pas de nouvelle requête SQL, pas de nouvelle méthode de calcul de la valeur actuelle.

## Decisions

### D1 — Chart.js par `importmap:require`, sans UX Chart.js

`php bin/console importmap:require chart.js@4.6.3` (dernière 4.x publiée, licence MIT, une dépendance : `@kurkle/color` ^0.6.6, ajoutée automatiquement). `importmap.php` reçoit deux entrées à version exacte ; les fichiers sont téléchargés une fois dans `assets/vendor/` et servis ensuite par l'application : **aucun appel à un CDN à l'affichage**. Montée de version : `importmap:outdated` / `importmap:update`, décision explicite ; `importmap:audit` signale une vulnérabilité connue.

Alternatives écartées :
- **`symfony/ux-chartjs`** : ajoute un bundle PHP, un contrôleur Stimulus générique et un objet `Chart` côté serveur, mais ne règle aucun des points durs (masquage avant dessin, thème à chaud, étiquettes, repli RG-127). Le comportement serait réparti entre une configuration PHP et des événements `chartjs:pre-connect`/`connect` : plus difficile à lire et à tester que notre propre contrôleur. Deux dépendances au lieu d'une.
- **Fichier `chart.umd.js` copié dans `assets/`** : version non tracée par `importmap.php`, ni `audit` ni `outdated`.
- **CDN dans le gabarit** : interdit par la proposition (aucun site tiers à l'affichage).

### D2 — Chargement sur la seule page : contrôleur Stimulus différé + `import()` dynamique

- Nouveau contrôleur `assets/controllers/portefeuille_controller.js`, marqué `/* stimulusFetch: 'lazy' */` : il n'est téléchargé que lorsqu'un élément `data-controller="portefeuille"` apparaît, y compris après une visite Turbo.
- Le contrôleur **n'importe pas Chart.js statiquement**. Il applique d'abord le masquage à la répartition (D5), puis fait `await import('chart.js')` dans un `try/catch`. Ainsi, si Chart.js ne se charge pas, la répartition, la valeur représentée et les boutons fonctionnent déjà (RG-127).
- L'import map (identique sur toutes les pages) contient l'entrée `chart.js`, mais une entrée d'import map ne déclenche aucun téléchargement : seul le graphe statique de `app` est préchargé (`modulepreload`). Chart.js n'est donc jamais téléchargé ailleurs. Cela reste compatible avec Turbo : aucune seconde import map à injecter au fil des visites.
- Enregistrement minimal : `Chart.register(PieController, ArcElement, Tooltip)`. Ni `Legend` (RG-129 : légende non affichée), ni `chart.js/auto`.
- La logique pure (part en pour mille, format des montants et pourcentages, tri, couleurs) va dans un module sans dépendance, `assets/portefeuille/repartition.js`, importé statiquement par le contrôleur. Le dessin (Chart.js, greffon d'étiquettes, thème) reste dans le contrôleur.

Alternative écartée : un point d'entrée importmap propre à la page (`{{ importmap(['app', 'portefeuille']) }}` dans le bloc `importmap`). Avec Turbo Drive, la balise `<script type="importmap">` de la page suivante n'est pas réévaluée : la page ne fonctionnerait qu'au chargement complet.

### D3 — Calcul de référence côté serveur, recalcul exact côté navigateur

- Nouveau service pur `App\Performance\RepartitionPortefeuille` (nom indicatif) avec ses objets de valeur, construit sur `Portefeuille::lignes()` et `CalculPerformance::portefeuille()` : aucune requête ni calcul de valeur actuelle nouveaux. RG-116 (« même valeur que la liste ») et RG-124 sont ainsi garantis par construction. Le coût du XIRR calculé au passage pour chaque ligne est négligeable à l'échelle du portefeuille.
- Ce service produit l'**état sans masquage**, qui est exactement celui de RG-128 : lignes détenues, groupes (représentable / sans valeur actuelle, avec la raison RG-120, priorité à la division sans ratio), ordre, parts, valeur représentée, date des derniers cours et mentions « Cours du ». C'est la **référence testée exhaustivement en unitaire**.
- **Arrondi exact** : la part est un entier en pour mille, `round_half_up(1000 × v / S)` = `floor((2000 × v + S) / (2 × S))`, où `v` et `S` sont des **centimes entiers** (la valeur actuelle est déjà arrondie à 2 décimales). En PHP avec `BcMath\Number`, en JS avec `BigInt`. Aucun flottant : 12,25 % donne bien « 12,3 % ». Avec `Math.round(v / S * 1000)`, on obtiendrait « 12,2 % » selon la représentation binaire. Le pour mille vaut 0 alors que `v > 0` : « moins de 0,1 % ». Si `S = 0` (lignes représentées valant ensemble 0,00 €), aucune division n'est faite : parts « — », valeur représentée « 0,00 € », message dédié de RG-126 (D6), et les boutons « Masquer » restent présents.
- **Format** : le navigateur reproduit à l'identique le filtre `montant` (espace ordinaire comme séparateur de milliers, virgule, « € ») et le format « 70,0 % ». Pas d'`Intl.NumberFormat`, qui utilise l'espace fine insécable U+202F et donnerait des textes différents de ceux du serveur.
- **Tri par nom** : le serveur fournit pour chaque ligne un rang par nom puis code ISIN, obtenu avec le même `Collator('fr_FR')` que `CalculPerformance::trier`. Le navigateur trie sur (groupe, centimes décroissants, rang) : l'égalité se juge sur la valeur actuelle, donc sur la part exacte, jamais sur la part arrondie (décision de l'analyste, ex-Q2). Comme dans `liste_controller.js`, pas d'`Intl.Collator`, dont l'ICU peut différer de celui de PHP.

### D4 — Transmission serveur → navigateur : attributs `data-*` sur chaque ligne de la répartition

Chaque élément de la répartition porte `data-isin`, `data-centimes` (absent si la ligne n'a pas de valeur actuelle), `data-rang`, `data-couleur` (indice de palette, D8) et le libellé serveur de la valeur (`data-valeur`, réutilisé dans l'infobulle). Le nom est lu dans le texte de la ligne. Les cibles Stimulus portent le reste : élément de part, bouton, pastille, valeur représentée, emplacement du camembert, messages RG-126 et RG-127.

Alternative écartée : un seul `data-portefeuille-lignes-value` en JSON. Il dupliquerait le HTML déjà rendu pour le mode sans JavaScript, avec un risque de divergence entre les deux. Les attributs sont aussi ce que pratique déjà `liste_controller.js`.

### D5 — Masquage : `localStorage`, appliqué avant le premier dessin

- Clé `portefeuille-masquees`, valeur : tableau JSON de codes ISIN. Lecture dans `try/catch` : stockage refusé, JSON invalide ou valeur autre qu'un tableau de chaînes donnent « aucune ligne masquée ». Écriture dans `try/catch` : un échec est silencieux et le masquage vaut pour la visite (RG-123, navigation privée). Les codes ISIN orphelins sont **conservés**, pour que la ligne réimportée revienne masquée (RG-123). Le volume reste négligeable.
- **Ordre dans `connect()`** : (1) lecture du stockage, (2) recalcul et réécriture de la répartition (ordre, parts, valeur représentée, boutons révélés), (3) révélation de la zone (D6), (4) `import('chart.js')`, (5) création du graphique **à partir de l'état déjà calculé**. Le jeu de données initial ne contient jamais la valeur d'une ligne masquée : RG-123 (« jamais, même brièvement ») est garanti par construction, sans dépendre d'un ordre d'exécution entre scripts.
- **Jeu de données à indices fixes** : une entrée par ligne ayant une valeur actuelle, dans l'ordre de la répartition sans masquage. Une ligne masquée y vaut **0**. Masquer ou afficher revient à remplacer la valeur par 0 ou par ses centimes, puis à appeler `chart.update()`. Chart.js anime alors la portion qui se réduit ou s'ouvre (« passage animé », RG-121). Les autres portions gardent leur ordre relatif et leur couleur, la ligne réaffichée reprend sa place (RG-122) et la première portion commence toujours en haut (rotation par défaut : −90°, sens horaire). Une portion à 0 n'a ni bord (`borderWidth` scriptable : 0 si valeur nulle), ni étiquette, ni infobulle. Une ligne de valeur 0,00 € (RG-116) suit le même traitement.
- **Action des boutons** : `masquer`/`afficher` posent un **état explicite** par code ISIN (`data-portefeuille-isin-param`), jamais une bascule. Un clic avec `event.detail > 1` (second clic d'un double clic) est ignoré. Sans cette garde, au double clic sur « Masquer », la ligne part en bas de la liste et le second clic tombe sur le bouton de la ligne qui a pris sa place sous le pointeur (cas limite RG-121).
- **Déplacement dans la liste** : la ligne masquée rejoint le groupe des masquées, ce qui retire le bouton du document et lui fait perdre le focus. Le contrôleur rend le focus au même bouton, devenu « Afficher », avec `focus({ preventScroll: true })` : la page garde sa position (RG-121), la navigation au clavier n'est pas perdue.
- `prefers-reduced-motion: reduce` → `animation: false` (Chart.js ne le fait pas seul), relu à chaque mise à jour.

### D6 — Rendus de repli : sans JavaScript (RG-128), camembert indisponible (RG-127), sans clignotement

Rendu serveur de la zone :
- emplacement du camembert : un `<canvas aria-hidden="true">` dans un conteneur carré réservé (`aspect-ratio: 1`), donc pas de saut de mise en page au dessin. La répartition décrit le camembert aux lecteurs d'écran (cas limite RG-115), le graphique est décoratif pour eux ;
- message RG-128 dans `<noscript>` : visible seulement sans JavaScript, jamais affiché puis retiré quand JavaScript est actif ;
- message RG-127 rendu `hidden`, révélé par le contrôleur en cas d'échec. Les trois messages RG-126 (lignes toutes masquées, aucune valeur actuelle, lignes représentées valant ensemble 0,00 €) sont rendus par le serveur selon l'état sans masquage et recalculés par le contrôleur ; le cas « 0,00 € » se traite comme « aucune ligne représentée » : pas de graphique créé. RG-126 prime sur RG-127 (cas limite) : le contrôleur choisit le message une fois l'état calculé, avant de tenter le dessin ;
- boutons « Masquer » et « Afficher » rendus `hidden`, révélés par le contrôleur, comme le champ « Thème ».

**Clignotement de la répartition** : avec une ligne masquée, le rendu serveur (sans masquage) serait visible le temps de charger le contrôleur. La zone porte donc une classe d'attente (`visibility: hidden`) que le contrôleur retire à l'étape 3 de D5. Deux filets de sécurité :
- une animation CSS la révèle d'elle-même après 2 s, si le contrôleur ne se charge jamais ;
- une règle dans `<noscript><style>…</style></noscript>` (bloc `meta` du gabarit, donc dans `<head>`) l'annule sans JavaScript.

Le camembert, lui, arrive après le chargement de Chart.js, dans son emplacement réservé.

**Détection d'un échec de dessin (RG-127)** :
- rejet de `import('chart.js')` ;
- exception levée par `new Chart(...)` ou par `chart.update()` ;
- **contexte 2D indisponible** : dans ce cas, Chart.js n'émet qu'un `console.error`, ne lève pas d'exception et laisse `chart.ctx` à `null`. Le contrôleur vérifie donc `chart.ctx` après la création.

Dans tous les cas, le contrôleur détruit le graphique, cache le `<canvas>` et révèle le message RG-127. Le masquage continue de fonctionner sur la répartition.

### D7 — Pourcentages sur les portions : greffon local, sans bibliothèque

Un greffon Chart.js défini dans le contrôleur (objet `{ id, afterDatasetsDraw }` passé dans `plugins` de **ce** graphique, jamais enregistré globalement) parcourt les arcs. Pour chaque portion dont le pour mille est ≥ 50 (RG-116 : seuil appliqué sur la part arrondie, comme dans la répartition), il écrit la part au point médian de l'arc, à environ 0,65 du rayon, en `fillText`. Le texte est horizontal ; s'il dépasse la largeur disponible de la portion à ce rayon (portion de 5 à 8 % sur un écran de 360 px), il est écrit le long de la bissectrice de la portion, où il tient en hauteur. Police : celle de la page (`system-ui`), 12 px au moins.

Couleur du texte : propriété CSS associée à chaque couleur de palette (`--camembert-N-texte`, D8). Le contraste d'au moins 4,5 pour 1 se vérifie alors sur des valeurs CSS, sans lire de pixels.

Alternative écartée : `chartjs-plugin-datalabels`, seconde bibliothèque exclue par la proposition, pour un besoin qui tient en une trentaine de lignes.

### D8 — Couleurs : palette en CSS, suivie à chaud

- `app.css` définit `--camembert-1` à `--camembert-10`, leurs `--camembert-N-texte`, `--camembert-masquee` (pastille grise de la ligne masquée) et `--camembert-bord` (couleur de séparation des portions, celle de la surface). Elles vont dans **les deux** blocs sombres existants (attribut et media query), comme les autres couleurs. La palette sombre et la palette claire sont distinctes. Objectif : chaque couleur à 3 pour 1 au moins contre la surface (critère WCAG des éléments graphiques, plus strict que « distinctes du fond »), et 4,5 pour 1 avec son texte. La pastille de la répartition utilise la même propriété que la portion : une seule source de couleur.
- Le contrôleur lit ces propriétés avec `getComputedStyle(this.element)` au dessin et à chaque changement de thème. Les couleurs de l'infobulle viennent de `--surface`, `--texte` et `--bordure`.
- **Thème changé sans rechargement (RG-129)** : un `MutationObserver` sur l'attribut `data-theme` de `<html>` (choix dans le champ « Thème ») et un écouteur `change` sur `matchMedia('(prefers-color-scheme: dark)')` (réglage de l'appareil) relisent les propriétés, mettent à jour les couleurs du jeu de données et de l'infobulle, puis appellent `chart.update('none')`. Les masquages ne sont pas touchés : ils vivent dans l'état du contrôleur, pas dans Chart.js.
- **Indice de couleur** : calculé par le serveur (`data-couleur`) sur l'ordre sans masquage des lignes ayant une valeur actuelle, cycliquement de 1 à 10. Si la dernière portion retombe sur la couleur de la première (nombre de portions ≡ 1 modulo 10, au-delà de 1), elle prend une couleur différente de ses deux voisines. La couleur d'une ligne est ainsi **stable** quand on en masque d'autres (RG-122 : « avec sa couleur ») ; deux portions devenues voisines après masquage peuvent partager une couleur, ce qu'accepte la proposition (décision de l'analyste, ex-Q1). Aucun recalcul de couleur dans le navigateur.
- `disconnect()` détruit le graphique (`chart.destroy()`) et retire l'observateur, l'écouteur `matchMedia` et l'écouteur du document (D9). Sans cela, des fuites s'accumulent au fil des visites Turbo.

### D9 — Infobulle, toucher, clic

Infobulle native de Chart.js, avec un titre vide et `callbacks.label` qui renvoie « `<nom> : <valeur> · <part>` », la valeur étant le libellé serveur `data-valeur` et la part celle recalculée en D3. Les événements par défaut (`mousemove`, `mouseout`, `click`, `touchstart`, `touchmove`) couvrent le survol et le toucher. Chart.js n'écoute que le `<canvas>` : pour « toucher ailleurs ferme l'infobulle » (RG-129), un écouteur `pointerdown` sur le document, hors du canvas, vide `chart.tooltip.setActiveElements([])` et met à jour. Pas d'`onClick` : un clic ou un toucher sur une portion n'a pas d'autre effet.

### D10 — Page, route, menu, cache Turbo

- Nouveau contrôleur fin `PortefeuilleController` (ou action dans un contrôleur existant, au choix du développeur), route `GET /portefeuille`, gabarit `templates/portefeuille/actuel.html.twig`, bloc `menu_courant`, titre « Portefeuille actuel ». Lien ajouté dans `base.html.twig` entre « Lignes » et « Imports » (RG-65).
- `<meta name="turbo-cache-control" content="no-cache">`, comme la liste des lignes. Un aperçu en cache montrerait un `<canvas>` vide et l'état de masquage d'une visite précédente (deux onglets).
- Disposition (RG-115, RG-67) : grille à deux colonnes sur grand écran, une colonne en dessous d'une largeur seuil. Le conteneur du canvas a `position: relative` et `min-width: 0`, et le graphique `responsive: true`, `maintainAspectRatio: true`, `aspectRatio: 1`. Sans cela, Chart.js dans une grille ou une boîte flexible peut grandir sans fin ou forcer un défilement horizontal.

### D11 — Stratégie de test

| Niveau | Contenu |
|--------|---------|
| Unitaire (`tests/Unit/Performance/`) | `RepartitionPortefeuille` : tous les cas limites de RG-115 à RG-120, RG-125 et RG-126 qui ne dépendent pas du navigateur. Arrondi à la moitié supérieure en pour mille (12,25 → 12,3), « moins de 0,1 % », valeur 0,00 €, trois tiers, tri et groupes, priorité de la division sans ratio, somme nulle (parts « — », message dédié), indices de couleur (bouclage à 11 et 21 portions), exclusion d'opération (RG-95), date et mentions « Cours du ». DataProvider citant la RG. |
| Fonctionnel (`tests/Functional/`) | Route, titre, menu et `aria-current` (RG-65) ; RG-125 ; rendu serveur de RG-128 (`<noscript>`, boutons `hidden`, parts sur toutes les lignes) ; contrat des attributs `data-*` (D4) ; RG-119 ; RG-124 (la liste des lignes est identique, puisque rien n'est enregistré). |
| Navigateur (`tests/Navigateur/`) | Voir ci-dessous. |

Pour les tests navigateur, le graphique est lu par son API publique et non par ses pixels. Le test exécute dans la page `const { Chart } = await import('chart.js'); Chart.getChart(canvas)` : l'import map résout le même module, donc le même registre de graphiques. Il en lit les valeurs du jeu de données, les couleurs, l'infobulle active (`chart.tooltip`) et la position des arcs (`tooltipPosition()`), qui sert à survoler une portion avec `WebDriverActions` ou à la toucher (`Input.dispatchTouchEvent` par CDP). Cas couverts :
- masquage menant à une somme nulle (lignes restantes à 0,00 €) : parts « — », message dédié, pas de graphique ;
- parité navigateur/serveur : sans masquage, les textes recalculés égalent ceux du serveur, sur un jeu de valeurs piégeuses (12,25 %, tiers, < 0,1 %) ;
- masquer et afficher sans rechargement ; double clic ; focus et position de défilement conservés ;
- persistance au rechargement ; stockage refusé (script injecté avant chargement qui fait lever `localStorage.getItem` et `localStorage.setItem`) ;
- état du jeu de données au premier dessin avec une ligne masquée (valeur 0 dès la création) ;
- thème changé par le champ « Thème » puis par l'émulation de l'appareil : couleurs relues, masquages conservés ;
- contrastes du texte des étiquettes (D7) et de la ligne estompée, par `contrastesInsuffisants` ;
- 360 px : `scrollWidth ≤ clientWidth` ;
- RG-127 : blocage de l'URL de Chart.js (`Network.setBlockedURLs` par CDP), puis `HTMLCanvasElement.prototype.getContext` remplacé avant chargement pour renvoyer `null` ;
- RG-128 : `Emulation.setScriptExecutionDisabled`, puis rechargement.

Les tests désactivent les animations par l'émulation de `prefers-reduced-motion: reduce`, pour être déterministes, et un test vérifie à part que l'animation est active sans cette préférence. Attention : `Emulation.setEmulatedMedia` remplace **toute** la liste des préférences émulées. L'aide `theme()` doit donc être complétée pour émuler à la fois le thème et la réduction des animations, sinon un appel efface l'autre.

## Risks / Trade-offs

- [Nouvelle dépendance JS tierce, téléchargée depuis jsDelivr à l'installation (`assets/vendor/` non versionné)] → Version exacte dans `importmap.php`, `importmap:audit` ; même mode que Stimulus et Turbo, sans risque d'une nature nouvelle. À l'exécution, aucun appel externe. Après un `git pull` qui apporte ce changement, `php bin/console importmap:install` est nécessaire si `composer install` n'est pas relancé (le développeur peut l'ajouter aux consignes « Après un git pull » de `CLAUDE.md` ; je ne modifie pas ce fichier).
- [Poids : le paquet ESM complet de jsDelivr fait de l'ordre de 200 Ko non compressés, et `php -S` ne compresse pas] → Téléchargé sur cette seule page, puis mis en cache par le navigateur (noms de fichiers versionnés par AssetMapper). Négligeable en local.
- [Écart de calcul entre PHP et JS (arrondi, format, ordre alphabétique)] → Entiers en centimes et pour mille (`BigInt`), format recopié du filtre `montant`, rang alphabétique fourni par le serveur ; test Panther de parité sur des valeurs piégeuses.
- [Clignotement de l'état sans masquage dans la répartition] → Zone en attente jusqu'à la connexion du contrôleur, avec révélation automatique après 2 s et annulation par `<noscript>` (D6). En contrepartie, la zone apparaît une fraction de seconde après le reste de la page.
- [Contexte 2D indisponible non signalé par Chart.js] → Vérification explicite de `chart.ctx` (D6), testée par Panther.
- [Portions nulles : un bord ou un artefact au centre du disque, en particulier pour le disque plein à « 100,0 % » entouré de portions à 0] → `borderWidth` à 0 pour les valeurs nulles ; vérification visuelle en recette (le test Panther ne lit pas les pixels).
- [Étiquette de 5 à 8 % plus large que sa portion sur 360 px] → Écriture le long de la bissectrice (D7) ; contrôle visuel en recette sur téléphone.
- [Palette : dix teintes distinctes, contrastées contre le fond dans les deux thèmes, et lisibles malgré un trouble de la vision des couleurs] → Palettes séparées par thème, bord de séparation entre portions. La répartition donne toujours l'information en texte, la couleur n'est jamais le seul repère.
- [Fuites au fil des visites Turbo (graphique, observateurs)] → `disconnect()` complet (D8), cache Turbo désactivé (D10).
- [Double clic qui masque la ligne suivante] → Actions à état explicite et clic de rang > 1 ignoré (D5), testé par Panther.
- [Effets de bord sur d'autres capacités] → Aucun calcul modifié. `base.html.twig` ne reçoit que le lien du menu. `app.css` reçoit de nouvelles propriétés, qu'aucun sélecteur existant n'utilise. Les tests de thème et de présentation existants doivent rester verts (RG-65 : trois liens à 360 px).

## Migration Plan

- Aucun changement de schéma, aucune migration, aucune reprise de données.
- Mise en place : `importmap:require chart.js@4.6.3` (modifie `importmap.php`, versionné), puis code et tests. Les autres postes ou clones lancent `importmap:install`.
- Retour arrière : revert du commit, puis `importmap:remove chart.js @kurkle/color`. La clé `portefeuille-masquees` laissée dans le navigateur est inerte.

## Faisabilité

Faisable sans réserve technique. Chart.js 4 fonctionne en ES module avec AssetMapper, le chargement différé est natif dans StimulusBundle, et le masquage avant dessin découle de l'ordre des opérations dans le contrôleur. Le thème à chaud, les étiquettes et le repli RG-127 n'ont besoin que de l'API publique de Chart.js et du DOM. Aucune règle n'est irréalisable ni contradictoire avec l'existant.

## Open Questions

Aucune. Les trois questions de niveau 2 de la première version ont été tranchées par l'analyste (section « Décisions » de `proposal.md`, delta RG-126) et intégrées ci-dessus :

- Q1 — couleur stable par ligne, adjacence garantie seulement sans masquage (D8) ;
- Q2 — tri sur la valeur actuelle, donc la part exacte (D3) ;
- Q3 — lignes représentées valant ensemble 0,00 € : parts « — » et message « Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée. » (D3, D6).
