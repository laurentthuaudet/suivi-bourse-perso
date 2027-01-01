# 08-periode-de-calcul Specification

## Purpose

Choisir, dans la liste des lignes, la période sur laquelle les chiffres du portefeuille, de la liste et des panneaux sont calculés, et comparer cette période au CW8.

## Requirements

### Requirement: RG-275 Choix de la période
Entre le message éventuel des lignes à corriger (RG-245) et les chiffres clés (RG-61), la liste des lignes SHALL proposer le choix « Période de calcul » : les raccourcis de RG-276, les champs de date « Début » et « Fin », remplis avec la période en cours, et le bouton « Appliquer ». Il est absent sans ligne (RG-08). La période est dite choisie dès qu'elle diffère de « Depuis le début » (RG-277).

#### Scenario: Deux dates saisies
- **WHEN** la première opération date du 05/01/2021, nous sommes le 01/12/2026, l'utilisateur saisit 01/01/2024 et 31/12/2025 puis clique sur « Appliquer »
- **THEN** les chiffres clés et la liste sont calculés du 01/01/2024 au 31/12/2025 et les deux champs affichent ces dates

### Requirement: RG-276 Raccourcis de période
Les raccourcis SHALL être « Cette année », depuis le 1er janvier de l'année en cours, « 1 an » et « 3 ans », depuis la même date un an ou trois ans plus tôt, et « Depuis le début », tous jusqu'à aujourd'hui. Un clic applique aussitôt la période ; celui en cours est signalé. Un raccourci qui ne commencerait pas après la première opération (RG-278) n'est pas proposé, sauf « Depuis le début ».

#### Scenario: Un an
- **WHEN** la première opération date du 05/01/2021, nous sommes le 01/12/2026 et l'utilisateur clique sur « 1 an »
- **THEN** la période va du 01/12/2025 au 01/12/2026 et « 1 an » est signalé

#### Scenario: Première opération récente
- **WHEN** la première opération date du 15/03/2025 et nous sommes le 01/12/2026
- **THEN** « Cette année », « 1 an » et « Depuis le début » sont proposés, sans « 3 ans »

### Requirement: RG-277 Depuis le début
Sans autre choix, la période SHALL être « Depuis le début », de la première opération (RG-278) à aujourd'hui : tous les chiffres, libellés et lignes sont ceux des autres capacités, sans aucune des règles RG-280 à RG-297. Saisir ces deux dates a le même effet.

#### Scenario: Ouverture de l'application
- **WHEN** l'utilisateur ouvre l'application
- **THEN** « Depuis le début » est signalé, toutes les lignes sont affichées et le chiffre clé « Performance annualisée » porte sur tous les flux (RG-15)

### Requirement: RG-278 Dates acceptées
La date de début SHALL être au plus tôt celle de la première opération importée, opérations sur titres et opérations exclues comprises, et au plus tard la date de fin ; la date de fin est au plus tard aujourd'hui, à l'heure de Paris. Une période d'un seul jour est acceptée.

#### Scenario: Début le jour de la première opération
- **WHEN** la première opération date du 05/01/2021 et l'utilisateur applique la période du 05/01/2021 au 31/12/2025
- **THEN** la période est acceptée et les chiffres comptent cette opération

### Requirement: RG-279 Période refusée
Une période saisie, ou présente dans l'adresse, qui ne respecte pas RG-278 SHALL afficher sous le champ concerné « Saisissez une date de début valide. », « Saisissez une date de fin valide. », « La date de début doit être au plus tôt le <date>, date de votre première opération. », « La date de fin doit être au plus tard aujourd'hui. » ou « La date de début doit être au plus tard la date de fin. », suivi de « Les chiffres sont affichés depuis le début. » Les champs gardent la saisie.

#### Scenario: Début trop ancien
- **WHEN** la première opération date du 05/01/2021 et la période demandée va du 01/01/2020 au 31/12/2025
- **THEN** « La date de début doit être au plus tôt le 05/01/2021, date de votre première opération. Les chiffres sont affichés depuis le début. » est affiché sous « Début » et les chiffres sont ceux de « Depuis le début »

#### Scenario: Import supprimé
- **WHEN** la période du 01/03/2024 au 31/12/2025 est en cours et la suppression d'un import fait passer la première opération au 15/06/2024
- **THEN** au retour sur cette période, le même message est affiché avec la date du 15/06/2024

### Requirement: RG-280 Valeur au début de la période
Une action détenue avant les achats et les ventes de la date de début SHALL compter, à cette date, comme un achat du montant de sa valeur ce jour-là (RG-282) : la quantité détenue après les divisions et les effets de ce jour (RG-225), multipliée par le cours. Les opérations antérieures ne comptent plus dans les montants ; celles de la date de début comptent toutes.

#### Scenario: Action achetée avant la période
- **WHEN** la ligne Alpha, payée 600,00 €, vaut 1 000,00 € à la date de début et 1 200,00 € aujourd'hui, sans opération entre les deux
- **THEN** sur la période, son « Total investi » est de 1 000,00 € et son gain de « +200,00 € »

#### Scenario: Achat le jour du début
- **WHEN** la ligne Alpha détient 10 actions cotées 100,00 € à la date de début et 5 actions sont achetées ce jour-là pour 510,00 €
- **THEN** sa valeur au début est de 1 000,00 €, sans les 5 actions, et son « Total investi » de 1 510,00 €

### Requirement: RG-281 Valeur à la fin de la période
La valeur à la fin de la période SHALL remplacer la valeur actuelle dans tous les chiffres de la période. Si la période finit aujourd'hui, c'est la valeur actuelle et sa date (RG-11). Sinon, c'est la quantité détenue après toutes les opérations de la date de fin multipliée par le cours de ce jour (RG-282), datée de la date de fin ; les opérations postérieures ne comptent pas.

#### Scenario: Ligne vendue après la période
- **WHEN** la ligne Alpha détient 10 actions cotées 50,00 € le 30/06/2026, toutes vendues le 15/09/2026, et la période finit le 30/06/2026
- **THEN** sa valeur à la fin est de 500,00 € et la vente ne compte pas

### Requirement: RG-282 Cours à une date passée
Le cours utilisé à une date de la période SHALL être la clôture conservée de ce jour (RG-180) ou, sans cotation ce jour-là, du dernier jour coté avant, convertie en euros (RG-184) et recalée sur les divisions, les effets et les actions gratuites comme sur la frise (RG-187, RG-237, RG-269). Pour aujourd'hui, c'est le dernier cours récupéré (RG-11).

#### Scenario: Début un jour sans cotation
- **WHEN** la période commence le 01/01/2026, jour sans cotation, et la ligne Alpha a clôturé à 100,00 € le 31/12/2025
- **THEN** sa valeur au début est calculée avec le cours de 100,00 €

### Requirement: RG-283 Valeur inconnue à une date
La valeur d'une ligne détenue à une date passée SHALL être inconnue s'il n'existe à cette date ou avant aucun cours ou taux de change conservé, si un ancien titre lui a été rattaché après cette date (RG-228), ou si une division ou un effet sans équivalent dans les cours en ligne (RG-188, RG-237) est daté de ce jour, d'un jour ultérieur ou d'un jour postérieur à celui du cours retenu (RG-282). Aujourd'hui, elle l'est dans les cas de RG-11.

#### Scenario: Aucun cours au début
- **WHEN** la ligne Alpha est détenue le 01/03/2024, date de début, et son plus ancien cours conservé date du 10/05/2024
- **THEN** sa valeur au 01/03/2024 est inconnue

### Requirement: RG-284 Chiffres calculés sur la période
Sur une période choisie, les chiffres de chaque ligne (RG-12, RG-13, RG-23, RG-59, RG-84, RG-85, RG-101 à RG-104) et les chiffres clés du portefeuille (RG-15, RG-27, RG-60, RG-105, RG-108, RG-244) SHALL être calculés selon leurs règles avec les seuls flux de la période : valeur au début (RG-280), opérations non exclues du début à la fin, ces deux jours compris, et valeur à la fin (RG-281).

#### Scenario: Dividende pendant la période
- **WHEN** la ligne Alpha vaut 1 000,00 € le 01/12/2025, verse un dividende de 50,00 € le 01/12/2026, date de fin, et vaut 1 050,00 € ce jour-là
- **THEN** sur la période, son gain est de « +100,00 € », son rendement de « 10,00 % » et sa performance annualisée de « 10,00 % »

### Requirement: RG-285 Ligne sans valeur connue sur la période
Une ligne affichée dont la valeur est inconnue (RG-283) au début ou à la fin de la période, ou dont une division d'actions n'a pas de ratio, SHALL afficher « — » pour cette valeur, son gain, son rendement, sa performance annualisée et son écart avec le CW8, et, si elle est inconnue au début, pour son total investi et son capital max engagé. Sous son nom figure « · valeur inconnue au <date> », ou seulement « (division à renseigner) » (RG-109) si un ratio manque.

#### Scenario: Valeur inconnue au début
- **WHEN** la valeur de la ligne Alpha est inconnue le 01/03/2024, date de début
- **THEN** « · valeur inconnue au 01/03/2024 » est affiché sous « Alpha », avec « — » en « Total investi » et en « Gain »

### Requirement: RG-286 Flux retenus sur la période
Sur une période choisie, la section « Flux retenus pour le calcul » (RG-90) SHALL présenter « Valeur au début de la période », à la date de début et en montant négatif, puis les flux de la période, puis, pour une ligne détenue à la fin, sa valeur à la fin (RG-281). Une valeur inconnue y affiche « — ».

#### Scenario: Ligne détenue avant la période
- **WHEN** la ligne Alpha vaut 1 000,00 € le 01/12/2025, date de début, a un dividende de 50,00 € le 15/05/2026 et vaut 1 200,00 € le 01/12/2026, aujourd'hui
- **THEN** les flux retenus sont « Valeur au début de la période » -1 000,00 €, « Dividende » 50,00 € et « Valeur actuelle » 1 200,00 €

### Requirement: RG-287 Rendement de la période du portefeuille
Le chiffre clé « Rendement de la période » SHALL être le taux obtenu comme la performance annualisée du portefeuille (RG-15), sur les flux de la période de toutes les lignes, en remplaçant l'année de 365 jours par le nombre de jours du premier au dernier de ces flux, valeurs à la fin comprises. Il est affiché comme une performance (RG-62), ou « — » s'il n'a pas de solution ou si ce nombre de jours est nul.

#### Scenario: Argent replacé pendant la période
- **WHEN** le portefeuille vaut 10 000,00 € au début, une ligne est vendue 5 000,00 € et une autre achetée 5 000,00 € le même jour, et il vaut 11 000,00 € à la fin
- **THEN** « Rendement de la période » affiche « 10,00 % »

### Requirement: RG-288 Portefeuille et lignes sans valeur connue
Sur une période choisie, et par exception à RG-15, RG-27, RG-60 et RG-108, les chiffres clés SHALL être calculés sans les lignes de RG-285, dont aucun montant ne compte. Sous les chiffres clés figure « Chiffres du portefeuille calculés sans <n> lignes, dont la valeur est inconnue au début ou à la fin de la période : <noms>. », par ordre alphabétique, « 1 ligne » au singulier. S'il ne reste aucune ligne, tous les chiffres clés affichent « — ».

#### Scenario: Une ligne écartée
- **WHEN** Alpha passe de 1 000,00 € à 1 100,00 €, Beta de 2 000,00 € à 2 100,00 € et la valeur de Gamma est inconnue au début
- **THEN** « Gain de la période » affiche « +200,00 € » et « Chiffres du portefeuille calculés sans 1 ligne, dont la valeur est inconnue au début ou à la fin de la période : Gamma. » est affiché

#### Scenario: Comparaison au CW8 sans la ligne écartée
- **WHEN** dans le même cas, le CW8 passe de 500,00 € à 525,00 € entre le début et la fin, sans autre opération
- **THEN** « Rendement de la période » affiche « 6,67 % », suivi de « CW8 : 5,00 % · Écart : +1,7 pts »

### Requirement: RG-289 Rendement du CW8 sur la période
Sous le rendement de la période, dans les chiffres clés et le panneau, SHALL figurer « CW8 : <rendement> · Écart : <écart> pts » : le rendement, calculé de la même façon, du placement CW8 recevant les flux de la période (RG-101), valeur au début comprise, et son écart en points (RG-103). Pour une ligne, c'est le gain de ce placement divisé par le total investi de la ligne. Elle est absente si l'un des deux rendements n'est pas calculable, mais ne dépend pas de la performance annualisée.

#### Scenario: Un mois
- **WHEN** la ligne Alpha passe de 1 000,00 € le 01/11/2026 à 1 030,00 € le 01/12/2026, et le CW8 de 500,00 € à 510,00 €
- **THEN** son panneau affiche « 3,00 % » en rendement de la période, suivi de « CW8 : 2,00 % · Écart : +1,0 pts »

### Requirement: RG-290 Lignes masquées par la période
Sur une période choisie, la liste SHALL n'afficher que les lignes détenues au moins un jour de la période, ou à son début (RG-280), et celles qui y ont un flux retenu, comme un dividende. Sous le tableau figure « <n> lignes masquées : ni détenues, ni concernées par une opération du <début> au <fin>. », « 1 ligne masquée : ni détenue, ni concernée […] » au singulier, rien si aucune n'est masquée.

#### Scenario: Ligne vendue avant la période
- **WHEN** Sanofi a été entièrement vendue le 01/03/2024, sans flux ensuite, et la période va du 01/12/2025 au 01/12/2026
- **THEN** Sanofi n'est pas dans la liste et « 1 ligne masquée : ni détenue, ni concernée par une opération du 01/12/2025 au 01/12/2026. » est affiché

#### Scenario: Dividende après la vente
- **WHEN** Sanofi a été entièrement vendue le 28/11/2025 et verse un dividende le 10/12/2025, pendant la période
- **THEN** Sanofi est affichée, avec ce dividende en « Total perçu »

### Requirement: RG-291 Aucune ligne concernée
Si la période masque toutes les lignes (RG-290), le tableau, la recherche et le nombre de lignes masquées SHALL être remplacés par « Aucune ligne détenue ni opération du <début> au <fin>. » Le choix de la période reste affiché ; les montants des chiffres clés affichent « 0,00 € », le rendement et les performances « — ».

#### Scenario: Période entre deux détentions
- **WHEN** la seule ligne a été vendue le 01/03/2024 et rachetée le 01/06/2026, et la période va du 01/01/2025 au 31/12/2025
- **THEN** « Aucune ligne détenue ni opération du 01/01/2025 au 31/12/2025. » est affiché

### Requirement: RG-292 Statut et durée sur la période
Sur une période choisie, le statut, la quantité de la colonne « Statut » (RG-109) et l'ordre par défaut (RG-26) SHALL être ceux de la date de fin, après ses opérations ; la colonne « Durée de détention » (RG-111) ne compte que les jours et les périodes de détention compris dans la période. Le chiffre clé « Dernier cours » (RG-86) n'est affiché que si la ligne est détenue à la date de fin.

#### Scenario: Ligne vendue depuis
- **WHEN** Alpha, achetée le 05/01/2021, détient 10 actions jusqu'à leur vente le 15/09/2026 et la période va du 01/01/2026 au 30/06/2026
- **THEN** Alpha affiche la pastille « 10 actions » et « 6 mois » en « Durée de détention »

### Requirement: RG-293 Libellés sur une période
Sur une période choisie, dans la liste et le panneau, « Rendement total » SHALL devenir « Rendement de la période » et « Gain total » « Gain de la période » ; si elle finit avant aujourd'hui, « Valeur actuelle » devient « Valeur au <fin> » et « Dernier cours » « Cours au <fin> ». Sous le chiffre clé « Total investi » figure « dont <montant> au début de la période », somme des valeurs au début.

#### Scenario: Période passée
- **WHEN** la période va du 01/01/2026 au 30/06/2026
- **THEN** la liste a les colonnes « Valeur au 30/06/2026 » et « Rendement de la période » à la place de « Valeur actuelle » et « Rendement total »

### Requirement: RG-294 Période rappelée dans le panneau
Sur une période choisie, le panneau SHALL afficher juste au-dessus de ses chiffres clés « Chiffres du <début> au <fin>. La frise, les périodes de détention et les opérations importées portent sur toute la durée. », sauf pour une ligne masquée (RG-295). La période ne se modifie pas dans le panneau.

#### Scenario: Ouverture d'un panneau
- **WHEN** la période « 1 an » est en cours le 01/12/2026 et l'utilisateur ouvre le panneau d'Alpha
- **THEN** « Chiffres du 01/12/2025 au 01/12/2026. La frise, les périodes de détention et les opérations importées portent sur toute la durée. » est affiché et son gain est celui de la liste

### Requirement: RG-295 Panneau d'une ligne masquée par la période
Le panneau d'une ligne masquée par la période (RG-290) SHALL afficher, à la place de ses chiffres clés et du rappel de RG-294, « Ligne ni détenue, ni concernée par une opération du <début> au <fin> : aucun chiffre pour cette période. » ; le reste du panneau est utilisable. À sa fermeture, la sélection clavier passe sur le champ « Rechercher une ligne », ou sur « Début » s'il est absent (RG-291), sauf retour dans le message de RG-248.

#### Scenario: Ligne ouverte depuis le message
- **WHEN** Sanofi est masquée par la période et l'utilisateur clique sur son nom dans le message des lignes à corriger
- **THEN** son panneau s'ouvre avec ce texte, sa frise et ses opérations importées

### Requirement: RG-296 Éléments indépendants de la période
La période choisie SHALL n'avoir aucun effet sur le message des lignes à corriger (RG-245), la date des derniers cours (RG-63), les mentions sous le nom des lignes affichées (RG-97, RG-219, RG-231), l'en-tête, les avertissements, la frise, les périodes de détention et les opérations importées du panneau, ni sur les pages « Portefeuille actuel », « Objectifs de cours » et « Imports ».

#### Scenario: Ligne à corriger masquée
- **WHEN** Sanofi a un événement de titres en attente et la période la masque
- **THEN** le message des lignes à corriger présente toujours Sanofi

### Requirement: RG-297 Mention « moins d'un an » sur une période
Sur une période choisie, la mention « moins d'un an » (RG-19) SHALL compter les jours du premier flux de la période, valeur au début comprise, jusqu'à la date de fin pour une ligne détenue à la fin ou pour un portefeuille qui en a une, jusqu'au dernier flux sinon.

#### Scenario: Cours de la veille
- **WHEN** la période « 1 an » va du 01/12/2025 au 01/12/2026, Alpha est détenue tout ce temps et son dernier cours date du 30/11/2026
- **THEN** sa performance annualisée n'a pas la mention « moins d'un an »

### Requirement: RG-298 Période conservée
La période en cours SHALL être conservée dans l'adresse de la liste et du panneau, avec le tri et la recherche, et donc dans tous les cas de RG-77, à l'ouverture et à la fermeture d'un panneau ou de sa page de secours, et après toute action ou saisie faite depuis le panneau. Un raccourci suit la date du jour ; des dates saisies ne changent pas. Changer de période conserve le tri et la recherche.

#### Scenario: Exclusion depuis le panneau
- **WHEN** la période « 3 ans » est en cours, l'utilisateur exclut un dividende dans le panneau d'Alpha puis ferme le panneau
- **THEN** la liste est toujours calculée sur « 3 ans », chiffres à jour

#### Scenario: Retour par le menu
- **WHEN** la période « 1 an » est en cours et l'utilisateur clique sur « Lignes » dans le menu
- **THEN** la liste est affichée « Depuis le début »
