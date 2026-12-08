# 05-presentation Specification

## Purpose

Donner à toutes les pages de l'application une présentation commune et lisible, sur ordinateur comme sur téléphone, en thème clair comme en thème sombre.

## Requirements

### Requirement: RG-65 Menu commun
Chaque page de l'application SHALL afficher en haut le texte « Portefeuille » et un même menu avec, dans cet ordre, les liens « Lignes » (liste des lignes), « Portefeuille actuel » (RG-115), « Objectifs de cours » (RG-141) et « Imports » (RG-30). Le lien de la page en cours est signalé ; lorsque le panneau d'une ligne est ouvert, ou sur sa page de secours (RG-82), c'est « Lignes » ; lorsque le panneau d'un import est ouvert, ou sur sa page de secours (RG-139), c'est « Imports ».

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
Les pages et les boîtes de dialogue SHALL s'afficher dans le thème choisi (RG-91) : clair, sombre, ou, avec « Comme l'appareil », sombre si l'appareil est réglé ainsi et clair sinon. Dans les deux thèmes, tout texte, y compris en vert ou en rouge (RG-62), a un contraste d'au moins 4,5 pour 1 avec son fond, sauf le libellé d'un bouton inactif et la page située derrière une boîte de dialogue ouverte.

#### Scenario: Appareil en thème sombre
- **WHEN** le thème choisi est « Comme l'appareil », l'appareil est réglé en thème sombre et l'utilisateur ouvre la liste des lignes
- **THEN** le texte est clair sur un fond sombre et les gains restent lisibles en vert ou en rouge

#### Scenario: Boîte de dialogue pendant un traitement
- **WHEN** « Traitement en cours. » est affiché dans la boîte de suppression d'un import (RG-49)
- **THEN** ce message, le titre et le texte de la boîte gardent un contraste d'au moins 4,5 pour 1 et seuls les boutons sont estompés

### Requirement: RG-91 Choix du thème
En haut de chaque page, à côté du menu commun (RG-65), un champ « Thème » SHALL proposer « Comme l'appareil », « Clair » et « Sombre » et afficher le choix en cours. Un choix s'applique aussitôt à la page et à ses boîtes de dialogue, sans rechargement : la page garde son tri, sa recherche, sa saisie, son message et sa position.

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
