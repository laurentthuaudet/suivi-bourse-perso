## RENAMED Requirements

- FROM: `### Requirement: RG-259 Libellé d'une scission dont les actions reçues sont saisies`
- TO: `### Requirement: RG-259 Libellé d'un événement dont les actions reçues sont saisies`

## MODIFIED Requirements

### Requirement: RG-09 Quantité détenue
La quantité détenue d'une ligne SHALL être la somme des quantités achetées et reçues par transfert entrant, moins les quantités vendues ; chaque division d'actions multiplie la quantité détenue à sa date par le ratio saisi ; les opérations du jour même de la division ne sont pas multipliées. Les effets saisis (RG-225), anciens titres (RG-229) et actions reçues (RG-255, RG-267) comptent aussi. Tant qu'un ratio manque, la division est ignorée et la quantité suivie de « (division à renseigner) ».

#### Scenario: Division d'actions renseignée
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont l'utilisateur a saisi le ratio 10
- **THEN** la quantité détenue affichée est 50

#### Scenario: Division sans ratio
- **WHEN** une ligne compte 5 actions achetées puis une division d'actions dont le ratio n'est pas saisi
- **THEN** la quantité détenue affichée est « 5 (division à renseigner) »

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue, sauf un événement avec effet (RG-224) ou actions reçues (RG-252, RG-266) saisis, SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 696,50 € »

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-223 Événement de titres en attente
Un événement de titres (RG-216) SHALL être en attente tant qu'il n'est ni exclu du calcul (RG-93), ni pourvu d'un effet saisi (RG-224) ou d'actions reçues saisies (RG-252, RG-266), ni marqué comme traité (RG-232). Seul un événement en attente est signalé comme non pris en compte (RG-219, RG-220, RG-246).

#### Scenario: Deux événements dont un traité
- **WHEN** la ligne Alpha a un « Regroupement d'actions » sans effet saisi et une « Place boursière » marquée comme traitée
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » dans la liste des lignes

### Requirement: RG-257 Saisie des actions reçues refusée
Une saisie de RG-252 ou RG-266 SHALL être refusée, sans rien enregistrer, avec, sous le champ concerné, « Choisissez un titre de la liste. », « Le nombre d'actions doit être un nombre strictement positif. », « Saisissez le nom du titre, en 255 caractères au maximum. », « Code ISIN incorrect : vérifiez ses 12 caractères. » ou « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

#### Scenario: Titre déjà connu
- **WHEN** Delta a déjà une ligne et l'utilisateur choisit « Un titre absent de la liste » puis saisit le code ISIN de Delta
- **THEN** la boîte de dialogue reste ouverte avec « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »

#### Scenario: Nombre d'actions gratuites nul
- **WHEN** l'utilisateur saisit 0 pour l'« Émission d'actions gratuites » de Gamma
- **THEN** la boîte de dialogue reste ouverte avec « Le nombre d'actions doit être un nombre strictement positif. »

### Requirement: RG-258 Annulation des actions reçues
Un événement dont les actions reçues sont saisies (RG-252, RG-266) SHALL avoir un bouton « Annuler les actions reçues » à la place de « Marquer comme traité ». Un clic, sans demande de confirmation, retire ces actions et remet l'événement en attente, avec le message « Actions reçues annulées. » Si l'annulation ou un changement de titre laisse une ligne sans opération ni action reçue, elle est supprimée et le message est suivi de « Ligne supprimée, faute d'opération : <instrument>. »

#### Scenario: Ligne créée par la saisie
- **WHEN** la ligne Delta a été créée par la saisie des 12 actions reçues de Gamma, n'a aucune opération, et l'utilisateur clique sur « Annuler les actions reçues »
- **THEN** « Actions reçues annulées. Ligne supprimée, faute d'opération : Delta. » est affiché dans le panneau de Gamma et Delta n'est plus dans la liste

### Requirement: RG-259 Libellé d'un événement dont les actions reçues sont saisies
Partout où RG-242 complète un libellé, un événement dont les actions reçues sont saisies (RG-252, RG-266) SHALL être suivi de « (<n> actions <titre reçu> reçues) », ou de « (<n> actions reçues) » si le titre reçu est celui de l'événement, au singulier selon RG-109.

#### Scenario: Opérations importées de l'ancien titre
- **WHEN** 12 Delta reçues de Gamma sont saisies et l'utilisateur ouvre le panneau de Gamma
- **THEN** les opérations importées affichent « Scission ou distribution de BSA (12 actions Delta reçues) »

#### Scenario: Actions gratuites
- **WHEN** 90 actions gratuites sont saisies pour Gamma et l'utilisateur ouvre son panneau
- **THEN** les opérations importées affichent « Émission d'actions gratuites (90 actions reçues) »

## ADDED Requirements

### Requirement: RG-266 Saisie des actions gratuites reçues
Dans les opérations importées, une « Émission d'actions gratuites » non exclue SHALL avoir un bouton « Saisir les actions reçues », ou « Modifier les actions reçues » une fois saisies. Il ouvre la boîte de dialogue « Actions gratuites reçues le <date> », avec le seul champ « Nombre d'actions reçues » et le bouton « Enregistrer ». Le titre reçu est toujours celui de l'événement. Le message de succès est « Actions reçues enregistrées. »

#### Scenario: Actions gratuites reçues
- **WHEN** la ligne Gamma détient 80 actions et l'utilisateur saisit 90 pour son « Émission d'actions gratuites » du 12/06/2023
- **THEN** « Actions reçues enregistrées. » est affiché en haut du panneau, Gamma détient 170 actions et l'événement n'est plus signalé

### Requirement: RG-267 Quantité et chiffres après une émission d'actions gratuites
À la date de l'événement, le nombre saisi SHALL s'ajouter à la quantité détenue du titre de l'événement, en même temps que les achats du jour (RG-225). Ces actions n'ont ni prix d'achat ni valeur à leur réception : la saisie n'ajoute aucun flux. Le montant éventuel de l'événement reste un flux (RG-217).

#### Scenario: Vente de toutes les actions puis rachat
- **WHEN** Gamma a 80 actions achetées 1 600,00 €, 90 actions gratuites saisies au 12/06/2023, une vente de 170 actions pour 2 550,00 € le 17/06/2024 et un achat de 50 actions pour 800,00 € le 16/09/2024
- **THEN** Gamma détient 50 actions, son « Total investi » est de 2 400,00 € et une période de détention finit le 17/06/2024

### Requirement: RG-268 Aide à la saisie des actions gratuites
La boîte de dialogue de RG-266 SHALL afficher « Une seule saisie par émission : si le courtier l'a inscrite plusieurs fois, marquez les autres lignes comme traitées. » et, sous le nombre, « Indiquez seulement les actions nouvelles, pas le total détenu. Ne comptez pas les rompus versés en argent. »

#### Scenario: Émission en deux lignes
- **WHEN** l'émission de Gamma compte une ligne du 12/06/2023 sans montant et une ligne du 14/06/2023 de 4,10 €, et l'utilisateur saisit 90 actions sur la première puis marque la seconde comme traitée
- **THEN** Gamma a reçu 90 actions, son « Total perçu » compte les 4,10 € et plus aucun événement n'est signalé

### Requirement: RG-269 Actions gratuites comparées aux divisions des cours en ligne
Pour RG-187 et RG-189, les actions gratuites reçues un même jour (RG-266) SHALL compter comme une division d'actions si une division publiée à 7 jours près concorde : la quantité détenue la veille, multipliée par le ratio publié, donne cette quantité plus les actions reçues, à moins d'une action près. Le ratio publié est alors utilisé. Sans concordance, RG-188 ne s'applique pas : la valeur de la ligne est tracée sans recalage.

#### Scenario: Émission publiée comme une division
- **WHEN** Gamma détient 80 actions, 90 actions gratuites sont saisies au 14/06/2023, la source publie une division de ratio 2,13 le 12/06/2023 et Gamma est cotée 10,00 € du 12/06 au 14/06/2023
- **THEN** la valeur de la ligne vaut 1 704,00 € les 12/06 et 13/06/2023, puis 1 700,00 € le 14/06/2023, et aucune division n'est signalée comme absente des opérations

#### Scenario: Émission non publiée
- **WHEN** les mêmes actions sont saisies et la source ne publie aucune division
- **THEN** la courbe de la valeur de la ligne est tracée, sans message sur une division
