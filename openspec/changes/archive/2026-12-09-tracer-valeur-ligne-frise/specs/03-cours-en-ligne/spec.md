## ADDED Requirements

### Requirement: RG-180 Historique des cours d'une ligne
À chaque clic sur « Actualiser les cours », l'application SHALL récupérer en ligne les cours de clôture quotidiens de chaque ligne, détenue ou soldée, tels que cotés chaque jour dans leur devise, et les conserver avec leur date : du dernier jour conservé, inclus, au jour même, ou à sa dernière opération pour une ligne soldée ; sans cours conservé, depuis le dernier jour coté au plus tard le jour de sa plus ancienne opération, exclues comprises. Un cours conservé est remplacé par celui obtenu.

#### Scenario: Actualisation suivante
- **WHEN** les cours de LVMH sont conservés du 03/02/2025 au mercredi 02/12/2026 et l'utilisateur clique sur « Actualiser les cours » le mardi 08/12/2026
- **THEN** seuls les cours de LVMH du 02/12/2026 au 08/12/2026 sont récupérés, celui du 02/12/2026 est remplacé et les cours antérieurs restent inchangés

#### Scenario: Ligne soldée déjà couverte
- **WHEN** la ligne Sanofi, soldée par une vente du 01/03/2024, a ses cours conservés jusqu'au 01/03/2024 et l'utilisateur clique sur « Actualiser les cours »
- **THEN** aucun cours de Sanofi n'est demandé

### Requirement: RG-181 Remontée de l'historique d'une ligne vers le passé
Lorsque la plus ancienne opération d'une ligne, exclues comprises, est antérieure à son plus ancien cours conservé, l'actualisation SHALL récupérer en plus ses cours du dernier jour coté au plus tard le jour de cette opération jusqu'à la veille du plus ancien cours conservé, et les conserver. Sinon, aucun cours antérieur à son dernier jour conservé n'est demandé, hors rechargement complet (RG-182).

#### Scenario: Import d'un achat plus ancien
- **WHEN** les cours de LVMH sont conservés depuis le 03/02/2025, un achat de LVMH du mercredi 15/05/2024 vient d'être importé et l'utilisateur clique sur « Actualiser les cours »
- **THEN** les cours de LVMH du 15/05/2024 au 02/02/2025 sont aussi récupérés et conservés

### Requirement: RG-182 Rechargement complet périodique de l'historique d'une ligne
Pour une ligne détenue dont le dernier rechargement complet date de plus de 90 jours, ou n'a jamais eu lieu, l'actualisation SHALL récupérer tous ses cours depuis le dernier jour coté au plus tard le jour de sa plus ancienne opération, exclues comprises, jusqu'au jour même, et remplacer tout son historique conservé : un jour absent de la réponse n'est plus conservé. La date du rechargement complet n'est retenue que si au moins un cours est obtenu.

#### Scenario: Rechargement périodique
- **WHEN** le dernier rechargement complet de l'historique de LVMH date du 05/09/2026 et l'utilisateur clique sur « Actualiser les cours » le 08/12/2026
- **THEN** tout l'historique de LVMH est récupéré et remplace les cours conservés, et le prochain rechargement complet de LVMH n'a pas lieu avant le 09/03/2027

### Requirement: RG-183 Historique d'une ligne indisponible
Si l'historique des cours d'une ligne ne peut pas être obtenu, l'application SHALL conserver ses cours déjà connus, sans autre message que ceux de RG-16 et RG-17, et le redemander à l'actualisation suivante, hors RG-186.

#### Scenario: Historique en échec, cours actuel obtenu
- **WHEN** l'historique de LVMH ne peut pas être obtenu, son cours actuel l'est, comme ceux des deux autres lignes détenues
- **THEN** le message « Cours actualisés : 3 sur 3. » est affiché, sans autre message, et les cours historiques de LVMH déjà conservés restent inchangés

### Requirement: RG-184 Conversion en euros de l'historique d'une ligne
Chaque cours conservé d'une action cotée dans une autre devise que l'euro SHALL être converti en euros, pour la valeur de la ligne sur la frise (RG-177), au taux de change de référence de son jour ou, s'il n'est pas publié ce jour-là, du dernier publié avant, récupéré à la même source que RG-18.

#### Scenario: Action cotée en dollars
- **WHEN** le cours de clôture de NVIDIA Corp. du 02/01/2025 est de 138,00 USD et le taux de référence de ce jour est de 1,0350 USD pour 1 €
- **THEN** le cours retenu pour la frise ce jour-là est de 133,33 €

### Requirement: RG-185 Rechargement sur rupture de l'historique d'une ligne
Lorsque le cours du dernier jour conservé d'une ligne détenue, obtenu de nouveau (RG-180), s'écarte de plus de 20 % de celui conservé, à la hausse ou à la baisse, ou que sa devise de cotation a changé, l'actualisation SHALL recharger tout son historique dans la même actualisation, comme RG-182. Si ce rechargement échoue, aucun de ses cours historiques obtenus lors de cette actualisation n'est conservé ; son dernier cours (RG-16) l'est.

#### Scenario: Historique réécrit par la source
- **WHEN** le cours conservé de LVMH du 02/12/2026 est de 700,00 € et la source le renvoie à 70,00 €
- **THEN** tout l'historique de LVMH est récupéré et remplace les cours conservés dans la même actualisation, et la date de son dernier rechargement complet devient celle du jour

### Requirement: RG-186 Demande sans résultat espacée
Lorsque la source ne connaît pas l'action d'une ligne, ou n'a aucun cours au plus tard le jour de sa plus ancienne opération, l'actualisation SHALL ne renouveler la demande complète de son historique, ou sa remontée (RG-181), qu'au bout de 90 jours, sans message ; les jours récents (RG-180) et le rechargement périodique (RG-182) restent demandés. Une source injoignable, une limitation de débit ou une réponse illisible relève de RG-183.

#### Scenario: Opération antérieure au premier cours publié
- **WHEN** la ligne Sanofi a un transfert entrant le 05/01/2009, la source n'a aucun cours de Sanofi avant le 02/03/2009 et la remontée a été tentée sans résultat le 08/12/2026
- **THEN** la remontée n'est pas redemandée avant le 09/03/2027 et la frise de Sanofi affiche « Cours de Sanofi inconnu au 05/01/2009 : la valeur de la ligne n'est pas tracée. »

### Requirement: RG-190 Divisions publiées par la source des cours
Avec les cours d'une ligne (RG-180, RG-181), l'actualisation SHALL conserver les divisions d'actions publiées par la source pour cette action, avec leur date et leur ratio ; une division déjà conservée à la même date est remplacée, et un rechargement complet (RG-182, RG-185) remplace toutes celles de la ligne. Ces divisions ne servent qu'à la valeur de la ligne sur la frise (RG-187 à RG-189).

#### Scenario: Division publiée
- **WHEN** l'historique de NVIDIA Corp. est récupéré et la source publie une division de ratio 10 le 10/06/2024
- **THEN** la division du 10/06/2024, de ratio 10, est conservée avec les cours de NVIDIA Corp.
