## ADDED Requirements

### Requirement: RG-106 Historique des cours du CW8
À chaque clic sur « Actualiser les cours », l'application SHALL récupérer en ligne les cours de clôture quotidiens du CW8 (Amundi MSCI World, coté à Paris en euros), à partir du dernier jour coté au plus tard le jour de la plus ancienne opération importée, exclues comprises, jusqu'au jour même, y compris sans ligne détenue, et les conserver avec leur date ; un cours déjà conservé pour un jour est remplacé par celui obtenu. Sans opération importée, rien n'est récupéré.

#### Scenario: Première actualisation
- **WHEN** la plus ancienne opération importée date du samedi 01/02/2020, aucun cours du CW8 n'est conservé et l'utilisateur clique sur « Actualiser les cours »
- **THEN** les cours de clôture du CW8 du vendredi 31/01/2020 au jour même sont conservés et la comparaison au CW8 des lignes est calculée

### Requirement: RG-107 Cours du CW8 indisponibles
Si les cours du CW8 ne peuvent pas être obtenus, l'application SHALL conserver ceux déjà connus et afficher, après le message « Cours actualisés : <n> sur <total>. » (RG-16), « Cours indisponible pour le CW8 : dernier cours connu du <date> conservé. », ou « Cours indisponible pour le CW8 : aucun cours connu. » si aucun cours du CW8 n'a jamais été obtenu.

#### Scenario: Source injoignable avec un historique déjà conservé
- **WHEN** l'actualisation des cours du CW8 échoue et le dernier cours du CW8 conservé date du 28/11/2026
- **THEN** le message « Cours indisponible pour le CW8 : dernier cours connu du 28/11/2026 conservé. » est affiché et la comparaison au CW8 reste calculée avec les cours conservés
