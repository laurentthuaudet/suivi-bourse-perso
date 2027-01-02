# Recette métier — Rendre la page « Lignes » plus visuelle

Trois scénarios sur votre propre portefeuille. Ils ne font que consulter : aucune donnée n'est modifiée, si vous ne cliquez ni sur « Actualiser les cours », ni sur « Importer », ni sur un bouton du panneau d'une ligne autre que sa fermeture.

Ce fichier est public : n'y notez ni nom ni montant.

## Préparer

Lancez l'application si elle ne l'est pas déjà : dans un terminal, à la racine du projet, puis ouvrez http://127.0.0.1:8000
```
php -S 127.0.0.1:8000 -t public
```

Si la page était déjà ouverte, rechargez-la. Aucun fichier à importer.

## Scénarios

### 1. Savoir d'un coup d'œil où en est le portefeuille

1. Ouvrez la page « Lignes » et regardez le bloc du haut.
   → « Valeur actuelle » est le plus grand chiffre, et « Gain total » est dans une pastille de couleur.
2. Comparez les barres de « Performance annualisée » et de « CW8 à flux identiques ».
3. Cliquez sur « 1 an » (ou sur « Cette année » si « 1 an » n'est pas proposé), puis revenez à « Depuis le début ».
   → « Rendement de la période » s'ajoute sous le gain, et les barres changent avec les chiffres.

**Résultat attendu** (RG-61, RG-299, RG-300, RG-301, RG-307)
- La plus longue barre est celle de la meilleure performance ; une performance négative part vers la gauche.
- Si l'une des deux performances affiche « — », il n'y a aucune barre.
- Les trois totaux sont en petit, sous un trait. Aucun montant n'est séparé de son « € ».

### 2. Repérer les meilleures et les moins bonnes lignes

1. Parcourez le tableau : pastilles devant les noms, barres sous « Rendement total ».
2. Cliquez sur l'en-tête « Rendement total » pour trier, puis recherchez une ligne au rendement moyen.
   → Sa barre garde la même longueur, même si la meilleure ligne n'est plus affichée.
3. Effacez la recherche, puis cherchez « delisted » ou « see », si vous avez de telles lignes.
4. Cliquez sur une pastille, puis fermez le panneau.

**Résultat attendu** (RG-302, RG-303, RG-304, RG-305, RG-306, RG-310)
- Barre verte vers la droite pour un gain, rouge vers la gauche pour une perte ; rien sous « — ».
- Les lettres sont les deux premières du nom ; pour un nom « *Delisted … » ou « **See … », celles du nom entre parenthèses.
- Un clic sur la pastille ouvre la ligne, comme un clic sur son nom.
- Les noms ont plus de place, et les neuf colonnes sont toujours là.

### 3. Lire la page sur un écran étroit et en thème sombre

1. Rétrécissez la fenêtre du navigateur autant que possible, ou ouvrez la page en mode téléphone.
   → Le bloc passe sur une seule colonne.
2. Faites défiler le tableau vers la droite.
3. Changez le « Thème » dans le menu, regardez la page, puis remettez votre choix.

**Résultat attendu** (RG-67, RG-68, RG-299, RG-306, RG-307, RG-309)
- La valeur actuelle reste entière sur une ligne, et seul le tableau défile sur le côté.
- Le nom et la pastille de chaque ligne restent visibles pendant ce défilement.
- Textes, pastilles et barres restent bien lisibles en clair comme en sombre.

## Non couvert par ces scénarios

Rien.

## Choix par défaut

Vous pouvez encore les refuser.

Bloc du haut :

- Ordre : valeur, gain, performance, CW8, puis les trois totaux ; une partie sous l'autre sur écran étroit.
- « Rendement de la période » est à gauche, sous le gain, sans barre.
- La pastille du gain est neutre pour un gain nul ou « — ».
- Les deux barres ont la même échelle, sans plafond, et s'étendent à gauche du zéro si une performance est négative.
- La barre de la performance est verte ou rouge, celle du CW8 d'une couleur neutre.
- Aucune barre si l'une des deux performances manque.

Tableau :

- L'échelle des barres est commune à toutes les lignes : ni le tri ni la recherche ne la changent.
- Pas de plafond : un rendement très supérieur aux autres raccourcit leurs barres.
- Un rendement nul n'a que le trait central, « — » n'a rien, tout autre rendement a une barre visible.
- Pastille : deux premières lettres ou chiffres du nom, en majuscules, signes ignorés.
- Nom « *Delisted » ou « **See » : la première parenthèse compte ; sans parenthèse, ou si elle est vide, la pastille affiche « DE » ou « SE » ; non fermée, le texte qui la suit est utilisé.
- Six couleurs de pastille, tirées du code ISIN, sans signification et sans lien avec le camembert.
- Colonne des noms d'au moins 256 pixels sur grand écran ; le tableau défile un peu plus tôt dans son cadre.
- Pastille plus petite sur téléphone ; barres et pastilles sans animation ni infobulle.

**Précisés depuis votre validation** :

- Dans le tableau, les rendements inférieurs à un dixième environ du plus grand ont la même petite barre, pour rester visibles : seul le chiffre les départage.
- Dans le bloc du haut, une très petite performance de signe opposé à l'autre garde une barre visible ; l'autre barre est alors un peu raccourcie.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Savoir d'un coup d'œil où en est le portefeuille | OK | « Tout OK », le 02/01/2027 |
| 2. Repérer les meilleures et les moins bonnes lignes | OK | « Tout OK », le 02/01/2027 |
| 3. Lire la page sur un écran étroit et en thème sombre | OK | « Tout OK », le 02/01/2027 |
