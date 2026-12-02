# Recette métier — Suivre la performance annualisée des lignes

Ce guide vous permet de vérifier vous-même, écran par écran, que l'application fait ce qui a été convenu. Pour chaque scénario : faites les actions dans l'ordre, comparez avec le **résultat attendu** (les messages entre « » doivent apparaître mot pour mot), puis notez OK ou KO dans le tableau « Résultats » en fin de document.

Les scénarios s'enchaînent : suivez-les dans l'ordre, sur une base vide au départ.

## Préparer

### 1. Repartir d'une base vide

Dans un terminal ouvert à la racine du projet (`C:\Users\laure\Dev\projetN`), lancez ces trois commandes l'une après l'autre. La première efface la base de travail actuelle (qui n'a plus le bon format) :

```bash
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
```

La dernière commande doit se terminer sans erreur.

### 2. Démarrer l'application

Dans le même terminal :

```bash
php -S 127.0.0.1:8000 -t public
```

Laissez ce terminal ouvert pendant toute la recette. Pour arrêter l'application à la fin : `Ctrl+C`.

### 3. Ouvrir l'application

Dans votre navigateur : **http://127.0.0.1:8000/** (page « Performance des lignes »).

### 4. Fichiers à utiliser

Vos deux exports du courtier, dans le dossier `.exemple` du projet :

- l'export « Opérations » : `Trades_….xlsx` (9 opérations) ;
- l'export « Opérations sur titres » : `CorporateActions_….xlsx` (5 opérations).

Pour le scénario 3, prenez n'importe quel fichier qui n'est pas un export Excel du courtier (par exemple un PDF ou un fichier texte).

Une connexion internet est nécessaire pour le scénario 7 uniquement.

## Scénarios

### Import des exports du courtier

**Scénario 1 — Import des deux exports**

1. Sur la page d'accueil, vérifiez le message « Aucune ligne. Importez un export de votre courtier. » et la présence des boutons « Importer » et « Actualiser les cours ».
2. Choisissez le fichier `Trades_….xlsx`, puis cliquez sur « Importer ».
3. Choisissez le fichier `CorporateActions_….xlsx`, puis cliquez sur « Importer ».

Résultat attendu :
- avant tout import : le message de l'étape 1 (RG-08) ;
- après l'étape 2 : « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (RG-01) ;
- après l'étape 3 : « 5 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (RG-01) ;
- la liste affiche 4 lignes : Air Liquide SA, LVMH Moët Hennessy Louis Vuitton SE, NVIDIA Corp. et Sanofi (RG-05).

**Scénario 2 — Ré-import des mêmes fichiers**

1. Importez de nouveau `Trades_….xlsx`.
2. Importez de nouveau `CorporateActions_….xlsx`.

Résultat attendu :
- étape 1 : « 0 opération(s) importée(s), 9 déjà présente(s) ignorée(s). » (RG-04) ;
- étape 2 : « 0 opération(s) importée(s), 5 déjà présente(s) ignorée(s). » (RG-04) ;
- la liste est inchangée : toujours 4 lignes, mêmes montants.

**Scénario 3 — Fichier non reconnu**

1. Choisissez un fichier qui n'est pas un export du courtier (PDF, texte…), puis cliquez sur « Importer ».
2. Cliquez sur « Importer » sans avoir choisi de fichier.

Résultat attendu :
- étape 1 : « Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. » ; la liste est inchangée (RG-02) ;
- étape 2 : « Choisissez un fichier à importer. » ; la liste est inchangée (RG-22).

### Liste des lignes et performance

**Scénario 4 — Liste avant toute récupération de cours**

Regardez la liste.

Résultat attendu :
- colonnes, dans cet ordre : « Instrument », « Code ISIN », « Statut », « Quantité détenue », « Total investi », « Total perçu », « Valeur actuelle », « Cours du », « Performance annualisée » (RG-08) ;
- les valeurs par ligne (RG-09, RG-10, RG-23) :

| Instrument | Statut | Quantité détenue | Total investi | Total perçu |
|------------|--------|------------------|---------------|-------------|
| Sanofi | Soldée | 0 | 2 400,00 € | 2 797,30 € |
| Air Liquide SA | Détenue | 15 | 5 729,90 € | 4 184,50 € |
| LVMH Moët Hennessy Louis Vuitton SE | Détenue | 2 | 1 302,50 € | 0,00 € |
| NVIDIA Corp. | Détenue | 5 (division à renseigner) | 925,30 € | 1,70 € |

- les trois lignes détenues n'ont encore ni « Valeur actuelle » ni « Cours du », et leur performance est « — » (RG-11, RG-13) ;
- Sanofi affiche « 5,09 % » en opacité normale : ses opérations s'étalent sur plus d'un an (RG-12, RG-19) ;
- ordre : Sanofi en premier, puis les lignes à « — » par ordre alphabétique : Air Liquide SA, LVMH…, NVIDIA Corp. (RG-26) ;
- ligne « Total portefeuille » : Total investi « 10 357,70 € », Total perçu « 6 983,50 € », Valeur actuelle vide, performance « — » (RG-15, RG-27).

### Historique d'une ligne

**Scénario 5 — Historique de la ligne Sanofi**

Cliquez sur « Sanofi » dans la liste.

Résultat attendu :
- en tête : « Sanofi », Code ISIN « FR0000120578 », Statut « Soldée », Quantité détenue « 0 », Performance annualisée « 5,09 % » (RG-28) ;
- les opérations, de la plus ancienne à la plus récente (RG-14, RG-25) :

| Date | Type | Quantité | Cours | Montant |
|------|------|----------|-------|---------|
| 05/01/2021 | Transfert entrant | 30 | 80,00 EUR | -2 400,00 € |
| 10/05/2022 | Dividende | | | 100,80 € |
| 01/03/2024 | Vente | -30 | 90,00 EUR | 2 696,50 € |

- pas de ligne « Valeur actuelle », puisque la ligne est soldée (RG-14).

Revenez à la liste avec le lien « Retour à la liste des lignes ».

### Cours en ligne (connexion internet nécessaire)

**Scénario 6 — Actualisation des cours, division NVIDIA pas encore renseignée**

Cliquez sur « Actualiser les cours ».

Résultat attendu :
- message « Cours actualisés : 3 sur 3. » : les trois lignes détenues sont interrogées, pas Sanofi (RG-16) ;
- si la source ne répond pas pour une action, un message en plus : « Cours indisponible pour <nom> : aucun cours connu. » ; dans ce cas, notez-le en commentaire et réessayez plus tard (RG-17) ;
- « Cours du » rempli pour Air Liquide SA, LVMH et NVIDIA Corp. (date de la dernière cotation connue), vide pour Sanofi (RG-11, RG-16) ;
- Air Liquide SA et LVMH ont une « Valeur actuelle » et une performance en pourcentage (RG-11, RG-12) ;
- NVIDIA Corp. a une « Valeur actuelle » vide et une performance « — », car sa division d'actions n'a pas de ratio (RG-09, RG-11, RG-13) ;
- le « Total portefeuille » a une « Valeur actuelle » vide et une performance « — », pour la même raison (RG-15, RG-27).

### Ratio de division d'actions

**Scénario 7 — Ratio refusé**

1. Cliquez sur « NVIDIA Corp. ».
2. Sur la ligne « Division d'actions (ratio à renseigner) » du 10/06/2024, saisissez `0` dans le champ « Nombre d'actions obtenues pour 1 action », puis cliquez sur « Enregistrer ».
3. Recommencez avec `abc`.

Résultat attendu :
- à chaque fois, le message « Le ratio doit être un nombre strictement positif. » s'affiche sous le formulaire, et la division reste « Division d'actions (ratio à renseigner) » (RG-24, RG-25).

**Scénario 8 — Ratio de la division NVIDIA**

Sur la même page, saisissez `10` (NVIDIA a divisé ses actions par 10 le 10/06/2024), puis cliquez sur « Enregistrer ».

Résultat attendu :
- message « Ratio de division enregistré. » (RG-24) ;
- la division s'affiche « Division d'actions (ratio 10) », sans quantité, cours ni montant (RG-25) ;
- en tête : Statut « Détenue », Quantité détenue « 50 » (5 actions × 10), plus de mention « (division à renseigner) » (RG-09, RG-28).

**Scénario 9 — Historique NVIDIA et ligne « Valeur actuelle »**

Toujours sur la page NVIDIA Corp. :

Résultat attendu (RG-14, RG-25, RG-18, RG-28) :
- dans l'ordre : Achat du 01/02/2023 (5, 200,00 USD, -925,30 €), Division d'actions (ratio 10) du 10/06/2024, Dividende du 03/07/2025 (quantité et cours vides, 1,70 €) ;
- en dernière position, une ligne « Valeur actuelle » à la date du cours, avec la quantité 50, un cours **en EUR** (le cours en dollars converti en euros) et un montant égal à 50 × ce cours ;
- en tête, une performance en pourcentage (et non plus « — »).

### Liste complète

**Scénario 10 — Liste après saisie du ratio : tri, total, opacité**

Revenez à la liste.

Résultat attendu :
- NVIDIA Corp. : quantité « 50 », une « Valeur actuelle », une performance en pourcentage (RG-09, RG-11) ;
- les quatre lignes sont triées de la meilleure performance à la moins bonne (RG-26) ;
- « Total portefeuille » : Total investi « 10 357,70 € », Total perçu « 6 983,50 € », « Valeur actuelle » égale à la somme des valeurs actuelles d'Air Liquide SA, LVMH et NVIDIA Corp., et une performance en pourcentage (RG-15, RG-27) ;
- la performance de LVMH (achetée le 01/06/2026, il y a moins d'un an) est affichée **atténuée** (plus pâle), sans texte quand on passe la souris dessus ; les autres performances, et celle du total, sont affichées normalement (RG-19) ;
- « Cours du » de Sanofi toujours vide (RG-11).

**Scénario 11 — Ré-actualisation des cours**

Cliquez de nouveau sur « Actualiser les cours ».

Résultat attendu :
- « Cours actualisés : 3 sur 3. » (RG-16) ;
- les valeurs restent cohérentes avec le scénario 10. Elles changent seulement si la bourse a bougé depuis.

**Scénario 12 — Historique Air Liquide (ventes et achats le même jour)**

Cliquez sur « Air Liquide SA ».

Résultat attendu (RG-14, RG-25, RG-28) :
- en tête : Statut « Détenue », Quantité détenue « 15 » ;
- dans l'ordre : Achat 15/03/2021 (20, -2 705,40 €), Achat 10/05/2022 (10, -1 504,50 €), Dividende 18/05/2022 (58,20 €), Achat 01/06/2022 (10, -1 520,00 €), Vente 01/06/2022 (-10, 1 520,00 €), Dividende 17/05/2023 (60,50 €), Vente 12/09/2023 (-15, 2 545,80 €) ;
- en dernier : « Valeur actuelle » avec la quantité 15.

## Résultats

À remplir par le donneur d'ordre.

| Scénario | OK / KO | Commentaire |
|----------|---------|-------------|
| 1 — Import des deux exports | OK | |
| 2 — Ré-import des mêmes fichiers | OK | |
| 3 — Fichier non reconnu / aucun fichier |OK | |
| 4 — Liste avant récupération des cours |OK  | |
| 5 — Historique Sanofi |OK  | |
| 6 — Actualisation, division NVIDIA non renseignée |OK  | |
| 7 — Ratio refusé |OK  | |
| 8 — Ratio de la division NVIDIA |OK  | |
| 9 — Historique NVIDIA et « Valeur actuelle » |OK   | |
| 10 — Liste complète : tri, total, opacité |OK    | |
| 11 — Ré-actualisation des cours |OK    | |
| 12 — Historique Air Liquide |OK    | |

Décision finale du donneur d'ordre : ☑ Recette acceptée le 02/12/2026 (« Tout est OK ») ☐ Recette refusée
