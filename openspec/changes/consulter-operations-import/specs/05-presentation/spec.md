## MODIFIED Requirements

### Requirement: RG-65 Menu commun
Chaque page de l'application SHALL afficher en haut le texte « Portefeuille » et un même menu avec, dans cet ordre, les liens « Lignes » (liste des lignes), « Portefeuille actuel » (RG-115) et « Imports » (RG-30). Le lien de la page en cours est signalé ; lorsque le panneau d'une ligne est ouvert, ou sur sa page de secours (RG-82), c'est « Lignes » ; lorsque le panneau d'un import est ouvert, ou sur sa page de secours (RG-139), c'est « Imports ».

#### Scenario: Passer d'une ligne aux imports
- **WHEN** l'utilisateur ferme le panneau de la ligne Sanofi et clique sur « Imports » dans le menu
- **THEN** la page « Imports » est affichée avec le même menu, où « Imports » est signalé

#### Scenario: Panneau ouvert
- **WHEN** le panneau de la ligne Sanofi est ouvert par-dessus la liste des lignes
- **THEN** le lien « Lignes » est signalé dans le menu

#### Scenario: Ouvrir le portefeuille actuel
- **WHEN** l'utilisateur clique sur « Portefeuille actuel » dans le menu de la liste des lignes
- **THEN** la page « Portefeuille actuel » est affichée avec le même menu, où « Portefeuille actuel » est signalé
