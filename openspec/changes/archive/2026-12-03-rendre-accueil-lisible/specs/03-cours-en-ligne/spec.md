# Spec Delta

## MODIFIED Requirements

### Requirement: RG-16 Actualisation des cours
Un bouton « Actualiser les cours » sur la liste des lignes SHALL récupérer en ligne le cours de chaque ligne détenue et le conserver avec sa date. L'application affiche ensuite « Cours actualisés : <n> sur <total>. »

#### Scenario: Tous les cours obtenus
- **WHEN** l'utilisateur clique sur « Actualiser les cours » avec 3 lignes détenues dont les 3 cours sont obtenus
- **THEN** le message « Cours actualisés : 3 sur 3. » est affiché et la date sous le titre (RG-63) est celle du plus récent des cours obtenus
