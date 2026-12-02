# Spec Delta

## ADDED Requirements

### Requirement: RG-37 Ligne supprimée
Si l'utilisateur ouvre l'historique d'une ligne qui n'existe plus, ou y enregistre un ratio de division, l'application SHALL afficher la liste des lignes avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », sans rien enregistrer.

#### Scenario: Historique resté ouvert
- **WHEN** l'historique de la ligne Sanofi est resté ouvert, la ligne a été supprimée avec son import et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

### Requirement: RG-38 Division d'actions supprimée
Si l'utilisateur enregistre le ratio d'une division d'actions qui n'existe plus sur une ligne conservée, l'application SHALL afficher l'historique de la ligne avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »

#### Scenario: Ratio saisi après la suppression de l'import
- **WHEN** l'import de la division de NVIDIA Corp. a été supprimé, la ligne est conservée et l'utilisateur enregistre le ratio 10 depuis une page restée ouverte
- **THEN** l'historique de NVIDIA Corp. est affiché avec le message « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »
