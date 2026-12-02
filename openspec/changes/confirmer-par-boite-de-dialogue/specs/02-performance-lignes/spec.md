# Spec Delta

## ADDED Requirements

### Requirement: RG-47 Ratio saisi dans une boîte de dialogue
Dans l'historique d'une ligne, chaque division d'actions SHALL avoir un bouton « Saisir le ratio » si son ratio manque, « Modifier le ratio » sinon. Il ouvre une boîte de dialogue (RG-41) intitulée « Ratio de la division du <date> », avec le champ de RG-24, prérempli du ratio actuel, et le bouton « Enregistrer ».

#### Scenario: Modifier un ratio
- **WHEN** la division du 10/06/2024 de NVIDIA Corp. a le ratio 10 et l'utilisateur clique sur « Modifier le ratio »
- **THEN** la boîte de dialogue « Ratio de la division du 10/06/2024 » s'affiche avec la valeur 10 dans le champ « Nombre d'actions obtenues pour 1 action »
