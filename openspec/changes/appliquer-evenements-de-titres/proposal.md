# Donner leur effet aux événements de titres

**Statut : VALIDÉE le 28/12/2026**

## Why

Les événements de titres (fusion, regroupement, scission, change, place boursière) sont importés sans effet : après l'un d'eux, la quantité, la valeur et la performance d'une ligne peuvent être fausses, et un titre qui change de code ISIN reste coupé en deux lignes. L'utilisateur doit pouvoir saisir ce qui s'est passé, une fois par événement, pour obtenir des chiffres justes et faire disparaître l'avertissement.

## What Changes

Première des deux étapes décidées par le donneur d'ordre :

- **Effet d'un événement** (RG-224, RG-225) : l'utilisateur saisit le nombre d'actions après l'événement, tel qu'il figure chez son courtier. Ce nombre tient compte des rompus, ce qu'un ratio ne fait pas.
- **Rattachement** (RG-226 à RG-230, RG-243) : l'ancien titre est rattaché au nouveau, depuis l'événement ou sans événement ; les deux ne forment plus qu'une ligne. Rien n'est effacé : annuler rétablit les deux lignes.
- **Événement traité** (RG-232) : un événement sans effet, ou en double, est marqué comme traité en un clic.
- **Avertissement** (RG-223, RG-231) : il ne vise plus que les événements en attente ; une mention distincte signale un nombre d'actions à vérifier.
- **Réintégration groupée** (RG-235) : « Tout réintégrer » annule en un clic les exclusions d'une ligne.
- **Cours et frises** (RG-236, RG-237, RG-239) : seul le cours du titre actuel est utilisé ; la courbe de la valeur n'est pas tracée pour une ligne qui a un ancien titre.

Hors périmètre, prévu à la **seconde étape** (changement suivant) :

- les actions reçues lors d'une scission : nouvelle ligne ou ligne existante, quantité reçue, rompus. Il est déjà décidé que le prix d'achat ne sera pas réparti : l'ancien titre le garde en entier, et le titre reçu affiche « — » en performance faute de prix d'achat ;
- le rattachement à un titre qui n'a encore aucune ligne. D'ici là, il devient possible dès l'import de la première opération du nouveau titre.

D'ici à la seconde étape, une scission reste signalée. Elle peut être marquée comme traitée, notamment pour ses lignes en double.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : ajout de RG-240 ; modification de RG-31, RG-32 et RG-216 (renommée « Événements de titres »).
- `02-performance-lignes` : ajout de RG-223 à RG-238, RG-242 et RG-243 ; modification de RG-09, RG-37, RG-73, RG-93, RG-204, RG-219 et RG-220.
- `03-cours-en-ligne` : ajout de RG-239.
- `07-objectifs-cours` : ajout de RG-241.

## Cas limites

Saisie :

- RG-224, RG-234 — nombre vide, 0, négatif, illisible, arrondi à 0 à 6 décimales ou de plus de 12 chiffres avant la virgule : refusé, « Le nombre d'actions doit être un nombre strictement positif. »
- RG-224 — nombre avec virgule ou point, décimales comprises : accepté, comme un ratio de division.
- RG-224 — nombre identique à la quantité détenue avant, « Même titre » : accepté ; aucun chiffre ne change et l'événement n'est plus en attente.
- RG-227, RG-234 — date vide, illisible ou future : refusée ; date du jour : acceptée.
- RG-234 — titre absent de la liste, supprimé ou rattaché entre-temps : refusé, « Choisissez un titre de la liste. »
- RG-234 — quantité avant l'événement nulle ou négative : refusé, « Aucune action détenue avant le <date>. […] »
- RG-234 — plusieurs erreurs : toutes affichées, chacune sous son champ.
- RG-234 — « Aucune action détenue avant le <date>. […] » : sous « Date du changement » pour un rattachement sans événement, en haut de la boîte depuis un événement, qui n'a pas de champ de date.
- RG-227, RG-234 — « Nouveau titre » s'ouvre sur un choix vide ; enregistré ainsi : refusé, « Choisissez un titre de la liste. »
- RG-224, RG-227 — page expirée : « La page a expiré : rechargez-la puis recommencez. », rien n'est enregistré.
- RG-224 — « Modifier l'effet » : champs préremplis, quantité avant l'événement recalculée ; changer le titre remplace le rattachement.
- RG-224 — « Scission ou distribution de BSA » et sa contre-passation : pas de bouton « Saisir l'effet », seulement « Marquer comme traité ».
- RG-93, RG-224 — événement dont l'effet est saisi : pas de bouton « Exclure » ; une demande d'exclusion envoyée d'une page ancienne relève de RG-238.
- RG-224, RG-232 — événement exclu : ni « Saisir l'effet », ni « Marquer comme traité » ; réintégré, il retrouve son état d'avant l'exclusion.
- RG-232 — événement marqué comme traité : « Saisir l'effet » reste possible et remplace la marque.
- RG-232 — événement traité avec montant : son montant reste un flux (RG-217).

Quantités :

- RG-225 — division et effet le même jour : la division d'abord, puis l'effet.
- RG-224, RG-225 — la quantité rappelée avant l'événement tient compte des divisions et des effets précédents du même jour, pas des achats ni des ventes de ce jour.
- RG-225 — deux effets le même jour : l'un après l'autre, dans l'ordre des opérations importées (RG-230), puis les rattachements sans événement, dans l'ordre de leur saisie.
- RG-225 — achat, transfert ou vente daté du jour de l'événement : appliqué après l'effet, sans conversion.
- RG-225, RG-234 — premier achat daté du jour même de l'événement : aucune action détenue avant, saisie refusée.
- RG-229 — vente du nouveau titre antérieure à la date du rattachement : la somme des deux quantités peut être nulle ou négative ce jour-là ; les périodes de détention suivent RG-87.
- RG-229 — division du nouveau titre postérieure à la date du rattachement : appliquée aussi aux actions venues de l'ancien titre.
- RG-229 — division du nouveau titre antérieure à cette date, ou datée de ce jour : appliquée aux seules actions du nouveau titre.
- RG-229 — division de l'ancien titre datée du jour du rattachement : appliquée à ses actions avant leur remplacement.
- RG-229 — effet « Même titre » du nouveau titre le jour du rattachement : appliqué aux actions venues de l'ancien si le rattachement passe avant lui dans l'ordre de RG-225, sinon aux seules actions du nouveau titre.
- RG-229 — achat, vente ou dividende sous l'ancien code ISIN à la date du rattachement ou après : compté tel quel dans la ligne, sans conversion.
- RG-229 — division sans ratio de l'ancien titre : la ligne est « division à renseigner » (RG-09).
- RG-231 — opération antérieure exclue, réintégrée, importée ou supprimée, ratio antérieur modifié : nombre recalculé en proportion, arrondi à 6 décimales, et signalé.
- RG-231 — la quantité d'avant revient à celle du jour de la saisie : le nombre saisi s'applique de nouveau exactement et la mention disparaît.
- RG-231 — quantité d'avant devenue nulle ou négative : le recalcul donne un nombre nul ou négatif, signalé.
- RG-231 — plusieurs saisies à vérifier : un message par date dans le panneau, par date croissante, même si plusieurs saisies ont cette date ; une seule mention dans la liste.
- RG-231, RG-224, RG-243 — saisi 100 pour 1 000, quantité d'avant devenue 1 500 : « Modifier » est prérempli de 150 ; l'enregistrer sans rien changer garde 150, désormais pour 1 500, et retire les mentions.
- RG-231 — nombre recalculé nul ou négatif : « Modifier » est prérempli du nombre saisi à l'origine ; l'enregistrement est refusé (RG-234) tant qu'aucune action n'est détenue avant.
- RG-231 — dividende antérieur exclu ou importé : rien à vérifier, la quantité est inchangée.

Rattachements :

- RG-226 — chaîne A vers B, puis B vers C : la ligne C compte les opérations des trois titres ; annuler B vers C rétablit la ligne B avec son ancien titre A.
- RG-243 — même chaîne, « Modifier » sur A vers B : B est proposé et prérempli, en plus des lignes de la liste ; choisir C rattache A directement à C.
- RG-243 — date changée pendant la modification : la quantité rappelée reste celle de la date enregistrée ; le contrôle (RG-234) et le calcul portent sur la nouvelle date.
- RG-230, RG-242 — singulier en dessous de 2, comme RG-109 : « Regroupement d'actions (10 → 1 action) », « 1 action remplacée par 3 le 12/06/2023 », « (1 → 3 actions) ».
- RG-230, RG-231, RG-242 — nombre recalculé en proportion : les textes affichent la quantité d'avant et le nombre à jour.
- RG-242 — chaîne A vers B, puis B vers C : l'événement de A affiche « remplacé par B », le titre choisi dans sa saisie, sous son nom actuel ; celui de B affiche « remplacé par C ».
- RG-227, RG-243 — message de succès : <instrument> est le titre choisi. Un rattachement saisi ou modifié depuis un événement affiche « Effet enregistré. » (RG-224).
- RG-230, RG-236 — rattachements de même date : par nom de l'ancien titre, puis par code ISIN ; « le plus ancien » (RG-236) est le premier de cette liste.
- RG-224, RG-232, RG-233 — nom des boutons d'un événement pour les lecteurs d'écran : « <bouton> : <événement> du <date> » (« Annuler l'effet : Fusion du 12/06/2023 »), avec le libellé de RG-221, sans le complément de RG-242.
- RG-230 — nom des boutons d'un ancien titre pour les lecteurs d'écran : « <bouton> : <instrument>, remplacé le <date> » (« Annuler le rattachement : Alpha, remplacé le 12/06/2023 »).
- RG-226 — deux anciens titres rattachés à la même ligne : acceptés.
- RG-226, RG-227 — un titre déjà rattaché n'est pas proposé ; un titre ne peut donc être rattaché ni deux fois, ni à lui-même, ni en boucle.
- RG-226 — autre événement d'un titre déjà rattaché : seul « Même titre » est proposé.
- RG-228 — import suivant contenant l'ancien code ISIN : opérations ajoutées à l'ancien titre (RG-05), donc comptées dans la ligne ; aucune ligne n'est recréée.
- RG-228 — réimport d'un fichier déjà importé : opérations ignorées (RG-04), effets et rattachements inchangés.
- RG-228 — nom ou symbole de l'ancien titre modifié par un import (RG-05, RG-36, RG-218) : sans effet sur ceux de la ligne.
- RG-228, RG-97, RG-219 — opérations exclues et événements en attente de l'ancien titre : comptés dans les mentions de la ligne.
- RG-228, RG-74 — l'ancien titre n'est pas compté dans le nombre de lignes.
- RG-73 — recherche du nom ou du code ISIN de l'ancien titre : trouve la ligne.
- RG-73 — mots venant de titres différents (« alpha beta », Alpha étant rattachée à Beta) : trouvent la ligne, comme un mot du nom et un morceau du code ISIN.
- RG-228, RG-132 — panneau d'un import : l'opération garde le nom et le code ISIN de l'ancien titre.
- RG-228, RG-123 — masquage du portefeuille actuel : celui du code ISIN de la ligne s'applique.
- RG-230 — opérations de même date : celles de l'ancien titre avant celles du nouveau, à type égal (RG-90).
- RG-233, RG-231 — effet saisi sur toute la quantité pendant un rattachement ensuite annulé : recalculé en proportion et signalé.
- RG-235 — second clic sur « Tout réintégrer » : « Opérations réintégrées dans le calcul : 0. »
- RG-238 — second clic sur « Marquer comme traité » ou « Remettre à traiter » : même message que le premier ; second clic sur « Annuler l'effet » ou « Annuler le rattachement » : message de RG-238.
- RG-233 — ligne redevenue séparée et non détenue : ses objectifs sont supprimés (RG-153).
- RG-241, RG-153 — ligne qui n'est plus détenue après une saisie ou une annulation : ses objectifs sont supprimés.

Suppression d'un import :

- RG-240 — import portant l'événement supprimé, opérations de l'ancien titre conservées dans un autre import : l'ancien titre redevient une ligne.
- RG-240 — import contenant toutes les opérations du nouveau titre : sa ligne est supprimée, l'ancien titre redevient une ligne et son événement est de nouveau en attente.
- RG-240 — rattachement sans événement, deux titres ayant encore des opérations : conservé, signalé si la quantité d'avant a changé (RG-231).
- RG-31, RG-240 — aucun effet concerné : « 0 effet(s) d'événement de titres saisi(s) ».
- RG-240 — suppression puis réimport du fichier : l'événement revient en attente, son effet est à saisir de nouveau.

Cours et frises :

- RG-239 — ligne avec ancien titre, sans cours connu pour le nouveau : « — » et messages habituels (RG-11, RG-17).
- RG-106 — l'historique du CW8 remonte à la plus ancienne opération, ancien titre compris.
- RG-236, RG-204, RG-205 — ligne avec un ancien titre : écartée des courbes du portefeuille et signalée sous la frise ; ses points restent affichés et les chiffres clés la comptent entièrement.
- RG-236, RG-194, RG-204 — ligne avec un ancien titre et des flux, sans période de détention : seul le message de RG-194 s'affiche, et la ligne n'est pas signalée comme écartée.
- RG-242, RG-132 — panneau d'un import : ni nombre d'actions, ni « (traité) » après le nom de l'événement.
- RG-237 — effet au nombre inchangé, même titre : aucune division attendue, la courbe est tracée.
- RG-237 — regroupement non publié par la source : « Regroupement d'actions du 03/03/2025 introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. »
- RG-189, RG-237 — regroupement en attente et publié par la source : message actuel de RG-189, qui disparaît une fois l'effet saisi.
- RG-167 — l'effet ne change pas le point de l'événement ; un rattachement sans événement n'a pas de point.

Code ISIN provisoire :

- RG-232 — ligne créée par une seule « Place boursière », sans action : marquer l'événement comme traité suffit, la ligne reste soldée à 0.

## Choix par défaut

- RG-224 — le champ du nombre est vide à la première saisie ; la quantité d'avant est rappelée au-dessus.
- RG-226, RG-227 — titres proposés triés par nom d'instrument, puis par code ISIN.
- RG-227 — aucun titre ni aucune date n'est proposé d'avance ; l'aide du champ précise : « Les divisions du nouveau titre postérieures à cette date s'appliqueront aussi à ces actions. »
- RG-231 — si les opérations antérieures changent, le nombre est recalculé en proportion et signalé, plutôt qu'ignoré.
- RG-231 — « Modifier » est prérempli du nombre recalculé, celui que la ligne affiche déjà.
- RG-230 — anciens titres de même date triés par nom, puis par code ISIN.
- RG-232, RG-233, RG-235 — pas de confirmation, comme pour « Exclure » : chaque action se défait.
- RG-93 — un événement dont l'effet est saisi ne s'exclut pas : il faut d'abord annuler l'effet.
- RG-243 — « Modifier » propose toujours le titre actuel du rattachement, même devenu un ancien titre.
- RG-243 — en modification d'un rattachement sans événement, la quantité rappelée est celle d'avant la date enregistrée.
- RG-242 — le panneau d'un import garde le nom simple de l'événement : il montre ce que le fichier a créé.
- RG-236 — sans période de détention, seul le message de RG-194 s'affiche et la ligne n'est pas signalée comme écartée.
- RG-238 — un double clic sur « Marquer comme traité » réussit sans effet.
- RG-241 — les objectifs de l'ancien titre sont gardés de côté, pas repris : le cours du nouveau peut être sur une autre base.

## Questions ouvertes

Aucune.

## Impact

- **Données** : le **schéma change** (effet saisi, marque « traité », rattachements). Migration sans perte : aucune opération n'est modifiée ni déplacée. Voir `design.md`.
- **Chiffres** : rien ne change tant que rien n'est saisi. Ensuite, quantités, valeurs, gains et performances des lignes concernées et du portefeuille changent.
- **Suppression d'un import** : elle efface aussi les effets qui en dépendent, annoncés dans la confirmation.
- **Dépendances** : aucune.
- **Code** : calcul des quantités, regroupement des opérations par ligne, panneau et boîtes de dialogue, liste et recherche, frises, actualisation des cours, objectifs, suppression d'un import. Des tests navigateur ciblés sont à prévoir.

## Décisions

- 28/12/2026 — effet des événements de titres sur les quantités, rattachement après fusion ou changement de code ISIN, événement marqué comme traité (donneur d'ordre, besoin)
- 28/12/2026 — deux étapes : d'abord fusions, changements de code ISIN, regroupements et événements traités ; ensuite les actions reçues lors d'une scission (donneur d'ordre)
- 28/12/2026 — RG-228 : une seule ligne après un rattachement, celle du nouveau titre ; l'ancien reste visible dans le panneau et le rattachement s'annule (donneur d'ordre)
- 28/12/2026 — seconde étape : le prix d'achat n'est pas réparti lors d'une scission (donneur d'ordre)
- 28/12/2026 — RG-236, RG-204 : valeur non tracée pour une ligne qui a un ancien titre, écartée des courbes du portefeuille (donneur d'ordre)
- 28/12/2026 — RG-224 : saisie du nombre d'actions obtenu, à la place du ratio demandé dans le besoin (donneur d'ordre)
- 28/12/2026 — RG-236, RG-238, RG-242, RG-243 : les cinq points relevés par `design.md` suivent ses réponses par défaut (analyste)
- 28/12/2026 — RG-225, RG-229 : ordre d'une même journée fixé (divisions, effets, achats et transferts entrants, ventes) ; une division du jour du rattachement ne s'applique qu'à son propre titre (analyste)
- 28/12/2026 — proposition validée, choix par défaut compris (donneur d'ordre)
- 28/12/2026 — RG-231 : préremplissage par le nombre recalculé, un seul message par date ; RG-227, RG-243 : messages de succès ; RG-242 : le titre nommé est celui choisi dans la saisie ; RG-230, RG-236 : ordre à date égale ; noms des boutons pour les lecteurs d'écran (analyste)
- 28/12/2026 — RG-236 : « remplacé par un autre titre » au lieu de « par ce titre », faux dans une chaîne de rattachements (analyste)
- 28/12/2026 — RG-73 : les mots cherchés peuvent venir de titres différents d'une même ligne (analyste)
- 28/12/2026 — RG-227 : « Nouveau titre » vide à l'ouverture ; RG-230, RG-242 : « action » au singulier en dessous de 2 ; RG-234 : refus sans champ de date affiché en haut de la boîte (analyste)
