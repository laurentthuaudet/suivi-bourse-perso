# Rendre la page « Lignes » plus visuelle

**Statut : VALIDÉE le 01/01/2027**

## Why

La page « Lignes » est jugée trop formelle : sept chiffres clés de même poids, dont certains coupés avant leur « € », un tableau fait seulement de texte et des noms serrés dans une colonne étroite. Le donneur d'ordre a choisi le niveau « plus visuel » : l'essentiel en grand, la comparaison au CW8 et les rendements visibles d'un coup d'œil.

## What Changes

- **Bloc du haut** : les chiffres clés séparés deviennent un seul bloc. « Valeur actuelle » en très grand, « Gain total » dans une pastille de couleur, « Performance annualisée » et « CW8 à flux identiques » avec chacun une barre à la même échelle, puis les trois totaux en petit sous un trait. L'ordre des chiffres change en conséquence (RG-61).
- **Liste** : une pastille de couleur avec deux lettres devant chaque nom, une barre sous chaque rendement, vers la droite s'il est positif, vers la gauche s'il est négatif, une colonne des noms plus large.
- **Montants** : un montant ne passe plus à la ligne avant son « € ».

Ne changent pas : les calculs, les chiffres, les libellés et les mentions affichés aujourd'hui, les neuf colonnes, le tri, la recherche, le choix de la période, le message des lignes à corriger.

Hors périmètre : panneau d'une ligne et sa page de secours, pages « Portefeuille actuel », « Objectifs de cours » et « Imports » ; logos des sociétés, courbe du portefeuille, records et badges ; filtres « portefeuille actuel » et « détenues depuis plus d'un an », prévus après ce changement.

### Place des chiffres clés

| Partie du bloc | Depuis le début | Sur une période choisie |
|----------------|-----------------|-------------------------|
| À gauche | « Valeur actuelle », « Gain total » | « Valeur actuelle » ou « Valeur au <fin> », « Gain de la période », « Rendement de la période » suivi de « CW8 : … · Écart : … » (RG-289) |
| À droite | « Performance annualisée », avec « moins d'un an » s'il y a lieu ; « CW8 à flux identiques », suivi de l'écart ou de « Cours du CW8 inconnu au <date> » | Identique |
| En bas, en petit | « Total investi », « Total perçu », « Argent net engagé » suivi de « Total investi moins total perçu » | Identique, avec « dont <montant> au début de la période » sous « Total investi » |
| Sous le bloc | — | Message des lignes écartées (RG-288) |

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : modification de RG-61 (un seul bloc, nouvel ordre) ; ajout de RG-299 (mise en avant), RG-300 et RG-301 (barres de performance), RG-302 et RG-303 (barre de rendement), RG-304, RG-305 et RG-310 (pastille d'initiales), RG-306 (colonne des noms), RG-307 (montants non coupés).
- `05-presentation` : ajout de RG-308 (repères visuels sans information propre) et RG-309 (contraste des barres).

`08-periode-de-calcul` a été relue : ses règles restent vraies sans modification.

## Cas limites

Bloc du haut :

- RG-61 — ordre de lecture, aussi pour un lecteur d'écran et sur téléphone : valeur, gain, rendement de la période s'il existe, performance, CW8, total investi, total perçu, argent net engagé.
- RG-61, RG-08 — sans ligne : pas de bloc, message actuel seul.
- RG-61, RG-76 — recherche, même sans résultat : bloc et barres inchangés.
- RG-61, RG-293 — période passée : « Valeur au <fin> » et « Gain de la période » prennent la même place et la même mise en avant que les libellés d'origine.
- RG-61, RG-293 — « dont <montant> au début de la période » reste sous « Total investi », y compris à « 0,00 € » comme aujourd'hui.
- RG-61, RG-288 — lignes écartées : message sous le bloc ; toutes les lignes écartées : les huit chiffres à « — », sans barre.
- RG-61, RG-291 — période sans ligne concernée : bloc affiché, montants à « 0,00 € », rendement et performances à « — », sans barre.
- RG-299, RG-62 — pastille du gain : verte avec « + » si positif, rouge si négatif, neutre pour « 0,00 € » et pour « — ».
- RG-299, RG-62 — gain de 0,004 € : « 0,00 € », pastille neutre ; la couleur suit toujours la valeur affichée.
- RG-299, RG-244 — « Argent net engagé » négatif : sans couleur.
- RG-299, RG-27 — « Valeur actuelle » à « — » : affichée à la même place et à la même taille.
- RG-299, RG-67 — 360 pixels : une seule colonne, les trois totaux l'un sous l'autre, sans défilement horizontal de la page.
- RG-307, RG-67 — valeur de 999 999 999,99 € à 360 pixels : entière sur une ligne, sans débordement, quitte à être écrite moins grand.
- RG-307 — montant négatif : le signe « - » n'est pas séparé du nombre ; même règle pour « % » et « pts ».
- RG-307 — colonnes « Total investi », « Valeur actuelle » et « Gain » du tableau : même règle.

Barres de performance :

- RG-300 — 12,00 % et 8,00 % : barres vers la droite, la seconde longue aux deux tiers de la première.
- RG-300 — 6,00 % et -3,00 % (ou l'inverse) : même zéro pour les deux, marqué par un trait ; la barre négative part vers la gauche, moitié moins longue.
- RG-300 — deux performances négatives : zéro à droite, barres vers la gauche.
- RG-300 — performances égales : barres de même longueur.
- RG-300 — une performance affichée « 0,00 % » : pas de barre pour elle, l'autre occupe toute la longueur ; les deux à « 0,00 % » : aucune barre.
- RG-300 — 900,00 % et 8,00 % : proportion gardée, sans plafond ; une valeur affichée non nulle a toujours une barre visible.
- RG-300, RG-19 — performance « moins d'un an » : barre affichée, mention gardée.
- RG-300, RG-103 — écart nul : « Écart : 0,0 pts » sans couleur, barres affichées.
- RG-301, RG-15 — performance à « — » : CW8 à « — » aussi (RG-108), aucune barre.
- RG-301, RG-108 — performance connue, CW8 à « — », avec ou sans « Cours du CW8 inconnu au <date> » : aucune barre, pas même pour la performance.
- RG-300, RG-289 — période choisie : les barres portent sur les deux performances annualisées ; le « Rendement de la période » du bloc n'en a pas.

Barre de rendement d'une ligne :

- RG-302 — rendements de 40,00 %, -20,00 % et 10,00 % : toute la moitié droite, la moitié de la partie gauche, le quart de la partie droite.
- RG-302 — rendements opposés, les plus grands (50,00 % et -50,00 %) : chacun occupe toute sa moitié.
- RG-302 — le plus grand rendement en valeur absolue est négatif : il fixe aussi l'échelle des rendements positifs.
- RG-302 — -100,00 % (tout est perdu) : toute la moitié gauche si aucun rendement ne dépasse 100,00 %, le quart si le plus grand est de 400,00 %.
- RG-302, RG-23 — rendement inférieur à -100,00 % (total perçu négatif) : même proportion, sans plafond.
- RG-302 — rendement très supérieur aux autres (2 000,00 % face à 10,00 %) : proportion gardée, sans plafond.
- RG-302 — une seule ligne avec un rendement non nul : sa barre occupe toute sa moitié.
- RG-302 — lignes soldées et détenues : même échelle ; une ligne de petit montant compte comme une autre.
- RG-302, RG-69, RG-71 — tri par n'importe quelle colonne, retour à l'ordre par défaut : chaque barre suit sa ligne, longueur inchangée.
- RG-302, RG-73 — recherche qui masque la ligne au plus grand rendement, avant ou après rechargement de la page : longueurs inchangées.
- RG-302, RG-290, RG-293 — période choisie : barres sous « Rendement de la période », échelle fixée par les rendements de la période ; une ligne masquée par la période ne compte pas.
- RG-302, RG-95 — cours actualisés, import, opération exclue ou réintégrée : barres recalculées avec les rendements.
- RG-302, RG-59 — colonne « Gain » : chiffre seul, comme aujourd'hui.
- RG-303, RG-85, RG-256 — « — » faute de total investi, même avec un gain connu : ni barre ni trait central.
- RG-303, RG-85, RG-285 — « — » faute de valeur connue ou de ratio de division : ni barre ni trait central ; la ligne ne compte pas dans l'échelle.
- RG-303 — rendement affiché « 0,00 % », même s'il vaut 0,004 % : trait central seul.
- RG-303 — rendement de 0,01 % ou de -0,01 % face à 2 000,00 % : barre très courte mais visible, du bon côté.
- RG-303 — tous les rendements à « 0,00 % » ou à « — » : aucune barre, aucune erreur.
- RG-302, RG-114 — le trait central ne dépasse pas la hauteur de la barre : ce n'est pas une bordure de colonne.

Pastille d'initiales :

- RG-304 — « Alpha » : « AL » ; « alpha » : « AL ».
- RG-304 — « A Beta » : « AB » ; « B.E.T.A » : « BE » ; « D'Alpha » : « DA ».
- RG-304 — « Élan Beta » : « ÉL » ; « Œuvre » : « ŒU » ; un accent ne compte pas comme un caractère.
- RG-304 — « 3Beta » : « 3B » ; « 42 Gamma » : « 42 ».
- RG-304 — espaces au début du nom ignorés.
- RG-310 — « *Delisted 20250101 (Alpha SA) » : « AL » ; « **See BETA (Beta NV) » : « BE » ; nom affiché inchangé.
- RG-310 — sans espace avant la parenthèse, « *Delisted 20250101(Alpha SA) » : « AL ».
- RG-310 — parenthèse absente, « *Delisted Alpha » : « DE » ; « **See Alpha » : « SE ».
- RG-310 — parenthèse vide ou sans lettre ni chiffre, « *Delisted 20250101 () » ou « (***) » : « DE ».
- RG-310 — parenthèse non fermée, « *Delisted 20250101 (Alpha » : « AL ».
- RG-310 — plusieurs parenthèses, « *Delisted 20250101 (Alpha) (Beta) » : « AL », la première compte, même si elle est vide.
- RG-310 — parenthèses imbriquées, « *Delisted 20250101 (Alpha (Class A)) » : « AL ».
- RG-310 — entre parenthèses, les règles de RG-304 s'appliquent : « (3 Beta) » donne « 3B », « (Élan) » « ÉL », « (X) » « X ».
- RG-310 — majuscules ou minuscules, un ou plusieurs astérisques (« *DELISTED », « **Delisted », « *See ») : même traitement.
- RG-310 — nom ordinaire : « Alpha (Class A) » donne « AL » ; « Delisted Alpha (Beta) », sans astérisque, « DE » ; « *Seeland (Beta) », autre mot, « SE ».
- RG-304 — « X » : « X » seul.
- RG-304 — nom sans lettre ni chiffre (« *** ») : deux premières lettres du code ISIN.
- RG-304 — deux lignes aux mêmes lettres : admis, le nom reste à côté.
- RG-304, RG-302, RG-113 — clic sur la pastille ou sur une barre : ouvre le panneau comme le reste de la ligne ; aucun arrêt de plus avec la touche Tab.
- RG-304, RG-73 — les lettres de la pastille ne comptent pas dans la recherche.
- RG-305 — même couleur après rechargement, tri, recherche, changement de période, suppression puis réimport, renommage de l'instrument.
- RG-305, RG-228 — ligne avec un ancien titre : couleur de son propre code ISIN.
- RG-305 — deux lignes de même couleur, même voisines : admis.
- RG-305, RG-109 — pastille ronde, à gauche du nom ; celles de statut restent allongées, dans leur colonne, avec leurs couleurs actuelles.

Colonne des noms et écrans :

- RG-306, RG-162 — 1024 pixels, menu ouvert : colonne d'au moins 256 pixels ; le tableau défile dans son cadre, pas la page.
- RG-306, RG-67 — 360 pixels : nom et pastille visibles pendant le défilement, colonne de 55 % de l'écran au plus.
- RG-306 — nom long, ou sans espace : passe à la ligne, jamais tronqué ni débordant.
- RG-306, RG-97, RG-219, RG-231, RG-285 — toutes les mentions sous le nom restent affichées, dans le même ordre.
- RG-306, RG-114 — pendant le défilement, rien ne transparaît sous la colonne des noms, ligne survolée comprise.

Accessibilité :

- RG-308 — lecteur d'écran : ni pastille ni barre annoncée ; le nom lu pour le lien reste celui de l'instrument seul.
- RG-308 — JavaScript désactivé : bloc, barres et pastilles affichés ; tri et recherche par rechargement gardent les mêmes barres.
- RG-308, RG-165 — aucune animation des barres ni des pastilles, quel que soit le réglage de l'appareil.
- RG-308 — couleurs remplacées par l'appareil (contraste élevé) ou impression : tous les chiffres restent lisibles, même si une barre disparaît.
- RG-68 — texte des pastilles (gain, initiales) : 4,5 pour 1 avec leur fond, dans les deux thèmes, pour chaque couleur.
- RG-309 — barres vertes, rouges et du CW8 : 3 pour 1 avec leur fond, dans les deux thèmes, ligne survolée comprise.

## Choix par défaut

- RG-61 — ordre : valeur, gain, performance, CW8, puis les trois totaux ; les deux parties passent l'une sous l'autre sur écran étroit.
- RG-61 — « Rendement de la période » à gauche, sous le gain, avec sa comparaison au CW8 : il complète le gain, et les barres du bloc restent réservées aux performances annualisées.
- RG-299 — pastille du gain neutre pour un gain nul ou « — ».
- RG-300 — l'échelle va de zéro à la plus grande des deux performances, et s'étend à gauche du zéro si l'une est négative ; aucun plafond.
- RG-300 — barre de la performance verte ou rouge comme son chiffre ; barre du CW8 d'une seule couleur neutre, comme repère.
- RG-301 — aucune barre si l'une des deux performances manque : une barre seule serait toujours pleine et ne dirait rien.
- RG-302 — échelle commune à toutes les lignes de la liste, avant recherche : les barres ne bougent ni au tri ni à la recherche.
- RG-302 — aucun plafond ni échelle déformée : un rendement très supérieur aux autres raccourcit leurs barres.
- RG-303 — toute barre non nulle reste visible ; rendement nul : trait central seul ; « — » : rien.
- RG-304 — deux premières lettres ou chiffres du nom, en majuscules, signes ignorés.
- RG-310 — parenthèse non fermée : le texte qui la suit est utilisé ; absente ou vide : initiales du nom entier (« DE » ou « SE »).
- RG-310 — plusieurs parenthèses : la première compte.
- RG-305 — six couleurs, tirées du code ISIN, sans vert ni rouge, ni le bleu et le gris des pastilles de statut.
- RG-305 — couleurs sans lien avec le camembert, où elles dépendent du rang de la ligne et changent avec les cours.
- RG-306 — colonne des noms d'au moins 256 pixels à partir de 1024 pixels (144 aujourd'hui) ; le tableau défile donc un peu plus tôt dans son cadre.
- RG-306 — pastille gardée sur téléphone, en plus petit.
- RG-308 — barres et pastilles fixes, sans animation ni infobulle.

## Questions ouvertes

Aucune.

## Impact

- **Données** : aucun changement de schéma, aucune donnée lue en plus ni modifiée, aucun chiffre ni calcul touché.
- **Dépendances** : aucune ; aucune ressource externe (ni logo, ni police, ni image).
- **Performance** : négligeable ; les longueurs des barres viennent de chiffres déjà calculés et aucune requête n'est ajoutée.
- **Code** : présentation de la liste des lignes (`templates/ligne/liste.html.twig`, `assets/styles/app.css`) et préparation des barres et des pastilles. Le style des chiffres clés est partagé avec le panneau d'une ligne, qui ne doit pas changer.
- **Tests** : ceux qui vérifient l'ordre ou la présentation des chiffres clés sont à adapter ; les valeurs attendues ne changent pas. Tests navigateur ciblés : liste, clic sur la ligne, menu latéral, présentation des lignes à corriger.

## Décisions

- 01/01/2027 — niveau « plus visuel » : valeur et gain en grand, comparaison au CW8, barre par ligne, pastille de couleur (donneur d'ordre)
- 01/01/2027 — neuf colonnes gardées, visibles et triables, colonne des noms élargie (donneur d'ordre)
- 01/01/2027 — barres du tableau sous le rendement en %, fidèles au chiffre, et non sous le gain comme dans la maquette (donneur d'ordre, round 1)
- 01/01/2027 — initiales d'un nom « *Delisted … (<Nom>) » ou « **See … (<Nom>) » tirées du nom entre parenthèses, nom affiché inchangé (donneur d'ordre, round 1)
- 01/01/2027 — proposition validée sans modification, choix par défaut compris (donneur d'ordre)
