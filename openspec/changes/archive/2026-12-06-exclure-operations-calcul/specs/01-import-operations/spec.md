## ADDED Requirements

### Requirement: RG-99 Avertissement sur les opérations exclues
Si l'import à supprimer a créé au moins une opération exclue du calcul (RG-93), la confirmation SHALL afficher aussi « Opération(s) exclue(s) du calcul : <e>. Si vous réimportez ce fichier, elles y seront de nouveau incluses. », où <e> est le nombre de ces opérations, avant l'avertissement éventuel de RG-34.

#### Scenario: Import avec deux opérations exclues
- **WHEN** l'utilisateur a exclu deux opérations créées par un import et clique sur « Supprimer » pour cet import
- **THEN** la confirmation affiche aussi « Opération(s) exclue(s) du calcul : 2. Si vous réimportez ce fichier, elles y seront de nouveau incluses. »

## MODIFIED Requirements

### Requirement: RG-45 Suppression d'un import dans une boîte de dialogue
La confirmation de suppression d'un import (RG-31), avec ses avertissements éventuels (RG-99, RG-34), SHALL s'afficher dans une boîte de dialogue (RG-41) intitulée « Supprimer un import », au-dessus de la page « Imports ». Le bouton « Annuler » est sélectionné à l'ouverture.

#### Scenario: Ouverture de la confirmation
- **WHEN** l'utilisateur clique sur « Supprimer » pour un import de la page « Imports »
- **THEN** la demande de confirmation de cet import s'affiche dans une boîte de dialogue au-dessus de la page « Imports » et rien n'est supprimé
