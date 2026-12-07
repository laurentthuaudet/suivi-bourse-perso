# Afficher le portefeuille actuel

**Statut : VALIDÉE le 07/12/2026**

## Why

La liste des lignes donne la performance de chaque ligne, mais pas le poids de chacune dans le portefeuille. Le donneur d'ordre veut voir d'un coup d'œil comment son portefeuille actuel se répartit entre ses lignes, en pourcentage, et pouvoir en écarter une pour voir la répartition des autres.

## What Changes

- **Nouvelle page « Portefeuille actuel »**, accessible par un nouveau lien du menu commun, entre « Lignes » et « Imports ».
- **Camembert** des lignes détenues : une portion par ligne, de taille proportionnelle à sa part de la valeur du portefeuille ; la part est écrite en pourcentage sur la portion (si elle est assez grande) et dans la liste à côté. Une infobulle au survol d'une portion donne le nom, la valeur actuelle et la part.
- **Liste « Répartition »** à côté du camembert : pour chaque ligne détenue, la couleur de sa portion, le nom de l'instrument, sa valeur actuelle, sa part et un bouton « Masquer » ou « Afficher ». Au-dessus, la valeur représentée (somme des lignes du camembert) ; sous le titre, la date des derniers cours, comme dans la liste des lignes.
- **Masquer une ligne** : un clic sur « Masquer » retire aussitôt la ligne du camembert, sans rechargement ; les parts des autres lignes sont recalculées sur les seules lignes restantes. « Afficher » la remet. Le masquage est retenu par le navigateur, comme le thème : propre à chaque appareil, rien n'est enregistré par l'application.
- **Ligne détenue sans valeur actuelle** (aucun cours connu, division d'actions sans ratio) : non représentée, signalée dans la liste.
- Inchangés : la liste des lignes, le panneau d'une ligne, les chiffres clés, tous les calculs existants. Le masquage n'a d'effet que sur la page « Portefeuille actuel ».
- **Sans JavaScript ou si le camembert ne peut pas être dessiné** : un message remplace le camembert, la répartition reste lisible.
- Hors périmètre : lignes soldées, regroupement des petites lignes en « Autres », répartition par secteur, pays ou devise, bouton « Actualiser les cours » sur la nouvelle page (il reste sur la liste des lignes), ouverture du panneau d'une ligne depuis la nouvelle page, historique de la répartition.

## Capabilities

### New Capabilities

- `06-portefeuille-actuel` : page « Portefeuille actuel », camembert et liste de la répartition des lignes détenues, masquage d'une ligne, infobulle (RG-115 à RG-129).

### Modified Capabilities

- `05-presentation` : menu commun complété du lien « Portefeuille actuel » (RG-65 modifiée).

## Impact

- **Schéma de données** : aucun changement, aucune migration. Le masquage est retenu par le navigateur (Q3).
- **Dépendance** : oui, une bibliothèque de graphiques, Chart.js (Q4), chargée dans le navigateur, avec sa propre petite dépendance de gestion des couleurs ajoutée automatiquement ; version exacte figée, téléchargée à l'installation comme les bibliothèques déjà utilisées. Ses fichiers sont servis par l'application elle-même, sans appel à un site tiers à l'affichage. Les pourcentages écrits sur les portions ne sont pas prévus d'office par Chart.js : le dessin devra les ajouter, sans seconde bibliothèque.
- **Intégration externe** : aucune. La page utilise les cours déjà conservés (RG-16) ; elle n'en récupère aucun.
- **Performance** : négligeable. La page n'affiche que des valeurs actuelles ; elle passe par le calcul existant du portefeuille, qui calcule aussi au passage les performances des lignes, à un coût négligeable à l'échelle du portefeuille (design.md, D3) ; masquer ou afficher se fait dans le navigateur, sans requête. Poids de la page augmenté de celui de la bibliothèque, sur cette page seulement.
- **Lead tech** : `design.md` rédigé (Chart.js chargé sur cette seule page, mêmes parts calculées par l'application et le navigateur, masquage appliqué avant le premier dessin, couleurs suivant le thème, rendus de repli). Faisable sans réserve, risque faible.
- **Interface** : nouvelle page et son gabarit, lien de menu, feuille de style (disposition sur téléphone, ligne masquée estompée), comportement dans le navigateur pour le dessin, l'infobulle, le masquage et sa mémorisation.
- **Tests** : tests fonctionnels de la page (répartition et parts rendues par l'application) ; `composer test:navigateur` requis (dessin, infobulle, masquage sans rechargement, masquage retenu, thème, écran de 360 pixels, camembert indisponible).

## Cas limites

- RG-115 — Lignes soldées : jamais dans le camembert ni dans la répartition.
- RG-115 — Une seule ligne représentée : disque plein, « 100,0 % ».
- RG-115 — Portions dans l'ordre de la répartition, la première commençant en haut, dans le sens des aiguilles d'une montre.
- RG-115 — Ligne dont une opération est exclue (RG-95) : quantité, valeur actuelle et statut recalculés sans elle ; une ligne soldée par l'exclusion disparaît de la page, une ligne rendue détenue y apparaît.
- RG-115 — Thème sombre ou clair (RG-68) : portions distinctes entre elles et du fond ; pourcentage écrit sur une portion lisible (contraste d'au moins 4,5 pour 1).
- RG-115 — Écran de 360 pixels (RG-67) : camembert au-dessus de la répartition, sans défilement horizontal de la page.
- RG-115 — Lecteur d'écran : le camembert est décrit par la répartition, qui donne les mêmes informations en texte.
- RG-116 — LVMH 1 400,00 € et NVIDIA Corp. 600,00 € : « 70,0 % » et « 30,0 % ».
- RG-116 — Arrondi au plus proche, la moitié vers le haut : 12,25 % → « 12,3 % ».
- RG-116 — Somme des parts affichées différente de 100,0 % à cause des arrondis (3 lignes de même valeur : 3 × « 33,3 % ») : aucune correction.
- RG-116 — Part non nulle qui s'arrondit à 0,0 % : « moins de 0,1 % ».
- RG-116 — Valeur actuelle nulle (cours de 0,00 €) avec d'autres lignes de valeur non nulle : part « 0,0 % », portion invisible, sans étiquette ni infobulle, ligne présente dans la répartition avec son bouton « Masquer ».
- RG-116 — Part calculée sur les valeurs actuelles arrondies au centime, comme affichées : même résultat dans l'application et dans le navigateur (12,25 % exactement → « 12,3 % »).
- RG-116 — Seuil d'écriture sur la portion appliqué à la part affichée : 4,96 % s'affiche « 5,0 % » et est écrite sur la portion ; 4,94 % (« 4,9 % ») ne l'est pas.
- RG-116 — Part inférieure à 5,0 % : pourcentage seulement dans la répartition, pas sur la portion.
- RG-116 — Même ligne dans la liste des lignes et sur la page : même valeur actuelle (RG-11).
- RG-117 — Tri : valeurs actuelles décroissantes, donc parts exactes décroissantes ; à valeur actuelle égale, par nom d'instrument puis code ISIN ; deux parts différentes affichées pareil (12,34 % et 12,31 %, toutes deux « 12,3 % ») restent dans l'ordre de leur valeur actuelle ; puis lignes sans valeur actuelle, puis lignes masquées, chacun de ces groupes par nom puis code ISIN.
- RG-117 — Ligne sans symbole : sous le nom, le code ISIN seul, sans « · ».
- RG-117 — Plus de lignes que de couleurs : les couleurs reprennent dans le même ordre ; sans ligne masquée, deux portions voisines n'ont jamais la même couleur (11 portions : la onzième prend une couleur différente de la dixième et de la première).
- RG-117 — Couleur d'une ligne fixée sur l'ordre sans masquage, stable quand on masque d'autres lignes ; après masquage, deux portions devenues voisines peuvent avoir la même couleur (12 lignes, de la 2e à la 10e masquées : la 1re et la 11e, toutes deux de la première couleur, deviennent voisines).
- RG-118 — Valeur représentée = somme des valeurs actuelles des lignes représentées, en euros avec 2 décimales ; exclut les lignes masquées et celles sans valeur actuelle.
- RG-118 — Masquer ou afficher : la valeur représentée change aussitôt.
- RG-119 — Cours de dates différentes : « Derniers cours : <date du plus récent> » ; une ligne au cours plus ancien porte « Cours du <date> » sous sa valeur actuelle, y compris masquée.
- RG-119 — Aucune ligne détenue n'a de cours : « Aucun cours connu. Actualisez les cours. » sous le titre.
- RG-120 — Ligne sans aucun cours : « — » en valeur et en part, mention « Non représentée : aucun cours connu. », pas de bouton.
- RG-120 — Ligne avec division d'actions sans ratio (avec ou sans cours) : mention « Non représentée : division d'actions à renseigner. », pas de bouton.
- RG-120 — Ligne sans valeur actuelle et masquée auparavant : reste masquée (RG-123) ; affichée dans le groupe des lignes masquées, avec « — », sa mention et le bouton « Afficher » ; un clic la rend non masquée, toujours sans portion (RG-122).
- RG-120 — La ligne retrouve un cours après « Actualiser les cours » : elle est représentée, sauf si elle est masquée.
- RG-121 — Masquer la plus grosse ligne : les autres parts augmentent, leur somme reste 100 % aux arrondis près.
- RG-121 — Masquer : aucune demande de confirmation, aucun message ; la page garde sa position.
- RG-121 — Ligne masquée : nom, sous-ligne et valeur estompés (contraste d'au moins 4,5 pour 1, RG-68), part vide, pastille de couleur grise, bouton « Afficher ».
- RG-121 — Masquer l'avant-dernière ligne représentée : la dernière passe à « 100,0 % ».
- RG-121 — Masquer la dernière ligne représentée : message de RG-126 à la place du camembert.
- RG-121 — Double clic rapide sur « Masquer » : la ligne est masquée une fois, sans erreur.
- RG-122 — « Afficher » : la ligne reprend sa place selon sa part, avec sa couleur.
- RG-123 — Rechargement de la page, fermeture et réouverture du navigateur : mêmes lignes masquées.
- RG-123 — Autre navigateur ou autre appareil : ses propres lignes masquées, aucune par défaut.
- RG-123 — Navigation privée ou mémoire du navigateur refusée : le masquage fonctionne pendant la visite et est oublié au rechargement, sans message.
- RG-123 — Données du navigateur effacées : toutes les lignes réapparaissent.
- RG-123 — Ligne masquée puis soldée, puis de nouveau détenue : réapparaît masquée.
- RG-123 — Ligne masquée supprimée avec son dernier import (RG-33) puis réimportée : reste masquée (même code ISIN).
- RG-123 — Code ISIN masqué qui ne correspond plus à aucune ligne : sans effet ; s'il revient par un import, la ligne est masquée.
- RG-123 — Deux onglets ouverts : un masquage dans l'un apparaît dans l'autre au rechargement de celui-ci.
- RG-123 — Ouverture de la page avec une ligne masquée : la ligne n'apparaît jamais, même brièvement, dans le camembert.
- RG-124 — Ligne masquée : liste des lignes, panneau, six chiffres clés, performances et comparaison au CW8 inchangés.
- RG-125 — Aucune ligne : « Aucune ligne. Importez un export de votre courtier. », sans camembert ni répartition ni date des cours.
- RG-125 — Lignes toutes soldées : « Aucune ligne détenue. », sans camembert ni répartition ni date des cours.
- RG-126 — Toutes les lignes détenues masquées : « Toutes les lignes sont masquées. Affichez-en une pour voir la répartition. » à la place du camembert ; répartition affichée, valeur représentée « 0,00 € ».
- RG-126 — Aucune ligne masquée et aucune n'a de valeur actuelle : « Aucune ligne détenue n'a de valeur actuelle. » à la place du camembert ; répartition affichée.
- RG-126 — Lignes représentées valant ensemble 0,00 € (tous les cours à 0,00 €) : message « Les lignes représentées valent 0,00 € : la répartition ne peut pas être calculée. », parts « — », valeur représentée « 0,00 € », boutons « Masquer » présents.
- RG-126 — Lignes représentées à 0,00 € et lignes masquées de valeur non nulle : message des lignes à 0,00 €, pas celui des lignes masquées.
- RG-126 — Mélange de lignes masquées et de lignes sans valeur actuelle, aucune représentée : message des lignes masquées.
- RG-127 — Bibliothèque de graphiques non chargée ou erreur de dessin : message de RG-127 à la place du camembert ; répartition, parts, valeur représentée et boutons fonctionnent.
- RG-127 — Camembert indisponible et aucune ligne représentée : message de RG-126, pas celui de RG-127.
- RG-128 — JavaScript désactivé : parts calculées sur toutes les lignes détenues ayant une valeur actuelle, lignes masquées comprises ; pas de bouton ; pas d'infobulle.
- RG-128 — JavaScript désactivé et aucune ligne détenue n'a de valeur actuelle : message de RG-126 « Aucune ligne détenue n'a de valeur actuelle. »
- RG-129 — Portion d'une ligne sans symbole ou au nom long : infobulle avec le nom complet, sans code ISIN.
- RG-129 — Portion de part nulle : pas d'infobulle (portion invisible).
- RG-129 — Part arrondie à 0 : infobulle « <nom> : <valeur> · moins de 0,1 % ».
- RG-129 — Écran tactile : toucher une portion affiche son infobulle ; toucher ailleurs la ferme ; toucher une portion ne masque rien.
- RG-129 — Clic sur une portion : aucun autre effet que l'infobulle.
- RG-129 — Thème changé pendant la visite (RG-91) : camembert et infobulle redessinés aussitôt dans le nouveau thème, masquages conservés.
- RG-121 — Masquer ou afficher : passage animé du camembert, sans animation si l'appareil demande de réduire les animations.
- RG-65 — Page « Portefeuille actuel » : « Portefeuille actuel » signalé dans le menu ; titre de l'onglet du navigateur « Portefeuille actuel ».
- RG-65 — Écran de 360 pixels : les trois liens du menu restent accessibles sans défilement horizontal (RG-67).

## Choix par défaut

- RG-65 — Lien « Portefeuille actuel » placé entre « Lignes » et « Imports » ; « Lignes » reste la page d'accueil.
- RG-115 — Camembert plein (pas d'anneau), une portion par ligne, sans regroupement des petites lignes.
- RG-115 — Grand écran : camembert à gauche, répartition à droite ; téléphone : camembert au-dessus.
- RG-116 — Part en pourcentage avec 1 décimale, « moins de 0,1 % » pour une part non nulle arrondie à 0.
- RG-116 — Pourcentage écrit sur la portion à partir de 5,0 % ; en dessous, seulement dans la répartition.
- RG-117 — Répartition triée par valeur actuelle décroissante (part exacte, pas part arrondie), puis lignes sans valeur actuelle, puis lignes masquées.
- RG-117 — Sous le nom, « <code ISIN> · <symbole> » comme dans la liste des lignes, sans mention des opérations exclues.
- RG-117 — Nom de l'instrument non cliquable : la page ne s'ouvre pas sur le panneau d'une ligne.
- RG-117 — Palette de 10 couleurs distinctes par thème, reprise au-delà ; ligne masquée en gris.
- RG-117 / RG-122 — Couleur stable par ligne ; voisines toujours de couleurs différentes seulement sans masquage.
- RG-126 — Lignes représentées valant ensemble 0,00 € : traitées comme « aucune ligne représentée », parts « — ».
- RG-119 — Date des derniers cours et mentions « Cours du <date> » reprises de la liste des lignes.
- RG-120 — Division d'actions sans ratio prioritaire sur l'absence de cours pour la mention d'une ligne non représentée.
- RG-123 — Ligne masquée reconnue par son code ISIN : reste masquée après suppression et réimport de la ligne.
- RG-127 — Message à la place du camembert quand il ne peut pas être dessiné ; sans JavaScript, répartition sans masquage ni boutons (RG-128).
- RG-129 — Infobulle « <nom> : <valeur actuelle> · <part> » ; légende propre à Chart.js non affichée, la répartition en tient lieu.
- RG-121 — Animation courte au masquage, supprimée si l'appareil demande de réduire les animations.
- RG-121 — Masquer et afficher sans confirmation ni message de succès : l'effet est visible aussitôt.
- RG-121 — Ligne masquée gardée dans la répartition, estompée, avec sa valeur actuelle, pour pouvoir l'afficher de nouveau.
- RG-126 — Répartition toujours affichée quand aucune ligne n'est représentée, pour permettre d'afficher une ligne masquée.

## Questions ouvertes

Aucune.

## Décisions

- 07/12/2026 — Nouvelle page « Portefeuille actuel » en camembert avec pourcentages ; masquage d'une ligne, le camembert et les pourcentages se recalculant sur les lignes restantes (donneur d'ordre, besoin).
- 07/12/2026 — Lignes soldées hors de la page (une ligne soldée n'a pas de valeur actuelle) ; choix par défaut et wording ci-dessus (analyste).
- 07/12/2026 — Part calculée sur la valeur actuelle (donneur d'ordre, Q1).
- 07/12/2026 — Ligne détenue sans valeur actuelle hors du camembert et signalée dans la répartition (donneur d'ordre, Q2).
- 07/12/2026 — Masquage retenu par le navigateur, propre à chaque appareil, rien en base (donneur d'ordre, Q3) ; RG-123 réécrite, anciennes RG-127 (échec d'enregistrement) et RG-128 (ligne supprimée) retirées.
- 07/12/2026 — Camembert dessiné avec Chart.js, infobulles au survol (donneur d'ordre, Q4) ; RG-129 ajoutée.
- 07/12/2026 — Ligne masquée reconnue par son code ISIN, camembert indisponible (RG-127) et page sans JavaScript (RG-128) (analyste).
- 07/12/2026 — Couleur stable par ligne, deux portions voisines de couleurs différentes garanti seulement sans masquage (analyste, question Q1 de design.md).
- 07/12/2026 — Égalité dans le tri de la répartition jugée sur la valeur actuelle, donc la part exacte (analyste, Q2 de design.md).
- 07/12/2026 — Lignes représentées valant ensemble 0,00 € : camembert remplacé par un message, parts « — » plutôt que « 0,0 % » (non calculables) (analyste, Q3 de design.md).
- 07/12/2026 — Proposition validée, choix par défaut compris (donneur d'ordre).
- 07/12/2026 — Exemple du cas limite RG-117 sur les couleurs après masquage corrigé : « 12 lignes, de la 2e à la 10e masquées » au lieu de « 11 lignes, les 9 du milieu masquées », qui ne produisait aucune collision (analyste, remarque C7 du contrôle).
