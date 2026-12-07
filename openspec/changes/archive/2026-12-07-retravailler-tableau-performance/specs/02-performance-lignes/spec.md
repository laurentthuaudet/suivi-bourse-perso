## ADDED Requirements

### Requirement: RG-109 Colonne « Statut »
Dans la liste des lignes, la colonne « Statut » SHALL afficher une pastille « <quantité> actions » pour une ligne détenue, « action » au singulier en dessous de 2, et une pastille « Soldée » pour une ligne soldée (RG-10). La quantité est celle de RG-09 ; tant qu'un ratio de division manque, la pastille est suivie de « (division à renseigner) ».

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH détient 9 000 actions
- **THEN** sa colonne « Statut » affiche la pastille « 9 000 actions »

#### Scenario: Ligne soldée
- **WHEN** les 30 actions Sanofi reçues par transfert ont toutes été vendues
- **THEN** sa colonne « Statut » affiche la pastille « Soldée »

### Requirement: RG-110 Tri par statut
Le tri par la colonne « Statut » (RG-69) SHALL suivre la quantité détenue, une ligne soldée comptant pour 0 : au premier clic, les lignes détenues de la plus grande quantité à la plus petite, puis les lignes soldées ; un nouveau clic inverse le sens.

#### Scenario: Premier clic sur « Statut »
- **WHEN** la ligne soldée Sanofi, la ligne LVMH de 2 actions et la ligne NVIDIA Corp. de 50 actions sont affichées et l'utilisateur clique sur l'en-tête « Statut »
- **THEN** les lignes sont affichées dans l'ordre NVIDIA Corp., LVMH, Sanofi

### Requirement: RG-111 Colonne « Durée de détention »
La colonne « Durée de détention » SHALL afficher la durée totale des périodes de détention de la ligne, calculée et présentée comme dans le panneau (RG-87, RG-88), suivie en dessous de « <n> périodes » si la ligne en a au moins deux. La case est vide sans période et affiche « — » si une division d'actions n'a pas de ratio (RG-89). Le tri par cette colonne suit la durée affichée.

#### Scenario: Deux périodes
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un achat le 01/06/2026, et nous sommes le 05/12/2026
- **THEN** sa colonne « Durée de détention » affiche « 3 ans et 8 mois » suivi de « 2 périodes »

#### Scenario: Une seule période
- **WHEN** la ligne LVMH a été achetée le 01/06/2026, n'a jamais été vendue et nous sommes le 05/12/2026
- **THEN** sa colonne « Durée de détention » affiche « 6 mois », sans nombre de périodes

### Requirement: RG-112 Colonne « Écart avec le CW8 »
La colonne « Écart avec le CW8 » SHALL afficher l'écart de la ligne avec le CW8 (RG-103) sous la forme « <écart> pts », signé et coloré comme dans le panneau. Elle affiche « — », sans couleur, lorsque la comparaison de la ligne au CW8 n'est pas calculable (RG-104).

#### Scenario: Ligne plus performante que le CW8
- **WHEN** la ligne Sumitomo Corp. a une performance annualisée de 86,13 % et une performance CW8 à flux identiques de 16,74 %
- **THEN** sa colonne « Écart avec le CW8 » affiche « +69,4 pts » en vert

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue et aucun cours n'a jamais pu être récupéré pour elle
- **THEN** sa colonne « Écart avec le CW8 » affiche « — »

### Requirement: RG-113 Ouverture du panneau par un clic sur la ligne
Un clic n'importe où sur une ligne du tableau de la liste des lignes SHALL avoir le même effet qu'un clic sur le nom de son instrument : ouvrir son panneau (RG-79) ou sa page de secours (RG-82). Sélectionner du texte dans la ligne n'ouvre rien. Au clavier, le nom de l'instrument reste le seul élément de la ligne atteint avec la touche Tab.

#### Scenario: Clic sur un chiffre
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur le gain de la ligne Sanofi
- **THEN** le panneau de la ligne Sanofi s'affiche par-dessus la liste, qui reste filtrée derrière lui

#### Scenario: Ouverture au clavier
- **WHEN** l'utilisateur atteint « Sanofi » avec la touche Tab et appuie sur Entrée
- **THEN** le panneau de la ligne Sanofi s'affiche, et à sa fermeture la sélection clavier revient sur « Sanofi »

## MODIFIED Requirements

### Requirement: RG-08 Liste des lignes
L'application SHALL afficher toutes les lignes, détenues et soldées (ordre défini par RG-26), avec les colonnes « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée » et « Écart avec le CW8 ». Sous le nom figure « <code ISIN> · <symbole> », ou le code ISIN seul. Sans ligne, seul le message « Aucune ligne. Importez un export de votre courtier. » remplace les chiffres clés (RG-61) et le tableau.

#### Scenario: Aucune opération importée
- **WHEN** l'utilisateur ouvre la liste des lignes sans avoir rien importé
- **THEN** le message « Aucune ligne. Importez un export de votre courtier. » et le bouton « Importer » sont affichés

#### Scenario: Colonnes d'une ligne
- **WHEN** l'utilisateur ouvre la liste des lignes contenant la ligne Sanofi, de symbole « SAN:xpar »
- **THEN** les neuf colonnes sont affichées dans l'ordre, sans « Quantité détenue » ni « Total perçu », et « FR0000120578 · SAN:xpar » est affiché sous « Sanofi »

### Requirement: RG-83 Chiffres clés d'une ligne
Sous l'en-tête, le panneau SHALL afficher, dans cet ordre, les chiffres clés « Performance annualisée » (RG-12, RG-13, RG-19), « CW8 à flux identiques » (RG-102 à RG-104), « Rendement total » (RG-85), « Gain » (RG-59), « Capital max engagé » (RG-84), « Total perçu » (RG-23) et, pour une ligne détenue seulement, « Dernier cours » (RG-86). Ceux qui figurent aussi dans la liste des lignes y ont les mêmes valeurs ; ils suivent RG-62.

#### Scenario: Ligne détenue
- **WHEN** l'utilisateur ouvre le panneau de la ligne LVMH, détenue et valorisée
- **THEN** les sept chiffres clés sont affichés dans l'ordre, « Total perçu » juste après « Capital max engagé » et « Gain » ayant la même valeur que dans la liste des lignes

#### Scenario: Ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un dividende de 100,80 € et une vente de 2 696,50 €
- **THEN** six chiffres clés sont affichés, sans « Dernier cours », le dernier étant « Total perçu » à « 2 797,30 € »

### Requirement: RG-85 Rendement total
Le rendement total d'une ligne SHALL être son gain (RG-59) divisé par son total investi (RG-23), affiché en pourcentage avec 2 décimales, signé et coloré comme une performance (RG-62). Dans le panneau, il est suivi de « Total investi : <montant> » ; dans la liste des lignes, il est affiché seul. Il affiche « — » si le gain est « — » ou si le total investi est nul.

#### Scenario: Ligne en gain
- **WHEN** la ligne LVMH a un gain de +226,00 € et un total investi de 1 200,00 €
- **THEN** son rendement total affiché est « 18,83 % », en vert, suivi dans le panneau de « Total investi : 1 200,00 € » et seul dans la colonne « Rendement total » de la liste

#### Scenario: Rachat après une vente totale
- **WHEN** la ligne a un gain de +300,00 €, un achat de 1 000,00 € vendu en totalité puis un rachat de 1 000,00 €
- **THEN** son rendement total affiché est « 15,00 % », suivi de « Total investi : 2 000,00 € »

### Requirement: RG-97 Opérations exclues signalées dans la liste des lignes
Dans la liste des lignes, une ligne qui a au moins une opération exclue SHALL afficher sous le nom de l'instrument, après le code ISIN et le symbole, « · 1 opération exclue » ou « · <n> opérations exclues ». Une ligne sans opération exclue n'a pas de mention.

#### Scenario: Une opération exclue
- **WHEN** le dividende de la ligne soldée Sanofi, de symbole « SAN:xpar », est exclu et l'utilisateur ouvre la liste des lignes
- **THEN** « FR0000120578 · SAN:xpar · 1 opération exclue » est affiché sous « Sanofi »

### Requirement: RG-93 Exclusion d'une opération
Dans les opérations importées, chaque opération et opération sur titres non exclue SHALL avoir, dans la colonne « Calcul », un bouton « Exclure ». Un clic l'exclut du calcul (RG-95), sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération exclue du calcul. » L'exclusion est conservée jusqu'à la réintégration (RG-94) ou la suppression de l'opération avec son import (RG-32).

#### Scenario: Exclure un dividende
- **WHEN** la ligne Sanofi a un transfert entrant de -2 400,00 €, un dividende de 100,80 € et une vente de 2 696,50 €, et l'utilisateur clique sur « Exclure » pour le dividende
- **THEN** le panneau affiche « Opération exclue du calcul. », le dividende ne figure plus dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 696,50 € »

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur a exclu un achat, supprime l'import qui l'a créé puis réimporte le même fichier
- **THEN** l'achat est de nouveau importé et inclus dans le calcul

### Requirement: RG-94 Réintégration d'une opération exclue
Une opération exclue SHALL avoir, à la place du bouton « Exclure », un bouton « Réintégrer ». Un clic la réintègre dans le calcul, sans demande de confirmation : le panneau à jour reste ouvert, avec en haut le message « Opération réintégrée dans le calcul. »

#### Scenario: Réintégrer un dividende
- **WHEN** le dividende de 100,80 € de la ligne Sanofi est exclu et l'utilisateur clique sur « Réintégrer »
- **THEN** le panneau affiche « Opération réintégrée dans le calcul. », le dividende figure de nouveau dans les flux retenus et le chiffre clé « Total perçu » du panneau affiche « 2 797,30 € »
