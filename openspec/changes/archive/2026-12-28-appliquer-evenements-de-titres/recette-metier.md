# Recette métier — Appliquer les événements de titres

Trois scénarios, sur vos propres lignes, dans votre application.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. **Fichiers à importer** : aucun, si vos exports « Opérations sur titres » sont déjà importés.
4. **À avoir sous la main** : vos relevés du courtier, pour la date de chaque changement et le nombre d'actions obtenu.

**Pas dans ce changement : les scissions.** Les actions reçues lors d'une scission ne s'enregistrent pas encore ; ce sera la seconde étape. En attendant, une ligne avec une scission garde son avertissement, sauf si vous marquez l'événement comme traité.

## Scénarios

### 1. Réunir un ancien titre et le nouveau

Choisissez une ligne dont le titre a changé de code ISIN sans que le courtier l'ait signalé par un événement : l'ancien et le nouveau titre forment aujourd'hui deux lignes. Si possible, le nouveau titre a connu une division d'actions depuis, avec son ratio déjà saisi.

1. Page « Lignes », notez le « Total investi » des deux lignes et celui du portefeuille, en haut de la page.
2. Cliquez sur l'ancien titre puis, en bas du panneau, sur « Rattacher à un autre titre ».
3. Choisissez le nouveau titre, la date du changement et le nombre d'actions obtenu **ce jour-là**, avant toute division postérieure. Cliquez sur « Enregistrer ».
4. Fermez le panneau, puis cherchez l'ancien nom dans « Rechercher une ligne ».

**Résultat attendu**
- Le message « Titre rattaché à … » s'affiche et le panneau du nouveau titre s'ouvre.
- La quantité détenue est celle de votre relevé : la division postérieure s'est appliquée aussi aux actions venues de l'ancien titre.
- Il ne reste qu'une ligne. Son total investi est la somme des deux, et sa durée de détention part du premier achat de l'ancien titre. Le total investi du portefeuille n'a pas changé.
- Le panneau a une section « Anciens titres », et la recherche de l'ancien nom trouve la ligne.
- La frise ne trace plus la valeur de cette ligne et dit pourquoi : c'est votre choix. La ligne est aussi écartée des courbes de la frise du portefeuille, mais pas des chiffres clés.

### 2. Corriger une ligne que vous aviez écartée

Choisissez une ligne vendue en totalité, qui a connu un regroupement ou une fusion, et dont vous aviez exclu les opérations parce que ses quantités étaient fausses.

1. Page « Lignes », cliquez sur cette ligne, puis sur « Tout réintégrer », au-dessus des opérations importées.
2. En face du regroupement ou de la fusion, cliquez sur « Saisir l'effet ».
3. Vérifiez le nombre d'actions détenues avant l'événement, puis saisissez le nombre d'actions obtenu.
4. Pour un regroupement sans changement de titre, gardez « Même titre ». Pour une fusion, choisissez le nouveau titre s'il a sa propre ligne. Cliquez sur « Enregistrer ».

**Résultat attendu**
- « Opérations réintégrées dans le calcul : … » donne le nombre d'opérations qui étaient exclues.
- Après la saisie, « Effet enregistré. » s'affiche, et l'événement indique le nombre d'actions avant et après.
- La ligne est « Soldée », avec une quantité de 0 et des périodes de détention justes.
- Son total investi, son total perçu et sa performance comptent de nouveau toutes ses opérations.
- L'avertissement disparaît, sauf si un autre événement de la ligne reste à traiter.

### 3. Marquer un événement comme traité, puis revenir en arrière

Choisissez une ligne avec un événement qui ne change rien à vos actions, par exemple une place boursière. Pour les étapes 3 à 5, reprenez la ligne du scénario 1.

1. Page « Lignes », cliquez sur la première ligne, notez ses chiffres, puis cliquez sur « Marquer comme traité » en face de l'événement.
2. Cliquez sur « Remettre à traiter », puis de nouveau sur « Marquer comme traité ».
3. Sur la ligne du scénario 1, section « Anciens titres », cliquez sur « Modifier », changez le nombre d'actions et enregistrez.
4. Cliquez sur « Annuler le rattachement ».
5. Comparez les deux lignes avec les totaux notés au scénario 1. Pour garder le rattachement, refaites ensuite la saisie avec le bon nombre.

**Résultat attendu**
- L'événement marqué porte « (traité) » et n'est plus signalé, ni dans le panneau ni dans la liste ; les chiffres de la ligne n'ont pas changé. « Remettre à traiter » fait revenir le signalement.
- Après la modification, « Rattachement modifié. » s'affiche et la quantité détenue suit le nouveau nombre.
- Après l'annulation, l'ancien titre est de nouveau une ligne séparée, et les deux lignes ont retrouvé leurs totaux d'avant le rattachement.

## Non couvert par ces scénarios

Rien.

## Choix par défaut

Vous pouvez encore les refuser. Celui marqué « précisé » l'a été après votre validation.

- À la première saisie, le nombre d'actions est vide ; le nombre détenu avant est rappelé au-dessus.
- Les titres proposés sont triés par nom, puis par code ISIN.
- Aucune date n'est proposée d'avance pour un rattachement. **Précisé** : aucun titre non plus.
- Si vous ajoutez, retirez ou excluez ensuite une opération plus ancienne, le nombre d'actions saisi est recalculé en proportion et signalé « à vérifier ».
- « Modifier » propose alors le nombre recalculé, celui que la ligne affiche.
- Les anciens titres remplacés le même jour sont triés par nom, puis par code ISIN.
- Marquer, annuler et tout réintégrer se font sans confirmation : chaque action peut se défaire.
- Un événement dont l'effet est saisi ne peut pas être exclu : il faut d'abord annuler l'effet.
- « Modifier » propose toujours le titre choisi au départ, même s'il a été remplacé depuis.
- En modifiant un rattachement fait sans événement, le nombre d'actions rappelé est celui d'avant la date enregistrée.
- Le détail d'un import garde le nom simple de l'événement, sans nombre d'actions ni « (traité) ».
- Une ligne jamais détenue affiche seulement qu'elle n'a pas de période de détention ; elle n'est pas signalée comme écartée des courbes.
- Un double clic sur « Marquer comme traité » est sans conséquence.
- Les objectifs de cours de l'ancien titre sont gardés de côté, pas repris sur le nouveau ; annuler le rattachement les fait réapparaître.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Réunir un ancien titre et le nouveau | OK | |
| 2. Corriger une ligne que vous aviez écartée | OK | |
| 3. Marquer un événement comme traité, puis revenir en arrière | OK | |

Recette acceptée par le donneur d'ordre le 28/12/2026 : « Tout OK ».
