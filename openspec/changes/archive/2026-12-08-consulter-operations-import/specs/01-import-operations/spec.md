## ADDED Requirements

### Requirement: RG-130 Panneau d'un import
Dans la page « Imports », un clic sur le nom du fichier d'un import, ou ailleurs sur sa ligne du tableau sauf sur « Supprimer », SHALL ouvrir le panneau de cet import par-dessus la page, qui reste visible derrière, estompée et inutilisable. Le panneau se consulte seulement : il ne permet aucune modification. Il suit RG-67 et RG-68 comme une page.

#### Scenario: Ouverture du panneau
- **WHEN** l'utilisateur clique sur « operations.xlsx » dans la page « Imports »
- **THEN** le panneau de l'import « operations.xlsx » s'affiche par-dessus la page « Imports », sans bouton « Exclure », « Réintégrer » ni « Supprimer »

#### Scenario: Clic sur « Supprimer »
- **WHEN** l'utilisateur clique sur « Supprimer » dans la ligne de l'import « operations.xlsx »
- **THEN** la boîte de dialogue « Supprimer un import » s'affiche (RG-45) et le panneau ne s'ouvre pas

### Requirement: RG-131 En-tête du panneau d'un import
Le panneau d'un import SHALL afficher en tête le nom du fichier, puis « <export> · Importé le <date> », où <date> est la date et l'heure de Paris de l'import, puis « <n> opération(s) importée(s), <i> déjà présente(s) ignorée(s). » et, si au moins une de ses opérations est exclue du calcul (RG-93), « Opération(s) exclue(s) du calcul : <e>. », et le bouton « Fermer », affiché « × ».

#### Scenario: Import avec une opération exclue
- **WHEN** l'export « Opérations » « operations.xlsx », importé le 02/12/2026 à 14:05 avec 9 opérations importées dont une exclue et 2 ignorées, est ouvert dans le panneau
- **THEN** l'en-tête affiche « operations.xlsx », « Opérations · Importé le 02/12/2026 14:05 », « 9 opération(s) importée(s), 2 déjà présente(s) ignorée(s). » et « Opération(s) exclue(s) du calcul : 1. »

### Requirement: RG-132 Opérations importées d'un import
Le panneau d'un import SHALL afficher, sous le titre « Opérations importées », toutes les opérations et opérations sur titres créées par cet import, exclues comprises, par date croissante puis dans l'ordre du fichier, avec les colonnes « Date », « Instrument » (nom actuel de la ligne, code ISIN en dessous), « Opération », « Quantité », « Montant » et « Calcul ». Libellés, cases vides, signes et couleurs suivent RG-25.

#### Scenario: Import de deux lignes
- **WHEN** l'import ouvert a créé un achat de 10 LVMH le 05/01/2021 pour -1 000,00 € et une vente de 30 Sanofi le 01/03/2024 pour 2 696,50 €
- **THEN** la section « Opérations importées » affiche l'achat puis la vente, avec « Achat », « 10 », « -1 000,00 € », puis « Vente », « -30 », « 2 696,50 € », et « FR0000120578 » sous « Sanofi »

### Requirement: RG-133 Opération exclue dans le panneau d'un import
Dans les opérations importées du panneau d'un import, une opération exclue du calcul (RG-93) SHALL afficher « Exclue du calcul » dans la colonne « Calcul » et son montant sans couleur, sans bouton ; la case « Calcul » d'une opération non exclue est vide.

#### Scenario: Dividende exclu
- **WHEN** le dividende de 100,80 € de Sanofi, créé par l'import ouvert, est exclu du calcul
- **THEN** il est affiché à sa date avec « Exclue du calcul », son montant sans couleur et sans bouton « Réintégrer »

### Requirement: RG-134 Opérations ignorées d'un import
Le panneau d'un import SHALL afficher, sous le titre « Opérations ignorées » et le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », chaque opération du fichier ignorée par RG-04, telle que lue dans le fichier : « Date », « Instrument » (nom et code ISIN du fichier), « Opération », « Quantité » et « Montant », sans couleur, par date croissante puis dans l'ordre du fichier. Ce détail est conservé avec l'import et supprimé avec lui.

#### Scenario: Ré-import partiel
- **WHEN** l'utilisateur importe un export « Opérations » de 3 opérations dont l'achat de LVMH du 05/01/2021, déjà présent, puis ouvre le panneau de cet import
- **THEN** la section « Opérations ignorées » affiche le seul achat de LVMH du 05/01/2021, et les deux autres opérations figurent dans les opérations importées

### Requirement: RG-135 Opérations ignorées d'un import ancien
Pour un import fait avant la conservation du détail des opérations ignorées et qui en a ignoré au moins une, le panneau SHALL afficher sous « Opérations ignorées » et le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », à la place du tableau, « Le détail des opérations ignorées n'a pas été conservé pour cet import, antérieur à leur affichage. »

#### Scenario: Import antérieur avec 9 opérations ignorées
- **WHEN** l'utilisateur ouvre le panneau d'un import fait avant ce changement, qui a ignoré 9 opérations
- **THEN** l'en-tête indique « 0 opération(s) importée(s), 9 déjà présente(s) ignorée(s). » et la section « Opérations ignorées » affiche « Le détail des opérations ignorées n'a pas été conservé pour cet import, antérieur à leur affichage. »

### Requirement: RG-136 Sections vides du panneau d'un import
Lorsqu'un import n'a créé aucune opération, le panneau SHALL afficher « Aucune opération importée par ce fichier. » sous « Opérations importées » ; lorsqu'il n'en a ignoré aucune, « Aucune opération ignorée. » sous « Opérations ignorées », chacun à la place du tableau.

#### Scenario: Fichier entièrement déjà importé
- **WHEN** l'utilisateur ouvre le panneau d'un import qui a ignoré ses 9 opérations
- **THEN** « Aucune opération importée par ce fichier. » est affiché sous « Opérations importées » et les 9 opérations sont listées sous « Opérations ignorées »

### Requirement: RG-137 Fermeture du panneau d'un import
Le bouton « Fermer », la touche Échap, un clic en dehors du panneau et la page précédente du navigateur SHALL fermer le panneau d'un import. La page « Imports » est alors affichée à la même position, et la sélection clavier est sur le nom du fichier de l'import.

#### Scenario: Fermeture par la touche Échap
- **WHEN** le panneau de l'import « titres.xlsx » est ouvert et l'utilisateur appuie sur la touche Échap
- **THEN** le panneau se ferme et la sélection clavier est sur « titres.xlsx » dans la page « Imports »

### Requirement: RG-138 Adresse du panneau d'un import
Le panneau d'un import SHALL avoir sa propre adresse : recharger la page, ou ouvrir cette adresse depuis un favori, affiche la page « Imports » avec le panneau de cet import ouvert par-dessus.

#### Scenario: Rechargement avec le panneau ouvert
- **WHEN** le panneau de l'import « operations.xlsx » est ouvert et l'utilisateur recharge la page
- **THEN** la page « Imports » est affichée avec le panneau de l'import « operations.xlsx » ouvert par-dessus

### Requirement: RG-139 Page de secours du panneau d'un import
Si le panneau ne peut pas s'afficher par-dessus la page « Imports », le nom du fichier SHALL ouvrir une page présentant le même contenu ; son bouton « Fermer » ramène à la page « Imports ».

#### Scenario: Panneau indisponible
- **WHEN** le navigateur ne peut pas afficher le panneau et l'utilisateur clique sur « operations.xlsx »
- **THEN** une page affiche l'en-tête, les opérations importées et les opérations ignorées de cet import, avec le bouton « Fermer »

### Requirement: RG-140 Import inexistant
Si l'utilisateur ouvre le panneau d'un import qui n'existe plus, l'application SHALL afficher la page « Imports », sans panneau, avec le message « Cet import n'existe plus. Consultez la liste des imports. », sans rien modifier.

#### Scenario: Panneau rechargé après suppression
- **WHEN** le panneau de l'import « operations.xlsx » est ouvert, l'import a été supprimé dans un autre onglet et l'utilisateur recharge la page
- **THEN** la page « Imports » est affichée, sans panneau, avec le message « Cet import n'existe plus. Consultez la liste des imports. »
