# Delta : 03-cours-en-ligne

## ADDED Requirements

### Requirement: RG-262 Historique des cours d'un titre reçu lors d'une scission
Pour une ligne dont le titre a reçu des actions lors d'une scission (RG-255), la date de cette scission SHALL compter comme celle d'une opération de ce titre pour déterminer la plus ancienne et la dernière opération de RG-180 à RG-186 et de RG-239.

#### Scenario: Titre reçu puis vendu
- **WHEN** Delta n'a qu'une vente du 15/09/2023, ses cours sont conservés depuis ce jour, l'utilisateur saisit les 12 Delta reçues le 12/06/2023 puis clique sur « Actualiser les cours »
- **THEN** les cours de Delta sont aussi récupérés à partir du 12/06/2023 et la courbe de la valeur de la ligne est tracée du 12/06/2023 au 15/09/2023
