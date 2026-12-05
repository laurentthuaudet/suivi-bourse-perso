## ADDED Requirements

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

## MODIFIED Requirements

### Requirement: RG-68 Thème clair ou sombre
Les pages et les boîtes de dialogue SHALL s'afficher dans le thème choisi (RG-91) : clair, sombre, ou, avec « Comme l'appareil », sombre si l'appareil est réglé ainsi et clair sinon. Dans les deux thèmes, tout texte, y compris en vert ou en rouge (RG-62), a un contraste d'au moins 4,5 pour 1 avec son fond, sauf le libellé d'un bouton inactif et la page située derrière une boîte de dialogue ouverte.

#### Scenario: Appareil en thème sombre
- **WHEN** le thème choisi est « Comme l'appareil », l'appareil est réglé en thème sombre et l'utilisateur ouvre la liste des lignes
- **THEN** le texte est clair sur un fond sombre et les gains restent lisibles en vert ou en rouge

#### Scenario: Boîte de dialogue pendant un traitement
- **WHEN** « Traitement en cours. » est affiché dans la boîte de suppression d'un import (RG-49)
- **THEN** ce message, le titre et le texte de la boîte gardent un contraste d'au moins 4,5 pour 1 et seuls les boutons sont estompés
