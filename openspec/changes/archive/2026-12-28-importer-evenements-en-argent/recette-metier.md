# Recette métier — Importer les événements en argent des exports « Opérations sur titres »

Trois scénarios, avec vos propres exports, dans votre application.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. **Supprimer les imports de fichiers retouchés** : si vous aviez renommé des événements à la main pour faire accepter un fichier, supprimez d'abord cet import. Sinon, ces sommes seraient comptées deux fois, car l'application ne les reconnaîtrait pas sous leur vrai nom (RG-04). Page « Imports », bouton « Supprimer », puis « Confirmer la suppression ». C'est définitif :
   - les ratios de division saisis sur cet import sont à saisir de nouveau (RG-32) ;
   - une ligne qui n'est plus détenue après la suppression perd ses objectifs de cours (RG-153).
4. **Fichiers à avoir sous la main** : vos exports « Opérations sur titres » complets, tels que téléchargés chez le courtier (.xlsx), sans retouche.

**Normal en attendant le second besoin** : une fusion, un regroupement ou une scission ne change pas encore le nombre d'actions. La quantité, la valeur actuelle et la performance de ces lignes peuvent donc être fausses ; l'application le signale (scénario 3).

## Scénarios

### 1. Importer un export complet, sans doublon

1. Page « Lignes », cliquez sur « Importer », choisissez votre export, puis cliquez sur « Importer ».
2. Page « Imports », cliquez sur le nom du fichier et parcourez les opérations.
3. Importez le même fichier une seconde fois.

**Résultat attendu**
- Le fichier est accepté, avec un message « … opération(s) importée(s), … déjà présente(s) ignorée(s). » (RG-215, RG-216, CA « Fichier contenant une fusion »).
- Chaque événement porte le nom que lui donne le courtier ; seul « Dividende en espèces » s'affiche « Dividende » (RG-221). Ceux déjà importés sont sous « Opérations ignorées ».
- La seconde fois, le message commence par « 0 opération(s) importée(s) » (RG-04).

### 2. Retrouver une somme autre qu'un dividende

1. Page « Lignes », cliquez sur une ligne de votre choix qui a reçu une telle somme, par exemple un remboursement de capital ou un réinvestissement de dividendes.
2. Dans le panneau, cherchez cette somme sous « Flux retenus pour le calcul » et sous « Opérations importées ».
3. Sous « Frise des opérations », survolez le petit point vert à sa date.

**Résultat attendu**
- La somme apparaît aux deux endroits, sous son nom, avec le montant et le signe du fichier (RG-90, RG-221, CA « Remboursement et fusion »).
- Le « Total perçu » est la somme des ventes, des dividendes et des autres sommes ; un montant négatif le diminue (RG-23).
- L'infobulle donne la date, le nom et le montant ; la légende affiche « Dividende ou autre somme » (RG-168, RG-176).

### 3. Voir le signalement d'une fusion, d'un regroupement ou d'une scission

1. Page « Lignes », repérez une ligne avec la mention « 1 événement de titres non pris en compte » (ou plusieurs) et cliquez dessus.
2. Lisez l'avertissement en haut du panneau.
3. Sous « Opérations importées », cliquez sur « Exclure » pour chaque événement de titres sans montant : fusion, regroupement, scission, change ou place boursière.
4. Cliquez sur « Réintégrer » pour chacun.

**Résultat attendu**
- Le panneau affiche « Événement(s) de titres non pris en compte : … La quantité détenue, la valeur actuelle et la performance peuvent être inexactes. » (RG-219, RG-220). La quantité est la même qu'avant l'import (RG-216).
- Chaque exclusion fait baisser le nombre signalé. Quand tous les événements de titres de la ligne sont exclus, la mention et l'avertissement disparaissent ; les chiffres ne changent pas (RG-220, CA « Événement exclu »).
- Après « Réintégrer », la mention et l'avertissement reviennent.

Un événement qui a un montant compte aussi dans le « Total perçu » : l'exclure change donc les chiffres (RG-217).

## Non couvert par ces scénarios

Rien.

## Choix par défaut

Vous pouvez encore les refuser. Celui marqué « précisé » l'a été après votre validation.

- Un événement sur un titre sans autre opération crée sa ligne, « Soldée », avec 0 action (RG-05).
- Un total perçu négatif s'affiche avec son signe, sans couleur (RG-23).
- À la même date, les événements viennent après les achats, transferts et ventes (RG-90).
- Un montant négatif a le même petit point vert qu'un dividende (RG-167).
- Un remboursement et sa taxe restent deux opérations distinctes (RG-215).
- Un nom que le courtier fait commencer par « * » n'est retenu que faute de mieux. **Précisé** : son symbole non plus, même si la ligne n'en a pas (RG-218).
- Tous les événements de titres sont signalés, place boursière comprise ; les exclure retire la mention (RG-219).
- Le signalement est dans la liste et le panneau seulement, ni sur les chiffres clés ni sur « Portefeuille actuel » (RG-219, RG-220).

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Importer un export complet, sans doublon | OK | |
| 2. Retrouver une somme autre qu'un dividende | OK | |
| 3. Voir le signalement d'une fusion, d'un regroupement ou d'une scission | OK | |

Recette acceptée par le donneur d'ordre le 28/12/2026 : « Tout OK ».
