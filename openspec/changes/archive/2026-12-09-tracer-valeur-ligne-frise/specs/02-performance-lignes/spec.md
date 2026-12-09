## ADDED Requirements

### Requirement: RG-177 Valeur de la ligne sur la frise
La frise SHALL tracer en courbe pleine, d'une autre couleur que le placement CW8, la valeur de la ligne : chaque jour, la quantité détenue à la fin du jour (RG-09) multipliée par le cours de clôture de ce jour ou du dernier jour coté avant (RG-180), en euros (RG-184). Elle part du premier jour de détention, vaut zéro hors périodes de détention (RG-87) et finit à la fin de l'axe ou, pour une ligne détenue, sur sa valeur actuelle (RG-11), à sa date et à son montant.

#### Scenario: Achat puis hausse du cours
- **WHEN** la ligne LVMH a un achat de 2 actions le 02/01/2025, jour où elle clôture à 500,00 €, et clôture à 550,00 € le 03/03/2025
- **THEN** la courbe de la valeur de la ligne vaut 1 000,00 € le 02/01/2025 et 1 100,00 € le 03/03/2025

#### Scenario: Vente totale puis rachat
- **WHEN** la ligne a un achat le 05/01/2021, une vente totale le 01/03/2024 et un rachat le 01/06/2026
- **THEN** la courbe de la valeur de la ligne vaut zéro du 01/03/2024 au 31/05/2026, puis la valeur des actions rachetées à partir du 01/06/2026

### Requirement: RG-178 Valeur de la ligne non tracée faute de cours ou de taux
Lorsqu'aucun cours de la ligne n'est conservé au premier jour de détention ou avant, la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Cours de <instrument> inconnu au <date> : la valeur de la ligne n'est pas tracée. », <date> étant ce premier jour. S'il manque seulement un taux de change (RG-184), le texte est « Taux de change <devise> inconnu au <date> : la valeur de la ligne n'est pas tracée. », <date> étant le premier jour sans taux.

#### Scenario: Cours jamais actualisés
- **WHEN** la ligne LVMH a été achetée le 03/02/2025 et aucun cours de son historique n'est conservé
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Cours de LVMH Moët Hennessy Louis Vuitton SE inconnu au 03/02/2025 : la valeur de la ligne n'est pas tracée. »

### Requirement: RG-179 Valeur de la ligne non tracée faute de ratio
Lorsqu'une division d'actions non exclue de la ligne n'a pas de ratio, la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. » Ce texte remplace celui de RG-178.

#### Scenario: Division sans ratio
- **WHEN** l'utilisateur ouvre le panneau de la ligne NVIDIA Corp., dont le ratio de la division d'actions n'est pas saisi
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. »

### Requirement: RG-187 Division recalée sur la date du courtier
Pour la valeur de la ligne (RG-177), une division d'actions non exclue de la ligne et une division publiée par la source des cours (RG-190) de même ratio, datées à 7 jours près, SHALL être traitées comme une seule division, à la date de la ligne : entre les deux dates, le cours coté est ramené à l'unité de la quantité détenue ce jour-là, multiplié par le ratio si la source divise plus tôt, divisé par le ratio si elle divise plus tard.

#### Scenario: Division datée deux jours plus tôt par la source
- **WHEN** la ligne LVMH détient 10 actions, a une division de ratio 2 le 12/03/2025, la source publie une division de ratio 2 le 10/03/2025 et LVMH est cotée 350,00 € les 10/03, 11/03 et 12/03/2025
- **THEN** la courbe de la valeur de la ligne vaut 7 000,00 € les 10/03, 11/03 et 12/03/2025, sans pic ni creux

### Requirement: RG-188 Valeur de la ligne non tracée faute de division concordante
Lorsqu'une division d'actions non exclue de la ligne, avec ratio, n'a pas de division de même ratio publiée par la source des cours à 7 jours près (RG-187), la frise SHALL être affichée sans la courbe de la valeur de la ligne, suivie de « Division d'actions du <date> introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. », <date> étant celle de la plus ancienne division concernée. Les textes de RG-179 et RG-178 priment sur celui-ci.

#### Scenario: Division absente des cours en ligne
- **WHEN** la ligne NVIDIA Corp. a une division de ratio 10 le 10/06/2024 et la source des cours ne publie aucune division de ratio 10 entre le 03/06/2024 et le 17/06/2024
- **THEN** la frise est affichée sans la courbe de la valeur de la ligne, suivie de « Division d'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. »

### Requirement: RG-189 Division des cours en ligne absente des opérations
Lorsqu'une division publiée par la source des cours (RG-190), datée pendant une période de détention, n'a pas d'équivalent parmi les divisions non exclues de la ligne (RG-187), la frise SHALL tracer la valeur de la ligne selon la quantité détenue (RG-09), suivie de « Division d'actions du <date> présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. », <date> étant celle de la plus ancienne division concernée.

#### Scenario: Division manquante dans l'export
- **WHEN** la source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne n'a aucune division d'actions
- **THEN** la courbe de la valeur de la ligne est tracée, suivie de « Division d'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. »

## MODIFIED Requirements

### Requirement: RG-173 Infobulle des courbes
Au survol de la frise hors d'un point, ou à son toucher, une infobulle SHALL afficher, pour le jour sous le pointeur, compris entre le premier flux retenu et la fin de l'axe, sa date, « Argent net engagé : <montant> » et, si ce jour est couvert par la courbe correspondante, « Valeur de la ligne : <montant> » (RG-177) puis « CW8 à flux identiques : <montant> ».

#### Scenario: Survol d'un jour entre deux opérations
- **WHEN** la ligne LVMH a un achat de 2 actions pour -1 000,00 € le 02/01/2025 au cours CW8 de 500,00 €, et l'utilisateur survole le 03/03/2025, jour où LVMH clôture à 560,00 € et le CW8 à 550,00 €
- **THEN** l'infobulle affiche « 03/03/2025 », « Argent net engagé : 1 000,00 € », « Valeur de la ligne : 1 120,00 € » et « CW8 à flux identiques : 1 100,00 € »

### Requirement: RG-176 Légende de la frise
Sous la frise, une légende SHALL nommer, avec leur signe graphique, dans cet ordre et seulement s'ils figurent sur la frise : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende » et « Division d'actions ».

#### Scenario: Ligne soldée sans division
- **WHEN** l'utilisateur ouvre le panneau de la ligne Sanofi, soldée, qui a un transfert entrant, un dividende et une vente, sans division d'actions, et dont la valeur est tracée
- **THEN** la légende affiche « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende », sans « Valeur actuelle » ni « Division d'actions »
