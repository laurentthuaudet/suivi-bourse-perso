# Spec Delta

## ADDED Requirements

### Requirement: RG-30 Liste des imports
L'application SHALL proposer, depuis la liste des lignes, une page « Imports » listant les imports du plus récent au plus ancien, avec les colonnes « Importé le » (date et heure de Paris), « Fichier », « Export » (« Opérations » ou « Opérations sur titres »), « Opérations importées » et « Opérations ignorées », et un bouton « Supprimer » par import. Sans import, le message « Aucun import. Importez un export de votre courtier. » est affiché.

#### Scenario: Deux imports
- **WHEN** l'utilisateur a importé « operations.xlsx » puis « titres.xlsx » et ouvre la page « Imports »
- **THEN** « titres.xlsx » est affiché avant « operations.xlsx », chacun avec un bouton « Supprimer »

#### Scenario: Heure de Paris
- **WHEN** un import a été fait le 02/12/2026 à 14:05, heure de Paris
- **THEN** sa colonne « Importé le » affiche « 02/12/2026 14:05 »

### Requirement: RG-31 Confirmation avant suppression
Un clic sur « Supprimer » MUST ne rien supprimer et afficher « Supprimer l'import « <fichier> » du <date> ? Seront supprimés : <n> opération(s), <r> ratio(s) de division saisi(s) et <l> ligne(s) sans autre opération. Cette suppression est définitive. », où <date> est la date et l'heure de Paris de l'import, avec les boutons « Confirmer la suppression » et « Annuler ».

#### Scenario: Suppression annulée
- **WHEN** l'utilisateur clique sur « Supprimer » puis sur « Annuler »
- **THEN** la page « Imports » est affichée et l'import est conservé avec ses opérations

### Requirement: RG-32 Suppression d'un import
Un clic sur « Confirmer la suppression » SHALL supprimer définitivement l'import, toutes les opérations qu'il a créées et leurs ratios de division saisis, sans toucher aux opérations des autres imports. Le message est « Import supprimé : <n> opération(s) et <l> ligne(s) supprimée(s). » Les opérations supprimées ne comptent plus comme déjà importées (RG-04).

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur supprime son seul import, de 9 opérations sur 4 lignes, puis réimporte le même fichier
- **THEN** les messages « Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s). » puis « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » sont affichés

### Requirement: RG-33 Ligne sans opération supprimée
Lors de la suppression d'un import, une ligne qui n'a plus aucune opération SHALL être supprimée avec son dernier cours ; une ligne qui a encore une opération d'un autre import est conservée avec son dernier cours.

#### Scenario: Ligne alimentée par deux imports
- **WHEN** la ligne LVMH a un achat de chacun de deux imports et l'utilisateur supprime l'un des deux
- **THEN** la ligne LVMH est conservée avec le seul achat de l'autre import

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

## MODIFIED Requirements

### Requirement: RG-05 Rattachement à une ligne par code ISIN
Chaque opération importée SHALL être rattachée à la ligne de son code ISIN ; la ligne est créée à la première opération de cet ISIN et reste unique, même après une vente totale suivie d'un rachat. Le nom affiché est celui de l'instrument de l'opération la plus récente, sauf après la suppression d'un import (RG-36, RG-40).

#### Scenario: Deux achats du même titre
- **WHEN** deux achats portent le code ISIN FR0000120073
- **THEN** ils sont rattachés à la même ligne « Air Liquide SA »
