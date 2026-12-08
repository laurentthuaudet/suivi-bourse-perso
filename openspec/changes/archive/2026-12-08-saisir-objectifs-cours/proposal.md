# Saisir les objectifs de cours

**Statut : VALIDÉE le 08/12/2026**

## Why

Le donneur d'ordre se fixe pour chaque action détenue un objectif de cours bas, central et haut, mais l'application ne permet ni de les noter ni de les confronter au cours. Il veut une page où les saisir, voir pour chaque ligne la distance entre le cours et l'objectif central, la situer dans la fourchette, et connaître le potentiel moyen de son portefeuille vers ces objectifs.

## What Changes

- **Nouvelle page « Objectifs de cours »**, accessible par un nouveau lien du menu commun, entre « Portefeuille actuel » et « Imports ».
- **Tableau des lignes détenues** : instrument, valeur actuelle, cours (dans la devise de cotation), coche « N/A », trois champs « Objectif bas », « Objectif central », « Objectif haut », « Écart à l'objectif central » et « Fourchette ».
- **Saisie directement dans le tableau**, sans boîte de dialogue (exception à RG-41), enregistrée pour toutes les lignes par un seul bouton « Enregistrer ». Objectifs facultatifs, strictement positifs, dans l'ordre bas ≤ central ≤ haut.
- **Écart à l'objectif central** : objectif central ÷ cours − 1, en pourcentage signé et coloré, conforme à la maquette (« +48,63 % » pour 28,3 et un cours de 19,04).
- **Fourchette** : barre allant de l'objectif bas à l'objectif haut, un trait pour l'objectif central, un point pour le cours, comme sur la maquette.
- **Coche « N/A »** : ligne pour laquelle un objectif n'a pas de sens ; champs inactifs, objectifs conservés, ligne exclue des chiffres clés.
- **Deux chiffres clés** au-dessus du tableau : « Potentiel moyen pondéré » (moyenne des écarts pondérée par la valeur actuelle) et « Lignes avec un objectif central » (« <n> sur <total> »).
- **Objectifs conservés tant que la ligne est détenue** : objectifs et coche « N/A » sont supprimés définitivement dès que la ligne n'est plus détenue (soldée ou supprimée), quelle qu'en soit la cause ; de nouveau détenue, elle repart sans objectif.
- Inchangés à l'écran : liste des lignes, panneau d'une ligne, portefeuille actuel, imports, tous les calculs existants ; seule conséquence nouvelle, un import, une suppression d'import, une exclusion, une réintégration ou un ratio de division qui rend une ligne non détenue efface ses objectifs (RG-153) ; le masquage du portefeuille actuel (RG-124) n'a aucun effet sur la nouvelle page.
- Hors périmètre : lignes soldées, tri par colonne et recherche sur la nouvelle page, historique des objectifs, alerte quand un cours atteint un objectif, bouton « Actualiser les cours » sur la nouvelle page (il reste sur la liste des lignes), objectifs dans la liste des lignes ou le panneau d'une ligne, ajustement automatique des objectifs après une division d'actions.

## Capabilities

### New Capabilities

- `07-objectifs-cours` : page « Objectifs de cours », saisie des objectifs, coche « N/A », écart, fourchette, chiffres clés, suppression des objectifs d'une ligne qui n'est plus détenue (RG-141 à RG-154).

### Modified Capabilities

- `05-presentation` : menu commun complété du lien « Objectifs de cours » (RG-65 modifiée, scénario ajouté).
- `04-boites-de-dialogue` : la saisie des objectifs de cours se fait dans le tableau, sans boîte de dialogue (RG-41 modifiée, scénario ajouté).

## Impact

- **Schéma de données** : oui, une nouvelle table : pour chaque ligne détenue qui en a, objectif bas, central, haut (chacun facultatif) et coche « N/A ». Une migration, réversible. Aucune donnée existante modifiée.
- **Suppression des objectifs (RG-153)** : déclenchée par toute action qui peut rendre une ligne non détenue ou la supprimer : import d'un fichier, suppression d'un import, exclusion ou réintégration d'une opération, saisie, modification ou effacement d'un ratio de division. À la fin de chacune, les objectifs des lignes qui ne sont plus détenues sont supprimés, dans la même opération que l'action elle-même, sans attendre l'ouverture de la page « Objectifs de cours ». Ces actions existantes sont donc touchées par le changement, sans modification visible de leur comportement.
- **Reprise de données** : aucune ; la page démarre sans objectif.
- **Dépendance** : aucune nouvelle bibliothèque ; la fourchette se dessine avec la feuille de style de l'application, sans bibliothèque de graphiques.
- **Intégration externe** : aucune. La page utilise les cours déjà conservés (RG-16, RG-18), y compris le cours dans la devise de cotation, déjà conservé depuis un changement précédent ; elle n'en récupère aucun.
- **Performance** : négligeable. La page reprend le calcul existant des valeurs actuelles et ajoute une lecture des objectifs ; l'enregistrement porte sur quelques dizaines de lignes au plus.
- **Lead tech** : `design.md` rédigé, RG-153 touchant quatre actions existantes qui écrivent les opérations. Seule conséquence perceptible : une exclusion, une réintégration ou une saisie de ratio lancée pendant un import attend la fin de celui-ci (quelques secondes) ; aucun message, résultat ni calcul décrit dans les specs ne change.
- **Interface** : nouvelle page et son gabarit, lien de menu, feuille de style (fourchette, ligne estompée, champs dans le tableau, écran étroit), petit comportement dans le navigateur pour rendre les champs inactifs au clic sur « N/A ».
- **Tests** : tests unitaires des calculs (écart, potentiel, compte, position dans la fourchette), tests fonctionnels de la page, de l'enregistrement et de la suppression des objectifs après chaque action de RG-153 ; `composer test:navigateur` pour la coche « N/A » (champs inactifs aussitôt) et l'affichage sur écran de 360 pixels.

## Cas limites

- RG-141 — Ligne sans symbole : sous le nom, le code ISIN seul, sans « · ».
- RG-141 — Ligne soldée par l'exclusion d'une opération (RG-95) : disparaît de la page, ses objectifs sont supprimés (RG-153) ; une ligne rendue détenue par une réintégration y apparaît, sans objectif.
- RG-141 — Ligne masquée sur la page « Portefeuille actuel » (RG-123) : présente normalement sur la page « Objectifs de cours ».
- RG-141 — Écran de 360 pixels : la page ne défile pas horizontalement, le tableau défile dans son cadre, toutes ses colonnes restant accessibles (RG-67).
- RG-141 — Titre de l'onglet du navigateur : « Objectifs de cours » ; « Objectifs de cours » signalé dans le menu (RG-65).
- RG-142 — Deux lignes de même valeur actuelle : par nom d'instrument, puis code ISIN.
- RG-142 — Ligne avec une division d'actions sans ratio (pas de valeur actuelle) : parmi les lignes sans valeur actuelle, en fin de tableau.
- RG-142 — L'ordre ne change pas après un enregistrement, ni quand on coche « N/A ».
- RG-143 — Action cotée en euros : cours « 700,00 € » ; cotée en dollars : « 180,00 USD » (pas de conversion en euros dans cette colonne).
- RG-143 — Aucun cours jamais récupéré : « — » en valeur actuelle et en cours ; les champs restent saisissables.
- RG-143 — Cours récupéré avant que l'application conserve sa devise de cotation : cours « — », écart « — », jusqu'à la prochaine actualisation des cours.
- RG-143 — Division d'actions sans ratio : valeur actuelle « — », cours affiché normalement.
- RG-143 — Cours plus ancien que les derniers cours : mention « Cours du <date> » sous le cours ; « Derniers cours : <date> » ou « Aucun cours connu. Actualisez les cours. » sous le titre (RG-63).
- RG-143 — Cours de 0,00 : affiché « 0,00 € ».
- RG-143 — Action cotée à Londres : cours affiché en livres (« 12,34 GBP »), comme ailleurs dans l'application, même si la place le publie en pence.
- RG-144 — Saisie « 28,3 » et « 28.3 » : acceptées, identiques.
- RG-144 — Saisie avec espaces (« 1 234,5 », espace en début ou fin) : espaces ignorés, acceptée.
- RG-144 — Saisie « 0 », « -5 », « abc », « 12,34,5 », « 1e3 » : refusées avec le message de RG-144.
- RG-144 — 5 décimales (« 10,12345 ») : refusée ; 4 décimales (« 10,1234 ») : acceptée.
- RG-144 — Zéros finaux non comptés : « 10,12340 » acceptée, affichée « 10,1234 » ; « 10,123400 » de même.
- RG-144 — Action cotée à Londres : objectifs en livres, comme le cours affiché ; « 1234 » saisi pour 12,34 £ est pris pour 1 234 £ (écart d'environ +9 900 %).
- RG-144 — « 9999999,9999 » acceptée ; « 10000000 » refusée.
- RG-144 — Objectif affiché tel qu'enregistré, sans zéro inutile : « 10,80 » saisi s'affiche « 10,8 » ; « 46 » s'affiche « 46 » ; séparateur de milliers « 1 234,5 ».
- RG-144 — Un seul objectif saisi (central seul, bas seul, haut seul) : accepté.
- RG-144 — Champ vidé puis enregistrement : l'objectif est effacé ; les trois champs vidés : la ligne n'a plus d'objectif.
- RG-144 — Ligne sans cours : objectifs acceptés ; ils seront comparés au cours dès qu'il sera connu.
- RG-144 — Lecteur d'écran : chaque champ est nommé « Objectif bas : <instrument> », « Objectif central : <instrument> », « Objectif haut : <instrument> » (comme « Exclure : <opération> »).
- RG-145 — bas = central = haut : accepté ; bas > haut avec central vide : refusé ; central > haut avec bas vide : refusé.
- RG-145 — Erreur de format et erreur d'ordre sur la même ligne : seule l'erreur de format est affichée (l'ordre n'est vérifié qu'entre valeurs valides).
- RG-145 — Ordre vérifié même sur une ligne cochée « N/A ».
- RG-146 — Plusieurs lignes en erreur : chaque erreur sous son champ ou sur sa ligne, un seul message en haut.
- RG-146 — Erreur : saisies et coches de toutes les lignes conservées à l'écran, valeurs refusées comprises ; rien n'est enregistré, y compris sur les lignes valides.
- RG-146 — Enregistrement sans aucune modification : « Objectifs enregistrés. », rien ne change.
- RG-146 — Page expirée : « La page a expiré : rechargez-la puis recommencez. », rien n'est enregistré.
- RG-146 — Ligne soldée ou supprimée entre l'ouverture de la page et l'enregistrement : ses saisies et sa coche sont ignorées, même si une valeur est refusable, sans message particulier ; les autres lignes sont enregistrées avec « Objectifs enregistrés. » et elle n'apparaît plus dans la page à jour.
- RG-146 — Ligne soldée puis de nouveau détenue entre l'ouverture de la page et l'enregistrement : ses saisies affichées sont enregistrées comme celles des autres lignes.
- RG-146 — Ligne devenue détenue entre l'ouverture et l'enregistrement : absente du formulaire envoyé, elle apparaît dans la page à jour, sans objectif (RG-153).
- RG-146 — Deux onglets : le dernier enregistrement l'emporte pour toutes les lignes qu'il contient.
- RG-146 — Écart, fourchette et chiffres clés recalculés seulement après l'enregistrement, pas pendant la saisie.
- RG-146 — Quitter la page sans enregistrer : saisies perdues, sans avertissement.
- RG-146 — Double clic rapide sur « Enregistrer » : un seul enregistrement effectif, sans erreur.
- RG-146 — Sans JavaScript : saisie et enregistrement fonctionnent ; la coche « N/A » ne rend pas les champs inactifs avant l'enregistrement.
- RG-147 — En-tête de colonne « N/A » ; pour un lecteur d'écran, la coche est nommée « Non applicable : <instrument> ».
- RG-147 — Coche « N/A » sur une ligne sans objectif : acceptée.
- RG-147 — Ligne cochée « N/A » : champs inactifs et non modifiables à l'affichage ; ses objectifs restent affichés, estompés.
- RG-147 — Ligne cochée « N/A » : exclue du potentiel moyen pondéré et du total de « Lignes avec un objectif central ».
- RG-147 — Coche « N/A » non enregistrée (case cochée puis page quittée) : sans effet.
- RG-147 — Toutes les lignes cochées « N/A » : « Potentiel moyen pondéré » « — », « Lignes avec un objectif central » « 0 sur 0 ».
- RG-148 — Cours 19,04, central 28,3 : « +48,63 % » en vert.
- RG-148 — Cours au-dessus du central : écart négatif en rouge (cours 50, central 28,3 : « -43,40 % »).
- RG-148 — Cours égal au central : « 0,00 % », sans signe ni couleur.
- RG-148 — Écart arrondi à 0,00 % mais non nul : « 0,00 % », sans signe ni couleur (RG-62).
- RG-148 — Arrondi au plus proche, la moitié en s'éloignant de zéro, comme les autres pourcentages de l'application (rendement total, RG-85) : +43,405 % → « +43,41 % », −43,405 % → « -43,41 % » ; calculé sur les valeurs exactes du cours et de l'objectif.
- RG-148 — Écart supérieur à +1 000 % : affiché tel quel avec séparateur de milliers (« +1 250,00 % »).
- RG-148 — Sans objectif central, sans cours, cours inconnu dans sa devise ou cours nul : « — », sans couleur.
- RG-148 — Ligne avec une division d'actions sans ratio mais un cours : écart calculé normalement.
- RG-149 — Bas et haut saisis, central absent : barre et point du cours, sans trait.
- RG-149 — Bas et haut saisis, cours absent : barre et trait, sans point.
- RG-149 — Bas ou haut absent, ou bas = haut : case vide, pas de barre.
- RG-149 — Cours égal à l'objectif bas ou haut : point plein, sur l'extrémité.
- RG-149 — Cours sous l'objectif bas : point évidé à l'extrémité gauche ; au-dessus de l'objectif haut : à droite.
- RG-149 — Central égal au bas ou au haut : trait sur l'extrémité.
- RG-149 — Ligne cochée « N/A » : case vide.
- RG-149 — Lecteur d'écran : la fourchette porte un texte équivalent, « Cours <cours> : objectif bas <bas>, central <central>, haut <haut>. », en omettant les éléments absents.
- RG-149 — Lecteur d'écran, fourchette sans cours : « Objectif bas 10, central 15, haut 20. » ; sans central : « Cours 19,04 € : objectif bas 10,8, haut 46,8. ».
- RG-149 — Nombres du texte équivalent écrits comme à l'écran : cours avec sa devise (RG-143), objectifs sans zéro inutile, séparateur de milliers espace normale comme partout dans l'application (« 1 234,5 »).
- RG-149 — Thèmes clair et sombre (RG-68) : barre, trait et point distincts du fond et entre eux.
- RG-150 — Exemple : LVMH 1 400,00 € à +10,00 %, NVIDIA Corp. 600,00 € à -20,00 % : « +1,00 % ».
- RG-150 — Une seule ligne retenue : son écart.
- RG-150 — Ligne avec un écart mais sans valeur actuelle (division d'actions sans ratio) : exclue.
- RG-150 — Ligne avec un objectif central mais sans cours : exclue.
- RG-150 — Ligne sans objectif central : exclue (ne compte pas pour 0).
- RG-150 — Ligne de valeur actuelle 0,00 € : poids nul ; toutes les lignes retenues à 0,00 € : « — ».
- RG-150 — Pondération par les valeurs actuelles arrondies au centime, comme affichées ; écarts pris exacts, résultat arrondi à 2 décimales, la moitié en s'éloignant de zéro (comme RG-148).
- RG-150 — Signe et couleur comme un écart : « + » et vert si positif, rouge si négatif, sans signe ni couleur si « 0,00 % ».
- RG-151 — Ligne avec objectif bas et haut mais sans central : ne compte pas dans <n>, compte dans <total>.
- RG-151 — Ligne avec un objectif central mais sans cours : compte dans <n>.
- RG-151 — Aucune ligne avec un objectif central : « 0 sur <total> ».
- RG-152 — Chiffres clés calculés sur les objectifs enregistrés, inchangés pendant la saisie et après un refus.
- RG-153 — « N'est plus détenue » = statut « Soldée » (quantité détenue nulle ou négative, RG-10) ou ligne supprimée avec son dernier import (RG-33) ; c'est exactement la sortie de la page « Portefeuille actuel » (RG-115, RG-117).
- RG-153 — Import d'une vente de toutes les actions : objectifs et coche supprimés ; un rachat importé ensuite : ligne sans objectif.
- RG-153 — Vente partielle : objectifs conservés.
- RG-153 — Exclusion d'un achat ou d'un transfert entrant qui fait tomber la quantité détenue à 0 ou moins : supprimés ; la réintégration ne les restaure pas.
- RG-153 — Réintégration d'une vente qui solde la ligne : supprimés.
- RG-153 — Saisie, modification ou effacement d'un ratio de division qui fait passer la quantité détenue à 0 ou moins (opérations du jour même de la division, RG-09) : supprimés.
- RG-153 — Suppression d'un import qui retire les achats d'une ligne conservée par un autre import et la rend soldée : supprimés.
- RG-153 — Suppression de l'import d'une ligne supprimée avec lui (RG-33), puis réimport : ligne sans objectif.
- RG-153 — Suppression de l'import qui contenait la vente d'une ligne soldée : ligne de nouveau détenue, sans objectif.
- RG-153 — Statut apprécié une fois l'action terminée : un fichier importé contenant une vente totale puis un rachat laisse la ligne détenue, objectifs conservés ; les périodes de détention passées (RG-87) ne comptent pas.
- RG-153 — Ligne détenue sans valeur actuelle (aucun cours, division d'actions sans ratio) : toujours détenue, objectifs conservés.
- RG-153 — Ligne masquée sur la page « Portefeuille actuel » (RG-121) : toujours détenue, objectifs conservés.
- RG-153 — Ligne cochée « N/A » soldée : objectifs et coche supprimés comme pour une autre ligne.
- RG-153 — Actualisation des cours, changement de nom, de symbole ou de devise de cotation : objectifs conservés, inchangés.
- RG-153 — Division d'actions : objectifs inchangés ; l'utilisateur les corrige lui-même.
- RG-153 — Suppression définitive : aucune action ne restaure les objectifs, ni l'annulation de celle qui a soldé la ligne (réintégration, réimport, nouvel achat).
- RG-153 — Suppression silencieuse : aucun message ni avertissement, ni dans l'action qui solde la ligne, ni sur la page « Objectifs de cours ».
- RG-153 — Suppression sans ouvrir la page : une ligne soldée puis de nouveau détenue sans visite de la page entre-temps n'a pas d'objectif.
- RG-154 — Aucune ligne : « Aucune ligne. Importez un export de votre courtier. » ; lignes toutes soldées : « Aucune ligne détenue. » ; ni chiffres clés, ni tableau, ni bouton « Enregistrer », ni date des cours.
- RG-65 — Écran de 360 pixels : les quatre liens du menu restent accessibles sans défilement horizontal de la page (RG-67).
- RG-41 — La saisie du ratio, l'import et la suppression d'un import restent dans une boîte de dialogue.

## Choix par défaut

- RG-65 — Lien « Objectifs de cours » placé entre « Portefeuille actuel » et « Imports ».
- RG-141 — Colonne « Valeur actuelle » plutôt que « Valeur en portefeuille », pour garder le vocabulaire de l'application ; « objectif moyen » du besoin nommé « objectif central » partout.
- RG-142 — Tableau trié par valeur actuelle décroissante, lignes sans valeur actuelle à la fin, puis nom et code ISIN ; pas de tri par colonne ni de recherche.
- RG-143 — Cours affiché avec 2 décimales et sa devise ; objectifs sans unité affichée, dans la devise du cours voisin.
- RG-143 — Date des cours sous le titre et mention « Cours du <date> » reprises de la liste des lignes.
- RG-144 — Objectifs facultatifs, saisie partielle acceptée ; strictement positifs, au plus 4 décimales, inférieurs à 10 000 000 ; virgule ou point.
- RG-144 — Objectif affiché tel qu'enregistré, sans zéro inutile (« 10,8 »), comme sur la maquette.
- RG-144 — Limite de 4 décimales appréciée sans les zéros finaux (« 10,12340 » accepté).
- RG-143, RG-144 — Action cotée à Londres : objectifs en livres, dans la devise du cours affiché (conséquence de Q1), sans conversion des pence.
- RG-148, RG-150 — Arrondi de la moitié en s'éloignant de zéro, comme les autres pourcentages de l'application (RG-85).
- RG-145 — Ordre bas ≤ central ≤ haut imposé, égalités acceptées.
- RG-146 — Saisie directement dans le tableau (comme la maquette), un seul bouton « Enregistrer » pour toutes les lignes, tout ou rien en cas d'erreur.
- RG-146 — Écart, fourchette et chiffres clés mis à jour à l'enregistrement, pas pendant la saisie ; pas d'avertissement en quittant la page avec des saisies non enregistrées.
- RG-147 — Ligne « N/A » estompée, champs inactifs, cases écart et fourchette vides.
- RG-148 — Écart en pourcentage avec 2 décimales, « + » si positif, vert ou rouge, comme la maquette.
- RG-149 — Fourchette dessinée seulement avec un bas et un haut différents ; cours hors fourchette en point évidé à l'extrémité la plus proche.
- RG-151 — « Lignes avec un objectif central » au format « <n> sur <total> » ; « 0 sur 0 » si toutes les lignes sont « N/A ».
- RG-152 — Chiffres clés au-dessus du tableau, « Potentiel moyen pondéré » en premier.
- RG-153 — La coche « N/A » suit le sort des objectifs : supprimée quand la ligne n'est plus détenue.
- RG-153 — Statut apprécié à la fin de chaque action (un fichier importé en entier, une exclusion…), pas opération par opération.
- RG-146 — Saisies d'une ligne devenue non détenue pendant la saisie ignorées sans message.
- RG-154 — Messages de page vide repris du portefeuille actuel (RG-125).

## Questions ouvertes

Aucune.

## Décisions

- 08/12/2026 — Nouvelle page « Objectifs de cours » : tableau des lignes détenues avec objectifs bas, central, haut, coche « N/A », écart à l'objectif central et fourchette comme la maquette ; chiffres clés « Potentiel moyen pondéré » et « Lignes avec un objectif central » (donneur d'ordre, besoin).
- 08/12/2026 — Choix par défaut et wording ci-dessus ; saisie dans le tableau en exception à RG-41 (analyste).
- 08/12/2026 — Q1 : objectifs saisis dans la devise de cotation et comparés au cours dans cette devise (donneur d'ordre).
- 08/12/2026 — Q2 : écart = objectif central ÷ cours − 1 ; potentiel moyen pondéré par la valeur actuelle, sur les seules lignes ayant un écart et non « N/A » (donneur d'ordre).
- 08/12/2026 — Q3 : « N/A » = ligne hors sujet, objectifs gardés mais ignorés, exclue des deux chiffres clés (donneur d'ordre).
- 08/12/2026 — Q4 : objectifs supprimés dès que la ligne n'est plus en portefeuille actuel, quelle qu'en soit la raison ; RG-153 réécrite (donneur d'ordre).
- 08/12/2026 — « Plus en portefeuille actuel » = ligne soldée (RG-10) ou supprimée (RG-33) ; coche « N/A » supprimée avec les objectifs ; ligne de nouveau détenue sans objectif (analyste).
- 08/12/2026 — Q5 : aucun avertissement avant une action qui efface des objectifs ; aucune action existante ne change (donneur d'ordre).
- 08/12/2026 — Révision après `design.md` : objectifs d'une action cotée à Londres en livres, comme le cours affiché ; « 10,12340 » accepté (zéros finaux non comptés) ; arrondi de la moitié en s'éloignant de zéro pour l'écart et le potentiel, comme RG-85 (analyste, niveau 2).
- 08/12/2026 — Verrou des imports pris aussi par l'exclusion, la réintégration et le ratio (`design.md`, D5) : aucun comportement décrit ne change, seulement une attente possible pendant un import (analyste).
- 08/12/2026 — Proposition validée (« Je valide »), aucun choix par défaut refusé (donneur d'ordre).
- 08/12/2026 — Écarts signalés par le développeur, wording et accessibilité (analyste, niveau 3) : en-tête « N/A », coche nommée « Non applicable : <instrument> », texte de la fourchette sans cours « Objectif bas 10, central 15, haut 20. » et séparateur de milliers espace normale, gardés ; champs nommés « Objectif bas : <instrument> » (deux-points au lieu de la virgule, comme « Exclure : <opération> »).
- 08/12/2026 — RG-145 : avec une erreur de format sur un champ d'une ligne, l'ordre n'est pas contrôlé sur cette ligne, seule l'erreur de format s'affiche ; interprétation du développeur confirmée, déjà au cas limite (analyste, niveau 2).
