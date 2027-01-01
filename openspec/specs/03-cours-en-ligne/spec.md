# 03-cours-en-ligne Specification

## Purpose

Obtenir automatiquement sur internet le cours des actions encore détenues, converti en euros, pour valoriser les lignes détenues.

## Requirements

### Requirement: RG-16 Actualisation des cours
Un bouton « Actualiser les cours » sur la liste des lignes SHALL récupérer en ligne le cours de chaque ligne détenue et le conserver avec sa date. L'application affiche ensuite « Cours actualisés : <n> sur <total>. »

#### Scenario: Tous les cours obtenus
- **WHEN** l'utilisateur clique sur « Actualiser les cours » avec 3 lignes détenues dont les 3 cours sont obtenus
- **THEN** le message « Cours actualisés : 3 sur 3. » est affiché et la date sous le titre (RG-63) est celle du plus récent des cours obtenus

### Requirement: RG-17 Cours indisponible
Si le cours d'une ligne détenue ne peut pas être obtenu, l'application SHALL conserver le dernier cours connu de cette ligne et afficher « Cours indisponible pour <Instrument> : dernier cours connu du <date> conservé. », ou « Cours indisponible pour <Instrument> : aucun cours connu. » si aucun cours n'a jamais été obtenu.

#### Scenario: Source injoignable avec un cours déjà connu
- **WHEN** l'actualisation échoue pour NVIDIA Corp. dont le dernier cours connu date du 28/11/2026
- **THEN** le message « Cours indisponible pour NVIDIA Corp. : dernier cours connu du 28/11/2026 conservé. » est affiché et la valeur actuelle reste celle du 28/11/2026

### Requirement: RG-18 Conversion en euros du cours
Le cours d'une action cotée dans une autre devise que l'euro SHALL être converti en euros au taux de change récupéré en ligne lors de la même actualisation : celui du jour du cours ou, s'il n'est pas publié ce jour-là, le dernier publié avant.

#### Scenario: Action cotée en dollars
- **WHEN** le cours récupéré de NVIDIA Corp. est de 180,00 USD et le taux du jour est de 0,90 € pour 1 USD
- **THEN** le cours retenu est de 162,00 €

### Requirement: RG-106 Historique des cours du CW8
À chaque clic sur « Actualiser les cours », l'application SHALL récupérer en ligne les cours de clôture quotidiens du CW8 (Amundi MSCI World, coté à Paris en euros), même sans ligne détenue, et les conserver avec leur date : du dernier jour conservé, inclus, au jour même ou, sans cours conservé, depuis le dernier jour coté au plus tard le jour de la plus ancienne opération, exclues comprises. Un cours conservé est remplacé par celui obtenu. Sans opération, rien n'est récupéré.

#### Scenario: Première actualisation
- **WHEN** la plus ancienne opération importée date du samedi 01/02/2020, aucun cours du CW8 n'est conservé et l'utilisateur clique sur « Actualiser les cours »
- **THEN** les cours de clôture du CW8 du vendredi 31/01/2020 au jour même sont conservés et la comparaison au CW8 des lignes est calculée

#### Scenario: Actualisation suivante
- **WHEN** les cours du CW8 sont conservés du 31/01/2020 au mercredi 02/12/2026, celui du 02/12/2026 lu en pleine séance, et l'utilisateur clique sur « Actualiser les cours » le mardi 08/12/2026
- **THEN** seuls les cours du 02/12/2026 au 08/12/2026 sont récupérés, celui du 02/12/2026 est remplacé par sa clôture et les cours antérieurs restent inchangés

### Requirement: RG-107 Cours du CW8 indisponibles
Si les cours du CW8 ne peuvent pas être obtenus jusqu'au jour même (RG-106, RG-159), l'application SHALL conserver ceux déjà connus et afficher, après le message « Cours actualisés : <n> sur <total>. » (RG-16), « Cours indisponible pour le CW8 : dernier cours connu du <date> conservé. », ou « Cours indisponible pour le CW8 : aucun cours connu. » si aucun cours du CW8 n'a jamais été obtenu. L'échec de la seule remontée vers le passé (RG-158) n'affiche aucun message.

#### Scenario: Source injoignable avec un historique déjà conservé
- **WHEN** l'actualisation des cours du CW8 échoue et le dernier cours du CW8 conservé date du 28/11/2026
- **THEN** le message « Cours indisponible pour le CW8 : dernier cours connu du 28/11/2026 conservé. » est affiché et la comparaison au CW8 reste calculée avec les cours conservés

### Requirement: RG-158 Remontée de l'historique du CW8 vers le passé
Lorsque la plus ancienne opération importée, exclues comprises, est antérieure au plus ancien cours du CW8 conservé, l'actualisation SHALL récupérer en plus les cours du dernier jour coté au plus tard le jour de cette opération jusqu'à la veille du plus ancien cours conservé, et les conserver. Sinon, aucun cours antérieur au dernier jour conservé n'est demandé, hors rechargement complet (RG-159).

#### Scenario: Import d'une opération plus ancienne que l'historique conservé
- **WHEN** les cours du CW8 sont conservés depuis le 31/01/2020, un achat du mercredi 15/05/2019 vient d'être importé et l'utilisateur clique sur « Actualiser les cours »
- **THEN** les cours du CW8 du 15/05/2019 au 30/01/2020 sont aussi récupérés et conservés, et la comparaison au CW8 de cet achat est calculée

### Requirement: RG-159 Rechargement complet périodique de l'historique du CW8
Lorsque le dernier rechargement complet de l'historique du CW8 date de plus de 90 jours, ou n'a jamais eu lieu, l'actualisation SHALL récupérer tous les cours depuis le dernier jour coté au plus tard le jour de la plus ancienne opération importée, exclues comprises, jusqu'au jour même, et remplacer ceux conservés. La date du rechargement complet n'est retenue que si au moins un cours est obtenu.

#### Scenario: Cours ancien corrigé par la source
- **WHEN** le dernier rechargement complet date du 05/09/2026, le cours conservé du 10/03/2021 a depuis été corrigé par la source et l'utilisateur clique sur « Actualiser les cours » le 08/12/2026
- **THEN** tout l'historique du CW8 est récupéré, le cours du 10/03/2021 est remplacé par sa valeur corrigée et le prochain rechargement complet n'a pas lieu avant le 09/03/2027

### Requirement: RG-160 Rechargement sur rupture de l'historique du CW8
Lorsque le cours du dernier jour conservé, obtenu de nouveau (RG-106), s'écarte de plus de 20 % de celui conservé pour ce jour, à la hausse ou à la baisse, l'actualisation SHALL recharger tout l'historique du CW8 dans la même actualisation, comme un rechargement complet (RG-159). Si ce rechargement échoue, aucun cours du CW8 obtenu lors de cette actualisation n'est conservé ; les cours des lignes (RG-16) le sont.

#### Scenario: Historique réécrit par la source
- **WHEN** le cours conservé du 02/12/2026 est de 600,00 € et la source le renvoie à 60,00 € après une division des parts du fonds
- **THEN** tout l'historique du CW8 est récupéré et remplace les cours conservés dans la même actualisation, et la date du dernier rechargement complet devient celle du jour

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
Chaque cours conservé d'une action cotée dans une autre devise que l'euro SHALL être converti en euros, pour la valeur de la ligne sur la frise (RG-177) et sur une période choisie (RG-282), au taux de change de référence de son jour ou, s'il n'est pas publié ce jour-là, du dernier publié avant, récupéré à la même source que RG-18.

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
Avec les cours d'une ligne (RG-180, RG-181), l'actualisation SHALL conserver les divisions d'actions publiées par la source pour cette action, avec leur date et leur ratio ; une division déjà conservée à la même date est remplacée, et un rechargement complet (RG-182, RG-185) remplace toutes celles de la ligne. Ces divisions ne servent qu'à la valeur de la ligne, sur la frise (RG-187 à RG-189) ou une période (RG-282), et à RG-249 ; elles ne changent jamais la quantité détenue.

#### Scenario: Division publiée
- **WHEN** l'historique de NVIDIA Corp. est récupéré et la source publie une division de ratio 10 le 10/06/2024
- **THEN** la division du 10/06/2024, de ratio 10, est conservée avec les cours de NVIDIA Corp.

### Requirement: RG-239 Cours d'une ligne avec un ancien titre
Pour une ligne qui a un ancien titre (RG-228), l'actualisation SHALL ne demander que le cours et l'historique du titre de la ligne ; rien n'est demandé pour l'ancien titre, dont les cours déjà connus sont conservés sans être utilisés. La plus ancienne et la dernière opération de RG-180 à RG-186 sont celles du titre de la ligne seul.

#### Scenario: Symbole réattribué à une autre société
- **WHEN** Beta, dont le symbole désigne désormais une autre société, est rattachée à Beta Corp., détenue, et l'utilisateur clique sur « Actualiser les cours »
- **THEN** seul le cours de Beta Corp. est demandé, et la valeur actuelle de la ligne est sa quantité détenue multipliée par ce cours

### Requirement: RG-262 Historique des cours d'un titre reçu lors d'une scission
Pour une ligne dont le titre a reçu des actions lors d'une scission (RG-255), la date de cette scission SHALL compter comme celle d'une opération de ce titre pour déterminer la plus ancienne et la dernière opération de RG-180 à RG-186 et de RG-239.

#### Scenario: Titre reçu puis vendu
- **WHEN** Delta n'a qu'une vente du 15/09/2023, ses cours sont conservés depuis ce jour, l'utilisateur saisit les 12 Delta reçues le 12/06/2023 puis clique sur « Actualiser les cours »
- **THEN** les cours de Delta sont aussi récupérés à partir du 12/06/2023 et la courbe de la valeur de la ligne est tracée du 12/06/2023 au 15/09/2023
