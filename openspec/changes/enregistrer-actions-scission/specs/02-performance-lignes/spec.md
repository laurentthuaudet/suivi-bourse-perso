# Delta : 02-performance-lignes

## ADDED Requirements

### Requirement: RG-252 Saisie des actions reçues lors d'une scission
Dans les opérations importées, une « Scission ou distribution de BSA » non exclue SHALL avoir un bouton « Saisir les actions reçues », ou « Modifier les actions reçues » une fois saisies. Il ouvre la boîte de dialogue « Actions reçues le <date> », avec les champs « Titre reçu » (RG-253), « Nom du titre » et « Code ISIN » (RG-254), « Nombre d'actions reçues », et le bouton « Enregistrer ». Le message de succès est « Actions reçues enregistrées. »

#### Scenario: Scission suivie d'une vente
- **WHEN** la ligne Gamma détient 60 actions, la ligne Delta n'a qu'une vente de 12 actions et l'utilisateur saisit, pour la scission de Gamma du 12/06/2023, le titre Delta et 12 actions
- **THEN** « Actions reçues enregistrées. » est affiché en haut du panneau de Gamma, dont la scission n'est plus signalée, et Delta n'a plus le motif « plus d'actions vendues que détenues »

### Requirement: RG-253 Titre reçu
Le champ « Titre reçu » SHALL proposer, sans choix initial, tous les titres connus sous la forme « <instrument> · <code ISIN> », y compris celui de l'événement et les anciens titres (RG-228), ces derniers suivis de « (ancien titre) », puis « Un titre absent de la liste » (RG-254).

#### Scenario: Scission inscrite sur le titre reçu
- **WHEN** le courtier a inscrit la scission sur la ligne Delta elle-même, qui n'a sinon qu'une vente de 12 actions, et l'utilisateur y choisit le titre Delta et saisit 12 actions
- **THEN** la ligne Delta est « Soldée », avec une quantité de 0, et ni la scission ni la vente ne sont plus signalées

### Requirement: RG-254 Titre reçu absent de la liste
Les champs « Nom du titre » et « Code ISIN », toujours affichés, SHALL porter l'aide « Seulement pour un titre absent de la liste. » Avec ce choix, l'enregistrement crée la ligne du titre, sans opération ni symbole ; son cours est cherché par son code ISIN (RG-16). Le prochain import contenant ce code ISIN y rattache ses opérations (RG-05) et remplace le nom et le symbole comme après une suppression (RG-36, RG-39).

#### Scenario: Actions reçues jamais négociées
- **WHEN** aucune opération de Delta n'est importée et l'utilisateur saisit, pour la scission de Gamma, « Un titre absent de la liste », le nom « Delta », son code ISIN et 12 actions
- **THEN** la liste des lignes contient Delta, « 12 actions », avec le motif « aucun cours connu » jusqu'à l'actualisation des cours

### Requirement: RG-255 Quantités après une scission
À la date de la scission, le nombre d'actions reçues saisi SHALL s'ajouter à la quantité détenue du titre reçu, en même temps que les achats du jour (RG-225) : après les divisions et les effets, avant les ventes. La quantité détenue du titre d'origine est inchangée.

#### Scenario: Actions reçues puis vendues
- **WHEN** Gamma détient 60 actions, 12 Delta reçues le 12/06/2023 sont saisies et Delta a une vente de 12 actions le 15/09/2023
- **THEN** Gamma détient toujours 60 actions, et Delta est « Soldée », avec une période de détention du 12/06/2023 au 15/09/2023

### Requirement: RG-256 Actions reçues sans prix d'achat
Les actions reçues lors d'une scission SHALL n'avoir ni prix d'achat ni valeur à leur réception : la saisie n'ajoute aucun flux, ni à la ligne du titre d'origine, dont tous les chiffres sont inchangés, ni à celle du titre reçu. Le produit de leur vente et leur valeur actuelle sont donc entièrement du gain (RG-59).

#### Scenario: Actions vendues
- **WHEN** 12 Delta reçues de Gamma sont saisies et la seule opération de Delta est leur vente pour 330,00 €
- **THEN** Delta a un « Total investi » de 0,00 €, un gain de « +330,00 € » et une performance annualisée « — »

#### Scenario: Actions encore détenues
- **WHEN** Gamma a un achat de 3 000,00 € et une valeur actuelle de 2 900,00 €, et 12 Delta reçues, sans aucune opération, sont cotées 27,50 €
- **THEN** Delta a une valeur actuelle et un gain de 330,00 €, et le chiffre clé « Gain total » passe de « -100,00 € » à « +230,00 € »

### Requirement: RG-257 Saisie des actions reçues refusée
Une saisie de RG-252 SHALL être refusée, sans rien enregistrer, avec, sous le champ concerné, « Choisissez un titre de la liste. », « Le nombre d'actions doit être un nombre strictement positif. », « Saisissez le nom du titre, en 255 caractères au maximum. », « Code ISIN incorrect : vérifiez ses 12 caractères. » ou « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

#### Scenario: Titre déjà connu
- **WHEN** Delta a déjà une ligne et l'utilisateur choisit « Un titre absent de la liste » puis saisit le code ISIN de Delta
- **THEN** la boîte de dialogue reste ouverte avec « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

### Requirement: RG-258 Annulation des actions reçues
Une scission dont les actions reçues sont saisies SHALL avoir un bouton « Annuler les actions reçues » à la place de « Marquer comme traité ». Un clic, sans demande de confirmation, retire ces actions et remet l'événement en attente, avec le message « Actions reçues annulées. » Si l'annulation ou un changement de titre laisse une ligne sans opération ni action reçue, elle est supprimée et le message est suivi de « Ligne supprimée, faute d'opération : <instrument>. »

#### Scenario: Ligne créée par la saisie
- **WHEN** la ligne Delta a été créée par la saisie des 12 actions reçues de Gamma, n'a aucune opération, et l'utilisateur clique sur « Annuler les actions reçues »
- **THEN** « Actions reçues annulées. Ligne supprimée, faute d'opération : Delta. » est affiché dans le panneau de Gamma et Delta n'est plus dans la liste

### Requirement: RG-259 Libellé d'une scission dont les actions reçues sont saisies
Partout où RG-242 complète un libellé, une scission dont les actions reçues sont saisies SHALL être suivie de « (<n> actions <titre reçu> reçues) », ou de « (<n> actions reçues) » si le titre reçu est celui de l'événement, au singulier selon RG-109.

#### Scenario: Opérations importées de l'ancien titre
- **WHEN** 12 Delta reçues de Gamma sont saisies et l'utilisateur ouvre le panneau de Gamma
- **THEN** les opérations importées affichent « Scission ou distribution de BSA (12 actions Delta reçues) »

### Requirement: RG-260 Actions reçues dans le panneau du titre reçu
Le panneau d'une ligne qui a reçu des actions d'une autre ligne SHALL afficher, après la section éventuelle « Anciens titres » (RG-230), la section « Actions reçues lors d'une scission » : par date, puis par nom et code ISIN du titre d'origine, « <n> actions reçues de <titre d'origine> · <code ISIN> le <date> » (singulier : RG-109), puis « Pour modifier ou annuler, ouvrez la ligne du titre d'origine. »

#### Scenario: Panneau du titre reçu
- **WHEN** 12 Delta reçues de Gamma, de code ISIN FR0000000003, sont saisies au 12/06/2023 et l'utilisateur ouvre le panneau de Delta
- **THEN** la section affiche « 12 actions reçues de Gamma · FR0000000003 le 12/06/2023 »

### Requirement: RG-261 Actions reçues sur la frise
Sur la frise d'une ligne qui a reçu des actions d'une autre ligne, chaque réception SHALL avoir à sa date un point gris, comme un événement de titres sans montant (RG-167), avec l'infobulle « <n> actions reçues de <titre d'origine> », une ligne par réception dans l'ordre de RG-260. Ce point compte pour l'axe (RG-166). Sur la frise du titre d'origine, le point de la scission est inchangé.

#### Scenario: Frise du titre reçu
- **WHEN** 12 Delta reçues de Gamma le 12/06/2023 sont saisies et Delta a une vente totale le 15/09/2023
- **THEN** la frise de Delta va du 12/06/2023 au 15/09/2023 et l'infobulle de son premier point affiche « 12/06/2023 » puis « 12 actions reçues de Gamma »

### Requirement: RG-263 Aide à la saisie des actions reçues
La boîte de dialogue de RG-252 SHALL afficher « Une seule saisie par scission : si le courtier l'a inscrite plusieurs fois, marquez les autres lignes comme traitées. », sous « Titre reçu » « Si la scission est inscrite sur le titre reçu lui-même, choisissez ce titre. » et sous le nombre « Ne comptez pas les rompus versés en argent. »

#### Scenario: Scission en plusieurs lignes
- **WHEN** la scission de Gamma compte une ligne sans montant et trois lignes de 11,40 €, -11,39 € et 11,41 €, et l'utilisateur saisit 12 Delta sur la première puis marque les autres comme traitées
- **THEN** Delta a reçu 12 actions, le « Total perçu » de Gamma compte toujours 11,42 € de rompus et plus aucun événement n'est signalé

### Requirement: RG-265 Avertissement sur les BSA encore détenus
La boîte de dialogue de RG-252 SHALL afficher « Des BSA encore détenus n'ont pas de cours en ligne : une fois saisis, la valeur, le gain et la performance du portefeuille afficheraient « — ». Marquez plutôt la scission comme traitée. » La saisie reste possible.

#### Scenario: BSA encore détenus
- **WHEN** l'utilisateur ouvre la saisie pour une distribution de 60 BSA de Gamma, qu'il détient encore, lit l'avertissement, clique sur « Annuler » puis sur « Marquer comme traité »
- **THEN** la scission n'est plus signalée et les chiffres clés du portefeuille sont inchangés

### Requirement: RG-264 Ligne sans opération importée
Le panneau d'une ligne sans aucune opération SHALL afficher « Aucune opération importée pour cette ligne. » sous le titre « Opérations importées », à la place du tableau.

#### Scenario: Ligne créée par une scission
- **WHEN** la ligne Delta a été créée par la saisie d'actions reçues et l'utilisateur ouvre son panneau
- **THEN** « Aucune opération importée pour cette ligne. » est affiché sous « Opérations importées » et la section « Actions reçues lors d'une scission » présente les actions reçues

## MODIFIED Requirements

### Requirement: RG-09 Quantité détenue
La quantité détenue d'une ligne SHALL être la somme des quantités achetées et reçues par transfert entrant, moins les quantités vendues ; chaque division d'actions multiplie la quantité détenue à sa date par le ratio saisi ; les opérations du jour même de la division ne sont pas multipliées. Les effets saisis (RG-225), les anciens titres (RG-229) et les actions reçues (RG-255) comptent aussi. Tant qu'un ratio manque, la division est ignorée et la quantité suivie de « (division à renseigner) ».

#### Scenario: Division d'actions renseignée
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont l'utilisateur a saisi le ratio 10
- **THEN** la quantité détenue affichée est 50

#### Scenario: Division sans ratio
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont le ratio n'est pas saisi
- **THEN** la quantité détenue affichée est « 5 (division à renseigner) »

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue, sauf un événement avec effet (RG-224) ou actions reçues (RG-252) saisis, SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 696,50 € »

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-223 Événement de titres en attente
Un événement de titres (RG-216) SHALL être en attente tant qu'il n'est ni exclu du calcul (RG-93), ni pourvu d'un effet saisi (RG-224) ou d'actions reçues saisies (RG-252), ni marqué comme traité (RG-232). Seul un événement en attente est signalé comme non pris en compte (RG-219, RG-220, RG-246).

#### Scenario: Deux événements dont un traité
- **WHEN** la ligne Alpha a un « Regroupement d'actions » sans effet saisi et une « Place boursière » marquée comme traitée
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » dans la liste des lignes
