# Spec Delta

## ADDED Requirements

### Requirement: RG-215 Événements en argent
L'application SHALL importer comme événements en argent, sans ajouter ni retirer d'action, les événements « Dividende en espèces », « Réinvestissement de dividendes », « Dividende optionnel », « Dividende en espèces - Contre-passation », « Remboursement de prime d'émission » et « Remboursement de capital » de l'export « Opérations sur titres ». Chacun est un flux de sa ligne, à sa date et à son montant signé (RG-06).

#### Scenario: Remboursement de capital et sa taxe
- **WHEN** l'utilisateur importe deux « Remboursement de capital » du 12/06/2025 de la ligne Alpha, l'un de 50,00 €, l'autre de -7,50 €
- **THEN** la ligne Alpha a deux flux au 12/06/2025, de 50,00 € et de -7,50 €, et sa quantité détenue est inchangée

#### Scenario: Réinvestissement de dividendes
- **WHEN** la ligne Alpha détient 20 actions et l'utilisateur importe un « Réinvestissement de dividendes » de 23,70 €
- **THEN** la ligne Alpha a un flux de 23,70 € et détient toujours 20 actions

### Requirement: RG-216 Événements de titres conservés sans effet sur les quantités
L'application SHALL importer et conserver comme événements de titres les événements « Fusion », « Regroupement d'actions », « Scission ou distribution de BSA », « Scission ou distribution de BSA - Contre-passation », « Change » et « Place boursière » de l'export « Opérations sur titres ». Un événement de titres ne modifie ni la quantité détenue (RG-09), ni le statut, ni les périodes de détention.

#### Scenario: Fichier contenant une fusion
- **WHEN** l'utilisateur importe un export « Opérations sur titres » jamais importé, d'un « Dividende en espèces » et d'une « Fusion » au montant de 0
- **THEN** le message « 2 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

#### Scenario: Regroupement d'une ligne détenue
- **WHEN** la ligne Alpha détient 1 000 actions et l'utilisateur importe un « Regroupement d'actions » de cette ligne
- **THEN** la ligne Alpha affiche toujours 1 000 actions

### Requirement: RG-217 Part en argent d'un événement de titres
Un événement de titres (RG-216) dont le montant n'est pas nul SHALL être aussi un flux de sa ligne, à sa date et à son montant signé (RG-06). Si son montant est 0, vide ou « - », il n'a pas de montant et n'est pas un flux.

#### Scenario: Scission corrigée le même jour
- **WHEN** l'utilisateur importe pour la ligne Alpha, au 03/03/2025, une « Scission ou distribution de BSA » de 3,20 €, sa « Contre-passation » de -3,20 € et une nouvelle « Scission ou distribution de BSA » de 3,45 €
- **THEN** les trois flux sont conservés et le « Total perçu » de la ligne augmente de 3,45 €

#### Scenario: Scission sans part en argent
- **WHEN** l'utilisateur importe une « Scission ou distribution de BSA » dont le montant est 0
- **THEN** l'événement est importé sans montant et la ligne n'a pas de nouveau flux

### Requirement: RG-218 Nom annoté par le courtier
Une opération dont le nom d'instrument commence par « * » (« **See Alpha », « *Delisted Alpha ») SHALL ne modifier ni le nom ni le symbole, même absent, d'une ligne dont le nom ne commence pas par « * ». À l'inverse, une opération au nom sans « * » remplace un nom qui commence par « * » et, si elle en a un, le symbole, quelle que soit sa date. Entre deux noms commençant par « * », RG-05, RG-36, RG-39 et RG-40 s'appliquent ; sinon, cette règle prime sur elles.

#### Scenario: Titre radié après la vente
- **WHEN** la ligne « Alpha » a une vente de 2024 et l'utilisateur importe une « Fusion » de 2025 nommée « *Delisted Alpha »
- **THEN** la ligne s'affiche toujours « Alpha »

## MODIFIED Requirements

### Requirement: RG-01 Import d'un export du courtier
L'application SHALL proposer un bouton « Importer » qui accepte un ou plusieurs (RG-51) fichiers Excel (.xlsx) d'export « Opérations » ou « Opérations sur titres », chacun reconnu à ses en-têtes de colonnes. Les opérations importées sont « Acheter », « Vendre » et « Transfert entrant » pour le premier, « Division d'actions », les événements en argent (RG-215) et les événements de titres (RG-216) pour le second. Les colonnes supplémentaires d'un export sont ignorées.

#### Scenario: Import d'un export « Opérations »
- **WHEN** l'utilisateur importe un export « Opérations » contenant 9 opérations jamais importées
- **THEN** les 9 opérations sont enregistrées et le message « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-05 Rattachement à une ligne par code ISIN
Chaque opération importée SHALL être rattachée à la ligne de son code ISIN ; la ligne est créée à la première opération de cet ISIN et reste unique, même après une vente totale suivie d'un rachat. Le nom affiché est celui de l'instrument de l'opération la plus récente, sauf après la suppression d'un import (RG-36, RG-40) ou si ce nom est annoté par le courtier (RG-218).

#### Scenario: Deux achats du même titre
- **WHEN** deux achats portent le code ISIN FR0000120073
- **THEN** ils sont rattachés à la même ligne « Air Liquide SA »

### Requirement: RG-06 Montant d'un flux
Le montant de chaque achat, vente et événement en argent (RG-215) SHALL être le montant en euros indiqué dans le fichier (colonne « Quantité (EUR) » ou, si elle est absente, « Montant comptabilisé (EUR) »), frais inclus, avec son signe : négatif pour un achat, positif pour une vente, l'un ou l'autre pour un événement en argent. Il est arrondi au centime. Une division d'actions n'est pas un flux d'argent.

#### Scenario: Achat d'une action en dollars
- **WHEN** l'utilisateur importe l'achat de 5 NVIDIA Corp. à 200,00 USD avec un montant de -925,30 EUR
- **THEN** le flux de la ligne est de -925,30 €

#### Scenario: Dividende d'un export du PEA
- **WHEN** l'utilisateur importe un export « Opérations sur titres » sans colonne « Quantité (EUR) », dont un dividende a 100,80 dans la colonne « Montant comptabilisé (EUR) »
- **THEN** le fichier est accepté et le flux de la ligne est de 100,80 €

### Requirement: RG-21 Motifs de refus d'une opération invalide
Le <motif> du message de RG-03 SHALL être : « type d'opération « <valeur> » inconnu », « événement « <valeur> » inconnu », « code ISIN manquant », « ID d'opération manquant », « date manquante ou illisible », « quantité « <valeur> » illisible », « montant en euros manquant » (montant absent ou illisible d'un achat, d'une vente ou d'un événement en argent, ou illisible d'un événement de titres) ou « cours « <valeur> » illisible » (transfert entrant), où <valeur> est le contenu de la cellule.

#### Scenario: Événement inconnu
- **WHEN** la ligne 5 d'un export « Opérations sur titres » a pour événement « Coupon »
- **THEN** le message « Import refusé : ligne 5 du fichier, événement « Coupon » inconnu. Aucune opération n'a été importée. » est affiché
