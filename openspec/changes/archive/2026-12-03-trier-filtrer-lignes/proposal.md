# Trier et filtrer la liste des lignes

**Statut : VALIDÉE le 03/12/2026**

## Why

La liste des lignes a un ordre fixe (RG-26) : pour retrouver une ligne ou comparer les lignes sur un critère (gain, valeur actuelle, total investi), le donneur d'ordre doit parcourir tout le tableau. Il demande un tri par colonne et une recherche par nom d'instrument ou code ISIN, prévus après la refonte de la liste (`rendre-accueil-lisible`, archivé).

## What Changes

- Chacune des sept colonnes de la liste des lignes peut trier le tableau, dans un sens puis dans l'autre ; un bouton rétablit l'ordre par défaut (RG-26).
- Un champ de recherche n'affiche que les lignes dont le nom ou le code ISIN contient le texte saisi, avec le nombre de lignes affichées, un message quand aucune ne correspond et un bouton pour effacer la recherche.
- Les cinq chiffres clés, la date des derniers cours et la mention « Cours du » portent toujours sur tout le portefeuille, quel que soit le filtre.
- Tri et filtre sont conservés au rechargement, au retour par « Précédent » et après une importation ou une actualisation des cours ; le lien « Lignes » du menu rouvre la liste dans son ordre par défaut, sans filtre.

### Hors périmètre

- Filtre par statut (détenues ou soldées seulement), par plage de valeurs ou par date.
- Tri ou filtre de l'historique d'une ligne et de la liste des imports.
- Mémorisation du tri ou du filtre d'une visite à l'autre.
- Chiffres clés recalculés sur les lignes filtrées : écarté par le donneur d'ordre.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : RG-26 modifiée (elle devient l'ordre par défaut) ; RG-69 à RG-78 ajoutées.

## Impact

- Liste des lignes uniquement. Aucun chiffre ni calcul modifié, aucune donnée enregistrée touchée, aucune dépendance externe.
- Le tri et le filtre fonctionnent aussi sans JavaScript, la page étant alors rechargée.
- Affichage sur téléphone (RG-67), thème sombre et contraste (RG-68) : règles existantes, qui s'appliquent au champ de recherche, aux en-têtes triables et aux nouveaux messages.

## Cas limites

- RG-69 — Premier tri sur « Instrument » : ordre alphabétique ; sur une colonne chiffrée : du plus grand au plus petit. Nouveau clic sur la même colonne : sens inverse. Clic sur une autre colonne : son premier sens.
- RG-69 — Tri par colonne : lignes détenues et soldées mêlées (ex. tri par « Gain » : Sanofi, soldée à +397,30 €, avant LVMH, détenue à -506,50 €).
- RG-69 — « Instrument » : ordre alphabétique sans distinction de casse ni d'accents (« éco » entre « Danone » et « Faurecia »), comme RG-26.
- RG-69 — « Quantité détenue » : « 5 (division à renseigner) » trié comme 5 ; quantité négative (ventes supérieures aux achats connus) triée à sa valeur ; lignes soldées à 0 départagées par nom.
- RG-69 — « Total perçu » à « 0,00 € » : trié comme zéro, pas comme une valeur absente.
- RG-69 — Gains et performances négatifs : triés à leur valeur, sous zéro.
- RG-69 — La mention « moins d'un an » et la mention « Cours du » n'influent pas sur le tri.
- RG-69 — Une seule ligne : en-têtes triables quand même, sans effet visible.
- RG-70 — « — » toujours après les valeurs, dans les deux sens ; les cases vides (valeur actuelle d'une ligne soldée) après les « — », dans les deux sens.
- RG-70 — Valeurs égales une fois arrondies comme affichées (centime, 0,01 %) : départagées par nom, puis par code ISIN, toujours dans l'ordre alphabétique, quel que soit le sens.
- RG-70 — Plusieurs « — », ou plusieurs cases vides : départagés par nom, puis par code ISIN.
- RG-70 — Deux lignes de même nom : départagées par code ISIN, en tri par « Instrument » comme en cas d'égalité.
- RG-71 — « Rétablir l'ordre par défaut » absent tant qu'aucun tri par colonne n'est choisi ; il disparaît après usage.
- RG-71 — Rétablir l'ordre par défaut conserve le filtre.
- RG-71 — Après « Rétablir l'ordre par défaut », au clavier comme à la souris, la sélection clavier est sur l'en-tête « Instrument », qui n'est pas signalé comme trié ; un lecteur d'écran l'annonce. Sans JavaScript, la page est rechargée et la sélection repart du haut de la page.
- RG-71 — Recherche sans résultat (tableau remplacé, RG-75) au moment du clic : la sélection clavier passe sur le champ « Rechercher une ligne ».
- RG-72 — Ordre par défaut : aucun en-tête signalé comme trié.
- RG-72 — Chaque en-tête triable est atteint avec la touche Tab et trié avec Entrée ou Espace ; après le tri, la sélection clavier reste sur l'en-tête.
- RG-72 — Un lecteur d'écran annonce le nom de la colonne triée et le sens (croissant ou décroissant).
- RG-73 — Correspondance sans distinction de casse ni d'accents : « moet », « MOËT » et « Moët » trouvent « LVMH Moët Hennessy Louis Vuitton SE ».
- RG-73 — Partie d'un mot : « vuit » trouve LVMH ; « FR0000 » trouve toutes les lignes dont le code ISIN contient « FR0000 ».
- RG-73 — Plusieurs mots : chacun doit figurer dans le nom ou le code ISIN, dans n'importe quel ordre (« vuitton lvmh » et « sanofi FR00 » trouvent leur ligne ; « sanofi lvmh » ne trouve rien).
- RG-73 — Code ISIN saisi avec espaces (« FR00 0012 0578 ») : chaque morceau est cherché, la ligne est trouvée.
- RG-73 — Espaces au début, à la fin, ou répétés entre les mots : ignorés.
- RG-73 — Champ vide ou ne contenant que des espaces : aucun filtre, toutes les lignes affichées, pas de nombre de lignes.
- RG-73 — Ponctuation prise telle quelle : « corp » et « corp. » trouvent « NVIDIA Corp. » ; pour une ligne fictive « L'Oréal », « loreal » ne la trouve pas, « l'oreal » si.
- RG-73 — Caractères « % », « _ », « * », « ? » : cherchés tels quels, sans rôle de joker.
- RG-73 — Champ vide : texte d'exemple « Nom ou code ISIN ».
- RG-73 — Saisie limitée à 100 caractères ; au-delà, le champ n'accepte plus de caractère.
- RG-73 — Filtre appliqué dès la saisie ; la touche Entrée dans le champ donne le même résultat, et c'est le seul moyen sans JavaScript.
- RG-73 — Le statut « Détenue » ou « Soldée » n'est pas cherché : « soldée » ne trouve que les lignes dont le nom contient ce mot.
- RG-73 — Tri par colonne actif : les lignes filtrées restent dans cet ordre ; un tri choisi pendant un filtre conserve le filtre.
- RG-74 — « 1 ligne sur 4 » au singulier, « 2 lignes sur 4 » au pluriel ; toutes les lignes trouvées : « 4 lignes sur 4 ».
- RG-74 — Le nombre est mis à jour à chaque saisie et annoncé par un lecteur d'écran.
- RG-75 — Aucune ligne trouvée : le tableau, en-têtes compris, est remplacé par le message ; les chiffres clés et la date sous le titre restent affichés ; pas de nombre de lignes.
- RG-75 — Le message ne remplace jamais « Aucune ligne. Importez un export de votre courtier. » (RG-08) : sans ligne, ni champ de recherche, ni tri.
- RG-75 — Touche Échap dans le champ : même effet que « Effacer la recherche » ; le tri par colonne est conservé.
- RG-75 — Champ vidé à la main : même résultat qu'« Effacer la recherche ».
- RG-76 — Filtre ne gardant qu'une ligne soldée : « Valeur actuelle », « Gain total » et « Performance annualisée » des chiffres clés restent ceux de tout le portefeuille.
- RG-76 — Filtre excluant toutes les lignes détenues : « Derniers cours : <date> » reste affiché, calculé sur toutes les lignes détenues.
- RG-76 — Filtre excluant la ligne au cours le plus récent : la date sous le titre ne change pas, et « Cours du <date> » reste affiché sur les mêmes lignes.
- RG-76 — Filtre sur une ligne au gain « — » ou hors d'elle : « Gain total » à « — » dans les deux cas.
- RG-77 — Rechargement de la page : tri, sens et filtre conservés.
- RG-77 — Clic sur une ligne puis « Précédent » du navigateur : tri, sens et filtre conservés.
- RG-77 — Après « Importer » (boîte de dialogue ou page de secours) et « Actualiser les cours » : tri, sens et filtre conservés, avec le message de l'action ; les nouvelles lignes ne correspondant pas au filtre ne sont pas affichées, le nombre de lignes l'indique.
- RG-77 — Lien « Lignes » du menu, depuis n'importe quelle page : ordre par défaut, sans filtre.
- RG-77 — Retour à la liste après « Cette ligne n'existe plus. Consultez la liste des lignes. » (RG-37) : ordre par défaut, sans filtre.
- RG-77 — Tri ou filtre inconnu ou invalide dans l'adresse de la page (colonne inexistante, sens inconnu, recherche de plus de 100 caractères) : ignoré, ordre par défaut ou recherche coupée à 100 caractères, sans message.
- RG-78 — Message de succès, avertissements « Cours indisponible pour … » et compte rendu d'un import, y compris l'avertissement sur les opérations ignorées (RG-34) : tous restent affichés pendant la recherche et les tris, à l'identique.
- RG-78 — Chaque frappe, tri, effacement ou rétablissement ne fait ni réapparaître, ni dupliquer, ni annoncer de nouveau le message.
- RG-78 — Recherche sans résultat : le message de l'action reste affiché au-dessus de « Aucune ligne ne correspond à votre recherche. »
- RG-78 — Rechargement de la page, lien « Lignes » du menu, ouverture d'une ligne puis « Précédent » : le message n'est plus affiché ; tri et filtre suivent RG-77.
- RG-78 — Sans JavaScript, chaque recherche ou tri recharge la page : le message n'est plus affiché.
- RG-78 — Message « Cette ligne n'existe plus. Consultez la liste des lignes. » (RG-37) : même comportement que le message d'une action.
- RG-67 — À 360 pixels : le champ de recherche, le bouton « Effacer la recherche », le nombre de lignes et « Rétablir l'ordre par défaut » tiennent dans la largeur ; la page ne défile pas horizontalement ; les en-têtes triables défilent avec le tableau, le nom de l'instrument restant visible.
- RG-68 — Thème sombre et clair : champ, texte d'exemple du champ, indicateur de sens du tri, nombre de lignes et message d'absence de résultat lisibles à 4,5 pour 1.
- RG-61 — Chiffres clés inchangés par le tri.

## Choix par défaut

- RG-69 — Les sept colonnes sont triables, « Instrument » selon le nom.
- RG-69 — Premier clic : « Instrument » de A à Z, colonnes chiffrées du plus grand au plus petit ; deuxième clic : sens inverse.
- RG-70 — « — » puis cases vides toujours en fin de liste, quel que soit le sens ; égalités départagées par nom puis code ISIN.
- RG-71 — Retour à l'ordre par défaut par un bouton, visible seulement pendant un tri par colonne, plutôt que par un troisième clic.
- RG-72 — Sens du tri signalé par une flèche dans l'en-tête trié ; aucun en-tête signalé dans l'ordre par défaut.
- RG-73 — Un seul champ au-dessus du tableau, sous les chiffres clés ; filtre dès la saisie ; chaque mot cherché séparément dans le nom ou le code ISIN.
- RG-73 — Recherche limitée à 100 caractères.
- RG-73 — Statut non cherché, ponctuation non ignorée.
- RG-74 — Nombre de lignes affichées visible seulement pendant un filtre.
- RG-75 — Bouton « Effacer la recherche » visible dès que le champ contient du texte ; la touche Échap dans le champ a le même effet ; le tri est conservé.
- RG-76 — Date des derniers cours et mention « Cours du » sur tout le portefeuille, comme les chiffres clés.
- RG-77 — Tri et filtre conservés au rechargement, au retour par « Précédent » et après une action de la liste ; remis à zéro par le lien « Lignes » du menu.
- RG-77 — Tri et filtre disponibles sans JavaScript, par rechargement de la page.
- RG-71 — Après « Rétablir l'ordre par défaut », sélection clavier sur l'en-tête « Instrument » (sur le champ de recherche si le tableau est masqué).
- RG-78 — Le message d'une action reste affiché pendant la recherche et les tris, jusqu'au rechargement ou à la sortie de la page.

## Questions ouvertes

Aucune.

## Décisions

- 03/12/2026 — les cinq chiffres clés ne suivent pas le filtre : ils portent toujours sur tout le portefeuille (donneur d'ordre).
- 03/12/2026 — pendant un tri par colonne, lignes détenues et soldées mêlées ; l'ordre par défaut garde les détenues en tête (donneur d'ordre).
- 03/12/2026 — message d'une action conservé pendant la recherche et les tris, effacé au rechargement ou en quittant la liste (RG-78, analyste, écart E1 du contrôle).
- 03/12/2026 — sélection clavier sur l'en-tête « Instrument » après « Rétablir l'ordre par défaut » (RG-71, analyste, remarque C2 du contrôle).
