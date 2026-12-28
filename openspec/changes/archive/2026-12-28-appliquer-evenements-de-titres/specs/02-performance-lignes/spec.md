## ADDED Requirements

### Requirement: RG-223 Événement de titres en attente
Un événement de titres (RG-216) SHALL être en attente tant qu'il n'est ni exclu du calcul (RG-93), ni pourvu d'un effet saisi (RG-224), ni marqué comme traité (RG-232). Seul un événement en attente est signalé comme non pris en compte (RG-219, RG-220).

#### Scenario: Deux événements dont un traité
- **WHEN** la ligne Alpha a un « Regroupement d'actions » sans effet saisi et une « Place boursière » marquée comme traitée
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » dans la liste des lignes

### Requirement: RG-224 Saisie de l'effet d'un événement de titres
Dans les opérations importées, une « Fusion », un « Regroupement d'actions », un « Change » ou une « Place boursière » non exclu SHALL avoir un bouton « Saisir l'effet », ou « Modifier l'effet » une fois saisi. Il ouvre la boîte de dialogue « Effet de l'événement du <date> », avec « Actions détenues avant l'événement : <n>. », les champs « Nombre d'actions après l'événement » et « Titre après l'événement » (RG-226) et le bouton « Enregistrer ». Le message de succès est « Effet enregistré. »

#### Scenario: Regroupement avec rompus
- **WHEN** la ligne Alpha détient 1 000 actions avant son « Regroupement d'actions » du 03/03/2025 et l'utilisateur saisit 142 en gardant « Même titre »
- **THEN** « Effet enregistré. » est affiché en haut du panneau, la quantité détenue est 142 et l'événement n'est plus signalé

### Requirement: RG-225 Effet sur la quantité détenue
À la date d'un événement dont l'effet est saisi, la quantité détenue juste avant lui SHALL devenir le nombre d'actions saisi. Dans une même journée, les divisions s'appliquent d'abord, puis les effets, puis les achats et transferts entrants, puis les ventes ; ces opérations ne sont pas converties. L'effet n'est pas un flux : il ne change ni les totaux, ni le montant éventuel de l'événement (RG-217).

#### Scenario: Ligne soldée après un regroupement
- **WHEN** la ligne Alpha a 1 000 actions achetées, un regroupement dont l'effet est de 142 actions, une ligne « Regroupement d'actions » de 4,20 € marquée comme traitée et une vente de 142 actions
- **THEN** la ligne est « Soldée », avec une quantité détenue de 0, et les 4,20 € restent comptés dans son « Total perçu »

### Requirement: RG-226 Titre après l'événement
Le champ « Titre après l'événement » SHALL proposer « Même titre », choisi par défaut, puis les autres lignes de la liste, sous la forme « <instrument> · <code ISIN> ». Choisir une autre ligne y rattache le titre de l'événement (RG-228) à la date de l'événement : ses actions sont remplacées par le nombre saisi d'actions de cette ligne.

#### Scenario: Fusion puis vente sous le nouveau code ISIN
- **WHEN** la ligne Alpha a 600 actions achetées et une « Fusion », la ligne Alpha NV n'a qu'une vente de 600 actions, et l'utilisateur saisit pour la fusion 600 actions et le titre Alpha NV
- **THEN** seule la ligne Alpha NV reste dans la liste, « Soldée », avec une quantité de 0 et une performance annualisée calculée sur l'achat et la vente

### Requirement: RG-227 Rattachement sans événement
Sous les opérations importées, un bouton « Rattacher à un autre titre » SHALL ouvrir la boîte de dialogue « Rattacher à un autre titre », avec « Actions détenues aujourd'hui : <n>. », les champs « Nouveau titre » (lignes de RG-226, sans « Même titre »), « Date du changement » et « Nombre d'actions après le changement », et le bouton « Enregistrer ». Il a le même effet que RG-226, à la date saisie, avec le message « Titre rattaché à <instrument>. » Il est absent s'il n'existe aucune autre ligne.

#### Scenario: Changement de code ISIN suivi d'une division
- **WHEN** la ligne Beta détient 80 actions, la ligne Beta Corp. a un achat de 10 actions puis une division de ratio 2 le 10/06/2024, et l'utilisateur rattache Beta à Beta Corp. au 02/04/2024 pour 80 actions
- **THEN** la ligne Beta Corp. détient 180 actions et la ligne Beta n'est plus dans la liste

### Requirement: RG-228 Une seule ligne pour l'ancien et le nouveau titre
Un titre rattaché (ancien titre) SHALL ne plus être une ligne : toutes ses opérations, passées et à venir, comptent comme des opérations de la ligne à laquelle il est rattaché, dans son panneau, ses calculs et ceux du portefeuille. Leurs dates et montants sont inchangés. La ligne garde son nom, son code ISIN, son symbole et son cours. L'adresse de l'ancien titre (RG-81) ouvre le panneau de cette ligne.

#### Scenario: Totaux et durée de la ligne
- **WHEN** Alpha, achetée 6 000,00 € le 05/01/2021, est rattachée à Alpha NV, vendue 7 500,00 € le 01/03/2024
- **THEN** la ligne Alpha NV a un « Total investi » de 6 000,00 €, un gain de « +1 500,00 € » et une période de détention du 05/01/2021 au 01/03/2024, et les chiffres clés « Total investi » et « Total perçu » du portefeuille sont inchangés

### Requirement: RG-229 Quantité d'une ligne avec un ancien titre
Avant la date du rattachement, la quantité détenue de la ligne SHALL être la somme de celles des deux titres, chacune calculée sur ses propres opérations. À cette date, dans l'ordre de RG-225, les actions de l'ancien titre sont remplacées par le nombre saisi ; une division datée de ce jour ne s'applique qu'aux actions de son propre titre. Ensuite, les opérations des deux titres se suivent comme celles d'un seul : une division s'applique à toute la quantité.

#### Scenario: Achats propres antérieurs au changement
- **WHEN** Beta Corp. a 10 actions achetées le 05/02/2024 et Beta, 80 actions achetées le 05/01/2021, lui est rattachée au 02/04/2024 pour 40 actions
- **THEN** la ligne Beta Corp. détient 50 actions à partir du 02/04/2024

### Requirement: RG-230 Anciens titres dans le panneau
Le panneau d'une ligne qui a au moins un ancien titre SHALL afficher, après les périodes de détention, la section « Anciens titres » : par date, « <instrument> · <code ISIN> : <q> actions remplacées par <n> le <date> » (singulier : RG-109), avec les boutons « Modifier », qui ouvre la saisie d'origine préremplie (RG-243), et « Annuler le rattachement ». Dans les opérations importées, une opération d'un ancien titre porte sous son libellé « Ancien titre : <instrument> · <code ISIN> ».

#### Scenario: Ligne issue d'une fusion
- **WHEN** l'utilisateur ouvre le panneau d'Alpha NV, à laquelle Alpha, de code ISIN FR0000000001, est rattachée au 12/06/2023 pour 600 actions contre 600
- **THEN** la section « Anciens titres » affiche « Alpha · FR0000000001 : 600 actions remplacées par 600 le 12/06/2023 » et l'achat d'Alpha porte « Ancien titre : Alpha · FR0000000001 »

### Requirement: RG-231 Nombre d'actions à vérifier
Lorsque la quantité détenue avant un effet ou un rattachement n'est plus celle du jour de sa saisie, le nombre saisi SHALL être recalculé en proportion. Le panneau affiche sous son en-tête « Quantité modifiée avant le <date> : le nombre d'actions saisi a été recalculé en proportion. Vérifiez-le. » et la liste, après la mention éventuelle de RG-219, « · nombre d'actions à vérifier ». La saisie à modifier est préremplie du nombre recalculé ; l'enregistrer retire ces mentions.

#### Scenario: Achat ancien importé après la saisie
- **WHEN** l'effet d'un regroupement a été saisi à 100 pour 1 000 actions détenues et l'utilisateur importe un achat plus ancien de 500 actions
- **THEN** le regroupement donne 150 actions et « · nombre d'actions à vérifier » est affiché sous le nom de la ligne

### Requirement: RG-232 Événement marqué comme traité
Tout événement de titres en attente (RG-223) SHALL avoir un bouton « Marquer comme traité ». Un clic, sans demande de confirmation, retire l'événement des signalements sans changer aucun chiffre ; le message est « Événement marqué comme traité. » Le bouton devient « Remettre à traiter », qui remet l'événement en attente avec « Événement remis à traiter. »

#### Scenario: Place boursière sans effet
- **WHEN** le seul événement de titres de la ligne Alpha est une « Place boursière » et l'utilisateur clique sur « Marquer comme traité »
- **THEN** l'avertissement du panneau et la mention de la liste disparaissent, et les chiffres de la ligne sont inchangés

### Requirement: RG-233 Annulation d'un effet ou d'un rattachement
Un événement dont l'effet est saisi SHALL avoir un bouton « Annuler l'effet », qui le remet en attente, avec le message « Effet annulé. » Annuler un rattachement, par ce bouton ou par « Annuler le rattachement » (RG-230), rétablit l'ancien titre comme ligne séparée, avec toutes ses opérations ; le panneau reste ouvert, avec « Rattachement annulé : <instrument> est de nouveau une ligne séparée. » Aucune confirmation n'est demandée.

#### Scenario: Mauvais titre choisi
- **WHEN** Alpha est rattachée à Beta Corp. et l'utilisateur clique sur « Annuler le rattachement » dans le panneau de Beta Corp.
- **THEN** Alpha et Beta Corp. sont deux lignes, avec les opérations, quantités et chiffres qu'elles avaient avant le rattachement

### Requirement: RG-234 Saisie d'un effet refusée
Une saisie de RG-224 ou RG-227 SHALL être refusée, sans rien enregistrer, avec « Le nombre d'actions doit être un nombre strictement positif. », « Choisissez un titre de la liste. », « Saisissez une date valide, au plus tard aujourd'hui. » ou, si la quantité détenue avant l'événement ou la date n'est pas strictement positive, « Aucune action détenue avant le <date>. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez. »

#### Scenario: Opérations toutes exclues
- **WHEN** toutes les opérations d'achat de la ligne Alpha sont exclues et l'utilisateur saisit 600 pour sa « Fusion » du 12/06/2023
- **THEN** la boîte de dialogue reste ouverte avec « Aucune action détenue avant le 12/06/2023. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez. »

### Requirement: RG-235 Réintégration de toutes les opérations
Lorsqu'une ligne a au moins deux opérations exclues, le panneau SHALL afficher au-dessus des opérations importées un bouton « Tout réintégrer ». Un clic réintègre dans le calcul (RG-94) toutes les opérations exclues de la ligne, sans demande de confirmation, avec le message « Opérations réintégrées dans le calcul : <n>. »

#### Scenario: Ligne écartée faute de quantités justes
- **WHEN** les 7 opérations de la ligne Alpha sont exclues et l'utilisateur clique sur « Tout réintégrer »
- **THEN** « Opérations réintégrées dans le calcul : 7. » est affiché et aucune opération de la ligne n'est plus exclue

### Requirement: RG-236 Valeur non tracée avec un ancien titre
La frise d'une ligne qui a un ancien titre (RG-228) SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : <instrument> a été remplacé par un autre titre le <date>. », pour le rattachement le plus ancien. Ce texte remplace ceux de RG-178, RG-188 et RG-189 ; ceux de RG-179 et RG-194 priment. Les points, l'argent net engagé et le placement CW8 sont tracés sur toutes les opérations de la ligne.

#### Scenario: Frise après une fusion
- **WHEN** Alpha est rattachée à Alpha NV au 12/06/2023 et l'utilisateur ouvre le panneau d'Alpha NV
- **THEN** la frise commence à l'achat d'Alpha, sans courbe de la valeur, suivie de « Valeur de la ligne non tracée : Alpha a été remplacé par un autre titre le 12/06/2023. »

### Requirement: RG-237 Effet comparé aux divisions des cours en ligne
Pour RG-187 à RG-189 et RG-213, un événement dont l'effet change le nombre d'actions du même titre SHALL compter comme une division d'actions. Il concorde avec une division publiée à 7 jours près si la quantité détenue avant, multipliée par le ratio publié, donne le nombre saisi à moins d'une action près ; ce ratio publié est alors utilisé. Sans concordance, le texte de RG-188 commence par « <événement> du <date> » au lieu de « Division d'actions du <date> ».

#### Scenario: Regroupement à 7 pour 1 avec rompus
- **WHEN** un regroupement du 03/03/2025 remplace 1 000 actions par 142 et la source publie le même jour une division de ratio 0,142857
- **THEN** la courbe de la valeur de la ligne est tracée, sans saut dû au regroupement ni message

### Requirement: RG-238 Saisie sur un élément disparu
Si l'événement ou le rattachement à saisir, modifier, annuler ou marquer n'existe plus, ou si l'état de l'événement ne permet plus l'action demandée, l'application SHALL ne rien modifier et afficher le panneau de la ligne avec « Cette saisie n'est plus possible : l'événement ou le rattachement a changé. Rien n'a été modifié. » Marquer comme traité un événement qui l'est déjà, ou remettre à traiter un événement déjà en attente, réussit sans rien changer.

#### Scenario: Import supprimé dans un autre onglet
- **WHEN** l'import de la « Fusion » de la ligne Alpha a été supprimé, la ligne est conservée et l'utilisateur enregistre l'effet depuis un panneau resté ouvert
- **THEN** le panneau d'Alpha affiche « Cette saisie n'est plus possible : l'événement ou le rattachement a changé. Rien n'a été modifié. »

### Requirement: RG-242 Libellé d'un événement traité ou dont l'effet est saisi
Partout où il est nommé, sauf dans le panneau d'un import (RG-132), qui garde le libellé de RG-221, un événement de titres (RG-221) SHALL être suivi de « (<q> → <n> actions) » si son effet est saisi, de « (<q> → <n> actions, remplacé par <instrument>) » s'il rattache aussi le titre à <instrument>, ou de « (traité) » s'il est marqué comme traité. <q> est la quantité avant l'événement, <n> celle d'après ; « action » est au singulier si <n> est inférieur à 2 (RG-109).

#### Scenario: Regroupement dont l'effet est saisi
- **WHEN** l'effet du « Regroupement d'actions » de la ligne Alpha est de 142 actions pour 1 000 détenues
- **THEN** les opérations importées affichent « Regroupement d'actions (1 000 → 142 actions) »

### Requirement: RG-243 Modification d'un rattachement
Lors de la modification d'un rattachement, le titre actuel SHALL toujours être proposé et choisi, même s'il est lui-même devenu un ancien titre, en plus des titres de RG-226 ou RG-227. Pour un rattachement sans événement, la quantité rappelée est « Actions détenues avant le <date> : <q>. », à la date enregistrée, à la place de « Actions détenues aujourd'hui : <n>. », et le message de succès est « Rattachement modifié. »

#### Scenario: Premier rattachement d'une chaîne
- **WHEN** Alpha a été rattachée sans événement à Beta au 12/06/2023, alors qu'elle détenait 600 actions, puis Beta à Gamma, et l'utilisateur clique sur « Modifier » pour Alpha dans le panneau de Gamma
- **THEN** la boîte de dialogue affiche « Actions détenues avant le 12/06/2023 : 600. », avec Beta choisi et Gamma proposé

## MODIFIED Requirements

### Requirement: RG-09 Quantité détenue
La quantité détenue d'une ligne SHALL être la somme des quantités achetées et reçues par transfert entrant, moins les quantités vendues ; chaque division d'actions multiplie la quantité détenue à sa date par le ratio saisi ; les opérations du jour même de la division ne sont pas multipliées. Les effets saisis (RG-225) et les anciens titres (RG-229) comptent aussi. Tant qu'un ratio manque, la division concernée est ignorée dans le calcul et la quantité est suivie de « (division à renseigner) ».

#### Scenario: Division d'actions renseignée
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont l'utilisateur a saisi le ratio 10
- **THEN** la quantité détenue affichée est 50

#### Scenario: Division sans ratio
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont le ratio n'est pas saisi
- **THEN** la quantité détenue affichée est « 5 (division à renseigner) »

### Requirement: RG-37 Ligne supprimée
Si l'utilisateur ouvre le panneau d'une ligne qui n'existe plus, ou y enregistre ou modifie quoi que ce soit, l'application SHALL afficher la liste des lignes, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », sans rien enregistrer.

#### Scenario: Historique resté ouvert
- **WHEN** le panneau de la ligne Sanofi est resté ouvert, la ligne a été supprimée avec son import et l'utilisateur recharge la page
- **THEN** la liste des lignes est affichée, sans panneau, avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. »

### Requirement: RG-73 Recherche par nom ou code ISIN
Au-dessus du tableau, le champ « Rechercher une ligne » SHALL n'afficher que les lignes dont le nom d'instrument, le code ISIN et ceux de leurs anciens titres (RG-228), pris ensemble, contiennent chacun des mots saisis, sans distinction de casse ni d'accents, dans l'ordre en cours. Le filtre s'applique dès la saisie ; un champ vide affiche toutes les lignes.

#### Scenario: Recherche sans accent
- **WHEN** l'utilisateur saisit « moet » dans le champ « Rechercher une ligne »
- **THEN** seule la ligne « LVMH Moët Hennessy Louis Vuitton SE » est affichée

#### Scenario: Recherche par partie de code ISIN
- **WHEN** l'utilisateur saisit « 120578 », partie du code ISIN FR0000120578 de Sanofi
- **THEN** seule la ligne Sanofi est affichée

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue, sauf un événement dont l'effet est saisi (RG-224), SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 696,50 € »

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-204 Lignes écartées des courbes du portefeuille
Une ligne SHALL être écartée des courbes et des périodes de la frise du portefeuille lorsque sa valeur n'est pas tracée sur sa frise (RG-178, RG-179, RG-188, RG-236), ou lorsqu'un de ses flux retenus est antérieur au plus ancien cours du CW8 conservé. Ses flux n'entrent alors ni dans l'argent net engagé, ni dans la valeur du portefeuille, ni dans le placement CW8 ; ses points d'opérations restent affichés. Les autres lignes sont prises en compte.

#### Scenario: Ligne sans cours historique
- **WHEN** la ligne LVMH n'a aucun cours historique conservé et la ligne NVIDIA Corp. a sa valeur tracée sur sa frise
- **THEN** les trois courbes de la frise du portefeuille ne comptent que les flux et la valeur de NVIDIA Corp., et les points des opérations de LVMH sont affichés

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** Sanofi est écartée des trois courbes de la frise du portefeuille

### Requirement: RG-219 Événements de titres signalés dans la liste des lignes
Dans la liste des lignes, une ligne qui a au moins un événement de titres en attente (RG-223) SHALL afficher sous le nom de l'instrument, après la mention éventuelle de RG-97, « · 1 événement de titres non pris en compte » ou « · <n> événements de titres non pris en compte ». Ses chiffres restent calculés et affichés sans tenir compte de l'effet de ces événements sur les titres.

#### Scenario: Regroupement en attente
- **WHEN** la ligne Alpha détient 1 000 actions, son dernier cours est de 5,00 € et elle a un « Regroupement d'actions » en attente
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » et sa valeur actuelle est de 5 000,00 €

### Requirement: RG-220 Événements de titres signalés dans le panneau
Lorsque la ligne a au moins un événement de titres en attente (RG-223), le panneau SHALL afficher sous son en-tête (RG-28) « Événement(s) de titres non pris en compte : <n>. La quantité détenue, la valeur actuelle et la performance peuvent être inexactes. », où <n> est le nombre de ces événements.

#### Scenario: Événement exclu
- **WHEN** le seul événement de titres de la ligne Alpha est une « Fusion » sans montant et l'utilisateur clique sur « Exclure » pour elle
- **THEN** le panneau n'affiche plus « Événement(s) de titres non pris en compte : 1. […] », la mention de la liste disparaît et les chiffres de la ligne sont inchangés
