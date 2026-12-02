# Spec Delta

## ADDED Requirements

### Requirement: RG-45 Suppression d'un import dans une boîte de dialogue
La confirmation de suppression d'un import (RG-31), avec son avertissement éventuel (RG-34), SHALL s'afficher dans une boîte de dialogue (RG-41) intitulée « Supprimer un import », au-dessus de la page « Imports ». Le bouton « Annuler » est sélectionné à l'ouverture.

#### Scenario: Ouverture de la confirmation
- **WHEN** l'utilisateur clique sur « Supprimer » pour un import de la page « Imports »
- **THEN** la demande de confirmation de cet import s'affiche dans une boîte de dialogue au-dessus de la page « Imports » et rien n'est supprimé

### Requirement: RG-46 Import dans une boîte de dialogue
Le bouton « Importer » de la liste des lignes SHALL ouvrir une boîte de dialogue (RG-41) intitulée « Importer un export », avec le champ de fichier « Export du courtier (.xlsx) » et un bouton « Importer » qui lance l'import.

#### Scenario: Import depuis la boîte de dialogue
- **WHEN** l'utilisateur ouvre la boîte de dialogue, choisit un export « Opérations » de 9 opérations jamais importées et clique sur « Importer »
- **THEN** la boîte de dialogue se ferme et la liste des lignes à jour affiche « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »

## MODIFIED Requirements

### Requirement: RG-22 Aucun fichier choisi
Dans la boîte de dialogue d'import (RG-46), un clic sur « Importer » sans fichier choisi SHALL n'importer aucune opération et afficher le message « Choisissez un fichier à importer. »

#### Scenario: Import sans fichier
- **WHEN** l'utilisateur clique sur « Importer » dans la boîte de dialogue sans avoir choisi de fichier
- **THEN** le message « Choisissez un fichier à importer. » est affiché et aucune opération n'est enregistrée
