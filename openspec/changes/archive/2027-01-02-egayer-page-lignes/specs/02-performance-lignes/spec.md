# Spec Delta

## MODIFIED Requirements

### Requirement: RG-61 Chiffres clés du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau, dans un seul bloc, sept chiffres clés, dans cet ordre : « Valeur actuelle » (RG-27), « Gain total » (RG-60), « Performance annualisée » (RG-15, RG-19), « CW8 à flux identiques » (RG-105, RG-108), « Total investi », « Total perçu » (RG-27) et « Argent net engagé » (RG-244). Sur une période choisie, un huitième, « Rendement de la période » (RG-287), suit le gain.

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les sept chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

#### Scenario: Période choisie
- **WHEN** l'utilisateur clique sur le raccourci « 1 an »
- **THEN** huit chiffres clés sont affichés, « Rendement de la période » entre « Gain de la période » et « Performance annualisée »

## ADDED Requirements

### Requirement: RG-299 Mise en avant de la valeur et du gain
Dans le bloc des chiffres clés (RG-61), la valeur actuelle SHALL être écrite plus grand que tout autre chiffre et le gain figurer en dessous dans une pastille verte s'il est positif, rouge s'il est négatif, neutre s'il est nul ou « — » (RG-62). « Total investi », « Total perçu » et « Argent net engagé » sont écrits en petit, en bas du bloc, sous un trait.

#### Scenario: Portefeuille en gain
- **WHEN** la valeur actuelle du portefeuille est de 12 000,00 € et son gain de 1 500,00 €
- **THEN** « 12 000,00 € » est le chiffre le plus grand du bloc et « +1 500,00 € » est affiché en dessous dans une pastille verte

### Requirement: RG-300 Barres de performance du portefeuille
Sous les chiffres clés « Performance annualisée » et « CW8 à flux identiques » SHALL figurer une barre horizontale, de longueur proportionnelle à la valeur affichée. Les deux barres partent du même zéro, à la même échelle, vers la droite pour une valeur positive, vers la gauche pour une valeur négative ; la plus grande étendue occupe toute la place. Une valeur affichée « 0,00 % » n'a pas de barre.

#### Scenario: Portefeuille plus performant que le CW8
- **WHEN** « Performance annualisée » affiche « 12,00 % » et « CW8 à flux identiques » « 8,00 % »
- **THEN** la barre de la performance occupe toute la place et celle du CW8 les deux tiers

#### Scenario: Portefeuille en perte
- **WHEN** « Performance annualisée » affiche « -3,00 % » et « CW8 à flux identiques » « 6,00 % »
- **THEN** la barre de la performance part du zéro vers la gauche et celle du CW8 vers la droite, deux fois plus longue

### Requirement: RG-301 Performance du portefeuille sans comparaison
Si « Performance annualisée » ou « CW8 à flux identiques » affiche « — » (RG-15, RG-108), les deux barres de RG-300 SHALL être absentes ; les chiffres et leurs mentions restent affichés.

#### Scenario: Cours du CW8 inconnu
- **WHEN** « Performance annualisée » affiche « 6,00 % » et « CW8 à flux identiques » « — », suivi de « Cours du CW8 inconnu au 05/01/2009 »
- **THEN** ces textes sont affichés, sans aucune barre

### Requirement: RG-302 Barre de rendement d'une ligne
Dans la liste des lignes, sous chaque rendement (RG-85, RG-293) SHALL figurer une barre partant d'un trait central, verte vers la droite s'il est positif, rouge vers la gauche s'il est négatif. Sa longueur est proportionnelle au rendement affiché : une moitié entière correspond au plus grand rendement, en valeur absolue, de toutes les lignes de la liste, y compris celles que la recherche écarte, sans celles que masque la période (RG-290).

#### Scenario: Un gain et une perte
- **WHEN** les seules lignes, Alpha et Beta, ont un rendement total de 40,00 % et de -20,00 %
- **THEN** sous « Rendement total », la barre d'Alpha, verte, occupe toute la moitié droite et celle de Beta, rouge, la moitié de la partie gauche

#### Scenario: Recherche
- **WHEN** dans le même cas, l'utilisateur recherche « beta » et seule Beta est affichée
- **THEN** la barre de Beta garde la même longueur

### Requirement: RG-303 Rendement nul, absent ou très petit
Un rendement affiché « 0,00 % » SHALL n'avoir que le trait central de RG-302, et un rendement « — » ni trait ni barre. Tout autre rendement a une barre visible, même très petit face au plus grand.

#### Scenario: Ligne sans rendement connu
- **WHEN** la ligne Gamma affiche « — » en « Rendement total »
- **THEN** sa case ne contient que « — », sans trait ni barre

#### Scenario: Ligne écrasée par une autre
- **WHEN** Alpha a un rendement total de 2 000,00 % et Beta de 0,50 %
- **THEN** Beta a une barre verte très courte, mais visible

### Requirement: RG-304 Pastille d'initiales
Devant le nom de chaque instrument, la liste des lignes SHALL afficher une pastille ronde contenant les deux premières lettres ou chiffres de ce nom, en majuscules, sans compter les espaces ni les signes. Un nom qui n'en a qu'un n'en affiche qu'un ; un nom qui n'en a aucun, les deux premières lettres du code ISIN. Un nom annoté par le courtier suit RG-310.

#### Scenario: Nom courant
- **WHEN** la liste contient la ligne « Alpha »
- **THEN** la pastille placée devant « Alpha » contient « AL »

#### Scenario: Nom commençant par un signe
- **WHEN** la liste contient la ligne « *3 Beta »
- **THEN** sa pastille contient « 3B »

### Requirement: RG-310 Initiales d'un nom annoté par le courtier
Pour un nom commençant par « *Delisted » ou « **See », les initiales (RG-304) SHALL venir du texte placé après la première parenthèse ouvrante, jusqu'à sa fermeture ou, sans elle, jusqu'à la fin du nom. Sans parenthèse, ou si ce texte n'a ni lettre ni chiffre, elles viennent du nom entier. Le nom affiché à côté ne change pas.

#### Scenario: Action retirée de la cote
- **WHEN** la liste contient la ligne « *Delisted 20250101 (Alpha SA) »
- **THEN** sa pastille contient « AL » et le nom affiché reste « *Delisted 20250101 (Alpha SA) »

#### Scenario: Parenthèses dans un nom ordinaire
- **WHEN** la liste contient la ligne « Alpha (Class A) »
- **THEN** sa pastille contient « AL », tiré du début du nom

### Requirement: RG-305 Couleur de la pastille d'initiales
La couleur de la pastille d'initiales SHALL dépendre du seul code ISIN de la ligne, parmi six couleurs : elle est la même à chaque visite, quels que soient le tri, la recherche, la période et les cours. Elle n'a aucune signification et n'est ni verte, ni rouge, ni celle d'une pastille de statut (RG-109). Plusieurs lignes peuvent avoir la même couleur.

#### Scenario: Visite suivante
- **WHEN** l'utilisateur trie la liste, actualise les cours, puis rouvre la liste le lendemain
- **THEN** la pastille d'Alpha a la même couleur que la veille

### Requirement: RG-306 Largeur de la colonne « Instrument »
Sur une fenêtre d'au moins 1024 pixels de large, la colonne « Instrument » de la liste des lignes SHALL faire au moins 256 pixels de large. Sur un écran de 360 pixels, elle occupe au plus 55 % de sa largeur, pastille comprise. Un nom trop long passe à la ligne, sans jamais être tronqué.

#### Scenario: Fenêtre de 1024 pixels, menu ouvert
- **WHEN** la fenêtre fait 1024 pixels de large, le menu latéral est ouvert et l'utilisateur ouvre la liste des lignes
- **THEN** la colonne « Instrument » fait au moins 256 pixels et les neuf colonnes restent accessibles en faisant défiler le tableau dans son cadre

### Requirement: RG-307 Montants non coupés
Dans les chiffres clés (RG-61) et le tableau de la liste des lignes, un nombre SHALL toujours être sur la même ligne que son signe et que le « € », le « % » ou le « pts » qui le suit, à partir de 360 pixels de large.

#### Scenario: Chiffres clés sur téléphone
- **WHEN** la valeur actuelle est de 1 234 567,89 € et l'utilisateur ouvre la liste des lignes sur un écran de 360 pixels de large
- **THEN** « 1 234 567,89 € » est affiché en entier sur une seule ligne, sans défilement horizontal de la page
