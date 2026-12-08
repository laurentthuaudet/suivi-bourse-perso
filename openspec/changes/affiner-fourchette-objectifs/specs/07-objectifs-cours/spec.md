## MODIFIED Requirements

### Requirement: RG-147 Ligne non applicable
Cocher « N/A » sur une ligne SHALL rendre aussitôt ses trois champs inactifs, sans effacer les objectifs. Après enregistrement, la ligne est estompée, ses cases « Écart à l'objectif central » et « Fourchette » sont vides et elle est exclue du potentiel moyen pondéré (RG-150) et des chiffres de « Lignes avec un objectif central » (RG-151, RG-156), sauf du nombre de lignes non applicables (RG-157). Décocher rend les champs modifiables, avec les objectifs conservés.

#### Scenario: Ligne cochée puis décochée
- **WHEN** NVIDIA Corp. a un objectif central de 200, l'utilisateur coche « N/A », enregistre, puis décoche « N/A » et enregistre
- **THEN** NVIDIA Corp. retrouve son objectif central de 200 et compte de nouveau dans les chiffres clés

### Requirement: RG-149 Fourchette d'une ligne
La colonne « Fourchette » SHALL représenter une barre horizontale portant un repère fin pour l'objectif bas, un repère plus épais et plus haut pour l'objectif central et un repère fin pour l'objectif haut, et le cours par un point plein. Le central et un cours compris entre le bas et le haut sont placés en proportion entre les repères bas et haut. La barre n'est dessinée qu'avec un objectif bas et un objectif haut différents ; repère central et point sont omis s'ils manquent.

#### Scenario: Fourchette de la maquette
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 19,04 €
- **THEN** le repère central est vers 49 % de la distance entre les repères bas et haut, et le point plein du cours vers 23 %, sur la barre

#### Scenario: Cours au-dessus de l'objectif haut
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 50,00 €
- **THEN** le point plein du cours est à droite de la barre, hors de celle-ci, relié à la barre par un trait fin (RG-155)

### Requirement: RG-151 Lignes avec un objectif central
Le chiffre clé « Lignes avec un objectif central » SHALL afficher « <n> / <total> », où <total> est le nombre de lignes détenues non cochées « N/A » et <n> le nombre de celles qui ont un objectif central enregistré.

#### Scenario: Une ligne non applicable
- **WHEN** trois lignes sont détenues, LVMH a un objectif central, NVIDIA Corp. n'en a pas et Air Liquide est cochée « N/A »
- **THEN** le chiffre clé « Lignes avec un objectif central » affiche « 1 / 2 »

## ADDED Requirements

### Requirement: RG-155 Cours hors de la fourchette
Un cours inférieur à l'objectif bas SHALL être un point plein placé à gauche de la barre, un cours supérieur à l'objectif haut à sa droite, relié à la barre par un trait fin. La fourchette garde sa largeur : l'échelle s'étend jusqu'au cours et la barre raccourcit d'autant, sans descendre sous la moitié de la largeur ; au-delà, le point reste au bord de la fourchette. Le point ne touche jamais la barre.

#### Scenario: Cours sous l'objectif bas
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 5,00 €
- **THEN** le point du cours est au bord gauche de la fourchette, relié par un trait fin à la barre, dont le repère bas est vers 14 % de la largeur et le repère central vers 56 %

#### Scenario: Cours très au-dessus de l'objectif haut
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 200,00 €
- **THEN** la barre occupe la moitié gauche de la fourchette et le point du cours est au bord droit, relié à la barre par un trait fin

### Requirement: RG-156 Part de la valeur concernée
Sous « <n> / <total> », le chiffre clé « Lignes avec un objectif central » SHALL afficher « <p> % de la valeur concernée », où <p> est la somme des valeurs actuelles des lignes comptées dans <n> divisée par celle des lignes comptées dans <total>, en pourcentage avec 2 décimales. Une ligne sans valeur actuelle ne pèse rien. Si les lignes de <total> n'ont aucune valeur actuelle non nulle, la mention est omise.

#### Scenario: Une ligne sans objectif central et une ligne non applicable
- **WHEN** LVMH vaut 1 400,00 € avec un objectif central, NVIDIA Corp. vaut 600,00 € sans objectif central et Air Liquide vaut 5 000,00 €, cochée « N/A »
- **THEN** le chiffre clé affiche « 1 / 2 » et dessous « 70,00 % de la valeur concernée »

### Requirement: RG-157 Nombre de lignes non applicables
Après la part de la valeur concernée et un séparateur « · », le chiffre clé « Lignes avec un objectif central » SHALL afficher le nombre de lignes détenues cochées « N/A » : « 1 ligne non applicable » ou « <k> lignes non applicables ». Sans ligne cochée, la mention est omise ; sans part de la valeur concernée (RG-156), elle est affichée seule, sans séparateur.

#### Scenario: Chiffre clé de la maquette
- **WHEN** quinze lignes sont détenues, deux cochées « N/A », douze des treize autres ont un objectif central et représentent 88,94 % de leur valeur actuelle
- **THEN** le chiffre clé affiche « 12 / 13 » et dessous « 88,94 % de la valeur concernée · 2 lignes non applicables »
