## ADDED Requirements

### Requirement: RG-196 Frise du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher, entre les chiffres clés (RG-61) et le champ « Rechercher une ligne », la section « Frise du portefeuille » : un graphique dont l'axe horizontal est le temps, du plus ancien point d'opération (RG-198) à aujourd'hui si au moins une ligne est détenue, au plus récent point d'opération sinon. Les périodes de détention du portefeuille (RG-197) y figurent en bandes grises.

#### Scenario: Une ligne détenue et une ligne soldée
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2021 et une vente totale le 01/03/2024, la ligne LVMH un achat le 03/02/2025, et l'utilisateur ouvre la liste des lignes le 10/12/2026
- **THEN** la section « Frise du portefeuille » est affichée entre les chiffres clés et le champ « Rechercher une ligne », et son axe va du 05/01/2021 au 10/12/2026

#### Scenario: Lignes toutes soldées
- **WHEN** toutes les lignes sont soldées et la plus récente opération est un dividende de Sanofi du 10/05/2024
- **THEN** l'axe de la frise du portefeuille finit le 10/05/2024

### Requirement: RG-197 Périodes de détention du portefeuille
Une période de détention du portefeuille SHALL commencer le jour où, à la fin du jour, au moins une ligne prise en compte dans les courbes (RG-204) a une quantité détenue (RG-09) strictement positive alors qu'aucune n'en avait à la fin de la veille, et se terminer le jour où, à la fin du jour, aucune n'en a plus. La période en cours se termine aujourd'hui.

#### Scenario: Lignes détenues l'une après l'autre
- **WHEN** la ligne Sanofi est détenue du 05/01/2021 au 01/03/2024, la ligne LVMH à partir du 03/02/2025, et nous sommes le 10/12/2026
- **THEN** le portefeuille a deux périodes de détention, du 05/01/2021 au 01/03/2024 et du 03/02/2025 à aujourd'hui

#### Scenario: Lignes détenues en même temps
- **WHEN** la ligne Sanofi est détenue du 05/01/2021 au 01/03/2024 et la ligne LVMH à partir du 02/01/2023
- **THEN** le portefeuille a une seule période de détention, commencée le 05/01/2021

### Requirement: RG-198 Points des opérations sur la frise du portefeuille
Sous les courbes, la frise du portefeuille SHALL afficher, à chaque date, un point par type d'opération non exclue de ce jour, toutes lignes ayant au moins un flux retenu confondues, avec les couleurs et tailles de RG-167 : orange pour un achat ou un transfert entrant, vert pour une vente, vert et plus petit pour un dividende, gris pour une division d'actions. Une opération exclue (RG-95) n'a pas de point.

#### Scenario: Deux achats le même jour
- **WHEN** les lignes LVMH et NVIDIA Corp. ont chacune un achat le 02/01/2025
- **THEN** la frise du portefeuille a un seul point orange au 02/01/2025

#### Scenario: Division d'une ligne sans flux retenu
- **WHEN** la ligne Alpha n'a qu'un achat exclu du 02/01/2019 et une division non exclue du 10/06/2020, et la ligne LVMH un achat du 02/01/2024
- **THEN** la frise du portefeuille n'a qu'un point, au 02/01/2024, et son axe commence le 02/01/2024

### Requirement: RG-199 Infobulle d'un point de la frise du portefeuille
Au survol d'un point, ou à son toucher, une infobulle SHALL afficher la date puis une ligne par opération non exclue de ce jour, par nom d'instrument puis dans l'ordre des opérations importées : « <libellé> de <quantité> action(s) <instrument> : <montant> », « Dividende de <instrument> : <montant> » ou « Division d'actions de <instrument> (ratio <r>) ». Au-delà de 10 opérations, les 9 premières sont suivies de « Et <n> autres opérations. »

#### Scenario: Deux achats le même jour
- **WHEN** l'utilisateur survole le point du 02/01/2025, jour d'un achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE pour -1 000,00 € et d'un achat de 10 actions NVIDIA Corp. pour -1 380,00 €
- **THEN** l'infobulle affiche « 02/01/2025 », « Achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE : -1 000,00 € » puis « Achat de 10 actions NVIDIA Corp. : -1 380,00 € »

#### Scenario: Douze dividendes le même jour
- **WHEN** l'utilisateur survole le point d'un jour où 12 lignes ont perçu un dividende
- **THEN** l'infobulle affiche la date, 9 dividendes puis « Et 3 autres opérations. »

### Requirement: RG-200 Argent net engagé du portefeuille
La frise du portefeuille SHALL tracer en escalier pointillé l'argent net engagé de chaque période du portefeuille (RG-197) : à chaque date, l'opposé de la somme des flux retenus des lignes prises en compte (RG-204) datés de cette période jusqu'à ce jour inclus, chaque période partant de zéro. La période en cours va jusqu'à aujourd'hui. Il peut être négatif ; un flux hors de toute période n'y entre pas.

#### Scenario: Vente totale d'une ligne pendant la détention d'une autre
- **WHEN** la ligne Sanofi a un achat de -1 000,00 € le 02/01/2024 et une vente totale de 1 500,00 € le 03/03/2025, et la ligne LVMH un achat de -1 000,00 € le 02/01/2025, jamais vendu
- **THEN** l'argent net engagé du portefeuille vaut 1 000,00 € à partir du 02/01/2024, 2 000,00 € à partir du 02/01/2025, puis 500,00 € à partir du 03/03/2025

### Requirement: RG-201 Valeur du portefeuille sur la frise
La frise SHALL tracer en courbe pleine, sur les périodes du portefeuille (RG-197), sa valeur : chaque jour, la somme, pour les lignes prises en compte (RG-204), de la quantité détenue à la fin du jour multipliée par le cours de ce jour, comme la valeur de la ligne (RG-177). Une ligne détenue compte pour sa valeur actuelle (RG-11) à partir de la date de celle-ci. La période en cours finit comme le placement CW8 (RG-202).

#### Scenario: Deux lignes détenues
- **WHEN** le 03/03/2025, la ligne LVMH détient 2 actions et clôture à 550,00 €, et la ligne NVIDIA Corp. détient 10 actions et clôture à 130,00 €
- **THEN** la valeur du portefeuille vaut 2 400,00 € le 03/03/2025

#### Scenario: Ligne vendue pendant la détention d'une autre
- **WHEN** la ligne Sanofi est entièrement vendue le 03/03/2025 et la ligne LVMH reste détenue
- **THEN** la courbe de la valeur du portefeuille continue sans interruption et ne compte plus Sanofi à partir du 03/03/2025

### Requirement: RG-202 Placement CW8 sur la frise du portefeuille
La frise SHALL tracer en courbe pleine, pour chaque période du portefeuille (RG-197), la valeur quotidienne d'un placement CW8 recevant selon RG-101 les seuls flux retenus des lignes prises en compte (RG-204) datés de cette période. La période en cours finit à la date de la valeur actuelle la plus récente des lignes prises en compte ou, sans elle, au plus récent cours du CW8 conservé ou au dernier flux retenu s'il est plus récent. La valeur peut être négative.

#### Scenario: Achats de deux lignes
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 500,00 €, et la ligne NVIDIA Corp. un achat de -1 100,00 € le 02/06/2025, jour où il clôture à 550,00 €
- **THEN** la courbe vaut 1 000,00 € le 02/01/2025 et 2 200,00 € le 02/06/2025, soit 4 parts

#### Scenario: Concordance avec le chiffre clé
- **WHEN** le portefeuille n'a qu'une période de détention, en cours, aucune ligne n'est écartée des courbes et tous les flux retenus sont datés de cette période
- **THEN** la courbe finit sur la valeur des parts restantes du placement du chiffre clé « CW8 à flux identiques » (RG-105)

### Requirement: RG-203 Fin d'une période du portefeuille
Le jour où une période du portefeuille se termine, chaque courbe SHALL finir sur sa valeur avant les ventes de ce jour, toutes lignes confondues : les quantités détenues avant ces ventes multipliées par le cours de clôture de ce jour pour la valeur du portefeuille ; l'argent net engagé et le placement CW8 sans les flux de ces ventes. Les autres opérations du jour comptent.

#### Scenario: Dernière ligne vendue avec plus-value
- **WHEN** la seule ligne détenue, LVMH, a un achat de 10 actions pour -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 100,00 €, et une vente totale de 1 500,00 € le 02/01/2026, jour où LVMH clôture à 151,00 € et le CW8 à 110,00 €
- **THEN** le 02/01/2026, la valeur du portefeuille finit à 1 510,00 €, l'argent net engagé à 1 000,00 € et le placement CW8 à 1 100,00 €

### Requirement: RG-204 Lignes écartées des courbes du portefeuille
Une ligne SHALL être écartée des courbes et des périodes de la frise du portefeuille lorsque sa valeur n'est pas tracée sur sa frise (RG-178, RG-179, RG-188), ou lorsqu'un de ses flux retenus est antérieur au plus ancien cours du CW8 conservé. Ses flux n'entrent alors ni dans l'argent net engagé, ni dans la valeur du portefeuille, ni dans le placement CW8 ; ses points d'opérations restent affichés. Les autres lignes sont prises en compte.

#### Scenario: Ligne sans cours historique
- **WHEN** la ligne LVMH n'a aucun cours historique conservé et la ligne NVIDIA Corp. a sa valeur tracée sur sa frise
- **THEN** les trois courbes de la frise du portefeuille ne comptent que les flux et la valeur de NVIDIA Corp., et les points des opérations de LVMH sont affichés

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** Sanofi est écartée des trois courbes de la frise du portefeuille

### Requirement: RG-205 Messages des lignes écartées
Sous la frise du portefeuille, chaque ligne écartée (RG-204) SHALL être signalée, par nom d'instrument, par « Valeur de <instrument> non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison. » si sa valeur n'est pas tracée sur sa frise, sinon par « Cours du CW8 inconnu au <date> pour <instrument> : la ligne est écartée des courbes. », <date> étant celle de son plus ancien flux retenu.

#### Scenario: Ligne sans cours historique
- **WHEN** la ligne LVMH Moët Hennessy Louis Vuitton SE est écartée parce que sa valeur n'est pas tracée sur sa frise
- **THEN** la frise du portefeuille est suivie de « Valeur de LVMH Moët Hennessy Louis Vuitton SE non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison. »

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi, dont la valeur est tracée sur sa frise, a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** la frise du portefeuille est suivie de « Cours du CW8 inconnu au 05/01/2009 pour Sanofi : la ligne est écartée des courbes. »

### Requirement: RG-206 Placement CW8 du portefeuille non tracé
Lorsqu'aucun cours du CW8 n'est conservé, la frise du portefeuille SHALL être affichée sans la courbe du placement CW8, suivie de « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. », <date> étant celle du plus ancien flux retenu daté d'une période du portefeuille ; aucune ligne n'est alors écartée faute de cours du CW8 (RG-204).

#### Scenario: Cours jamais actualisés
- **WHEN** aucun cours du CW8 n'est conservé et le plus ancien flux retenu d'une période du portefeuille date du 05/01/2021
- **THEN** la frise du portefeuille affiche l'argent net engagé et la valeur du portefeuille, sans courbe du placement CW8, suivis de « Cours du CW8 inconnu au 05/01/2021 : le placement CW8 n'est pas tracé. »

### Requirement: RG-207 Valeur actuelle sur la frise du portefeuille
Lorsqu'au moins une ligne est détenue, que le chiffre clé « Valeur actuelle » (RG-27) a une valeur et qu'aucune ligne n'est écartée (RG-204), la frise du portefeuille SHALL placer un point à la date de la valeur actuelle la plus récente des lignes, au montant de ce chiffre clé. Son infobulle affiche la date, « Valeur actuelle : <montant> » et, si la courbe du placement CW8 est tracée, « CW8 à flux identiques : <montant> », valeur de cette courbe à cette date.

#### Scenario: Comparaison au bout de la frise
- **WHEN** le chiffre clé « Valeur actuelle » affiche « 52 300,00 € », la valeur actuelle la plus récente est datée du 09/12/2026 et la courbe du placement CW8 vaut 49 800,00 € ce jour-là
- **THEN** la frise du portefeuille a un point au 09/12/2026, dont l'infobulle affiche « 09/12/2026 », « Valeur actuelle : 52 300,00 € » et « CW8 à flux identiques : 49 800,00 € »

### Requirement: RG-208 Infobulle des courbes du portefeuille
Au survol de la frise du portefeuille hors d'un point, ou à son toucher, une infobulle SHALL afficher, pour un jour d'une période du portefeuille (RG-197), sa date, « Argent net engagé : <montant> » et, si ce jour est couvert par la courbe correspondante, « Valeur du portefeuille : <montant> » puis « CW8 à flux identiques : <montant> ». Hors d'une période, aucune infobulle des courbes n'est affichée.

#### Scenario: Survol d'un jour de détention
- **WHEN** l'utilisateur survole le 03/03/2025, jour où l'argent net engagé vaut 2 100,00 €, la valeur du portefeuille 2 400,00 € et le placement CW8 2 250,00 €
- **THEN** l'infobulle affiche « 03/03/2025 », « Argent net engagé : 2 100,00 € », « Valeur du portefeuille : 2 400,00 € » et « CW8 à flux identiques : 2 250,00 € »

#### Scenario: Survol entre deux périodes
- **WHEN** aucune ligne n'est détenue entre le 02/03/2024 et le 02/02/2025 et l'utilisateur survole le 15/10/2024
- **THEN** aucune infobulle n'est affichée

### Requirement: RG-209 Frise du portefeuille sans flux retenu
Lorsqu'il existe des lignes mais qu'aucune n'a de flux retenu (RG-100), la section « Frise du portefeuille » SHALL afficher « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. » à la place du graphique et de sa légende.

#### Scenario: Toutes les opérations exclues
- **WHEN** toutes les opérations de toutes les lignes sont exclues et l'utilisateur ouvre la liste des lignes
- **THEN** la section « Frise du portefeuille » affiche « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. »

### Requirement: RG-210 Frise du portefeuille sans période de détention
Lorsque des lignes prises en compte (RG-204) ont des flux retenus mais qu'aucune n'a de période de détention, la frise du portefeuille SHALL afficher son axe et les points des opérations, sans aucune courbe ni infobulle des courbes, suivis de « Aucune période de détention : les courbes ne sont pas tracées. »

#### Scenario: Achats tous exclus
- **WHEN** les achats et transferts entrants de toutes les lignes sont exclus et des dividendes sont retenus
- **THEN** la frise du portefeuille affiche les points des dividendes, sans courbe, suivis de « Aucune période de détention : les courbes ne sont pas tracées. »

### Requirement: RG-211 Frise du portefeuille indisponible
Si JavaScript est désactivé ou si le navigateur ne peut pas dessiner la frise du portefeuille, la section « Frise du portefeuille » SHALL afficher à la place du graphique « La frise ne peut pas s'afficher. Les chiffres du portefeuille restent indiqués dans les chiffres clés et la liste des lignes. » ; le reste de la liste des lignes est inchangé et utilisable.

#### Scenario: JavaScript désactivé
- **WHEN** l'utilisateur ouvre la liste des lignes avec JavaScript désactivé
- **THEN** la section « Frise du portefeuille » affiche « La frise ne peut pas s'afficher. Les chiffres du portefeuille restent indiqués dans les chiffres clés et la liste des lignes. » et les chiffres clés et le tableau des lignes sont affichés

### Requirement: RG-212 Légende de la frise du portefeuille
Sous la frise du portefeuille, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende » et « Division d'actions ».

#### Scenario: Lignes toutes soldées, sans division
- **WHEN** toutes les lignes sont soldées, ont des achats, des ventes et des dividendes, sans division d'actions, et aucune n'est écartée
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende », sans « Valeur actuelle » ni « Division d'actions »

### Requirement: RG-213 Division des cours en ligne absente des opérations d'une ligne du portefeuille
Lorsqu'une ligne prise en compte (RG-204) a une division publiée par la source des cours sans équivalent dans ses opérations (RG-189), la frise du portefeuille SHALL compter sa valeur selon la quantité détenue et être suivie, par nom d'instrument, de « Division d'actions du <date> de <instrument> présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. »

#### Scenario: Division manquante dans l'export
- **WHEN** la source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne n'a aucune division d'actions
- **THEN** la frise du portefeuille est suivie de « Division d'actions du 10/06/2024 de NVIDIA Corp. présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. »

## MODIFIED Requirements

### Requirement: RG-76 Chiffres clés indépendants de la recherche
Les six chiffres clés (RG-61), la date des derniers cours (RG-63), les mentions « Cours du <date> » (RG-64) et la frise du portefeuille (RG-196) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours.

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les six chiffres clés affichent les mêmes valeurs qu'avant la recherche

#### Scenario: Frise pendant une recherche
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée dans le tableau
- **THEN** la frise du portefeuille garde les points, les courbes et la légende qu'elle avait avant la recherche
