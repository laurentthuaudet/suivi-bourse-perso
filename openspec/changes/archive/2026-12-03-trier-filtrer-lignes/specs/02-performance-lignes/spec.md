## MODIFIED Requirements

### Requirement: RG-26 Tri de la liste des lignes
À l'ouverture de la liste, et tant qu'aucun tri par colonne (RG-69) n'est choisi, les lignes détenues SHALL être affichées avant les lignes soldées. Dans chacun de ces deux groupes, elles sont triées par performance annualisée décroissante, les lignes à « — » en fin de groupe ; à performance égale, et entre lignes à « — », par nom d'instrument dans l'ordre alphabétique. C'est l'ordre par défaut.

#### Scenario: Deux lignes sans performance
- **WHEN** les lignes détenues « NVIDIA Corp. » et « LVMH Moët Hennessy Louis Vuitton SE » affichent toutes deux « — »
- **THEN** elles sont à la fin des lignes détenues, « LVMH Moët Hennessy Louis Vuitton SE » avant « NVIDIA Corp. »

#### Scenario: Ligne soldée plus performante
- **WHEN** la ligne soldée Sanofi a une performance de 20,00 % et la ligne détenue LVMH une performance de -5,00 %
- **THEN** LVMH est affichée avant Sanofi

## ADDED Requirements

### Requirement: RG-69 Tri par colonne
Chaque en-tête de colonne de la liste des lignes SHALL trier toutes les lignes, détenues et soldées mêlées, selon cette colonne : au premier clic, « Instrument » par nom dans l'ordre alphabétique, les autres colonnes de la plus grande valeur à la plus petite ; un nouveau clic sur la même colonne inverse le sens.

#### Scenario: Tri par gain
- **WHEN** la ligne soldée Sanofi a un gain de +397,30 €, la ligne détenue LVMH un gain de -506,50 € et l'utilisateur clique sur l'en-tête « Gain »
- **THEN** Sanofi est affichée avant LVMH

#### Scenario: Inversion du sens
- **WHEN** la liste est triée par « Gain » et l'utilisateur clique de nouveau sur « Gain »
- **THEN** les lignes sont affichées du plus petit gain au plus grand

### Requirement: RG-70 Valeurs absentes et égalités dans un tri par colonne
Dans un tri par colonne, les lignes affichant « — » SHALL être placées après celles qui ont une valeur, puis les lignes dont la case est vide, quel que soit le sens du tri. Les lignes de même valeur affichée, comme les lignes à « — » ou à case vide entre elles, sont départagées par nom d'instrument, puis par code ISIN, dans l'ordre alphabétique.

#### Scenario: Performance absente en tri croissant
- **WHEN** la ligne NVIDIA Corp. affiche « — » en performance annualisée et l'utilisateur trie cette colonne de la plus petite valeur à la plus grande
- **THEN** NVIDIA Corp. est affichée en dernier

### Requirement: RG-71 Retour à l'ordre par défaut
Pendant un tri par colonne, un bouton « Rétablir l'ordre par défaut » SHALL être affiché ; il remet les lignes dans l'ordre par défaut (RG-26) et disparaît, la sélection clavier passant sur l'en-tête « Instrument ». Il n'est pas affiché dans l'ordre par défaut.

#### Scenario: Rétablir l'ordre
- **WHEN** la liste est triée par « Total investi » et l'utilisateur clique sur « Rétablir l'ordre par défaut »
- **THEN** les lignes détenues sont affichées avant les lignes soldées, par performance annualisée décroissante, et la sélection clavier est sur l'en-tête « Instrument »

### Requirement: RG-72 Signalement du tri
L'en-tête de la colonne triée SHALL indiquer le sens du tri par une flèche, et ce sens est annoncé par les lecteurs d'écran. Chaque en-tête triable est atteint au clavier et trie avec la touche Entrée ou Espace.

#### Scenario: Tri au clavier
- **WHEN** l'utilisateur atteint l'en-tête « Valeur actuelle » avec la touche Tab et appuie sur Entrée
- **THEN** les lignes sont triées par valeur actuelle décroissante et l'en-tête « Valeur actuelle » porte la flèche du sens décroissant

### Requirement: RG-73 Recherche par nom ou code ISIN
Au-dessus du tableau, le champ « Rechercher une ligne » SHALL n'afficher que les lignes dont le nom d'instrument ou le code ISIN contient chacun des mots saisis, sans distinction de casse ni d'accents, dans l'ordre en cours. Le filtre s'applique dès la saisie ; un champ vide affiche toutes les lignes.

#### Scenario: Recherche sans accent
- **WHEN** l'utilisateur saisit « moet » dans le champ « Rechercher une ligne »
- **THEN** seule la ligne « LVMH Moët Hennessy Louis Vuitton SE » est affichée

#### Scenario: Recherche par partie de code ISIN
- **WHEN** l'utilisateur saisit « 120578 », partie du code ISIN FR0000120578 de Sanofi
- **THEN** seule la ligne Sanofi est affichée

### Requirement: RG-74 Nombre de lignes affichées
Pendant une recherche qui trouve au moins une ligne, l'application SHALL afficher sous le champ « <n> ligne sur <total> » ou « <n> lignes sur <total> », <n> étant le nombre de lignes affichées et <total> le nombre de toutes les lignes.

#### Scenario: Deux lignes trouvées
- **WHEN** le portefeuille compte 4 lignes et la recherche en trouve 2
- **THEN** « 2 lignes sur 4 » est affiché sous le champ

### Requirement: RG-75 Aucune ligne trouvée et effacement de la recherche
Quand la recherche ne trouve aucune ligne, le tableau SHALL être remplacé par le message « Aucune ligne ne correspond à votre recherche. » Dès que le champ contient du texte, un bouton « Effacer la recherche » vide le champ et affiche de nouveau toutes les lignes, dans l'ordre en cours.

#### Scenario: Recherche sans résultat
- **WHEN** l'utilisateur saisit « airbus » et aucune ligne ne correspond
- **THEN** le message « Aucune ligne ne correspond à votre recherche. » remplace le tableau et le bouton « Effacer la recherche » est affiché

#### Scenario: Effacer la recherche
- **WHEN** la recherche « moet » est active et l'utilisateur clique sur « Effacer la recherche »
- **THEN** le champ est vide et toutes les lignes sont affichées

### Requirement: RG-76 Chiffres clés indépendants de la recherche
Les cinq chiffres clés (RG-61), la date des derniers cours (RG-63) et les mentions « Cours du <date> » (RG-64) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours.

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les cinq chiffres clés affichent les mêmes valeurs qu'avant la recherche

### Requirement: RG-77 Tri et recherche conservés
Le tri par colonne, son sens et la recherche SHALL être conservés au rechargement de la liste, au retour par la page précédente du navigateur et après « Importer » ou « Actualiser les cours ». Le lien « Lignes » du menu affiche la liste dans l'ordre par défaut, sans recherche.

#### Scenario: Actualisation pendant une recherche
- **WHEN** la liste est triée par « Gain », la recherche « lvmh » est active et l'utilisateur clique sur « Actualiser les cours »
- **THEN** le message « Cours actualisés : <n> sur <total>. » de RG-16 est affiché, la liste reste triée par « Gain » et seule la ligne LVMH est affichée

#### Scenario: Retour par le menu
- **WHEN** la recherche « lvmh » est active, l'utilisateur ouvre l'historique de LVMH puis clique sur « Lignes » dans le menu
- **THEN** toutes les lignes sont affichées dans l'ordre par défaut et le champ « Rechercher une ligne » est vide

### Requirement: RG-78 Message d'une action pendant le tri et la recherche
Le message affiché après « Importer » ou « Actualiser les cours », avertissements compris, SHALL rester affiché pendant que l'utilisateur recherche, trie, efface la recherche ou rétablit l'ordre par défaut. Il disparaît au rechargement de la page ou quand l'utilisateur quitte la liste.

#### Scenario: Recherche après une actualisation
- **WHEN** « Actualiser les cours » a affiché « Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé. » et l'utilisateur saisit « nv » dans le champ « Rechercher une ligne »
- **THEN** ce message reste affiché, à la même place, pendant que la liste est filtrée
