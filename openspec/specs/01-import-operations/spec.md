# 01-import-operations Specification

## Purpose

Permettre à l'utilisateur d'importer les exports Excel de son courtier pour alimenter les lignes de son portefeuille avec tous leurs flux d'argent.

## Requirements

### Requirement: RG-01 Import d'un export du courtier
L'application SHALL proposer un bouton « Importer » qui accepte un ou plusieurs (RG-51) fichiers Excel (.xlsx) d'export « Opérations » ou « Opérations sur titres », chacun reconnu à ses en-têtes de colonnes. Les opérations importées sont « Acheter », « Vendre » et « Transfert entrant » pour le premier, « Division d'actions », les événements en argent (RG-215) et les événements de titres (RG-216) pour le second. Les colonnes supplémentaires d'un export sont ignorées.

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
Chaque opération importée SHALL être rattachée à la ligne de son code ISIN ; la ligne est créée à la première opération de cet ISIN, si elle ne l'a pas déjà été par des actions reçues (RG-254), et reste unique, même après une vente totale suivie d'un rachat. Le nom affiché est celui de l'instrument de l'opération la plus récente, sauf après la suppression d'un import (RG-36, RG-40) ou si ce nom est annoté par le courtier (RG-218).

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

### Requirement: RG-07 Montant d'un transfert entrant
Un « Transfert entrant » SHALL constituer un flux négatif égal à la quantité multipliée par le cours indiqué, à la date du transfert. Si le cours est dans une autre devise que l'euro, il est converti en euros au taux de change récupéré en ligne : celui du jour du transfert ou, s'il n'est pas publié ce jour-là, le dernier publié avant.

#### Scenario: Transfert entrant de 30 actions
- **WHEN** l'utilisateur importe un transfert entrant de 30 Sanofi au cours de 80,00 EUR le 05/01/2021
- **THEN** la ligne Sanofi a un flux de -2 400,00 € au 05/01/2021

#### Scenario: Transfert entrant en dollars un samedi
- **WHEN** l'utilisateur importe un transfert entrant de 10 actions au cours de 100.00 USD daté du samedi 07/03/2026, et le dernier taux publié, celui du vendredi 06/03/2026, est de 0,90 € pour 1 USD
- **THEN** la ligne a un flux de -900,00 € au 07/03/2026

### Requirement: RG-20 Fichier trop volumineux refusé
L'application MUST refuser, sans rien importer, un fichier de plus de 2 Mo (2 097 152 octets) ou de plus de 10 000 lignes, avec le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » Un envoi de plus de 8 Mo au total relève de RG-56.

#### Scenario: Fichier de 3 Mo
- **WHEN** l'utilisateur importe un fichier Excel de 3 Mo
- **THEN** le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-21 Motifs de refus d'une opération invalide
Le <motif> du message de RG-03 SHALL être : « type d'opération « <valeur> » inconnu », « événement « <valeur> » inconnu », « code ISIN manquant », « ID d'opération manquant », « date manquante ou illisible », « quantité « <valeur> » illisible », « montant en euros manquant » (montant absent ou illisible d'un achat, d'une vente ou d'un événement en argent, ou illisible d'un événement de titres) ou « cours « <valeur> » illisible » (transfert entrant), où <valeur> est le contenu de la cellule.

#### Scenario: Événement inconnu
- **WHEN** la ligne 5 d'un export « Opérations sur titres » a pour événement « Coupon »
- **THEN** le message « Import refusé : ligne 5 du fichier, événement « Coupon » inconnu. Aucune opération n'a été importée. » est affiché

### Requirement: RG-22 Aucun fichier choisi
Dans la boîte de dialogue d'import (RG-46), un clic sur « Importer » sans fichier choisi SHALL n'importer aucune opération et afficher le message « Choisissez un fichier à importer. »

#### Scenario: Import sans fichier
- **WHEN** l'utilisateur clique sur « Importer » dans la boîte de dialogue sans avoir choisi de fichier
- **THEN** le message « Choisissez un fichier à importer. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-29 Valeur trop longue : fichier refusé
L'application MUST refuser tout le fichier, selon RG-03, si une cellule dépasse sa longueur maximale, avec le motif « code ISIN trop long (12 caractères au maximum) », « ID d'opération trop long (32 caractères au maximum) », « symbole trop long (32 caractères au maximum) » ou « nom d'instrument trop long (255 caractères au maximum) ».

#### Scenario: Code ISIN trop long
- **WHEN** la ligne 2 d'un export « Opérations » a pour code ISIN « FR00001205789 » (13 caractères)
- **THEN** le message « Import refusé : ligne 2 du fichier, code ISIN trop long (12 caractères au maximum). Aucune opération n'a été importée. » est affiché

### Requirement: RG-30 Liste des imports
L'application SHALL proposer, depuis la liste des lignes, une page « Imports » listant les imports du plus récent au plus ancien, avec les colonnes « Importé le » (date et heure de Paris), « Fichier », « Export » (« Opérations » ou « Opérations sur titres »), « Opérations importées » et « Opérations ignorées », et un bouton « Supprimer » par import. Sans import, le message « Aucun import. Importez un export de votre courtier. » est affiché.

#### Scenario: Deux imports
- **WHEN** l'utilisateur a importé « operations.xlsx » puis « titres.xlsx » et ouvre la page « Imports »
- **THEN** « titres.xlsx » est affiché avant « operations.xlsx », chacun avec un bouton « Supprimer »

#### Scenario: Heure de Paris
- **WHEN** un import a été fait le 02/12/2026 à 14:05, heure de Paris
- **THEN** sa colonne « Importé le » affiche « 02/12/2026 14:05 »

### Requirement: RG-31 Confirmation avant suppression
Un clic sur « Supprimer » MUST ne rien supprimer et afficher « Supprimer l'import « <fichier> » du <date> ? Seront supprimés : <n> opération(s), <r> ratio(s) de division saisi(s), <x> effet(s) d'événement de titres saisi(s) et <l> ligne(s) sans autre opération. Cette suppression est définitive. », où <x> suit RG-240 et <date> est la date et l'heure de Paris de l'import, avec les boutons « Confirmer la suppression » et « Annuler ».

#### Scenario: Suppression annulée
- **WHEN** l'utilisateur clique sur « Supprimer » puis sur « Annuler »
- **THEN** la page « Imports » est affichée et l'import est conservé avec ses opérations

### Requirement: RG-32 Suppression d'un import
Un clic sur « Confirmer la suppression » SHALL supprimer définitivement l'import, toutes les opérations qu'il a créées, leurs ratios de division saisis et les saisies de RG-240, sans toucher aux opérations des autres imports. Le message est « Import supprimé : <n> opération(s) et <l> ligne(s) supprimée(s). » Les opérations supprimées ne comptent plus comme déjà importées (RG-04).

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur supprime son seul import, de 9 opérations sur 4 lignes, puis réimporte le même fichier
- **THEN** les messages « Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s). » puis « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » sont affichés

### Requirement: RG-33 Ligne sans opération supprimée
Lors de la suppression d'un import, une ligne qui n'a plus ni opération ni action reçue lors d'une scission (RG-252) SHALL être supprimée avec son dernier cours ; une ligne qui a encore une opération d'un autre import, ou des actions reçues d'une scission d'un autre import, est conservée avec son dernier cours.

#### Scenario: Ligne alimentée par deux imports
- **WHEN** la ligne LVMH a un achat de chacun de deux imports et l'utilisateur supprime l'un des deux
- **THEN** la ligne LVMH est conservée avec le seul achat de l'autre import

#### Scenario: Actions reçues d'une scission d'un autre import
- **WHEN** Delta n'a qu'une vente, créée par l'import à supprimer, et 12 Delta reçues sont saisies sur une scission de Gamma d'un autre import
- **THEN** la ligne Delta est conservée, sans opération, avec 12 actions détenues

### Requirement: RG-34 Avertissement sur les opérations ignorées
Si l'import à supprimer a créé au moins une opération et qu'un import plus récent du même export a ignoré au moins une opération, la confirmation SHALL afficher aussi « Des imports plus récents ont ignoré des opérations déjà présentes. Si elles viennent de cet import, elles seront aussi supprimées : réimportez ensuite les fichiers plus récents. »

#### Scenario: Import plus récent avec des opérations ignorées
- **WHEN** un export « Opérations » plus récent a ignoré 3 opérations et l'utilisateur clique sur « Supprimer » pour le premier import « Opérations »
- **THEN** l'avertissement est affiché avec la demande de confirmation

### Requirement: RG-35 Import déjà supprimé
Si l'import à supprimer n'existe plus, l'application SHALL ne rien supprimer et afficher sur la page « Imports » le message « Cet import a déjà été supprimé. »

#### Scenario: Suppression depuis deux onglets
- **WHEN** l'utilisateur confirme la suppression d'un import déjà supprimé dans un autre onglet
- **THEN** le message « Cet import a déjà été supprimé. » est affiché et aucune autre donnée n'est supprimée

### Requirement: RG-36 Nom et symbole après une suppression
Lorsqu'un import supprimé avait créé des opérations d'une ligne conservée, le nom et le symbole de cette ligne SHALL rester inchangés jusqu'au prochain import contenant son code ISIN. Cet import les remplace quelle que soit la date de ses opérations, même ignorées (RG-04) ; le nom retenu est celui de son opération la plus récente.

#### Scenario: Nom corrigé par un import plus ancien
- **WHEN** l'import supprimé avait nommé une ligne conservée « Sanofi X » et l'utilisateur importe ensuite une opération plus ancienne de cette ligne, nommée « Sanofi »
- **THEN** la ligne s'affiche « Sanofi X » avant cet import et « Sanofi » après

### Requirement: RG-39 Symbole retenu après une suppression
Lors du remplacement prévu par RG-36, le symbole de la ligne SHALL devenir celui de l'opération la plus récente de l'import qui en a un, quel que soit l'ordre du fichier. Si aucune opération de la ligne n'a de symbole dans cet import, le symbole de la ligne est conservé.

#### Scenario: Opération la plus récente sans symbole
- **WHEN** le premier import après la suppression contient, pour une ligne conservée, une opération de 2022 sans symbole et une de 2021 au symbole « SAN:xpar »
- **THEN** le nom de la ligne est celui de l'opération de 2022 et son symbole est « SAN:xpar »

### Requirement: RG-40 Imports suivant le remplacement
Après le remplacement prévu par RG-36, une opération d'un import suivant SHALL remplacer le nom de la ligne et, si elle en a un, le symbole, lorsqu'elle est de même date ou plus récente que l'opération qui a fourni le nom actuel, même si la ligne a une opération plus récente importée avant la suppression.

#### Scenario: Import de 2020 puis de 2022
- **WHEN** il reste une opération de 2024 après la suppression et l'utilisateur importe une opération de 2020, puis une de 2022
- **THEN** le nom et le symbole de la ligne sont ceux de l'opération de 2022

### Requirement: RG-45 Suppression d'un import dans une boîte de dialogue
La confirmation de suppression d'un import (RG-31), avec ses avertissements éventuels (RG-99, RG-34), SHALL s'afficher dans une boîte de dialogue (RG-41) intitulée « Supprimer un import », au-dessus de la page « Imports ». Le bouton « Annuler » est sélectionné à l'ouverture.

#### Scenario: Ouverture de la confirmation
- **WHEN** l'utilisateur clique sur « Supprimer » pour un import de la page « Imports »
- **THEN** la demande de confirmation de cet import s'affiche dans une boîte de dialogue au-dessus de la page « Imports » et rien n'est supprimé

### Requirement: RG-46 Import dans une boîte de dialogue
Le bouton « Importer » de la liste des lignes SHALL ouvrir une boîte de dialogue (RG-41) intitulée « Importer des exports », avec le champ de fichiers « Exports du courtier (.xlsx) », qui accepte un ou plusieurs fichiers, et un bouton « Importer » qui lance l'import.

#### Scenario: Import depuis la boîte de dialogue
- **WHEN** l'utilisateur ouvre la boîte de dialogue, choisit un export « Opérations » de 9 opérations jamais importées et clique sur « Importer »
- **THEN** la boîte de dialogue se ferme et la liste des lignes à jour affiche « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »

### Requirement: RG-51 Import de plusieurs fichiers
L'utilisateur SHALL pouvoir importer en un seul envoi plusieurs fichiers, des deux exports, mélangés ou non. Chaque fichier constitue un import distinct, présent sous son nom dans la page « Imports » (RG-30) et supprimable séparément (RG-32).

#### Scenario: Un fichier de chaque export
- **WHEN** l'utilisateur choisit « operations.xlsx » et « titres.xlsx », clique sur « Importer » et ouvre la page « Imports »
- **THEN** les deux fichiers y figurent, chacun avec son export, ses nombres d'opérations et un bouton « Supprimer »

### Requirement: RG-52 Un fichier refusé : aucun fichier importé
Si au moins un fichier de l'envoi est refusé, l'application MUST n'importer aucun des fichiers de l'envoi.

#### Scenario: Second fichier invalide
- **WHEN** l'utilisateur importe ensemble un export valide de 9 opérations et un export dont la ligne 4 est invalide
- **THEN** aucune opération n'est enregistrée et aucun import n'est ajouté à la page « Imports »

### Requirement: RG-53 Messages de refus de plusieurs fichiers
Lorsque l'envoi compte plusieurs fichiers, l'application SHALL afficher pour chaque fichier refusé « « <fichier> » — <message> », où <message> est celui prévu pour un fichier seul, puis, une seule fois, « Aucun des <n> fichiers choisis n'a été importé. », où <n> est le nombre de fichiers de l'envoi.

#### Scenario: Deux fichiers refusés sur trois
- **WHEN** l'utilisateur importe ensemble « a.xlsx », valide, « b.csv » et « c.xlsx », dont la ligne 4 a pour type d'opération « Coupon »
- **THEN** les messages « « b.csv » — Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. », « « c.xlsx » — Import refusé : ligne 4 du fichier, type d'opération « Coupon » inconnu. Aucune opération n'a été importée. » et « Aucun des 3 fichiers choisis n'a été importé. » sont affichés

### Requirement: RG-54 Ordre de traitement des fichiers
Les fichiers d'un envoi SHALL être traités l'un après l'autre, par date croissante de leur opération la plus récente, puis de leur opération la plus ancienne, puis par nom de fichier, quel que soit l'ordre dans lequel ils ont été choisis. Les opérations d'un fichier déjà traité comptent comme déjà importées (RG-04) pour les suivants.

#### Scenario: Opération présente dans deux fichiers
- **WHEN** l'utilisateur importe ensemble « 2025.xlsx », dont la dernière opération est du 15/12/2025, et « 2024.xlsx », dont la dernière est du 20/12/2024, avec une opération commune
- **THEN** l'opération commune est enregistrée une seule fois, dans l'import « 2024.xlsx », et comptée comme ignorée dans l'import « 2025.xlsx »

#### Scenario: Même opération la plus récente
- **WHEN** l'utilisateur importe ensemble « annee.xlsx », du 10/01/2025 au 15/12/2025, et « historique.xlsx », du 05/01/2021 au 15/12/2025, qui contient toutes les opérations de « annee.xlsx »
- **THEN** toutes les opérations sont enregistrées dans l'import « historique.xlsx » et celles de « annee.xlsx » sont comptées comme ignorées

### Requirement: RG-55 Trop de fichiers
L'application MUST refuser un envoi de plus de 15 fichiers, sans rien importer, avec le seul message « Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n'a été importée. »

#### Scenario: Vingt-cinq fichiers
- **WHEN** l'utilisateur importe 25 fichiers valides en un seul envoi
- **THEN** le message « Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-56 Envoi trop volumineux
L'application MUST refuser un envoi de plus de 8 Mo (8 388 608 octets) au total, fichiers et données de transmission compris, sans rien importer, avec le seul message « Import refusé : l'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n'a été importée. »

#### Scenario: Cinq fichiers de 1,9 Mo
- **WHEN** l'utilisateur importe ensemble 5 fichiers de 1,9 Mo
- **THEN** le message « Import refusé : l'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-57 Message de succès de plusieurs fichiers
Après l'import de plusieurs fichiers, l'application SHALL afficher un seul message, « <f> fichiers importés : <n> opération(s) importée(s), <i> déjà présente(s) ignorée(s). », où <f> est le nombre de fichiers de l'envoi, <n> et <i> les totaux de tous ces fichiers.

#### Scenario: Deux fichiers jamais importés
- **WHEN** l'utilisateur importe ensemble un export de 9 opérations et un export de 3 opérations sur titres, jamais importés
- **THEN** le message « 2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-58 Fichier mal reçu
L'application MUST refuser un fichier qu'elle n'a pas pu recevoir en entier ou conserver le temps de l'import, avec le message « Import refusé : le fichier n'a pas pu être reçu. Recommencez l'import. Aucune opération n'a été importée. »

#### Scenario: Fichier reçu en partie
- **WHEN** l'utilisateur importe un fichier dont l'application n'a reçu qu'une partie
- **THEN** le message « Import refusé : le fichier n'a pas pu être reçu. Recommencez l'import. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-99 Avertissement sur les opérations exclues
Si l'import à supprimer a créé au moins une opération exclue du calcul (RG-93), la confirmation SHALL afficher aussi « Opération(s) exclue(s) du calcul : <e>. Si vous réimportez ce fichier, elles y seront de nouveau incluses. », où <e> est le nombre de ces opérations, avant l'avertissement éventuel de RG-34.

#### Scenario: Import avec deux opérations exclues
- **WHEN** l'utilisateur a exclu deux opérations créées par un import et clique sur « Supprimer » pour cet import
- **THEN** la confirmation affiche aussi « Opération(s) exclue(s) du calcul : 2. Si vous réimportez ce fichier, elles y seront de nouveau incluses. »

### Requirement: RG-130 Panneau d'un import
Dans la page « Imports », un clic sur le nom du fichier d'un import, ou ailleurs sur sa ligne du tableau sauf sur « Supprimer », SHALL ouvrir le panneau de cet import par-dessus la page, qui reste visible derrière, estompée et inutilisable. Le panneau se consulte seulement : il ne permet aucune modification. Il suit RG-67 et RG-68 comme une page.

#### Scenario: Ouverture du panneau
- **WHEN** l'utilisateur clique sur « operations.xlsx » dans la page « Imports »
- **THEN** le panneau de l'import « operations.xlsx » s'affiche par-dessus la page « Imports », sans bouton « Exclure », « Réintégrer » ni « Supprimer »

#### Scenario: Clic sur « Supprimer »
- **WHEN** l'utilisateur clique sur « Supprimer » dans la ligne de l'import « operations.xlsx »
- **THEN** la boîte de dialogue « Supprimer un import » s'affiche (RG-45) et le panneau ne s'ouvre pas

### Requirement: RG-131 En-tête du panneau d'un import
Le panneau d'un import SHALL afficher en tête le nom du fichier, puis « <export> · Importé le <date> », où <date> est la date et l'heure de Paris de l'import, puis « <n> opération(s) importée(s), <i> déjà présente(s) ignorée(s). » et, si au moins une de ses opérations est exclue du calcul (RG-93), « Opération(s) exclue(s) du calcul : <e>. », et le bouton « Fermer », affiché « × ».

#### Scenario: Import avec une opération exclue
- **WHEN** l'export « Opérations » « operations.xlsx », importé le 02/12/2026 à 14:05 avec 9 opérations importées dont une exclue et 2 ignorées, est ouvert dans le panneau
- **THEN** l'en-tête affiche « operations.xlsx », « Opérations · Importé le 02/12/2026 14:05 », « 9 opération(s) importée(s), 2 déjà présente(s) ignorée(s). » et « Opération(s) exclue(s) du calcul : 1. »

### Requirement: RG-132 Opérations importées d'un import
Le panneau d'un import SHALL afficher, sous le titre « Opérations importées », toutes les opérations et opérations sur titres créées par cet import, exclues comprises, par date croissante puis dans l'ordre du fichier, avec les colonnes « Date », « Instrument » (nom actuel de la ligne, code ISIN en dessous), « Opération », « Quantité », « Montant » et « Calcul ». Libellés, cases vides, signes et couleurs suivent RG-25.

#### Scenario: Import de deux lignes
- **WHEN** l'import ouvert a créé un achat de 10 LVMH le 05/01/2021 pour -1 000,00 € et une vente de 30 Sanofi le 01/03/2024 pour 2 696,50 €
- **THEN** la section « Opérations importées » affiche l'achat puis la vente, avec « Achat », « 10 », « -1 000,00 € », puis « Vente », « -30 », « 2 696,50 € », et « FR0000120578 » sous « Sanofi »

### Requirement: RG-133 Opération exclue dans le panneau d'un import
Dans les opérations importées du panneau d'un import, une opération exclue du calcul (RG-93) SHALL afficher « Exclue du calcul » dans la colonne « Calcul » et son montant sans couleur, sans bouton ; la case « Calcul » d'une opération non exclue est vide.

#### Scenario: Dividende exclu
- **WHEN** le dividende de 100,80 € de Sanofi, créé par l'import ouvert, est exclu du calcul
- **THEN** il est affiché à sa date avec « Exclue du calcul », son montant sans couleur et sans bouton « Réintégrer »

### Requirement: RG-134 Opérations ignorées d'un import
Le panneau d'un import SHALL afficher, sous le titre « Opérations ignorées » et le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », chaque opération du fichier ignorée par RG-04, telle que lue dans le fichier : « Date », « Instrument » (nom et code ISIN du fichier), « Opération », « Quantité » et « Montant », sans couleur, par date croissante puis dans l'ordre du fichier. Ce détail est conservé avec l'import et supprimé avec lui.

#### Scenario: Ré-import partiel
- **WHEN** l'utilisateur importe un export « Opérations » de 3 opérations dont l'achat de LVMH du 05/01/2021, déjà présent, puis ouvre le panneau de cet import
- **THEN** la section « Opérations ignorées » affiche le seul achat de LVMH du 05/01/2021, et les deux autres opérations figurent dans les opérations importées

### Requirement: RG-135 Opérations ignorées d'un import ancien
Pour un import fait avant la conservation du détail des opérations ignorées et qui en a ignoré au moins une, le panneau SHALL afficher sous « Opérations ignorées » et le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », à la place du tableau, « Le détail des opérations ignorées n'a pas été conservé pour cet import, antérieur à leur affichage. »

#### Scenario: Import antérieur avec 9 opérations ignorées
- **WHEN** l'utilisateur ouvre le panneau d'un import fait avant ce changement, qui a ignoré 9 opérations
- **THEN** l'en-tête indique « 0 opération(s) importée(s), 9 déjà présente(s) ignorée(s). » et la section « Opérations ignorées » affiche « Le détail des opérations ignorées n'a pas été conservé pour cet import, antérieur à leur affichage. »

### Requirement: RG-136 Sections vides du panneau d'un import
Lorsqu'un import n'a créé aucune opération, le panneau SHALL afficher « Aucune opération importée par ce fichier. » sous « Opérations importées » ; lorsqu'il n'en a ignoré aucune, « Aucune opération ignorée. » sous « Opérations ignorées », chacun à la place du tableau.

#### Scenario: Fichier entièrement déjà importé
- **WHEN** l'utilisateur ouvre le panneau d'un import qui a ignoré ses 9 opérations
- **THEN** « Aucune opération importée par ce fichier. » est affiché sous « Opérations importées » et les 9 opérations sont listées sous « Opérations ignorées »

### Requirement: RG-137 Fermeture du panneau d'un import
Le bouton « Fermer », la touche Échap, un clic en dehors du panneau et la page précédente du navigateur SHALL fermer le panneau d'un import. La page « Imports » est alors affichée à la même position, et la sélection clavier est sur le nom du fichier de l'import.

#### Scenario: Fermeture par la touche Échap
- **WHEN** le panneau de l'import « titres.xlsx » est ouvert et l'utilisateur appuie sur la touche Échap
- **THEN** le panneau se ferme et la sélection clavier est sur « titres.xlsx » dans la page « Imports »

### Requirement: RG-138 Adresse du panneau d'un import
Le panneau d'un import SHALL avoir sa propre adresse : recharger la page, ou ouvrir cette adresse depuis un favori, affiche la page « Imports » avec le panneau de cet import ouvert par-dessus.

#### Scenario: Rechargement avec le panneau ouvert
- **WHEN** le panneau de l'import « operations.xlsx » est ouvert et l'utilisateur recharge la page
- **THEN** la page « Imports » est affichée avec le panneau de l'import « operations.xlsx » ouvert par-dessus

### Requirement: RG-139 Page de secours du panneau d'un import
Si le panneau ne peut pas s'afficher par-dessus la page « Imports », le nom du fichier SHALL ouvrir une page présentant le même contenu ; son bouton « Fermer » ramène à la page « Imports ».

#### Scenario: Panneau indisponible
- **WHEN** le navigateur ne peut pas afficher le panneau et l'utilisateur clique sur « operations.xlsx »
- **THEN** une page affiche l'en-tête, les opérations importées et les opérations ignorées de cet import, avec le bouton « Fermer »

### Requirement: RG-140 Import inexistant
Si l'utilisateur ouvre le panneau d'un import qui n'existe plus, l'application SHALL afficher la page « Imports », sans panneau, avec le message « Cet import n'existe plus. Consultez la liste des imports. », sans rien modifier.

#### Scenario: Panneau rechargé après suppression
- **WHEN** le panneau de l'import « operations.xlsx » est ouvert, l'import a été supprimé dans un autre onglet et l'utilisateur recharge la page
- **THEN** la page « Imports » est affichée, sans panneau, avec le message « Cet import n'existe plus. Consultez la liste des imports. »

### Requirement: RG-214 Deux colonnes de montant : fichier refusé
L'application MUST refuser, sans rien importer, un export « Opérations » ou « Opérations sur titres » qui contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) », avec le message « Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n'a été importée. »

#### Scenario: Export avec les deux colonnes
- **WHEN** l'utilisateur importe un export « Opérations » contenant les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) »
- **THEN** le message « Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-215 Événements en argent
L'application SHALL importer comme événements en argent, sans ajouter ni retirer d'action, les événements « Dividende en espèces », « Réinvestissement de dividendes », « Dividende optionnel », « Dividende en espèces - Contre-passation », « Remboursement de prime d'émission » et « Remboursement de capital » de l'export « Opérations sur titres ». Chacun est un flux de sa ligne, à sa date et à son montant signé (RG-06).

#### Scenario: Remboursement de capital et sa taxe
- **WHEN** l'utilisateur importe deux « Remboursement de capital » du 12/06/2025 de la ligne Alpha, l'un de 50,00 €, l'autre de -7,50 €
- **THEN** la ligne Alpha a deux flux au 12/06/2025, de 50,00 € et de -7,50 €, et sa quantité détenue est inchangée

#### Scenario: Réinvestissement de dividendes
- **WHEN** la ligne Alpha détient 20 actions et l'utilisateur importe un « Réinvestissement de dividendes » de 23,70 €
- **THEN** la ligne Alpha a un flux de 23,70 € et détient toujours 20 actions

### Requirement: RG-216 Événements de titres
L'application SHALL importer et conserver comme événements de titres « Fusion », « Regroupement d'actions », « Scission ou distribution de BSA », « Scission ou distribution de BSA - Contre-passation », « Émission d'actions gratuites », « Change » et « Place boursière » de l'export « Opérations sur titres ». Sans effet (RG-224) ni actions reçues (RG-252, RG-266) saisis, un événement de titres ne modifie ni la quantité détenue (RG-09), ni le statut, ni les périodes de détention.

#### Scenario: Fichier contenant une fusion
- **WHEN** l'utilisateur importe un export « Opérations sur titres » jamais importé, d'un « Dividende en espèces », d'une « Fusion » au montant de 0 et d'une « Émission d'actions gratuites »
- **THEN** le message « 3 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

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

### Requirement: RG-240 Effets supprimés avec un import
La suppression d'un import (RG-32) SHALL supprimer aussi l'effet (RG-224), les actions reçues (RG-252, RG-266) et la marque « traité » (RG-232) saisis sur chaque événement de cet import, ainsi que tout rattachement (RG-226, RG-227) dont l'ancien ou le nouveau titre est supprimé (RG-33). Un ancien titre qui a encore des opérations redevient alors une ligne séparée. Dans la confirmation (RG-31), <x> est le nombre de ces saisies, chacune comptée une fois.

#### Scenario: Import portant une fusion rattachée
- **WHEN** l'import à supprimer n'a créé que la « Fusion » de la ligne Alpha, qui la rattache à la ligne Alpha NV, et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et les lignes Alpha et Alpha NV sont de nouveau séparées, chacune avec ses autres opérations

#### Scenario: Import portant une scission
- **WHEN** l'import à supprimer n'a créé que la scission de Gamma, sur laquelle 12 Delta reçues sont saisies, Delta n'a aucune opération et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et « 1 ligne(s) sans autre opération », et la ligne Delta est supprimée
