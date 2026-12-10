## MODIFIED Requirements

### Requirement: RG-169 Argent net engagé
La frise SHALL tracer en escalier pointillé l'argent net engagé de chaque période de détention (RG-191) : à chaque date, les achats et transferts entrants moins les ventes et dividendes retenus de la période jusqu'à ce jour inclus, soit l'opposé de la somme de ses flux retenus (RG-90), chaque période partant de zéro (RG-195). Il peut être négatif ; une division d'actions ne le modifie pas.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 200,00 € le 03/02/2025 et un dividende de 26,00 € le 24/04/2025
- **THEN** l'argent net engagé vaut 1 200,00 € du 03/02/2025 au 23/04/2025, puis 1 174,00 € à partir du 24/04/2025

#### Scenario: Vente avec plus-value
- **WHEN** la ligne Sanofi a un achat de -1 000,00 € puis une vente totale de 1 500,00 €
- **THEN** l'argent net engagé finit à 1 000,00 € le jour de la vente (RG-192) et n'est plus tracé ensuite, ni à -500,00 € ni sous zéro

### Requirement: RG-170 Placement CW8 sur la frise
La frise SHALL tracer en courbe pleine, pour chaque période de détention (RG-191), la valeur quotidienne d'un placement CW8 recevant les seuls flux retenus de la période selon RG-101 (RG-195) : ses parts à la fin de chaque jour multipliées par le cours du CW8 de ce jour ou du dernier jour coté avant. La période en cours finit à la date de la valeur actuelle (RG-11) ou, sans elle, au plus récent cours du CW8 conservé ou au dernier flux retenu s'il est plus récent. La valeur peut être négative.

#### Scenario: Achat puis dividende
- **WHEN** la ligne LVMH a un achat de -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 500,00 €, et un dividende de 60,00 € le 02/06/2025, jour où il clôture à 600,00 €
- **THEN** la courbe vaut 1 000,00 € le 02/01/2025 et 1 140,00 € le 02/06/2025

#### Scenario: Ligne détenue jamais valorisée
- **WHEN** la ligne LVMH est détenue, aucun cours n'a jamais été récupéré pour elle et chacun de ses flux retenus a un cours du CW8
- **THEN** le chiffre clé « CW8 à flux identiques » affiche « — » (RG-104) et la courbe est tracée jusqu'au plus récent cours du CW8 conservé

### Requirement: RG-171 Placement CW8 non tracé
Lorsqu'un flux retenu pris en compte par la courbe du placement CW8 (RG-170, RG-193) n'a aucun cours du CW8 conservé à sa date ou avant, la frise SHALL être affichée sans cette courbe, sur aucune période, suivie de « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. », <date> étant celle du plus ancien de ces flux sans cours.

#### Scenario: Flux antérieur à l'historique du CW8
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009
- **THEN** la frise affiche les points des opérations et l'argent net engagé, sans courbe du placement CW8, suivis de « Cours du CW8 inconnu au 05/01/2009 : le placement CW8 n'est pas tracé. »

### Requirement: RG-172 Valeur actuelle sur la frise
Pour une ligne détenue qui a une valeur actuelle (RG-11), la frise SHALL placer un point à sa date et à son montant. Son infobulle affiche la date, « Valeur actuelle : <montant> » et, si la courbe du placement CW8 est tracée, « CW8 à flux identiques : <montant> », valeur de cette courbe à cette date (RG-170). Une ligne soldée ou sans valeur actuelle n'a pas ce point.

#### Scenario: Comparaison au bout de la frise
- **WHEN** la ligne LVMH a une valeur actuelle de 1 400,00 € datée du 01/12/2026 et son placement CW8 vaut 1 520,00 € ce jour-là
- **THEN** la frise a un point au 01/12/2026, dont l'infobulle affiche « 01/12/2026 », « Valeur actuelle : 1 400,00 € » et « CW8 à flux identiques : 1 520,00 € »

### Requirement: RG-173 Infobulle des courbes
Au survol de la frise hors d'un point, ou à son toucher, une infobulle SHALL afficher, pour le jour sous le pointeur compris dans une période de détention (RG-191), sa date, « Argent net engagé : <montant> » et, si ce jour est couvert par la courbe correspondante, « Valeur de la ligne : <montant> » (RG-177) puis « CW8 à flux identiques : <montant> ». Hors d'une période de détention, aucune infobulle des courbes n'est affichée.

#### Scenario: Survol d'un jour entre deux opérations
- **WHEN** la ligne LVMH a un achat de 2 actions pour -1 000,00 € le 02/01/2025 au cours CW8 de 500,00 €, et l'utilisateur survole le 03/03/2025, jour où LVMH clôture à 560,00 € et le CW8 à 550,00 €
- **THEN** l'infobulle affiche « 03/03/2025 », « Argent net engagé : 1 000,00 € », « Valeur de la ligne : 1 120,00 € » et « CW8 à flux identiques : 1 100,00 € »

#### Scenario: Survol entre deux périodes
- **WHEN** la ligne a une vente totale le 01/03/2024 et un rachat le 01/06/2026, et l'utilisateur survole le 15/10/2025
- **THEN** aucune infobulle n'est affichée

### Requirement: RG-177 Valeur de la ligne sur la frise
La frise SHALL tracer en courbe pleine, d'une autre couleur que le placement CW8, la valeur de la ligne : chaque jour, la quantité détenue à la fin du jour (RG-09) multipliée par le cours de clôture de ce jour ou du dernier jour coté avant (RG-180), en euros (RG-184). Elle est tracée sur les périodes de détention (RG-191) et finit, pour une ligne détenue, sur sa valeur actuelle (RG-11), à sa date et à son montant.

#### Scenario: Achat puis hausse du cours
- **WHEN** la ligne LVMH a un achat de 2 actions le 02/01/2025, jour où elle clôture à 500,00 €, et clôture à 550,00 € le 03/03/2025
- **THEN** la courbe de la valeur de la ligne vaut 1 000,00 € le 02/01/2025 et 1 100,00 € le 03/03/2025

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat de 10 actions le 05/01/2021, une vente totale le 01/03/2024, jour où elle clôture à 150,00 €, et un rachat le 01/06/2026
- **THEN** la courbe de la valeur de la ligne finit à 1 500,00 € le 01/03/2024, n'est pas tracée du 02/03/2024 au 31/05/2026, puis reprend avec la valeur des actions rachetées le 01/06/2026

## ADDED Requirements

### Requirement: RG-191 Courbes tracées sur les seules périodes de détention
Les courbes « Argent net engagé », « Valeur de la ligne » et « CW8 à flux identiques » SHALL n'être tracées que pendant les périodes de détention (RG-87), jour de début et jour de fin compris, chaque période séparément : aucun trait ne les relie d'une période à l'autre, ni ne les prolonge avant la première période ou après une vente totale.

#### Scenario: Deux périodes de détention
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un rachat le 01/06/2026, et nous sommes le 10/12/2026
- **THEN** les trois courbes sont tracées du 05/01/2021 au 01/03/2024, puis à partir du 01/06/2026, et aucune n'est tracée entre le 02/03/2024 et le 31/05/2026

#### Scenario: Dividende perçu après la vente totale
- **WHEN** la ligne Sanofi a une vente totale le 01/03/2024 et un dividende le 10/05/2024
- **THEN** l'axe va jusqu'au 10/05/2024, le point du dividende est affiché avec son infobulle et aucune courbe n'est tracée après le 01/03/2024

### Requirement: RG-192 Fin d'une période close par une vente totale
Le jour de la vente totale qui clôt une période de détention, chaque courbe SHALL finir sur sa valeur avant les ventes de ce jour : la quantité détenue avant ces ventes multipliée par le cours de clôture de ce jour pour la valeur de la ligne ; l'argent net engagé et le placement CW8 sans les flux de ces ventes. Les autres opérations du jour comptent.

#### Scenario: Vente totale avec plus-value
- **WHEN** la ligne Sanofi a un achat de 10 actions pour -1 000,00 € le 02/01/2025, jour où le CW8 clôture à 100,00 €, et une vente totale de 1 500,00 € le 02/01/2026, jour où Sanofi clôture à 151,00 € et le CW8 à 110,00 €
- **THEN** le 02/01/2026, la valeur de la ligne finit à 1 510,00 €, l'argent net engagé à 1 000,00 € et le placement CW8 à 1 100,00 €, sans tomber à zéro ni sous zéro

### Requirement: RG-193 Courbes sans périodes de détention calculables
Lorsque les périodes de détention ne sont pas calculables (RG-89), la frise SHALL tracer sans interruption ni remise à zéro l'argent net engagé, du premier flux retenu à la fin de l'axe (RG-166), et un seul placement CW8 recevant tous les flux retenus, jusqu'à la date de valorisation de RG-102 ou, sans valeur actuelle, selon RG-170 ; l'infobulle des courbes couvre les jours du premier flux retenu à la fin de l'axe.

#### Scenario: Division sans ratio
- **WHEN** la ligne NVIDIA Corp., dont le ratio de la division d'actions n'est pas saisi, a une vente totale puis un rachat
- **THEN** l'argent net engagé et le placement CW8 sont tracés sans interruption ni remise à zéro entre les deux périodes, sans courbe de la valeur de la ligne (RG-179)

### Requirement: RG-194 Frise sans période de détention
Lorsque la ligne a des flux retenus mais aucune période de détention, la frise SHALL afficher son axe et les points des opérations, sans aucune courbe ni infobulle des courbes, suivis de « Aucune période de détention : les courbes ne sont pas tracées. » ; aucun autre message de courbe n'est affiché.

#### Scenario: Achats tous exclus
- **WHEN** la ligne Sanofi a son transfert entrant et sa vente exclus et son dividende retenu
- **THEN** la frise affiche le point du dividende, sans courbe, suivi de « Aucune période de détention : les courbes ne sont pas tracées. »

### Requirement: RG-195 Courbes remises à zéro à chaque période
Sur la frise, chaque période de détention SHALL repartir de zéro : l'argent net engagé et le placement CW8 n'y reçoivent que les flux retenus datés de cette période, jour de début et jour de fin compris ; un flux hors de toute période n'entre dans aucune courbe. Les chiffres clés de la ligne et du portefeuille restent calculés sur tous les flux retenus.

#### Scenario: Rachat après une vente totale
- **WHEN** la ligne a un achat de -1 000,00 €, une vente totale de 1 500,00 € le 01/03/2024 et un rachat de -1 250,00 € le 01/06/2026, jour où le CW8 clôture à 500,00 €
- **THEN** le 01/06/2026, l'argent net engagé repart à 1 250,00 € et le placement CW8 à 1 250,00 €, soit 2,5 parts, et le chiffre clé « CW8 à flux identiques » de la ligne est inchangé
