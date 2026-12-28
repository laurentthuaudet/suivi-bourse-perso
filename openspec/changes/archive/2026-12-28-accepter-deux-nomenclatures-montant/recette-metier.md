# Recette métier — Accepter les deux nomenclatures du montant en euros

Trois scénarios, avec vos vrais fichiers du courtier. Le refus d'un fichier contenant les deux colonnes de montant (RG-214) n'est pas à vérifier : il est couvert par les tests automatiques.

## Préparer

1. **Lancer l'application** : dans un terminal, à la racine du projet, puis ouvrez http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
2. **Fichiers à avoir sous la main**, tels que téléchargés chez le courtier (.xlsx) :
   - vos deux nouveaux exports du PEA, « Opérations » et « Opérations sur titres », avec la colonne « Montant comptabilisé (EUR) » ;
   - un export « Opérations sur titres » du CTO, avec la colonne « Quantité (EUR) », contenant le dividende Exemple Corp. du 15/12/2026 ;
   - pour le scénario 3, un export du PEA couvrant une période déjà importée avec « Quantité (EUR) » (un fichier du scénario 1 convient s'il la couvre).
3. **Vos données** : l'import se fait dans votre base de travail, il ajoute de vraies opérations. Un import peut être supprimé depuis la page « Imports » (bouton « Supprimer », puis « Confirmer la suppression »). C'est définitif :
   - sont supprimés les opérations que cet import a créées, les ratios de division saisis dessus, et les lignes qui n'ont plus aucune opération (RG-32, RG-33) ;
   - une ligne qui n'est plus détenue après la suppression perd aussi ses objectifs de cours, même si vous réimportez le fichier (RG-153) ;
   - les opérations des autres imports ne sont pas touchées.
4. **Si le message « date manquante ou illisible » apparaît** : les dates du fichier sont sans doute du texte et non de vraies dates Excel. Ce cas est hors périmètre : signalez-le-moi, rien n'aura été importé.

## Scénarios

### 1. Import PEA

1. Page « Lignes », cliquez sur « Importer », choisissez vos deux exports du PEA, puis cliquez sur « Importer ».
2. Page « Imports », cliquez sur le nom de chacun des deux fichiers.
3. Comparez un achat, une vente et un dividende avec la colonne « Montant comptabilisé (EUR) » du fichier.

**Résultat attendu**
- Les deux fichiers sont acceptés, sans « Fichier non reconnu » (RG-06, CA « Dividende d'un export du PEA »).
- Les trois montants sont ceux du fichier, au centime et avec le même signe : négatif pour l'achat, positif pour la vente et le dividende (RG-06).
- Une opération que vous aviez déjà importée figure sous « Opérations ignorées », avec son montant : c'est normal (RG-04).

### 2. Import CTO

1. Importez l'export « Opérations sur titres » du CTO.
2. Page « Imports », cliquez sur le nom du fichier et cherchez Exemple Corp..

**Résultat attendu**
- Le fichier est accepté comme avant (RG-06).
- Le dividende Exemple Corp. du 15/12/2026 est affiché à **102,00 €**, sous « Opérations importées », ou sous « Opérations ignorées » si vous l'aviez déjà importé.

### 3. Pas de doublon

1. Importez l'export du PEA couvrant une période déjà importée avec l'ancien nom de colonne. Si vous l'avez déjà fait au scénario 1, passez à l'étape 2.
2. Page « Imports », cliquez sur le nom du fichier et regardez « Opérations ignorées ».
3. Page « Lignes », cliquez sur un titre ayant versé un dividende sur cette période et regardez « Opérations importées ».

**Résultat attendu**
- Les opérations déjà présentes sont sous « Opérations ignorées » ; seules les nouvelles ont été ajoutées (RG-04, CA « Ré-import du même fichier »).
- Le dividende n'apparaît qu'une fois dans la ligne (RG-04).

## Choix par défaut

Aucun.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Import PEA | OK | 28/12/2026 |
| 2. Import CTO | OK | 28/12/2026 |
| 3. Pas de doublon | OK | 28/12/2026 |
