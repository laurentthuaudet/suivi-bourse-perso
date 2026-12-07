# 06-portefeuille-actuel Specification

## Purpose

Montrer d'un coup d'œil, sous forme de camembert, comment la valeur du portefeuille actuel se répartit entre les lignes détenues, en pourcentage, et permettre d'en masquer pour voir la répartition des autres.

## Requirements

### Requirement: RG-115 Camembert du portefeuille actuel
La page « Portefeuille actuel » SHALL afficher un camembert comportant une portion par ligne représentée, c'est-à-dire chaque ligne détenue (RG-10) non masquée qui a une valeur actuelle (RG-11). La taille de chaque portion est proportionnelle à sa part (RG-116). Les lignes soldées ne figurent pas sur la page.

#### Scenario: Deux lignes détenues et une ligne soldée
- **WHEN** les lignes LVMH et NVIDIA Corp. sont détenues avec une valeur actuelle, la ligne Sanofi est soldée et l'utilisateur ouvre la page « Portefeuille actuel »
- **THEN** le camembert a deux portions, LVMH et NVIDIA Corp., et Sanofi n'apparaît pas sur la page

### Requirement: RG-116 Part d'une ligne
La part d'une ligne représentée SHALL être sa valeur actuelle divisée par la somme des valeurs actuelles des lignes représentées, affichée en pourcentage avec 1 décimale, ou « moins de 0,1 % » si elle n'est pas nulle et s'arrondit à 0. Elle est écrite sur la portion du camembert lorsqu'elle atteint 5,0 %, et toujours dans la répartition (RG-117).

#### Scenario: Deux lignes représentées
- **WHEN** les seules lignes représentées sont LVMH, de valeur actuelle 1 400,00 €, et NVIDIA Corp., de valeur actuelle 600,00 €
- **THEN** la part de LVMH est « 70,0 % » et celle de NVIDIA Corp. « 30,0 % », sur le camembert et dans la répartition

### Requirement: RG-117 Répartition
À côté du camembert, la liste « Répartition » SHALL présenter chaque ligne détenue : la couleur de sa portion, le nom de l'instrument avec « <code ISIN> · <symbole> » en dessous, sa valeur actuelle et sa part. Les lignes représentées viennent d'abord, par valeur actuelle décroissante, puis les lignes sans valeur actuelle (RG-120), puis les lignes masquées (RG-121) ; à égalité et dans ces deux derniers groupes, par nom d'instrument puis code ISIN.

#### Scenario: Ordre de la répartition
- **WHEN** LVMH a une part de 70,0 %, NVIDIA Corp. une part de 30,0 % et la ligne détenue Air Liquide est masquée
- **THEN** la répartition affiche LVMH, NVIDIA Corp., puis Air Liquide

### Requirement: RG-118 Valeur représentée
Au-dessus du camembert, la page SHALL afficher « Valeur représentée : <montant> », somme en euros des valeurs actuelles des lignes représentées, sans les lignes masquées ni les lignes sans valeur actuelle.

#### Scenario: Une ligne masquée
- **WHEN** LVMH vaut 1 400,00 €, NVIDIA Corp. 600,00 € et Air Liquide, masquée, 2 000,00 €
- **THEN** « Valeur représentée : 2 000,00 € » est affiché

### Requirement: RG-119 Date des cours du portefeuille actuel
Sous le titre « Portefeuille actuel », la page SHALL afficher la date des derniers cours comme la liste des lignes (RG-63), et une ligne dont le cours est plus ancien porte sous sa valeur actuelle la mention « Cours du <date> » (RG-64), qu'elle soit masquée ou non.

#### Scenario: Un cours non actualisé
- **WHEN** le cours de LVMH date du 01/12/2026 et celui de NVIDIA Corp. du 28/11/2026
- **THEN** « Derniers cours : 01/12/2026 » est affiché sous le titre et « Cours du 28/11/2026 » sous la valeur actuelle de NVIDIA Corp.

### Requirement: RG-120 Ligne détenue sans valeur actuelle
Une ligne détenue sans valeur actuelle (RG-11) SHALL ne pas être représentée dans le camembert. Dans la répartition, elle affiche « — » en valeur et en part, sans bouton « Masquer », avec la mention « Non représentée : division d'actions à renseigner. » si une division d'actions attend son ratio, « Non représentée : aucun cours connu. » sinon.

#### Scenario: Ligne sans cours
- **WHEN** aucun cours n'a jamais été récupéré pour la ligne détenue Air Liquide
- **THEN** Air Liquide n'a pas de portion, et la répartition affiche « — » et « Non représentée : aucun cours connu. » pour cette ligne

### Requirement: RG-121 Masquer une ligne
Chaque ligne représentée SHALL avoir dans la répartition un bouton « Masquer ». Un clic retire aussitôt sa portion du camembert, sans rechargement ni confirmation, et les parts et la valeur représentée sont recalculées sur les lignes restantes. La ligne reste dans la répartition, estompée, avec sa valeur actuelle, sans part, et un bouton « Afficher ».

#### Scenario: Masquer la plus grosse ligne
- **WHEN** LVMH vaut 1 400,00 €, NVIDIA Corp. 600,00 € et Air Liquide 2 000,00 €, et l'utilisateur clique sur « Masquer » pour Air Liquide
- **THEN** le camembert n'a plus que LVMH à « 70,0 % » et NVIDIA Corp. à « 30,0 % », et « Valeur représentée : 2 000,00 € » est affiché

### Requirement: RG-122 Afficher une ligne masquée
Un clic sur « Afficher » pour une ligne masquée SHALL la remettre aussitôt dans le camembert si elle a une valeur actuelle, sans rechargement ni confirmation, et recalculer les parts et la valeur représentée. Son bouton redevient « Masquer ».

#### Scenario: Réafficher une ligne
- **WHEN** Air Liquide, de valeur actuelle 2 000,00 €, est masquée, LVMH vaut 1 400,00 €, NVIDIA Corp. 600,00 € et l'utilisateur clique sur « Afficher » pour Air Liquide
- **THEN** le camembert affiche Air Liquide à « 50,0 % », LVMH à « 35,0 % » et NVIDIA Corp. à « 15,0 % »

### Requirement: RG-123 Masquage retenu
Le masquage d'une ligne SHALL être retenu par le navigateur d'une visite à l'autre, jusqu'au clic sur « Afficher », et s'appliquer dès l'affichage de la page, sans montrer d'abord la ligne dans le camembert. Chaque navigateur garde ses propres lignes masquées ; l'application n'en enregistre aucune. Une ligne est reconnue par son code ISIN : soldée puis de nouveau détenue, ou supprimée puis réimportée, elle reste masquée.

#### Scenario: Visite suivante
- **WHEN** l'utilisateur masque Air Liquide, ferme le navigateur puis rouvre la page « Portefeuille actuel » le lendemain
- **THEN** Air Liquide est affichée masquée et n'a pas de portion dans le camembert

#### Scenario: Autre appareil
- **WHEN** l'utilisateur a masqué Air Liquide sur son ordinateur puis ouvre la page « Portefeuille actuel » sur son téléphone
- **THEN** Air Liquide est représentée dans le camembert du téléphone

### Requirement: RG-124 Masquage limité au portefeuille actuel
Le masquage d'une ligne SHALL n'avoir d'effet que sur la page « Portefeuille actuel » : la liste des lignes, le panneau d'une ligne, les chiffres clés et tous les calculs restent inchangés.

#### Scenario: Chiffres clés après un masquage
- **WHEN** l'utilisateur masque Air Liquide puis ouvre la liste des lignes
- **THEN** Air Liquide figure dans la liste et le chiffre clé « Valeur actuelle » inclut sa valeur actuelle

### Requirement: RG-125 Aucune ligne détenue
Sans ligne, la page SHALL afficher seulement « Aucune ligne. Importez un export de votre courtier. » ; avec des lignes toutes soldées, seulement « Aucune ligne détenue. ». Dans les deux cas, ni camembert, ni répartition, ni date des cours ne sont affichés.

#### Scenario: Lignes toutes soldées
- **WHEN** toutes les lignes ont le statut « Soldée » et l'utilisateur ouvre la page « Portefeuille actuel »
- **THEN** seul le message « Aucune ligne détenue. » est affiché sous le titre

### Requirement: RG-126 Aucune ligne représentée
Lorsqu'il existe une ligne détenue mais aucune ligne représentée, le camembert SHALL être remplacé par « Toutes les lignes sont masquées. Affichez-en une pour voir la répartition. » si au moins une ligne est masquée, par « Aucune ligne détenue n'a de valeur actuelle. » sinon. Si les lignes représentées valent ensemble 0,00 €, il est remplacé par « Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée. » et leurs parts affichent « — ». La répartition reste affichée.

#### Scenario: Masquer la dernière ligne représentée
- **WHEN** LVMH est la seule ligne représentée et l'utilisateur clique sur « Masquer » pour LVMH
- **THEN** le message « Toutes les lignes sont masquées. Affichez-en une pour voir la répartition. » remplace le camembert et la répartition affiche LVMH avec le bouton « Afficher »

### Requirement: RG-127 Camembert indisponible
Si le navigateur ne peut pas dessiner le camembert, la page SHALL afficher à sa place « Le camembert ne peut pas s'afficher. Les parts restent indiquées dans la répartition. » ; la répartition, la valeur représentée et les boutons « Masquer » et « Afficher » restent utilisables.

#### Scenario: Dessin impossible
- **WHEN** le dessin du camembert échoue à l'ouverture de la page avec LVMH à 70,0 % et NVIDIA Corp. à 30,0 %
- **THEN** le message « Le camembert ne peut pas s'afficher. Les parts restent indiquées dans la répartition. » est affiché et la répartition indique « 70,0 % » et « 30,0 % »

### Requirement: RG-128 Page sans JavaScript
Si JavaScript est désactivé, la page SHALL afficher le message de RG-127 à la place du camembert et la répartition sans boutons « Masquer » ni « Afficher », sans tenir compte des lignes masquées : toutes les lignes détenues ayant une valeur actuelle sont représentées et leurs parts calculées sur l'ensemble.

#### Scenario: JavaScript désactivé avec une ligne masquée
- **WHEN** Air Liquide a été masquée, puis l'utilisateur ouvre la page avec JavaScript désactivé
- **THEN** le message « Le camembert ne peut pas s'afficher. Les parts restent indiquées dans la répartition. » est affiché et Air Liquide figure dans la répartition avec sa part, sans bouton

### Requirement: RG-129 Infobulle d'une portion
Au survol d'une portion du camembert, ou lorsque l'utilisateur la touche sur un écran tactile, une infobulle SHALL afficher « <nom de l'instrument> : <valeur actuelle> · <part> ». Elle disparaît quand le pointeur quitte la portion ou au toucher d'un autre endroit.

#### Scenario: Survol de la portion LVMH
- **WHEN** LVMH vaut 1 400,00 € pour une part de 70,0 % et l'utilisateur survole sa portion
- **THEN** l'infobulle « LVMH : 1 400,00 € · 70,0 % » est affichée
