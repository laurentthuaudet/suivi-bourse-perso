# Choisir la période de calcul de la performance

**Statut : VALIDÉE le 01/01/2027**

## Why

Tous les chiffres portent aujourd'hui sur toute la vie du portefeuille : impossible de savoir ce qu'il a rapporté cette année, sur un an ou entre deux dates, ni s'il a fait mieux que le CW8 sur cette durée. Les cours quotidiens déjà conservés permettent de connaître la valeur d'une action à une date passée.

## What Changes

- **Choix à l'accueil** : date de début, date de fin et raccourcis « Cette année », « 1 an », « 3 ans », « Depuis le début ». L'application s'ouvre sur « Depuis le début », avec exactement les chiffres d'aujourd'hui.
- **Calcul** : une action déjà détenue compte comme achetée, à la date de début, à sa valeur de ce jour-là ; à la fin, sa valeur du jour remplace la valeur actuelle. Tous les chiffres de la période en découlent.
- **Nouveau chiffre clé** « Rendement de la période », à côté de la performance annualisée, chacun comparé au CW8.
- **Liste** : les lignes non concernées par la période sont masquées, et leur nombre est indiqué.
- **Panneau** : ses chiffres clés et ses flux retenus suivent la période, qui y est rappelée.

Hors périmètre :

- frise, périodes de détention et opérations importées du panneau, « Portefeuille actuel », « Objectifs de cours » : inchangés ;
- choix de la période depuis le panneau, période retenue d'une visite à l'autre, comparaison de deux périodes ;
- récupération de nouveaux cours : seuls ceux déjà conservés sont utilisés.

## Capabilities

### New Capabilities

- `08-periode-de-calcul` : choix de la période, calcul des chiffres, lignes masquées, comparaison au CW8 (RG-275 à RG-298). Capacité à part, car la période concerne à la fois l'accueil, la liste et les panneaux.

### Modified Capabilities

- `02-performance-lignes` : RG-08, RG-61, RG-64, RG-74, RG-76, RG-77, RG-86, RG-111, RG-112, RG-248, pour tenir compte d'une période choisie.
- `03-cours-en-ligne` : RG-184 et RG-190, les taux et divisions conservés servant aussi aux valeurs de la période.
- `04-boites-de-dialogue` : RG-41, les dates étant saisies dans la page, sans boîte de dialogue.

## Impact

- **Performance : risque réel, modéré.** L'accueil ne lit aujourd'hui les cours quotidiens que de quelques lignes. Une période demande le cours de chaque ligne détenue à deux dates, son taux de change et le contrôle de ses divisions. Lire tout l'historique de toutes les lignes à chaque affichage serait lent ; ne lire que les cours utiles ne l'est pas. « Depuis le début » ne doit rien lire de plus qu'aujourd'hui.
- **Calcul** : la valeur à une date passée n'existe aujourd'hui que pour la frise, qui la refuse en bloc pour une ligne ayant un ancien titre ; il faut pouvoir la demander à une seule date, sans changer la frise.
- **Adresses** : la période s'ajoute au tri et à la recherche dans tous les liens, boutons et saisies de la liste et du panneau. C'est là que le risque d'oubli est le plus grand.
- **Base de données** : aucun changement de schéma, aucune donnée modifiée.
- **Dépendance externe** : aucune nouvelle.

## Cas limites

Dates et raccourcis (première opération le 05/01/2021, aujourd'hui le 01/12/2026, sauf mention) :

- RG-275 — aucune ligne : pas de choix de période, seul le message de RG-08.
- RG-275, RG-67 — à 360 pixels de large : champs, bouton et raccourcis passent à la ligne, sans défilement horizontal de la page.
- RG-275 — sans JavaScript : raccourcis, champs et « Appliquer » fonctionnent.
- RG-276 — le 1er janvier : « Cette année » va du 01/01 au 01/01, période d'un jour acceptée.
- RG-276 — le 29/02/2028 : « 1 an » commence le 28/02/2027, « 3 ans » le 28/02/2025.
- RG-276 — début du raccourci égal à la date de la première opération : raccourci non proposé.
- RG-276 — première opération aujourd'hui : seul « Depuis le début » est proposé.
- RG-276 — dates saisies identiques à celles d'un raccourci : ce raccourci est signalé.
- RG-277 — dates saisies du 05/01/2021 au 01/12/2026 : mêmes chiffres, libellés et lignes que « Depuis le début ».
- RG-277, RG-288 — dates saisies couvrant tout l'historique, avec une ligne détenue sans cours : « — » pour le portefeuille, comme « Depuis le début », et non un calcul sans elle.
- RG-277 — début à la première opération, mais fin hier : période choisie, règles de la période appliquées.
- RG-278 — première opération exclue du calcul : sa date reste la borne.
- RG-278 — première opération étant une opération sur titres : sa date est la borne.
- RG-278 — fin aujourd'hui acceptée, fin demain refusée ; « aujourd'hui » à 00:30, heure de Paris.
- RG-278 — début égal à la fin : accepté ; début le lendemain de la fin : refusé.
- RG-279 — date vide, « 31/02/2025 », texte quelconque : « Saisissez une date de début valide. » ou « Saisissez une date de fin valide. » ; un texte qui n'est pas une date laisse le champ vide.
- RG-279 — deux dates fausses : un message sous chaque champ, « Les chiffres sont affichés depuis le début. » une seule fois, sous le premier.
- RG-279 — début trop ancien et postérieur à la fin : seul le message sur la première opération est affiché.
- RG-279 — le message est relié à son champ pour les lecteurs d'écran, et la sélection clavier passe sur le premier champ en erreur.
- RG-279 — adresse avec une seule des deux dates : l'autre est traitée comme vide.
- RG-279 — adresse avec un raccourci inconnu, ou qui n'est plus proposé : « Depuis le début », sans message.
- RG-279 — adresse avec un raccourci valable et des dates : le raccourci l'emporte.
- RG-279 — import supprimé rendant le début trop ancien : message, aucune erreur interne ; panneau ouvert à cette adresse : chiffres depuis le début.

Valeurs au début et à la fin :

- RG-280 — ligne non détenue avant les opérations de la date de début : pas de valeur au début, achats du jour comptés.
- RG-280 — ligne entièrement vendue le jour du début : valeur au début comptée, puis la vente.
- RG-280, RG-225 — division de ratio 2 le jour du début, 10 actions détenues la veille : 20 actions au cours d'après la division.
- RG-280, RG-225 — effet d'un événement de titres le jour du début : quantité d'après l'effet.
- RG-280, RG-255, RG-267 — actions reçues le jour du début : pas dans la valeur au début, ajoutées ensuite sans flux.
- RG-280, RG-09 — quantité négative au début : pas de valeur au début.
- RG-281 — vente, achat ou dividende le jour de la fin : comptés, et la quantité est celle d'après.
- RG-281 — ligne non détenue après les opérations de la date de fin : pas de valeur à la fin.
- RG-281 — fin aujourd'hui : même montant et même date que la valeur actuelle, même si les cours n'ont pas été actualisés depuis plusieurs jours.
- RG-281 — fin aujourd'hui et cours plus ancien que la date de début : la valeur à la fin est datée de la date de début ; gain calculé, performance annualisée « — ».
- RG-281 — opération datée après aujourd'hui : comptée comme aujourd'hui si la période finit aujourd'hui, ignorée sinon.
- RG-282 — date un samedi, un jour férié : clôture du dernier jour coté avant.
- RG-282 — date plus récente que le dernier cours conservé : ce dernier cours.
- RG-282, RG-184 — action en dollars : taux du jour du cours retenu, ou du dernier publié avant.
- RG-282, RG-187 — date entre celle de la division et celle publiée en ligne : cours recalé, même valeur que la frise.
- RG-282, RG-189 — division en ligne absente des opérations : valeur calculée avec la quantité détenue ; le motif de RG-249 reste affiché.
- RG-280, RG-282 — période d'un jour, aujourd'hui (« Cette année » le 1er janvier) : même cours au début et à la fin, gain 0,00 € sans opération.
- RG-283 — cours connu, mais aucun taux de change à cette date ou avant : valeur inconnue.
- RG-283, RG-228 — ancien titre rattaché après la date : inconnue ; rattaché ce jour-là ou avant : calculée avec le cours du titre de la ligne.
- RG-283, RG-188 — division sans équivalent en ligne : inconnue pour une date antérieure ou égale ; pour une date postérieure, calculée si le cours retenu est du jour de la division ou d'un jour suivant, inconnue s'il est plus ancien. Exemple : 10 actions divisées par 10 le 15/06/2026, dernier cours conservé de 120,00 € le 29/05/2026, période commençant le 30/06/2026 : « — », et non 12 000,00 €. Même règle pour un effet.
- RG-283 — ligne non détenue à la date sans cours : aucune valeur à connaître, la ligne n'est pas écartée.
- RG-283, RG-219 — événement de titres en attente : valeur calculée sans tenir compte de son effet, mention inchangée.

Chiffres d'une ligne :

- RG-284, RG-95 — opération exclue pendant la période ou avant : ignorée, y compris dans la quantité au début.
- RG-284, RG-84 — capital max engagé : la valeur au début compte comme un achat ouvrant la première période de détention.
- RG-284, RG-85 — ligne avec un seul dividende dans la période : total investi 0,00 €, gain positif, rendement et performance « — ».
- RG-284, RG-256 — 12 Delta reçues de Gamma pendant la période : gain pour Delta, baisse éventuelle dans Gamma ; reçues avant : valeur au début, comme toute action détenue.
- RG-284, RG-13 — période d'un jour sans opération : gain 0,00 €, rendement « 0,00 % », performance annualisée « — ».
- RG-285 — valeur inconnue au début seulement : total perçu et valeur à la fin affichés, le reste « — ».
- RG-285 — valeur inconnue à la fin seulement : total investi et capital max engagé affichés.
- RG-285 — inconnue aux deux dates : seule la date de début est indiquée sous le nom.
- RG-285, RG-84 — ratio manquant : valeurs, gain, rendement, performance, écart et capital max engagé à « — » ; total investi à « — » seulement si la ligne est détenue au début.
- RG-285, RG-288 — ratio manquant sur une ligne soldée qui a un flux dans la période : ligne écartée du portefeuille, même sans valeur au début ni à la fin.
- RG-286, RG-100 — aucun flux ni valeur dans la période : « Aucun flux retenu pour le calcul. »
- RG-286 — fin passée : la dernière ligne s'appelle « Valeur au <fin> ».

Portefeuille et CW8 :

- RG-287 — période d'exactement 365 jours entre le premier et le dernier flux : rendement égal à la performance annualisée.
- RG-287 — période de quelques jours où la performance annualisée n'a pas de solution : le rendement reste calculé.
- RG-287 — tous les flux le même jour : « — ».
- RG-287, RG-15 — tous les flux de même signe, perte totale comprise : « — » pour le portefeuille, alors que le rendement d'une ligne qui a tout perdu est « -100,00 % ».
- RG-287 — ligne achetée puis vendue dans la période, aucune ligne détenue à la fin : calcul jusqu'au dernier flux.
- RG-288 — ligne écartée : absente de tous les chiffres clés, « Total investi » et « Total perçu » compris, et de la comparaison au CW8.
- RG-288 — ligne sans valeur connue mais masquée par la période : ni comptée ni annoncée.
- RG-288, RG-108 — ligne écartée dont le premier flux n'a pas de cours du CW8 : sans effet sur « CW8 à flux identiques ».
- RG-288, RG-293 — ligne écartée dont la valeur au début est connue : absente de « dont <montant> au début de la période ».
- RG-288 — plusieurs lignes écartées : toutes nommées, séparées par des virgules ; un nom final terminé par un point n'en reçoit pas un second (« Beta Corp. »).
- RG-288 — toutes les lignes écartées : tous les chiffres clés à « — », message avec leur nombre et leurs noms.
- RG-288, RG-15 — « Depuis le début » : règle sans effet, une ligne non valorisée donne toujours « — ».
- RG-289 — valeur au début : achète des parts de CW8 au cours de la date de début, ou du dernier jour coté avant.
- RG-289 — ligne non détenue à la fin : parts restantes valorisées à son dernier flux de la période.
- RG-289 — total investi nul, aucun cours du CW8 ou valeur inconnue : mention absente, colonne « Écart avec le CW8 » à « — ».
- RG-289, RG-112, RG-104 — période d'un jour, ou performance annualisée sans solution : « CW8 à flux identiques » affiche « — », mais la mention du panneau et la colonne affichent l'écart si les deux rendements de la ligne sont calculables.
- RG-289, RG-287 — période d'un jour : rendement du portefeuille « — », donc pas de mention dans les chiffres clés, alors que la colonne de chaque ligne a son écart.
- RG-289, RG-104 — premier cours du CW8 postérieur au début : « Cours du CW8 inconnu au <date> » sous « CW8 à flux identiques » si la performance annualisée est calculable ; si elle est « — », « — » seul, comme « Depuis le début ».
- RG-289, RG-103 — écart nul une fois arrondi : sans signe ni couleur.

Liste et panneau :

- RG-290 — ligne vendue le jour du début, ou achetée le jour de la fin : affichée.
- RG-290 — ligne achetée et vendue le même jour dans la période : affichée.
- RG-290 — ligne avec une division ou un événement sans montant dans la période, non détenue : masquée.
- RG-290 — ligne dont toutes les opérations sont exclues : masquée.
- RG-290, RG-74 — 10 lignes, 3 masquées par la période, recherche qui en trouve 2 : « 2 lignes sur 7 ».
- RG-290, RG-75 — recherche d'une ligne masquée par la période : « Aucune ligne ne correspond à votre recherche. », nombre de lignes masquées toujours affiché.
- RG-291, RG-290 — toutes les lignes masquées : seul « Aucune ligne détenue ni opération du <début> au <fin>. » est affiché, sans « <n> lignes masquées : […] », même avec une seule ligne.
- RG-291 — retour à « Depuis le début » : tableau et recherche de nouveau affichés.
- RG-292, RG-26 — ligne détenue à la fin et soldée depuis : rangée avec les lignes détenues.
- RG-292 — ligne détenue aujourd'hui, mais pas à la fin : « Soldée » dans la liste, sans « Cours au <fin> » ; l'en-tête du panneau garde la situation d'aujourd'hui.
- RG-292, RG-88 — période d'un jour : durée « moins d'un jour », comme aujourd'hui ; deux détentions dont une seule dans la période : pas de nombre de périodes.
- RG-293 — aucune action détenue au début : pas de « dont <montant> au début de la période ».
- RG-64 — fin passée, cours de NVIDIA Corp. retenu plus ancien que celui de LVMH : « Cours du <date> » sous la valeur de NVIDIA Corp.
- RG-86, RG-283 — fin passée et valeur inconnue à cette date : « Cours au <fin> » affiche « — », sans date.
- RG-86, RG-282 — fin passée, action en dollars : le cours en devise est recalé comme le cours en euros.
- RG-295, RG-294 — ligne masquée : le rappel « Chiffres du <début> au <fin>. […] » n'est pas affiché, sur la page de secours non plus.
- RG-295, RG-286 — ligne masquée : « Flux retenus pour le calcul » affiche « Aucun flux retenu pour le calcul. »
- RG-295 — ligne masquée ouverte par son adresse : panneau affiché avec le texte, sans erreur.
- RG-295 — toutes les opérations de la période exclues depuis le panneau : la ligne devient masquée, le texte remplace les chiffres clés.
- RG-296, RG-250 — ordre du message des lignes à corriger : selon le statut d'aujourd'hui.
- RG-297 — ligne détenue achetée 2 mois avant la fin d'une période de 3 ans : mention « moins d'un an » pour elle, pas pour le portefeuille.

Conservation :

- RG-298, RG-77 — période conservée après : rechargement, page précédente, « Importer », « Actualiser les cours », tri, recherche, « Effacer la recherche », « Rétablir l'ordre par défaut ».
- RG-298 — conservée après chaque action du panneau : « Exclure », « Réintégrer », « Tout réintégrer », « Marquer comme traité », « Remettre à traiter », annulations, et après chaque saisie en boîte de dialogue ou sur sa page de secours, acceptée, refusée ou annulée.
- RG-298, RG-37 — ligne supprimée entre-temps : liste affichée avec la période.
- RG-298, RG-228 — adresse d'un ancien titre : panneau de sa ligne, même période.
- RG-298 — favori avec « 1 an » ouvert le lendemain : période décalée d'un jour ; favori avec deux dates : inchangée.

## Choix par défaut

Conséquences directes des réponses données, qui touchent un chiffre :

- RG-280 — la valeur au début utilise la clôture de la date de début, et non celle de la veille ; les opérations de ce jour comptent dans la période.
- RG-281 — les opérations du jour de la fin comptent dans la période ; la valeur à la fin est celle d'après ces opérations.
- RG-284 — la valeur au début est incluse dans « Total investi », « Argent net engagé » et « Capital max engagé » : le rendement d'une ligne reste gain ÷ total investi (RG-85).
- RG-292 — la colonne « Durée de détention » ne compte que la période, comme le reste de la liste ; le panneau garde les périodes complètes.

Présentation :

- RG-276 — un raccourci qui remonterait avant la première opération n'est pas proposé.
- RG-278 — opérations exclues comprises pour la première date ; période d'un seul jour acceptée.
- RG-279 — période refusée : chiffres depuis le début et message, sans revenir à la période précédente.
- RG-285 — une ligne sans valeur connue reste dans la liste, avec « — ».
- RG-290 — nombre de lignes masquées indiqué sous le tableau.
- RG-292 — statut et quantité de la liste à la date de fin ; en-tête du panneau à la date d'aujourd'hui.
- RG-293 — colonnes et chiffres clés renommés quand leur sens change.
- RG-296 — message des lignes à corriger toujours calculé sur toutes les lignes.
- RG-297 — « moins d'un an » compté jusqu'à la date de fin, pour ne pas l'afficher sur « 1 an » à cause d'un cours de la veille.
- RG-298 — la période suit le tri et la recherche ; « Lignes » dans le menu revient à « Depuis le début ».

## Questions ouvertes

Aucune.

## Décisions

- 01/01/2027 — période choisie à l'accueil, appliquée aux chiffres du portefeuille, à la liste et aux chiffres clés des panneaux (donneur d'ordre)
- 01/01/2027 — action déjà détenue comptée pour sa valeur à la date de début (donneur d'ordre)
- 01/01/2027 — rendement de la période et performance annualisée affichés tous les deux (donneur d'ordre)
- 01/01/2027 — lignes ni détenues ni concernées par un dividende pendant la période masquées (donneur d'ordre)
- 01/01/2027 — valeur d'une ligne inconnue au début ou à la fin : portefeuille calculé sans elle, avec un message, RG-288 (donneur d'ordre, round 1)
- 01/01/2027 — rendement de la période du portefeuille : même calcul que la performance annualisée, sans le ramener à un an, RG-287 (donneur d'ordre, round 1)
- 01/01/2027 — colonne « Écart avec le CW8 » sur une période choisie : écart entre les rendements de la période, RG-112 et RG-289 (donneur d'ordre, round 1)
- 01/01/2027 — écart avec le CW8 sur une période : affiché dès que les deux rendements sont calculables, même sans performance annualisée, RG-112 et RG-289 (analyste)
- 01/01/2027 — durée nulle : libellé actuel « moins d'un jour » conservé, RG-292 (analyste)
- 01/01/2027 — autres règles et choix par défaut ci-dessus (analyste)
- 01/01/2027 — proposition validée, choix par défaut compris (donneur d'ordre)
- 01/01/2027 — toutes les lignes masquées : leur nombre n'est pas affiché, RG-291 (analyste)
- 01/01/2027 — panneau d'une ligne masquée : rappel de la période non affiché, son texte donnant déjà les dates, RG-294 et RG-295 (analyste)
- 01/01/2027 — performance annualisée « — » et cours du CW8 manquant : « — » seul, sans « Cours du CW8 inconnu au <date> », ordre actuel de RG-104 conservé (analyste)
- 01/01/2027 — division ou effet sans équivalent en ligne et postérieur au cours retenu : valeur inconnue, même pour une date postérieure, RG-283 (donneur d'ordre, round 2)
