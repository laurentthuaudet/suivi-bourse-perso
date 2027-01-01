# Recette métier — Choisir la période de calcul de la performance

Trois scénarios sur votre propre portefeuille. Ils ne font que consulter : aucune donnée n'est modifiée.

Ce fichier est public : il ne cite aucune de vos lignes, vous choisissez. N'y notez ni nom ni montant.

## Préparer

Lancez l'application si elle ne l'est pas déjà : dans un terminal, à la racine du projet, puis ouvrez http://127.0.0.1:8000
```
php -S 127.0.0.1:8000 -t public
```

Aucun fichier à importer.

## Scénarios

### 1. Savoir ce que le portefeuille a rapporté sur un an

1. Ouvrez la page « Lignes ».
   → « Depuis le début » est signalé dans « Période de calcul », et vos chiffres habituels sont affichés.
2. Cliquez sur « 1 an » (ou sur « Cette année » si « 1 an » n'est pas proposé).
   → Les deux dates se remplissent et les chiffres changent. « Rendement de la période » apparaît, à côté de « Performance annualisée ».
3. Ouvrez une action que vous déteniez déjà au début de la période, si possible sans achat ni vente depuis.
   → Les dates de la période sont rappelées au-dessus des chiffres clés.
4. Regardez « Flux retenus pour le calcul ».

**Résultat attendu** (RG-276, RG-277, RG-280, RG-284, RG-286, RG-287, RG-289, RG-294)
- Le premier flux est « Valeur au début de la période », et non votre prix d'achat.
- Le gain de la période est la somme des flux affichés : sans opération ni dividende, c'est la valeur actuelle moins la valeur au début.
- Le rendement du CW8 et l'écart sont affichés sous le rendement de la période, s'ils sont calculables.
- La frise et les opérations importées portent toujours sur toute la durée.

### 2. Revenir sur une période passée

1. Sur la page « Lignes », saisissez deux dates passées, par exemple une année civile complète, puis cliquez sur « Appliquer ». Choisissez si possible une période sans l'une de vos lignes, vendue avant ou achetée après.
   → Les colonnes et les chiffres clés parlent de « Valeur au » suivi de la date de fin.
2. Parcourez la liste, et le texte sous le tableau.
3. Remplacez la date de début par une date antérieure à votre première opération, puis cliquez sur « Appliquer ».
   → Un message sous « Début » donne la date de votre première opération. Les chiffres sont ceux de « Depuis le début ».

**Résultat attendu** (RG-278, RG-279, RG-281, RG-285, RG-288, RG-290, RG-292, RG-293)
- Les lignes ni détenues ni concernées par une opération pendant la période sont masquées, et leur nombre est indiqué sous le tableau.
- Une ligne vendue après la date de fin apparaît avec le nombre d'actions détenues à cette date.
- Si la valeur d'une ligne est inconnue à l'une des deux dates, elle affiche « — », et un message sous les chiffres clés la nomme : le portefeuille est calculé sans elle.

### 3. Garder la période en naviguant

1. Cliquez sur « Cette année » (ou sur un autre raccourci proposé que « Depuis le début »), puis triez la liste par « Rendement de la période » et recherchez une ligne.
2. Ouvrez cette ligne, fermez son panneau, puis rechargez la page.
   → La période, le tri et la recherche sont toujours là.
3. Cliquez sur « Lignes » dans le menu.

**Résultat attendu** (RG-298, RG-277)
- La liste revient à « Depuis le début », complète, avec les chiffres vus au départ du scénario 1.

## Non couvert par ces scénarios

Rien.

## Choix par défaut

Vous pouvez encore les refuser.

Qui touchent un chiffre :

- La valeur au début utilise le cours de clôture de la date de début ; les opérations de ce jour comptent dans la période.
- Les opérations du jour de la fin comptent, et la valeur à la fin est celle d'après ces opérations.
- La valeur au début est incluse dans « Total investi », « Argent net engagé » et « Capital max engagé ».
- La colonne « Durée de détention » ne compte que la période ; le panneau garde les périodes complètes.

De présentation :

- Un raccourci qui remonterait avant votre première opération n'est pas proposé.
- La première date possible tient compte des opérations exclues ; une période d'un seul jour est acceptée.
- Une période refusée affiche un message et les chiffres depuis le début, sans revenir à la période précédente.
- Une ligne sans valeur connue reste dans la liste, avec « — ».
- Le nombre de lignes masquées est indiqué sous le tableau.
- Le statut et la quantité de la liste sont ceux de la date de fin ; l'en-tête du panneau reste à aujourd'hui.
- Les colonnes et les chiffres clés sont renommés quand leur sens change.
- Le message des lignes à corriger porte toujours sur toutes les lignes.
- La mention « moins d'un an » se compte jusqu'à la date de fin.
- La période suit le tri et la recherche ; « Lignes » dans le menu revient à « Depuis le début ».

**Ajoutés depuis votre validation** :

- Si la période masque toutes les lignes, leur nombre n'est pas affiché : un seul message le dit.
- Dans le panneau d'une ligne masquée, les dates ne sont pas rappelées une seconde fois.
- Si la performance annualisée n'est pas calculable, « CW8 à flux identiques » affiche « — » seul, même si un cours du CW8 manque.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Savoir ce que le portefeuille a rapporté sur un an | OK | « Tout OK » (01/01/2027) |
| 2. Revenir sur une période passée | OK | « Tout OK » (01/01/2027) |
| 3. Garder la période en naviguant | OK | « Tout OK » (01/01/2027) |
