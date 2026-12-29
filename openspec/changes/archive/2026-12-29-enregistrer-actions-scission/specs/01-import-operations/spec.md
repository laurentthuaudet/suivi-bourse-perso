# Delta : 01-import-operations

## MODIFIED Requirements

### Requirement: RG-05 Rattachement à une ligne par code ISIN
Chaque opération importée SHALL être rattachée à la ligne de son code ISIN ; la ligne est créée à la première opération de cet ISIN, si elle ne l'a pas déjà été par des actions reçues (RG-254), et reste unique, même après une vente totale suivie d'un rachat. Le nom affiché est celui de l'instrument de l'opération la plus récente, sauf après la suppression d'un import (RG-36, RG-40) ou si ce nom est annoté par le courtier (RG-218).

#### Scenario: Deux achats du même titre
- **WHEN** deux achats portent le code ISIN FR0000120073
- **THEN** ils sont rattachés à la même ligne « Air Liquide SA »

### Requirement: RG-33 Ligne sans opération supprimée
Lors de la suppression d'un import, une ligne qui n'a plus ni opération ni action reçue lors d'une scission (RG-252) SHALL être supprimée avec son dernier cours ; une ligne qui a encore une opération d'un autre import, ou des actions reçues d'une scission d'un autre import, est conservée avec son dernier cours.

#### Scenario: Ligne alimentée par deux imports
- **WHEN** la ligne LVMH a un achat de chacun de deux imports et l'utilisateur supprime l'un des deux
- **THEN** la ligne LVMH est conservée avec le seul achat de l'autre import

#### Scenario: Actions reçues d'une scission d'un autre import
- **WHEN** Delta n'a qu'une vente, créée par l'import à supprimer, et 12 Delta reçues sont saisies sur une scission de Gamma d'un autre import
- **THEN** la ligne Delta est conservée, sans opération, avec 12 actions détenues

### Requirement: RG-240 Effets supprimés avec un import
La suppression d'un import (RG-32) SHALL supprimer aussi l'effet (RG-224), les actions reçues (RG-252) et la marque « traité » (RG-232) saisis sur chaque événement de cet import, ainsi que tout rattachement (RG-226, RG-227) dont l'ancien ou le nouveau titre est supprimé (RG-33). Un ancien titre qui a encore des opérations redevient alors une ligne séparée. Dans la confirmation (RG-31), <x> est le nombre de ces saisies, chacune comptée une fois.

#### Scenario: Import portant une fusion rattachée
- **WHEN** l'import à supprimer n'a créé que la « Fusion » de la ligne Alpha, qui la rattache à la ligne Alpha NV, et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et les lignes Alpha et Alpha NV sont de nouveau séparées, chacune avec ses autres opérations

#### Scenario: Import portant une scission
- **WHEN** l'import à supprimer n'a créé que la scission de Gamma, sur laquelle 12 Delta reçues sont saisies, Delta n'a aucune opération et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et « 1 ligne(s) sans autre opération », et la ligne Delta est supprimée
