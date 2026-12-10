# Afficher la frise du portefeuille dans la liste des lignes

**Statut : VALIDÉE le 10/12/2026**

## Why

La frise d'une ligne (RG-166 à RG-195) montre, dans son panneau, quand l'argent a été engagé ou retiré, l'évolution de la ligne et celle du même argent placé en CW8. Rien de tel n'existe pour le portefeuille entier : sa comparaison au CW8 n'est qu'un chiffre clé (RG-105). Le donneur d'ordre demande, le 10/12/2026, « une frise globale du portefeuille dans la page des lignes qui reprend les mêmes règles ». C'est la « frise de tout le portefeuille » remise à plus tard le 09/12/2026.

## What Changes

- Nouvelle section « Frise du portefeuille » dans la liste des lignes, entre les chiffres clés et le champ « Rechercher une ligne » (RG-196), calculée sur toutes les lignes quelle que soit la recherche (RG-76 modifiée).
- Mêmes éléments que la frise d'une ligne, transposés au portefeuille :
  - axe du temps et bandes des périodes de détention du portefeuille : périodes où au moins une ligne est détenue (RG-196, RG-197) ;
  - un point par jour et par type d'opération, toutes lignes confondues, avec une infobulle nommant la ligne de chaque opération, limitée à 10 lignes (RG-198, RG-199) ;
  - argent net engagé de toutes les lignes en escalier (RG-200), valeur du portefeuille = somme des valeurs des lignes (RG-201), placement CW8 unique recevant les flux de toutes les lignes, comme le chiffre clé de RG-105 (RG-202) ;
  - courbes interrompues hors détention, remises à zéro seulement quand le portefeuille entier a été vendu, et fin de période sur la valeur avant la dernière vente (RG-197, RG-203) ;
  - point « Valeur actuelle » au bout (RG-207), infobulle des courbes (RG-208), légende (RG-212).
- Une ligne dont la valeur n'est pas tracée sur sa frise, ou dont un flux précède l'historique du CW8, est écartée des trois courbes, avec un message la nommant (RG-204, RG-205) ; les alertes de division de chaque ligne sont reprises (RG-213).
- Cas dégradés : aucun cours du CW8 (RG-206), aucun flux retenu (RG-209), aucune période (RG-210), frise impossible à dessiner ou JavaScript désactivé (RG-211).
- Aucun chiffre existant ne change : chiffres clés, colonnes du tableau, panneau et frise d'une ligne sont inchangés. Aucune donnée nouvelle n'est conservée.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` :
  - ajout de RG-196 (section et axe), RG-197 (périodes de détention du portefeuille), RG-198 (points), RG-199 (infobulle d'un point), RG-200 (argent net engagé), RG-201 (valeur du portefeuille), RG-202 (placement CW8), RG-203 (fin d'une période), RG-204 (lignes écartées des courbes), RG-205 (messages des lignes écartées), RG-206 (placement CW8 non tracé), RG-207 (valeur actuelle), RG-208 (infobulle des courbes), RG-209 (sans flux retenu), RG-210 (sans période), RG-211 (frise indisponible), RG-212 (légende), RG-213 (division des cours en ligne absente des opérations) ;
  - modification de RG-76 (la frise du portefeuille, comme les chiffres clés, ignore la recherche ; scénario « Frise pendant une recherche » ajouté).

## Impact

- **Schéma** : aucun changement, aucune migration.
- **Données** : rien n'est stocké ni modifié ; aucune nouvelle demande aux sources de cours. La frise lit les opérations de toutes les lignes, leurs exclusions et ratios, les historiques de cours et de taux de change déjà conservés (RG-180, RG-184), les divisions publiées (RG-190) et l'historique du CW8 (RG-106).
- **Volume** : mesure réelle, base de dev : 5 lignes, 20 opérations (05/01/2021 au 01/06/2026), 4 404 cours historiques. Pire cas : la mesure de charge de `suivi.md` (liste des lignes en dev avec 129 987 opérations : 3,3 s et 301 Mo, avant la frise).
- **Conception** : `design.md` (lead tech, D1 à D7). La frise du portefeuille réutilise le calcul de la frise d'une ligne et est calculée en même temps que la liste, à chaque affichage, sans cache ni chargement différé (D5) ; une seule lecture des opérations et du CW8, un nombre de requêtes constant (D3) ; un seul contrôleur de dessin pour les deux frises (D6).
- **Temps d'affichage de la liste** (mesures et estimations du design) : environ +30 ms sur la base de dev ; environ +0,5 s sur le pire cas de `suivi.md` (3,3 s → environ 3,8 s) ; jusqu'à environ +1,6 s estimé pour 40 lignes détenues pendant 12 à 17 ans avec leurs cours. Le surcoût s'applique aussi derrière un panneau ouvert par son adresse (RG-81), sur sa page de secours, après « Importer » et « Actualiser les cours » ; pas à l'ouverture d'un panneau depuis la liste. Levier documenté si une mesure réelle dépasse +0,5 s (D5).
- **Poids de la page** : quelques Ko en dev ; environ 150 Ko de courbes au pire cas « cours » ; données des points jusqu'à plusieurs Mo (0,2 à 4 Mo) au pire cas « opérations », bornées à 10 textes par jour d'opérations. Chart.js est chargé à chaque affichage de la liste.
- **Risques acceptés, sous réserve de la validation du donneur d'ordre** : liste plus lente au pire cas (ci-dessus) ; page lourde au pire cas ; mémoire en hausse (environ +26 Mo au pire cas « opérations », environ 87 Mo de cours au pire cas « cours », sous la limite de 512 Mo). Aucun effet sensible au volume réel actuel.
- **Code** : calcul de la frise du portefeuille (à partir de celui de la frise d'une ligne), gabarit de la liste des lignes, contrôleur de dessin (ou généralisation de celui de la frise d'une ligne), styles des deux thèmes ; tests unitaires, fonctionnels et navigateur ciblés (frise du portefeuille, liste des lignes, thème).

## Cas limites

- RG-196 — aucune ligne : pas de section, seul le message de RG-08.
- RG-196 — au moins une ligne détenue : l'axe finit aujourd'hui, même si la valeur actuelle la plus récente est plus ancienne.
- RG-196 — lignes toutes soldées : l'axe finit au plus récent point d'opération, dividende perçu après la dernière vente compris.
- RG-196 — axe de moins de 30 jours : étendu à 30 jours en reculant son début (comme RG-166).
- RG-196 — graduations par année au-delà de deux ans, par mois sinon (comme RG-166).
- RG-196 — plus ancien point d'opération une division non exclue d'une ligne qui a des flux retenus (dividendes), antérieure à tout flux retenu : l'axe commence à la division.
- RG-196 — opération exclue la plus ancienne : l'axe commence à la plus ancienne opération non exclue.
- RG-196 — période du portefeuille d'un seul jour : bande visible, d'au moins 2 pixels de large.
- RG-196 — exclusion ou réintégration d'une opération, ratio enregistré, import ou suppression d'un import : la frise du portefeuille de la liste affichée ensuite en tient compte.
- RG-197 — ligne A vendue entièrement le 01/03/2024, ligne B achetée le même jour : une seule période, sans coupure ni remise à zéro.
- RG-197 — ligne A vendue entièrement le 01/03/2024, ligne B achetée le 02/03/2024 : deux périodes, deux tronçons distincts.
- RG-197 — une ligne vendue entièrement puis rachetée pendant que d'autres lignes sont détenues : aucune coupure du portefeuille.
- RG-197 — ligne écartée (RG-204) : ses périodes ne comptent pas ; si elle était seule détenue sur un intervalle, le portefeuille n'a pas de période sur cet intervalle.
- RG-197 — ligne dont les périodes ne sont pas calculables (division sans ratio, RG-89) : écartée (RG-179, RG-204) ; division sans ratio exclue : prise en compte.
- RG-197 — ligne dont les achats sont tous exclus (aucune période) : prise en compte, sans période ; ses dividendes datés d'une période du portefeuille entrent dans les courbes.
- RG-197 — quantité négative d'une ligne (ventes supérieures aux achats retenus) : compte comme nulle.
- RG-198 — achat de LVMH et dividende de Sanofi le même jour : un point orange et un point vert plus petit superposés à cette date, une seule infobulle.
- RG-198 — opération exclue, de tout type : aucun point ; opérations d'une ligne écartée : points affichés.
- RG-198 — transfert entrant : point orange ; division renseignée ou non : point gris.
- RG-198 — plusieurs centaines de jours d'opérations sur l'axe : points superposés quand les jours sont proches ; l'infobulle donne le jour le plus proche du pointeur.
- RG-199 — une ligne par opération, triées par nom d'instrument, puis dans l'ordre des opérations importées pour une même ligne.
- RG-199 — 10 opérations le même jour : les 10 lignes, sans « Et … ».
- RG-199 — 11 opérations le même jour : 9 lignes puis « Et 2 autres opérations. »
- RG-199 — quantité 1 : « Achat de 1 action Sanofi : -700,00 € » ; 1,5 : « de 1,5 action » ; 2,5 : « de 2,5 actions ».
- RG-199 — vente : « Vente de 30 actions Sanofi : 2 696,50 € » ; transfert entrant : « Transfert entrant de 30 actions Sanofi : -2 400,00 € ».
- RG-199 — dividende : « Dividende de Sanofi : 100,80 € ».
- RG-199 — division : « Division d'actions de NVIDIA Corp. (ratio 10) » ou « Division d'actions de NVIDIA Corp. (ratio à renseigner) ».
- RG-199 — quantité de l'export, non multipliée par une division postérieure (comme RG-168).
- RG-199 — deux opérations le même jour, dont une exclue : seule l'opération non exclue est listée.
- RG-199 — écran tactile : l'infobulle s'ouvre au toucher et disparaît au toucher d'un autre endroit.
- RG-200 — vente totale d'une ligne pendant la détention d'une autre : pas de remise à zéro ; le montant de la vente fait baisser l'argent net engagé.
- RG-200 — dividende d'une ligne soldée perçu pendant la détention d'une autre ligne : il fait baisser l'argent net engagé.
- RG-200 — dividende perçu alors qu'aucune ligne n'est détenue : point affiché, n'entre dans aucune courbe.
- RG-200 — rachat après une période où le portefeuille était vide : l'argent net engagé repart du montant du rachat.
- RG-200 — deux flux le même jour, de lignes différentes : une seule marche, du total.
- RG-200 — flux d'une ligne écartée : aucune marche.
- RG-200 — division d'actions, opération exclue : aucune marche.
- RG-200 — période avec des ventes et dividendes supérieurs à l'argent engagé : escalier sous zéro.
- RG-201 — jour non coté pour une ligne (week-end, férié, place de cotation fermée) : cours du dernier jour coté avant, ligne par ligne.
- RG-201 — action cotée hors euro : cours converti au taux de change de son jour (RG-184).
- RG-201 — division d'actions recalée (RG-187) : appliquée ligne par ligne, sans pic ni creux.
- RG-201 — ligne dont la valeur actuelle est datée du 05/12/2026 alors que la plus récente est du 09/12/2026 : comptée pour sa valeur actuelle du 05/12 au 09/12/2026.
- RG-201 — ligne détenue sans valeur actuelle mais avec un historique : comptée à son plus récent cours conservé jusqu'à la fin de la courbe.
- RG-201 — vente totale d'une ligne pendant la détention d'une autre : la ligne compte pour zéro dès la fin de ce jour, la courbe baisse sans s'interrompre.
- RG-201 — ligne détenue achetée le jour même de la valeur actuelle la plus récente : comptée pour sa valeur actuelle.
- RG-201 — fin de la courbe, aucune ligne écartée : elle vaut le chiffre clé « Valeur actuelle » (RG-27).
- RG-202 — flux un samedi : il achète ou vend au cours du CW8 du vendredi ; la marche est au samedi.
- RG-202 — portefeuille à une seule période, en cours, aucune ligne écartée, tous les flux retenus datés de cette période : la courbe finit sur la valeur des parts restantes du chiffre clé « CW8 à flux identiques ».
- RG-202 — portefeuille à plusieurs périodes, ou ligne écartée : le bout de la courbe diffère de la valeur du placement du chiffre clé, calculé sur tous les flux.
- RG-202 — une seule période, aucune ligne écartée, mais un dividende retenu d'une ligne aux achats tous exclus perçu avant la première période : il entre dans le chiffre clé (RG-105), pas dans la courbe (RG-200) ; le bout de la courbe diffère du chiffre clé.
- RG-202 — ligne écartée détenue dont la valeur actuelle est la plus récente de toutes : elle ne prolonge pas les courbes ; la période en cours finit à la valeur actuelle la plus récente des lignes prises en compte.
- RG-202 — aucune ligne prise en compte détenue, une ligne écartée détenue : le portefeuille n'a pas de période en cours ; les courbes finissent avec la dernière période close.
- RG-202 — lignes toutes soldées : la courbe finit le jour de la dernière vente totale (RG-203).
- RG-202 — lignes détenues sans aucune valeur actuelle : courbe jusqu'au plus récent cours du CW8 conservé, ou au dernier flux retenu s'il est plus récent.
- RG-202 — valeur négative (parts négatives après des ventes très rentables) : tracée sous zéro.
- RG-203 — dernière ligne détenue vendue entièrement un samedi : cours de l'action et du CW8 du vendredi.
- RG-203 — deux dernières lignes vendues entièrement le même jour : les deux ventes sont écartées des valeurs de fin.
- RG-203 — vente totale d'une ligne le jour où une autre est achetée : la période continue, la vente compte normalement.
- RG-203 — dividende perçu le jour de la dernière vente totale : compté dans l'argent net engagé et le placement CW8 de fin de période.
- RG-203 — achat et vente totale de la seule ligne le même jour : période d'un jour, chaque courbe réduite à un point de sa couleur.
- RG-204 — valeur non tracée sur la frise de la ligne pour cours inconnu (RG-178), taux de change inconnu (RG-178), ratio manquant (RG-179), division introuvable (RG-188) : ligne écartée.
- RG-204 — division des cours en ligne absente des opérations (RG-189) : la ligne n'est pas écartée (RG-213).
- RG-204 — flux retenu antérieur au plus ancien cours du CW8 conservé, même hors des périodes de la ligne (dividende) : ligne écartée.
- RG-204 — flux exclu antérieur à l'historique du CW8 : sans effet.
- RG-204 — ligne sans flux retenu (opérations toutes exclues, ou seule une division non exclue) : ni écartée ni signalée ; aucun point, sa division comprise, et aucune place sur l'axe, comme sur sa propre frise (RG-174).
- RG-198 — ligne Alpha avec un achat exclu du 02/01/2019 et une division non exclue du 10/06/2020, ligne LVMH avec un achat du 02/01/2024 : un seul point, au 02/01/2024, axe à partir du 02/01/2024 (étendu à 30 jours si besoin).
- RG-204 — toutes les lignes écartées : axe, points et messages de RG-205 seuls ; ni courbe, ni bande, ni message de RG-210.
- RG-204 — ligne écartée : chiffres clés, colonnes du tableau et panneau de la ligne inchangés.
- RG-205 — plusieurs lignes écartées : un message par ligne, par nom d'instrument dans l'ordre alphabétique, puis par code ISIN.
- RG-205 — ligne écartée pour les deux raisons : seul le message « Valeur de … non tracée ».
- RG-205 — date du message CW8 : celle du plus ancien flux retenu de la ligne.
- RG-205 — ligne retrouvant sa valeur tracée (cours actualisés, ratio saisi) : plus de message, ligne prise en compte.
- RG-206 — aucun cours du CW8 conservé : courbe absente, message ; aucune ligne écartée pour cette raison ; pas de « CW8 à flux identiques » dans la légende ni dans les infobulles.
- RG-206 — aucun cours du CW8 et aucune période du portefeuille : seul le message de RG-210.
- RG-207 — aucune ligne détenue : pas de point.
- RG-207 — chiffre clé « Valeur actuelle » à « — » (ligne détenue sans valeur actuelle, division sans ratio) : pas de point.
- RG-207 — au moins une ligne écartée : pas de point (le bout de la courbe ne vaut plus le chiffre clé).
- RG-207 — courbe du placement CW8 non tracée : infobulle sans « CW8 à flux identiques ».
- RG-207 — valeur actuelle la plus récente datée du jour d'un achat : le point et le point d'opération sont à la même date, chacun avec son infobulle.
- RG-208 — survol du jour qui clôt une période (RG-203) : valeurs de fin.
- RG-208 — survol entre deux périodes, avant la première, ou après la dernière vente totale de lignes toutes soldées : aucune infobulle.
- RG-208 — survol de la rangée des points hors d'un point, pendant une période : infobulle des courbes ; hors période : aucune.
- RG-208 — lignes détenues, entre la date de la valeur actuelle la plus récente et aujourd'hui : seule « Argent net engagé ».
- RG-208 — courbe CW8 non tracée (RG-206) : pas de ligne « CW8 à flux identiques ».
- RG-209 — des lignes, aucune opération non exclue : message à la place du graphique, sans légende ; vrai aussi sans JavaScript (le message de RG-211 n'est pas affiché).
- RG-209 — seules des divisions d'actions restent non exclues : message, aucun point.
- RG-210 — message seul parmi les messages de courbes : ni RG-206, ni RG-213.
- RG-211 — JavaScript désactivé : message ; tri, recherche et ouverture des panneaux fonctionnent comme aujourd'hui.
- RG-211 — échec du chargement du module de dessin : même message ; la frise d'un panneau ouvert ensuite affiche son propre message (RG-175).
- RG-212 — « Valeur actuelle » absente sans point (RG-207) ; « Valeur du portefeuille » et « CW8 à flux identiques » absentes si la courbe n'est pas tracée ; « Période de détention » et « Argent net engagé » absentes sans période.
- RG-213 — plusieurs lignes concernées : un message par ligne, par nom d'instrument ; plusieurs divisions sur une ligne : un message, à la date de la plus ancienne.
- RG-213 — division datée hors des périodes de la ligne : aucun message (comme RG-189).
- RG-213 — ligne écartée (RG-204) : aucun message de RG-213 pour elle.
- Ordre des messages sous la frise : RG-210, RG-206, RG-205, RG-213.
- RG-76 — recherche active, puis effacée, tri par colonne ou rétablissement de l'ordre par défaut : frise inchangée, non redessinée.
- RG-79 — panneau d'une ligne ouvert par-dessus la liste : la frise du portefeuille reste derrière, estompée ; la frise de la ligne est dessinée dans le panneau.
- RG-91 — changement de thème avec ou sans panneau ouvert : la frise du portefeuille est redessinée dans le nouveau thème, sans rechargement, infobulle fermée.
- RG-67 — écran de 360 pixels de large : la frise occupe la largeur de la page, sans défilement horizontal ; la légende et les messages passent à la ligne ; libellés de graduation sautés plutôt que superposés.
- RG-162 — menu latéral ouvert sur fenêtre large : la frise se resserre avec la page.
- RG-68 — thème sombre : graduations, légende, messages et infobulles avec un contraste d'au moins 4,5 pour 1 ; courbes distinctes entre elles.

## Choix par défaut

- RG-196 — emplacement : sous les chiffres clés, au-dessus du champ de recherche et du tableau, toujours affichée, sans bouton pour la replier.
- RG-196 — même présentation que la frise d'une ligne : hauteur fixe, largeur de la page, aucune animation, graduations et axe des montants de RG-166, couleurs de chaque thème.
- RG-196 — nom pour les lecteurs d'écran : « Frise du portefeuille » ; les points ne sont pas atteints au clavier, le détail restant dans le tableau et les panneaux.
- RG-197 — une vente totale et un achat d'une autre ligne le même jour ne coupent pas la période ; un achat le lendemain la coupe (comme RG-191).
- RG-198 — un point par jour et par type d'opération, toutes lignes confondues, plutôt qu'un point par opération.
- RG-198 — un clic sur un point n'ouvre pas le panneau de la ligne.
- RG-199 — infobulle limitée à 10 lignes (9 et « Et <n> autres opérations. » au-delà), triées par nom d'instrument.
- RG-199 — instrument nommé dans chaque ligne de l'infobulle, sans code ISIN ni symbole.
- RG-200, RG-202 — dividendes d'une ligne soldée perçus pendant la détention d'une autre ligne : comptés, comme dans le chiffre clé de RG-105.
- RG-201 — valeur jour par jour selon les quantités en fin de jour : une vente totale d'une ligne fait baisser la courbe, le placement CW8 vendant le même montant le même jour.
- RG-201 — une ligne dont la valeur actuelle est plus ancienne que la plus récente reste comptée pour cette valeur jusqu'au bout de la courbe.
- RG-202 — fin de la période en cours : valeur actuelle la plus récente des lignes prises en compte, pas des lignes écartées, pour que les courbes ne portent que sur les lignes tracées.
- RG-204 — écarter une ligne pour un flux antérieur à l'historique du CW8, même hors de ses périodes, plutôt que retirer la courbe du CW8 entière.
- RG-205 — un message par ligne écartée, avec la raison la plus utile ; le détail est sur la frise de la ligne.
- RG-206 — aucun cours du CW8 : courbe CW8 absente plutôt que toutes les lignes écartées.
- RG-207 — pas de point « Valeur actuelle » si une ligne est écartée, la courbe ne finissant plus sur le chiffre clé.
- RG-211 — message propre à la liste, qui renvoie aux chiffres clés et au tableau.
- RG-213 — alerte de division reprise une fois par ligne concernée.

## Questions ouvertes

Aucune.

## Décisions

- 10/12/2026 — Remise à 0 : « Portefeuille vide (Recommandé) » ; courbes continues tant qu'au moins une ligne est détenue, remises à zéro seulement quand le portefeuille entier est vendu, un seul placement CW8 recevant tous les flux (donneur d'ordre, round 1, RG-197, RG-200, RG-202, RG-203).
- 10/12/2026 — Sans valeur : « Ligne écartée (Recommandé) » ; une ligne dont la valeur n'est pas tracée sur sa frise, ou dont un flux précède l'historique du CW8, sort des trois courbes, ses points restent et un message la nomme (donneur d'ordre, round 1, RG-204, RG-205).
- 10/12/2026 — Périmètre : « Toutes (Recommandé) » ; lignes détenues et soldées, quelle que soit la recherche (donneur d'ordre, round 1, RG-196, RG-76).
- 10/12/2026 — Points : « Tous, par jour (Recommandé) » ; un point par jour et par type, infobulle listant les opérations du jour avec le nom de la ligne, 10 au plus (donneur d'ordre, round 1, RG-198, RG-199).
- 10/12/2026 — volume : la base de dev (5 lignes, 20 opérations) est la seule mesure réelle ; la mesure de charge de `suivi.md` sert de pire cas ; « 40 lignes » n'était qu'une hypothèse (analyste, sur indication du coordinateur).
- 10/12/2026 — RG-202 : la période en cours finit à la valeur actuelle la plus récente des lignes prises en compte, pas des lignes écartées (analyste, niveau 2, question 1 du design).
- 10/12/2026 — RG-202 : scénario « Concordance avec le chiffre clé » restreint au cas où tous les flux retenus sont datés de l'unique période ; cas limite du dividende perçu hors période ajouté (analyste, niveau 2, question 2 du design).
- 10/12/2026 — temps d'affichage et poids de la page (design D5) : risque accepté par l'analyste, sans question, l'effet au volume réel étant d'environ 30 ms ; soumis au veto du donneur d'ordre à la validation.
- 10/12/2026 — proposition validée (« Valider »), sans veto sur les choix par défaut ; risque de temps d'affichage et de poids de la page de la liste accepté (donneur d'ordre).
- 10/12/2026 — ÉCART FONCTIONNEL [E1] : une ligne sans flux retenu n'a aucun point sur la frise du portefeuille, même si une division d'actions reste non exclue, et ne compte pas pour l'axe, comme sa propre frise (RG-174) ; RG-198 précisée, scénario « Division d'une ligne sans flux retenu » ajouté, cas limites RG-196 et RG-204 précisés (analyste, niveau 2, sur relevé du contrôleur).
