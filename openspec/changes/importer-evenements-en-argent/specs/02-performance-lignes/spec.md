# Spec Delta

## ADDED Requirements

### Requirement: RG-219 Événements de titres signalés dans la liste des lignes
Dans la liste des lignes, une ligne qui a au moins un événement de titres (RG-216) non exclu SHALL afficher sous le nom de l'instrument, après la mention éventuelle de RG-97, « · 1 événement de titres non pris en compte » ou « · <n> événements de titres non pris en compte ». Ses chiffres restent calculés et affichés sans tenir compte de l'effet de ces événements sur les titres.

#### Scenario: Regroupement en attente
- **WHEN** la ligne Alpha détient 1 000 actions, son dernier cours est de 5,00 € et elle a un « Regroupement d'actions » non exclu
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » et sa valeur actuelle est de 5 000,00 €

### Requirement: RG-220 Événements de titres signalés dans le panneau
Lorsque la ligne a au moins un événement de titres (RG-216) non exclu, le panneau SHALL afficher sous son en-tête (RG-28) « Événement(s) de titres non pris en compte : <n>. La quantité détenue, la valeur actuelle et la performance peuvent être inexactes. », où <n> est le nombre de ces événements.

#### Scenario: Événement exclu
- **WHEN** le seul événement de titres de la ligne Alpha est une « Fusion » sans montant et l'utilisateur clique sur « Exclure » pour elle
- **THEN** le panneau n'affiche plus « Événement(s) de titres non pris en compte : 1. […] », la mention de la liste disparaît et les chiffres de la ligne sont inchangés

### Requirement: RG-221 Libellé des autres opérations sur titres
Partout où une opération est nommée, « Dividende en espèces » SHALL s'afficher « Dividende », et tout autre événement en argent (RG-215) ou de titres (RG-216) sous son nom exact de l'export, comme « Remboursement de capital » ou « Dividende en espèces - Contre-passation ». Sa quantité et son cours sont vides ; son montant aussi s'il n'en a pas (RG-217).

#### Scenario: Remboursement et fusion
- **WHEN** la ligne Alpha a un « Remboursement de capital » de 50,00 € et une « Fusion » sans montant, et l'utilisateur ouvre son panneau
- **THEN** les opérations importées affichent « Remboursement de capital » avec « 50,00 € » et « Fusion » sans montant, toutes deux sans quantité ni cours

### Requirement: RG-222 Infobulle d'un événement sur la frise du portefeuille
Dans l'infobulle d'un point de la frise du portefeuille (RG-199), une opération au libellé de RG-221 SHALL s'afficher « <libellé> · <instrument> : <montant> » ou, sans montant, « <libellé> · <instrument> ».

#### Scenario: Remboursement et fusion le même jour
- **WHEN** le 12/06/2025, la ligne Alpha a un « Remboursement de capital » de 50,00 € et la ligne Beta un dividende de 12,00 € et une « Fusion » sans montant, dans cet ordre
- **THEN** l'infobulle du 12/06/2025 affiche « Remboursement de capital · Alpha : 50,00 € », « Dividende de Beta : 12,00 € » et « Fusion · Beta »

## MODIFIED Requirements

### Requirement: RG-23 Totaux d'une ligne
Pour chaque ligne, « Total investi » SHALL être la somme des montants des achats et des transferts entrants, frais inclus, affichée en positif ; « Total perçu » SHALL être la somme des montants signés des ventes, des événements en argent (RG-215) et des événements de titres (RG-217) ; un montant négatif le diminue.

#### Scenario: Totaux de la ligne Sanofi
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €
- **THEN** son « Total investi » est 2 400,00 € et son « Total perçu » est 2 797,30 €

### Requirement: RG-25 Libellés et cases des opérations importées
Dans les opérations importées, la colonne « Opération » SHALL afficher « Achat », « Vente », « Transfert entrant », « Dividende », « Division d'actions (ratio <r>) », « Division d'actions (ratio à renseigner) » ou un libellé de RG-221. La quantité d'une vente est affichée négative (ex. -30). Pour un dividende, la quantité et le cours sont vides ; pour une division, la quantité, le cours et le montant sont vides. Les montants sont signés et colorés comme dans les flux retenus (RG-90).

#### Scenario: Division renseignée dans l'historique
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp. dont la division a le ratio 10
- **THEN** la division apparaît dans les opérations importées avec « Division d'actions (ratio 10) », sans quantité, cours ni montant

### Requirement: RG-84 Capital max engagé
Le capital max engagé d'une ligne SHALL être le plus haut niveau atteint, dans chacune de ses périodes de détention (RG-87), par la somme des achats et transferts entrants de la période diminuée de ses ventes, chaque période partant de zéro ; les événements en argent et de titres (RG-215, RG-217) ne comptent pas. Il vaut 0,00 € sans période et affiche « — » si une division d'actions n'a pas de ratio. Il est affiché en euros avec 2 décimales.

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat de 1 000,00 €, un dividende de 100,00 €, un achat de 200,00 €, une vente totale de 1 500,00 € puis un rachat de 1 250,00 €
- **THEN** le capital max engagé est « 1 250,00 € »

#### Scenario: Vente partielle
- **WHEN** la ligne a un achat de 1 000,00 €, une vente partielle de 400,00 € puis un achat de 300,00 €, sans vente totale
- **THEN** le capital max engagé est « 1 000,00 € »

### Requirement: RG-90 Flux retenus pour le calcul
Le panneau SHALL afficher, sous le titre « Flux retenus pour le calcul », les flux des opérations non exclues de la ligne (RG-95) par date croissante, avec leur date, leur libellé (« Achat », « Vente », « Transfert entrant », « Dividende » ou celui de RG-221) et leur montant en euros, négatif en rouge, positif en vert. Pour une ligne détenue, la dernière ligne est « Valeur actuelle », à sa date et à son montant (RG-11), ou sans date avec « — » si elle n'en a pas.

#### Scenario: Ligne détenue valorisée
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025, un dividende de 26,00 € le 24/04/2025 et une valeur actuelle de 1 400,00 € datée du 01/12/2026
- **THEN** les flux retenus sont, dans l'ordre, « Achat » -1 200,00 €, « Dividende » 26,00 € et « Valeur actuelle » 1 400,00 € au 01/12/2026

#### Scenario: Division d'actions
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., qui a une division d'actions
- **THEN** la division ne figure pas dans les flux retenus pour le calcul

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

### Requirement: RG-176 Légende de la frise
Sous la frise, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende ou autre somme » et « Division ou autre événement de titres ».

#### Scenario: Ligne soldée sans division
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un transfert entrant, un dividende et une vente, sans division d'actions, et dont la valeur est tracée
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende ou autre somme », sans « Valeur actuelle » ni « Division ou autre événement de titres »

### Requirement: RG-198 Points des opérations sur la frise du portefeuille
Sous les courbes, la frise du portefeuille SHALL afficher, à chaque date, les points des opérations non exclues de ce jour, toutes lignes ayant au moins un flux retenu confondues, avec les couleurs et tailles de RG-167 ; les opérations de même couleur et de même taille partagent un seul point. Une opération exclue (RG-95) n'a pas de point.

#### Scenario: Deux achats le même jour
- **WHEN** les lignes LVMH et NVIDIA Corp. ont chacune un achat le 02/01/2025
- **THEN** la frise du portefeuille a un seul point orange au 02/01/2025

#### Scenario: Division d'une ligne sans flux retenu
- **WHEN** la ligne Alpha n'a qu'un achat exclu du 02/01/2019 et une division non exclue du 10/06/2020, et la ligne LVMH un achat du 02/01/2024
- **THEN** la frise du portefeuille n'a qu'un point, au 02/01/2024, et son axe commence le 02/01/2024

### Requirement: RG-199 Infobulle d'un point de la frise du portefeuille
Au survol d'un point, ou à son toucher, une infobulle SHALL afficher la date puis une ligne par opération non exclue de ce jour, par nom d'instrument puis dans l'ordre des opérations importées : « <libellé> de <quantité> action(s) <instrument> : <montant> », « Dividende de <instrument> : <montant> », « Division d'actions de <instrument> (ratio <r>) » ou le texte de RG-222. Au-delà de 10 opérations, les 9 premières sont suivies de « Et <n> autres opérations. »

#### Scenario: Deux achats le même jour
- **WHEN** l'utilisateur survole le point du 02/01/2025, jour d'un achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE pour -1 000,00 € et d'un achat de 10 actions NVIDIA Corp. pour -1 380,00 €
- **THEN** l'infobulle affiche « 02/01/2025 », « Achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE : -1 000,00 € » puis « Achat de 10 actions NVIDIA Corp. : -1 380,00 € »

#### Scenario: Douze dividendes le même jour
- **WHEN** l'utilisateur survole le point d'un jour où 12 lignes ont perçu un dividende
- **THEN** l'infobulle affiche la date, 9 dividendes puis « Et 3 autres opérations. »

### Requirement: RG-212 Légende de la frise du portefeuille
Sous la frise du portefeuille, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende ou autre somme » et « Division ou autre événement de titres ».

#### Scenario: Lignes toutes soldées, sans division
- **WHEN** toutes les lignes sont soldées, ont des achats, des ventes et des dividendes, sans division d'actions, et aucune n'est écartée
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende ou autre somme », sans « Valeur actuelle » ni « Division ou autre événement de titres »
