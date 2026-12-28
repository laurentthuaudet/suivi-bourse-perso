## ADDED Requirements

### Requirement: RG-239 Cours d'une ligne avec un ancien titre
Pour une ligne qui a un ancien titre (RG-228), l'actualisation SHALL ne demander que le cours et l'historique du titre de la ligne ; rien n'est demandé pour l'ancien titre, dont les cours déjà connus sont conservés sans être utilisés. La plus ancienne et la dernière opération de RG-180 à RG-186 sont celles du titre de la ligne seul.

#### Scenario: Symbole réattribué à une autre société
- **WHEN** Beta, dont le symbole désigne désormais une autre société, est rattachée à Beta Corp., détenue, et l'utilisateur clique sur « Actualiser les cours »
- **THEN** seul le cours de Beta Corp. est demandé, et la valeur actuelle de la ligne est sa quantité détenue multipliée par ce cours
