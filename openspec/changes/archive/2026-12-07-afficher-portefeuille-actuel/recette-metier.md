# Recette métier : afficher le portefeuille actuel

## À lire avant de commencer

Une nouvelle page, « Portefeuille actuel », est ajoutée au menu entre « Lignes » et « Imports ». Elle montre :

- un camembert de vos lignes détenues, avec leur part en pourcentage ;
- à côté, la liste « Répartition », qui donne les mêmes informations en texte.

Un bouton « Masquer » retire une ligne du camembert : les parts des autres lignes sont recalculées. Le masquage est retenu par le navigateur, comme le thème ; rien n'est enregistré dans l'application. Aucun calcul existant ne change.

La recette se fait sur **vos données réelles**. Masquer une ligne ne modifie aucune donnée. Pensez seulement à réafficher vos lignes à la fin (scénario 11) si vous ne souhaitez pas les garder masquées.

Les textes entre « » doivent apparaître tels quels. Les références (RG-nn, CA) servent au suivi, vous pouvez les ignorer.

## Préparer

1. À la racine du projet, dans un terminal, installez la bibliothèque de graphiques (une seule fois, sans effet si elle est déjà là) :

   ```bash
   php bin/console importmap:install
   ```

2. Lancez l'application et laissez le terminal ouvert :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

   Aucune mise à jour de la base n'est nécessaire.
3. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5` pour charger la nouvelle présentation.
4. Si vos cours datent, cliquez sur « Actualiser les cours » dans la page « Lignes » (connexion Internet nécessaire).
5. Aucun fichier à importer.

## Scénarios

### 1. Ouvrir la page depuis le menu

1. Dans la page « Lignes », regardez le menu en haut, puis cliquez sur « Portefeuille actuel ».

**Attendu**
- Le menu propose, dans l'ordre : « Lignes », « Portefeuille actuel », « Imports ». Sur la nouvelle page, « Portefeuille actuel » est signalé dans le menu, et l'onglet du navigateur s'intitule « Portefeuille actuel » (RG-65, CA « Ouvrir le portefeuille actuel »).
- Sous le titre : « Derniers cours : <date> », la même date que dans la page « Lignes » (RG-119).

### 2. Le camembert et la répartition

1. Regardez le camembert, puis la liste « Répartition » à droite.
2. Comparez la valeur actuelle de deux ou trois lignes avec celle de la page « Lignes ».

**Attendu**
- Une portion par ligne détenue ; les lignes soldées n'apparaissent nulle part sur la page (RG-115, CA « Deux lignes détenues et une ligne soldée »).
- La plus grosse ligne est la première portion. Elle commence en haut du camembert ; les suivantes viennent dans le sens des aiguilles d'une montre, dans l'ordre de la répartition (RG-115).
- La répartition est triée de la plus grosse valeur actuelle à la plus petite. Chaque ligne y montre :
  - une pastille de la couleur de sa portion ;
  - le nom de l'instrument, non cliquable, et en dessous « <code ISIN> · <symbole> » (ou le code ISIN seul s'il n'y a pas de symbole) ;
  - sa valeur actuelle ;
  - sa part, par exemple « 23,4 % » (RG-116, RG-117).
- Les valeurs actuelles sont les mêmes que dans la page « Lignes » (RG-116).
- La part est écrite sur chaque portion d'au moins « 5,0 % ». Une part plus petite figure seulement dans la répartition. Une part non nulle très faible s'affiche « moins de 0,1 % » (RG-116, CA « Deux lignes représentées »).
- Au-dessus du camembert : « Valeur représentée : <montant> », somme des valeurs des lignes du camembert (RG-118).
- Deux portions voisines n'ont jamais la même couleur (RG-117).

### 3. L'infobulle

1. Passez la souris sur une portion, puis sur une autre, puis hors du camembert.
2. Cliquez sur une portion.

**Attendu**
- Une bulle affiche « <nom> : <valeur actuelle> · <part> », par exemple « LVMH : 1 400,00 € · 70,0 % », sans code ISIN. Elle disparaît quand la souris quitte la portion (RG-129, CA « Survol de la portion LVMH »).
- Le clic n'a pas d'autre effet que la bulle : rien n'est masqué (RG-129).

### 4. Masquer puis réafficher une ligne

1. Cliquez sur « Masquer » pour la plus grosse ligne.
2. Masquez une deuxième ligne.
3. Cliquez sur « Afficher » pour la première ligne masquée.

**Attendu**
- La portion disparaît aussitôt, avec un court mouvement du camembert. La page ne se recharge pas, ne demande aucune confirmation, n'affiche aucun message et ne bouge pas (RG-121).
- Les parts des autres lignes augmentent, et leur somme reste 100 % aux arrondis près. « Valeur représentée » baisse de la valeur de la ligne masquée (RG-118, RG-121, CA « Masquer la plus grosse ligne »).
- La ligne masquée descend en bas de la répartition. Elle est estompée, garde sa valeur actuelle, n'a plus de part, a une pastille grise et un bouton « Afficher ». Les autres lignes gardent leur couleur (RG-117, RG-121).
- « Afficher » remet la ligne à sa place, avec sa couleur, et les parts sont recalculées (RG-122, CA « Réafficher une ligne »).

### 5. Masquer jusqu'à la dernière ligne

1. Masquez toutes les lignes sauf une.
2. Masquez la dernière.
3. Cliquez sur « Afficher » pour l'une d'elles.

**Attendu**
- Avec une seule ligne restante, le camembert est un disque plein marqué « 100,0 % » (RG-115, RG-121).
- Quand toutes sont masquées, le camembert est remplacé par « Toutes les lignes sont masquées. Affichez-en une pour voir la répartition. ». La répartition reste affichée, avec « Valeur représentée : 0,00 € » (RG-126, CA « Masquer la dernière ligne représentée »).
- « Afficher » fait revenir le camembert, avec cette ligne à « 100,0 % » (RG-122).

### 6. Le masquage est retenu par ce navigateur (recette manuelle)

1. Masquez une ligne, puis rechargez la page (`F5`).
2. Fermez complètement Chrome, rouvrez-le et revenez sur la page « Portefeuille actuel ».
3. Ouvrez la même page dans un autre navigateur, par exemple Edge, à l'adresse http://127.0.0.1:8000/portefeuille.

**Attendu**
- Après le rechargement comme après la réouverture de Chrome, la ligne est toujours masquée. Elle n'apparaît jamais, même un instant, dans le camembert (RG-123, CA « Visite suivante »).
- Dans l'autre navigateur, aucune ligne n'est masquée : chaque navigateur garde ses propres lignes masquées (RG-123, CA « Autre appareil »).

### 7. Le masquage ne touche que cette page

1. Avec au moins une ligne masquée, cliquez sur « Lignes » dans le menu.
2. Ouvrez le panneau de la ligne masquée.

**Attendu**
- La ligne masquée figure dans la liste comme avant. Les six chiffres clés, dont « Valeur actuelle », la comptent toujours (RG-124, CA « Chiffres clés après un masquage »).
- Son panneau et ses chiffres sont inchangés (RG-124).

### 8. Thème clair et thème sombre (recette manuelle)

1. Sur la page « Portefeuille actuel », avec une ligne masquée, choisissez « Sombre » dans le champ « Thème », puis « Clair ».
2. Dans chaque thème, passez la souris sur une portion.

**Attendu**
- Le camembert et la bulle changent de couleurs aussitôt, sans rechargement. La ligne masquée reste masquée (RG-129).
- Dans les deux thèmes, les portions se distinguent bien entre elles et du fond. Les pourcentages écrits sur les portions, ainsi que les textes estompés de la ligne masquée, restent faciles à lire (RG-68, RG-115, RG-121).

### 9. Sur un écran de téléphone, 360 pixels de large (recette manuelle)

1. Dans Chrome, appuyez sur `F12`, puis `Ctrl+Shift+M` (affichage téléphone). En haut, choisissez « Dimensions : Responsive » et saisissez une largeur de **360**.
2. Rechargez la page et faites-la défiler.
3. Cherchez une ligne dont la part est comprise entre « 5,0 % » et « 8,0 % ». S'il n'y en a pas, masquez de grosses lignes jusqu'à en obtenir une.
4. Masquez ensuite toutes les lignes sauf une.
5. Refermez l'affichage téléphone (`Ctrl+Shift+M`, puis `F12`).

**Attendu**
- Le camembert est au-dessus de la répartition. La page ne défile pas de gauche à droite, et les trois liens du menu restent visibles et cliquables (RG-65, RG-67, RG-115).
- Le pourcentage d'une petite portion, entre 5 et 8 %, est lisible et ne déborde pas de sa portion de façon gênante. Il peut être écrit en biais, le long de la portion (RG-116).
- Disque plein : « 100,0 % » est centré, sans trait ni marque parasite sur le disque. Les lignes masquées ne laissent aucune trace dans le camembert (RG-115, RG-121).

### 10. Sans JavaScript (recette manuelle)

1. Dans Chrome, cliquez sur l'icône à gauche de l'adresse, puis « Paramètres du site ». Réglez « JavaScript » sur « Bloquer », puis revenez sur la page et rechargez-la.
2. Une fois les vérifications faites, remettez « JavaScript » sur « Autoriser » (ou « Par défaut ») et rechargez.

**Attendu**
- À la place du camembert : « Le camembert ne peut pas s'afficher. Les parts restent indiquées dans la répartition. » (RG-127, RG-128, CA « JavaScript désactivé avec une ligne masquée »).
- La répartition s'affiche avec toutes les lignes détenues, y compris celles que vous aviez masquées, chacune avec sa part. Il n'y a aucun bouton « Masquer » ou « Afficher » (RG-128).
- Une fois JavaScript réactivé, le camembert revient, avec vos lignes masquées toujours masquées (RG-123).

### 11. Lignes particulières, si vous en avez, puis remise en ordre

1. Si une ligne détenue n'a aucun cours connu, ou une division d'actions sans ratio, repérez-la dans la répartition.
2. Si une ligne a un cours plus ancien que les autres, repérez-la, masquez-la, puis réaffichez-la.
3. Pour finir, réaffichez toutes les lignes que vous ne souhaitez pas garder masquées.

**Attendu**
- Une ligne sans valeur actuelle n'a pas de portion. Elle affiche « — » en valeur et en part, sans bouton, avec la mention « Non représentée : aucun cours connu. » ou « Non représentée : division d'actions à renseigner. » (RG-120, CA « Ligne sans cours »).
- Une ligne au cours plus ancien porte « Cours du <date> » sous sa valeur actuelle, qu'elle soit masquée ou non (RG-119, CA « Un cours non actualisé »).

Les pages sans ligne (RG-125), les valeurs à 0,00 € (RG-126) et le cas où le camembert ne peut pas être dessiné (RG-127) sont difficiles à reproduire avec vos données. Ils sont vérifiés par les tests automatiques.

## Choix par défaut

Ces choix ont été faits pour vous et validés avec la proposition. Vous pouvez encore en refuser un : indiquez-le dans les résultats.

- Lien « Portefeuille actuel » entre « Lignes » et « Imports » ; « Lignes » reste la page d'accueil.
- Camembert plein (pas d'anneau), une portion par ligne, sans regroupement des petites lignes en « Autres ».
- Grand écran : camembert à gauche, répartition à droite ; téléphone : camembert au-dessus.
- Part avec 1 décimale, « moins de 0,1 % » pour une part non nulle qui s'arrondit à 0.
- Pourcentage écrit sur la portion à partir de 5,0 % ; en dessous, seulement dans la répartition.
- Répartition triée par valeur actuelle décroissante, puis lignes sans valeur actuelle, puis lignes masquées.
- Sous le nom, « <code ISIN> · <symbole> » comme dans la liste des lignes.
- Nom de l'instrument non cliquable : la page n'ouvre pas le panneau d'une ligne.
- Dix couleurs par thème, reprises au-delà de dix lignes ; ligne masquée en gris.
- Chaque ligne garde sa couleur quand on en masque d'autres. Deux portions voisines n'ont jamais la même couleur tant que rien n'est masqué ; après un masquage, deux portions devenues voisines peuvent avoir la même couleur.
- Lignes du camembert valant ensemble 0,00 € : message à la place du camembert, parts « — ».
- Date des derniers cours et mentions « Cours du <date> » reprises de la liste des lignes.
- Division d'actions sans ratio signalée en priorité sur l'absence de cours.
- Ligne masquée reconnue par son code ISIN : elle reste masquée après suppression et réimport.
- Camembert impossible à dessiner, ou JavaScript coupé : message à sa place, répartition lisible ; sans JavaScript, ni masquage ni boutons.
- Bulle « <nom> : <valeur actuelle> · <part> » ; pas de légende sous le camembert, la répartition en tient lieu.
- Court mouvement du camembert au masquage, supprimé si l'appareil demande de réduire les animations.
- Masquer et afficher sans confirmation ni message.
- Ligne masquée gardée dans la répartition, estompée, avec sa valeur actuelle.
- Répartition toujours affichée quand le camembert est vide, pour pouvoir réafficher une ligne.

Aucun choix par défaut n'a été ajouté depuis la validation. Seul l'exemple illustrant les couleurs après masquage a été corrigé dans la proposition ; la règle ne change pas.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Ouvrir la page depuis le menu | OK | |
| 2. Le camembert et la répartition | OK | |
| 3. L'infobulle | OK | |
| 4. Masquer puis réafficher une ligne | OK | |
| 5. Masquer jusqu'à la dernière ligne | OK | |
| 6. Le masquage est retenu par ce navigateur | OK | |
| 7. Le masquage ne touche que cette page | OK | |
| 8. Thème clair et thème sombre | OK | |
| 9. Sur un écran de téléphone | OK | |
| 10. Sans JavaScript | OK | |
| 11. Lignes particulières, puis remise en ordre | OK | |
| Choix par défaut | OK | |

Recette acceptée le 07/12/2026 par le donneur d'ordre : « Tout OK ».
