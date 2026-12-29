# Recette métier — Enregistrer les actions reçues lors d'une scission

Trois scénarios, sur votre propre portefeuille, à faire dans l'ordre.

Ce fichier est public : il dit « l'ancien titre » (celui qui a donné des actions) et « le titre reçu ». Les noms à utiliser vous sont donnés dans la conversation.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. **Fichiers à importer** : aucun.
4. Cliquez sur « Actualiser les cours », puis notez les chiffres clés en haut de la page « Lignes ». Ne recliquez sur ce bouton que lorsque c'est demandé : de nouveaux cours changeraient ces chiffres.

**Point de départ** : le message en haut de la page « Lignes » signale trois lignes. Deux ont « plus d'actions vendues que détenues » : ce sont les titres reçus. La troisième, au code ISIN provisoire, a un événement non pris en compte.

## Scénarios

### 1. Enregistrer une scission simple

Prenez le titre reçu dont la scission n'est inscrite qu'une fois.

1. Dans le message, cliquez sur le titre reçu.
   → Sa quantité détenue est négative. Notez-la sans le signe moins : c'est le nombre d'actions qui manque. Comparez-le à l'avis de votre courtier.
2. Fermez, puis ouvrez l'ancien titre. Notez sa quantité et ses chiffres.
3. En face de « Scission ou distribution de BSA », cliquez sur « Saisir les actions reçues ». Le bouton est là même si l'événement porte « (traité) ».
   → Une boîte « Actions reçues le … » s'ouvre, à la date de la scission.
4. Choisissez le titre reçu dans la liste, saisissez le nombre d'actions, puis cliquez sur « Enregistrer ».
   → « Actions reçues enregistrées. » s'affiche. L'événement indique le nombre d'actions et le nom du titre reçu. La quantité et les chiffres de l'ancien titre n'ont pas changé.
5. Fermez, puis cherchez le titre reçu dans la liste et ouvrez-le.

**Résultat attendu** (RG-252, RG-255, RG-256, RG-260, RG-261)
- Le titre reçu est « Soldée », avec une quantité de 0. Il n'est plus dans le message.
- Sa période de détention va de la scission à la vente.
- Sa frise commence par un point gris à la date de la scission. En le survolant, vous lisez le nombre d'actions reçues et le nom de l'ancien titre.
- La section « Actions reçues lors d'une scission » dit la même chose.
- Son gain est inchangé : tout le produit de la vente. Sa performance affiche « — », faute de prix d'achat.

### 2. Enregistrer une scission inscrite en plusieurs rangées

Prenez l'autre titre reçu. Son ancien titre a été rattaché au titre actuel : c'est la ligne du titre actuel qu'il faut ouvrir.

1. Ouvrez le titre reçu depuis le message et notez le nombre d'actions qui manque, comme au scénario 1. Fermez.
2. Ouvrez la ligne du titre actuel. Repérez les rangées « Scission ou distribution de BSA » : elles portent la mention « Ancien titre : … ».
3. Sur **une seule** de ces rangées, de préférence celle sans montant, cliquez sur « Saisir les actions reçues ». Choisissez le titre reçu, saisissez le nombre et enregistrez.
   → « Actions reçues enregistrées. » s'affiche. La quantité du titre actuel n'a pas changé.
4. Si une autre rangée de cette scission n'est pas « (traité) », cliquez sur « Marquer comme traité ».
5. Fermez. Dans le message, ouvrez la ligne au code ISIN provisoire et cliquez sur « Marquer comme traité » en face de son événement.
   → « Événement marqué comme traité. » s'affiche.
6. Fermez, puis comparez les chiffres clés avec ceux notés au départ.
   → Ce sont les mêmes.
7. Pour finir, cliquez sur « Actualiser les cours », rouvrez ce titre reçu, puis notez de nouveau les chiffres clés.
   → Sa frise trace la valeur de la ligne depuis la scission. Si la source n'a pas de cours à cette date, un message le dit à la place.

**Résultat attendu** (RG-223, RG-253, RG-256, RG-263)
- Le second titre reçu est « Soldée », avec une quantité de 0.
- Le message a disparu : plus aucune ligne n'est à corriger.
- À l'étape 6, les chiffres clés sont les mêmes qu'au départ. Les ventes y étaient déjà comptées, et l'argent versé pour les rompus n'est compté qu'une fois.

### 3. Se tromper, puis se rattraper

**Où le faire sans risque** : sur la ligne du titre actuel du scénario 2, choisissez une **autre** rangée de la même scission, marquée « (traité) ». Ne touchez pas à celle où vous venez de saisir les actions.

1. Sur cette rangée, cliquez sur « Saisir les actions reçues ».
2. Choisissez « Un titre absent de la liste ». Saisissez le nom « Titre essai », le code ISIN `FR0000000028` (inventé) et 1 action. Enregistrez, puis fermez.
   → La ligne « Titre essai » est dans la liste, avec 1 action. Le message revient et la signale : « aucun cours connu ».
   → **C'est normal et provisoire** : la valeur actuelle, le gain total et la performance du portefeuille affichent « — », car cette action n'a pas de cours.
3. Rouvrez la ligne du titre actuel et, sur la **même** rangée, cliquez sur « Annuler les actions reçues ».
   → « Actions reçues annulées. Ligne supprimée, faute d'opération : Titre essai. » s'affiche.
4. **Pour revenir à l'état de départ**, cliquez sur « Marquer comme traité » sur cette rangée : l'annulation l'a remise en attente. Fermez.

**Résultat attendu** (RG-254, RG-258)
- « Titre essai » n'est plus dans la liste et le message a disparu.
- Les chiffres clés sont revenus à ceux notés à la fin du scénario 2.
- La saisie du scénario 2 est intacte.

**En cas d'erreur de rangée** : si vous avez annulé la saisie du scénario 2, refaites-la avec le même nombre d'actions.

## Non couvert par ces scénarios

- L'aspect de la boîte et du panneau sur un écran étroit : vérifié sur des captures, sans test automatique.

## Choix par défaut

Vous pouvez encore les refuser. Ceux marqués « précisé » l'ont été après votre validation.

- La date est celle de la scission ; elle ne se modifie pas.
- Les titres sont triés par nom, puis par code ISIN ; « Un titre absent de la liste » est en dernier et rien n'est choisi d'avance.
- Pour un titre absent de la liste, seuls le nom et le code ISIN sont demandés.
- Ces deux champs sont toujours affichés, avec une aide.
- Un nom erroné se corrige en annulant, puis en saisissant de nouveau.
- Pour des BSA encore détenus, la boîte avertit mais n'empêche pas la saisie.
- Le code ISIN est vérifié, chiffre de contrôle compris, pour éviter une faute de frappe.
- Le nombre reçu ne change pas si vous modifiez ensuite les opérations de l'ancien titre.
- L'annulation se fait sans confirmation, même si une ligne disparaît.
- Si vous supprimez un import, une ligne qui a encore des actions reçues est conservée.
- Une scission dont les actions reçues sont saisies ne peut pas être exclue : il faut d'abord annuler la saisie.
- La saisie se modifie seulement depuis l'ancien titre. **Précisé** : les actions reçues le même jour sont triées par nom de l'ancien titre, puis par code ISIN.
- Sur la frise, les actions reçues ont un point gris. **Précisé** : un seul point par jour, avec une ligne par réception dans le même ordre.
- Une ligne sans aucun flux n'a pas de frise, comme aujourd'hui.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Enregistrer une scission simple | OK | Accepté le 29/12/2026 : « Tout OK » |
| 2. Enregistrer une scission inscrite en plusieurs rangées | OK | Accepté le 29/12/2026 : « Tout OK » |
| 3. Se tromper, puis se rattraper | OK | Accepté le 29/12/2026 : « Tout OK » |
