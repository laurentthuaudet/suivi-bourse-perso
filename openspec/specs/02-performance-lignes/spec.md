# 02-performance-lignes Specification

## Purpose

Donner une vision globale de la performance annualisée (XIRR) de chaque ligne du portefeuille et l'historique de ses flux d'argent.

## Requirements

### Requirement: RG-08 Liste des lignes
L'application SHALL afficher toutes les lignes, détenues et soldées (ordre défini par RG-26), avec les colonnes « Instrument », « Quantité détenue », « Total investi », « Total perçu », « Valeur actuelle », « Gain » et « Performance annualisée ». Le code ISIN et le statut sont affichés sous le nom de l'instrument. Sans ligne, seul le message « Aucune ligne. Importez un export de votre courtier. » remplace les chiffres clés (RG-61) et le tableau.

#### Scenario: Aucune opération importée
- **WHEN** l'utilisateur ouvre la liste des lignes sans avoir rien importé
- **THEN** le message « Aucune ligne. Importez un export de votre courtier. » et le bouton « Importer » sont affichés

### Requirement: RG-09 Quantité détenue
La quantité détenue d'une ligne SHALL être la somme des quantités achetées et reçues par transfert entrant, moins les quantités vendues ; chaque division d'actions multiplie la quantité détenue à sa date par le ratio saisi par l'utilisateur sur la ligne ; un achat, une vente ou un transfert daté du jour même de la division n'est pas multiplié. Tant qu'un ratio manque, la division concernée est ignorée dans le calcul et la quantité est suivie de « (division à renseigner) ».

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
- **THEN** la valeur actuelle est datée du 01/12/2026 et le dernier cours affiché sur la page de la ligne (RG-28) est daté du 30/11/2026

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

### Requirement: RG-14 Historique d'une ligne
L'application SHALL afficher, pour une ligne, l'historique de ses opérations triées par date croissante, avec pour chacune la date, le type, la quantité, le cours et le montant en euros ; pour une ligne détenue ayant une valeur actuelle, celle-ci apparaît en dernier, libellée « Valeur actuelle », avec la quantité détenue, le cours en euros et le montant.

#### Scenario: Historique d'une ligne soldée
- **WHEN** l'utilisateur ouvre l'historique de la ligne Sanofi
- **THEN** il voit dans l'ordre le transfert entrant du 05/01/2021, le dividende du 10/05/2022 et la vente du 01/03/2024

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
Pour chaque ligne, « Total investi » SHALL être la somme des montants des achats et des transferts entrants, frais inclus, affichée en positif ; « Total perçu » SHALL être la somme des montants des ventes et des dividendes.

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

### Requirement: RG-25 Libellés et cases de l'historique
Dans l'historique, le type SHALL être affiché « Achat », « Vente », « Transfert entrant », « Dividende », « Division d'actions (ratio <r>) » ou « Division d'actions (ratio à renseigner) ». La quantité d'une vente est affichée négative (ex. -30). Pour un dividende, la quantité et le cours sont vides ; pour une division, la quantité, le cours et le montant sont vides.

#### Scenario: Division renseignée dans l'historique
- **WHEN** l'utilisateur ouvre l'historique de la ligne NVIDIA Corp. dont la division a le ratio 10
- **THEN** la division apparaît avec le type « Division d'actions (ratio 10) », sans quantité, cours ni montant

### Requirement: RG-26 Tri de la liste des lignes
Les lignes détenues SHALL être affichées avant les lignes soldées. Dans chacun de ces deux groupes, elles sont triées par performance annualisée décroissante, les lignes à « — » en fin de groupe ; à performance égale, et entre lignes à « — », par nom d'instrument dans l'ordre alphabétique.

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

### Requirement: RG-28 Résumé en tête de l'historique
La page d'historique d'une ligne SHALL afficher en tête, au-dessus de la liste des opérations, le nom de l'instrument, son code ISIN, son statut, sa quantité détenue et sa performance annualisée, présentés comme dans la liste des lignes (RG-09, RG-10, RG-13, RG-19, RG-62). Pour une ligne détenue, elle affiche aussi « Dernier cours », en euros et suivi de sa date, ou « — » si aucun cours n'est connu.

#### Scenario: Résumé d'une ligne soldée
- **WHEN** l'utilisateur ouvre l'historique de la ligne Sanofi
- **THEN** il voit en tête « Sanofi », « FR0000120578 », le statut « Soldée », la quantité détenue 0 et la performance annualisée de la ligne, sans « Dernier cours »

#### Scenario: Dernier cours d'une ligne détenue
- **WHEN** la ligne LVMH est détenue et son dernier cours récupéré est de 700,00 € le 01/12/2026
- **THEN** le résumé affiche « Dernier cours : 700,00 € (01/12/2026) »

### Requirement: RG-37 Ligne supprimée
Si l'utilisateur ouvre l'historique d'une ligne qui n'existe plus, ou y enregistre un ratio de division, l'application SHALL afficher la liste des lignes avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », sans rien enregistrer.

#### Scenario: Historique resté ouvert
- **WHEN** l'historique de la ligne Sanofi est resté ouvert, la ligne a été supprimée avec son import et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

### Requirement: RG-38 Division d'actions supprimée
Si l'utilisateur enregistre le ratio d'une division d'actions qui n'existe plus sur une ligne conservée, l'application SHALL afficher l'historique de la ligne avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »

#### Scenario: Ratio saisi après la suppression de l'import
- **WHEN** l'import de la division de NVIDIA Corp. a été supprimé, la ligne est conservée et l'utilisateur enregistre le ratio 10 depuis une page restée ouverte
- **THEN** l'historique de NVIDIA Corp. est affiché avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »

### Requirement: RG-47 Ratio saisi dans une boîte de dialogue
Dans l'historique d'une ligne, chaque division d'actions SHALL avoir un bouton « Saisir le ratio » si son ratio manque, « Modifier le ratio » sinon. Il ouvre une boîte de dialogue (RG-41) intitulée « Ratio de la division du <date> », avec le champ de RG-24, prérempli du ratio actuel, et le bouton « Enregistrer ».

#### Scenario: Modifier un ratio
- **WHEN** la division du 10/06/2024 de NVIDIA Corp. a le ratio 10 et l'utilisateur clique sur « Modifier le ratio »
- **THEN** la boîte de dialogue « Ratio de la division du 10/06/2024 » s'affiche avec la valeur 10 dans le champ « Nombre d'actions obtenues pour 1 action »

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
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau cinq chiffres clés, dans cet ordre : « Total investi », « Total perçu », « Valeur actuelle » (RG-27), « Gain total » (RG-60) et « Performance annualisée » (RG-15, RG-19).

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les cinq chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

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
Dans la liste, une ligne détenue dont le dernier cours est antérieur à la date affichée sous le titre (RG-63) SHALL porter, sous sa valeur actuelle, la mention « Cours du <date> », où <date> est celle de son cours. Les autres lignes n'ont pas de mention.

#### Scenario: Un cours non actualisé
- **WHEN** « Derniers cours : 01/12/2026 » est affiché sous le titre et le dernier cours de NVIDIA Corp., détenue, date du 28/11/2026
- **THEN** la mention « Cours du 28/11/2026 » est affichée sous la valeur actuelle de NVIDIA Corp.
