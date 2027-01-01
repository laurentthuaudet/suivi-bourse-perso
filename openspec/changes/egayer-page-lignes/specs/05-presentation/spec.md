# Spec Delta

## ADDED Requirements

### Requirement: RG-308 Barres et pastilles sans information propre
Les barres (RG-300, RG-302) et les pastilles d'initiales (RG-304) de la liste des lignes SHALL ne rien indiquer qui ne soit aussi écrit : chaque chiffre garde son texte et son signe. Elles sont ignorées par les lecteurs d'écran, ne s'animent pas et sont affichées même si JavaScript est désactivé.

#### Scenario: Lecteur d'écran
- **WHEN** un lecteur d'écran lit la ligne Alpha, dont le rendement total est de -12,00 %
- **THEN** il annonce « Alpha » et « -12,00 % », sans les lettres de la pastille ni la barre

#### Scenario: JavaScript désactivé
- **WHEN** l'utilisateur ouvre la liste des lignes avec JavaScript désactivé
- **THEN** les barres et les pastilles sont affichées comme avec JavaScript

### Requirement: RG-309 Contraste des barres
Dans les deux thèmes (RG-68), les barres de performance (RG-300) et de rendement (RG-302) SHALL avoir un contraste d'au moins 3 pour 1 avec leur fond, y compris sur une ligne survolée.

#### Scenario: Ligne survolée en thème sombre
- **WHEN** le thème sombre est affiché et l'utilisateur survole une ligne au rendement négatif
- **THEN** sa barre rouge garde un contraste d'au moins 3 pour 1 avec le fond de la ligne
