## MODIFIED Requirements

### Requirement: RG-216 Événements de titres
L'application SHALL importer et conserver comme événements de titres « Fusion », « Regroupement d'actions », « Scission ou distribution de BSA », « Scission ou distribution de BSA - Contre-passation », « Émission d'actions gratuites », « Change » et « Place boursière » de l'export « Opérations sur titres ». Sans effet (RG-224) ni actions reçues (RG-252, RG-266) saisis, un événement de titres ne modifie ni la quantité détenue (RG-09), ni le statut, ni les périodes de détention.

#### Scenario: Fichier contenant une fusion
- **WHEN** l'utilisateur importe un export « Opérations sur titres » jamais importé, d'un « Dividende en espèces », d'une « Fusion » au montant de 0 et d'une « Émission d'actions gratuites »
- **THEN** le message « 3 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

#### Scenario: Regroupement d'une ligne détenue
- **WHEN** la ligne Alpha détient 1 000 actions et l'utilisateur importe un « Regroupement d'actions » de cette ligne
- **THEN** la ligne Alpha affiche toujours 1 000 actions

### Requirement: RG-240 Effets supprimés avec un import
La suppression d'un import (RG-32) SHALL supprimer aussi l'effet (RG-224), les actions reçues (RG-252, RG-266) et la marque « traité » (RG-232) saisis sur chaque événement de cet import, ainsi que tout rattachement (RG-226, RG-227) dont l'ancien ou le nouveau titre est supprimé (RG-33). Un ancien titre qui a encore des opérations redevient alors une ligne séparée. Dans la confirmation (RG-31), <x> est le nombre de ces saisies, chacune comptée une fois.

#### Scenario: Import portant une fusion rattachée
- **WHEN** l'import à supprimer n'a créé que la « Fusion » de la ligne Alpha, qui la rattache à la ligne Alpha NV, et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et les lignes Alpha et Alpha NV sont de nouveau séparées, chacune avec ses autres opérations

#### Scenario: Import portant une scission
- **WHEN** l'import à supprimer n'a créé que la scission de Gamma, sur laquelle 12 Delta reçues sont saisies, Delta n'a aucune opération et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et « 1 ligne(s) sans autre opération », et la ligne Delta est supprimée
