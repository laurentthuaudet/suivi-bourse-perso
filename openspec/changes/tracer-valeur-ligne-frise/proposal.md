# Tracer la valeur de la ligne sur la frise

**Statut : VALIDÉE le 09/12/2026**

## Why

La frise d'une ligne (RG-166 à RG-176) montre l'argent net engagé et la valeur quotidienne du même argent placé en CW8, mais la ligne n'y apparaît qu'en un point final, sa valeur actuelle (RG-172) : seul son dernier cours est conservé (RG-16). On ne voit donc pas comment l'investissement a évolué face au CW8 entre l'achat et aujourd'hui. Le donneur d'ordre demande, « comme évolution de la frise, [de] représenter par une ligne différente l'évolution du prix de l'investissement fait ». C'est la « piste C » remise à plus tard lors de l'exploration du 09/12/2026.

## What Changes

- **Frise** : nouvelle courbe « Valeur de la ligne », d'une couleur distincte, sur les périodes de détention : quantité détenue chaque jour × cours de clôture du jour, en euros (RG-177). Elle vaut zéro entre deux périodes, rejoint le point « Valeur actuelle » pour une ligne détenue et se compare directement à la courbe du placement CW8, qui reçoit les mêmes flux.
- Courbe non tracée, avec un message, si un cours ou un taux de change manque au début de la détention (RG-178), ou si une division d'actions n'a pas de ratio (RG-179).
- Divisions d'actions contrôlées face à celles publiées par Yahoo : division de même ratio à 7 jours près recalée sur la date du courtier (RG-187) ; division du courtier introuvable chez Yahoo, courbe retirée avec un message (RG-188) ; division de Yahoo absente des opérations, courbe tracée avec un message d'alerte (RG-189). Les divisions publiées par Yahoo sont conservées (RG-190).
- Infobulle des courbes (RG-173) et légende (RG-176) complétées de « Valeur de la ligne ».
- **Cours** : chaque « Actualiser les cours » récupère et conserve désormais l'historique des cours de clôture quotidiens de chaque ligne, détenue ou soldée, tels que cotés chaque jour, en ne demandant que les jours manquants, comme pour le CW8 (RG-180) ; remontée vers le passé (RG-181) ; rechargement complet tous les 90 jours (RG-182) ou sur rupture de plus de 20 % ou changement de devise (RG-185) ; échec silencieux (RG-183) ; demande sans résultat (action inconnue, aucun cours assez ancien) renouvelée seulement au bout de 90 jours (RG-186).
- Conversion en euros de chaque cours au taux de change de référence de son jour (RG-184).
- Aucun calcul existant ne change : valeur actuelle, performances, comparaison au CW8 et chiffres clés restent calculés comme aujourd'hui, à partir du dernier cours (RG-11, RG-16).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : ajout de RG-177 (valeur de la ligne sur la frise), RG-178 (cours ou taux manquant), RG-179 (division sans ratio), RG-187 (division recalée sur la date du courtier), RG-188 (division introuvable chez Yahoo), RG-189 (division de Yahoo absente des opérations) ; modification de RG-173 (infobulle des courbes) et RG-176 (légende).
- `03-cours-en-ligne` : ajout de RG-180 (historique des cours d'une ligne), RG-181 (remontée vers le passé), RG-182 (rechargement complet périodique), RG-183 (historique indisponible), RG-184 (conversion en euros de l'historique), RG-185 (rechargement sur rupture), RG-186 (demande sans résultat espacée), RG-190 (divisions publiées par la source des cours). RG-16 à RG-18 inchangées.

## Impact

Détail technique : `design.md` (lead tech, D1 à D10).

- **Schéma** : quatre nouvelles conservations, migration réversible : cours cotés quotidiens par ligne, dans leur devise (environ 3 200 jours cotés pour une ligne entrée en 2009, 130 000 à 180 000 cours pour 40 lignes, une dizaine de Mo) ; état de l'historique de chaque ligne (devise, date du dernier rechargement complet, jour couvert, et date de la dernière demande sans résultat, RG-186) ; taux de change quotidiens de la BCE par devise (environ 4 600 par devise) ; divisions d'actions publiées par Yahoo pour chaque ligne, avec leur date et leur ratio (quelques-unes par ligne au plus, RG-190).
- **Données** : aucune perte ni réécriture des données existantes ; le dernier cours de chaque ligne (RG-16) reste conservé et utilisé comme aujourd'hui. Un rechargement complet efface puis réinscrit l'historique de la ligne (RG-182) ; l'historique d'une ligne disparaît avec elle (RG-32) ; tous deux sont récupérables de nouveau auprès de Yahoo.
- **Cours tels que cotés** : Yahoo publie des cours corrigés de toutes les divisions jusqu'à aujourd'hui ; le cours coté chaque jour est reconstitué avec les divisions publiées par Yahoo, chaque demande allant donc jusqu'au jour même (design D1). Les deux risques relevés par le lead tech sont traités par la décision du donneur d'ordre (round 2) : une division datée différemment par le courtier et par Yahoo, à 7 jours près, est recalée sur la date du courtier (RG-187) ; une division du courtier sans équivalent chez Yahoo, y compris quand Yahoo corrige ses cours sans publier la division, retire la courbe (RG-188). Le design doit être complété (conservation des divisions de Yahoo, recalage au calcul de la courbe, D1, D2, D8). Aucun chiffre clé n'est touché : seule la courbe l'est.
- **Mise en service** : la frise n'affiche pas la courbe tant que l'historique n'est pas chargé (message de RG-178). La première actualisation demande à Yahoo l'historique complet de chaque ligne, détenue ou soldée (environ 155 Ko compressés par ligne de 2009, environ 6 Mo pour 40 lignes), en parallèle des derniers cours : une partie des lignes peut ne pas aboutir dans le délai de 10 s, et reprendre aux actualisations suivantes ; en cas de limitation par Yahoo, un dernier cours peut aussi échouer ce jour-là (message de RG-17, comme aujourd'hui). Même volume tous les 91 jours, les rechargements des lignes chargées le même jour tombant le même jour.
- **Dépendance** : même source (Yahoo Finance, non officielle). En routine, une petite demande de plus par ligne détenue (quelques jours, 1 à 2 Ko), distincte de celle du dernier cours pour qu'un historique en échec ne fasse pas échouer le cours actuel (design D5) ; une ligne soldée n'est plus demandée une fois couverte ; une remontée porte jusqu'au jour même, donc vaut un historique complet. Taux de change : BCE, source de RG-18, une série par devise, complétée à chaque actualisation.
- **Performance** : environ une seconde de plus par actualisation courante ; panneau : deux lectures de plus et environ 40 Ko de données de plus pour une ligne de 2009.
- **Code** : fournisseurs Yahoo (historique) et BCE (série de taux), généralisation du plan d'historique du CW8 sans changement de son comportement, actualisation, quantité détenue jour par jour, calcul et dessin de la frise, styles des deux thèmes ; tests unitaires, fonctionnels et navigateur ciblés (`FriseLigneTest|ThemeTest`).

## Cas limites

- RG-177 — achat de 2 actions le 02/01/2025, clôture 500,00 € : 1 000,00 € ce jour-là ; clôture 550,00 € le 03/03/2025 : 1 100,00 €.
- RG-177 — jour non coté (samedi, férié) : valeur au cours du dernier jour coté avant, à la quantité détenue ce jour-là.
- RG-177 — achat un samedi : la valeur change au samedi, au cours du vendredi.
- RG-177 — achat et vente le même jour : quantité à la fin du jour, après les deux.
- RG-177 — vente totale : la courbe vaut zéro à partir du jour de la vente.
- RG-177 — vente totale puis rachat : zéro entre les deux périodes, reprise au rachat.
- RG-177 — vente partielle : la valeur baisse de la quantité vendue ce jour-là.
- RG-177 — transfert entrant : compte comme un achat dans la quantité.
- RG-177 — dividende : ne modifie pas la courbe (cours non corrigé des dividendes).
- RG-177 — division d'actions de ratio 10 le 10/06/2024 : quantité × 10 ce jour-là, cours tel que coté (divisé par 10 environ) : pas de saut de la courbe.
- RG-177 — achat daté du jour d'une division : quantité non multipliée (RG-09).
- RG-177 — opération exclue (RG-95) : ignorée dans la quantité ; un achat exclu peut décaler le début de la courbe.
- RG-177 — ligne détenue valorisée : la courbe s'arrête à la date de la valeur actuelle et y vaut exactement la valeur actuelle, même si cette date est celle du dernier achat (RG-11).
- RG-177 — ligne détenue, dernier cours lu en pleine séance : le dernier jour vaut la valeur actuelle, pas la clôture de la veille.
- RG-177 — ligne détenue sans valeur actuelle mais avec un historique conservé : courbe jusqu'au plus récent cours conservé, ou au dernier flux retenu s'il est plus récent.
- RG-177 — ligne soldée : courbe jusqu'à la fin de l'axe, à zéro après la vente totale.
- RG-177 — ligne soldée avec dividende perçu après la vente totale : zéro jusqu'au dividende, fin de l'axe.
- RG-177 — quantité devenue négative (ventes supérieures aux achats retenus) : hors période de détention (RG-87), la courbe vaut zéro.
- RG-177 — axe étendu à 30 jours vers le passé (RG-166) : pas de courbe avant le premier jour de détention.
- RG-177 — action cotée à Londres en pence : cours ramené en livres, puis converti en euros.
- RG-177 — ligne de 4 500 jours : courbe complète, sans sous-échantillonnage visible dans les infobulles.
- RG-178 — aucun cours conservé (cours jamais actualisés depuis la mise en service) : message avec la date du premier jour de détention.
- RG-178 — historique de Yahoo commençant après le premier achat : message avec la date de ce premier achat, courbe non tracée.
- RG-178 — trou de plusieurs jours au milieu de l'historique : courbe tracée au dernier cours connu avant, sans message.
- RG-178 — action inconnue de Yahoo (symbole et code ISIN) : message, courbe non tracée ; le reste de la frise est tracé.
- RG-178 — action hors euro sans taux de change connu à une date de détention ou avant : message de taux, courbe non tracée.
- RG-178 — cours et taux manquants tous deux : seul le message de cours est affiché.
- RG-178 — courbe non tracée : pas de « Valeur de la ligne » dans la légende ni dans l'infobulle ; message placé après celui de RG-171 s'il est aussi affiché.
- RG-179 — division sans ratio : courbe non tracée, message de saisie du ratio, qui prime sur celui de RG-178.
- RG-179 — division sans ratio exclue (RG-95) : courbe tracée.
- RG-173 — survol d'un jour hors période de détention, après la première : « Valeur de la ligne : 0,00 € ».
- RG-173 — survol d'un jour antérieur au premier jour de détention : pas de ligne « Valeur de la ligne ».
- RG-173 — survol d'un jour après la valeur actuelle (ligne détenue, jusqu'à aujourd'hui) : pas de ligne « Valeur de la ligne ».
- RG-173 — courbe non tracée (RG-178, RG-179) : pas de ligne « Valeur de la ligne ».
- RG-176 — légende avec la courbe : « Valeur de la ligne » entre « Argent net engagé » et « CW8 à flux identiques ».
- RG-180 — première actualisation, plus ancienne opération le samedi 01/02/2020 : cours du vendredi 31/01/2020 au jour même.
- RG-180 — actualisation suivante : seuls le dernier jour conservé, remplacé, et les jours suivants sont demandés.
- RG-180 — ligne soldée, cours conservés jusqu'à sa dernière opération : aucune demande.
- RG-180 — dernière opération d'une ligne soldée exclue : elle compte pour la fin de la période demandée.
- RG-180 — ligne soldée dont la dernière opération tombe un samedi : couverte dès qu'une demande a abouti jusqu'à ce jour, sans cours ce jour-là ; plus redemandée.
- RG-180 — ligne soldée vendue le jour même, cours lu en pleine séance : redemandée une fois à l'actualisation d'un jour suivant, puis plus jamais.
- RG-180 — ligne soldée dont l'historique s'arrête avant sa dernière opération : demande du dernier jour conservé à sa dernière opération.
- RG-180 — ligne soldée puis rachetée : redevient détenue, demandée jusqu'au jour même.
- RG-180 — ligne sans symbole : action retrouvée par son code ISIN, comme pour son cours actuel.
- RG-180 — plus ancienne opération de la ligne exclue : elle compte pour la période demandée.
- RG-180 — réponse lisible ne contenant aucun cours dans la période demandée : sans résultat (RG-186), pas un échec ; seules une source injoignable ou une réponse illisible sont un échec (RG-183).
- RG-180 — jour renvoyé sans cours de clôture : traité comme non coté.
- RG-180 — division d'actions publiée par Yahoo après coup : les cours conservés restent ceux cotés chaque jour, sans correction.
- RG-180 — division de ratio 10 du 10/06/2024 publiée par Yahoo : cours du 07/06/2024 conservé à environ 1 208 USD (coté), pas 120,89 USD (corrigé).
- RG-180 — deux divisions successives, ou un regroupement (ratio inférieur à 1) : chaque cours reconstitué avec toutes les divisions postérieures à son jour.
- RG-180 — cours corrigé des dividendes publié par Yahoo : jamais utilisé.
- RG-187 — division du courtier le 12/03/2025, de Yahoo le 10/03/2025, même ratio 2 : les 10 et 11/03, cours coté multiplié par 2 ; aucune marche.
- RG-187 — division du courtier le 10/03/2025, de Yahoo le 12/03/2025, même ratio 2 : les 10 et 11/03, cours coté divisé par 2 ; aucune marche.
- RG-187 — même date des deux côtés (NVIDIA, 10/06/2024) : aucun recalage.
- RG-187 — écart de 7 jours exactement : recalage ; 8 jours : pas d'équivalent (RG-188 et RG-189).
- RG-187 — écart compté en jours calendaires, week-ends compris.
- RG-187 — ratio du courtier 1,5, Yahoo 3:2 : même ratio ; ratio 10 contre 5:1 : ratios différents, pas d'équivalent.
- RG-187 — regroupement (ratio 0,1, Yahoo 1:10) : recalé comme une division.
- RG-187 — deux divisions de Yahoo de même ratio à 7 jours près d'une division du courtier : la plus proche en date est retenue, la plus ancienne à écart égal ; l'autre relève de RG-189.
- RG-187 — deux divisions du courtier à 7 jours près d'une même division de Yahoo : la plus proche lui est associée, l'autre relève de RG-188.
- RG-187 — ratio de la division modifié par l'utilisateur (RG-24) : le recalage et les contrôles sont refaits à l'ouverture suivante du panneau, sans actualiser les cours.
- RG-187 — division exclue (RG-95) : ignorée ; une division de Yahoo de même date relève alors de RG-189.
- RG-187 — recalage limité à la courbe : les cours conservés, la quantité détenue et la valeur actuelle sont inchangés.
- RG-188 — division du courtier sans équivalent chez Yahoo : courbe retirée, message avec sa date ; points, escalier, courbe CW8 et valeur actuelle tracés.
- RG-188 — Yahoo a corrigé ses cours sans publier la division : courbe retirée (même cas).
- RG-188 — même date, ratios différents (courtier 10, Yahoo 20) : courbe retirée ; la division de Yahoo n'ajoute pas de message (RG-189 non affiché quand RG-188 l'est).
- RG-188 — division du courtier postérieure au dernier jour d'historique conservé (cours pas encore actualisés) : courbe retirée jusqu'à l'actualisation qui obtient la division de Yahoo.
- RG-188 — deux divisions du courtier sans équivalent : un seul message, à la date de la plus ancienne.
- RG-188 — division sans ratio : message de RG-179 seul ; aucun cours conservé : message de RG-178 seul.
- RG-188 — courbe retirée : pas de « Valeur de la ligne » dans la légende ni dans l'infobulle.
- RG-189 — division de Yahoo absente de l'export du courtier : courbe tracée selon la quantité détenue, avec une marche visible à sa date, et message d'alerte sous la frise.
- RG-189 — division de Yahoo datée hors période de détention (entre deux périodes, avant le premier achat) : aucun message.
- RG-189 — division de Yahoo datée le jour d'une vente totale, sans équivalent chez le courtier : message affiché (le jour de fin compte dans la période) ; datée le lendemain : aucun message.
- RG-189 — division de Yahoo datée le jour du premier achat : message affiché.
- RG-189 — division de Yahoo antérieure à la plus ancienne opération mais dans la marge de récupération : aucun message.
- RG-189 — division du courtier exclue par l'utilisateur et publiée par Yahoo : message affiché.
- RG-189 — deux divisions de Yahoo sans équivalent : un seul message, à la date de la plus ancienne.
- RG-189 — message placé après ceux de RG-171 et RG-178 ; jamais affiché avec celui de RG-188 ou RG-179, la courbe n'étant alors pas tracée.
- RG-190 — division publiée par Yahoo depuis la dernière actualisation : obtenue avec le présent, conservée.
- RG-190 — rechargement complet : les divisions conservées de la ligne sont remplacées par celles de la réponse ; une division absente de la réponse disparaît.
- RG-190 — ligne supprimée avec son import : ses divisions de Yahoo disparaissent avec elle.
- RG-190 — division publiée avant la période demandée (avant la plus ancienne opération moins la marge) : non conservée.
- RG-190 — division illisible dans la réponse (ratio absent, nul ou négatif) : toute la réponse compte comme un échec (RG-183), rien n'est conservé pour cette ligne, redemandée au clic suivant.
- RG-190 — division que Yahoo retire ou redate après coup : cours et divisions conservés restent en l'état jusqu'au rechargement périodique (RG-182) ou à une rupture (RG-185).
- RG-180, RG-187 — les cours conservés sont reconstitués avec les divisions de Yahoo, à leurs dates de Yahoo ; le recalage sur la date du courtier n'intervient qu'au calcul de la courbe.
- RG-180 — aucune opération importée : rien n'est demandé.
- RG-181 — opération plus ancienne que l'historique conservé de la ligne : remontée jusqu'à la veille du plus ancien cours conservé.
- RG-181 — remontée en échec : silencieuse, retentée à l'actualisation suivante.
- RG-181 — remontée : demandée jusqu'au jour même (design D1), seuls les jours manquants sont conservés.
- RG-182 — dernier rechargement complet de la ligne il y a exactement 90 jours : pas de rechargement ; 91 jours : rechargement.
- RG-182 — jour conservé absent de la réponse du rechargement : il n'est plus conservé.
- RG-182 — rechargement en échec : historique conservé inchangé, date du rechargement inchangée, retenté au clic suivant, sans message.
- RG-182 — rechargement ne renvoyant qu'une partie de l'historique : il remplace tout l'historique et compte comme fait.
- RG-182 — première demande d'une ligne sans cours conservé, détenue ou soldée : compte comme un rechargement complet et le date.
- RG-182 — ligne soldée : jamais rechargée périodiquement.
- RG-182 — lignes chargées le même jour à la mise en service : leurs rechargements tombent le même jour, 91 jours plus tard.
- RG-185 — écart de 20 % exactement sur le dernier jour conservé : pas de rechargement ; 20,01 % : rechargement ; à la hausse comme à la baisse.
- RG-185 — devise de la réponse différente de celle conservée (changement de place de cotation) : rechargement complet dans la nouvelle devise.
- RG-185 — rechargement déclenché puis en échec : aucun cours historique de cette ligne obtenu lors de cette actualisation n'est conservé ; son dernier cours (RG-16) l'est ; la rupture est de nouveau détectée au clic suivant.
- RG-185 — réponse ne contenant pas le dernier jour conservé : pas de comparaison, pas de rechargement.
- RG-185 — division d'actions publiée par Yahoo depuis la dernière actualisation : le cours coté du dernier jour conservé est inchangé, pas de rupture.
- RG-185 — ligne soldée : jamais de rupture, elle n'est plus demandée.
- RG-185 — rechargement périodique déjà dû la même fois : un seul rechargement.
- RG-186 — action inconnue de Yahoo (ni symbole ni code ISIN trouvés) : demande renouvelée au bout de 91 jours, pas avant ; courbe absente (RG-178).
- RG-186 — opération antérieure au premier cours publié par Yahoo : remontée renouvelée au bout de 91 jours ; courbe absente (RG-178).
- RG-186 — import d'une opération encore plus ancienne pendant l'attente : pas de nouvelle remontée avant la fin des 90 jours.
- RG-186 — source injoignable, délai dépassé, limitation de débit ou réponse illisible : renouvelée au clic suivant (RG-183).
- RG-186 — action inconnue : réponse « introuvable » de Yahoo, ou recherche par code ISIN sans action ; toute autre erreur de Yahoo compte comme un échec (RG-183).
- RG-186 — réponse lisible ne contenant aucun cours : sans résultat, comme une action inconnue.
- RG-186 — remontée sans résultat en attente : les jours récents restent demandés et conservés à chaque actualisation.
- RG-186 — remontée sans résultat en attente et rechargement périodique dû (RG-182) : le rechargement a lieu ; s'il n'a toujours aucun cours assez ancien, l'attente de 90 jours repart.
- RG-186 — demande obtenant enfin un cours au plus tard le jour de la plus ancienne opération : l'attente est levée.
- RG-186 — Yahoo renvoie par erreur « introuvable » un jour donné : la ligne n'est redemandée que 91 jours plus tard (contrepartie acceptée).
- RG-186 — remontée sans résultat, présent obtenu : le présent est conservé.
- RG-183 — historique en échec, cours actuel obtenu : « Cours actualisés : <n> sur <total>. » inchangé, aucun message de plus.
- RG-183 — historique et cours actuel en échec : seul le message de RG-17.
- RG-183 — historique d'une ligne soldée en échec : aucun message.
- RG-184 — cours en dollars du 02/01/2025, taux du jour 1,04 dollar pour 1 euro : cours divisé par 1,04.
- RG-184 — taux non publié le jour du cours (week-end, férié BCE) : dernier taux publié avant.
- RG-184 — devise sans taux publié par la BCE : courbe non tracée (RG-178).
- RG-37, RG-32 — ligne supprimée avec son import : son historique de cours est supprimé ; réimportée, il est récupéré de nouveau.
- RG-91 — changement de thème panneau ouvert : la courbe est redessinée dans le nouveau thème.
- RG-68 — thème sombre : couleur de la courbe distincte de celle du CW8, contraste d'au moins 3 pour 1 avec le fond.

## Choix par défaut

- RG-177 — courbe pleine en fines marches (constante jusqu'au jour coté suivant), comme celle du CW8, d'une couleur propre à chaque thème et distincte du CW8.
- RG-177 — zéro tracé entre deux périodes et après une vente totale, plutôt qu'une interruption : la courbe reste comparable au placement CW8, qui continue.
- RG-177 — ligne détenue : la courbe s'arrête au point « Valeur actuelle », pas à aujourd'hui.
- RG-177 — quantité de RG-09 avec les ratios saisis par l'utilisateur et sans les opérations exclues ; cours tels que cotés chaque jour, ni corrigés des divisions ultérieures ni des dividendes.
- RG-178 — tout ou rien : pas de courbe partielle si le début de la détention n'a pas de cours ; un trou au milieu de l'historique est comblé par le dernier cours connu.
- RG-179 — division sans ratio : courbe non tracée, comme les périodes de détention (RG-89).
- RG-173, RG-176 — « Valeur de la ligne » placée avant « CW8 à flux identiques », la ligne puis son point de comparaison.
- RG-180 — jour d'un cours : celui de la place de cotation ; « jour même » : celui de Paris (comme RG-106).
- RG-180 — ligne soldée : historique demandé jusqu'à sa dernière opération, puis plus jamais, hors remontée (RG-181).
- RG-182, RG-185 — mêmes seuils que le CW8 (90 jours, écart de plus de 20 %), comptés ligne par ligne ; lignes soldées exclues du rechargement périodique et de la rupture.
- RG-182 — rechargement complet au sens strict : l'historique de la ligne est effacé puis réinscrit, un jour absent de la réponse disparaît (au contraire du CW8, RG-159), pour qu'aucun cours d'une ancienne devise ou mal reconstitué ne subsiste.
- RG-182 — aucun plafond du nombre d'historiques complets demandés par actualisation : les lignes non abouties reprennent au clic suivant ; à revoir seulement si, après mise en service, des derniers cours échouent (RG-17) à cause des historiques.
- RG-185 — changement de devise de cotation traité comme une rupture.
- RG-180 — dernière opération d'une ligne soldée : exclues comprises, comme la plus ancienne ; ligne soldée couverte quand une demande a abouti jusqu'à sa dernière opération, même sans cours ce jour-là ; un jour n'est couvert qu'à partir du lendemain.
- RG-183 — échec de l'historique silencieux, comme la remontée du CW8 (RG-107) : le message de RG-178 signale déjà une courbe absente, et l'échec est retenté à chaque actualisation.
- RG-186 — « sans résultat » : action introuvable chez Yahoo, recherche par code ISIN vide, ou réponse lisible sans cours assez ancien ; toute autre erreur (réseau, délai, limitation de débit, réponse ou division illisible) est un échec renouvelé au clic suivant. L'attente suspend la demande complète et la remontée, pas les jours récents ni le rechargement périodique.
- RG-186 — une demande qui aboutit sans résultat utile (action inconnue, aucun cours assez ancien) n'est renouvelée qu'au bout de 90 jours, contrairement à la remontée du CW8 (RG-158) : chaque demande d'une ligne portant jusqu'au jour même (design D1), la renouveler à chaque clic coûterait un historique complet par clic, indéfiniment. Moins de demandes à Yahoo, aucun chiffre changé ; une donnée ancienne ajoutée par Yahoo apparaît au plus 90 jours plus tard.
- RG-187 — fenêtre de 7 jours calendaires, bornes comprises ; même ratio au millionième près (ratio de Yahoo = numérateur ÷ dénominateur) ; une division d'un côté s'associe au plus à une de l'autre, la plus proche en date, la plus ancienne à écart égal.
- RG-187 — recalage fait au calcul de la courbe, à l'ouverture du panneau, pas dans les cours conservés : un ratio saisi ou modifié s'applique sans actualiser les cours.
- RG-188 — une division du courtier postérieure au dernier jour d'historique conservé compte comme introuvable : courbe retirée jusqu'à l'actualisation suivante, plutôt qu'une courbe faussée sur ses derniers jours.
- RG-188 — ordre des messages : RG-179, puis RG-178, puis RG-188 ; un seul de ces trois, à la date la plus ancienne concernée.
- RG-189 — division de Yahoo sans équivalent chez le courtier : courbe tracée selon la quantité détenue, cohérente avec la valeur actuelle et les chiffres clés, avec un message d'alerte sur l'export incomplet, plutôt que retirée : l'erreur vient des opérations importées, et la retirer masquerait le signal ; seules les divisions datées pendant une période de détention, jour de début et jour de fin compris (vente totale), sont signalées.
- RG-184 — même source de taux que RG-18 (BCE), taux de chaque jour.
- RG-32 — l'historique d'une ligne supprimée est supprimé avec elle.

## Questions ouvertes

Aucune.

## Décisions

- 09/12/2026 — courbe : « Valeur détenue », chaque jour quantité détenue × cours du jour, en euros, finissant sur le point « Valeur actuelle », à zéro entre deux périodes de détention (donneur d'ordre, round 1, RG-177).
- 09/12/2026 — historique : « À l'actualisation », conservé et complété à chaque « Actualiser les cours » par les seuls jours manquants, comme le CW8 : remontée, rechargement tous les 90 jours ou si écart de plus de 20 % (donneur d'ordre, round 1, RG-180 à RG-183).
- 09/12/2026 — lignes soldées : « Oui », courbe sur leurs périodes passées, historique demandé une fois jusqu'à la dernière opération ; action inconnue de Yahoo : courbe absente, avec un message (donneur d'ordre, round 1, RG-178, RG-180).
- 09/12/2026 — devises : « Taux du jour », taux de la BCE de chaque jour, une série historique par devise (donneur d'ordre, round 1, RG-184).
- 09/12/2026 — RG-182 scindée : rechargement périodique (RG-182), rechargement sur rupture, étendu au changement de devise (RG-185) ; rechargement complet au sens strict, l'historique de la ligne étant effacé puis réinscrit (analyste, sur design D2 et D7 du lead tech).
- 09/12/2026 — demande du dernier cours non fusionnée avec celle de l'historique : une petite demande de plus par ligne détenue (lead tech, design D5 ; sans effet sur les règles).
- 09/12/2026 — RG-186 ajoutée : demande sans résultat (action inconnue, aucun cours assez ancien) renouvelée au bout de 90 jours seulement, plutôt que posée au donneur d'ordre : elle réduit les demandes à Yahoo sans changer aucun chiffre (analyste, sur question 2 du lead tech).
- 09/12/2026 — pas de plafond d'historiques complets par actualisation ; ligne soldée couverte et « dernière opération » exclues comprises (analyste, choix par défaut, sur questions 3 et 4 du lead tech).
- 09/12/2026 — question 1 (divisions) posée au donneur d'ordre, round 2 ; défaut appliqué en attendant : accepter (analyste, sur risques du design D1).
- 09/12/2026 — divisions : « Aligner et contrôler », une division de Yahoo à 7 jours près et de même ratio est recalée sur la date du courtier ; une division du courtier sans équivalent chez Yahoo retire la courbe, avec un message ; les divisions de Yahoo sont conservées (donneur d'ordre, round 2, RG-187, RG-188, RG-190). Remplace le choix par défaut « aucune correction automatique ».
- 09/12/2026 — division de Yahoo sans équivalent chez le courtier : courbe tracée selon la quantité détenue, avec un message d'alerte (analyste, niveau 2, RG-189) : aucun chiffre ne change, la courbe restant cohérente avec la valeur actuelle déjà affichée.
- 09/12/2026 — RG-189 : une division de Yahoo datée le jour d'une vente totale est « pendant une période de détention » et signalée (analyste, niveau 2, sur question du lead tech).
- 09/12/2026 — RG-186 précisée : l'attente de 90 jours suspend la demande complète et la remontée, pas les jours récents ni le rechargement périodique ; la limitation de débit est un échec (analyste, alignement sur le design D3 et D5).
- 09/12/2026 — proposition validée, sans veto sur les choix par défaut (donneur d'ordre).
- 09/12/2026 — cas limite RG-180 « réponse sans aucun cours » reformulé pour concorder avec RG-186 et le choix par défaut sur « sans résultat », sans changement de règle (analyste, sur remarque C12 du contrôleur).
