## MODIFIED Requirements

### Requirement: RG-06 Montant d'un flux
Le montant de chaque achat, vente et dividende SHALL être le montant en euros indiqué dans le fichier (colonne « Quantité (EUR) » ou, si elle est absente, « Montant comptabilisé (EUR) »), frais inclus, avec son signe : négatif pour un achat, positif pour une vente ou un dividende. Une division d'actions n'est pas un flux d'argent.

#### Scenario: Achat d'une action en dollars
- **WHEN** l'utilisateur importe l'achat de 5 NVIDIA Corp. à 200,00 USD avec un montant de -925,30 EUR
- **THEN** le flux de la ligne est de -925,30 €

#### Scenario: Dividende d'un export du PEA
- **WHEN** l'utilisateur importe un export « Opérations sur titres » sans colonne « Quantité (EUR) », dont un dividende a 100,80 dans la colonne « Montant comptabilisé (EUR) »
- **THEN** le fichier est accepté et le flux de la ligne est de 100,80 €

## ADDED Requirements

### Requirement: RG-214 Deux colonnes de montant : fichier refusé
L'application MUST refuser, sans rien importer, un export « Opérations » ou « Opérations sur titres » qui contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) », avec le message « Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n'a été importée. »

#### Scenario: Export avec les deux colonnes
- **WHEN** l'utilisateur importe un export « Opérations » contenant les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) »
- **THEN** le message « Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée
