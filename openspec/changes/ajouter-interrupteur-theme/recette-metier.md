# Recette métier — Interrupteur thème clair / thème sombre

## À lire avant de commencer

Un champ « Thème » apparaît en haut de chaque page, à droite du menu « Lignes / Imports ». Il propose « Comme l'appareil », « Clair » et « Sombre ». Le choix est retenu par le navigateur, pas par l'application : chaque navigateur, sur chaque appareil, garde le sien.

Aucun scénario ne modifie vos données, sauf « Actualiser les cours » (scénarios 3 et 4), qui met seulement les cours à jour depuis Internet. Vos données réelles conviennent ; il n'y a aucun fichier à importer.

Plusieurs scénarios demandent de changer le réglage clair / sombre de Windows : **Paramètres > Personnalisation > Couleurs > « Choisir votre mode »** (Clair ou Sombre). Chrome suit ce réglage. Remettez votre réglage habituel à la fin.

Les textes entre « » doivent apparaître mot pour mot.

## Préparer

1. À la racine du projet, dans un terminal :

   ```bash
   php bin/console doctrine:migrations:migrate -n
   php -S 127.0.0.1:8000 -t public
   ```

   Laissez le terminal ouvert (ce changement ne touche pas à la base : la première commande ne fait rien si tout est à jour).
2. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`.

## Scénarios

### 1. Première visite : le thème suit l'appareil

1. Windows en mode **Sombre**.
2. Ouvrez une fenêtre de navigation privée de Chrome (`Ctrl+Maj+N`) et allez sur http://127.0.0.1:8000/.
3. Regardez le haut de la page, puis ouvrez le champ « Thème » sans rien choisir (Échap pour refermer).
4. Refermez la fenêtre privée.

**Attendu**
- En haut : « Portefeuille », le menu « Lignes / Imports », puis le champ « Thème » (RG-91).
- Le champ indique « Comme l'appareil » et la page est en thème sombre (RG-92, RG-68).
- Les choix sont, dans l'ordre : « Comme l'appareil », « Clair », « Sombre ».
- Le champ indique bien le **choix** (« Comme l'appareil ») et non « Sombre », alors que la page est sombre (RG-91).

### 2. Changer de thème en pleine recherche

1. Windows en mode **Clair**, fenêtre Chrome normale, liste des lignes.
2. Triez par « Gain » (clic sur l'en-tête), tapez « sanofi » (ou le nom d'une de vos lignes) dans « Rechercher une ligne », faites défiler un peu si la page est longue.
3. Dans le champ « Thème », choisissez « Sombre ».
4. Choisissez à nouveau « Sombre » (le choix déjà en cours).

**Attendu**
- La page passe aussitôt en thème sombre, sans rechargement (RG-91, CA « Thème sombre pendant une recherche »).
- La liste reste filtrée et triée, à la même position ; l'adresse dans la barre du navigateur ne change pas.
- Les gains restent lisibles en vert ou en rouge (RG-68).
- Reprendre « Sombre » ne fait rien.
- Aucun bouton « Enregistrer », aucun message de confirmation (choix par défaut).

### 3. Le message affiché et la saisie en cours sont conservés

1. Liste des lignes, cliquez sur « Actualiser les cours », attendez le message.
2. Tapez quelques lettres dans « Rechercher une ligne », sans valider.
3. Dans le champ « Thème », choisissez « Clair », puis « Sombre ».

**Attendu**
- Le message d'« Actualiser les cours » reste affiché, au même endroit (RG-91, RG-78).
- Les lettres tapées restent dans le champ de recherche.

### 4. Le choix suit d'une page à l'autre, sans éclair

1. Choisissez « Sombre » (Windows toujours en mode **Clair**).
2. Allez sur « Imports », puis revenez sur « Lignes ».
3. Ouvrez le panneau d'une ligne (clic sur son nom), puis fermez-le.
4. Cliquez sur « Actualiser les cours » et attendez le retour sur la liste.
5. Rechargez la page avec `F5`, plusieurs fois.

**Attendu**
- Chaque page s'affiche directement en sombre, sans montrer le thème clair, même un instant (RG-92).
- Le champ « Thème » indique toujours « Sombre ».

### 5. Le choix est retenu à la visite suivante

1. Windows en mode **Sombre**. Choisissez « Clair ».
2. Fermez complètement Chrome (toutes les fenêtres). Facultatif : redémarrez l'ordinateur (relancez alors le serveur, voir « Préparer »).
3. Rouvrez Chrome sur http://127.0.0.1:8000/.

**Attendu**
- La liste s'affiche directement en thème clair, bien que Windows soit en sombre, et le champ indique « Clair » (RG-92, CA « Visite suivante » ; RG-68).

### 6. Un thème choisi ne bouge plus quand l'appareil change

1. Gardez « Clair » choisi, page ouverte.
2. Passez Windows en mode **Clair**, puis à nouveau en **Sombre**, en regardant la page.
3. Choisissez « Sombre », puis passez Windows en mode **Clair**.

**Attendu**
- Étape 2 : la page reste claire tout du long (RG-68).
- Étape 3 : la page reste sombre alors que Windows est en clair (RG-68).

### 7. « Comme l'appareil » suit l'appareil en direct

1. Choisissez « Comme l'appareil ».
2. Passez Windows en **Sombre**, puis en **Clair**, en regardant la page.
3. Fermez Chrome, passez Windows en **Sombre**, rouvrez l'application.

**Attendu**
- Étape 2 : la page suit chaque changement, sans rechargement (RG-68, CA « Appareil en thème sombre » : texte clair sur fond sombre, gains en vert ou rouge lisibles).
- Étape 3 : la page s'ouvre en sombre, selon le nouveau réglage (RG-92).

### 8. Boîtes de dialogue et panneau dans le thème choisi

1. Windows en mode **Clair**, choisissez « Sombre ».
2. Ouvrez le panneau d'une ligne : essayez d'utiliser le champ « Thème » derrière, puis fermez le panneau.
3. Sur « Imports », cliquez sur « Supprimer » d'un import pour ouvrir la boîte de confirmation ; essayez d'utiliser le champ « Thème » ; puis « Annuler » (ne confirmez pas sur vos données réelles).
4. Ouvrez la boîte « Importer », puis annulez.
5. Choisissez « Clair » et refaites les étapes 2 à 4.

**Attendu**
- Le panneau et les boîtes de dialogue s'affichent dans le thème choisi, avec un texte bien lisible (RG-68).
- Ils ne contiennent pas de champ « Thème », et celui de la page derrière est inutilisable tant qu'ils sont ouverts (RG-91).
- Pour information : le message « Traitement en cours. » d'une suppression (RG-49) reste lisible dans les deux thèmes ; c'est vérifié par les tests automatiques, inutile de supprimer un import pour le voir.

### 9. Éléments propres au navigateur

1. Windows en mode **Clair**, choisissez « Sombre ».
2. Regardez la barre de défilement de la page (si la liste est longue) et la liste déroulante du champ « Thème » une fois ouverte.
3. Ouvrez la boîte « Importer » et regardez le bouton de choix des fichiers ; annulez.

**Attendu**
- Barre de défilement, liste déroulante et bouton de choix des fichiers sont sombres eux aussi, pas clairs comme Windows (RG-68).

### 10. Onglets, autres navigateurs, scripts désactivés

1. Ouvrez l'application dans deux onglets. Dans le premier, choisissez « Clair » ; dans le second, sans le recharger, regardez, puis cliquez sur « Imports ».
2. Ouvrez l'application dans Edge (ou sur votre téléphone, si le serveur y est accessible) : regardez le thème, choisissez-en un autre, puis revenez dans Chrome et rechargez.
3. Facultatif — dans Chrome, `chrome://settings/content/javascript`, ajoutez `http://127.0.0.1:8000` dans « Non autorisé à utiliser JavaScript », rechargez l'application ; puis retirez-le.

**Attendu**
- Étape 1 : le second onglet ne change pas tout de suite ; à l'affichage de « Imports », il est en thème clair (RG-92, choix par défaut).
- Étape 2 : chaque navigateur garde son propre choix ; changer dans Edge ne change rien dans Chrome (RG-92).
- Étape 3 : pas de champ « Thème », la page suit le réglage de Windows (RG-92, choix par défaut).

### 11. Clavier, lecteur d'écran, petit écran

1. Avec la touche `Tab`, avancez jusqu'au champ « Thème », changez le choix avec les flèches.
2. Facultatif : lancez le Narrateur de Windows (`Ctrl+Windows+Entrée`), placez-vous sur le champ, écoutez, puis arrêtez-le (même raccourci).
3. Rétrécissez la fenêtre au minimum ; pour simuler un téléphone : `F12`, puis `Ctrl+Maj+M`, largeur 360 en haut de l'écran ; `F12` pour revenir.
4. Regardez le contour du champ, au survol de la souris et quand il est atteint au clavier, en thème clair puis sombre.

**Attendu**
- Le champ s'atteint et se change au clavier ; après le changement, le clavier reste sur le champ (RG-91).
- Le Narrateur annonce « Thème » et le choix en cours.
- À 360 de large, « Portefeuille », le menu et le champ tiennent sans défilement de côté ; le champ passe sous le menu si la place manque (RG-91, RG-67, choix par défaut).
- Libellé, choix et contour du champ restent bien lisibles dans les deux thèmes (RG-68).

### 12. À juger : place du menu sur grand écran

Avec l'ajout du champ « Thème », la place du menu « Lignes / Imports » a changé sur grand écran : il était collé à droite, il est maintenant **centré entre « Portefeuille » (à gauche) et le champ « Thème » (à droite)**.

1. Fenêtre Chrome en plein écran sur un grand écran, liste des lignes puis « Imports ».
2. Regardez le haut de la page.

**Attendu**
- « Portefeuille » à gauche, menu au milieu, champ « Thème » à droite.
- **À vous de dire** si cette disposition vous convient, ou si vous préférez le menu collé au champ « Thème », à droite. Notez votre avis dans le commentaire du scénario 12.

## Choix par défaut

Pris par l'analyste et acceptés à la validation ; vous pouvez encore les refuser :

- Champ en liste déroulante, à droite du menu ; sur écran étroit, il passe sous le menu.
- Ordre des choix : « Comme l'appareil », « Clair », « Sombre ».
- Le choix s'applique dès la sélection, sans bouton « Enregistrer » ni message.
- Pas de champ « Thème » dans les boîtes de dialogue ni le panneau ; celui de la page est inutilisable tant qu'ils sont ouverts.
- Sans choix retenu : « Comme l'appareil » (comportement d'avant).
- Choix retenu sans limite de durée.
- Autres onglets ouverts : le nouveau choix s'applique à leur prochain affichage de page, pas immédiatement.
- Scripts désactivés : champ masqué et thème de l'appareil.

Ajouté depuis la validation :

- Sur grand écran, menu « Lignes / Imports » centré entre « Portefeuille » et le champ « Thème » (scénario 12).

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Première visite : le thème suit l'appareil | OK | |
| 2. Changer de thème en pleine recherche | OK | |
| 3. Le message affiché et la saisie en cours sont conservés | OK | |
| 4. Le choix suit d'une page à l'autre, sans éclair | OK | |
| 5. Le choix est retenu à la visite suivante | OK | |
| 6. Un thème choisi ne bouge plus quand l'appareil change | OK | |
| 7. « Comme l'appareil » suit l'appareil en direct | OK | |
| 8. Boîtes de dialogue et panneau dans le thème choisi | OK | |
| 9. Éléments propres au navigateur | OK | |
| 10. Onglets, autres navigateurs, scripts désactivés | OK | |
| 11. Clavier, lecteur d'écran, petit écran | OK | |
| 12. À juger : place du menu sur grand écran | OK | Disposition acceptée |

Recette acceptée par le donneur d'ordre le 05/12/2026 : « Pour moi tout est ok ».
