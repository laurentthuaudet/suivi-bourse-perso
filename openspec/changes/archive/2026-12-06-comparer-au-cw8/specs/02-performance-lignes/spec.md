## ADDED Requirements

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
- **WHEN** la ligne Sumitomo Corp. a une performance annualisée de 86,13 % et une performance CW8 à flux identiques de 16,74 %
- **THEN** « Écart : +69,4 pts » est affiché en vert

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

## MODIFIED Requirements

### Requirement: RG-61 Chiffres clés du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau six chiffres clés, dans cet ordre : « Total investi », « Total perçu », « Valeur actuelle » (RG-27), « Gain total » (RG-60), « Performance annualisée » (RG-15, RG-19) et « CW8 à flux identiques » (RG-105, RG-108).

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les six chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

### Requirement: RG-76 Chiffres clés indépendants de la recherche
Les six chiffres clés (RG-61), la date des derniers cours (RG-63) et les mentions « Cours du <date> » (RG-64) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours.

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les six chiffres clés affichent les mêmes valeurs qu'avant la recherche

### Requirement: RG-83 Chiffres clés d'une ligne
Sous l'en-tête, le panneau SHALL afficher, dans cet ordre, les chiffres clés « Performance annualisée » (RG-12, RG-13, RG-19), « CW8 à flux identiques » (RG-102 à RG-104), « Rendement total » (RG-85), « Gain » (RG-59), « Capital max engagé » (RG-84) et, pour une ligne détenue seulement, « Dernier cours » (RG-86). Ils ont les mêmes valeurs que dans la liste des lignes et suivent RG-62.

#### Scenario: Ligne détenue
- **WHEN** l'utilisateur ouvre le panneau de la ligne LVMH, détenue et valorisée
- **THEN** les six chiffres clés sont affichés dans l'ordre, « Gain » ayant la même valeur que dans la liste des lignes

#### Scenario: Ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée
- **THEN** cinq chiffres clés sont affichés, sans « Dernier cours »

### Requirement: RG-95 Opération exclue ignorée par les calculs
Une opération exclue SHALL être ignorée par tous les calculs de la ligne et du portefeuille, comme si elle n'avait pas été importée : flux retenus, quantité détenue et statut, valeur actuelle et sa date, totaux, gain, performance annualisée, rendement total, capital max engagé, périodes de détention, comparaison au CW8 et chiffres clés du portefeuille. Elle compte toujours comme déjà importée (RG-04).

#### Scenario: Achat exclu
- **WHEN** la ligne LVMH a un achat de 10 actions pour -1 000,00 € en 2021 et un achat de 10 actions pour -1 500,00 € en 2024, le dernier cours est de 200,00 € et l'utilisateur exclut l'achat de 2021
- **THEN** la ligne affiche une quantité détenue de 10, un « Total investi » de 1 500,00 €, une valeur actuelle de 2 000,00 € et un gain de « +500,00 € », et le chiffre clé « Total investi » du portefeuille diminue de 1 000,00 €

#### Scenario: Division sans ratio exclue
- **WHEN** la seule division d'actions de la ligne NVIDIA Corp. n'a pas de ratio et l'utilisateur l'exclut
- **THEN** la quantité détenue n'est plus suivie de « (division à renseigner) » et la performance annualisée de la ligne et celle du portefeuille sont calculées sans elle
