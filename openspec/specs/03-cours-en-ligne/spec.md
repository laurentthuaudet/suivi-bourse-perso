# 03-cours-en-ligne Specification

## Purpose

Obtenir automatiquement sur internet le cours des actions encore détenues, converti en euros, pour valoriser les lignes détenues.

## Requirements

### Requirement: RG-16 Actualisation des cours
Un bouton « Actualiser les cours » sur la liste des lignes SHALL récupérer en ligne le cours de chaque ligne détenue et le conserver avec sa date. L'application affiche ensuite « Cours actualisés : <n> sur <total>. »

#### Scenario: Tous les cours obtenus
- **WHEN** l'utilisateur clique sur « Actualiser les cours » avec 3 lignes détenues dont les 3 cours sont obtenus
- **THEN** le message « Cours actualisés : 3 sur 3. » est affiché et la colonne « Cours du » de chaque ligne détenue affiche la date du cours obtenu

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
