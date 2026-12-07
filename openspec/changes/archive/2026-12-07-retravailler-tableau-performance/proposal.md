# Retravailler le tableau de la liste des lignes

**Statut : VALIDÉE le 06/12/2026**

## Why

Le tableau de la liste des lignes montre aujourd'hui des montants bruts (quantité, total investi, total perçu, valeur actuelle, gain) et la seule performance annualisée. Pour juger une ligne d'un coup d'œil, le donneur d'ordre veut y retrouver les repères du panneau (rendement total, durée de détention, écart avec le CW8), ouvrir le panneau d'un clic n'importe où sur la ligne et alléger la présentation (maquette du 06/12/2026, non versionnée).

## What Changes

- **Ouverture du panneau** : un clic n'importe où sur une ligne du tableau ouvre son panneau, comme un clic sur le nom de l'instrument aujourd'hui. Le clavier et les lecteurs d'écran passent toujours par le nom de l'instrument.
- **Colonnes du tableau**, dans cet ordre : « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée », « Écart avec le CW8 ».
  - « Instrument » : nom, puis « <code ISIN> · <symbole> » (comme l'en-tête du panneau, RG-28) et, s'il y a lieu, le nombre d'opérations exclues (RG-97). Le statut quitte cette sous-ligne.
  - « Statut » (nouvelle) : une pastille « <quantité> actions » pour une ligne détenue, « Soldée » pour une ligne soldée. Elle remplace la colonne « Quantité détenue ».
  - « Rendement total » (nouvelle dans la liste) : le chiffre du panneau (RG-85), sans la mention « Total investi : ».
  - « Durée de détention » (nouvelle) : la durée totale des périodes de détention du panneau (RG-87, RG-88), avec « <n> périodes » en dessous quand il y en a plusieurs.
  - « Écart avec le CW8 » (nouvelle) : l'écart en points du panneau (RG-103), « — » quand la comparaison n'est pas calculable.
  - La colonne « Total perçu » disparaît du tableau ; le total perçu de chaque ligne devient un chiffre clé du panneau, en sixième position, juste après « Capital max engagé » (réponse à Q1).
- **Présentation** : plus aucune bordure verticale dans le tableau, en particulier entre « Instrument » et les autres colonnes ; seules des séparations horizontales entre les lignes.
- **Tri** : toutes les colonnes restent triables (RG-69). « Statut » trie par quantité détenue, une ligne soldée comptant pour 0. L'ordre par défaut (RG-26) ne change pas.
- Inchangés : les calculs, l'ordre par défaut, la recherche (nom ou code ISIN), le nombre de lignes affichées, les six chiffres clés du portefeuille, l'adresse du panneau et sa fermeture.
- Hors périmètre : colonne de la performance CW8 elle-même (seul l'écart est affiché), recherche par symbole, export du tableau, choix des colonnes affichées.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : colonnes de la liste (RG-08 modifiée), sous-ligne de l'instrument (RG-97 modifiée), chiffre clé « Total perçu » dans le panneau (RG-83 modifiée, scénarios de RG-93 et RG-94 précisés), rendement total sans mention dans la liste (RG-85 modifiée) ; nouvelles règles colonne « Statut » (RG-109), tri par statut (RG-110), colonne « Durée de détention » (RG-111), colonne « Écart avec le CW8 » (RG-112), ouverture du panneau par un clic sur la ligne (RG-113).
- `05-presentation` : séparations du tableau de la liste des lignes (RG-114, nouvelle).

## Impact

- **Calculs** : aucun nouveau chiffre ; la liste reprend des chiffres déjà calculés pour le panneau (rendement total, périodes de détention, comparaison au CW8). Ils doivent désormais l'être pour toutes les lignes à chaque affichage de la liste.
- **Performance** : la comparaison au CW8 (un calcul de taux par ligne en plus) et les périodes de détention sont calculées pour chaque ligne. L'historique du CW8 est déjà chargé une fois pour le chiffre clé du portefeuille ; à quelques dizaines de lignes, le surcoût est faible. Risque faible, pas de lead tech nécessaire à mon sens.
- **Schéma de données** : aucun changement, aucune migration.
- **Tri et adresse** : les colonnes triables changent (« Quantité détenue » et « Total perçu » disparaissent, quatre colonnes apparaissent) ; une adresse ou un favori trié par une colonne disparue retombe sur l'ordre par défaut (comportement existant de RG-77).
- **Interface** : gabarit de la liste, feuille de style (bordure de la colonne figée), comportement du navigateur pour le clic sur la ligne (tri et recherche faits dans le navigateur à mettre à jour pour les nouvelles colonnes). Le panneau gagne une tuile « Total perçu » (sept tuiles pour une ligne détenue, six pour une ligne soldée).
- **Tests** : tests fonctionnels de la liste et du tri à adapter ; `composer test:navigateur` requis (clic sur la ligne, ouverture du panneau).
- **Specs existantes** : les scénarios de RG-93 et RG-94 lisent désormais le total perçu dans le chiffre clé « Total perçu » du panneau. RG-76 n'est pas concernée (chiffres clés du portefeuille inchangés).

## Cas limites

- RG-08 — Ligne sans symbole : sous le nom, le code ISIN seul, sans « · ».
- RG-08 — Recherche active : les nouvelles colonnes sont filtrées et triées avec la ligne, sans changement de RG-73 à RG-75.
- RG-08 — Liste vide : message « Aucune ligne. Importez un export de votre courtier. » inchangé, sans tableau.
- RG-109 — Ligne détenue de 9 000 actions : pastille « 9 000 actions ».
- RG-109 — Quantité 1 : « 1 action » ; quantité décimale (ratio 0,5 sur 3 actions) : « 1,5 action » ; à partir de 2 : « actions » (« 2,5 actions »).
- RG-109 — Ligne détenue avec division sans ratio : « 5 actions » suivie de « (division à renseigner) », quantité calculée sans la division (RG-09).
- RG-109 — Ligne soldée avec division sans ratio (quantité nulle ou négative une fois la division ignorée) : « Soldée » suivie de « (division à renseigner) ».
- RG-109 — Ligne soldée : pastille « Soldée », sans quantité.
- RG-109 — Opération exclue qui solde la ligne ou la rend détenue : la pastille suit le statut recalculé (RG-95).
- RG-110 — Premier clic sur « Statut » : lignes détenues de la plus grande quantité à la plus petite, puis lignes soldées par nom ; second clic : lignes soldées d'abord (par nom), puis lignes détenues de la plus petite quantité à la plus grande.
- RG-110 — Ligne détenue avec division sans ratio : triée sur la quantité affichée (division ignorée).
- RG-110 — Deux lignes détenues de même quantité, ou deux lignes soldées : départagées par nom puis code ISIN (RG-70).
- RG-111 — Une seule période : durée seule, sans sous-ligne ; deux périodes ou plus : « <n> périodes » en dessous (« 2 périodes »).
- RG-111 — Durée totale = somme des jours des périodes convertie selon RG-88, identique au titre « Périodes de détention (<durée> au total) » du panneau.
- RG-111 — Ligne détenue : la période en cours compte jusqu'à aujourd'hui (heure de Paris), la durée change d'un jour à l'autre.
- RG-111 — Durées courtes : « moins d'un jour » (0 jour), « 1 jour », « 12 jours » ; « 1 an », « 3 ans et 2 mois » (RG-88).
- RG-111 — Ligne sans période de détention (seulement des dividendes ou des ventes, ou toutes ses opérations exclues) : case vide.
- RG-111 — Division d'actions sans ratio : « — », sans nombre de périodes.
- RG-111 — Opérations exclues : périodes recalculées sans elles (RG-95).
- RG-111 — Tri : suit la durée affichée, « 12 jours » avant « 1 mois » en ordre croissant ; deux lignes à « 8 mois » (240 et 245 jours) sont à égalité et départagées par nom (RG-70) ; « — » puis cases vides en fin de liste.
- RG-112 — Écart positif : « +30,3 pts » en vert ; négatif : « -106,0 pts » en rouge ; nul une fois arrondi : « 0,0 pts » sans signe ni couleur (RG-103).
- RG-112 — Comparaison non calculable (performance « — », cours du CW8 manquant, calcul sans solution, RG-104) : « — » sans couleur, sans mention « Cours du CW8 inconnu au <date> » dans la liste.
- RG-112 — Même valeur que l'écart du panneau de la ligne.
- RG-112 — Ligne soldée : écart calculé (RG-102 à la date du dernier flux retenu).
- RG-112 — Tri : suit l'écart arrondi à 1 décimale ; « — » en fin de liste dans les deux sens (RG-70).
- RG-85 — Rendement total dans la liste : pourcentage signé et coloré seul, sans « Total investi : <montant> » ; « — » quand le gain est « — » ou le total investi nul ; même valeur que dans le panneau.
- RG-85 — Tri par « Rendement total » : sur la valeur arrondie à 2 décimales ; « — » en fin de liste.
- RG-83 — Ligne détenue : sept chiffres clés, « Total perçu » en sixième position, « Dernier cours » en septième.
- RG-83 — Ligne soldée : six chiffres clés, « Total perçu » en dernier.
- RG-83 — « Total perçu » en euros avec 2 décimales, sans signe ni couleur ; « 0,00 € » sans vente ni dividende.
- RG-83 — « Total perçu » affiché même quand le gain est « — » (ligne détenue sans cours, division d'actions sans ratio).
- RG-83 — Opération exclue : « Total perçu » recalculé sans elle (RG-95), égal à la contribution de la ligne au chiffre clé « Total perçu » du portefeuille (RG-27).
- RG-83 — Page de secours (RG-82) : mêmes chiffres clés, dans le même ordre.
- RG-97 — Ligne avec opération exclue : « FR0000120578 · SAN:xpar · 1 opération exclue » ; sans symbole : « FR0000120578 · 1 opération exclue ».
- RG-113 — Clic sur une case chiffrée, sur la pastille, sur la sous-ligne de l'instrument ou sur l'espace vide d'une case : ouvre le panneau de cette ligne.
- RG-113 — Ctrl + clic, Cmd + clic ou clic du milieu ailleurs que sur le nom : même effet que sur le nom (adresse du panneau dans un nouvel onglet).
- RG-113 — Sélection de texte à la souris dans la ligne (copier un code ISIN) : n'ouvre pas le panneau.
- RG-113 — Clavier : un seul arrêt de tabulation par ligne, le nom de l'instrument ; la ligne elle-même n'est pas atteinte par Tab.
- RG-113 — Lecteur d'écran : la ligne est annoncée comme aujourd'hui, le nom de l'instrument comme un lien.
- RG-113 — Fermeture après un clic ailleurs que sur le nom : sélection clavier sur le nom de l'instrument (RG-80).
- RG-113 — Panneau indisponible (RG-82) : un clic sur la ligne ouvre la page de secours comme le nom ; sans JavaScript, seul le nom l'ouvre.
- RG-113 — Clic sur un en-tête de colonne : trie (RG-69), n'ouvre aucun panneau.
- RG-113 — Historique du navigateur : même adresse et même retour qu'un clic sur le nom (RG-80, RG-81).
- RG-114 — Écran de 360 pixels : la colonne « Instrument » reste figée pendant le défilement (RG-67), sans bordure verticale ; les cases qui passent dessous sont masquées par son fond.
- RG-114 — Thèmes clair et sombre : séparations horizontales visibles dans les deux.
- RG-77 — Adresse ou favori trié par « Quantité détenue » ou « Total perçu » : tri ignoré, ordre par défaut, sans message.

## Choix par défaut

- RG-08 — Libellés existants conservés plutôt que ceux de la maquette, pour que liste et panneau parlent de la même chose avec les mêmes mots : « Total investi » (maquette « Investi »), « Gain » (« +/- value »), « Performance annualisée » (« Rendement annualisé »), « Durée de détention » (« Durée »), « Écart avec le CW8 » (« vs CW8 »).
- RG-08 — Ordre des colonnes de la maquette ; colonnes chiffrées alignées à droite, « Statut » à gauche ; en-têtes sur deux lignes si besoin, chiffres jamais coupés.
- RG-109 — « Soldée » (statut de RG-10) au lieu de « Clôturée », et « actions » (vocabulaire des specs) au lieu de « titres ».
- RG-109 — Pastille de couleur distincte selon le statut (bleue détenue, grise soldée, comme la maquette), contraste conforme à RG-68 dans les deux thèmes.
- RG-110 — Tri par « Statut » sur la quantité détenue, une ligne soldée comptant pour 0 : le premier clic met les lignes détenues en tête, comme l'indique la maquette.
- RG-26 — Ordre par défaut inchangé et sans flèche sur « Statut » : la flèche de la maquette n'apparaît que pendant un tri par cette colonne (RG-72).
- RG-11 — Valeur actuelle d'une ligne soldée : case vide (règle actuelle), et non « — » comme dans la maquette, « — » restant réservé à une valeur non calculable.
- RG-111 — Ligne sans période de détention : case vide ; division sans ratio : « — ».
- RG-111 — « <n> périodes » en sous-ligne grisée, seulement à partir de 2 périodes.
- RG-112 — Comparaison non calculable : « — » seul dans la liste, le détail (« Cours du CW8 inconnu au <date> ») restant dans le panneau et le chiffre clé du portefeuille.
- RG-83 — Grille des chiffres clés du panneau inchangée : trois colonnes sur grand écran, deux sur tablette, une sur téléphone ; pour une ligne détenue, « Dernier cours » seul sur la troisième rangée.
- RG-83 — « Total perçu » sans sous-ligne.
- RG-62 — Performance annualisée en italique comme la maquette ; nom de l'instrument en gras, sous-ligne plus petite et grisée.
- RG-113 — Survol : toute la ligne est mise en évidence et le pointeur indique un lien.
- RG-73 — Recherche inchangée : nom ou code ISIN, le symbole affiché n'est pas cherché.

## Questions ouvertes

Aucune.

## Décisions

- 06/12/2026 — Colonnes de la liste, ouverture du panneau par un clic sur la ligne et suppression de la bordure de l'instrument (donneur d'ordre, besoin).
- 06/12/2026 — Libellés de la maquette remplacés par ceux des specs existantes ; « Soldée » et « actions » conservés (analyste).
- 06/12/2026 — Total perçu retiré du tableau et affiché dans le panneau comme chiffre clé « Total perçu », en sixième position, juste après « Capital max engagé » (donneur d'ordre, Q1).
- 06/12/2026 — Proposition validée, choix par défaut compris (donneur d'ordre).
