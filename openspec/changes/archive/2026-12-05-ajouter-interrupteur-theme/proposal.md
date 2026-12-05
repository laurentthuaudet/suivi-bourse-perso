# Ajouter un interrupteur thème clair / thème sombre

**Statut : VALIDÉE le 05/12/2026**

## Why

Le thème suit aujourd'hui le réglage de l'appareil, sans bouton pour en changer (RG-68). Le donneur d'ordre veut choisir lui-même le thème clair ou le thème sombre, et retrouver son choix d'une visite à l'autre. L'idée a été notée à la recette de `rendre-accueil-lisible`, le 03/12/2026.

## What Changes

- Un champ « Thème » en haut de chaque page, à côté du menu commun, avec trois choix : « Comme l'appareil », « Clair », « Sombre ».
- Le choix s'applique aussitôt à la page et à ses boîtes de dialogue, sans rechargement ni perte du tri, de la recherche, de la saisie ou du message affiché.
- Le choix est retenu par le navigateur d'une visite à l'autre ; chaque navigateur garde son propre choix ; sans choix retenu, le thème suit l'appareil comme aujourd'hui.
- RG-68 : le thème affiché devient le thème choisi ; l'exigence de contraste est inchangée.

### Hors périmètre

- Nouvelles couleurs ou nouveau thème : les thèmes clair et sombre restent ceux d'aujourd'hui.
- Choix du thème depuis une boîte de dialogue ou depuis le panneau d'une ligne.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `05-presentation` : RG-91 (choix du thème) et RG-92 (choix retenu) ajoutées ; RG-68 modifiée (thème choisi au lieu du seul réglage de l'appareil).

## Impact

- Toutes les pages, les boîtes de dialogue, le panneau d'une ligne (RG-79, qui renvoie à RG-68 sans changement de texte) et les pages de secours (RG-43, RG-82) s'affichent dans le thème choisi.
- Aucun chiffre ni calcul modifié, aucune opération ni donnée de portefeuille touchée, aucune dépendance externe.
- Le choix est retenu par le navigateur : rien n'est enregistré par l'application, aucune donnée ajoutée avec le portefeuille ; chaque navigateur, sur chaque appareil, garde son propre choix.
- Tests navigateur existants du thème (RG-68) à rejouer avec un thème choisi, en plus du thème de l'appareil.

## Cas limites

### Champ « Thème »

- RG-91 — Présent sur la liste des lignes, la page « Imports », les pages de secours d'une boîte de dialogue (RG-43) et du panneau (RG-82), et toute page affichant un message à la place du contenu demandé (RG-37).
- RG-91 — Absent des boîtes de dialogue et du panneau d'une ligne ; inutilisable tant qu'une boîte de dialogue ou le panneau est ouvert, comme le reste de la page derrière.
- RG-91 — Le champ indique le choix, pas le thème obtenu : « Comme l'appareil » sur un appareil réglé en sombre reste affiché « Comme l'appareil ».
- RG-91 — Choix pendant une recherche ou un tri par colonne : la liste garde sa recherche, son tri et sa position de défilement ; l'adresse de la page ne change pas.
- RG-91 — Choix alors qu'un message d'action est affiché (RG-78) : le message reste affiché, à la même place.
- RG-91 — Choix alors qu'une saisie est en cours dans « Rechercher une ligne » : la saisie est conservée.
- RG-91 — Reprendre le choix déjà en cours : aucun effet.
- RG-91 — Au clavier : le champ est atteint par la touche Tab et changé au clavier ; après le changement, la sélection clavier reste sur le champ.
- RG-91 — Lecteur d'écran : le champ est annoncé « Thème » avec le choix en cours.
- RG-91 — Libellé, choix et contour du champ lisibles à 4,5 pour 1 dans les deux thèmes, survol et sélection clavier compris (RG-68).
- RG-91 — Écran de 360 pixels : « Portefeuille », le menu et le champ tiennent sans défilement horizontal (RG-67).

### Choix retenu

- RG-92 — Première visite, ou aucun choix fait : « Comme l'appareil ».
- RG-92 — Fermeture du navigateur, redémarrage de l'appareil : le choix est appliqué à la visite suivante.
- RG-92 — Passage d'une page à l'autre (liste, « Imports », panneau, page de secours, retour après « Importer » ou « Actualiser les cours ») : chaque page s'affiche directement dans le thème choisi, sans montrer l'autre thème, même brièvement.
- RG-92 — Rechargement de la page : même thème, aucun éclair de l'autre thème.
- RG-92 — Deux onglets ouverts : un choix fait dans l'un s'applique à l'autre à son prochain affichage de page.
- RG-92 — Données du navigateur effacées, ou fenêtre de navigation privée refermée : « Comme l'appareil » à la visite suivante.
- RG-92 — Navigateur qui refuse de retenir le choix : le choix s'applique à la page en cours, puis « Comme l'appareil » à la page suivante ; aucun message.
- RG-92 — Navigateur où le choix ne peut pas s'appliquer (scripts désactivés) : champ « Thème » non affiché, thème de l'appareil.
- RG-92 — Autre navigateur ou autre appareil : son propre choix, indépendant ; un choix fait sur l'ordinateur ne change pas le thème du téléphone.
- RG-92 — « Comme l'appareil » retenu, réglage de l'appareil changé entre deux visites : la visite suivante suit le nouveau réglage.

### Thème affiché

- RG-68 — « Clair » choisi sur un appareil réglé en sombre : thème clair ; « Sombre » sur un appareil réglé en clair : thème sombre.
- RG-68 — « Clair » ou « Sombre » choisi, réglage de l'appareil changé page ouverte : la page ne change pas.
- RG-68 — « Comme l'appareil » choisi, réglage de l'appareil changé page ouverte : la page suit, sans rechargement (comportement actuel).
- RG-68 — Éléments dessinés par le navigateur (barres de défilement, bouton de choix des fichiers, listes déroulantes) : dans le thème choisi, pas dans celui de l'appareil.
- RG-68 — Contrastes mesurés aujourd'hui (texte, vert, rouge, messages, boîtes de dialogue, champs, boutons, survol, traitement en cours) : vérifiés dans les deux thèmes obtenus par choix, et pas seulement par réglage de l'appareil.
- RG-68 — Boîte de dialogue ouverte après un changement de thème : dans le nouveau thème, y compris pendant « Traitement en cours. » (RG-49).

## Choix par défaut

- RG-91 — Champ à trois choix (liste déroulante), placé à droite du menu commun ; sur écran étroit, il passe sous le menu si la place manque.
- RG-91 — Ordre des choix : « Comme l'appareil », « Clair », « Sombre ».
- RG-91 — Le choix s'applique dès la sélection, sans bouton « Enregistrer » ni message de confirmation : le changement se voit.
- RG-91 — Champ absent des boîtes de dialogue et du panneau, et inutilisable tant qu'ils sont ouverts.
- RG-92 — Sans choix retenu : « Comme l'appareil », soit le comportement actuel.
- RG-92 — Choix retenu sans limite de durée.
- RG-92 — Autres onglets ouverts : le nouveau choix s'applique à leur prochain affichage de page, pas immédiatement.
- RG-92 — Scripts désactivés : champ masqué et thème de l'appareil, plutôt qu'un champ sans effet.

## Questions ouvertes

Aucune.

## Décisions

- 05/12/2026 — Champ « Thème » à trois choix : « Comme l'appareil », « Clair », « Sombre » ; le retour au suivi de l'appareil reste possible (donneur d'ordre, Q1).
- 05/12/2026 — Choix retenu par le navigateur, propre à chaque navigateur et chaque appareil, rien d'enregistré par l'application (donneur d'ordre, Q2).
- 05/12/2026 — Proposition validée, choix par défaut acceptés sans veto (donneur d'ordre).
