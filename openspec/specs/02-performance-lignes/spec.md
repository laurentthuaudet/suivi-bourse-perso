# 02-performance-lignes Specification

## Purpose

Donner une vision globale de la performance annualisée (XIRR) de chaque ligne du portefeuille et l'historique de ses flux d'argent.

## Requirements

### Requirement: RG-08 Liste des lignes
L'application SHALL afficher toutes les lignes (ordre : RG-26), ou celles de la période choisie (RG-290), avec les colonnes « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée » et « Écart avec le CW8 ». Sous le nom : « <code ISIN> · <symbole> », ou l'ISIN seul. Sans ligne, seul le message « Aucune ligne. Importez un export de votre courtier. » remplace les chiffres clés (RG-61) et le tableau.

#### Scenario: Aucune opération importée
- **WHEN** l'utilisateur ouvre la liste des lignes sans avoir rien importé
- **THEN** le message « Aucune ligne. Importez un export de votre courtier. » et le bouton « Importer » sont affichés

#### Scenario: Colonnes d'une ligne
- **WHEN** l'utilisateur ouvre la liste des lignes contenant la ligne Sanofi, de symbole « SAN:xpar »
- **THEN** les neuf colonnes sont affichées dans l'ordre, sans « Quantité détenue » ni « Total perçu », et « FR0000120578 · SAN:xpar » est affiché sous « Sanofi »

### Requirement: RG-09 Quantité détenue
La quantité détenue d'une ligne SHALL être la somme des quantités achetées et reçues par transfert entrant, moins les quantités vendues ; chaque division d'actions multiplie la quantité détenue à sa date par le ratio saisi ; les opérations du jour même de la division ne sont pas multipliées. Les effets saisis (RG-225), anciens titres (RG-229) et actions reçues (RG-255, RG-267) comptent aussi. Tant qu'un ratio manque, la division est ignorée et la quantité suivie de « (division à renseigner) ».

#### Scenario: Division d'actions renseignée
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont l'utilisateur a saisi le ratio 10
- **THEN** la quantité détenue affichée est 50

#### Scenario: Division sans ratio
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont le ratio n'est pas saisi
- **THEN** la quantité détenue affichée est « 5 (division à renseigner) »

### Requirement: RG-10 Statut d'une ligne
Une ligne SHALL avoir le statut « Détenue » si sa quantité détenue est strictement positive, « Soldée » sinon.

#### Scenario: Ligne entièrement vendue
- **WHEN** les 30 actions Sanofi reçues par transfert ont toutes été vendues
- **THEN** la ligne Sanofi a le statut « Soldée »

### Requirement: RG-11 Valeur actuelle d'une ligne détenue
La valeur actuelle d'une ligne détenue SHALL être sa quantité détenue multipliée par le dernier cours récupéré en ligne pour cette action, en euros. Elle est datée du jour de ce cours ou, si ce jour est antérieur au dernier flux de la ligne, de la date de ce dernier flux. Une ligne détenue sans aucun cours récupéré, ou ayant une division d'actions sans ratio, n'a pas de valeur actuelle : « — » est affiché. Pour une ligne soldée, la case est vide.

#### Scenario: Valorisation au dernier cours récupéré
- **WHEN** la ligne LVMH détient 2 actions et le dernier cours récupéré est de 700,00 € le 01/12/2026
- **THEN** sa valeur actuelle est de 1 400,00 €, datée du 01/12/2026

#### Scenario: Cours antérieur au dernier achat
- **WHEN** le dernier cours récupéré date du 30/11/2026 et la ligne a un achat le 01/12/2026
- **THEN** la valeur actuelle est datée du 01/12/2026 et le dernier cours affiché dans le panneau de la ligne (RG-86) est daté du 30/11/2026

### Requirement: RG-12 Performance annualisée d'une ligne
La performance annualisée d'une ligne SHALL être le XIRR (taux de rendement interne sur flux datés, année de 365 jours) de tous ses flux, plus, pour une ligne détenue, sa valeur actuelle comme flux positif à la date de cette valeur actuelle. Elle est affichée en pourcentage avec 2 décimales.

#### Scenario: Ligne soldée sur un an
- **WHEN** une ligne a un flux de -1 000,00 € le 01/01/2025 et un flux de 1 100,00 € le 01/01/2026
- **THEN** sa performance annualisée affichée est « 10,00 % »

### Requirement: RG-13 Performance non calculable
L'application SHALL afficher « — » comme performance annualisée lorsqu'une ligne détenue n'a pas de valeur actuelle, qu'une division d'actions n'a pas de ratio, que tous les flux sont de même signe, ou que le calcul n'a pas de solution.

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue et aucun cours n'a jamais pu être récupéré pour elle
- **THEN** sa performance annualisée affichée est « — »

### Requirement: RG-14 Opérations importées d'une ligne
Le panneau d'une ligne SHALL afficher, sous le titre « Opérations importées », toutes les opérations et opérations sur titres de la ligne, exclues comprises, triées par date croissante, avec les colonnes « Date », « Opération », « Quantité », « Cours », dans la devise indiquée par le fichier, « Montant », en euros, et « Calcul » (RG-93, RG-96). La valeur actuelle n'y figure pas : elle est dans les flux retenus pour le calcul (RG-90).

#### Scenario: Historique d'une ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi
- **THEN** il voit sous « Opérations importées », dans l'ordre, le transfert entrant du 05/01/2021, le dividende du 10/05/2022 et la vente du 01/03/2024

#### Scenario: Ligne détenue
- **WHEN** l'utilisateur ouvre le panneau de la ligne LVMH, détenue et valorisée
- **THEN** les opérations importées ne contiennent pas de ligne « Valeur actuelle »

### Requirement: RG-15 Performance globale du portefeuille
Le chiffre clé « Performance annualisée » SHALL être le XIRR de tous les flux de toutes les lignes plus la valeur actuelle des lignes détenues ; il affiche « — » si une ligne détenue n'a pas de valeur actuelle, si une ligne, détenue ou soldée, a une division d'actions sans ratio, si tous les flux sont de même signe ou si le calcul n'a pas de solution.

#### Scenario: Ligne détenue non valorisée
- **WHEN** au moins une ligne détenue n'a pas de valeur actuelle
- **THEN** le chiffre clé « Performance annualisée » affiche « — »

#### Scenario: Ligne détenue avec division sans ratio
- **WHEN** la ligne NVIDIA Corp. est détenue et le ratio de sa division d'actions n'est pas saisi
- **THEN** le chiffre clé « Performance annualisée » affiche « — »

### Requirement: RG-19 Mention « moins d'un an »
La performance annualisée d'une ligne, ou du portefeuille, SHALL être accompagnée de la mention « moins d'un an » lorsqu'elle est calculable et que son premier flux date de moins de 365 jours avant la date de son dernier flux ou, si elle est valorisée, avant la date de sa valeur actuelle.

#### Scenario: Ligne achetée récemment
- **WHEN** la ligne LVMH a été achetée le 01/06/2026 et son cours date du 01/12/2026
- **THEN** sa performance annualisée est affichée sans opacité réduite, avec la mention « moins d'un an »

### Requirement: RG-23 Totaux d'une ligne
Pour chaque ligne, « Total investi » SHALL être la somme des montants des achats et des transferts entrants, frais inclus, affichée en positif ; « Total perçu » SHALL être la somme des montants signés des ventes, des événements en argent (RG-215) et des événements de titres (RG-217) ; un montant négatif le diminue.

#### Scenario: Totaux de la ligne Sanofi
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €
- **THEN** son « Total investi » est 2 400,00 € et son « Total perçu » est 2 797,30 €

### Requirement: RG-24 Saisie du ratio d'une division d'actions
Pour chaque division d'actions d'une ligne, l'utilisateur SHALL pouvoir saisir, modifier ou effacer le ratio dans le champ « Nombre d'actions obtenues pour 1 action », puis cliquer sur « Enregistrer » ; le message « Ratio de division enregistré. » est alors affiché. Tout nombre strictement positif est accepté, décimal ou inférieur à 1 compris ; sinon le message est « Le ratio doit être un nombre strictement positif. » Un ratio effacé redevient manquant.

#### Scenario: Ratio de regroupement
- **WHEN** l'utilisateur saisit 0,5 pour une division d'actions et clique sur « Enregistrer »
- **THEN** le message « Ratio de division enregistré. » est affiché et la quantité détenue avant la division est multipliée par 0,5

#### Scenario: Ratio nul
- **WHEN** l'utilisateur saisit 0 et clique sur « Enregistrer »
- **THEN** le message « Le ratio doit être un nombre strictement positif. » est affiché et le ratio précédent est conservé

### Requirement: RG-25 Libellés et cases des opérations importées
Dans les opérations importées, la colonne « Opération » SHALL afficher « Achat », « Vente », « Transfert entrant », « Dividende », « Division d'actions (ratio <r>) », « Division d'actions (ratio à renseigner) » ou un libellé de RG-221. La quantité d'une vente est affichée négative (ex. -30). Pour un dividende, la quantité et le cours sont vides ; pour une division, la quantité, le cours et le montant sont vides. Les montants sont signés et colorés comme dans les flux retenus (RG-90).

#### Scenario: Division renseignée dans l'historique
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp. dont la division a le ratio 10
- **THEN** la division apparaît dans les opérations importées avec « Division d'actions (ratio 10) », sans quantité, cours ni montant

### Requirement: RG-26 Tri de la liste des lignes
À l'ouverture de la liste, et tant qu'aucun tri par colonne (RG-69) n'est choisi, les lignes détenues SHALL être affichées avant les lignes soldées. Dans chacun de ces deux groupes, elles sont triées par performance annualisée décroissante, les lignes à « — » en fin de groupe ; à performance égale, et entre lignes à « — », par nom d'instrument dans l'ordre alphabétique. C'est l'ordre par défaut.

#### Scenario: Deux lignes sans performance
- **WHEN** les lignes détenues « NVIDIA Corp. » et « LVMH Moët Hennessy Louis Vuitton SE » affichent toutes deux « — »
- **THEN** elles sont à la fin des lignes détenues, « LVMH Moët Hennessy Louis Vuitton SE » avant « NVIDIA Corp. »

#### Scenario: Ligne soldée plus performante
- **WHEN** la ligne soldée Sanofi a une performance de 20,00 % et la ligne détenue LVMH une performance de -5,00 %
- **THEN** LVMH est affichée avant Sanofi

### Requirement: RG-27 Totaux du portefeuille
Les chiffres clés « Total investi » et « Total perçu » SHALL être la somme de ces colonnes pour toutes les lignes, et « Valeur actuelle » la somme des valeurs actuelles des lignes détenues, soit « 0,00 € » sans ligne détenue. « Valeur actuelle » affiche « — » si une ligne détenue n'en a pas ou si une ligne, détenue ou soldée, a une division d'actions sans ratio.

#### Scenario: Toutes les lignes soldées
- **WHEN** toutes les lignes ont le statut « Soldée », sans division d'actions à renseigner
- **THEN** le chiffre clé « Valeur actuelle » affiche « 0,00 € » et « Total investi » et « Total perçu » sont affichés

#### Scenario: Ligne détenue sans cours
- **WHEN** aucun cours n'a jamais été récupéré pour une ligne détenue
- **THEN** le chiffre clé « Valeur actuelle » affiche « — » et « Total investi » et « Total perçu » sont affichés

### Requirement: RG-28 En-tête du panneau d'une ligne
Le panneau d'une ligne SHALL afficher en tête le nom de l'instrument, puis « <code ISIN> · <symbole> », ou le code ISIN seul si la ligne n'a pas de symbole, puis « <statut> · Quantité détenue : <quantité> », présentés selon RG-09 et RG-10, et le bouton « Fermer » (RG-80).

#### Scenario: Résumé d'une ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, de symbole « SAN:xpar »
- **THEN** il voit en tête « Sanofi », « FR0000120578 · SAN:xpar » et « Soldée · Quantité détenue : 0 »

#### Scenario: Dernier cours d'une ligne détenue
- **WHEN** la ligne LVMH est détenue et son dernier cours récupéré est de 700,00 € le 01/12/2026
- **THEN** l'en-tête du panneau n'affiche pas de dernier cours : il figure dans les chiffres clés (RG-86), « 700,00 € » suivi de « 01/12/2026 »

### Requirement: RG-37 Ligne supprimée
Si l'utilisateur ouvre le panneau d'une ligne qui n'existe plus, ou y enregistre ou modifie quoi que ce soit, l'application SHALL afficher la liste des lignes, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », sans rien enregistrer.

#### Scenario: Historique resté ouvert
- **WHEN** le panneau de la ligne Sanofi est resté ouvert, la ligne a été supprimée avec son import et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

### Requirement: RG-38 Division d'actions supprimée
Si l'utilisateur enregistre le ratio d'une division d'actions qui n'existe plus sur une ligne conservée, l'application SHALL afficher le panneau de la ligne avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »

#### Scenario: Ratio saisi après la suppression de l'import
- **WHEN** l'import de la division de NVIDIA Corp. a été supprimé, la ligne est conservée et l'utilisateur enregistre le ratio 10 depuis un panneau resté ouvert
- **THEN** le panneau de NVIDIA Corp. est affiché avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »

### Requirement: RG-47 Ratio saisi dans une boîte de dialogue
Dans les opérations importées, chaque division d'actions SHALL avoir un bouton « Saisir le ratio » si son ratio manque, « Modifier le ratio » sinon. Il ouvre au-dessus du panneau une boîte de dialogue (RG-41) intitulée « Ratio de la division du <date> », avec le champ de RG-24, prérempli du ratio actuel, et le bouton « Enregistrer ». Une fois le ratio enregistré, le panneau à jour reste ouvert, avec le message de RG-24 en haut.

#### Scenario: Modifier un ratio
- **WHEN** la division du 10/06/2024 de NVIDIA Corp. a le ratio 10 et l'utilisateur clique sur « Modifier le ratio »
- **THEN** la boîte de dialogue « Ratio de la division du 10/06/2024 » s'affiche avec la valeur 10 dans le champ « Nombre d'actions obtenues pour 1 action »

#### Scenario: Ratio enregistré
- **WHEN** l'utilisateur saisit le ratio 10 de la division de NVIDIA Corp. et clique sur « Enregistrer »
- **THEN** la boîte de dialogue se ferme et le panneau de NVIDIA Corp., resté ouvert, affiche « Ratio de division enregistré. » et ses chiffres à jour

### Requirement: RG-59 Gain d'une ligne
Le « Gain » d'une ligne SHALL être son total perçu plus sa valeur actuelle moins son total investi (RG-23, RG-11), en euros avec 2 décimales. Pour une ligne soldée, la valeur actuelle compte pour 0. Le gain affiche « — » si une ligne détenue n'a pas de valeur actuelle ou si une ligne, détenue ou soldée, a une division d'actions sans ratio.

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH a un total investi de 1 200,00 €, un total perçu de 26,00 € et une valeur actuelle de 1 400,00 €
- **THEN** son gain affiché est « +226,00 € »

#### Scenario: Ligne soldée
- **WHEN** la ligne soldée Sanofi a un total investi de 2 400,00 € et un total perçu de 2 797,30 €
- **THEN** son gain affiché est « +397,30 € »

### Requirement: RG-60 Gain total
Le chiffre clé « Gain total » SHALL être la somme des gains de toutes les lignes, détenues et soldées ; il affiche « — » si le gain d'au moins une ligne est « — ».

#### Scenario: Gains de deux lignes
- **WHEN** les deux seules lignes ont un gain de 226,00 € et de -300,00 €
- **THEN** le chiffre clé « Gain total » affiche « -74,00 € »

#### Scenario: Une ligne sans gain
- **WHEN** le gain d'une ligne est « — »
- **THEN** le chiffre clé « Gain total » affiche « — »

### Requirement: RG-61 Chiffres clés du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau, dans un seul bloc, sept chiffres clés, dans cet ordre : « Valeur actuelle » (RG-27), « Gain total » (RG-60), « Performance annualisée » (RG-15, RG-19), « CW8 à flux identiques » (RG-105, RG-108), « Total investi », « Total perçu » (RG-27) et « Argent net engagé » (RG-244). Sur une période choisie, un huitième, « Rendement de la période » (RG-287), suit le gain.

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les sept chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

#### Scenario: Période choisie
- **WHEN** l'utilisateur clique sur le raccourci « 1 an »
- **THEN** huit chiffres clés sont affichés, « Rendement de la période » entre « Gain de la période » et « Performance annualisée »

### Requirement: RG-62 Signe et couleur des gains et des performances
Les gains et les performances annualisées, des lignes et du portefeuille, SHALL être affichés en vert s'ils sont positifs et en rouge s'ils sont négatifs ; un gain positif est précédé de « + ». Une valeur affichée nulle n'a ni signe ni couleur, et « — » n'a pas de couleur.

#### Scenario: Ligne en perte
- **WHEN** une ligne a un gain de -120,00 € et une performance annualisée de -8,50 %
- **THEN** « -120,00 € » et « -8,50 % » sont affichés en rouge

### Requirement: RG-63 Date des derniers cours
Sous le titre « Performance des lignes », l'application SHALL afficher « Derniers cours : <date> », où <date> est celle du cours le plus récent des lignes détenues. Si aucune ligne détenue n'a de cours, le texte est « Aucun cours connu. Actualisez les cours. » ; sans ligne détenue, rien n'est affiché.

#### Scenario: Cours de dates différentes
- **WHEN** les cours des lignes détenues LVMH et NVIDIA Corp. datent du 01/12/2026 et du 28/11/2026
- **THEN** « Derniers cours : 01/12/2026 » est affiché sous le titre

### Requirement: RG-64 Signalement d'un cours plus ancien
Dans la liste, une ligne détenue dont le dernier cours est antérieur à la date affichée sous le titre (RG-63) SHALL porter, sous sa valeur actuelle, la mention « Cours du <date> », où <date> est celle de son cours. Les autres lignes n'ont pas de mention. Sur une période qui finit avant aujourd'hui, les cours comparés sont ceux retenus à la date de fin (RG-282) pour les lignes détenues ce jour-là.

#### Scenario: Un cours non actualisé
- **WHEN** « Derniers cours : 01/12/2026 » est affiché sous le titre et le dernier cours de NVIDIA Corp., détenue, date du 28/11/2026
- **THEN** la mention « Cours du 28/11/2026 » est affichée sous la valeur actuelle de NVIDIA Corp.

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
Au-dessus du tableau, le champ « Rechercher une ligne » SHALL n'afficher que les lignes dont le nom d'instrument, le code ISIN et ceux de leurs anciens titres (RG-228), pris ensemble, contiennent chacun des mots saisis, sans distinction de casse ni d'accents, dans l'ordre en cours. Le filtre s'applique dès la saisie ; un champ vide affiche toutes les lignes.

#### Scenario: Recherche sans accent
- **WHEN** l'utilisateur saisit « moet » dans le champ « Rechercher une ligne »
- **THEN** seule la ligne « LVMH Moët Hennessy Louis Vuitton SE » est affichée

#### Scenario: Recherche par partie de code ISIN
- **WHEN** l'utilisateur saisit « 120578 », partie du code ISIN FR0000120578 de Sanofi
- **THEN** seule la ligne Sanofi est affichée

### Requirement: RG-74 Nombre de lignes affichées
Pendant une recherche qui trouve au moins une ligne, l'application SHALL afficher sous le champ « <n> ligne sur <total> » ou « <n> lignes sur <total> », <n> étant le nombre de lignes affichées et <total> le nombre de toutes les lignes, sans celles que masque la période choisie (RG-290).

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

### Requirement: RG-77 Tri et recherche conservés
Le tri par colonne, son sens, la recherche et la période (RG-298) SHALL être conservés au rechargement de la liste, au retour par la page précédente du navigateur et après « Importer » ou « Actualiser les cours ». Le lien « Lignes » du menu affiche la liste dans l'ordre par défaut, sans recherche, « Depuis le début » (RG-277).

#### Scenario: Actualisation pendant une recherche
- **WHEN** la liste est triée par « Gain », la recherche « lvmh » est active et l'utilisateur clique sur « Actualiser les cours »
- **THEN** le message « Cours actualisés : <n> sur <total>. » de RG-16 est affiché, la liste reste triée par « Gain » et seule la ligne LVMH est affichée

#### Scenario: Retour par le menu
- **WHEN** la recherche « lvmh » est active, l'utilisateur ouvre puis ferme le panneau de LVMH et clique sur « Lignes » dans le menu
- **THEN** toutes les lignes sont affichées dans l'ordre par défaut et le champ « Rechercher une ligne » est vide

### Requirement: RG-78 Message d'une action pendant le tri et la recherche
Le message affiché après « Importer » ou « Actualiser les cours », avertissements compris, SHALL rester affiché pendant que l'utilisateur recherche, trie, efface la recherche ou rétablit l'ordre par défaut. Il disparaît au rechargement de la page ou quand l'utilisateur quitte la liste.

#### Scenario: Recherche après une actualisation
- **WHEN** « Actualiser les cours » a affiché « Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé. » et l'utilisateur saisit « nv » dans le champ « Rechercher une ligne »
- **THEN** ce message reste affiché, à la même place, pendant que la liste est filtrée

### Requirement: RG-79 Panneau d'une ligne
Un clic sur le nom d'un instrument dans la liste des lignes SHALL ouvrir le panneau de cette ligne par-dessus la liste. La liste reste visible derrière, estompée, avec son tri, sa recherche et sa position ; elle n'est pas utilisable tant que le panneau est ouvert. Une action faite d'un clic dans le panneau, sans boîte de dialogue (RG-93, RG-94, RG-232, RG-233, RG-235, RG-258), les conserve aussi. Le panneau suit RG-67 et RG-68 comme une page.

#### Scenario: Ouverture pendant une recherche
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur « Sanofi »
- **THEN** le panneau de la ligne Sanofi s'affiche par-dessus la liste, qui reste filtrée derrière lui

#### Scenario: Exclusion depuis le bas de la liste
- **WHEN** l'utilisateur a fait défiler la liste jusqu'à Sanofi, ouvre son panneau, clique sur « Exclure » pour un dividende, puis ferme le panneau
- **THEN** la liste est à la même position qu'avant l'ouverture du panneau

### Requirement: RG-80 Fermeture du panneau
Le bouton « Fermer », affiché « × », la touche Échap, un clic en dehors du panneau et la page précédente du navigateur SHALL fermer le panneau. La liste est alors affichée avec son tri, sa recherche et sa position, ses chiffres à jour, et la sélection clavier est sur le nom de l'instrument de la ligne.

#### Scenario: Fermeture par la touche Échap
- **WHEN** la liste est triée par « Gain », le panneau de LVMH est ouvert et l'utilisateur appuie sur la touche Échap
- **THEN** le panneau se ferme, la liste est toujours triée par « Gain » et la sélection clavier est sur « LVMH Moët Hennessy Louis Vuitton SE »

### Requirement: RG-81 Adresse du panneau
Le panneau d'une ligne SHALL avoir sa propre adresse : recharger la page, ou ouvrir cette adresse depuis un favori, affiche la liste des lignes avec le panneau de cette ligne ouvert par-dessus.

#### Scenario: Rechargement avec le panneau ouvert
- **WHEN** le panneau de la ligne Sanofi est ouvert et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée avec le panneau de la ligne Sanofi ouvert par-dessus

### Requirement: RG-82 Page de secours du panneau
Si le panneau ne peut pas s'afficher par-dessus la liste, le nom de l'instrument SHALL ouvrir une page présentant le même contenu ; son bouton « Fermer » ramène à la liste des lignes, avec son tri et sa recherche.

#### Scenario: Panneau indisponible
- **WHEN** le navigateur ne peut pas afficher le panneau et l'utilisateur clique sur « Sanofi » dans la liste
- **THEN** une page affiche l'en-tête, les chiffres clés et les sections de la ligne Sanofi, avec le bouton « Fermer »

### Requirement: RG-83 Chiffres clés d'une ligne
Sous l'en-tête, le panneau SHALL afficher, dans cet ordre, les chiffres clés « Performance annualisée » (RG-12, RG-13, RG-19), « CW8 à flux identiques » (RG-102 à RG-104), « Rendement total » (RG-85), « Gain » (RG-59), « Capital max engagé » (RG-84), « Total perçu » (RG-23) et, pour une ligne détenue seulement, « Dernier cours » (RG-86). Ceux qui figurent aussi dans la liste des lignes y ont les mêmes valeurs ; ils suivent RG-62.

#### Scenario: Ligne détenue
- **WHEN** l'utilisateur ouvre le panneau de la ligne LVMH, détenue et valorisée
- **THEN** les sept chiffres clés sont affichés dans l'ordre, « Total perçu » juste après « Capital max engagé » et « Gain » ayant la même valeur que dans la liste des lignes

#### Scenario: Ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un dividende de 100,80 € et une vente de 2 696,50 €
- **THEN** six chiffres clés sont affichés, sans « Dernier cours », le dernier étant « Total perçu » à « 2 797,30 € »

### Requirement: RG-84 Capital max engagé
Le capital max engagé d'une ligne SHALL être le plus haut niveau atteint, dans chacune de ses périodes de détention (RG-87), par la somme des achats et transferts entrants de la période diminuée de ses ventes, chaque période partant de zéro ; les événements en argent et de titres (RG-215, RG-217) ne comptent pas. Il vaut 0,00 € sans période et affiche « — » si une division d'actions n'a pas de ratio. Il est affiché en euros avec 2 décimales.

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat de 1 000,00 €, un dividende de 100,00 €, un achat de 200,00 €, une vente totale de 1 500,00 € puis un rachat de 1 250,00 €
- **THEN** le capital max engagé est « 1 250,00 € »

#### Scenario: Vente partielle
- **WHEN** la ligne a un achat de 1 000,00 €, une vente partielle de 400,00 € puis un achat de 300,00 €, sans vente totale
- **THEN** le capital max engagé est « 1 000,00 € »

### Requirement: RG-85 Rendement total
Le rendement total d'une ligne SHALL être son gain (RG-59) divisé par son total investi (RG-23), affiché en pourcentage avec 2 décimales, signé et coloré comme une performance (RG-62). Dans le panneau, il est suivi de « Total investi : <montant> » ; dans la liste des lignes, il est affiché seul. Il affiche « — » si le gain est « — » ou si le total investi est nul.

#### Scenario: Ligne en gain
- **WHEN** la ligne LVMH a un gain de +226,00 € et un total investi de 1 200,00 €
- **THEN** son rendement total affiché est « 18,83 % », en vert, suivi dans le panneau de « Total investi : 1 200,00 € » et seul dans la colonne « Rendement total » de la liste

#### Scenario: Rachat après une vente totale
- **WHEN** la ligne a un gain de +300,00 €, un achat de 1 000,00 € vendu en totalité puis un rachat de 1 000,00 €
- **THEN** son rendement total affiché est « 15,00 % », suivi de « Total investi : 2 000,00 € »

### Requirement: RG-86 Dernier cours d'une ligne détenue
Le chiffre clé « Dernier cours » SHALL afficher le dernier cours récupéré en ligne, en euros avec 2 décimales, suivi de sa date ; pour une action cotée dans une autre devise que l'euro, il est suivi de « <cours en devise> <devise> · <date> ». Sans cours connu, il affiche « — », sans date. Sur une période qui finit avant aujourd'hui, c'est le cours retenu à la date de fin (RG-282), avec la date de ce cours.

#### Scenario: Action cotée en dollars
- **WHEN** le dernier cours de NVIDIA Corp. est de 180,00 USD le 01/12/2026, soit 162,00 €
- **THEN** le chiffre clé « Dernier cours » affiche « 162,00 € », suivi de « 180,00 USD · 01/12/2026 »

#### Scenario: Action cotée en euros
- **WHEN** le dernier cours de LVMH est de 700,00 € le 01/12/2026
- **THEN** le chiffre clé « Dernier cours » affiche « 700,00 € », suivi de « 01/12/2026 »

### Requirement: RG-87 Périodes de détention
Le panneau SHALL afficher, sous le titre « Périodes de détention (<durée totale> au total) », une ligne par période, de la plus ancienne à la plus récente : « <début> → <fin> » et sa durée (RG-88). Une période commence quand la quantité détenue (RG-09) devient strictement positive et se termine quand elle redevient nulle ou négative ; la période en cours se termine par « aujourd'hui ».

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un achat le 01/06/2026, et nous sommes le 05/12/2026
- **THEN** les périodes « 05/01/2021 → 01/03/2024 » (« 3 ans et 2 mois ») et « 01/06/2026 → aujourd'hui » (« 6 mois ») sont affichées sous « Périodes de détention (3 ans et 8 mois au total) »

### Requirement: RG-88 Durée d'une période de détention
La durée d'une période SHALL être le nombre de jours entre sa date de début et sa date de fin, ou aujourd'hui, converti en mois à raison de 12 mois pour 365,25 jours et arrondi au mois le plus proche. Elle est affichée « <n> mois », « <a> an(s) et <m> mois » à partir de 12 mois, en jours si elle est inférieure à un mois une fois arrondie. La durée totale est calculée de même sur la somme des jours des périodes.

#### Scenario: Période courte
- **WHEN** la ligne a été achetée le 01/03/2026 et entièrement vendue le 13/03/2026
- **THEN** la période « 01/03/2026 → 13/03/2026 » a pour durée « 12 jours »

### Requirement: RG-89 Périodes de détention non calculables
Lorsqu'une division d'actions de la ligne n'a pas de ratio, le panneau SHALL afficher sous le titre « Périodes de détention », sans durée totale, le texte « Périodes de détention non calculables : saisissez le ratio de la division d'actions. » à la place des périodes.

#### Scenario: Division sans ratio
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., dont le ratio de la division d'actions n'est pas saisi
- **THEN** le texte « Périodes de détention non calculables : saisissez le ratio de la division d'actions. » est affiché sous « Périodes de détention »

### Requirement: RG-90 Flux retenus pour le calcul
Le panneau SHALL afficher, sous le titre « Flux retenus pour le calcul », les flux des opérations non exclues de la ligne (RG-95) par date croissante, avec leur date, leur libellé (« Achat », « Vente », « Transfert entrant », « Dividende » ou celui de RG-221) et leur montant en euros, négatif en rouge, positif en vert. Pour une ligne détenue, la dernière ligne est « Valeur actuelle », à sa date et à son montant (RG-11), ou sans date avec « — » si elle n'en a pas.

#### Scenario: Ligne détenue valorisée
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025, un dividende de 26,00 € le 24/04/2025 et une valeur actuelle de 1 400,00 € datée du 01/12/2026
- **THEN** les flux retenus sont, dans l'ordre, « Achat » -1 200,00 €, « Dividende » 26,00 € et « Valeur actuelle » 1 400,00 € au 01/12/2026

#### Scenario: Division d'actions
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., qui a une division d'actions
- **THEN** la division ne figure pas dans les flux retenus pour le calcul

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue, sauf un événement avec effet (RG-224) ou actions reçues (RG-252, RG-266) saisis, SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 696,50 € »

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-94 Réintégration d'une opération exclue
Une opération exclue SHALL avoir, à la place du bouton « Exclure », un bouton « Réintégrer ». Un clic la réintègre dans le calcul, sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération réintégrée dans le calcul. »

#### Scenario: Réintégrer un dividende
- **WHEN** le dividende de 100,80 € de la ligne Sanofi est exclu et l'utilisateur clique sur « Réintégrer »
- **THEN** le panneau affiche « Opération réintégrée dans le calcul. », le dividende figure de nouveau dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 797,30 € »

### Requirement: RG-95 Opération exclue ignorée par les calculs
Une opération exclue SHALL être ignorée par tous les calculs de la ligne et du portefeuille, comme si elle n'avait pas été importée : flux retenus, quantité détenue et statut, valeur actuelle et sa date, totaux, gain, performance annualisée, rendement total, capital max engagé, périodes de détention, comparaison au CW8 et chiffres clés du portefeuille. Elle compte toujours comme déjà importée (RG-04).

#### Scenario: Achat exclu
- **WHEN** la ligne LVMH a un achat de 10 actions pour -1 000,00 € en 2021 et un achat de 10 actions pour -1 500,00 € en 2024, le dernier cours est de 200,00 € et l'utilisateur exclut l'achat de 2021
- **THEN** la ligne affiche une quantité détenue de 10, un « Total investi » de 1 500,00 €, une valeur actuelle de 2 000,00 € et un gain de « +500,00 € », et le chiffre clé « Total investi » du portefeuille diminue de 1 000,00 €

#### Scenario: Division sans ratio exclue
- **WHEN** la seule division d'actions de la ligne NVIDIA Corp. n'a pas de ratio et l'utilisateur l'exclut
- **THEN** la quantité détenue n'est plus suivie de « (division à renseigner) » et la performance annualisée de la ligne et celle du portefeuille sont calculées sans elle

### Requirement: RG-96 Opération exclue dans les opérations importées
Une opération exclue SHALL rester affichée à sa place dans les opérations importées, avec ses cases inchangées, son montant sans couleur et, dans la colonne « Calcul », la mention « Exclue du calcul » suivie du bouton « Réintégrer ».

#### Scenario: Achat exclu affiché
- **WHEN** l'achat du 05/01/2021 de la ligne LVMH est exclu et l'utilisateur ouvre son panneau
- **THEN** l'achat figure à sa date dans les opérations importées, son montant sans couleur, avec « Exclue du calcul » et le bouton « Réintégrer », et il est absent des flux retenus

### Requirement: RG-97 Opérations exclues signalées dans la liste des lignes
Dans la liste des lignes, une ligne qui a au moins une opération exclue SHALL afficher sous le nom de l'instrument, après le code ISIN et le symbole, « · 1 opération exclue » ou « · <n> opérations exclues ». Une ligne sans opération exclue n'a pas de mention.

#### Scenario: Une opération exclue
- **WHEN** le dividende de la ligne soldée Sanofi, de symbole « SAN:xpar », est exclu et l'utilisateur ouvre la liste des lignes
- **THEN** « FR0000120578 · SAN:xpar · 1 opération exclue » est affiché sous « Sanofi »

### Requirement: RG-98 Opération supprimée avant son exclusion
Si l'utilisateur exclut ou réintègre une opération qui n'existe plus sur une ligne conservée, l'application SHALL ne rien modifier et afficher le panneau de la ligne avec le message « Cette opération n'existe plus. Rien n'a été modifié. »

#### Scenario: Panneau resté ouvert après la suppression d'un import
- **WHEN** l'import d'un dividende de la ligne Sanofi a été supprimé, la ligne est conservée et l'utilisateur clique sur « Exclure » pour ce dividende depuis un panneau resté ouvert
- **THEN** le panneau de Sanofi est affiché avec le message « Cette opération n'existe plus. Rien n'a été modifié. »

### Requirement: RG-100 Aucun flux retenu
Lorsqu'une ligne n'a aucun flux retenu ni ligne « Valeur actuelle », le panneau SHALL afficher sous le titre « Flux retenus pour le calcul » le texte « Aucun flux retenu pour le calcul. » à la place du tableau.

#### Scenario: Toutes les opérations exclues
- **WHEN** toutes les opérations de la ligne Sanofi sont exclues et l'utilisateur ouvre son panneau
- **THEN** le texte « Aucun flux retenu pour le calcul. » est affiché sous « Flux retenus pour le calcul »

### Requirement: RG-101 Placement CW8 à flux identiques d'une ligne
Le placement CW8 à flux identiques d'une ligne SHALL recevoir chacun de ses flux retenus (RG-90), au même montant et à la même date : un flux négatif achète des parts de CW8, un flux positif, dividende compris, en vend, au cours de clôture du CW8 de ce jour ou, s'il n'est pas coté ce jour-là, du dernier jour coté avant (RG-106). Les parts sont fractionnaires, sans frais ; leur nombre peut devenir négatif.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 500,00 €, et un dividende de 60,00 € le 02/06/2025, jour où il clôture à 600,00 €
- **THEN** son placement CW8 compte 2 parts après l'achat et 1,9 part après le dividende

### Requirement: RG-102 Performance CW8 à flux identiques d'une ligne
La performance CW8 à flux identiques d'une ligne SHALL être le XIRR (année de 365 jours) des flux de son placement CW8 (RG-101), plus la valeur de ses parts restantes, positive ou négative, au cours du CW8 à la date de la valeur actuelle de la ligne (RG-11) ou, pour une ligne soldée, à la date de son dernier flux retenu. Elle est affichée en pourcentage avec 2 décimales, selon RG-62.

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 01/01/2025, le CW8 clôturant à 100,00 €, et une valeur actuelle datée du 01/01/2026, jour où le CW8 clôture à 110,00 €
- **THEN** sa performance CW8 à flux identiques affichée est « 10,00 % »

#### Scenario: Ligne soldée plus rentable que le CW8
- **WHEN** la ligne Sanofi a un achat de -1 000,00 € le 01/01/2025, le CW8 clôturant à 100,00 €, et une vente de 1 500,00 € le 01/01/2026, le CW8 clôturant à 110,00 €
- **THEN** son placement CW8 finit avec -400,00 € de parts et sa performance CW8 à flux identiques affichée est « 10,00 % »

### Requirement: RG-103 Écart avec le CW8
L'écart avec le CW8 SHALL être la performance annualisée de la ligne (RG-12) moins sa performance CW8 à flux identiques (RG-102), en points avec 1 décimale, affiché « Écart : <écart> pts » : précédé de « + » et en vert s'il est positif, en rouge s'il est négatif, sans signe ni couleur s'il est nul une fois arrondi.

#### Scenario: Ligne plus performante que le CW8
- **WHEN** la ligne Alpha a une performance annualisée de 42,18 % et une performance CW8 à flux identiques de 12,79 %
- **THEN** « Écart : +29,4 pts » est affiché en vert

### Requirement: RG-104 Comparaison au CW8 non calculable
La performance CW8 à flux identiques d'une ligne SHALL afficher « — », sans écart, si la performance annualisée de la ligne est « — » (RG-13), s'il n'existe aucun cours du CW8 conservé à la date d'un flux retenu ou avant, ou si le calcul n'a pas de solution. Dans le deuxième cas, « — » est suivi de « Cours du CW8 inconnu au <date> », <date> étant celle du plus ancien flux retenu sans cours.

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** le chiffre clé « CW8 à flux identiques » de la ligne affiche « — », suivi de « Cours du CW8 inconnu au 05/01/2009 », sans écart

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue et aucun cours n'a jamais pu être récupéré pour elle
- **THEN** le chiffre clé « CW8 à flux identiques » de la ligne affiche « — », sans écart

### Requirement: RG-105 Comparaison du portefeuille au CW8
Le chiffre clé « CW8 à flux identiques » de la liste des lignes SHALL être la performance d'un seul placement CW8 recevant les flux retenus de toutes les lignes (RG-101), ses parts restantes valorisées à la date de la valeur actuelle la plus récente ou, sans ligne détenue, du dernier flux retenu, suivie de son écart avec le chiffre clé « Performance annualisée » (RG-15), calculés et affichés selon RG-102 et RG-103.

#### Scenario: Portefeuille moins performant que le CW8
- **WHEN** le chiffre clé « Performance annualisée » affiche « 6,00 % » et le placement CW8 recevant tous les flux retenus a une performance de 8,00 %
- **THEN** le chiffre clé « CW8 à flux identiques » affiche « 8,00 % », suivi de « Écart : -2,0 pts » en rouge

### Requirement: RG-108 Comparaison du portefeuille non calculable
Le chiffre clé « CW8 à flux identiques » SHALL afficher « — », sans écart, seulement si le chiffre clé « Performance annualisée » est « — » (RG-15), s'il n'existe aucun cours du CW8 conservé à la date d'un flux retenu d'une ligne ou avant, ou si le calcul n'a pas de solution. Dans le deuxième cas, « — » est suivi de « Cours du CW8 inconnu au <date> », <date> étant celle du plus ancien flux retenu sans cours.

#### Scenario: Une ligne non valorisée
- **WHEN** au moins une ligne détenue n'a pas de valeur actuelle
- **THEN** le chiffre clé « CW8 à flux identiques » affiche « — », sans écart

#### Scenario: Ligne entièrement exclue
- **WHEN** toutes les opérations de la ligne Sanofi sont exclues et les flux retenus des autres lignes ont tous un cours du CW8
- **THEN** le chiffre clé « CW8 à flux identiques » est calculé sans Sanofi et suivi de son écart, alors que la comparaison du panneau de Sanofi affiche « — »

### Requirement: RG-109 Colonne « Statut »
Dans la liste des lignes, la colonne « Statut » SHALL afficher une pastille « <quantité> actions » pour une ligne détenue, « action » au singulier en dessous de 2, et une pastille « Soldée » pour une ligne soldée (RG-10). La quantité est celle de RG-09 ; tant qu'un ratio de division manque, la pastille est suivie de « (division à renseigner) ».

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH détient 9 000 actions
- **THEN** sa colonne « Statut » affiche la pastille « 9 000 actions »

#### Scenario: Ligne soldée
- **WHEN** les 30 actions Sanofi reçues par transfert ont toutes été vendues
- **THEN** sa colonne « Statut » affiche la pastille « Soldée »

### Requirement: RG-110 Tri par statut
Le tri par la colonne « Statut » (RG-69) SHALL suivre la quantité détenue, une ligne soldée comptant pour 0 : au premier clic, les lignes détenues de la plus grande quantité à la plus petite, puis les lignes soldées ; un nouveau clic inverse le sens.

#### Scenario: Premier clic sur « Statut »
- **WHEN** la ligne soldée Sanofi, la ligne LVMH de 2 actions et la ligne NVIDIA Corp. de 50 actions sont affichées et l'utilisateur clique sur l'en-tête « Statut »
- **THEN** les lignes sont affichées dans l'ordre NVIDIA Corp., LVMH, Sanofi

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

### Requirement: RG-113 Ouverture du panneau par un clic sur la ligne
Un clic n'importe où sur une ligne du tableau de la liste des lignes SHALL avoir le même effet qu'un clic sur le nom de son instrument : ouvrir son panneau (RG-79) ou sa page de secours (RG-82). Sélectionner du texte dans la ligne n'ouvre rien. Au clavier, le nom de l'instrument reste le seul élément de la ligne atteint avec la touche Tab.

#### Scenario: Clic sur un chiffre
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur le gain de la ligne Sanofi
- **THEN** le panneau de la ligne Sanofi s'affiche par-dessus la liste, qui reste filtrée derrière lui

#### Scenario: Ouverture au clavier
- **WHEN** l'utilisateur atteint « Sanofi » avec la touche Tab et appuie sur Entrée
- **THEN** le panneau de la ligne Sanofi s'affiche, et à sa fermeture la sélection clavier revient sur « Sanofi »

### Requirement: RG-166 Frise des opérations d'une ligne
Le panneau d'une ligne SHALL afficher, sous les chiffres clés (RG-83) et avant les périodes de détention (RG-87), la section « Frise des opérations » : un graphique dont l'axe horizontal est le temps, du plus ancien point d'opération (RG-167) à aujourd'hui pour une ligne détenue, au plus récent point d'opération pour une ligne soldée. Les périodes de détention y figurent en bandes grises.

#### Scenario: Ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, qui a un transfert entrant le 05/01/2021, un dividende le 10/05/2022 et une vente totale le 01/03/2024
- **THEN** la section « Frise des opérations » est affichée entre les chiffres clés et « Périodes de détention », son axe va du 05/01/2021 au 01/03/2024 et une bande grise couvre la période du 05/01/2021 au 01/03/2024

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH, achetée le 03/02/2025 et jamais vendue, est ouverte le 09/12/2026
- **THEN** l'axe de la frise va du 03/02/2025 au 09/12/2026

### Requirement: RG-167 Points des opérations sur la frise
Sous les courbes, la frise SHALL afficher un point par opération et opération sur titres non exclue de la ligne, à sa date : orange pour un achat ou un transfert entrant, vert pour une vente, vert et plus petit pour un événement en argent ou un événement de titres avec montant (RG-215, RG-217), gris pour une division d'actions ou un événement de titres sans montant. Une opération exclue (RG-95) n'a pas de point.

#### Scenario: Dividende exclu
- **WHEN** le dividende du 10/05/2022 de la ligne Sanofi est exclu et l'utilisateur ouvre son panneau
- **THEN** la frise a un point orange au 05/01/2021, un point vert au 01/03/2024 et aucun point au 10/05/2022

### Requirement: RG-168 Infobulle d'un point d'opération
Au survol d'un point d'opération, ou à son toucher sur un écran tactile, une infobulle SHALL afficher la date, puis une ligne par opération non exclue de ce jour, dans l'ordre des opérations importées : « <libellé> de <quantité> action(s) : <montant> » pour un achat, une vente ou un transfert entrant, « <libellé> : <montant> » pour un événement avec montant, ou le seul libellé (RG-25, RG-221) pour une division ou un événement sans montant. Elle disparaît comme celle de RG-129.

#### Scenario: Survol d'une vente
- **WHEN** l'utilisateur survole le point de la vente de 30 actions Sanofi du 01/03/2024, d'un montant de 2 696,50 €
- **THEN** l'infobulle affiche « 01/03/2024 » puis « Vente de 30 actions : 2 696,50 € »

#### Scenario: Survol d'une division
- **WHEN** l'utilisateur survole le point de la division d'actions du 10/06/2024 de NVIDIA Corp., de ratio 10
- **THEN** l'infobulle affiche « 10/06/2024 » puis « Division d'actions (ratio 10) »

### Requirement: RG-169 Argent net engagé
La frise SHALL tracer en escalier pointillé l'argent net engagé de chaque période de détention (RG-191) : à chaque date, les achats et transferts entrants moins les ventes et les autres sommes perçues (RG-23) retenus de la période jusqu'à ce jour inclus, soit l'opposé de la somme de ses flux retenus (RG-90), chaque période partant de zéro (RG-195). Il peut être négatif ; une division d'actions ou un événement de titres sans montant ne le modifie pas.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025 et un dividende de 26,00 € le 24/04/2025
- **THEN** l'argent net engagé vaut 1 200,00 € du 03/02/2025 au 23/04/2025, puis 1 174,00 € à partir du 24/04/2025

#### Scenario: Vente avec plus-value
- **WHEN** la ligne Sanofi a un achat de -1 000,00 € puis une vente totale de 1 500,00 €
- **THEN** l'argent net engagé finit à 1 000,00 € le jour de la vente (RG-192) et n'est plus tracé ensuite, ni à -500,00 € ni sous zéro

### Requirement: RG-170 Placement CW8 sur la frise
La frise SHALL tracer en courbe pleine, pour chaque période de détention (RG-191), la valeur quotidienne d'un placement CW8 recevant les seuls flux retenus de la période selon RG-101 (RG-195) : ses parts à la fin de chaque jour multipliées par le cours du CW8 de ce jour ou du dernier jour coté avant. La période en cours finit à la date de la valeur actuelle (RG-11) ou, sans elle, au plus récent cours du CW8 conservé ou au dernier flux retenu s'il est plus récent. La valeur peut être négative.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 500,00 €, et un dividende de 60,00 € le 02/06/2025, jour où il clôture à 600,00 €
- **THEN** la courbe vaut 1 000,00 € le 02/01/2025 et 1 140,00 € le 02/06/2025

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue, aucun cours n'a jamais été récupéré pour elle et chacun de ses flux retenus a un cours du CW8
- **THEN** le chiffre clé « CW8 à flux identiques » affiche « — » (RG-104) et la courbe est tracée jusqu'au plus récent cours du CW8 conservé

### Requirement: RG-171 Placement CW8 non tracé
Lorsqu'un flux retenu pris en compte par la courbe du placement CW8 (RG-170, RG-193) n'a aucun cours du CW8 conservé à sa date ou avant, la frise SHALL être affichée sans cette courbe, sur aucune période, suivie de « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. », <date> étant celle du plus ancien de ces flux sans cours.

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** la frise affiche les points des opérations et l'argent net engagé, sans courbe du placement CW8, suivis de « Cours du CW8 inconnu au 05/01/2009 : le placement CW8 n'est pas tracé. »

### Requirement: RG-172 Valeur actuelle sur la frise
Pour une ligne détenue qui a une valeur actuelle (RG-11), la frise SHALL placer un point à sa date et à son montant. Son infobulle affiche la date, « Valeur actuelle : <montant> » et, si la courbe du placement CW8 est tracée, « CW8 à flux identiques : <montant> », valeur de cette courbe à cette date (RG-170). Une ligne soldée ou sans valeur actuelle n'a pas ce point.

#### Scenario: Comparaison au bout de la frise
- **WHEN** la ligne LVMH a une valeur actuelle de 1 400,00 € datée du 01/12/2026 et son placement CW8 vaut 1 520,00 € ce jour-là
- **THEN** la frise a un point au 01/12/2026, dont l'infobulle affiche « 01/12/2026 », « Valeur actuelle : 1 400,00 € » et « CW8 à flux identiques : 1 520,00 € »

### Requirement: RG-173 Infobulle des courbes
Au survol de la frise hors d'un point, ou à son toucher, une infobulle SHALL afficher, pour le jour sous le pointeur compris dans une période de détention (RG-191), sa date, « Argent net engagé : <montant> » et, si ce jour est couvert par la courbe correspondante, « Valeur de la ligne : <montant> » (RG-177) puis « CW8 à flux identiques : <montant> ». Hors d'une période de détention, aucune infobulle des courbes n'est affichée.

#### Scenario: Survol d'un jour entre deux opérations
- **WHEN** la ligne LVMH a un achat de 2 actions pour -1 000,00 € le 02/01/2025 au cours CW8 de 500,00 €, et l'utilisateur survole le 03/03/2025, jour où LVMH clôture à 560,00 € et le CW8 à 550,00 €
- **THEN** l'infobulle affiche « 03/03/2025 », « Argent net engagé : 1 000,00 € », « Valeur de la ligne : 1 120,00 € » et « CW8 à flux identiques : 1 100,00 € »

#### Scenario: Survol entre deux périodes
- **WHEN** la ligne a une vente totale le 01/03/2024 et un rachat le 01/06/2026, et l'utilisateur survole le 15/10/2025
- **THEN** aucune infobulle n'est affichée

### Requirement: RG-174 Frise sans flux retenu
Lorsque la ligne n'a aucun flux retenu (RG-100), la section « Frise des opérations » SHALL afficher « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. » à la place du graphique et de sa légende.

#### Scenario: Toutes les opérations exclues
- **WHEN** toutes les opérations de la ligne Sanofi sont exclues et l'utilisateur ouvre son panneau
- **THEN** la section « Frise des opérations » affiche « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. »

### Requirement: RG-175 Frise indisponible
Si JavaScript est désactivé ou si le navigateur ne peut pas dessiner la frise, la section « Frise des opérations » SHALL afficher à la place du graphique « La frise ne peut pas s'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées. » ; le reste du panneau, ou de sa page de secours (RG-82), est inchangé et utilisable.

#### Scenario: JavaScript désactivé
- **WHEN** l'utilisateur ouvre la page de la ligne Sanofi avec JavaScript désactivé
- **THEN** la section « Frise des opérations » affiche « La frise ne peut pas s'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées. » et les périodes de détention, les flux retenus et les opérations importées sont affichés

### Requirement: RG-176 Légende de la frise
Sous la frise, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende ou autre somme » et « Division ou autre événement de titres ».

#### Scenario: Ligne soldée sans division
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un transfert entrant, un dividende et une vente, sans division d'actions, et dont la valeur est tracée
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende ou autre somme », sans « Valeur actuelle » ni « Division ou autre événement de titres »

### Requirement: RG-177 Valeur de la ligne sur la frise
La frise SHALL tracer en courbe pleine, d'une autre couleur que le placement CW8, la valeur de la ligne : chaque jour, la quantité détenue à la fin du jour (RG-09) multipliée par le cours de clôture de ce jour ou du dernier jour coté avant (RG-180), en euros (RG-184). Elle est tracée sur les périodes de détention (RG-191) et finit, pour une ligne détenue, sur sa valeur actuelle (RG-11), à sa date et à son montant.

#### Scenario: Achat puis hausse du cours
- **WHEN** la ligne LVMH a un achat de 2 actions le 02/01/2025, jour où elle clôture à 500,00 €, et clôture à 550,00 € le 03/03/2025
- **THEN** la courbe de la valeur de la ligne vaut 1 000,00 € le 02/01/2025 et 1 100,00 € le 03/03/2025

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat de 10 actions le 05/01/2021, une vente totale le 01/03/2024, jour où elle clôture à 150,00 €, et un rachat le 01/06/2026
- **THEN** la courbe de la valeur de la ligne finit à 1 500,00 € le 01/03/2024, n'est pas tracée du 02/03/2024 au 31/05/2026, puis reprend avec la valeur des actions rachetées le 01/06/2026

### Requirement: RG-178 Valeur de la ligne non tracée faute de cours ou de taux
Lorsqu'aucun cours de la ligne n'est conservé au premier jour de détention ou avant, la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Cours de <instrument> inconnu au <date> : la valeur de la ligne n'est pas tracée. », <date> étant ce premier jour. S'il manque seulement un taux de change (RG-184), le texte est « Taux de change <devise> inconnu au <date> : la valeur de la ligne n'est pas tracée. », <date> étant le premier jour sans taux.

#### Scenario: Cours jamais actualisés
- **WHEN** la ligne LVMH a été achetée le 03/02/2025 et aucun cours de son historique n'est conservé
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Cours de LVMH Moët Hennessy Louis Vuitton SE inconnu au 03/02/2025 : la valeur de la ligne n'est pas tracée. »

### Requirement: RG-179 Valeur de la ligne non tracée faute de ratio
Lorsqu'une division d'actions non exclue de la ligne n'a pas de ratio, la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. » Ce texte remplace celui de RG-178.

#### Scenario: Division sans ratio
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., dont le ratio de la division d'actions n'est pas saisi
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. »

### Requirement: RG-187 Division recalée sur la date du courtier
Pour la valeur de la ligne (RG-177), une division d'actions non exclue de la ligne et une division publiée par la source des cours (RG-190) de même ratio, datées à 7 jours près, SHALL être traitées comme une seule division, à la date de la ligne : entre les deux dates, le cours coté est ramené à l'unité de la quantité détenue ce jour-là, multiplié par le ratio si la source divise plus tôt, divisé par le ratio si elle divise plus tard.

#### Scenario: Division datée deux jours plus tôt par la source
- **WHEN** la ligne LVMH détient 10 actions, a une division de ratio 2 le 12/03/2025, la source publie une division de ratio 2 le 10/03/2025 et LVMH est cotée 350,00 € les 10/03, 11/03 et 12/03/2025
- **THEN** la courbe de la valeur de la ligne vaut 7 000,00 € les 10/03, 11/03 et 12/03/2025, sans pic ni creux

### Requirement: RG-188 Valeur de la ligne non tracée faute de division concordante
Lorsqu'une division d'actions non exclue de la ligne, avec ratio, n'a pas de division de même ratio publiée par la source des cours à 7 jours près (RG-187), la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Division d'actions du <date> introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. », <date> étant celle de la plus ancienne division concernée. Les textes de RG-179 et RG-178 priment sur celui-ci.

#### Scenario: Division absente des cours en ligne
- **WHEN** la ligne NVIDIA Corp. a une division de ratio 10 le 10/06/2024 et la source des cours ne publie aucune division de ratio 10 entre le 03/06/2024 et le 17/06/2024
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Division d'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. »

### Requirement: RG-189 Division des cours en ligne absente des opérations
Lorsqu'une division publiée par la source des cours (RG-190), datée pendant une période de détention, n'a pas d'équivalent parmi les divisions non exclues de la ligne (RG-187), la frise SHALL tracer la valeur de la ligne selon la quantité détenue (RG-09), suivie de « Division d'actions du <date> présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. », <date> étant celle de la plus ancienne division concernée.

#### Scenario: Division manquante dans l'export
- **WHEN** la source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne n'a aucune division d'actions
- **THEN** la courbe de la valeur de la ligne est tracée, suivie de « Division d'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. »

### Requirement: RG-191 Courbes tracées sur les seules périodes de détention
Les courbes « Argent net engagé », « Valeur de la ligne » et « CW8 à flux identiques » SHALL n'être tracées que pendant les périodes de détention (RG-87), jour de début et jour de fin compris, chaque période séparément : aucun trait ne les relie d'une période à l'autre, ni ne les prolonge avant la première période ou après une vente totale.

#### Scenario: Deux périodes de détention
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un rachat le 01/06/2026, et nous sommes le 10/12/2026
- **THEN** les trois courbes sont tracées du 05/01/2021 au 01/03/2024, puis à partir du 01/06/2026, et aucune n'est tracée entre le 02/03/2024 et le 31/05/2026

#### Scenario: Dividende perçu après la vente totale
- **WHEN** la ligne Sanofi a une vente totale le 01/03/2024 et un dividende le 10/05/2024
- **THEN** l'axe va jusqu'au 10/05/2024, le point du dividende est affiché avec son infobulle et aucune courbe n'est tracée après le 01/03/2024

### Requirement: RG-192 Fin d'une période close par une vente totale
Le jour de la vente totale qui clôt une période de détention, chaque courbe SHALL finir sur sa valeur avant les ventes de ce jour : la quantité détenue avant ces ventes multipliée par le cours de clôture de ce jour pour la valeur de la ligne ; l'argent net engagé et le placement CW8 sans les flux de ces ventes. Les autres opérations du jour comptent.

#### Scenario: Vente totale avec plus-value
- **WHEN** la ligne Sanofi a un achat de 10 actions pour -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 100,00 €, et une vente totale de 1 500,00 € le 02/01/2026, jour où Sanofi clôture à 151,00 € et le CW8 à 110,00 €
- **THEN** le 02/01/2026, la valeur de la ligne finit à 1 510,00 €, l'argent net engagé à 1 000,00 € et le placement CW8 à 1 100,00 €, sans tomber à zéro ni sous zéro

### Requirement: RG-193 Courbes sans périodes de détention calculables
Lorsque les périodes de détention ne sont pas calculables (RG-89), la frise SHALL tracer sans interruption ni remise à zéro l'argent net engagé, du premier flux retenu à la fin de l'axe (RG-166), et un seul placement CW8 recevant tous les flux retenus, jusqu'à la date de valorisation de RG-102 ou, sans valeur actuelle, selon RG-170 ; l'infobulle des courbes couvre les jours du premier flux retenu à la fin de l'axe.

#### Scenario: Division sans ratio
- **WHEN** la ligne NVIDIA Corp., dont le ratio de la division d'actions n'est pas saisi, a une vente totale puis un rachat
- **THEN** l'argent net engagé et le placement CW8 sont tracés sans interruption ni remise à zéro entre les deux périodes, sans courbe de la valeur de la ligne (RG-179)

### Requirement: RG-194 Frise sans période de détention
Lorsque la ligne a des flux retenus mais aucune période de détention, la frise SHALL afficher son axe et les points des opérations, sans aucune courbe ni infobulle des courbes, suivis de « Aucune période de détention : les courbes ne sont pas tracées. » ; aucun autre message de courbe n'est affiché.

#### Scenario: Achats tous exclus
- **WHEN** la ligne Sanofi a son transfert entrant et sa vente exclus et son dividende retenu
- **THEN** la frise affiche le point du dividende, sans courbe, suivi de « Aucune période de détention : les courbes ne sont pas tracées. »

### Requirement: RG-195 Courbes remises à zéro à chaque période
Sur la frise, chaque période de détention SHALL repartir de zéro : l'argent net engagé et le placement CW8 n'y reçoivent que les flux retenus datés de cette période, jour de début et jour de fin compris ; un flux hors de toute période n'entre dans aucune courbe. Les chiffres clés de la ligne et du portefeuille restent calculés sur tous les flux retenus.

#### Scenario: Rachat après une vente totale
- **WHEN** la ligne a un achat de -1 000,00 €, une vente totale de 1 500,00 € le 01/03/2024 et un rachat de -1 250,00 € le 01/06/2026, jour où le CW8 clôture à 500,00 €
- **THEN** le 01/06/2026, l'argent net engagé repart à 1 250,00 € et le placement CW8 à 1 250,00 €, soit 2,5 parts, et le chiffre clé « CW8 à flux identiques » de la ligne est inchangé

### Requirement: RG-219 Événements de titres signalés dans la liste des lignes
Dans la liste des lignes, une ligne qui a au moins un événement de titres en attente (RG-223) SHALL afficher sous le nom de l'instrument, après la mention éventuelle de RG-97, « · 1 événement de titres non pris en compte » ou « · <n> événements de titres non pris en compte ». Ses chiffres restent calculés et affichés sans tenir compte de l'effet de ces événements sur les titres.

#### Scenario: Regroupement en attente
- **WHEN** la ligne Alpha détient 1 000 actions, son dernier cours est de 5,00 € et elle a un « Regroupement d'actions » en attente
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » et sa valeur actuelle est de 5 000,00 €

### Requirement: RG-220 Événements de titres signalés dans le panneau
Lorsque la ligne a au moins un événement de titres en attente (RG-223), le panneau SHALL afficher sous son en-tête (RG-28) « Événement(s) de titres non pris en compte : <n>. La quantité détenue, la valeur actuelle et la performance peuvent être inexactes. », où <n> est le nombre de ces événements.

#### Scenario: Événement exclu
- **WHEN** le seul événement de titres de la ligne Alpha est une « Fusion » sans montant et l'utilisateur clique sur « Exclure » pour elle
- **THEN** le panneau n'affiche plus « Événement(s) de titres non pris en compte : 1. […] », la mention de la liste disparaît et les chiffres de la ligne sont inchangés

### Requirement: RG-221 Libellé des autres opérations sur titres
Partout où une opération est nommée, « Dividende en espèces » SHALL s'afficher « Dividende », et tout autre événement en argent (RG-215) ou de titres (RG-216) sous son nom exact de l'export, comme « Remboursement de capital » ou « Dividende en espèces - Contre-passation ». Sa quantité et son cours sont vides ; son montant aussi s'il n'en a pas (RG-217).

#### Scenario: Remboursement et fusion
- **WHEN** la ligne Alpha a un « Remboursement de capital » de 50,00 € et une « Fusion » sans montant, et l'utilisateur ouvre son panneau
- **THEN** les opérations importées affichent « Remboursement de capital » avec « 50,00 € » et « Fusion » sans montant, toutes deux sans quantité ni cours

### Requirement: RG-223 Événement de titres en attente
Un événement de titres (RG-216) SHALL être en attente tant qu'il n'est ni exclu du calcul (RG-93), ni pourvu d'un effet saisi (RG-224) ou d'actions reçues saisies (RG-252, RG-266), ni marqué comme traité (RG-232). Seul un événement en attente est signalé comme non pris en compte (RG-219, RG-220, RG-246).

#### Scenario: Deux événements dont un traité
- **WHEN** la ligne Alpha a un « Regroupement d'actions » sans effet saisi et une « Place boursière » marquée comme traitée
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » dans la liste des lignes

### Requirement: RG-224 Saisie de l'effet d'un événement de titres
Dans les opérations importées, une « Fusion », un « Regroupement d'actions », un « Change » ou une « Place boursière » non exclu SHALL avoir un bouton « Saisir l'effet », ou « Modifier l'effet » une fois saisi. Il ouvre la boîte de dialogue « Effet de l'événement du <date> », avec « Actions détenues avant l'événement : <n>. », les champs « Nombre d'actions après l'événement » et « Titre après l'événement » (RG-226) et le bouton « Enregistrer ». Le message de succès est « Effet enregistré. »

#### Scenario: Regroupement avec rompus
- **WHEN** la ligne Alpha détient 1 000 actions avant son « Regroupement d'actions » du 03/03/2025 et l'utilisateur saisit 142 en gardant « Même titre »
- **THEN** « Effet enregistré. » est affiché en haut du panneau, la quantité détenue est 142 et l'événement n'est plus signalé

### Requirement: RG-225 Effet sur la quantité détenue
À la date d'un événement dont l'effet est saisi, la quantité détenue juste avant lui SHALL devenir le nombre d'actions saisi. Dans une même journée, les divisions s'appliquent d'abord, puis les effets, puis les achats et transferts entrants, puis les ventes ; ces opérations ne sont pas converties. L'effet n'est pas un flux : il ne change ni les totaux, ni le montant éventuel de l'événement (RG-217).

#### Scenario: Ligne soldée après un regroupement
- **WHEN** la ligne Alpha a 1 000 actions achetées, un regroupement dont l'effet est de 142 actions, une ligne « Regroupement d'actions » de 4,20 € marquée comme traitée et une vente de 142 actions
- **THEN** la ligne est « Soldée », avec une quantité détenue de 0, et les 4,20 € restent comptés dans son « Total perçu »

### Requirement: RG-226 Titre après l'événement
Le champ « Titre après l'événement » SHALL proposer « Même titre », choisi par défaut, puis les autres lignes de la liste, sous la forme « <instrument> · <code ISIN> ». Choisir une autre ligne y rattache le titre de l'événement (RG-228) à la date de l'événement : ses actions sont remplacées par le nombre saisi d'actions de cette ligne.

#### Scenario: Fusion puis vente sous le nouveau code ISIN
- **WHEN** la ligne Alpha a 600 actions achetées et une « Fusion », la ligne Alpha NV n'a qu'une vente de 600 actions, et l'utilisateur saisit pour la fusion 600 actions et le titre Alpha NV
- **THEN** seule la ligne Alpha NV reste dans la liste, « Soldée », avec une quantité de 0 et une performance annualisée calculée sur l'achat et la vente

### Requirement: RG-227 Rattachement sans événement
Sous les opérations importées, un bouton « Rattacher à un autre titre » SHALL ouvrir la boîte de dialogue de même titre, avec « Actions détenues aujourd'hui : <n>. », les champs « Nouveau titre » (lignes de RG-226, sans « Même titre »), « Date du changement » et « Nombre d'actions après le changement », et le bouton « Enregistrer ». Il a l'effet de RG-226, à la date saisie, avec le message « Titre rattaché à <instrument>. », sans doubler le point final du nom. Il est absent sans autre ligne.

#### Scenario: Changement de code ISIN suivi d'une division
- **WHEN** la ligne Beta détient 80 actions, la ligne Beta Corp. a un achat de 10 actions puis une division de ratio 2 le 10/06/2024, et l'utilisateur rattache Beta à Beta Corp. au 02/04/2024 pour 80 actions
- **THEN** « Titre rattaché à Beta Corp. » est affiché, avec un seul point, la ligne Beta Corp. détient 180 actions et la ligne Beta n'est plus dans la liste

### Requirement: RG-228 Une seule ligne pour l'ancien et le nouveau titre
Un titre rattaché (ancien titre) SHALL ne plus être une ligne : toutes ses opérations, passées et à venir, comptent comme des opérations de la ligne à laquelle il est rattaché, dans son panneau, ses calculs et ceux du portefeuille. Leurs dates et montants sont inchangés. La ligne garde son nom, son code ISIN, son symbole et son cours. L'adresse de l'ancien titre (RG-81) ouvre le panneau de cette ligne.

#### Scenario: Totaux et durée de la ligne
- **WHEN** Alpha, achetée 6 000,00 € le 05/01/2021, est rattachée à Alpha NV, vendue 7 500,00 € le 01/03/2024
- **THEN** la ligne Alpha NV a un « Total investi » de 6 000,00 €, un gain de « +1 500,00 € » et une période de détention du 05/01/2021 au 01/03/2024, et les chiffres clés « Total investi » et « Total perçu » du portefeuille sont inchangés

### Requirement: RG-229 Quantité d'une ligne avec un ancien titre
Avant la date du rattachement, la quantité détenue de la ligne SHALL être la somme de celles des deux titres, chacune calculée sur ses propres opérations. À cette date, dans l'ordre de RG-225, les actions de l'ancien titre sont remplacées par le nombre saisi ; une division datée de ce jour ne s'applique qu'aux actions de son propre titre. Ensuite, les opérations des deux titres se suivent comme celles d'un seul : une division s'applique à toute la quantité.

#### Scenario: Achats propres antérieurs au changement
- **WHEN** Beta Corp. a 10 actions achetées le 05/02/2024 et Beta, 80 actions achetées le 05/01/2021, lui est rattachée au 02/04/2024 pour 40 actions
- **THEN** la ligne Beta Corp. détient 50 actions à partir du 02/04/2024

### Requirement: RG-230 Anciens titres dans le panneau
Le panneau d'une ligne qui a au moins un ancien titre SHALL afficher, après les périodes de détention, la section « Anciens titres » : par date, « <instrument> · <code ISIN> : <q> actions remplacées par <n> le <date> » (singulier : RG-109), avec les boutons « Modifier », qui ouvre la saisie d'origine préremplie (RG-243), et « Annuler le rattachement ». Dans les opérations importées, une opération d'un ancien titre porte sous son libellé « Ancien titre : <instrument> · <code ISIN> ».

#### Scenario: Ligne issue d'une fusion
- **WHEN** l'utilisateur ouvre le panneau d'Alpha NV, à laquelle Alpha, de code ISIN FR0000000001, est rattachée au 12/06/2023 pour 600 actions contre 600
- **THEN** la section « Anciens titres » affiche « Alpha · FR0000000001 : 600 actions remplacées par 600 le 12/06/2023 » et l'achat d'Alpha porte « Ancien titre : Alpha · FR0000000001 »

### Requirement: RG-231 Nombre d'actions à vérifier
Lorsque la quantité détenue avant un effet ou un rattachement n'est plus celle du jour de sa saisie, le nombre saisi SHALL être recalculé en proportion. Le panneau affiche sous son en-tête « Quantité modifiée avant le <date> : le nombre d'actions saisi a été recalculé en proportion. Vérifiez-le. » et la liste, après la mention éventuelle de RG-219, « · nombre d'actions à vérifier ». La saisie à modifier est préremplie du nombre recalculé ; l'enregistrer retire ces mentions.

#### Scenario: Achat ancien importé après la saisie
- **WHEN** l'effet d'un regroupement a été saisi à 100 pour 1 000 actions détenues et l'utilisateur importe un achat plus ancien de 500 actions
- **THEN** le regroupement donne 150 actions et « · nombre d'actions à vérifier » est affiché sous le nom de la ligne

### Requirement: RG-232 Événement marqué comme traité
Tout événement de titres en attente (RG-223) SHALL avoir un bouton « Marquer comme traité ». Un clic, sans demande de confirmation, retire l'événement des signalements sans changer aucun chiffre ; le message est « Événement marqué comme traité. » Le bouton devient « Remettre à traiter », qui remet l'événement en attente avec « Événement remis à traiter. »

#### Scenario: Place boursière sans effet
- **WHEN** le seul événement de titres de la ligne Alpha est une « Place boursière » et l'utilisateur clique sur « Marquer comme traité »
- **THEN** l'avertissement du panneau et la mention de la liste disparaissent, et les chiffres de la ligne sont inchangés

### Requirement: RG-233 Annulation d'un effet ou d'un rattachement
Un événement dont l'effet est saisi SHALL avoir un bouton « Annuler l'effet », qui le remet en attente, avec le message « Effet annulé. » Annuler un rattachement, par ce bouton ou par « Annuler le rattachement » (RG-230), rétablit l'ancien titre comme ligne séparée, avec toutes ses opérations ; le panneau reste ouvert, avec « Rattachement annulé : <instrument> est de nouveau une ligne séparée. » Aucune confirmation n'est demandée.

#### Scenario: Mauvais titre choisi
- **WHEN** Alpha est rattachée à Beta Corp. et l'utilisateur clique sur « Annuler le rattachement » dans le panneau de Beta Corp.
- **THEN** Alpha et Beta Corp. sont deux lignes, avec les opérations, quantités et chiffres qu'elles avaient avant le rattachement

### Requirement: RG-234 Saisie d'un effet refusée
Une saisie de RG-224 ou RG-227 SHALL être refusée, sans rien enregistrer, avec « Le nombre d'actions doit être un nombre strictement positif. », « Choisissez un titre de la liste. », « Saisissez une date valide, au plus tard aujourd'hui. » ou, si la quantité détenue avant l'événement ou la date n'est pas strictement positive, « Aucune action détenue avant le <date>. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez. »

#### Scenario: Opérations toutes exclues
- **WHEN** toutes les opérations d'achat de la ligne Alpha sont exclues et l'utilisateur saisit 600 pour sa « Fusion » du 12/06/2023
- **THEN** la boîte de dialogue reste ouverte avec « Aucune action détenue avant le 12/06/2023. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez. »

### Requirement: RG-235 Réintégration de toutes les opérations
Lorsqu'une ligne a au moins deux opérations exclues, le panneau SHALL afficher au-dessus des opérations importées un bouton « Tout réintégrer ». Un clic réintègre dans le calcul (RG-94) toutes les opérations exclues de la ligne, sans demande de confirmation, avec le message « Opérations réintégrées dans le calcul : <n>. »

#### Scenario: Ligne écartée faute de quantités justes
- **WHEN** les 7 opérations de la ligne Alpha sont exclues et l'utilisateur clique sur « Tout réintégrer »
- **THEN** « Opérations réintégrées dans le calcul : 7. » est affiché et aucune opération de la ligne n'est plus exclue

### Requirement: RG-236 Valeur non tracée avec un ancien titre
La frise d'une ligne qui a un ancien titre (RG-228) SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : <instrument> a été remplacé par un autre titre le <date>. », pour le rattachement le plus ancien. Ce texte remplace ceux de RG-178, RG-188 et RG-189 ; ceux de RG-179 et RG-194 priment. Les points, l'argent net engagé et le placement CW8 sont tracés sur toutes les opérations de la ligne.

#### Scenario: Frise après une fusion
- **WHEN** Alpha est rattachée à Alpha NV au 12/06/2023 et l'utilisateur ouvre le panneau d'Alpha NV
- **THEN** la frise commence à l'achat d'Alpha, sans courbe de la valeur, suivie de « Valeur de la ligne non tracée : Alpha a été remplacé par un autre titre le 12/06/2023. »

### Requirement: RG-237 Effet comparé aux divisions des cours en ligne
Pour RG-187 à RG-189, un événement dont l'effet change le nombre d'actions du même titre SHALL compter comme une division d'actions. Il concorde avec une division publiée à 7 jours près si la quantité détenue avant, multipliée par le ratio publié, donne le nombre saisi à moins d'une action près ; ce ratio publié est alors utilisé. Sans concordance, le texte de RG-188 commence par « <événement> du <date> » au lieu de « Division d'actions du <date> ».

#### Scenario: Regroupement à 7 pour 1 avec rompus
- **WHEN** un regroupement du 03/03/2025 remplace 1 000 actions par 142 et la source publie le même jour une division de ratio 0,142857
- **THEN** la courbe de la valeur de la ligne est tracée, sans saut dû au regroupement ni message

### Requirement: RG-238 Saisie sur un élément disparu
Si l'événement ou le rattachement à saisir, modifier, annuler ou marquer n'existe plus, ou si l'état de l'événement ne permet plus l'action demandée, l'application SHALL ne rien modifier et afficher le panneau de la ligne avec « Cette saisie n'est plus possible : l'événement ou le rattachement a changé. Rien n'a été modifié. » Marquer comme traité un événement qui l'est déjà, ou remettre à traiter un événement déjà en attente, réussit sans rien changer.

#### Scenario: Import supprimé dans un autre onglet
- **WHEN** l'import de la « Fusion » de la ligne Alpha a été supprimé, la ligne est conservée et l'utilisateur enregistre l'effet depuis un panneau resté ouvert
- **THEN** le panneau d'Alpha affiche « Cette saisie n'est plus possible : l'événement ou le rattachement a changé. Rien n'a été modifié. »

### Requirement: RG-242 Libellé d'un événement traité ou dont l'effet est saisi
Partout où il est nommé, sauf dans le panneau d'un import (RG-132), qui garde le libellé de RG-221, un événement de titres (RG-221) SHALL être suivi de « (<q> → <n> actions) » si son effet est saisi, de « (<q> → <n> actions, remplacé par <instrument>) » s'il rattache aussi le titre à <instrument>, ou de « (traité) » s'il est marqué comme traité. <q> est la quantité avant l'événement, <n> celle d'après ; « action » est au singulier si <n> est inférieur à 2 (RG-109).

#### Scenario: Regroupement dont l'effet est saisi
- **WHEN** l'effet du « Regroupement d'actions » de la ligne Alpha est de 142 actions pour 1 000 détenues
- **THEN** les opérations importées affichent « Regroupement d'actions (1 000 → 142 actions) »

### Requirement: RG-243 Modification d'un rattachement
Lors de la modification d'un rattachement, le titre actuel SHALL toujours être proposé et choisi, même s'il est lui-même devenu un ancien titre, en plus des titres de RG-226 ou RG-227. Pour un rattachement sans événement, la quantité rappelée est « Actions détenues avant le <date> : <q>. », à la date enregistrée, à la place de « Actions détenues aujourd'hui : <n>. », et le message de succès est « Rattachement modifié. »

#### Scenario: Premier rattachement d'une chaîne
- **WHEN** Alpha a été rattachée sans événement à Beta au 12/06/2023, alors qu'elle détenait 600 actions, puis Beta à Gamma, et l'utilisateur clique sur « Modifier » pour Alpha dans le panneau de Gamma
- **THEN** la boîte de dialogue affiche « Actions détenues avant le 12/06/2023 : 600. », avec Beta choisi et Gamma proposé

### Requirement: RG-244 Argent net engagé du portefeuille
Le chiffre clé « Argent net engagé » SHALL être le chiffre clé « Total investi » moins le chiffre clé « Total perçu » (RG-27), toutes lignes confondues, détenues et soldées : l'argent sorti pour acheter et pas encore revenu. Il est affiché en euros avec 2 décimales, sans couleur, suivi de « Total investi moins total perçu ». Il est toujours calculable et peut être négatif.

#### Scenario: Une ligne soldée et une ligne détenue
- **WHEN** la ligne Alpha a un achat de 1 000,00 € et une vente totale de 1 500,00 €, et la ligne Beta un achat de 2 000,00 € et un dividende de 100,00 €
- **THEN** le chiffre clé « Argent net engagé » affiche « 1 400,00 € »

#### Scenario: Plus d'argent revenu que d'argent sorti
- **WHEN** les seules opérations sont un achat de 1 000,00 € et une vente de 1 500,00 €
- **THEN** le chiffre clé « Argent net engagé » affiche « -500,00 € », sans couleur

### Requirement: RG-245 Message des lignes à corriger
Lorsqu'au moins une ligne a un motif (RG-246), la liste des lignes SHALL afficher au-dessus des chiffres clés « <n> lignes demandent votre intervention. Leurs chiffres et ceux du portefeuille peuvent être inexacts ou absents. », au singulier « 1 ligne demande votre intervention. Ses chiffres et ceux du portefeuille peuvent être inexacts ou absents. » Le message n'a pas de bouton pour le fermer : il disparaît quand plus aucune ligne n'a de motif.

#### Scenario: Deux lignes concernées
- **WHEN** la ligne Alpha a un événement de titres en attente, la division de NVIDIA Corp. n'a pas de ratio et l'utilisateur ouvre la liste des lignes
- **THEN** « 2 lignes demandent votre intervention. Leurs chiffres et ceux du portefeuille peuvent être inexacts ou absents. » est affiché au-dessus des chiffres clés

#### Scenario: Dernière ligne corrigée
- **WHEN** NVIDIA Corp. est la seule ligne concernée et l'utilisateur enregistre le ratio de sa division, puis ferme le panneau
- **THEN** la liste des lignes n'affiche plus le message

### Requirement: RG-246 Motifs d'intervention sur une ligne
Sous ce message, chaque ligne concernée SHALL être présentée par « <instrument> : <motifs> », séparés par « ; », dans cet ordre : « <n> événement(s) de titres non pris en compte » (RG-223), « division à renseigner » (RG-09), « nombre d'actions à vérifier » (RG-231), vente à 0,00 € (RG-270), « plus d'actions vendues que détenues » (RG-247, RG-271), « division du <date> absente de vos opérations » (RG-249) et, pour une ligne détenue, « aucun cours connu » (RG-11).

#### Scenario: Ligne avec deux motifs
- **WHEN** la ligne détenue Alpha a un événement de titres en attente et aucun cours connu
- **THEN** le message affiche « Alpha : 1 événement de titres non pris en compte ; aucun cours connu »

#### Scenario: Opération exclue
- **WHEN** la ligne Sanofi a un dividende exclu du calcul et aucun motif
- **THEN** Sanofi ne figure pas dans le message

### Requirement: RG-247 Plus d'actions vendues que détenues
Une ligne à laquelle il manque au moins 0,01 action, c'est-à-dire dont la quantité détenue (RG-09) est inférieure ou égale à -0,01, SHALL avoir le motif « plus d'actions vendues que détenues », sauf si elle a déjà un événement de titres en attente, une division sans ratio ou un nombre d'actions à vérifier, qui peuvent en être la cause.

#### Scenario: Achat jamais importé
- **WHEN** la ligne Alpha n'a qu'une vente de 600 actions
- **THEN** le message affiche « Alpha : plus d'actions vendues que détenues » et la ligne garde le statut « Soldée »

### Requirement: RG-248 Accès à une ligne à corriger
Dans le message de RG-245, le nom de chaque instrument SHALL ouvrir le panneau de la ligne, comme dans le tableau (RG-79, RG-82). Par exception à RG-80, à la fermeture du panneau, la sélection clavier revient sur ce nom dans le message, déplié si besoin (RG-250), ou, si la ligne n'y figure plus, sur son nom dans le tableau ; si la recherche ou la période (RG-290) masque la ligne, sur le champ « Rechercher une ligne ».

#### Scenario: Ouvrir une ligne masquée par la recherche
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur « Alpha » dans le message
- **THEN** le panneau d'Alpha s'affiche par-dessus la liste, qui reste filtrée sur Sanofi

### Requirement: RG-249 Division des cours en ligne absente des opérations signalée
Une ligne détenue dont la frise signale une division présente dans les cours en ligne mais absente des opérations (RG-189) SHALL avoir le motif « division du <date> absente de vos opérations », à la même date, sauf si elle a déjà un événement de titres en attente.

#### Scenario: Division manquante dans l'export
- **WHEN** la source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne, toujours détenue, n'a aucune division d'actions
- **THEN** le message affiche « NVIDIA Corp. : division du 10/06/2024 absente de vos opérations »

### Requirement: RG-250 Nombreuses lignes à corriger
Au-delà de 5 lignes concernées, le message SHALL n'afficher d'abord que les 5 premières, suivies d'un bouton « Afficher les <k> autres lignes », ou « Afficher l'autre ligne » s'il n'en reste qu'une. Un clic montre toutes les lignes sans rechargement ; le bouton disparaît et la sélection clavier passe sur le nom de la sixième. Les lignes détenues viennent avant les lignes soldées ; dans chaque groupe, elles sont triées par nom d'instrument, puis par code ISIN.

#### Scenario: Douze lignes concernées
- **WHEN** 12 lignes ont un motif et l'utilisateur ouvre la liste des lignes
- **THEN** le message annonce 12 lignes, en présente 5 et propose « Afficher les 7 autres lignes »

### Requirement: RG-251 Message déplié conservé
Une fois toutes les lignes du message affichées (RG-250), elles SHALL le rester tant que l'utilisateur reste sur la liste des lignes : ouverture, saisie et fermeture d'un panneau, « Actualiser les cours », « Importer », tri, recherche et rechargement compris. Le message est de nouveau limité à 5 lignes quand l'utilisateur revient d'une autre page du menu ou clique sur « Lignes ».

#### Scenario: Corriger les lignes l'une après l'autre
- **WHEN** 12 lignes ont un motif, l'utilisateur les affiche toutes, ouvre la huitième, corrige son seul motif et ferme le panneau
- **THEN** le message présente les 11 lignes restantes, sans bouton « Afficher les 6 autres lignes »

### Requirement: RG-76 Chiffres clés et message indépendants de la recherche
Les chiffres clés (RG-61), la date des derniers cours (RG-63), les mentions « Cours du <date> » (RG-64) et le message des lignes à corriger (RG-245) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours. Seule une période choisie écarte des lignes des chiffres clés (RG-288).

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les sept chiffres clés affichent les mêmes valeurs qu'avant la recherche

#### Scenario: Message pendant une recherche
- **WHEN** la ligne Alpha a un événement de titres en attente, l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée dans le tableau
- **THEN** le message des lignes à corriger présente toujours Alpha

### Requirement: RG-252 Saisie des actions reçues lors d'une scission
Dans les opérations importées, une « Scission ou distribution de BSA » non exclue SHALL avoir un bouton « Saisir les actions reçues », ou « Modifier les actions reçues » une fois saisies. Il ouvre la boîte de dialogue « Actions reçues le <date> », avec les champs « Titre reçu » (RG-253), « Nom du titre » et « Code ISIN » (RG-254), « Nombre d'actions reçues », et le bouton « Enregistrer ». Le message de succès est « Actions reçues enregistrées. »

#### Scenario: Scission suivie d'une vente
- **WHEN** la ligne Gamma détient 60 actions, la ligne Delta n'a qu'une vente de 12 actions et l'utilisateur saisit, pour la scission de Gamma du 12/06/2023, le titre Delta et 12 actions
- **THEN** « Actions reçues enregistrées. » est affiché en haut du panneau de Gamma, dont la scission n'est plus signalée, et Delta n'a plus le motif « plus d'actions vendues que détenues »

### Requirement: RG-253 Titre reçu
Le champ « Titre reçu » SHALL proposer, sans choix initial, tous les titres connus sous la forme « <instrument> · <code ISIN> », y compris celui de l'événement et les anciens titres (RG-228), ces derniers suivis de « (ancien titre) », puis « Un titre absent de la liste » (RG-254).

#### Scenario: Scission inscrite sur le titre reçu
- **WHEN** le courtier a inscrit la scission sur la ligne Delta elle-même, qui n'a sinon qu'une vente de 12 actions, et l'utilisateur y choisit le titre Delta et saisit 12 actions
- **THEN** la ligne Delta est « Soldée », avec une quantité de 0, et ni la scission ni la vente ne sont plus signalées

### Requirement: RG-254 Titre reçu absent de la liste
Les champs « Nom du titre » et « Code ISIN », toujours affichés, SHALL porter l'aide « Seulement pour un titre absent de la liste. » Avec ce choix, l'enregistrement crée la ligne du titre, sans opération ni symbole ; son cours est cherché par son code ISIN (RG-16). Le prochain import contenant ce code ISIN y rattache ses opérations (RG-05) et remplace le nom et le symbole comme après une suppression (RG-36, RG-39).

#### Scenario: Actions reçues jamais négociées
- **WHEN** aucune opération de Delta n'est importée et l'utilisateur saisit, pour la scission de Gamma, « Un titre absent de la liste », le nom « Delta », son code ISIN et 12 actions
- **THEN** la liste des lignes contient Delta, « 12 actions », avec le motif « aucun cours connu » jusqu'à l'actualisation des cours

### Requirement: RG-255 Quantités après une scission
À la date de la scission, le nombre d'actions reçues saisi SHALL s'ajouter à la quantité détenue du titre reçu, en même temps que les achats du jour (RG-225) : après les divisions et les effets, avant les ventes. La quantité détenue du titre d'origine est inchangée.

#### Scenario: Actions reçues puis vendues
- **WHEN** Gamma détient 60 actions, 12 Delta reçues le 12/06/2023 sont saisies et Delta a une vente de 12 actions le 15/09/2023
- **THEN** Gamma détient toujours 60 actions, et Delta est « Soldée », avec une période de détention du 12/06/2023 au 15/09/2023

### Requirement: RG-256 Actions reçues sans prix d'achat
Les actions reçues lors d'une scission SHALL n'avoir ni prix d'achat ni valeur à leur réception : la saisie n'ajoute aucun flux, ni à la ligne du titre d'origine, dont tous les chiffres sont inchangés, ni à celle du titre reçu. Le produit de leur vente et leur valeur actuelle sont donc entièrement du gain (RG-59).

#### Scenario: Actions vendues
- **WHEN** 12 Delta reçues de Gamma sont saisies et la seule opération de Delta est leur vente pour 330,00 €
- **THEN** Delta a un « Total investi » de 0,00 €, un gain de « +330,00 € » et une performance annualisée « — »

#### Scenario: Actions encore détenues
- **WHEN** Gamma a un achat de 3 000,00 € et une valeur actuelle de 2 900,00 €, et 12 Delta reçues, sans aucune opération, sont cotées 27,50 €
- **THEN** Delta a une valeur actuelle et un gain de 330,00 €, et le chiffre clé « Gain total » passe de « -100,00 € » à « +230,00 € »

### Requirement: RG-257 Saisie des actions reçues refusée
Une saisie de RG-252 ou RG-266 SHALL être refusée, sans rien enregistrer, avec, sous le champ concerné, « Choisissez un titre de la liste. », « Le nombre d'actions doit être un nombre strictement positif. », « Saisissez le nom du titre, en 255 caractères au maximum. », « Code ISIN incorrect : vérifiez ses 12 caractères. » ou « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

#### Scenario: Titre déjà connu
- **WHEN** Delta a déjà une ligne et l'utilisateur choisit « Un titre absent de la liste » puis saisit le code ISIN de Delta
- **THEN** la boîte de dialogue reste ouverte avec « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

#### Scenario: Nombre d'actions gratuites nul
- **WHEN** l'utilisateur saisit 0 pour l'« Émission d'actions gratuites » de Gamma
- **THEN** la boîte de dialogue reste ouverte avec « Le nombre d'actions doit être un nombre strictement positif. »

### Requirement: RG-258 Annulation des actions reçues
Un événement dont les actions reçues sont saisies (RG-252, RG-266) SHALL avoir un bouton « Annuler les actions reçues » à la place de « Marquer comme traité ». Un clic, sans confirmation, retire ces actions et remet l'événement en attente, avec « Actions reçues annulées. » Si l'annulation ou un changement de titre laisse une ligne sans opération ni action reçue, elle est supprimée et le message suivi de « Ligne supprimée, faute d'opération : <instrument>. », sans doubler le point final du nom.

#### Scenario: Ligne créée par la saisie
- **WHEN** la ligne Delta a été créée par la saisie des 12 actions reçues de Gamma, n'a aucune opération, et l'utilisateur clique sur « Annuler les actions reçues »
- **THEN** « Actions reçues annulées. Ligne supprimée, faute d'opération : Delta. » est affiché dans le panneau de Gamma et Delta n'est plus dans la liste

### Requirement: RG-259 Libellé d'un événement dont les actions reçues sont saisies
Partout où RG-242 complète un libellé, un événement dont les actions reçues sont saisies (RG-252, RG-266) SHALL être suivi de « (<n> actions <titre reçu> reçues) », ou de « (<n> actions reçues) » si le titre reçu est celui de l'événement, au singulier selon RG-109.

#### Scenario: Opérations importées de l'ancien titre
- **WHEN** 12 Delta reçues de Gamma sont saisies et l'utilisateur ouvre le panneau de Gamma
- **THEN** les opérations importées affichent « Scission ou distribution de BSA (12 actions Delta reçues) »

#### Scenario: Actions gratuites
- **WHEN** 90 actions gratuites sont saisies pour Gamma et l'utilisateur ouvre son panneau
- **THEN** les opérations importées affichent « Émission d'actions gratuites (90 actions reçues) »

### Requirement: RG-260 Actions reçues dans le panneau du titre reçu
Le panneau d'une ligne qui a reçu des actions d'une autre ligne SHALL afficher, après la section éventuelle « Anciens titres » (RG-230), la section « Actions reçues lors d'une scission » : par date, puis par nom et code ISIN du titre d'origine, « <n> actions reçues de <titre d'origine> · <code ISIN> le <date> » (singulier : RG-109), puis « Pour modifier ou annuler, ouvrez la ligne du titre d'origine. »

#### Scenario: Panneau du titre reçu
- **WHEN** 12 Delta reçues de Gamma, de code ISIN FR0000000003, sont saisies au 12/06/2023 et l'utilisateur ouvre le panneau de Delta
- **THEN** la section affiche « 12 actions reçues de Gamma · FR0000000003 le 12/06/2023 »

### Requirement: RG-261 Actions reçues sur la frise
Sur la frise d'une ligne qui a reçu des actions d'une autre ligne, chaque réception SHALL avoir à sa date un point gris, comme un événement de titres sans montant (RG-167), avec l'infobulle « <n> actions reçues de <titre d'origine> », une ligne par réception dans l'ordre de RG-260. Ce point compte pour l'axe (RG-166). Sur la frise du titre d'origine, le point de la scission est inchangé.

#### Scenario: Frise du titre reçu
- **WHEN** 12 Delta reçues de Gamma le 12/06/2023 sont saisies et Delta a une vente totale le 15/09/2023
- **THEN** la frise de Delta va du 12/06/2023 au 15/09/2023 et l'infobulle de son premier point affiche « 12/06/2023 » puis « 12 actions reçues de Gamma »

### Requirement: RG-263 Aide à la saisie des actions reçues
La boîte de dialogue de RG-252 SHALL afficher « Une seule saisie par scission : si le courtier l'a inscrite plusieurs fois, marquez les autres lignes comme traitées. », sous « Titre reçu » « Si la scission est inscrite sur le titre reçu lui-même, choisissez ce titre. » et sous le nombre « Ne comptez pas les rompus versés en argent. »

#### Scenario: Scission en plusieurs lignes
- **WHEN** la scission de Gamma compte une ligne sans montant et trois lignes de 11,40 €, -11,39 € et 11,41 €, et l'utilisateur saisit 12 Delta sur la première puis marque les autres comme traitées
- **THEN** Delta a reçu 12 actions, le « Total perçu » de Gamma compte toujours 11,42 € de rompus et plus aucun événement n'est signalé

### Requirement: RG-265 Avertissement sur les BSA encore détenus
La boîte de dialogue de RG-252 SHALL afficher « Des BSA encore détenus n'ont pas de cours en ligne : une fois saisis, la valeur, le gain et la performance du portefeuille afficheraient « — ». Marquez plutôt la scission comme traitée. » La saisie reste possible.

#### Scenario: BSA encore détenus
- **WHEN** l'utilisateur ouvre la saisie pour une distribution de 60 BSA de Gamma, qu'il détient encore, lit l'avertissement, clique sur « Annuler » puis sur « Marquer comme traité »
- **THEN** la scission n'est plus signalée et les chiffres clés du portefeuille sont inchangés

### Requirement: RG-264 Ligne sans opération importée
Le panneau d'une ligne sans aucune opération SHALL afficher « Aucune opération importée pour cette ligne. » sous le titre « Opérations importées », à la place du tableau.

#### Scenario: Ligne créée par une scission
- **WHEN** la ligne Delta a été créée par la saisie d'actions reçues et l'utilisateur ouvre son panneau
- **THEN** « Aucune opération importée pour cette ligne. » est affiché sous « Opérations importées » et la section « Actions reçues lors d'une scission » présente les actions reçues

### Requirement: RG-266 Saisie des actions gratuites reçues
Dans les opérations importées, une « Émission d'actions gratuites » non exclue SHALL avoir un bouton « Saisir les actions reçues », ou « Modifier les actions reçues » une fois saisies. Il ouvre la boîte de dialogue « Actions gratuites reçues le <date> », avec le seul champ « Nombre d'actions reçues » et le bouton « Enregistrer ». Le titre reçu est toujours celui de l'événement. Le message de succès est « Actions reçues enregistrées. »

#### Scenario: Actions gratuites reçues
- **WHEN** la ligne Gamma détient 80 actions et l'utilisateur saisit 90 pour son « Émission d'actions gratuites » du 12/06/2023
- **THEN** « Actions reçues enregistrées. » est affiché en haut du panneau, Gamma détient 170 actions et l'événement n'est plus signalé

### Requirement: RG-267 Quantité et chiffres après une émission d'actions gratuites
À la date de l'événement, le nombre saisi SHALL s'ajouter à la quantité détenue du titre de l'événement, en même temps que les achats du jour (RG-225). Ces actions n'ont ni prix d'achat ni valeur à leur réception : la saisie n'ajoute aucun flux. Le montant éventuel de l'événement reste un flux (RG-217).

#### Scenario: Vente de toutes les actions puis rachat
- **WHEN** Gamma a 80 actions achetées 1 600,00 €, 90 actions gratuites saisies au 12/06/2023, une vente de 170 actions pour 2 550,00 € le 17/06/2024 et un achat de 50 actions pour 800,00 € le 16/09/2024
- **THEN** Gamma détient 50 actions, son « Total investi » est de 2 400,00 € et une période de détention finit le 17/06/2024

### Requirement: RG-268 Aide à la saisie des actions gratuites
La boîte de dialogue de RG-266 SHALL afficher « Une seule saisie par émission : si le courtier l'a inscrite plusieurs fois, marquez les autres lignes comme traitées. » et, sous le nombre, « Indiquez seulement les actions nouvelles, pas le total détenu. Ne comptez pas les rompus versés en argent. »

#### Scenario: Émission en deux lignes
- **WHEN** l'émission de Gamma compte une ligne du 12/06/2023 sans montant et une ligne du 14/06/2023 de 4,10 €, et l'utilisateur saisit 90 actions sur la première puis marque la seconde comme traitée
- **THEN** Gamma a reçu 90 actions, son « Total perçu » compte les 4,10 € et plus aucun événement n'est signalé

### Requirement: RG-269 Actions gratuites comparées aux divisions des cours en ligne
Pour RG-187 et RG-189, les actions gratuites reçues un même jour (RG-266) SHALL compter comme une division d'actions si une division publiée à 7 jours près concorde : la quantité détenue la veille, multipliée par le ratio publié, donne cette quantité plus les actions reçues, à moins d'une action près. Le ratio publié est alors utilisé. Sans concordance, RG-188 ne s'applique pas : la valeur de la ligne est tracée sans recalage.

#### Scenario: Émission publiée comme une division
- **WHEN** Gamma détient 80 actions, 90 actions gratuites sont saisies au 14/06/2023, la source publie une division de ratio 2,13 le 12/06/2023 et Gamma est cotée 10,00 € du 12/06 au 14/06/2023
- **THEN** la valeur de la ligne vaut 1 704,00 € les 12/06 et 13/06/2023, puis 1 700,00 € le 14/06/2023, et aucune division n'est signalée comme absente des opérations

#### Scenario: Émission non publiée
- **WHEN** les mêmes actions sont saisies et la source ne publie aucune division
- **THEN** la courbe de la valeur de la ligne est tracée, sans message sur une division

### Requirement: RG-270 Vente à 0,00 € sans achat équivalent
Une ligne SHALL avoir le motif « vente à 0,00 € du <date> sans achat équivalent » si, un même jour, ses ventes d'un montant de 0,00 € portent au total sur au moins 0,01 action de plus que ses achats et transferts entrants d'un montant de 0,00 €. <date> est celle du premier jour concerné. Ce motif s'ajoute aux autres motifs de la ligne.

#### Scenario: Transfert sortant
- **WHEN** la ligne Alpha a un achat de 10 actions pour -1 000,00 € le 05/01/2021 et une vente de 10 actions pour 0,00 € le 12/06/2023
- **THEN** le message affiche « Alpha : vente à 0,00 € du 12/06/2023 sans achat équivalent »

#### Scenario: Transfert entre deux comptes
- **WHEN** l'utilisateur importe ensuite le fichier de son autre compte, qui contient un achat de 10 actions Alpha pour 0,00 € le 12/06/2023
- **THEN** Alpha ne figure plus dans le message

### Requirement: RG-271 Plus d'actions vendues que détenues à une date passée
Une ligne dont la quantité détenue (RG-09) à la fin d'au moins un jour a été inférieure ou égale à -0,01 SHALL avoir le motif « plus d'actions vendues que détenues le <date> », <date> étant celle du premier de ces jours, sauf si elle a déjà le motif de RG-247, un événement de titres en attente, une division sans ratio ou un nombre d'actions à vérifier.

#### Scenario: Vente puis rachat
- **WHEN** la ligne Alpha a, pour seules opérations, une vente de 10 actions le 01/03/2024 et un achat de 25 actions le 03/06/2024
- **THEN** le message affiche « Alpha : plus d'actions vendues que détenues le 01/03/2024 » et la ligne garde le statut « Détenue »

### Requirement: RG-272 Vente à 0,00 € expliquée dans le panneau
Le panneau d'une ligne qui a le motif de RG-270 SHALL afficher sous son en-tête, après les mentions éventuelles de RG-220 et RG-231, « La vente à 0,00 € du <date> n'a pas d'achat équivalent ce jour-là : elle compte comme une perte. Si vous avez transféré ces actions sur un autre de vos comptes, importez aussi ses opérations. Sinon, excluez la vente du calcul : ces actions compteront comme encore détenues. »

#### Scenario: Vente exclue
- **WHEN** Alpha a un achat de 10 actions pour -1 000,00 € et une vente de 10 actions pour 0,00 € sans achat équivalent, et l'utilisateur clique sur « Exclure » pour la vente
- **THEN** ce texte n'est plus affiché, Alpha est « Détenue » avec une quantité de 10 et n'a plus le motif de RG-270

### Requirement: RG-299 Mise en avant de la valeur et du gain
Dans le bloc des chiffres clés (RG-61), la valeur actuelle SHALL être écrite plus grand que tout autre chiffre et le gain figurer en dessous dans une pastille verte s'il est positif, rouge s'il est négatif, neutre s'il est nul ou « — » (RG-62). « Total investi », « Total perçu » et « Argent net engagé » sont écrits en petit, en bas du bloc, sous un trait.

#### Scenario: Portefeuille en gain
- **WHEN** la valeur actuelle du portefeuille est de 12 000,00 € et son gain de 1 500,00 €
- **THEN** « 12 000,00 € » est le chiffre le plus grand du bloc et « +1 500,00 € » est affiché en dessous dans une pastille verte

### Requirement: RG-300 Barres de performance du portefeuille
Sous les chiffres clés « Performance annualisée » et « CW8 à flux identiques » SHALL figurer une barre horizontale, de longueur proportionnelle à la valeur affichée. Les deux barres partent du même zéro, à la même échelle, vers la droite pour une valeur positive, vers la gauche pour une valeur négative ; la plus grande étendue occupe toute la place. Une valeur affichée « 0,00 % » n'a pas de barre.

#### Scenario: Portefeuille plus performant que le CW8
- **WHEN** « Performance annualisée » affiche « 12,00 % » et « CW8 à flux identiques » « 8,00 % »
- **THEN** la barre de la performance occupe toute la place et celle du CW8 les deux tiers

#### Scenario: Portefeuille en perte
- **WHEN** « Performance annualisée » affiche « -3,00 % » et « CW8 à flux identiques » « 6,00 % »
- **THEN** la barre de la performance part du zéro vers la gauche et celle du CW8 vers la droite, deux fois plus longue

### Requirement: RG-301 Performance du portefeuille sans comparaison
Si « Performance annualisée » ou « CW8 à flux identiques » affiche « — » (RG-15, RG-108), les deux barres de RG-300 SHALL être absentes ; les chiffres et leurs mentions restent affichés.

#### Scenario: Cours du CW8 inconnu
- **WHEN** « Performance annualisée » affiche « 6,00 % » et « CW8 à flux identiques » « — », suivi de « Cours du CW8 inconnu au 05/01/2009 »
- **THEN** ces textes sont affichés, sans aucune barre

### Requirement: RG-302 Barre de rendement d'une ligne
Dans la liste des lignes, sous chaque rendement (RG-85, RG-293) SHALL figurer une barre partant d'un trait central, verte vers la droite s'il est positif, rouge vers la gauche s'il est négatif. Sa longueur est proportionnelle au rendement affiché : une moitié entière correspond au plus grand rendement, en valeur absolue, de toutes les lignes de la liste, y compris celles que la recherche écarte, sans celles que masque la période (RG-290).

#### Scenario: Un gain et une perte
- **WHEN** les seules lignes, Alpha et Beta, ont un rendement total de 40,00 % et de -20,00 %
- **THEN** sous « Rendement total », la barre d'Alpha, verte, occupe toute la moitié droite et celle de Beta, rouge, la moitié de la partie gauche

#### Scenario: Recherche
- **WHEN** dans le même cas, l'utilisateur recherche « beta » et seule Beta est affichée
- **THEN** la barre de Beta garde la même longueur

### Requirement: RG-303 Rendement nul, absent ou très petit
Un rendement affiché « 0,00 % » SHALL n'avoir que le trait central de RG-302, et un rendement « — » ni trait ni barre. Tout autre rendement a une barre visible, même très petit face au plus grand.

#### Scenario: Ligne sans rendement connu
- **WHEN** la ligne Gamma affiche « — » en « Rendement total »
- **THEN** sa case ne contient que « — », sans trait ni barre

#### Scenario: Ligne écrasée par une autre
- **WHEN** Alpha a un rendement total de 2 000,00 % et Beta de 0,50 %
- **THEN** Beta a une barre verte très courte, mais visible

### Requirement: RG-304 Pastille d'initiales
Devant le nom de chaque instrument, la liste des lignes SHALL afficher une pastille ronde contenant les deux premières lettres ou chiffres de ce nom, en majuscules, sans compter les espaces ni les signes. Un nom qui n'en a qu'un n'en affiche qu'un ; un nom qui n'en a aucun, les deux premières lettres du code ISIN. Un nom annoté par le courtier suit RG-310.

#### Scenario: Nom courant
- **WHEN** la liste contient la ligne « Alpha »
- **THEN** la pastille placée devant « Alpha » contient « AL »

#### Scenario: Nom commençant par un signe
- **WHEN** la liste contient la ligne « *3 Beta »
- **THEN** sa pastille contient « 3B »

### Requirement: RG-310 Initiales d'un nom annoté par le courtier
Pour un nom commençant par « *Delisted » ou « **See », les initiales (RG-304) SHALL venir du texte placé après la première parenthèse ouvrante, jusqu'à sa fermeture ou, sans elle, jusqu'à la fin du nom. Sans parenthèse, ou si ce texte n'a ni lettre ni chiffre, elles viennent du nom entier. Le nom affiché à côté ne change pas.

#### Scenario: Action retirée de la cote
- **WHEN** la liste contient la ligne « *Delisted 20250101 (Alpha SA) »
- **THEN** sa pastille contient « AL » et le nom affiché reste « *Delisted 20250101 (Alpha SA) »

#### Scenario: Parenthèses dans un nom ordinaire
- **WHEN** la liste contient la ligne « Alpha (Class A) »
- **THEN** sa pastille contient « AL », tiré du début du nom

### Requirement: RG-305 Couleur de la pastille d'initiales
La couleur de la pastille d'initiales SHALL dépendre du seul code ISIN de la ligne, parmi six couleurs : elle est la même à chaque visite, quels que soient le tri, la recherche, la période et les cours. Elle n'a aucune signification et n'est ni verte, ni rouge, ni celle d'une pastille de statut (RG-109). Plusieurs lignes peuvent avoir la même couleur.

#### Scenario: Visite suivante
- **WHEN** l'utilisateur trie la liste, actualise les cours, puis rouvre la liste le lendemain
- **THEN** la pastille d'Alpha a la même couleur que la veille

### Requirement: RG-306 Largeur de la colonne « Instrument »
Sur une fenêtre d'au moins 1024 pixels de large, la colonne « Instrument » de la liste des lignes SHALL faire au moins 256 pixels de large. Sur un écran de 360 pixels, elle occupe au plus 55 % de sa largeur, pastille comprise. Un nom trop long passe à la ligne, sans jamais être tronqué.

#### Scenario: Fenêtre de 1024 pixels, menu ouvert
- **WHEN** la fenêtre fait 1024 pixels de large, le menu latéral est ouvert et l'utilisateur ouvre la liste des lignes
- **THEN** la colonne « Instrument » fait au moins 256 pixels et les neuf colonnes restent accessibles en faisant défiler le tableau dans son cadre

### Requirement: RG-307 Montants non coupés
Dans les chiffres clés (RG-61) et le tableau de la liste des lignes, un nombre SHALL toujours être sur la même ligne que son signe et que le « € », le « % » ou le « pts » qui le suit, à partir de 360 pixels de large.

#### Scenario: Chiffres clés sur téléphone
- **WHEN** la valeur actuelle est de 1 234 567,89 € et l'utilisateur ouvre la liste des lignes sur un écran de 360 pixels de large
- **THEN** « 1 234 567,89 € » est affiché en entier sur une seule ligne, sans défilement horizontal de la page
