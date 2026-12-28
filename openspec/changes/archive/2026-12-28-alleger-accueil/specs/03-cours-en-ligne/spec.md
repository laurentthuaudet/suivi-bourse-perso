# Spec Delta

## MODIFIED Requirements

### Requirement: RG-190 Divisions publiées par la source des cours
Avec les cours d'une ligne (RG-180, RG-181), l'actualisation SHALL conserver les divisions d'actions publiées par la source pour cette action, avec leur date et leur ratio ; une division déjà conservée à la même date est remplacée, et un rechargement complet (RG-182, RG-185) remplace toutes celles de la ligne. Ces divisions ne servent qu'à la valeur de la ligne sur la frise (RG-187 à RG-189) et au signalement de RG-249 ; elles ne changent jamais la quantité détenue.

#### Scenario: Division publiée
- **WHEN** l'historique de NVIDIA Corp. est récupéré et la source publie une division de ratio 10 le 10/06/2024
- **THEN** la division du 10/06/2024, de ratio 10, est conservée avec les cours de NVIDIA Corp.
