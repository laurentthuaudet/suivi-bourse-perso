# Recette métier — Alléger l'accueil

Trois scénarios, sur votre propre portefeuille.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. Cliquez sur « Actualiser les cours ». Aucun fichier à importer.

## Scénarios

### 1. Lire l'accueil allégé

1. Ouvrez la page « Lignes » et parcourez-la de haut en bas.
2. Avec une calculatrice, faites « Total investi » moins « Total perçu ».
3. Si « Gain total » affiche un montant, faites aussi « Valeur actuelle » moins « Argent net engagé ».
4. Cliquez sur le nom d'une ligne.

**Résultat attendu**
- La frise du portefeuille a disparu. Il y a sept chiffres clés, dont « Argent net engagé », entre « Total perçu » et « Valeur actuelle ».
- Le premier calcul donne « Argent net engagé ». Ce chiffre est négatif si vous avez récupéré plus d'argent que vous n'en avez sorti.
- Le second calcul donne « Gain total », à un ou deux centimes près à cause des arrondis.
- La frise de la ligne est toujours dans son panneau, sous « Frise des opérations ».

### 2. Corriger une ligne depuis le message

1. En haut de la page « Lignes », lisez le message « … demande(nt) votre intervention » : chaque ligne y figure avec ce qui ne va pas.
2. Cliquez sur le nom d'une ligne que vous savez corriger :
   - « division à renseigner » : bouton « Saisir le ratio » ;
   - « événement de titres non pris en compte » : bouton « Saisir l'effet », ou « Marquer comme traité » s'il ne change rien à vos actions.
3. Fermez le panneau.

**Pas de message, ou rien à corriger ?** Prenez une ligne soldée qui n'est pas dans le message. Dans son panneau, cliquez sur « Exclure » en face d'un achat, puis fermez : la ligne apparaît dans le message avec « plus d'actions vendues que détenues ». Ouvrez-la depuis le message, cliquez sur « Réintégrer », puis fermez. Vos données sont comme avant.

**Résultat attendu**
- Le panneau s'ouvre par-dessus la liste.
- Une fois la ligne corrigée et le panneau fermé, elle n'est plus dans le message et le nombre annoncé a baissé. Si elle avait un autre problème, elle y reste avec celui-là seulement.
- Quand plus aucune ligne n'est à corriger, le message disparaît.

### 3. Garder le message sous les yeux

1. Dans « Rechercher une ligne », tapez le nom d'une ligne qui n'est pas dans le message.
2. Cliquez sur un nom du message, puis fermez le panneau.
3. Effacez la recherche. Si le message annonce plus de 5 lignes, cliquez sur « Afficher les … autres lignes » (ou « Afficher l'autre ligne »), puis ouvrez et fermez l'une d'elles.
4. Allez sur la page « Imports », puis revenez sur « Lignes ».

**Avec 5 lignes ou moins dans le message**, passez les étapes 3 et 4 : vérifiez seulement qu'elles sont toutes affichées, sans bouton. **Sans message**, faites-en apparaître un comme au scénario 2, puis réintégrez l'achat à la fin.

**Résultat attendu**
- Pendant la recherche, le tableau est réduit, mais ni le message ni les chiffres clés ne changent.
- Une ligne absente du tableau s'ouvre quand même depuis le message, et la recherche est toujours là à la fermeture.
- Le bouton montre toutes les lignes, qui restent affichées après la fermeture du panneau. Au retour de la page « Imports », le message n'en montre de nouveau que 5.

## Non couvert par ces scénarios

- **Scissions** : l'application n'enregistre pas encore les actions reçues lors d'une scission. La ligne reste dans le message ; « Marquer comme traité » l'en retire, sans corriger ses chiffres. C'est prévu dans un prochain changement.
- **Transferts sortants** : l'application ne les reconnaît pas encore. Des actions transférées ailleurs peuvent rester comptées comme détenues, sans que le message le signale.
- **Signalements impossibles à retirer en corrigeant** : une action que la source des cours ne connaît pas, et une division annoncée à tort par cette source.

## Choix par défaut

Vous pouvez encore les refuser. Ceux marqués « ajouté » l'ont été après votre validation.

- « Argent net engagé » est placé entre « Total perçu » et « Valeur actuelle ».
- Un montant négatif s'affiche avec son signe, sans couleur : ce n'est pas une perte.
- Le message n'est que sur la page « Lignes » et ne peut pas être fermé : il disparaît une fois les lignes corrigées.
- Rien ne s'affiche quand aucune ligne n'est à corriger.
- Les mentions déjà présentes dans le tableau et le panneau sont conservées.
- Quand il manque des actions, seule la cause la plus probable est donnée.
- À la fermeture du panneau, la sélection clavier revient dans le message.
- Le message montre 5 lignes, les autres sur demande ; les lignes détenues d'abord, puis par nom.
- **Ajouté** : une fois toutes les lignes affichées, le bouton disparaît et la sélection clavier passe sur la sixième.
- **Ajouté** : le message reste déplié tant que vous restez sur la page « Lignes ».
- **Ajouté** : un manque de moins de 0,01 action, dû aux arrondis, n'est pas signalé.
- **Ajouté** : si la ligne que vous venez de corriger n'est plus parmi les 5 premières, le message se déplie pour la montrer.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Lire l'accueil allégé | OK | |
| 2. Corriger une ligne depuis le message | OK | |
| 3. Garder le message sous les yeux | OK | |

Recette acceptée par le donneur d'ordre le 28/12/2026 : « Tout OK ».
