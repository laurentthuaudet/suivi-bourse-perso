## ADDED Requirements

### Requirement: RG-166 Frise des opérations d'une ligne
Le panneau d'une ligne SHALL afficher, sous les chiffres clés (RG-83) et avant les périodes de détention (RG-87), la section « Frise des opérations » : un graphique dont l'axe horizontal est le temps, du plus ancien point d'opération (RG-167) à aujourd'hui pour une ligne détenue, au plus récent point d'opération pour une ligne soldée. Les périodes de détention y figurent en bandes grises.

#### Scenario: Ligne soldée
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, qui a un transfert entrant le 05/01/2021, un dividende le 10/05/2022 et une vente totale le 01/03/2024
- **THEN** la section « Frise des opérations » est affichée entre les chiffres clés et « Périodes de détention », son axe va du 05/01/2021 au 01/03/2024 et une bande grise couvre la période du 05/01/2021 au 01/03/2024

#### Scenario: Ligne détenue
- **WHEN** la ligne LVMH, achetée le 03/02/2025 et jamais vendue, est ouverte le 09/12/2026
- **THEN** l'axe de la frise va du 03/02/2025 au 09/12/2026

### Requirement: RG-167 Points des opérations sur la frise
Sous les courbes, la frise SHALL afficher un point par opération et opération sur titres non exclue de la ligne, à sa date : orange pour un achat ou un transfert entrant, vert pour une vente, vert et plus petit pour un dividende, gris pour une division d'actions. Une opération exclue (RG-95) n'a pas de point.

#### Scenario: Dividende exclu
- **WHEN** le dividende du 10/05/2022 de la ligne Sanofi est exclu et l'utilisateur ouvre son panneau
- **THEN** la frise a un point orange au 05/01/2021, un point vert au 01/03/2024 et aucun point au 10/05/2022

### Requirement: RG-168 Infobulle d'un point d'opération
Au survol d'un point d'opération, ou à son toucher sur un écran tactile, une infobulle SHALL afficher la date, puis une ligne par opération non exclue de ce jour, dans l'ordre des opérations importées : « <libellé> de <quantité> action(s) : <montant> » pour un achat, une vente ou un transfert entrant, « Dividende : <montant> », ou le libellé de RG-25 pour une division. Elle disparaît comme celle de RG-129.

#### Scenario: Survol d'une vente
- **WHEN** l'utilisateur survole le point de la vente de 30 actions Sanofi du 01/03/2024, d'un montant de 2 696,50 €
- **THEN** l'infobulle affiche « 01/03/2024 » puis « Vente de 30 actions : 2 696,50 € »

#### Scenario: Survol d'une division
- **WHEN** l'utilisateur survole le point de la division d'actions du 10/06/2024 de NVIDIA Corp., de ratio 10
- **THEN** l'infobulle affiche « 10/06/2024 » puis « Division d'actions (ratio 10) »

### Requirement: RG-169 Argent net engagé
La frise SHALL tracer en escalier pointillé l'argent net engagé : à chaque date, les achats et transferts entrants moins les ventes et dividendes retenus jusqu'à ce jour inclus, soit l'opposé de la somme des flux retenus (RG-90), du premier flux retenu à la fin de l'axe (RG-166). Il peut être négatif ; une division d'actions ne le modifie pas.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025 et un dividende de 26,00 € le 24/04/2025
- **THEN** l'argent net engagé vaut 1 200,00 € du 03/02/2025 au 23/04/2025, puis 1 174,00 € à partir du 24/04/2025

#### Scenario: Vente avec plus-value
- **WHEN** la ligne Sanofi a un achat de -1 000,00 € puis une vente totale de 1 500,00 €
- **THEN** l'argent net engagé vaut -500,00 € à partir de la vente, tracé sous zéro

### Requirement: RG-170 Placement CW8 sur la frise
La frise SHALL tracer en courbe pleine la valeur quotidienne du placement CW8 à flux identiques (RG-101) : ses parts à la fin de chaque jour multipliées par le cours du CW8 de ce jour ou du dernier jour coté avant, du premier flux retenu à la date de valorisation de RG-102 ; pour une ligne détenue sans valeur actuelle, jusqu'au plus récent cours du CW8 conservé ou au dernier flux retenu s'il est plus récent. La valeur peut être négative.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 500,00 €, et un dividende de 60,00 € le 02/06/2025, jour où il clôture à 600,00 €
- **THEN** la courbe vaut 1 000,00 € le 02/01/2025 et 1 140,00 € le 02/06/2025

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue, aucun cours n'a jamais été récupéré pour elle et chacun de ses flux retenus a un cours du CW8
- **THEN** le chiffre clé « CW8 à flux identiques » affiche « — » (RG-104) et la courbe est tracée jusqu'au plus récent cours du CW8 conservé

### Requirement: RG-171 Placement CW8 non tracé
Lorsqu'un flux retenu n'a aucun cours du CW8 conservé à sa date ou avant (RG-104), la frise SHALL être affichée sans la courbe du placement CW8, suivie de « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. », <date> étant celle du plus ancien flux retenu sans cours.

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** la frise affiche les points des opérations et l'argent net engagé, sans courbe du placement CW8, suivis de « Cours du CW8 inconnu au 05/01/2009 : le placement CW8 n'est pas tracé. »

### Requirement: RG-172 Valeur actuelle sur la frise
Pour une ligne détenue qui a une valeur actuelle (RG-11), la frise SHALL placer un point à sa date et à son montant. Son infobulle affiche la date, « Valeur actuelle : <montant> » et, si la courbe du placement CW8 est tracée, « CW8 à flux identiques : <montant> », valeur de ce placement à cette date. Une ligne soldée ou sans valeur actuelle n'a pas ce point.

#### Scenario: Comparaison au bout de la frise
- **WHEN** la ligne LVMH a une valeur actuelle de 1 400,00 € datée du 01/12/2026 et son placement CW8 vaut 1 520,00 € ce jour-là
- **THEN** la frise a un point au 01/12/2026, dont l'infobulle affiche « 01/12/2026 », « Valeur actuelle : 1 400,00 € » et « CW8 à flux identiques : 1 520,00 € »

### Requirement: RG-173 Infobulle des courbes
Au survol de la frise hors d'un point, ou à son toucher, une infobulle SHALL afficher, pour le jour sous le pointeur, compris entre le premier flux retenu et la fin de l'axe, sa date, « Argent net engagé : <montant> » et, si ce jour est couvert par la courbe du placement CW8, « CW8 à flux identiques : <montant> ».

#### Scenario: Survol d'un jour entre deux opérations
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025 au cours CW8 de 500,00 €, et l'utilisateur survole le 03/03/2025, jour où le CW8 clôture à 550,00 €
- **THEN** l'infobulle affiche « 03/03/2025 », « Argent net engagé : 1 000,00 € » et « CW8 à flux identiques : 1 100,00 € »

### Requirement: RG-174 Frise sans flux retenu
Lorsque la ligne n'a aucun flux retenu (RG-100), la section « Frise des opérations » SHALL afficher « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. » à la place du graphique et de sa légende.

#### Scenario: Toutes les opérations exclues
- **WHEN** toutes les opérations de la ligne Sanofi sont exclues et l'utilisateur ouvre son panneau
- **THEN** la section « Frise des opérations » affiche « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. »

### Requirement: RG-175 Frise indisponible
Si JavaScript est désactivé ou si le navigateur ne peut pas dessiner la frise, la section « Frise des opérations » SHALL afficher à la place du graphique « La frise ne peut pas s'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées. » ; le reste du panneau, ou de sa page de secours (RG-82), est inchangé et utilisable.

#### Scenario: JavaScript désactivé
- **WHEN** l'utilisateur ouvre la page de la ligne Sanofi avec JavaScript désactivé
- **THEN** la section « Frise des opérations » affiche « La frise ne peut pas s'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées. » et les périodes de détention, les flux retenus et les opérations importées sont affichés

### Requirement: RG-176 Légende de la frise
Sous la frise, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende » et « Division d'actions ».

#### Scenario: Ligne soldée sans division
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un transfert entrant, un dividende et une vente, sans division d'actions
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende », sans « Valeur actuelle » ni « Division d'actions »
