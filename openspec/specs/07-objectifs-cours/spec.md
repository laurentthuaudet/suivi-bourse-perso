# 07-objectifs-cours Specification

## Purpose

Saisir pour chaque ligne détenue un objectif de cours bas, central et haut, voir l'écart entre le cours et l'objectif central, et mesurer le potentiel moyen du portefeuille vers ces objectifs.

## Requirements

### Requirement: RG-141 Page « Objectifs de cours »
La page « Objectifs de cours » SHALL afficher un tableau d'une ligne par ligne détenue (RG-10), avec les colonnes « Instrument », « Valeur actuelle », « Cours », « N/A », « Objectif bas », « Objectif central », « Objectif haut », « Écart à l'objectif central » et « Fourchette ». Sous le nom figure « <code ISIN> · <symbole> », ou le code ISIN seul. Les lignes soldées n'y figurent pas.

#### Scenario: Deux lignes détenues et une ligne soldée
- **WHEN** les lignes LVMH et NVIDIA Corp. sont détenues, la ligne Sanofi est soldée et l'utilisateur ouvre la page « Objectifs de cours »
- **THEN** le tableau a deux lignes, LVMH et NVIDIA Corp., avec les neuf colonnes dans l'ordre, et Sanofi n'apparaît pas

### Requirement: RG-142 Ordre du tableau des objectifs
Le tableau des objectifs SHALL présenter les lignes par valeur actuelle décroissante, puis les lignes sans valeur actuelle ; à valeur actuelle égale, et entre lignes sans valeur actuelle, par nom d'instrument puis code ISIN. L'ordre ne dépend ni des objectifs saisis ni de la coche « N/A ».

#### Scenario: Ligne sans valeur actuelle
- **WHEN** LVMH vaut 1 400,00 €, NVIDIA Corp. 600,00 € et aucun cours n'est connu pour Air Liquide
- **THEN** le tableau affiche LVMH, NVIDIA Corp., puis Air Liquide

### Requirement: RG-143 Valeur actuelle et cours d'une ligne
La colonne « Valeur actuelle » SHALL afficher la valeur actuelle de la ligne (RG-11), ou « — ». La colonne « Cours » affiche le dernier cours récupéré dans la devise de cotation, avec 2 décimales, suivi de « € » ou du code de la devise, ou « — » sans cours ou si sa devise n'est pas connue. La date des cours suit RG-63 sous le titre et RG-64 sous le cours.

#### Scenario: Action cotée en dollars
- **WHEN** NVIDIA Corp. détient 10 actions dont le dernier cours est de 180,00 USD, soit 162,00 €
- **THEN** la ligne affiche « 1 620,00 € » en valeur actuelle et « 180,00 USD » en cours

### Requirement: RG-144 Saisie des objectifs d'une ligne
Chaque ligne SHALL avoir trois champs, « Objectif bas », « Objectif central » et « Objectif haut », exprimés dans la devise du cours de la ligne, chacun facultatif. Un objectif est un nombre strictement positif, inférieur à 10 000 000, d'au plus 4 décimales sans compter les zéros finaux, saisi avec une virgule ou un point ; sinon le champ affiche « L'objectif doit être un nombre strictement positif, inférieur à 10 000 000, avec au plus 4 décimales. » Un champ vidé efface l'objectif.

#### Scenario: Objectif décimal
- **WHEN** l'utilisateur saisit « 28.3 » dans « Objectif central » pour une ligne et enregistre
- **THEN** l'objectif central de la ligne est enregistré et affiché « 28,3 »

#### Scenario: Objectif nul
- **WHEN** l'utilisateur saisit « 0 » dans « Objectif bas » et enregistre
- **THEN** le champ affiche « L'objectif doit être un nombre strictement positif, inférieur à 10 000 000, avec au plus 4 décimales. » et aucun objectif n'est enregistré

### Requirement: RG-145 Ordre des objectifs d'une ligne
Les objectifs saisis d'une même ligne SHALL respecter bas ≤ central ≤ haut, les champs vides n'étant pas comparés ; sinon la ligne affiche « Les objectifs doivent aller du plus bas au plus haut : bas, central, haut. » Des objectifs égaux sont acceptés.

#### Scenario: Objectif bas au-dessus du central
- **WHEN** l'utilisateur saisit 30 en objectif bas et 28,3 en objectif central pour une ligne et enregistre
- **THEN** la ligne affiche « Les objectifs doivent aller du plus bas au plus haut : bas, central, haut. » et aucun objectif n'est enregistré

### Requirement: RG-146 Enregistrement des objectifs
Un seul bouton « Enregistrer », sous le tableau, SHALL enregistrer en une fois les objectifs et les coches « N/A » de toutes les lignes, puis afficher la page à jour avec « Objectifs enregistrés. » Si une valeur est refusée (RG-144, RG-145), rien n'est enregistré : la page garde toutes les saisies, signale chaque erreur à sa place et affiche en haut « Aucun objectif n'a été enregistré : corrigez les valeurs signalées. »

#### Scenario: Deux lignes saisies
- **WHEN** l'utilisateur saisit des objectifs pour LVMH et NVIDIA Corp. puis clique sur « Enregistrer »
- **THEN** le message « Objectifs enregistrés. » est affiché et les deux lignes affichent leurs objectifs, leur écart et leur fourchette

#### Scenario: Une valeur refusée
- **WHEN** l'utilisateur saisit des objectifs valides pour LVMH, « abc » en objectif haut pour NVIDIA Corp., puis clique sur « Enregistrer »
- **THEN** le message « Aucun objectif n'a été enregistré : corrigez les valeurs signalées. » est affiché, avec l'erreur sous le champ de NVIDIA Corp. et les saisies de LVMH conservées à l'écran

### Requirement: RG-147 Ligne non applicable
Cocher « N/A » sur une ligne SHALL rendre aussitôt ses trois champs inactifs, sans effacer les objectifs. Après enregistrement, la ligne est estompée, ses cases « Écart à l'objectif central » et « Fourchette » sont vides et elle est exclue du potentiel moyen pondéré (RG-150) et des chiffres de « Lignes avec un objectif central » (RG-151, RG-156), sauf du nombre de lignes non applicables (RG-157). Décocher rend les champs modifiables, avec les objectifs conservés.

#### Scenario: Ligne cochée puis décochée
- **WHEN** NVIDIA Corp. a un objectif central de 200, l'utilisateur coche « N/A », enregistre, puis décoche « N/A » et enregistre
- **THEN** NVIDIA Corp. retrouve son objectif central de 200 et compte de nouveau dans les chiffres clés

### Requirement: RG-148 Écart à l'objectif central
L'écart à l'objectif central SHALL être l'objectif central divisé par le cours dans sa devise de cotation (RG-143), moins 1, affiché en pourcentage avec 2 décimales, précédé de « + » s'il est positif, en vert s'il est positif et en rouge s'il est négatif (RG-62). Il affiche « — » sans objectif central, sans cours ou avec un cours nul.

#### Scenario: Cours sous l'objectif central
- **WHEN** une ligne a un cours de 19,04 € et un objectif central de 28,3
- **THEN** l'écart affiché est « +48,63 % », en vert

### Requirement: RG-149 Fourchette d'une ligne
La colonne « Fourchette » SHALL représenter une barre horizontale portant un repère fin pour l'objectif bas, un repère plus épais et plus haut pour l'objectif central et un repère fin pour l'objectif haut, et le cours par un point plein. Le central et un cours compris entre le bas et le haut sont placés en proportion entre les repères bas et haut. La barre n'est dessinée qu'avec un objectif bas et un objectif haut différents ; repère central et point sont omis s'ils manquent.

#### Scenario: Fourchette de la maquette
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 19,04 €
- **THEN** le repère central est vers 49 % de la distance entre les repères bas et haut, et le point plein du cours vers 23 %, sur la barre

#### Scenario: Cours au-dessus de l'objectif haut
- **WHEN** une ligne a les objectifs 10,8, 28,3 et 46,8 et un cours de 50,00 €
- **THEN** le point plein du cours est à droite de la barre, hors de celle-ci, relié à la barre par un trait fin (RG-155)

### Requirement: RG-150 Potentiel moyen pondéré
Le chiffre clé « Potentiel moyen pondéré » SHALL être la moyenne des écarts à l'objectif central (RG-148), pondérée par la valeur actuelle, des lignes non cochées « N/A » ayant un écart et une valeur actuelle. Il est affiché comme un écart (RG-148), ou « — » si aucune ligne n'est retenue ou si leurs valeurs actuelles sont toutes nulles.

#### Scenario: Deux lignes retenues
- **WHEN** LVMH vaut 1 400,00 € avec un écart de +10,00 % et NVIDIA Corp. vaut 600,00 € avec un écart de -20,00 %
- **THEN** le chiffre clé « Potentiel moyen pondéré » affiche « +1,00 % »

### Requirement: RG-151 Lignes avec un objectif central
Le chiffre clé « Lignes avec un objectif central » SHALL afficher « <n> / <total> », où <total> est le nombre de lignes détenues non cochées « N/A » et <n> le nombre de celles qui ont un objectif central enregistré.

#### Scenario: Une ligne non applicable
- **WHEN** trois lignes sont détenues, LVMH a un objectif central, NVIDIA Corp. n'en a pas et Air Liquide est cochée « N/A »
- **THEN** le chiffre clé « Lignes avec un objectif central » affiche « 1 / 2 »

### Requirement: RG-152 Chiffres clés des objectifs
Au-dessus du tableau, la page SHALL afficher, dans cet ordre, les chiffres clés « Potentiel moyen pondéré » (RG-150) et « Lignes avec un objectif central » (RG-151), calculés sur les objectifs et coches enregistrés.

#### Scenario: Ouverture de la page
- **WHEN** l'utilisateur ouvre la page « Objectifs de cours » avec au moins une ligne détenue
- **THEN** les deux chiffres clés sont affichés au-dessus du tableau, « Potentiel moyen pondéré » en premier

### Requirement: RG-153 Objectifs supprimés quand la ligne n'est plus détenue
Les objectifs et la coche « N/A » d'une ligne SHALL être supprimés définitivement dès qu'elle n'est plus détenue : soldée (RG-10, quantité détenue selon RG-09 et RG-95) ou supprimée (RG-33), quelle qu'en soit la cause, même sans ouvrir la page « Objectifs de cours ». De nouveau détenue, elle n'a ni objectif ni coche. Tant qu'elle reste détenue, ils ne sont jamais modifiés automatiquement, même après une division d'actions.

#### Scenario: Achat exclu puis réintégré
- **WHEN** NVIDIA Corp. a un objectif central de 200, l'utilisateur exclut son seul achat (RG-93), puis le réintègre (RG-94)
- **THEN** la page « Objectifs de cours » affiche NVIDIA Corp. sans objectif, coche « N/A » décochée

#### Scenario: Ligne réimportée
- **WHEN** NVIDIA Corp. a un objectif central de 200, l'utilisateur supprime son seul import puis le réimporte
- **THEN** la page « Objectifs de cours » affiche NVIDIA Corp. sans objectif, coche « N/A » décochée

### Requirement: RG-154 Aucune ligne détenue sur la page des objectifs
Sans ligne, la page « Objectifs de cours » SHALL afficher seulement « Aucune ligne. Importez un export de votre courtier. » ; avec des lignes toutes soldées, seulement « Aucune ligne détenue. ». Dans les deux cas, ni chiffres clés, ni tableau, ni date des cours ne sont affichés.

#### Scenario: Lignes toutes soldées
- **WHEN** toutes les lignes ont le statut « Soldée » et l'utilisateur ouvre la page « Objectifs de cours »
- **THEN** seul le message « Aucune ligne détenue. » est affiché sous le titre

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

### Requirement: RG-241 Objectifs d'un ancien titre
Par exception à RG-153, les objectifs et la coche « N/A » d'un titre rattaché à une autre ligne (RG-228) SHALL être conservés, sans être affichés ni comptés, tant que dure le rattachement. Ils ne sont pas repris par la ligne, qui garde les siens. Si le rattachement est annulé, l'ancien titre les retrouve et RG-153 s'applique de nouveau.

#### Scenario: Rattachement puis annulation
- **WHEN** Beta, détenue, a un objectif central de 30, est rattachée à Beta Corp., puis l'utilisateur annule le rattachement
- **THEN** pendant le rattachement, la page « Objectifs de cours » n'affiche que Beta Corp., avec ses propres objectifs ; après l'annulation, Beta y retrouve son objectif central de 30
