## MODIFIED Requirements

### Requirement: RG-246 Motifs d'intervention sur une ligne
Sous ce message, chaque ligne concernée SHALL être présentée par « <instrument> : <motifs> », séparés par « ; », dans cet ordre : « <n> événement(s) de titres non pris en compte » (RG-223), « division à renseigner » (RG-09), « nombre d'actions à vérifier » (RG-231), vente à 0,00 € (RG-270), « plus d'actions vendues que détenues » (RG-247, RG-271), « division du <date> absente de vos opérations » (RG-249) et, pour une ligne détenue, « aucun cours connu » (RG-11).

#### Scenario: Ligne avec deux motifs
- **WHEN** la ligne détenue Alpha a un événement de titres en attente et aucun cours connu
- **THEN** le message affiche « Alpha : 1 événement de titres non pris en compte ; aucun cours connu »

#### Scenario: Opération exclue
- **WHEN** la ligne Sanofi a un dividende exclu du calcul et aucun motif
- **THEN** Sanofi ne figure pas dans le message

## ADDED Requirements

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
