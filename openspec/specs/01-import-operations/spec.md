# 01-import-operations Specification

## Purpose

Permettre à l'utilisateur d'importer les exports Excel de son courtier pour alimenter les lignes de son portefeuille avec tous leurs flux d'argent.

## Requirements

### Requirement: RG-01 Import d'un export du courtier
L'application SHALL proposer un bouton « Importer » qui accepte un fichier Excel (.xlsx) d'export « Opérations » ou « Opérations sur titres », reconnu à ses en-têtes de colonnes. Les opérations importées sont « Acheter », « Vendre », « Transfert entrant », « Dividende en espèces » et « Division d'actions ». Les colonnes supplémentaires d'un export sont ignorées.

#### Scenario: Import d'un export « Opérations »
- **WHEN** l'utilisateur importe un export « Opérations » contenant 9 opérations jamais importées
- **THEN** les 9 opérations sont enregistrées et le message « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-02 Fichier non reconnu refusé
L'application MUST refuser un fichier qui n'est pas un .xlsx ou dont les en-têtes ne correspondent à aucun des deux exports, sans rien importer, avec le message « Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. »

#### Scenario: Fichier CSV
- **WHEN** l'utilisateur importe un fichier .csv
- **THEN** le message « Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-03 Opération invalide : fichier refusé
L'application MUST refuser tout le fichier si une opération présente l'un des défauts énumérés par RG-21 (valeur manquante, inconnue ou illisible). Le message est « Import refusé : ligne <n> du fichier, <motif>. Aucune opération n'a été importée. », où <n> est le numéro de ligne affiché dans Excel (l'en-tête est la ligne 1).

#### Scenario: Type d'opération inconnu
- **WHEN** la ligne 4 d'un export « Opérations » a pour type « Coupon »
- **THEN** le message « Import refusé : ligne 4 du fichier, type d'opération « Coupon » inconnu. Aucune opération n'a été importée. » est affiché

#### Scenario: Dividende sans montant
- **WHEN** la ligne 3 d'un export « Opérations sur titres » est un « Dividende en espèces » dont le montant est « - »
- **THEN** le message « Import refusé : ligne 3 du fichier, montant en euros manquant. Aucune opération n'a été importée. » est affiché

### Requirement: RG-04 Opérations déjà importées ignorées
Lors d'un import, l'application SHALL ignorer les opérations déjà importées : une opération de l'export « Opérations » est reconnue par son ID d'opération, y compris un ID déjà rencontré plus haut dans le même fichier, une opération sur titres par sa date, son code ISIN, son événement et son montant. Pour des opérations sur titres identiques, seules celles en surnombre par rapport aux opérations identiques déjà importées sont importées.

#### Scenario: Ré-import du même fichier
- **WHEN** l'utilisateur importe une seconde fois le même export « Opérations » de 9 opérations
- **THEN** le message « 0 opération(s) importée(s), 9 déjà présente(s) ignorée(s). » est affiché

#### Scenario: Dividendes identiques en partie déjà importés
- **WHEN** un dividende du 10/05/2022 de 100,80 € sur FR0000120578 est déjà importé et le fichier en contient deux identiques
- **THEN** un seul est importé et le message « 1 opération(s) importée(s), 1 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-05 Rattachement à une ligne par code ISIN
Chaque opération importée SHALL être rattachée à la ligne de son code ISIN ; la ligne est créée à la première opération de cet ISIN et reste unique, même après une vente totale suivie d'un rachat. Le nom affiché est celui de l'instrument de l'opération la plus récente.

#### Scenario: Deux achats du même titre
- **WHEN** deux achats portent le code ISIN FR0000120073
- **THEN** ils sont rattachés à la même ligne « Air Liquide SA »

### Requirement: RG-06 Montant d'un flux
Le montant de chaque achat, vente et dividende SHALL être le montant en euros indiqué dans le fichier (colonne « Quantité (EUR) »), frais inclus, avec son signe : négatif pour un achat, positif pour une vente ou un dividende. Une division d'actions n'est pas un flux d'argent.

#### Scenario: Achat d'une action en dollars
- **WHEN** l'utilisateur importe l'achat de 5 NVIDIA Corp. à 200,00 USD avec un montant de -925,30 EUR
- **THEN** le flux de la ligne est de -925,30 €

### Requirement: RG-07 Montant d'un transfert entrant
Un « Transfert entrant » SHALL constituer un flux négatif égal à la quantité multipliée par le cours indiqué, à la date du transfert. Si le cours est dans une autre devise que l'euro, il est converti en euros au taux de change récupéré en ligne : celui du jour du transfert ou, s'il n'est pas publié ce jour-là, le dernier publié avant.

#### Scenario: Transfert entrant de 30 actions
- **WHEN** l'utilisateur importe un transfert entrant de 30 Sanofi au cours de 80,00 EUR le 05/01/2021
- **THEN** la ligne Sanofi a un flux de -2 400,00 € au 05/01/2021

#### Scenario: Transfert entrant en dollars un samedi
- **WHEN** l'utilisateur importe un transfert entrant de 10 actions au cours de 100.00 USD daté du samedi 07/03/2026, et le dernier taux publié, celui du vendredi 06/03/2026, est de 0,90 € pour 1 USD
- **THEN** la ligne a un flux de -900,00 € au 07/03/2026

### Requirement: RG-20 Fichier trop volumineux refusé
L'application MUST refuser, sans rien importer, un fichier de plus de 2 Mo (2 097 152 octets) ou de plus de 10 000 lignes, avec le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. »

#### Scenario: Fichier de 3 Mo
- **WHEN** l'utilisateur importe un fichier Excel de 3 Mo
- **THEN** le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-21 Motifs de refus d'une opération invalide
Le <motif> du message de RG-03 SHALL être : « type d'opération « <valeur> » inconnu », « événement « <valeur> » inconnu », « code ISIN manquant », « ID d'opération manquant », « date manquante ou illisible », « quantité « <valeur> » illisible », « montant en euros manquant » (achat, vente ou dividende, montant absent ou illisible) ou « cours « <valeur> » illisible » (transfert entrant), où <valeur> est le contenu de la cellule.

#### Scenario: Événement inconnu
- **WHEN** la ligne 5 d'un export « Opérations sur titres » a pour événement « Coupon »
- **THEN** le message « Import refusé : ligne 5 du fichier, événement « Coupon » inconnu. Aucune opération n'a été importée. » est affiché

### Requirement: RG-22 Aucun fichier choisi
Un clic sur « Importer » sans fichier choisi SHALL n'importer aucune opération et afficher le message « Choisissez un fichier à importer. »

#### Scenario: Import sans fichier
- **WHEN** l'utilisateur clique sur « Importer » sans avoir choisi de fichier
- **THEN** le message « Choisissez un fichier à importer. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-29 Valeur trop longue : fichier refusé
L'application MUST refuser tout le fichier, selon RG-03, si une cellule dépasse sa longueur maximale, avec le motif « code ISIN trop long (12 caractères au maximum) », « ID d'opération trop long (32 caractères au maximum) », « symbole trop long (32 caractères au maximum) » ou « nom d'instrument trop long (255 caractères au maximum) ».

#### Scenario: Code ISIN trop long
- **WHEN** la ligne 2 d'un export « Opérations » a pour code ISIN « FR00001205789 » (13 caractères)
- **THEN** le message « Import refusé : ligne 2 du fichier, code ISIN trop long (12 caractères au maximum). Aucune opération n'a été importée. » est affiché
