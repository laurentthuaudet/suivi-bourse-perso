# Recette métier — Supprimer un import erroné

## À lire avant de commencer

**Une suppression est définitive : il n'y a ni corbeille ni annulation.** La recette se fait sur votre base de travail, qui contient déjà vos imports.

- Les scénarios 1 à 5 ne suppriment que des données fictives (« Titre Recette »), créées pour l'occasion. Avant chaque « Confirmer la suppression », **vérifiez que le nom du fichier commence par « recette- »**. Sinon, cliquez sur « Annuler ».
- Le scénario 6 est **facultatif** : il supprime un de vos vrais imports, et dit ce qui est perdu et comment le retrouver.
- Réimporter vos fichiers habituels ne crée rien : leurs opérations sont déjà présentes (RG-04). Des fichiers fictifs sont donc nécessaires.
- Ne cliquez pas sur « Actualiser les cours » tant que « Titre Recette » existe : son symbole est inventé.

## Préparer

1. **Sauvegarde (conseillée)**, dans PowerShell ; le mot de passe de la base est demandé :

   ```powershell
   & "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -h 127.0.0.1 -U app -Fc -f "$HOME\sauvegarde-recette.dump" app
   ```

   En cas de problème, gardez ce fichier et demandez la restauration.

2. **Démarrer l'application**, dans un terminal ouvert à la racine du projet, à laisser ouvert (`Ctrl+C` pour arrêter) :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

   Puis ouvrez http://127.0.0.1:8000/ et notez les lignes et le « Total portefeuille » : ils devront être identiques après le scénario 5.

3. **Créer trois fichiers fictifs.** Copiez vos exports du dossier `.exemple` **sur le Bureau**, sans toucher aux originaux. Dans chaque copie, gardez la ligne d'en-têtes et une seule ligne, modifiée ainsi :

| Copie | À partir de | Ligne à garder | Valeurs à mettre |
|-------|-------------|----------------|------------------|
| `recette-A.xlsx` | `Trades_….xlsx` | ligne 3 (« Acheter ») | ID `RECETTE-1` ; date 10/01/2024 ; instrument `Titre Recette` ; symbole `TEST` ; code ISIN `RECETTE00001` ; devise EUR ; quantité 2 ; cours `100.00 EUR` ; Quantité (EUR) -200 |
| `recette-B.xlsx` | `recette-A.xlsx` | la même | ID `RECETTE-2` ; date 10/01/2025 ; instrument `Titre Recette X` ; quantité 1 ; Quantité (EUR) -100 ; le reste inchangé |
| `recette-titres.xlsx` | `CorporateActions_….xlsx` | ligne 5 (« Division d'actions ») | date 10/06/2025 ; instrument `Titre Recette` ; symbole `TEST` ; code ISIN `RECETTE00001` ; Quantité (EUR) 0 |

## Scénarios

À suivre dans l'ordre. Les messages entre « » doivent apparaître mot pour mot.

### 1. Voir les imports et annuler (rien n'est supprimé)

1. Sur la liste des lignes, cliquez sur « Imports ».
2. Sur l'import « Opérations » qui a importé 9 opérations, cliquez sur « Supprimer ».
3. Lisez le message, puis cliquez sur **« Annuler »**.

**Résultat attendu**
- Étape 1 : imports du plus récent au plus ancien, heure de Paris, un bouton « Supprimer » chacun (RG-30). Le 02/12/2026, la base contenait quatre imports : deux à 06:40 (tout ignoré), deux à 06:37 (9 et 5 opérations importées).
- Étape 2 : « Seront supprimés : 9 opération(s), 0 ratio(s) de division saisi(s) et 1 ligne(s) sans autre opération. » (RG-31 ; la ligne est LVMH), puis l'avertissement qui commence par « Des imports plus récents ont ignoré des opérations déjà présentes. » (RG-34). Les nombres diffèrent si vous avez importé autre chose depuis.
- Étape 3 : retour à « Imports », rien n'a changé (RG-31).

### 2. Supprimer, puis réimporter

1. Importez `recette-A.xlsx`.
2. Dans « Imports », supprimez `recette-A.xlsx` et confirmez.
3. Importez de nouveau `recette-A.xlsx`.

**Résultat attendu**
- Étape 2 : « Import supprimé : 1 opération(s) et 1 ligne(s) supprimée(s). » ; « Titre Recette » a disparu de la liste des lignes (RG-32, RG-33).
- Étape 3 : « 1 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (RG-32).

### 3. Ligne conservée et nom corrigé

1. Importez `recette-B.xlsx`, puis regardez la liste des lignes.
2. Supprimez l'import `recette-B.xlsx`, puis regardez la liste des lignes.
3. Importez de nouveau `recette-A.xlsx`.

**Résultat attendu**
- Étape 1 : la ligne s'appelle « Titre Recette X », quantité 3 (RG-05).
- Étape 2 : « Import supprimé : 1 opération(s) et 0 ligne(s) supprimée(s). » ; la ligne reste, quantité 2, encore nommée « Titre Recette X » (RG-33, RG-36).
- Étape 3 : « 0 opération(s) importée(s), 1 déjà présente(s) ignorée(s). » ; la ligne s'appelle « Titre Recette » (RG-36).

### 4. Ratio de division supprimé avec son import

1. Importez `recette-titres.xlsx`, ouvrez « Titre Recette », saisissez le ratio 2 et cliquez sur « Enregistrer ». Laissez cet onglet ouvert.
2. Dans un second onglet, supprimez l'import `recette-titres.xlsx`.
3. Revenez au premier onglet **sans le recharger** et cliquez sur « Enregistrer ».
4. Importez de nouveau `recette-titres.xlsx` et ouvrez « Titre Recette ».

**Résultat attendu**
- Étape 1 : « Ratio de division enregistré. », quantité détenue 4 (RG-24).
- Étape 2 : la confirmation annonce 1 opération, 1 ratio et 0 ligne (RG-31).
- Étape 3 : « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. » (RG-38).
- Étape 4 : « Division d'actions (ratio à renseigner) » : le ratio est à saisir de nouveau (RG-32).

### 5. Pages restées ouvertes, et nettoyage

1. Supprimez l'import `recette-titres.xlsx`.
2. Ouvrez « Titre Recette » dans un onglet H. Dans un onglet C, ouvrez « Imports » et cliquez sur « Supprimer » pour le `recette-A.xlsx` qui a **1 opération importée**, sans confirmer.
3. Dans un troisième onglet, supprimez ce même import et confirmez.
4. Dans l'onglet C, cliquez sur « Confirmer la suppression ».
5. Rechargez l'onglet H.
6. Supprimez le dernier `recette-A.xlsx` (0 importée, 1 ignorée).

**Résultat attendu**
- Étape 2 : l'avertissement de RG-34 est affiché, car `recette-A.xlsx` a été réimporté et ignoré ensuite.
- Étape 4 : « Cet import a déjà été supprimé. » (RG-35).
- Étape 5 : liste des lignes avec « Cette ligne n'existe plus. Consultez la liste des lignes. » (RG-37).
- Étape 6 : « Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s). » (RG-32).
- Plus aucun import « recette- » ; vos lignes et le « Total portefeuille » sont ceux notés au départ.

### 6. Facultatif — Supprimer un vrai import

**Ce qui est perdu** : les 9 opérations de l'export « Opérations », la ligne LVMH et son dernier cours. **Pour les retrouver** : réimporter le fichier `Trades_….xlsx`, puis « Actualiser les cours » (connexion internet nécessaire). Ne le faites que si ce fichier est bien dans `.exemple` et contient toutes vos opérations.

N'utilisez pas l'import « Opérations sur titres » : le ratio 10 de NVIDIA serait perdu et à ressaisir à la main.

1. Supprimez l'import « Opérations » qui a importé 9 opérations.
2. Réimportez `Trades_….xlsx`.
3. Cliquez sur « Actualiser les cours ».

**Résultat attendu**
- Étape 1 : « Import supprimé : 9 opération(s) et 1 ligne(s) supprimée(s). » ; Air Liquide, NVIDIA et Sanofi restent, « Soldée », grâce à leurs opérations sur titres (RG-32, RG-33).
- Étape 2 : « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (RG-32).
- Étape 3 : quatre lignes, mêmes quantités, mêmes totaux investis et perçus qu'au départ ; la valeur actuelle et la performance peuvent varier avec le cours du jour.

## Choix par défaut

Vous pouvez encore les refuser. Aucun n'a été ajouté depuis votre validation.

- Liste des imports sur une page dédiée, ouverte par un lien « Imports » (RG-30).
- Tri du plus récent au plus ancien ; à la même heure, le dernier importé en premier (RG-30).
- Heure de Paris, format « 02/12/2026 14:05 », ni total ni pagination (RG-30, RG-31).
- Tout import peut être supprimé, pas seulement le dernier (RG-30).
- Confirmation sur une page dédiée, sans texte à recopier (RG-31).
- Retour à la page « Imports » après la suppression (RG-32).
- Page d'une ligne supprimée : retour à la liste avec un message (RG-37).
- Division supprimée d'une ligne conservée : retour à l'historique avec un message (RG-38).

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Voir les imports et annuler |OK  | |
| 2. Supprimer, puis réimporter |OK  | |
| 3. Ligne conservée et nom corrigé |OK  | |
| 4. Ratio de division supprimé |OK  | |
| 5. Pages restées ouvertes, et nettoyage |OK  | |
| 6. Facultatif — Vrai import |OK  | |
| Choix par défaut |OK  |Pour les confirmations ou autres, il faudra à un moment évoluer vers des boites de dialogues plus sympa qu'ouvrir une nouvelle page |
