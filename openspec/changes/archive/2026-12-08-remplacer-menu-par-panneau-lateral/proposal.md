# Remplacer le menu du haut de page par un menu latéral

**Statut : VALIDÉE le 08/12/2026**

## Why

Le menu commun (RG-65) et le champ « Thème » (RG-91) occupent aujourd'hui une bande en haut de chaque page. Le donneur d'ordre veut les remplacer par un panneau latéral à gauche, qu'il ouvre et ferme au besoin, avec une animation à l'ouverture et à la fermeture : la page garde toute sa largeur quand il n'en a pas l'usage.

Vocabulaire : « panneau » désigne déjà le panneau d'une ligne (RG-79) et celui d'un import (RG-130), qui s'ouvrent à droite. Pour ne pas confondre, le nouveau panneau s'appelle **« menu latéral »** dans les specs.

## What Changes

- Le menu commun passe du haut de la page à un menu latéral, à gauche : « Portefeuille » en tête, puis les mêmes liens dans le même ordre, puis le champ « Thème » au bas du menu. La bande du haut disparaît.
- Un bouton en haut à gauche de chaque page ouvre et ferme le menu latéral ; l'ouverture et la fermeture glissent depuis la gauche, sans rechargement ni perte du tri, de la recherche, de la saisie, du message ou de la position.
- Fenêtre large (1024 pixels et plus) : le menu ouvert se place à côté de la page, qui se resserre ; il reste ouvert ou fermé d'une page à l'autre et d'une visite à l'autre, selon le dernier choix fait dans ce navigateur.
- Fenêtre étroite (moins de 1024 pixels) : le menu s'ouvre par-dessus la page estompée et se referme au choix d'un lien, à la touche Échap ou à un clic en dehors ; chaque page s'affiche menu fermé.
- Appareil réglé pour réduire les animations : ouverture et fermeture sans animation.

### Hors périmètre

- Nouveaux liens, nouvelles pages, autre ordre des liens.
- Menu dans les boîtes de dialogue, le panneau d'une ligne ou celui d'un import.
- Changement des couleurs ou des thèmes.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `05-presentation` : RG-65 (menu commun, désormais dans le menu latéral), RG-68 (page estompée derrière le menu latéral exclue du contraste), RG-91 (champ « Thème » au bas du menu latéral) modifiées ; RG-161 à RG-165 ajoutées (ouverture et fermeture, fenêtre large, fenêtre étroite, état retenu, animations réduites).

## Impact

- Toutes les pages, y compris les pages de secours (RG-43, RG-82, RG-139) et les pages affichant un message à la place du contenu demandé : même menu latéral.
- Aucun chiffre ni calcul modifié, aucune donnée touchée, aucune dépendance externe. L'état ouvert ou fermé est retenu par le navigateur, comme le thème (RG-92) : rien n'est enregistré par l'application.
- Tests navigateur existants qui cliquent dans le menu (présentation, thème, tri et recherche, panneaux) à adapter : sur fenêtre étroite, le menu doit d'abord être ouvert.

## Cas limites

### Menu commun dans le menu latéral

- RG-65 — Présent sur la liste des lignes, « Portefeuille actuel », « Objectifs de cours », « Imports », les pages de secours (RG-43, RG-82, RG-139) et toute page affichant un message à la place du contenu demandé.
- RG-65 — Lien signalé inchangé : « Lignes » avec le panneau d'une ligne ouvert ou sur sa page de secours, « Imports » avec le panneau d'un import ouvert ou sur sa page de secours.
- RG-65 — Clic sur le lien de la page en cours : même effet qu'aujourd'hui (pour « Lignes », ordre par défaut sans recherche, RG-77).
- RG-65 — Absent des boîtes de dialogue, du panneau d'une ligne et du panneau d'un import.
- RG-65 — Lecteur d'écran : le menu est annoncé « Menu », le lien signalé comme page en cours.

### Ouverture et fermeture

- RG-161 — Bouton nommé « Masquer le menu » quand le menu est ouvert, « Afficher le menu » quand il est fermé ; un lecteur d'écran annonce aussi s'il est ouvert ou fermé.
- RG-161 — Ouverture ou fermeture pendant une recherche, un tri, une saisie dans « Rechercher une ligne » ou dans un objectif de cours, ou avec un message affiché : tout est conservé, l'adresse de la page ne change pas.
- RG-161 — Clics répétés pendant l'animation : le menu finit dans l'état demandé par le dernier clic, sans rester à moitié ouvert.
- RG-161 — Au clavier : le bouton est atteint par la touche Tab et actionné par Entrée ou Espace ; menu fermé, ses liens et le champ « Thème » ne sont pas atteints par Tab.
- RG-161 — Boîte de dialogue, panneau d'une ligne ou panneau d'un import ouvert : le bouton et le menu, comme le reste de la page, sont inutilisables ; à leur fermeture, le menu est dans l'état où il était.
- RG-161 — Scripts désactivés : bouton absent, menu affiché ouvert (à côté de la page sur fenêtre large, en tête de page sur fenêtre étroite) ; liens utilisables, champ « Thème » masqué (RG-92).
- RG-161 — Texte du bouton, liens, lien signalé, survol et sélection clavier lisibles à 4,5 pour 1 dans les deux thèmes (RG-68).

### Fenêtre large

- RG-162 — Exactement 1024 pixels de large : comportement de fenêtre large.
- RG-162 — Menu ouvert : la page se resserre sans défiler horizontalement ; un tableau trop large défile dans son cadre (RG-67), le nom de l'instrument restant visible.
- RG-162 — Page défilée vers le bas : le menu ouvert reste visible sur toute la hauteur de la fenêtre.
- RG-162 — Menu ouvert et panneau d'une ligne ouvert à droite : les deux sont visibles, le menu estompé avec la liste derrière le panneau.
- RG-162 — Touche Échap ou clic dans la page : sans effet sur le menu.
- RG-162 — Échap avec le panneau d'une ligne ou une boîte de dialogue ouverts : ferme le panneau ou la boîte seulement (RG-42, RG-80), le menu reste ouvert.

### Fenêtre étroite

- RG-163 — 360 pixels de large : menu ouvert sans défilement horizontal, ni de la page ni du menu (RG-67).
- RG-163 — Clic sur un lien, y compris celui de la page en cours : le menu se ferme et la page demandée s'affiche menu fermé.
- RG-163 — Clic en dehors du menu : ferme le menu sans agir sur ce qui est sous le clic (aucun panneau ouvert, aucun tri, aucun lien suivi).
- RG-163 — Clic dans le menu, sur sa partie vide ou sur « Portefeuille » : le menu reste ouvert ; seul un clic sur la page estompée, à droite du menu, compte comme un clic en dehors.
- RG-163 — Changement de thème menu ouvert : le menu reste ouvert, la page derrière change de thème.
- RG-163 — Menu ouvert : la page derrière ne défile pas à la molette ou au doigt ; elle garde sa position à la fermeture.
- RG-163 — Menu ouvert : la touche Tab reste dans le menu et son bouton.
- RG-163 — Ouverture : la sélection clavier va au lien de la page en cours, ou au premier lien s'il n'y en a pas ; fermeture par Échap, clic en dehors ou le bouton : elle revient sur le bouton.
- RG-163 — Retour par la page précédente du navigateur : la page s'affiche menu fermé.

### État retenu

- RG-164 — Première visite, ou aucun choix retenu : menu ouvert sur fenêtre large.
- RG-164 — Passage d'une page à l'autre, rechargement, retour après « Importer » ou « Actualiser les cours », page de secours : la page s'affiche directement dans l'état retenu, sans animation et sans montrer l'autre état, même brièvement.
- RG-164 — Fenêtre agrandie au-delà de 1024 pixels : l'état retenu s'applique, sans animation ; fenêtre réduite sous 1024 pixels : menu fermé, sans animation. Un menu ouvert sur fenêtre étroite ne change pas l'état retenu.
- RG-164 — Deux onglets : un choix fait dans l'un s'applique à l'autre à son prochain affichage de page.
- RG-164 — Navigateur qui refuse de retenir l'état : le choix s'applique à la page en cours, puis menu ouvert à la page suivante ; aucun message.
- RG-164 — Données du navigateur effacées : menu ouvert à la visite suivante.
- RG-164 — Autre navigateur ou autre appareil : son propre état, indépendant.

### Animations réduites

- RG-165 — Appareil réglé pour réduire les animations : ouverture et fermeture immédiates, page resserrée ou élargie sans transition.
- RG-165 — Réglage de l'appareil changé page ouverte : la prochaine ouverture ou fermeture suit le nouveau réglage.

### Thème et contraste

- RG-91 — Champ « Thème » au bas du menu latéral : atteint seulement menu ouvert ; choisi au clavier, la sélection reste sur le champ.
- RG-68 — Page estompée derrière le menu ouvert sur fenêtre étroite : exclue de l'exigence de contraste ; le menu lui-même la respecte.

## Choix par défaut

- RG-161 — Bouton à trois traits horizontaux, sans texte visible, nommé « Afficher le menu » ou « Masquer le menu » (nom aussi affiché au survol).
- RG-161 — Menu ouvert : bouton en tête du menu, à côté de « Portefeuille » ; menu fermé : bouton en haut à gauche de la page, avant son contenu, et il défile avec elle.
- RG-161 — Fenêtre large, menu ouvert : l'emplacement du bouton en haut de la page reste réservé (bande vide d'environ 52 pixels), pour que le contenu ne monte ni ne descende à l'ouverture ou à la fermeture.
- RG-161 — Animation : le menu glisse depuis la gauche en 200 millisecondes ; sur fenêtre large, la page se resserre ou s'élargit en même temps.
- RG-161 — Scripts désactivés : menu toujours affiché, sans bouton, plutôt qu'un bouton sans effet.
- RG-162 — Seuil fenêtre large / fenêtre étroite : 1024 pixels de large.
- RG-162 — Largeur du menu : 240 pixels environ ; sur fenêtre étroite, au plus 85 % de la largeur de l'écran.
- RG-162 — Fenêtre large : le menu se place à côté de la page plutôt que par-dessus ; seul le bouton le ferme.
- RG-163 — Fenêtre étroite : menu par-dessus la page estompée, fermé à chaque affichage de page ; fermé par un lien, Échap, un clic en dehors ou le bouton.
- RG-164 — État retenu par le navigateur, sans limite de durée, sur fenêtre large seulement ; ouvert par défaut, comme le menu actuel toujours visible.
- RG-165 — Réglage « réduire les animations » de l'appareil respecté, sans option propre à l'application.
- RG-91 — Champ « Thème » déplacé au bas du menu latéral, sous les liens.

## Questions ouvertes

Aucune.

## Décisions

- 08/12/2026 — Nouveau panneau nommé « menu latéral » pour ne pas le confondre avec le panneau d'une ligne ou d'un import (analyste).
- 08/12/2026 — Proposition validée telle quelle, choix par défaut compris (donneur d'ordre).
- 08/12/2026 — RG-163, scénario « Clic en dehors du menu » : le clic se fait sur la page estompée à droite du menu, à la hauteur de la ligne Sanofi (à 360 pixels, le menu recouvre le nom) (analyste, écart remonté par le développeur).
- 08/12/2026 — RG-161 : sur fenêtre large, menu ouvert, l'emplacement du bouton en haut de la page reste réservé, pour éviter un saut vertical du contenu (analyste).
