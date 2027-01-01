# Spec Delta

## MODIFIED Requirements

### Requirement: RG-08 Liste des lignes
L'application SHALL afficher toutes les lignes (ordre : RG-26), ou celles de la période choisie (RG-290), avec les colonnes « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée » et « Écart avec le CW8 ». Sous le nom : « <code ISIN> · <symbole> », ou l'ISIN seul. Sans ligne, seul le message « Aucune ligne. Importez un export de votre courtier. » remplace les chiffres clés (RG-61) et le tableau.

#### Scenario: Aucune opération importée
- **WHEN** l'utilisateur ouvre la liste des lignes sans avoir rien importé
- **THEN** le message « Aucune ligne. Importez un export de votre courtier. » et le bouton « Importer » sont affichés

#### Scenario: Colonnes d'une ligne
- **WHEN** l'utilisateur ouvre la liste des lignes contenant la ligne Sanofi, de symbole « SAN:xpar »
- **THEN** les neuf colonnes sont affichées dans l'ordre, sans « Quantité détenue » ni « Total perçu », et « FR0000120578 · SAN:xpar » est affiché sous « Sanofi »

### Requirement: RG-61 Chiffres clés du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau sept chiffres clés, dans cet ordre : « Total investi », « Total perçu » (RG-27), « Argent net engagé » (RG-244), « Valeur actuelle » (RG-27), « Gain total » (RG-60), « Performance annualisée » (RG-15, RG-19) et « CW8 à flux identiques » (RG-105, RG-108). Sur une période choisie, un huitième, « Rendement de la période » (RG-287), suit le gain.

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les sept chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

#### Scenario: Période choisie
- **WHEN** l'utilisateur clique sur le raccourci « 1 an »
- **THEN** huit chiffres clés sont affichés, « Rendement de la période » entre « Gain de la période » et « Performance annualisée »

### Requirement: RG-64 Signalement d'un cours plus ancien
Dans la liste, une ligne détenue dont le dernier cours est antérieur à la date affichée sous le titre (RG-63) SHALL porter, sous sa valeur actuelle, la mention « Cours du <date> », où <date> est celle de son cours. Les autres lignes n'ont pas de mention. Sur une période qui finit avant aujourd'hui, les cours comparés sont ceux retenus à la date de fin (RG-282) pour les lignes détenues ce jour-là.

#### Scenario: Un cours non actualisé
- **WHEN** « Derniers cours : 01/12/2026 » est affiché sous le titre et le dernier cours de NVIDIA Corp., détenue, date du 28/11/2026
- **THEN** la mention « Cours du 28/11/2026 » est affichée sous la valeur actuelle de NVIDIA Corp.

### Requirement: RG-74 Nombre de lignes affichées
Pendant une recherche qui trouve au moins une ligne, l'application SHALL afficher sous le champ « <n> ligne sur <total> » ou « <n> lignes sur <total> », <n> étant le nombre de lignes affichées et <total> le nombre de toutes les lignes, sans celles que masque la période choisie (RG-290).

#### Scenario: Deux lignes trouvées
- **WHEN** le portefeuille compte 4 lignes et la recherche en trouve 2
- **THEN** « 2 lignes sur 4 » est affiché sous le champ

### Requirement: RG-76 Chiffres clés et message indépendants de la recherche
Les chiffres clés (RG-61), la date des derniers cours (RG-63), les mentions « Cours du <date> » (RG-64) et le message des lignes à corriger (RG-245) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours. Seule une période choisie écarte des lignes des chiffres clés (RG-288).

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les sept chiffres clés affichent les mêmes valeurs qu'avant la recherche

#### Scenario: Message pendant une recherche
- **WHEN** la ligne Alpha a un événement de titres en attente, l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée dans le tableau
- **THEN** le message des lignes à corriger présente toujours Alpha

### Requirement: RG-77 Tri et recherche conservés
Le tri par colonne, son sens, la recherche et la période (RG-298) SHALL être conservés au rechargement de la liste, au retour par la page précédente du navigateur et après « Importer » ou « Actualiser les cours ». Le lien « Lignes » du menu affiche la liste dans l'ordre par défaut, sans recherche, « Depuis le début » (RG-277).

#### Scenario: Actualisation pendant une recherche
- **WHEN** la liste est triée par « Gain », la recherche « lvmh » est active et l'utilisateur clique sur « Actualiser les cours »
- **THEN** le message « Cours actualisés : <n> sur <total>. » de RG-16 est affiché, la liste reste triée par « Gain » et seule la ligne LVMH est affichée

#### Scenario: Retour par le menu
- **WHEN** la recherche « lvmh » est active, l'utilisateur ouvre puis ferme le panneau de LVMH et clique sur « Lignes » dans le menu
- **THEN** toutes les lignes sont affichées dans l'ordre par défaut et le champ « Rechercher une ligne » est vide

### Requirement: RG-86 Dernier cours d'une ligne détenue
Le chiffre clé « Dernier cours » SHALL afficher le dernier cours récupéré en ligne, en euros avec 2 décimales, suivi de sa date ; pour une action cotée dans une autre devise que l'euro, il est suivi de « <cours en devise> <devise> · <date> ». Sans cours connu, il affiche « — », sans date. Sur une période qui finit avant aujourd'hui, c'est le cours retenu à la date de fin (RG-282), avec la date de ce cours.

#### Scenario: Action cotée en dollars
- **WHEN** le dernier cours de NVIDIA Corp. est de 180,00 USD le 01/12/2026, soit 162,00 €
- **THEN** le chiffre clé « Dernier cours » affiche « 162,00 € », suivi de « 180,00 USD · 01/12/2026 »

#### Scenario: Action cotée en euros
- **WHEN** le dernier cours de LVMH est de 700,00 € le 01/12/2026
- **THEN** le chiffre clé « Dernier cours » affiche « 700,00 € », suivi de « 01/12/2026 »

### Requirement: RG-111 Colonne « Durée de détention »
La colonne « Durée de détention » SHALL afficher la durée totale des périodes de détention de la ligne, calculée et présentée comme dans le panneau (RG-87, RG-88) ou limitée à la période choisie (RG-292), suivie en dessous de « <n> périodes » si la ligne en a au moins deux. La case est vide sans période et affiche « — » si une division d'actions n'a pas de ratio (RG-89). Le tri par cette colonne suit la durée affichée.

#### Scenario: Deux périodes
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un achat le 01/06/2026, et nous sommes le 05/12/2026
- **THEN** sa colonne « Durée de détention » affiche « 3 ans et 8 mois » suivi de « 2 périodes »

#### Scenario: Une seule période
- **WHEN** la ligne LVMH a été achetée le 01/06/2026, n'a jamais été vendue et nous sommes le 05/12/2026
- **THEN** sa colonne « Durée de détention » affiche « 6 mois », sans nombre de périodes

### Requirement: RG-112 Colonne « Écart avec le CW8 »
La colonne « Écart avec le CW8 » SHALL afficher l'écart de la ligne avec le CW8 (RG-103) sous la forme « <écart> pts », signé et coloré comme dans le panneau ; sur une période choisie, c'est l'écart entre les rendements de la période (RG-289). Elle affiche « — », sans couleur, lorsque la comparaison de la ligne au CW8 n'est pas calculable (RG-104) ou, sur une période choisie, lorsque la mention de RG-289 est absente.

#### Scenario: Ligne plus performante que le CW8
- **WHEN** la ligne Alpha a une performance annualisée de 12,50 % et une performance CW8 à flux identiques de 8,00 %
- **THEN** sa colonne « Écart avec le CW8 » affiche « +4,5 pts » en vert

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue et aucun cours n'a jamais pu être récupéré pour elle
- **THEN** sa colonne « Écart avec le CW8 » affiche « — »

#### Scenario: Période d'un mois
- **WHEN** sur la période choisie, la ligne Alpha a un rendement de 3,00 % et le CW8 de 2,00 %
- **THEN** sa colonne « Écart avec le CW8 » affiche « +1,0 pts » en vert

### Requirement: RG-248 Accès à une ligne à corriger
Dans le message de RG-245, le nom de chaque instrument SHALL ouvrir le panneau de la ligne, comme dans le tableau (RG-79, RG-82). Par exception à RG-80, à la fermeture du panneau, la sélection clavier revient sur ce nom dans le message, déplié si besoin (RG-250), ou, si la ligne n'y figure plus, sur son nom dans le tableau ; si la recherche ou la période (RG-290) masque la ligne, sur le champ « Rechercher une ligne ».

#### Scenario: Ouvrir une ligne masquée par la recherche
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur « Alpha » dans le message
- **THEN** le panneau d'Alpha s'affiche par-dessus la liste, qui reste filtrée sur Sanofi
