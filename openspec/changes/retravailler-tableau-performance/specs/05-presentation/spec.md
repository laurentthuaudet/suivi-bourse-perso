## ADDED Requirements

### Requirement: RG-114 Séparations du tableau des lignes
Le tableau de la liste des lignes SHALL séparer ses lignes par des traits horizontaux seulement, sans aucune bordure verticale, y compris entre la colonne « Instrument » et les autres colonnes quand elle reste visible pendant le défilement (RG-67).

#### Scenario: Liste des lignes sur téléphone
- **WHEN** l'utilisateur ouvre la liste des lignes sur un écran de 360 pixels de large et fait défiler le tableau jusqu'à « Écart avec le CW8 »
- **THEN** le nom de chaque instrument reste visible, sans trait vertical entre la colonne « Instrument » et les autres colonnes
