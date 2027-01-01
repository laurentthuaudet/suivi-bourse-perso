# Recette métier — Compléter quatre petites règles

Trois scénarios courts, sur votre propre portefeuille. Les scénarios 1 et 3 modifient une ligne, puis la remettent dans son état de départ : allez jusqu'à leur dernière étape.

Ce fichier est public : il ne cite aucune de vos lignes, vous choisissez.

## Préparer

1. **Sauvegarder vos données**, par précaution : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application** si elle ne l'est pas déjà, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```

Aucun fichier à importer.

## Scénarios

### 1. Exclure une opération sans perdre sa place dans la liste

1. Sur la page « Lignes », faites défiler la liste vers le bas (réduisez la hauteur de la fenêtre si elle tient à l'écran). Repérez les lignes visibles et cliquez sur le nom de l'une d'elles, qui a un dividende.
2. Dans le panneau, sur ce dividende, cliquez sur « Exclure ».
   → « Opération exclue du calcul. » s'affiche. Derrière le panneau, la liste n'a pas bougé.
3. Sur la même opération, cliquez sur « Réintégrer » (pas sur « Tout réintégrer », qui toucherait vos autres exclusions).
   → « Opération réintégrée dans le calcul. » s'affiche.
4. Fermez le panneau.

**Résultat attendu** (RG-79, RG-93, RG-94)
- La liste est à l'endroit où vous l'aviez laissée, et la ligne a retrouvé ses chiffres.

### 2. Ouvrir une adresse au numéro impossible

1. Ouvrez http://127.0.0.1:8000/ligne/99999999999
   → La liste des lignes s'affiche avec « Cette ligne n'existe plus. Consultez la liste des lignes. »
2. Ouvrez http://127.0.0.1:8000/imports/99999999999/suppression
   → La page « Imports » s'affiche avec « Cet import a déjà été supprimé. »

**Résultat attendu** (RG-273, RG-37, RG-35)
- Aucune page d'erreur, et vos imports sont tous là.

### 3. Rattacher une ligne à un autre titre, puis annuler

1. Choisissez deux lignes : une ligne dont vous détenez des actions, et une ligne de destination, si possible avec un nom qui finit par un point (« … Corp. », « … Inc. »). Notez la quantité et la performance de chacune.
2. Ouvrez la première. Sous les opérations importées, cliquez sur « Rattacher à un autre titre ».
3. Choisissez la ligne de destination, la date du jour et le nombre d'actions affiché dans la boîte, puis cliquez sur « Enregistrer ».
   → Le panneau de la ligne de destination s'ouvre avec « Titre rattaché à … », suivi d'**un seul point**, que le nom en ait déjà un ou non.
4. Dans ce panneau, sous « Anciens titres », cliquez sur « Annuler le rattachement » du titre que vous venez de rattacher.
   → Le message indique que la première ligne est de nouveau séparée.

**Résultat attendu** (RG-227, RG-233)
- Les deux lignes sont de nouveau dans la liste, avec la quantité et la performance notées au départ.

## Non couvert par ces scénarios

Rien. Le contraste de l'icône du menu et du contour de sélection (RG-274) ne change pas à l'écran et est mesuré par un test automatique, comme le point final du message de suppression d'une ligne (RG-258).

## Choix par défaut

Vous pouvez encore les refuser. Aucun n'a été ajouté depuis votre validation.

- Un numéro impossible donne le même message qu'un élément supprimé, sans message particulier.
- La règle de contraste ne porte que sur l'icône du bouton du menu, menu ouvert ou fermé, et sur le contour de sélection des liens du menu.
- La position de la liste est décrite par une seule règle, valable pour tous les boutons du panneau sans boîte de dialogue. Après une boîte de dialogue, la liste revient toujours en haut, comme vous l'avez décidé.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Exclure une opération sans perdre sa place dans la liste | OK | Accepté le 01/01/2027 : « Tout OK » |
| 2. Ouvrir une adresse au numéro impossible | OK | Accepté le 01/01/2027 : « Tout OK » |
| 3. Rattacher une ligne à un autre titre, puis annuler | OK | Accepté le 01/01/2027 : « Tout OK » |
