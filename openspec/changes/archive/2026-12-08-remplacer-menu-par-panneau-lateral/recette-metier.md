# Recette métier — Remplacer le menu du haut de page par un menu latéral

Ce guide vous permet de vérifier vous-même le nouveau menu latéral, qui remplace la bande du haut de page. Aucun scénario ne modifie vos opérations, vos imports ni vos objectifs. Le scénario 6 réimporte un fichier que vous avez déjà importé : l'application ignore les opérations déjà présentes, donc rien ne change dans vos données.

## Préparer

1. **Base de données** : rien à faire, ce changement ne la touche pas.
2. **Lancer l'application** : dans un terminal, à la racine du projet :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 dans Chrome ou Edge.
3. **Fichier à importer** : gardez sous la main un fichier d'opérations que vous avez **déjà importé** (scénario 6).
4. **Fenêtre étroite** : pour les scénarios 7 à 10, rétrécissez la fenêtre à moins de la moitié de l'écran, ou utilisez le mode téléphone du navigateur :
   1. touche F12 ;
   2. Ctrl + Maj + M ;
   3. en haut de la page, choisissez une largeur de 360.

   Pour revenir à une fenêtre large, refaites Ctrl + Maj + M, puis F12 pour fermer.
5. **Réduire les animations** (scénario 11) : dans Windows, Paramètres > Accessibilité > Effets visuels > « Effets d'animation » sur Désactivé. Remettez-le comme avant à la fin.
6. **Repartir de zéro** (scénario 1) : dans le navigateur, F12 > onglet « Application » > « Stockage local » > http://127.0.0.1:8000 > clic droit > « Effacer ». Fermez ensuite F12. Votre choix de thème sera oublié lui aussi : vous le retrouverez au scénario 12.

## Scénarios

### 1. Première visite : menu ouvert à gauche (fenêtre large)

1. Fenêtre large (plein écran), stockage effacé (Préparer, point 6), ouvrez la page « Lignes ».
2. Parcourez les pages « Portefeuille actuel », « Objectifs de cours » et « Imports » par le menu.

**Résultat attendu** :
- La bande du haut a disparu.
- À gauche, un menu montre « Portefeuille » avec un bouton à trois traits à côté, puis « Lignes », « Portefeuille actuel », « Objectifs de cours », « Imports » dans cet ordre, puis le champ « Thème » en bas (RG-65, RG-91, RG-164).
- Le lien de la page affichée est mis en valeur.
- La page tient à droite du menu, sans barre de défilement horizontale, et toutes les colonnes de la liste sont accessibles (RG-162, CA « Liste des lignes menu ouvert »).

### 2. Fermer et rouvrir sans rien perdre

1. Sur « Lignes », tapez « sanofi » dans « Rechercher une ligne », puis triez une colonne.
2. Survolez le bouton à trois traits, puis cliquez dessus.
3. Survolez le bouton revenu en haut à gauche de la page, puis cliquez dessus.

**Résultat attendu** :
- Au survol, le bouton affiche « Masquer le menu » (menu ouvert), puis « Afficher le menu » (menu fermé).
- Le menu glisse vers la gauche et disparaît, et la page prend toute la largeur. Il revient en glissant à la réouverture.
- La page ne se recharge jamais : la liste reste filtrée sur Sanofi, triée de la même façon, et la recherche reste saisie (RG-161, CA « Fermeture pendant une recherche »).
- Le contenu de la page ne monte ni ne descend.

### 3. Menu ouvert à côté du panneau d'une ligne et d'une boîte

1. Menu ouvert, cliquez sur la ligne Sanofi.
2. Appuyez sur Échap.
3. Cliquez sur « Importer », puis appuyez sur Échap.
4. Avec la page « Lignes » affichée, appuyez encore sur Échap et cliquez dans un espace vide de la page.

**Résultat attendu** :
- Le panneau de la ligne s'ouvre à droite. Le menu reste visible à gauche, estompé avec la liste, et ne peut pas être cliqué (RG-162, RG-161).
- La première touche Échap ferme le panneau seulement, la deuxième la boîte seulement : le menu reste ouvert (RG-162).
- La dernière touche Échap et le clic dans la page ne ferment pas le menu (RG-162).
- « Lignes » est mis en valeur pendant que le panneau est ouvert (RG-65, CA « Panneau ouvert »).

### 4. Le choix est retenu d'une page à l'autre et d'un jour à l'autre

1. Fenêtre large, fermez le menu sur « Lignes ».
2. Allez sur « Imports » (le menu étant fermé, tapez l'adresse http://127.0.0.1:8000/imports ou rouvrez puis refermez le menu pour y aller).
3. Rechargez la page (F5).
4. Fermez complètement le navigateur, rouvrez-le, puis ouvrez http://127.0.0.1:8000/imports.

**Résultat attendu** :
- À chaque fois, la page s'affiche directement menu fermé, sans que le menu apparaisse puis glisse, même un court instant (RG-164, CA « Menu fermé puis changement de page »).
- Rouvrez le menu : il reste ouvert sur les pages suivantes, de la même façon.

### 5. Deux onglets

1. Fenêtre large, menu ouvert, ouvrez « Imports » dans deux onglets.
2. Dans le second, fermez le menu.
3. Revenez au premier onglet, puis cliquez sur « Lignes ».

**Résultat attendu** : en revenant, le premier onglet a toujours le menu ouvert. La page « Lignes » s'affiche ensuite menu fermé (RG-164).

### 6. Retour après « Importer » et « Actualiser les cours »

1. Fenêtre large, menu fermé, sur « Lignes », cliquez sur « Actualiser les cours ».
2. Cliquez sur « Importer », choisissez le fichier déjà importé, validez.

**Résultat attendu** : après chaque action, la liste revient avec son message, directement menu fermé, sans animation (RG-164). L'import indique 0 opération importée et les autres ignorées : vos données ne changent pas.

### 7. Fenêtre étroite : menu par-dessus la page

1. Passez en fenêtre étroite (Préparer, point 4), sur « Lignes », menu ouvert sur fenêtre large auparavant.
2. Regardez la page, puis cliquez sur « Afficher le menu ».
3. Faites tourner la molette sur la page estompée, puis cliquez sur la page estompée à droite du menu, à la hauteur de la ligne Sanofi.

**Résultat attendu** :
- La page s'affiche menu fermé, même si le menu était ouvert sur fenêtre large (RG-163).
- À l'ouverture, le menu glisse par-dessus la page, qui est estompée. Rien ne déborde sur le côté (RG-163).
- La page derrière ne défile pas.
- Le clic à droite ferme le menu sans ouvrir le panneau de Sanofi (RG-163, CA « Clic en dehors du menu »).
- La page est restée à la même position.

### 8. Fenêtre étroite : clics dans le menu, liens, Échap, thème

1. Fenêtre étroite, ouvrez le menu puis cliquez sur « Portefeuille » et dans la partie vide du menu.
2. Changez le « Thème » (par exemple « Sombre »).
3. Appuyez sur Échap.
4. Rouvrez le menu et cliquez sur « Imports ».
5. Rouvrez le menu et cliquez de nouveau sur « Imports ».
6. Utilisez le bouton « Page précédente » du navigateur.

**Résultat attendu** :
- Le clic sur « Portefeuille » ou dans la partie vide du menu le laisse ouvert (RG-163).
- Le changement de thème laisse le menu ouvert, et la page derrière change de couleurs (RG-91, RG-163).
- Échap ferme le menu.
- Un clic sur un lien ferme le menu et la page demandée s'affiche menu fermé, même pour la page déjà affichée (RG-163).
- Le retour en arrière affiche la page précédente menu fermé (RG-163).

### 9. Au clavier

1. Fenêtre large, sur « Imports », appuyez sur Tab jusqu'au bouton du menu, puis sur Entrée, puis sur Espace.
2. Menu fermé, appuyez plusieurs fois sur Tab.
3. Passez en fenêtre étroite, ouvrez le menu au clavier et appuyez plusieurs fois sur Tab, puis sur Échap.

**Résultat attendu** :
- Entrée ferme le menu, Espace le rouvre (RG-161).
- Menu fermé, Tab ne passe jamais par les liens du menu ni par le champ « Thème » (RG-161, RG-91).
- Sur fenêtre étroite, à l'ouverture, la sélection (le contour visible) est sur « Imports ».
- Tab tourne entre le bouton, les liens et « Thème », sans passer sur la page derrière.
- Après Échap, la sélection revient sur le bouton (RG-163).

### 10. Changer la taille de la fenêtre

1. Fenêtre large, menu ouvert (choix retenu « ouvert »). Passez en fenêtre étroite : le menu se ferme.
2. Ouvrez le menu sur fenêtre étroite, puis repassez en fenêtre large.
3. Cliquez sur un lien ou un bouton de la page (par exemple, triez une colonne).

**Résultat attendu** :
- À chaque passage, le menu change d'état d'un coup, sans glisser (RG-164).
- De retour en fenêtre large, le menu est ouvert à côté de la page, et la page répond normalement aux clics et au clavier.

### 11. Animations réduites

1. Désactivez les animations dans Windows (Préparer, point 5) et rechargez la page.
2. Fermez puis rouvrez le menu sur fenêtre large, puis sur fenêtre étroite.
3. Réactivez les animations sans recharger la page, puis fermez et rouvrez le menu.

**Résultat attendu** :
- Animations désactivées, le menu apparaît et disparaît instantanément, et la page s'élargit ou se resserre d'un coup (RG-165, CA « Ouverture sans animation »).
- Après réactivation, le menu glisse de nouveau, sans recharger la page (RG-165).

### 12. Lisibilité dans les deux thèmes, menu présent partout

1. Dans le champ « Thème », choisissez « Clair », puis « Sombre ». Survolez les liens du menu.
2. Ouvrez une page d'erreur, par exemple http://127.0.0.1:8000/ligne/999999.
3. Remettez votre thème habituel.

**Résultat attendu** :
- Dans les deux thèmes, « Portefeuille », les liens, le lien mis en valeur, le survol et le champ « Thème » se lisent sans effort (RG-68, RG-161).
- La page d'erreur a le même menu latéral, sans lien mis en valeur (RG-65).

## Choix par défaut

Vous pouvez encore refuser chacun de ces choix :
- Bouton à trois traits, sans texte visible, nommé « Afficher le menu » ou « Masquer le menu » au survol.
- Menu ouvert, le bouton est en tête du menu, à côté de « Portefeuille ». Menu fermé, il est en haut à gauche de la page et défile avec elle.
- Fenêtre large, menu ouvert : l'emplacement du bouton reste vide en haut de la page, pour que le contenu ne saute pas. *Ajouté depuis la validation.*
- Glissement depuis la gauche en un cinquième de seconde ; sur fenêtre large, la page se resserre en même temps.
- Sans JavaScript, le menu est toujours affiché, sans bouton.
- Limite entre fenêtre large et fenêtre étroite : 1024 pixels.
- Menu d'environ 240 pixels de large ; sur un écran étroit, au plus 85 % de la largeur.
- Fenêtre large : menu à côté de la page, fermé seulement par son bouton.
- Fenêtre étroite : menu par-dessus la page estompée, fermé à chaque page, refermé par un lien, Échap, un clic en dehors ou le bouton.
- Clic en dehors : seul un clic sur la page estompée à droite du menu compte, un clic dans le menu le laisse ouvert. *Précisé depuis la validation.*
- Ouvert ou fermé : choix retenu par ce navigateur, sans limite de durée, sur fenêtre large seulement ; ouvert par défaut.
- Réglage « réduire les animations » de l'appareil respecté, sans option dans l'application.
- Champ « Thème » au bas du menu, sous les liens.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Première visite | OK | |
| 2. Fermer et rouvrir sans rien perdre | OK | |
| 3. Panneau et boîte | OK | |
| 4. Choix retenu | OK | |
| 5. Deux onglets | OK | |
| 6. Retour après Importer et Actualiser | OK | |
| 7. Fenêtre étroite : par-dessus la page | OK | |
| 8. Fenêtre étroite : clics, liens, Échap, thème | OK | |
| 9. Au clavier | OK | |
| 10. Changer la taille de la fenêtre | OK | |
| 11. Animations réduites | OK | |
| 12. Lisibilité, menu partout | OK | |

Verdict du donneur d'ordre le 08/12/2026 : « Tout est OK ». Recette acceptée.
