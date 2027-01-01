# Spec Delta

## MODIFIED Requirements

### Requirement: RG-41 Boîte de dialogue commune
Toute demande de confirmation et toute saisie de l'application, sauf celles des objectifs de cours, faite dans leur tableau (RG-144), et de la période de calcul, faite dans la liste des lignes (RG-275), SHALL s'afficher dans une boîte de dialogue de même présentation, au-dessus de la page en cours qui reste visible : un titre, un contenu, le bouton de l'action et le bouton « Annuler ». Son ouverture n'enregistre et ne supprime rien.

#### Scenario: Même présentation partout
- **WHEN** l'utilisateur ouvre la suppression d'un import, l'import d'un fichier ou la saisie d'un ratio
- **THEN** une boîte de dialogue avec un titre, un contenu, le bouton de l'action et le bouton « Annuler » s'affiche au-dessus de la page en cours

#### Scenario: Objectifs de cours saisis dans le tableau
- **WHEN** l'utilisateur ouvre la page « Objectifs de cours »
- **THEN** les champs des objectifs sont directement modifiables dans le tableau, sans boîte de dialogue
