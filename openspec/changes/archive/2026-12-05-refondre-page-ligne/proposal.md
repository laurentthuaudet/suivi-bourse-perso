# Refondre la page d'une ligne

**Statut : VALIDÉE le 05/12/2026**

> **Lot 1 du besoin** (décision du donneur d'ordre, Q1) : panneau, chiffres clés, périodes de détention, flux retenus et opérations importées, **en lecture seule**. L'exclusion d'opérations du calcul fera l'objet d'un nouveau changement après la recette de ce lot ; la comparaison au CW8, d'un autre besoin.

## Why

La page d'historique d'une ligne n'affiche aujourd'hui que la performance annualisée, le dernier cours et la liste brute des opérations (RG-14, RG-28). Pour juger une ligne, le donneur d'ordre veut d'autres repères : le rendement total, le gain, le capital qu'il a réellement engagé, le cours qui sert à la valoriser et les périodes pendant lesquelles il a détenu l'action. Il veut aussi voir à part les flux qui entrent dans le calcul, pour pouvoir ensuite en exclure certains (lot 2), et consulter la ligne sans quitter la liste des lignes.

## What Changes

- La page d'une ligne devient un **panneau** qui s'ouvre par-dessus la liste des lignes, en cliquant sur le nom de l'instrument, et se ferme sans perdre le tri ni la recherche de la liste.
- En tête du panneau : nom, code ISIN et symbole, statut et quantité détenue, bouton « Fermer ».
- Cinq chiffres clés : « Performance annualisée » (existante), « Rendement total » (nouveau, gain rapporté au total investi, affiché en dessous), « Gain » (existant, RG-59), « Capital max engagé » (nouveau, plus haut montant engagé au cours d'une période de détention) et, pour une ligne détenue, « Dernier cours » (avec le cours dans la devise de cotation et sa date).
- Une section « Périodes de détention » : chaque période pendant laquelle la quantité détenue était positive, avec sa durée, et la durée totale.
- Une section « Flux retenus pour le calcul » : les flux qui entrent dans la performance annualisée, valeur actuelle comprise.
- Une section « Opérations importées » : l'ancien historique, sans la ligne « Valeur actuelle », qui passe dans les flux retenus.

### Hors périmètre

- Exclusion d'opérations du calcul : lot 2, nouveau changement après la recette de ce lot (Q1). Dans ce lot, les flux retenus sont tous les flux de la ligne.
- « CW8 à flux identiques » et l'écart avec la ligne : autre besoin (décision du donneur d'ordre).
- Heure du cours et symbole de recherche du cours (« ALPHA.T » sur la maquette) : non affichés, l'application ne conserve que la date du cours.
- « Rendement total » et « Capital max engagé » dans la liste des lignes ou dans les chiffres clés du portefeuille.
- Changement de présentation de la page « Imports » et des boîtes de dialogue.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : RG-79 à RG-90 ajoutées (panneau, chiffres clés de la ligne, périodes de détention, flux retenus) ; RG-11, RG-14, RG-25, RG-28, RG-37, RG-38, RG-47 et RG-77 modifiées (l'historique devient le panneau) ; RG-14, RG-25 et RG-28 renommées.
- `05-presentation` : RG-65 modifiée (menu signalé quand le panneau est ouvert).

## Impact

- Page d'une ligne et liste des lignes. Aucune donnée enregistrée modifiée, aucune dépendance externe.
- Deux chiffres nouveaux, calculés à partir des flux existants : « Capital max engagé » et « Rendement total » (définitions tranchées par le donneur d'ordre, Q2 et Q3). Aucun chiffre existant ne change.
- Affichage sur téléphone (RG-67) et thèmes clair et sombre (RG-68) : règles existantes, qui s'appliquent au panneau.

## Cas limites

### Panneau

- RG-79 — Ouverture pendant un tri par colonne ou une recherche : la liste derrière garde son tri, sa recherche et sa position de défilement.
- RG-79 — Ouverture alors qu'un message d'action est affiché sur la liste (RG-78) : le message reste sur la liste, derrière le panneau, et y est toujours à la fermeture.
- RG-79 — Ouverture au clavier : touche Entrée sur le nom de l'instrument ; la sélection clavier passe dans le panneau, sur le bouton « Fermer », et la touche Tab ne quitte pas le panneau.
- RG-79 — Un lecteur d'écran annonce l'ouverture du panneau avec le nom de l'instrument.
- RG-79 — Liste derrière : ni clic, ni défilement, ni sélection clavier possibles tant que le panneau est ouvert.
- RG-79 — Contenu plus haut que l'écran : il défile dans le panneau, l'en-tête et le bouton « Fermer » restant visibles ; la liste derrière ne défile pas.
- RG-79 — Écran de 360 pixels : le panneau occupe toute la largeur, sans défilement horizontal ; les tableaux plus larges défilent dans leur cadre (RG-67).
- RG-79 — Thème sombre et clair : tout texte du panneau, vert et rouge compris, lisible à 4,5 pour 1 (RG-68) ; la liste estompée derrière est exclue de cette exigence, comme la page derrière une boîte de dialogue.
- RG-79 — Application injoignable à l'ouverture : le panneau affiche « L'application ne répond pas. Rechargez la page. » ; erreur interne : « L'application a rencontré une erreur. Rechargez la page. » ; le bouton « Fermer » reste utilisable dans les deux cas.
- RG-79 — Clic sur une ligne supprimée depuis l'affichage de la liste : RG-37, la liste est affichée avec son message, sans panneau.
- RG-80 — Fermeture par le bouton « Fermer », la touche Échap, un clic sur la liste estompée ou la page précédente du navigateur : même résultat.
- RG-80 — Touche Échap avec la boîte de dialogue du ratio ouverte : seule la boîte de dialogue se ferme (RG-42), le panneau reste ouvert ; un second Échap ferme le panneau.
- RG-80 — Touche Échap ou clic hors du panneau pendant un traitement de la boîte de dialogue (RG-49) : sans effet.
- RG-80 — Fermeture après l'enregistrement d'un ratio : la liste affiche les chiffres à jour (quantité, valeur actuelle, gain, performance), avec son tri et sa recherche, sans le message « Ratio de division enregistré. ».
- RG-80 — Après la fermeture, la sélection clavier est sur le nom de l'instrument de la ligne dans la liste ; si la ligne n'est plus affichée (ratio enregistré qui change son rang, recherche), elle est sur le nom à sa nouvelle place.
- RG-80 — Page précédente du navigateur après ouverture puis fermeture du panneau : la page qui précédait la liste, pas le panneau rouvert.
- RG-81 — Rechargement avec le panneau ouvert : la liste derrière garde son tri et sa recherche (RG-77), le panneau est rouvert sur la même ligne, le message d'une action précédente n'est plus affiché.
- RG-81 — Adresse du panneau ouverte depuis un favori ou un autre onglet : liste dans l'ordre par défaut, sans recherche, panneau ouvert.
- RG-81 — Adresse d'une ligne inexistante (identifiant inconnu ou supprimé) : RG-37.
- RG-81 — Lien « Lignes » du menu depuis la page de secours : liste dans l'ordre par défaut, sans recherche (RG-77).
- RG-82 — Panneau impossible à afficher : la page de secours a le même contenu, et « Fermer » ramène à la liste avec son tri et sa recherche.
- RG-82 — Boîte de dialogue du ratio depuis la page de secours : RG-43 inchangée.

### Chiffres clés

- RG-83 — Ligne soldée : quatre chiffres clés, sans « Dernier cours ».
- RG-83 — Ligne détenue sans cours : « Performance annualisée », « Rendement total », « Gain » et « Dernier cours » à « — » ; « Capital max engagé » affiché.
- RG-83 — Division d'actions sans ratio : « Performance annualisée », « Rendement total », « Gain » et « Capital max engagé » à « — » (RG-13, RG-59, RG-84) ; « Dernier cours » affiché s'il est connu.
- RG-83 — Mention « moins d'un an » (RG-19) sous la performance annualisée seulement, jamais sous le rendement total.
- RG-83 — Chiffres clés identiques à ceux de la ligne dans la liste : même gain, même performance annualisée, au centime et au centième de point.
- RG-84 — Une seule période, achats seuls : capital max engagé égal au total investi.
- RG-84 — Vente partielle : déduite du cumul de la période (achat de 1 000 €, vente partielle de 400 €, achat de 300 € : 1 000,00 €).
- RG-84 — Vente partielle rapportant plus que les achats de la période : le cumul devient négatif et continue ainsi ; un rachat dans la même période en part (achat de 1 000 €, vente partielle de 1 500 €, achat de 1 200 € : 1 000,00 €, cumul 1 000, -500, 700).
- RG-84 — Vente totale puis rachat : chaque période repart de zéro, on retient le plus haut niveau de toutes les périodes (achat de 1 000 €, dividende de 100 €, achat de 200 €, vente totale à 1 500 €, rachat à 1 250 € : 1 250,00 €).
- RG-84 — Dividende : sans effet, qu'il soit perçu pendant ou hors d'une période.
- RG-84 — Transfert entrant : compté comme un achat, à son montant (RG-07).
- RG-84 — Division d'actions avec ratio : sans effet sur le montant, prise en compte pour savoir quand la quantité détenue revient à zéro.
- RG-84 — Division d'actions sans ratio : « — », la fin des périodes n'étant pas connue (comme RG-89).
- RG-84 — Plusieurs achats ou transferts entrants le même jour : comptés ensemble, sur leur total du jour, avant les ventes de ce jour (achats de 600 € et 400 € puis vente partielle de 300 € le même jour : 1 000,00 €).
- RG-84 — Même jour : achats et transferts entrants comptés avant les ventes (comme RG-87) ; un achat de 1 000 € et sa vente totale à 1 200 € le même jour : 1 000,00 €.
- RG-84 — Vente supérieure à la quantité connue : elle termine la période ; un achat qui ne rend pas la quantité strictement positive n'ouvre pas de période et ne compte pas.
- RG-84 — Ligne sans période de détention (seulement des opérations sur titres) : « 0,00 € ».
- RG-84 — Montant sans signe ni couleur, 2 décimales, séparateur de milliers comme ailleurs.
- RG-85 — Total investi à 0,00 € : « — ».
- RG-85 — Gain à « — » : « — », la ligne « Total investi : <montant> » restant affichée.
- RG-85 — Gain nul : « 0,00 % », sans signe ni couleur (RG-62).
- RG-85 — Gain négatif : rendement négatif, en rouge (ex. -150,00 € sur 1 000,00 € : « -15,00 % »).
- RG-85 — Rachat après une vente : le total investi compte tous les achats et transferts entrants, de toutes les périodes.
- RG-85 — Arrondi au centième de point le plus proche, la moitié arrondie à l'écart de zéro (comme RG-12).
- RG-85 — « Total investi : <montant> » sans signe ni couleur, même valeur que la colonne « Total investi » de la liste (RG-23).
- RG-86 — Action cotée en euros : sous le chiffre, la date seule (« 01/12/2026 »).
- RG-86 — Action cotée dans une autre devise : « <cours en devise> <code devise> · <date> » (« 180,00 USD · 01/12/2026 »), le cours en devise avec 2 décimales.
- RG-86 — Cours en devise non conservé (cours récupéré avant la conservation de la devise) : la date seule.
- RG-86 — Aucun cours connu : « — », sans ligne en dessous.
- RG-86 — Cours antérieur au dernier flux : la date affichée est celle du cours, pas celle de la valeur actuelle (RG-11).

### Périodes de détention

- RG-87 — Une période commence à la date à laquelle la quantité détenue (RG-09) devient strictement positive et se termine à celle où elle redevient nulle ou négative.
- RG-87 — Transfert entrant : ouvre une période comme un achat.
- RG-87 — Achat complémentaire pendant une période, vente partielle : la période continue.
- RG-87 — Même jour : achats et transferts entrants comptés avant les ventes ; un achat et une vente totale le même jour forment une période d'un jour (« 12/03/2025 → 12/03/2025 », « moins d'un jour ») ; une vente totale suivie d'un rachat le même jour ne coupe pas la période.
- RG-87 — Vente supérieure à la quantité connue (achats antérieurs non importés) : la quantité devient négative, la période se termine ; un achat suivant ne rouvre une période que si la quantité redevient strictement positive.
- RG-87 — Ligne sans aucune période (seulement des dividendes ou des ventes) : le titre « Périodes de détention » et le texte « Aucune période de détention. ».
- RG-87 — Plusieurs périodes : par date de début croissante.
- RG-87 — Division d'actions avec ratio : prise en compte dans la quantité, sans couper la période.
- RG-87 — « aujourd'hui » : date du jour à Paris, même si la valeur actuelle est datée d'un autre jour.
- RG-88 — Durée = nombre de jours entre la date de début et la date de fin (ou aujourd'hui), convertie en mois au taux de 12 mois pour 365,25 jours, arrondie au mois le plus proche.
- RG-88 — Moins d'un mois après arrondi (15 jours ou moins) : « <n> jours », « 1 jour » au singulier, « moins d'un jour » pour 0 jour.
- RG-88 — 12 mois ou plus : « 1 an », « 2 ans », « 1 an et 1 mois », « 3 ans et 2 mois ».
- RG-88 — Durée totale : somme des jours de toutes les périodes, convertie de la même façon (pas la somme des durées arrondies).
- RG-89 — Division d'actions sans ratio : titre « Périodes de détention » sans durée totale, et le texte « Périodes de détention non calculables : saisissez le ratio de la division d'actions. ».

### Flux retenus et opérations importées

- RG-90 — Ordre par date croissante ; même date : achats et transferts entrants, puis ventes, puis dividendes ; « Valeur actuelle » toujours en dernier.
- RG-90 — Division d'actions : absente des flux retenus, présente dans les opérations importées.
- RG-90 — Ligne détenue sans valeur actuelle (aucun cours, ou division sans ratio) : dernière ligne « Valeur actuelle » sans date, montant « — ».
- RG-90 — Ligne soldée : pas de ligne « Valeur actuelle ».
- RG-90 — Valeur actuelle datée du dernier flux quand le cours est plus ancien (RG-11).
- RG-90 — Montant négatif précédé de « - », en rouge ; positif sans signe, en vert ; nul : « 0,00 € » sans couleur.
- RG-90 — Pas de ligne de total.
- RG-14 — Plus de ligne « Valeur actuelle » dans les opérations importées.
- RG-14 — Même date : ordre actuel de l'historique conservé.
- RG-25 — Montants colorés comme les flux retenus ; division d'actions sans montant, donc sans couleur.
- RG-28 — Ligne sans symbole : code ISIN seul, sans « · ».
- RG-28 — Division d'actions sans ratio : suffixe de RG-09 conservé, « Détenue · Quantité détenue : 5 (division à renseigner) ».
- RG-28 — Quantité négative : affichée à sa valeur, statut « Soldée » (RG-10).
- RG-38 — Ratio d'une division supprimée enregistré depuis le panneau : le panneau reste ouvert, à jour, avec le message.
- RG-47 — Ratio refusé : la boîte de dialogue reste ouverte au-dessus du panneau (RG-44).

## Choix par défaut

- RG-79 — Panneau ouvert par un clic sur le nom de l'instrument, seul lien de la ligne dans la liste (comme aujourd'hui).
- RG-79 — Panneau à droite, sur toute la hauteur de l'écran, et sur toute la largeur sur téléphone ; liste estompée derrière.
- RG-80 — Un clic hors du panneau le ferme (contrairement aux boîtes de dialogue, le panneau ne contient pas de saisie).
- RG-80 — La page précédente du navigateur ferme le panneau.
- RG-81 — Le panneau a sa propre adresse : rechargement et favori le rouvrent.
- RG-83 — Chiffres clés sur trois colonnes sur grand écran, deux sur tablette, une sur téléphone.
- RG-83 — Libellés existants conservés pour les mêmes chiffres : « Performance annualisée », « Gain », « Dernier cours » (la maquette dit « Rendement annualisé », « +/- value », « Cours retenu »), pour que le panneau et la liste des lignes parlent de la même chose avec les mêmes mots.
- RG-84 — « Capital max engagé » sans ligne en dessous ; « — » si une division d'actions n'a pas de ratio.
- RG-85 — Sous « Rendement total » : « Total investi : <montant> » (RG-23), le dénominateur du calcul, avec le libellé de la liste plutôt que « d'achats cumulés » de la maquette.
- RG-86 — Sous « Dernier cours » : cours en devise et date, sans heure ni symbole de recherche du cours.
- RG-87 — Périodes par ordre chronologique.
- RG-88 — Durées en mois arrondis, en jours sous un mois, en années et mois à partir de 12 mois.
- RG-89 — Division sans ratio : périodes non affichées plutôt que fausses.
- RG-90 — Montants des flux colorés (rouge négatif, vert positif), sans « + » ; pas de ligne de total (la somme des flux est le gain).
- RG-90 — Valeur actuelle absente : ligne « Valeur actuelle » conservée avec « — », pour expliquer la performance « — ».
- RG-14 — Colonne « Type » renommée « Opération » ; cours conservé dans la devise du fichier, avec 2 décimales.
- RG-28 — En-tête : « <code ISIN> · <symbole> », puis « <statut> · Quantité détenue : <quantité> ».

## Questions ouvertes

Aucune.

## Décisions

- 05/12/2026 — Comparaison au CW8 hors périmètre, objet d'un autre besoin (donneur d'ordre).
- 05/12/2026 — Découpage en deux lots : ce changement porte le lot 1, en lecture seule ; l'exclusion d'opérations fera l'objet d'un nouveau changement après sa recette (donneur d'ordre, Q1).
- 05/12/2026 — Capital max engagé : dividendes non déduits, cumul remis à zéro à chaque vente totale ; achat de 1 000 €, dividende de 100 €, achat de 200 €, vente totale à 1 500 €, rachat à 1 250 € : 1 250 € (donneur d'ordre, Q2).
- 05/12/2026 — Rendement total = gain ÷ total investi (donneur d'ordre, Q3).
- 05/12/2026 — Vente totale : celle qui ramène la quantité détenue (RG-09) à zéro ou moins, ce qui termine une période de détention (RG-87) ; division d'actions sans ratio : capital max engagé « — » (analyste).
- 05/12/2026 — « Total investi : <montant> » déplacé sous le rendement total, dont il est le dénominateur (analyste).
- 05/12/2026 — Capital max engagé : au sein d'une période, le cumul négatif après une vente partielle est conservé, sans plancher à zéro ; achat de 1 000 €, vente partielle de 1 500 €, achat de 1 200 € : 1 000 € (donneur d'ordre, Q4).
- 05/12/2026 — En-tête du panneau : le suffixe « (division à renseigner) » reste accolé à la quantité détenue (analyste, écart relevé par le développeur).
- 05/12/2026 — Capital max engagé : les achats et transferts entrants d'un même jour comptent sur leur total du jour, avant les ventes de ce jour (analyste, écart relevé par le développeur).
