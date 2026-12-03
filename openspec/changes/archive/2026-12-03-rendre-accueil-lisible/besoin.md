# Besoin

Exprimé par le donneur d'ordre le 03/12/2026, pendant une exploration :

> J'aimerai rendre l'existant un peu plus sympa mais ça reste encore un peu flou.

Puis, après présentation de trois niveaux (1. habillage, 2. lecture immédiate, 3. tableau de bord) :

> Commençons par le niveau 2. Le niveau 3 à mettre dans suivi.md (cela m'intéresse à terme). Je rajouterai bien un tri sur le tableau et un filtre de recherche par nom de l'instrument - isin. Dis moi si tu penses que c'est mieux de faire le tri et le filtre dans un deuxième temps.

## Exploration

### Tranché par le donneur d'ordre

- Périmètre : « Commençons par le niveau 2 ». L'option précisait : le niveau 1 (typographie, boutons, menu commun, mobile, thème sombre), plus trois chiffres clés, une colonne « Gain » et du vert/rouge.
- Calcul du gain : « Oui ». La proposition précisait : gain = total perçu + valeur actuelle − total investi.
- Date des cours (la proposition retirait « Cours du » du tableau, en conseillant de garder la date quelque part) : « On peut afficher la dernière date des cours sous le titre "Performance des lignes" et afficher le cours de la ligne à jour sur sa page qui répertorie ses opérations. »
- Lignes soldées en bas de la liste : « Ok »
- Performance de moins d'un an : « Ok ». La proposition précisait : une mention « moins d'un an » remplace l'opacité réduite.
- Lignes dont le cours est plus ancien que la date affichée sous le titre : « signalement à faire que l'analyste choisira ». La forme du signalement est donc laissée à l'analyste.
- Gain sans valeur actuelle : « ok pour -- ». La proposition précisait : si le cours manque ou qu'une division est à renseigner, « — » sur la ligne comme sur le gain total, comme pour la performance.
- Ligne « Total portefeuille » : « A supprimer. Remplacer par des affichages type Valeur Actuelle pour "Total investi" et "Total perçu". » Les chiffres clés en tête passent donc de trois à cinq : total investi, total perçu, valeur actuelle, gain total, performance annualisée.

### Proposé, non tranché

Éléments de la maquette de la page d'accueil, sans accord explicite sur le détail :

- En tête : titre à gauche ; à droite, lien « Imports », bouton « Actualiser les cours », bouton « Importer » mis en avant.
- Place des chiffres clés (au-dessus du tableau) et leur ordre.
- Colonnes : instrument (avec code ISIN et statut en petit dessous), quantité, investi, perçu, valeur, gain, performance annualisée.
- Gain précédé de son signe ; gain et performance en vert s'ils sont positifs, en rouge s'ils sont négatifs.
- Non discuté : contenu exact de l'habillage des pages d'historique, des imports et des boîtes de dialogue.

Constat : l'historique d'une ligne détenue affiche déjà le cours et sa date dans sa dernière ligne, « Valeur actuelle » (RG-14), mais pas dans le résumé en tête (RG-28).

Règles concernées, à première vue : RG-08, RG-11, RG-15, RG-19, RG-26, RG-27, RG-28.

### Écarté ou remis à plus tard

- Niveau 3 (répartition de la valeur actuelle, frise des opérations) : remis à plus tard par le donneur d'ordre, noté dans `suivi.md`.
- Tri par colonne et filtre par nom ou code ISIN : souhaités par le donneur d'ordre ; conseillés dans un changement séparé, juste après celui-ci, sans objection de sa part. Notés dans `suivi.md`.
- Courbe de valeur dans le temps : chantier à part, seul le dernier cours est conservé.

## Réponses du donneur d'ordre

### Round 1 (2026-12-03)

- Q1 (ligne « Soldée » ayant une division sans ratio : que deviennent la valeur actuelle, le gain total et la performance du portefeuille) : « « — » sur les trois (Recommandé) ». L'option précisait : les trois chiffres clés affichent « — » jusqu'à la saisie du ratio ; une performance globale affichée aujourd'hui peut donc passer à « — ».
- Q2 (ligne ayant plus de ventes que d'achats connus : quel gain afficher) : « Perçu − investi (Recommandé) ». L'option précisait : comme toute ligne soldée ; le gain est surestimé tant que les achats manquent.

### Validation de la proposition (2026-12-03)

- « Je valide »
