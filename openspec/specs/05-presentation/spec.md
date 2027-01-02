# 05-presentation Specification

## Purpose

Donner à toutes les pages de l'application une présentation commune et lisible, sur ordinateur comme sur téléphone, en thème clair comme en thème sombre.

## Requirements

### Requirement: RG-65 Menu commun
Chaque page de l'application SHALL proposer, dans un menu latéral à gauche (RG-161), le texte « Portefeuille » puis un même menu avec, dans cet ordre, les liens « Lignes » (liste des lignes), « Portefeuille actuel » (RG-115), « Objectifs de cours » (RG-141) et « Imports » (RG-30). Le lien de la page en cours est signalé ; avec le panneau d'une ligne ouvert ou sur sa page de secours (RG-82), c'est « Lignes » ; avec celui d'un import ou sa page de secours (RG-139), « Imports ».

#### Scenario: Passer d'une ligne aux imports
- **WHEN** l'utilisateur ferme le panneau de la ligne Sanofi et clique sur « Imports » dans le menu
- **THEN** la page « Imports » est affichée avec le même menu, où « Imports » est signalé

#### Scenario: Panneau ouvert
- **WHEN** le panneau de la ligne Sanofi est ouvert par-dessus la liste des lignes
- **THEN** le lien « Lignes » est signalé dans le menu

#### Scenario: Ouvrir le portefeuille actuel
- **WHEN** l'utilisateur clique sur « Portefeuille actuel » dans le menu de la liste des lignes
- **THEN** la page « Portefeuille actuel » est affichée avec le même menu, où « Portefeuille actuel » est signalé

#### Scenario: Ouvrir les objectifs de cours
- **WHEN** l'utilisateur clique sur « Objectifs de cours » dans le menu de la page « Portefeuille actuel »
- **THEN** la page « Objectifs de cours » est affichée avec le même menu, où « Objectifs de cours » est signalé

### Requirement: RG-66 Boutons mis en avant
Le bouton « Importer » de la liste des lignes et le bouton de l'action de chaque boîte de dialogue (RG-41) SHALL être mis en avant par rapport aux autres boutons. « Confirmer la suppression » est affiché en rouge.

#### Scenario: Boutons de la liste des lignes
- **WHEN** l'utilisateur ouvre la liste des lignes
- **THEN** « Importer » est mis en avant par rapport à « Actualiser les cours »

### Requirement: RG-67 Affichage sur écran étroit
À partir de 360 pixels de large, les pages et les boîtes de dialogue MUST NOT défiler horizontalement. Un tableau plus large que l'écran défile dans son propre cadre, toutes ses colonnes restant accessibles ; dans la liste des lignes, le nom de l'instrument reste visible pendant ce défilement.

#### Scenario: Liste des lignes sur téléphone
- **WHEN** l'utilisateur ouvre la liste des lignes sur un écran de 360 pixels de large et fait défiler le tableau jusqu'à « Performance annualisée »
- **THEN** la page elle-même ne défile pas horizontalement et le nom de chaque instrument reste visible

### Requirement: RG-68 Thème clair ou sombre
Les pages et les boîtes de dialogue SHALL s'afficher dans le thème choisi (RG-91) : clair, sombre, ou, avec « Comme l'appareil », sombre si l'appareil est réglé ainsi et clair sinon. Dans les deux thèmes, tout texte, y compris en vert ou en rouge (RG-62), a un contraste d'au moins 4,5 pour 1 avec son fond, sauf le libellé d'un bouton inactif et la page située derrière une boîte de dialogue ou le menu latéral ouvert sur fenêtre étroite (RG-163).

#### Scenario: Appareil en thème sombre
- **WHEN** le thème choisi est « Comme l'appareil », l'appareil est réglé en thème sombre et l'utilisateur ouvre la liste des lignes
- **THEN** le texte est clair sur un fond sombre et les gains restent lisibles en vert ou en rouge

#### Scenario: Boîte de dialogue pendant un traitement
- **WHEN** « Traitement en cours. » est affiché dans la boîte de suppression d'un import (RG-49)
- **THEN** ce message, le titre et le texte de la boîte gardent un contraste d'au moins 4,5 pour 1 et seuls les boutons sont estompés

### Requirement: RG-91 Choix du thème
Au bas du menu latéral, sous le menu commun (RG-65), un champ « Thème » SHALL proposer « Comme l'appareil », « Clair » et « Sombre » et afficher le choix en cours. Un choix s'applique aussitôt à la page et à ses boîtes de dialogue, sans rechargement ni fermeture du menu latéral : la page garde son tri, sa recherche, sa saisie, son message et sa position.

#### Scenario: Thème sombre pendant une recherche
- **WHEN** l'appareil est réglé en thème clair, la recherche « sanofi » est active dans la liste des lignes et l'utilisateur choisit « Sombre » dans le champ « Thème »
- **THEN** la liste s'affiche aussitôt en thème sombre, toujours filtrée sur Sanofi, sans rechargement de la page

### Requirement: RG-92 Choix du thème retenu
Le choix du thème SHALL être retenu par le navigateur d'une visite à l'autre et s'appliquer dès l'affichage de chaque page, sans montrer d'abord l'autre thème. Chaque navigateur garde son propre choix ; l'application n'en enregistre aucun. Tant qu'aucun choix n'est retenu, « Comme l'appareil » s'applique.

#### Scenario: Visite suivante
- **WHEN** l'utilisateur a choisi « Clair » sur un appareil réglé en thème sombre, ferme le navigateur puis rouvre la liste des lignes le lendemain
- **THEN** la liste s'affiche directement en thème clair et le champ « Thème » indique « Clair »

### Requirement: RG-114 Séparations du tableau des lignes
Le tableau de la liste des lignes SHALL séparer ses lignes par des traits horizontaux seulement, sans aucune bordure verticale, y compris entre la colonne « Instrument » et les autres colonnes quand elle reste visible pendant le défilement (RG-67).

#### Scenario: Liste des lignes sur téléphone
- **WHEN** l'utilisateur ouvre la liste des lignes sur un écran de 360 pixels de large et fait défiler le tableau jusqu'à « Écart avec le CW8 »
- **THEN** le nom de chaque instrument reste visible, sans trait vertical entre la colonne « Instrument » et les autres colonnes

### Requirement: RG-161 Ouverture et fermeture du menu latéral
En haut à gauche de chaque page, un bouton « Afficher le menu », nommé « Masquer le menu » quand le menu latéral est ouvert, SHALL ouvrir et fermer le menu latéral (RG-65), qui glisse depuis la gauche. Sans rechargement : la page garde son tri, sa recherche, sa saisie, son message et sa position.

#### Scenario: Fermeture pendant une recherche
- **WHEN** la recherche « sanofi » est active dans la liste des lignes, le menu latéral est ouvert et l'utilisateur clique sur « Masquer le menu »
- **THEN** le menu latéral glisse vers la gauche et disparaît, et la liste reste filtrée sur Sanofi, sans rechargement de la page

### Requirement: RG-162 Menu latéral sur fenêtre large
Sur une fenêtre d'au moins 1024 pixels de large, le menu latéral ouvert SHALL se placer à côté de la page, qui se resserre pour lui laisser la place sans rien masquer. Seul le bouton du menu (RG-161) le ferme ; la touche Échap et un clic dans la page sont sans effet sur lui.

#### Scenario: Liste des lignes menu ouvert
- **WHEN** la fenêtre fait 1280 pixels de large, le menu latéral est ouvert et l'utilisateur affiche la liste des lignes
- **THEN** le menu est à gauche de la liste, dont toutes les colonnes restent accessibles, sans défilement horizontal de la page

### Requirement: RG-163 Menu latéral sur fenêtre étroite
Sur une fenêtre de moins de 1024 pixels de large, chaque page SHALL s'afficher menu latéral fermé. Ouvert, le menu s'affiche par-dessus la page estompée, inutilisable ; un clic sur un lien, la touche Échap, un clic en dehors du menu ou le bouton du menu le ferment, et un clic en dehors n'agit pas sur la page.

#### Scenario: Clic en dehors du menu
- **WHEN** la fenêtre fait 360 pixels de large, le menu latéral est ouvert par-dessus la liste des lignes et l'utilisateur clique sur la page estompée, à droite du menu, à la hauteur de la ligne Sanofi
- **THEN** le menu se ferme et le panneau de la ligne Sanofi ne s'ouvre pas

### Requirement: RG-164 État du menu latéral retenu
Sur fenêtre large (RG-162), l'état ouvert ou fermé du menu latéral SHALL être retenu par le navigateur d'une page à l'autre et d'une visite à l'autre, et s'appliquer dès l'affichage de chaque page, sans animation ni montrer d'abord l'autre état. Chaque navigateur garde son propre état ; tant qu'aucun n'est retenu, le menu est ouvert.

#### Scenario: Menu fermé puis changement de page
- **WHEN** la fenêtre fait 1280 pixels de large, l'utilisateur ferme le menu latéral sur la liste des lignes, ferme le navigateur, puis rouvre la page « Imports » le lendemain
- **THEN** la page « Imports » s'affiche directement menu fermé, sans animation

### Requirement: RG-165 Animations réduites
Lorsque l'appareil est réglé pour réduire les animations, le menu latéral SHALL s'ouvrir et se fermer immédiatement, sans glissement ni transition de la page.

#### Scenario: Ouverture sans animation
- **WHEN** l'appareil est réglé pour réduire les animations et l'utilisateur clique sur « Afficher le menu »
- **THEN** le menu latéral apparaît aussitôt, sans glisser

### Requirement: RG-273 Numéro démesuré dans une adresse
Un numéro trop grand pour exister, dans l'adresse d'une page ou d'un envoi, SHALL être traité comme celui d'un élément qui n'existe plus, quel que soit son nombre de chiffres et sans erreur interne : ligne (RG-37), division d'actions (RG-38), opération à exclure ou à réintégrer (RG-98), événement, effet, rattachement ou actions reçues (RG-238), import à supprimer (RG-35) ou à consulter (RG-140).

#### Scenario: Ligne au numéro démesuré
- **WHEN** l'utilisateur ouvre l'adresse du panneau d'une ligne avec le numéro 99999999999
- **THEN** la liste des lignes est affichée, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

#### Scenario: Suppression d'un import au numéro démesuré
- **WHEN** l'utilisateur ouvre l'adresse de suppression d'un import avec le numéro 99999999999
- **THEN** la page « Imports » est affichée avec le message « Cet import a déjà été supprimé. » et rien n'est supprimé

### Requirement: RG-274 Contraste de l'icône du menu et du contour de sélection
Dans les deux thèmes (RG-68), l'icône du bouton du menu (RG-161), au repos comme au survol, et le contour de sélection au clavier des liens du menu latéral SHALL avoir un contraste d'au moins 3 pour 1 avec leur fond.

#### Scenario: Navigation au clavier en thème sombre
- **WHEN** le thème sombre est affiché et l'utilisateur atteint le lien « Imports » du menu latéral avec la touche Tabulation
- **THEN** un contour entoure le lien, avec un contraste d'au moins 3 pour 1 avec le fond du menu

### Requirement: RG-308 Barres et pastilles sans information propre
Les barres (RG-300, RG-302) et les pastilles d'initiales (RG-304) de la liste des lignes SHALL ne rien indiquer qui ne soit aussi écrit : chaque chiffre garde son texte et son signe. Elles sont ignorées par les lecteurs d'écran, ne s'animent pas et sont affichées même si JavaScript est désactivé.

#### Scenario: Lecteur d'écran
- **WHEN** un lecteur d'écran lit la ligne Alpha, dont le rendement total est de -12,00 %
- **THEN** il annonce « Alpha » et « -12,00 % », sans les lettres de la pastille ni la barre

#### Scenario: JavaScript désactivé
- **WHEN** l'utilisateur ouvre la liste des lignes avec JavaScript désactivé
- **THEN** les barres et les pastilles sont affichées comme avec JavaScript

### Requirement: RG-309 Contraste des barres
Dans les deux thèmes (RG-68), les barres de performance (RG-300) et de rendement (RG-302) SHALL avoir un contraste d'au moins 3 pour 1 avec leur fond, y compris sur une ligne survolée.

#### Scenario: Ligne survolée en thème sombre
- **WHEN** le thème sombre est affiché et l'utilisateur survole une ligne au rendement négatif
- **THEN** sa barre rouge garde un contraste d'au moins 3 pour 1 avec le fond de la ligne
