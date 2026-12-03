# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: RG-19 Performance sur moins d'un an atténuée`
- TO: `### Requirement: RG-19 Mention « moins d'un an »`
- FROM: `### Requirement: RG-27 Totaux de la ligne « Total portefeuille »`
- TO: `### Requirement: RG-27 Totaux du portefeuille`

## MODIFIED Requirements

### Requirement: RG-08 Liste des lignes
L'application SHALL afficher toutes les lignes, détenues et soldées (ordre défini par RG-26), avec les colonnes « Instrument », « Quantité détenue », « Total investi », « Total perçu », « Valeur actuelle », « Gain » et « Performance annualisée ». Le code ISIN et le statut sont affichés sous le nom de l'instrument. Sans ligne, seul le message « Aucune ligne. Importez un export de votre courtier. » remplace les chiffres clés (RG-61) et le tableau.

#### Scenario: Aucune opération importée
- **WHEN** l'utilisateur ouvre la liste des lignes sans avoir rien importé
- **THEN** le message « Aucune ligne. Importez un export de votre courtier. » et le bouton « Importer » sont affichés

### Requirement: RG-11 Valeur actuelle d'une ligne détenue
La valeur actuelle d'une ligne détenue SHALL être sa quantité détenue multipliée par le dernier cours récupéré en ligne pour cette action, en euros. Elle est datée du jour de ce cours ou, si ce jour est antérieur au dernier flux de la ligne, de la date de ce dernier flux. Une ligne détenue sans aucun cours récupéré, ou ayant une division d'actions sans ratio, n'a pas de valeur actuelle : « — » est affiché. Pour une ligne soldée, la case est vide.

#### Scenario: Valorisation au dernier cours récupéré
- **WHEN** la ligne LVMH détient 2 actions et le dernier cours récupéré est de 700,00 € le 01/12/2026
- **THEN** sa valeur actuelle est de 1 400,00 €, datée du 01/12/2026

#### Scenario: Cours antérieur au dernier achat
- **WHEN** le dernier cours récupéré date du 30/11/2026 et la ligne a un achat le 01/12/2026
- **THEN** la valeur actuelle est datée du 01/12/2026 et le dernier cours affiché sur la page de la ligne (RG-28) est daté du 30/11/2026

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

## ADDED Requirements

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
