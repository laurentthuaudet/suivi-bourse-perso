# Spec Delta

## MODIFIED Requirements

### Requirement: RG-184 Conversion en euros de l'historique d'une ligne
Chaque cours conservé d'une action cotée dans une autre devise que l'euro SHALL être converti en euros, pour la valeur de la ligne sur la frise (RG-177) et sur une période choisie (RG-282), au taux de change de référence de son jour ou, s'il n'est pas publié ce jour-là, du dernier publié avant, récupéré à la même source que RG-18.

#### Scenario: Action cotée en dollars
- **WHEN** le cours de clôture de NVIDIA Corp. du 02/01/2025 est de 138,00 USD et le taux de référence de ce jour est de 1,0350 USD pour 1 €
- **THEN** le cours retenu pour la frise ce jour-là est de 133,33 €

### Requirement: RG-190 Divisions publiées par la source des cours
Avec les cours d'une ligne (RG-180, RG-181), l'actualisation SHALL conserver les divisions d'actions publiées par la source pour cette action, avec leur date et leur ratio ; une division déjà conservée à la même date est remplacée, et un rechargement complet (RG-182, RG-185) remplace toutes celles de la ligne. Ces divisions ne servent qu'à la valeur de la ligne, sur la frise (RG-187 à RG-189) ou une période (RG-282), et à RG-249 ; elles ne changent jamais la quantité détenue.

#### Scenario: Division publiée
- **WHEN** l'historique de NVIDIA Corp. est récupéré et la source publie une division de ratio 10 le 10/06/2024
- **THEN** la division du 10/06/2024, de ratio 10, est conservée avec les cours de NVIDIA Corp.
