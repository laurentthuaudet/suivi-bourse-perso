# Afficher la frise des opérations d'une ligne

**Statut : VALIDÉE le 09/12/2026**

## Why

Le panneau d'une ligne donne sa performance et sa comparaison au CW8 en chiffres (RG-83, RG-102), et ses opérations en tableaux (RG-14, RG-90), mais rien ne montre d'un coup d'œil quand l'argent a été engagé ou retiré, ni comment le même argent aurait évolué placé en CW8. Le donneur d'ordre demande « une frise des opérations sur la période avec une comparaison avec le benchmark cw8 » ; il a retenu la piste B lors de l'exploration du 09/12/2026.

## What Changes

- Nouvelle section « Frise des opérations » dans le panneau d'une ligne, juste sous les chiffres clés, avant les périodes de détention (RG-166) :
  - un axe du temps, avec les périodes de détention (RG-87) en bandes grises (RG-166) ;
  - un point par opération non exclue : orange pour un achat ou un transfert entrant, vert pour une vente, vert et plus petit pour un dividende, gris pour une division d'actions (RG-167), avec une infobulle décrivant l'opération (RG-168) ;
  - l'argent net engagé en escalier pointillé : achats et transferts entrants moins ventes et dividendes (RG-169) ;
  - la valeur quotidienne du placement CW8 à flux identiques en courbe pleine (RG-170), non tracée seulement si un flux n'a pas de cours du CW8 (RG-171) ;
  - la valeur actuelle de la ligne en point final, à comparer au bout de la courbe CW8 (RG-172) ;
  - une infobulle sur les courbes, donnant pour un jour l'argent net engagé et la valeur du placement CW8 (RG-173) ;
  - une légende sous la frise (RG-176).
- Une ligne sans flux retenu affiche un message à la place de la frise (RG-174). Sans JavaScript, ou si le dessin échoue, un message remplace la frise ; le reste du panneau est inchangé (RG-175).
- Aucun calcul existant ne change ; aucune donnée nouvelle n'est conservée. La frise de tout le portefeuille reste hors périmètre (changement séparé, noté dans `suivi.md`).
- À noter : l'argent net engagé (RG-169), défini par le donneur d'ordre, compte les dividendes et ne repart pas de zéro après une vente totale ; son plus haut niveau peut donc différer du chiffre clé « Capital max engagé » (RG-84) affiché juste au-dessus. Les deux notions gardent des noms distincts.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : ajout de RG-166 (section et axe de la frise), RG-167 (points des opérations), RG-168 (infobulle d'un point d'opération), RG-169 (argent net engagé), RG-170 (placement CW8 sur la frise), RG-171 (placement CW8 non tracé), RG-172 (valeur actuelle sur la frise), RG-173 (infobulle des courbes), RG-174 (frise sans flux retenu), RG-175 (frise indisponible), RG-176 (légende de la frise). Aucune règle existante n'est modifiée.

## Impact

- **Schéma** : aucun changement, aucune migration.
- **Données** : rien n'est stocké ni modifié. La frise lit les opérations de la ligne, ses exclusions et ratios, son dernier cours et l'historique du CW8 déjà conservé (RG-106).
- **Dépendance** : Chart.js, déjà intégré pour le camembert (RG-115). Aucune nouvelle source externe, aucune demande supplémentaire à Yahoo. Aucune dépendance nouvelle : l'axe du temps n'utilise pas de module de dates (voir `design.md`).
- **Performance** : à chaque ouverture du panneau, la valeur du placement CW8 est calculée pour chaque jour coté entre le premier flux et la fin de la frise, jusqu'à environ 4 500 jours pour une ligne entrée en 2009, et transmise avec le panneau. Mesuré par le lead tech (`design.md`) : quelques millisecondes de calcul, environ 40 Ko transmis pour 4 500 jours.
- **Code** : panneau d'une ligne (gabarit, données de la frise), nouveau contrôleur Stimulus chargeant Chart.js à la demande, styles des deux thèmes, tests fonctionnels et tests navigateur ciblés du panneau.

## Cas limites

- RG-166 — ligne détenue : l'axe va du plus ancien point d'opération à aujourd'hui, même si la valeur actuelle est datée d'avant.
- RG-166 — ligne soldée : l'axe s'arrête au plus récent point d'opération (vente totale ou dividende perçu après).
- RG-166 — ligne soldée puis rachetée : deux bandes, la seconde jusqu'à aujourd'hui.
- RG-166 — un seul flux, ligne détenue achetée aujourd'hui : l'axe couvre 30 jours, finissant aujourd'hui.
- RG-166 — axe de moins de 30 jours (achat le 01/03/2026, vente le 13/03/2026) : l'axe est étendu à 30 jours en reculant son début.
- RG-166 — période de détention d'un seul jour (achat et vente totale le même jour) : bande visible, d'au moins 2 pixels de large.
- RG-166 — division d'actions sans ratio (RG-89) : aucune bande, pas de « Période de détention » dans la légende ; le reste de la frise est tracé.
- RG-166 — division sans ratio exclue (RG-95) : les bandes sont tracées.
- RG-166 — axe de plus de deux ans : graduations par année ; de deux ans au plus : par mois.
- RG-166 — plus ancien point d'opération une division non exclue antérieure à tout flux retenu (achats exclus) : l'axe commence à la division.
- RG-167 — opération exclue, de tout type, division comprise : aucun point.
- RG-167 — transfert entrant : point orange, comme un achat.
- RG-167 — division d'actions renseignée ou non : point gris dans les deux cas.
- RG-167 — achat et dividende le même jour : deux points superposés à cette date, une seule infobulle listant les deux.
- RG-167 — réintégration ou exclusion d'une opération depuis le panneau : la frise du panneau à jour reflète le changement.
- RG-167 — ratio de division enregistré : la frise du panneau à jour reflète les nouvelles périodes et la nouvelle valeur actuelle.
- RG-168 — vente de 30 actions pour 2 696,50 € : « Vente de 30 actions : 2 696,50 € ».
- RG-168 — achat d'une action pour 700,00 € : « Achat de 1 action : -700,00 € ».
- RG-168 — quantité décimale 1,5 : « de 1,5 action » ; 2,5 : « de 2,5 actions ».
- RG-168 — transfert entrant de 30 actions pour 2 400,00 € : « Transfert entrant de 30 actions : -2 400,00 € ».
- RG-168 — dividende de 100,80 € : « Dividende : 100,80 € ».
- RG-168 — division : « Division d'actions (ratio 10) » ou « Division d'actions (ratio à renseigner) ».
- RG-168 — achat antérieur à une division de ratio 10 : quantité de l'export, non multipliée.
- RG-168 — deux opérations le même jour, dont une exclue : l'infobulle ne liste que l'opération non exclue.
- RG-168 — deux opérations non exclues le même jour : une ligne chacune, dans l'ordre des opérations importées.
- RG-168 — écran tactile : l'infobulle s'ouvre au toucher et disparaît au toucher d'un autre endroit.
- RG-169 — achat de -1 000,00 €, dividende de 100,00 €, achat de 200,00 € : 1 000,00 €, puis 900,00 €, puis 1 100,00 €.
- RG-169 — achat de -1 000,00 € puis vente totale de 1 500,00 € : -500,00 € après la vente, tracé sous zéro jusqu'à la fin de l'axe.
- RG-169 — vente totale puis rachat : l'escalier ne repart pas de zéro au rachat.
- RG-169 — deux flux le même jour : une seule marche, du total des deux.
- RG-169 — division d'actions : aucune marche.
- RG-169 — opération exclue : aucune marche.
- RG-169 — ligne n'ayant que des dividendes retenus (achats exclus) : escalier négatif dès le premier dividende.
- RG-170 — flux un samedi : il achète ou vend au cours du vendredi ; la marche de la courbe est au samedi.
- RG-170 — jour non coté au milieu de l'historique conservé : valeur au cours du dernier jour coté avant.
- RG-170 — ligne détenue valorisée : la courbe s'arrête à la date de la valeur actuelle, même si l'axe va jusqu'à aujourd'hui.
- RG-170 — valeur actuelle datée après le plus récent cours du CW8 conservé : la courbe va jusqu'à cette date, au dernier cours conservé.
- RG-170 — ligne soldée : la courbe s'arrête au dernier flux retenu (date de valorisation de RG-102).
- RG-170 — ligne soldée plus rentable que le CW8 (achat de -1 000,00 € à 100,00 €, vente de 1 500,00 € à 110,00 €) : la courbe finit à -400,00 €, sous zéro.
- RG-170 — ligne détenue sans aucun cours (performance « — ») : courbe tracée jusqu'au plus récent cours du CW8 conservé, ou jusqu'au dernier flux retenu s'il est plus récent.
- RG-170 — ligne avec une division sans ratio (performance « — ») : courbe tracée comme pour une ligne sans valeur actuelle.
- RG-170 — flux tous du même signe ou calcul sans solution (RG-13) : courbe tracée.
- RG-171 — flux antérieur au plus ancien cours du CW8 conservé : pas de courbe, message avec la date de ce flux ; escalier, points, bandes et valeur actuelle tracés ; pas de « CW8 à flux identiques » dans la légende.
- RG-171 — aucun cours du CW8 conservé (cours jamais actualisés) : message avec la date du premier flux retenu.
- RG-171 — le seul flux sans cours est exclu : courbe tracée, pas de message.
- RG-172 — ligne détenue valorisée : point « Valeur actuelle » à la date de RG-11 ; infobulle avec la valeur du placement CW8 à cette date.
- RG-172 — courbe non tracée (RG-171) : l'infobulle du point « Valeur actuelle » n'a pas de ligne « CW8 à flux identiques ».
- RG-172 — ligne détenue sans valeur actuelle (aucun cours, division sans ratio) : pas de point, pas de « Valeur actuelle » dans la légende.
- RG-172 — ligne soldée : pas de point.
- RG-172 — valeur actuelle datée du jour d'un achat (cours antérieur au dernier achat, RG-11) : le point et le point d'opération sont à la même date, chacun avec son infobulle.
- RG-173 — survol d'un jour antérieur au premier flux (axe étendu à 30 jours) : pas d'infobulle.
- RG-173 — survol d'un jour après la fin de la courbe CW8 (ligne détenue, entre la valeur actuelle et aujourd'hui) : seule la ligne « Argent net engagé » est affichée.
- RG-173 — survol d'un jour non coté : valeur du placement CW8 au dernier cours coté avant.
- RG-173 — courbe non tracée (RG-171) : seule la ligne « Argent net engagé » est affichée.
- RG-173 — survol de la rangée des points d'opérations hors d'un point : infobulle des courbes pour le jour sous le pointeur.
- RG-170 — jours entre deux cotations : la courbe reste au niveau du dernier jour coté, puis change de niveau au jour coté suivant ou au jour d'un flux non coté.
- RG-171 — performance de la ligne « — » (ligne détenue jamais valorisée) et flux antérieur à l'historique du CW8 : le chiffre clé affiche « — » sans « Cours du CW8 inconnu au … » (RG-104 inchangée), la frise affiche son message RG-171.
- RG-174 — toutes les opérations exclues : message à la place du graphique, sans légende.
- RG-174 — seule une division d'actions reste non exclue : message, la division n'est pas tracée.
- RG-174 — sans JavaScript et sans flux retenu : le message de RG-174 est affiché, pas celui de RG-175.
- RG-175 — JavaScript désactivé : message à la place de la frise, sur le panneau comme sur la page de secours (RG-82).
- RG-175 — échec du chargement du module de dessin : même message ; les boutons « Exclure », « Réintégrer » et « Saisir le ratio » restent utilisables.
- RG-175 — page de secours avec JavaScript actif (RG-82) : la frise y est dessinée.
- RG-176 — ligne soldée sans division : légende sans « Valeur actuelle » ni « Division d'actions ».
- RG-176 — ligne sans dividende : pas de « Dividende » dans la légende.
- RG-176 — ligne n'ayant que des transferts entrants comme flux sortants : « Achat ou transfert entrant » dans la légende.
- RG-67 — panneau sur un écran de 360 pixels de large : la frise occupe la largeur du panneau, sans défilement horizontal ; la légende passe à la ligne.
- RG-166 — 24 graduations mensuelles sur un écran de 360 pixels : graduations toujours régulières, une partie des libellés omise, jamais de libellés qui se chevauchent.
- RG-68 — thème sombre : graduations, légende et infobulles gardent un contraste d'au moins 4,5 pour 1.
- RG-91 — changement de thème panneau ouvert : la frise est redessinée dans le nouveau thème, sans rechargement, infobulle fermée.

## Choix par défaut

- RG-166 — fin de l'axe : aujourd'hui pour une ligne détenue (comme la période en cours, RG-87), plus récent point d'opération pour une ligne soldée.
- RG-166 — axe d'au moins 30 jours, étendu vers le passé si besoin, pour qu'une ligne récente reste lisible.
- RG-166 — graduations : années (« 2021 ») au-delà de deux ans, mois (« mars 2026 ») sinon ; axe des montants en euros sans décimale (« 1 000 € »), incluant toujours zéro, zéro marqué d'un trait.
- RG-166 — écran étroit : graduations régulières conservées, des libellés sautés (un sur deux, un sur trois…) quand ils ne tiennent pas, plutôt que des libellés abrégés ou qui se chevauchent.
- RG-166 — hauteur fixe, largeur du panneau ; aucune animation, à l'ouverture comme au survol.
- RG-166 — couleurs propres à chaque thème, redessin immédiat au changement de thème (RG-91).
- RG-166 — périodes non calculables (RG-89) : pas de bandes et aucun message dans la frise, celui de RG-89 étant juste en dessous.
- RG-166 — nom pour les lecteurs d'écran : « Frise des opérations de <nom de l'instrument> » ; le détail des valeurs reste dans les tableaux du panneau, les points ne sont pas atteints au clavier.
- RG-167 — transfert entrant en orange comme un achat (argent engagé) ; division d'actions en gris, ratio renseigné ou non.
- RG-167 — opérations d'un même jour : points superposés, une seule infobulle pour le jour.
- RG-168 — montant signé, comme dans les flux retenus ; quantité de l'export, sans signe ni effet des divisions ; « action » au singulier en dessous de 2 (comme RG-109) ; symbole non repris, le panneau nommant déjà la ligne.
- RG-169 — l'argent net engagé peut être négatif (plus d'argent perçu qu'engagé) : il est tracé sous zéro.
- RG-170 — la valeur du placement CW8 peut être négative (parts négatives, RG-101) : elle est tracée sous zéro ; c'est le cas d'une ligne soldée qui a fait mieux que le CW8.
- RG-170 — courbe tracée même quand la comparaison affiche « — » parce que la performance de la ligne est « — » : elle ne dépend que des flux et des cours du CW8.
- RG-170 — courbe CW8 en fines marches (valeur constante jusqu'au jour coté suivant), fidèle aux cours conservés, plutôt que lissée entre jours cotés ; trait plein, par opposition au pointillé de l'argent net engagé.
- RG-171 — quand la performance de la ligne est « — », le chiffre clé « CW8 à flux identiques » affiche « — » seul (RG-104 inchangée) alors que la frise affiche son message RG-171 : différence acceptée, la frise indiquant pourquoi sa courbe manque.
- RG-170 — ligne détenue sans valeur actuelle : courbe jusqu'au plus récent cours du CW8 conservé, ou jusqu'au dernier flux retenu s'il est plus récent.
- RG-172 — ligne soldée : pas de point final ; la comparaison se lit au bout de la courbe CW8, face à zéro.
- RG-173 — infobulle sur les courbes ajoutée, pour lire les montants jour par jour ; elle s'affiche aussi au survol de la rangée des points d'opérations hors d'un point.
- RG-174 — le message « sans flux retenu » prime sur celui de la frise indisponible.
- RG-175 — même message sans JavaScript et en cas d'échec du dessin, comme pour le camembert (RG-127, RG-128).

## Questions ouvertes

Aucune.

## Décisions

- 09/12/2026 — piste B : frise des opérations dans le panneau d'une ligne, argent net engagé en escalier, placement CW8 à flux identiques en valeur quotidienne, valeur actuelle au bout (donneur d'ordre, exploration).
- 09/12/2026 — infobulles sur les points d'opération (donneur d'ordre, exploration).
- 09/12/2026 — frise placée sous les chiffres clés du panneau (donneur d'ordre, exploration).
- 09/12/2026 — opération exclue non affichée sur la frise (donneur d'ordre, exploration).
- 09/12/2026 — sans JavaScript, pas de frise, un message à la place (donneur d'ordre, exploration).
- 09/12/2026 — frise de tout le portefeuille remise à un changement séparé (donneur d'ordre, exploration).
- 09/12/2026 — RG-173 : la rangée des points d'opérations, hors d'un point, affiche l'infobulle des courbes (analyste, sur relevé du lead tech).
- 09/12/2026 — RG-166 : sur écran étroit, des libellés de graduation sont sautés, les graduations restant régulières ; libellé de mois toujours complet (« mars 2026 »), jamais abrégé (analyste, sur relevé du lead tech).
- 09/12/2026 — RG-171 / RG-104 : message de la frise sans équivalent dans le chiffre clé quand la performance est « — », différence acceptée, RG-104 inchangée (analyste, sur relevé du lead tech).
- 09/12/2026 — RG-170 : courbe CW8 en fines marches entre jours cotés, non lissée (analyste, sur relevé du lead tech).
- 09/12/2026 — proposition validée (donneur d'ordre).
