## ADDED Requirements

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le « Total perçu » de la ligne est 2 696,50 €

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-94 Réintégration d'une opération exclue
Une opération exclue SHALL avoir, à la place du bouton « Exclure », un bouton « Réintégrer ». Un clic la réintègre dans le calcul, sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération réintégrée dans le calcul. »

#### Scenario: Réintégrer un dividende
- **WHEN** le dividende de 100,80 € de la ligne Sanofi est exclu et l'utilisateur clique sur « Réintégrer »
- **THEN** le panneau affiche « Opération réintégrée dans le calcul. », le dividende figure de nouveau dans les flux retenus et le « Total perçu » de la ligne est 2 797,30 €

### Requirement: RG-95 Opération exclue ignorée par les calculs
Une opération exclue SHALL être ignorée par tous les calculs de la ligne et du portefeuille, comme si elle n'avait pas été importée : flux retenus, quantité détenue et statut, valeur actuelle et sa date, totaux, gain, performance annualisée, rendement total, capital max engagé, périodes de détention et chiffres clés du portefeuille. Elle compte toujours comme déjà importée (RG-04).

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
Dans la liste des lignes, une ligne qui a au moins une opération exclue SHALL afficher sous le nom de l'instrument, après le code ISIN et le statut, « · 1 opération exclue » ou « · <n> opérations exclues ». Une ligne sans opération exclue n'a pas de mention.

#### Scenario: Une opération exclue
- **WHEN** le dividende de la ligne soldée Sanofi est exclu et l'utilisateur ouvre la liste des lignes
- **THEN** « FR0000120578 · Soldée · 1 opération exclue » est affiché sous « Sanofi »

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

## MODIFIED Requirements

### Requirement: RG-14 Opérations importées d'une ligne
Le panneau d'une ligne SHALL afficher, sous le titre « Opérations importées », toutes les opérations et opérations sur titres de la ligne, exclues comprises, triées par date croissante, avec les colonnes « Date », « Opération », « Quantité », « Cours », dans la devise indiquée par le fichier, « Montant », en euros, et « Calcul » (RG-93, RG-96). La valeur actuelle n'y figure pas : elle est dans les flux retenus pour le calcul (RG-90).

#### Scenario: Historique d'une ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi
- **THEN** il voit sous « Opérations importées », dans l'ordre, le transfert entrant du 05/01/2021, le dividende du 10/05/2022 et la vente du 01/03/2024

#### Scenario: Ligne détenue
- **WHEN** l'utilisateur ouvre le panneau de la ligne LVMH, détenue et valorisée
- **THEN** les opérations importées ne contiennent pas de ligne « Valeur actuelle »

### Requirement: RG-37 Ligne supprimée
Si l'utilisateur ouvre le panneau d'une ligne qui n'existe plus, y enregistre un ratio de division, ou y exclut ou réintègre une opération, l'application SHALL afficher la liste des lignes, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », sans rien enregistrer.

#### Scenario: Historique resté ouvert
- **WHEN** le panneau de la ligne Sanofi est resté ouvert, la ligne a été supprimée avec son import et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

### Requirement: RG-90 Flux retenus pour le calcul
Le panneau SHALL afficher, sous le titre « Flux retenus pour le calcul », les flux des opérations non exclues de la ligne (RG-95) par date croissante, avec leur date, leur libellé (« Achat », « Vente », « Transfert entrant » ou « Dividende ») et leur montant en euros, négatif en rouge, positif en vert. Pour une ligne détenue, la dernière ligne est « Valeur actuelle », à sa date et à son montant (RG-11), ou sans date avec « — » si elle n'en a pas.

#### Scenario: Ligne détenue valorisée
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025, un dividende de 26,00 € le 24/04/2025 et une valeur actuelle de 1 400,00 € datée du 01/12/2026
- **THEN** les flux retenus sont, dans l'ordre, « Achat » -1 200,00 €, « Dividende » 26,00 € et « Valeur actuelle » 1 400,00 € au 01/12/2026

#### Scenario: Division d'actions
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., qui a une division d'actions
- **THEN** la division ne figure pas dans les flux retenus pour le calcul
