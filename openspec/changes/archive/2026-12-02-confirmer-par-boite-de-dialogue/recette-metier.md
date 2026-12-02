# Recette métier — Confirmer et saisir par boîte de dialogue

## À lire avant de commencer

La recette se fait sur **vos données réelles**. **Une suppression est définitive : ni corbeille, ni annulation.**

- Les étapes marquées **[MODIFIE]** enregistrent ou suppriment quelque chose. Elles sont regroupées dans les scénarios 5 et 6, **facultatifs**. Les autres n'enregistrent rien.
- Le scénario 5 n'utilise qu'un **fichier sans aucune opération** : son import n'ajoute qu'une entrée dans la page « Imports », et sa suppression ne retire que cette entrée. Aucune opération, ligne, aucun ratio ni cours n'est touché.
- N'utilisez pas un de vos exports habituels à la place : même si toutes ses opérations sont ignorées, le nom ou le symbole d'une ligne peut être mis à jour (RG-05, RG-36).
- Aucun scénario ne demande de supprimer un de vos vrais imports.
- En cas de doute devant une boîte : « Annuler » ou la touche Échap.

## Préparer

1. **Application** : ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`. Si elle ne répond pas, lancez à la racine du projet, dans un terminal à laisser ouvert :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

2. Notez le « Total portefeuille » : il doit être identique à la fin.
3. **Seulement pour les scénarios 5 et 6** :
   - **Sauvegarde conseillée**, dans PowerShell (le mot de passe de la base est demandé) :

     ```powershell
     & "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -h 127.0.0.1 -U app -Fc -f "$HOME\sauvegarde-recette-boites.dump" app
     ```

   - **Fichier sans opération** (scénario 5) : copiez `Trades_….xlsx` du dossier `.exemple` sur le Bureau, sans toucher à l'original. Renommez la copie `recette-vide.xlsx`. Dans Excel, gardez la ligne d'en-têtes, **supprimez toutes les autres lignes** (clic droit, « Supprimer »), puis enregistrez.

## Scénarios

### 1. Les trois boîtes se ressemblent

1. Sur la liste des lignes, cliquez sur « Importer », puis sur « Annuler ».
2. Dans « Imports », cliquez sur « Supprimer » pour un import, lisez, puis cliquez sur **« Annuler »**. Ne confirmez pas.
3. Ouvrez une ligne dont l'historique affiche « Division d'actions », cliquez sur « Saisir le ratio » ou « Modifier le ratio », puis sur « Annuler ». Si aucune ligne n'a de division, passez cette étape et notez-le.

**Résultat attendu**
- Chaque boîte s'ouvre au-dessus de la page, qui reste visible et assombrie (RG-41).
- Même présentation partout : titre, contenu, bouton de l'action et « Annuler » (RG-41, RG-45 à RG-47).
- Après « Annuler », la page est inchangée et à la même position (RG-42).
- **À juger** : taille, lisibilité, niveau d'assombrissement, place des boutons.

### 2. Fermer sans rien faire

1. Ouvrez la boîte « Importer », choisissez un fichier, puis cliquez en dehors de la boîte.
2. Appuyez sur Échap, puis rouvrez la boîte et refermez-la avec Échap. Ne cliquez pas sur « Importer » dans la boîte.
3. Ouvrez la boîte de suppression d'un import, puis appuyez sur Échap.

**Résultat attendu**
- Étape 1 : la boîte reste ouverte, le fichier reste choisi (RG-42).
- Étape 2 : Échap ferme la boîte ; à la réouverture, aucun fichier n'est choisi (RG-42).
- Étape 3 : la boîte se ferme, l'import est toujours là (RG-42).

### 3. Erreurs dans la boîte

1. Ouvrez la boîte « Importer » et cliquez sur son bouton « Importer » **sans choisir de fichier**. Refermez avec « Annuler ».
2. Dans la boîte du ratio (si vous avez une division), saisissez `0` et cliquez sur « Enregistrer ». **Annulez ensuite.** Cette valeur est refusée : rien n'est enregistré.

**Résultat attendu**
- Étape 1 : la boîte reste ouverte avec « Choisissez un fichier à importer. » (RG-22, RG-44).
- Étape 2 : la boîte reste ouverte avec la valeur 0 et « Le ratio doit être un nombre strictement positif. » ; le ratio affiché dans l'historique n'a pas changé (RG-24, RG-44).
- **À juger** : le message d'erreur se voit bien.

### 4. Page de secours et panne

1. Ouvrez directement http://127.0.0.1:8000/import, regardez la page, puis cliquez sur « Annuler ».
2. Sur la liste des lignes, ouvrez la boîte « Importer ». Appuyez sur `F12`, onglet « Réseau » (« Network »), et remplacez « Aucune limitation » par « Hors connexion » (« Offline »).
3. Cliquez sur « Importer » dans la boîte, **sans choisir de fichier**.
4. Remettez « Aucune limitation », fermez le panneau avec `F12` et rechargez la page.

**Résultat attendu**
- Étape 1 : même contenu et mêmes boutons, dans une page ; « Annuler » ramène à la liste des lignes (RG-43).
- Étape 3 : la boîte reste ouverte avec « L'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer. » (RG-48).
- **À juger** : aspect de la page de secours et du message.

### 5. Facultatif — Import puis suppression réussis, sans perte

Uniquement avec `recette-vide.xlsx`.

1. Pour voir le traitement en cours : `F12`, onglet « Réseau », choisissez « 3G ».
2. **[MODIFIE]** Ouvrez la boîte « Importer », choisissez **`recette-vide.xlsx`** et cliquez sur « Importer ». Essayez Échap pendant l'attente.
3. Dans « Imports », cliquez sur « Supprimer » pour `recette-vide.xlsx`, l'import le plus récent.
4. **Contrôlez avant de confirmer** : le message doit nommer « recette-vide.xlsx » et annoncer « 0 opération(s), 0 ratio(s) de division saisi(s) et 0 ligne(s) sans autre opération ». **Sinon, cliquez sur « Annuler » et arrêtez-vous là.**
5. **[MODIFIE]** Cliquez sur « Confirmer la suppression ».
6. Remettez « Aucune limitation » et fermez le panneau avec `F12`.

**Résultat attendu**
- Étape 2 : « Traitement en cours. », contenu grisé, Échap sans effet (RG-49). Puis la boîte se ferme et le bandeau affiche « 0 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » (RG-44, RG-46).
  - Si le bandeau annonce des opérations importées, ce n'est pas le bon fichier : **ne supprimez rien** et signalez-le.
  - Si le fichier est refusé, rien n'est importé : vérifiez la copie, ou passez ce scénario.
- Étape 5 : la boîte se ferme, le bandeau affiche « Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s). » et `recette-vide.xlsx` a disparu de la liste (RG-32, RG-45).
- « Total portefeuille » identique à celui noté au départ.
- **À juger** : aspect grisé et bandeau de succès.

### 6. Facultatif — Enregistrer un ratio sans le changer

Seulement si une ligne a une division.

1. Ouvrez la boîte du ratio et **ne touchez pas au champ** (rempli ou vide).
2. **[MODIFIE, même valeur]** Cliquez sur « Enregistrer ». Si vous avez modifié le champ par erreur, cliquez sur « Annuler » et recommencez.

**Résultat attendu** : la boîte se ferme, « Ratio de division enregistré. » s'affiche en haut de l'historique, et le ratio, ou son absence, est le même qu'avant (RG-24, RG-47).

## Choix par défaut

Vous pouvez encore les refuser. **Un seul a été ajouté depuis votre validation.**

- **AJOUTÉ APRÈS VOTRE VALIDATION** — Page rechargée ou quittée pendant un traitement : l'action peut aboutir quand même, et son message de succès s'affiche ou non selon le moment (RG-49).
- Reste de la page assombri et inactif tant que la boîte est ouverte (RG-41).
- Un clic en dehors ne ferme pas la boîte (RG-42).
- À la fermeture, position de la page conservée et sélection rendue au bouton d'ouverture (RG-42).
- Page de secours pour les trois actions ; double clic, traitement en cours et pannes n'y sont pas gérés (RG-43).
- Application arrêtée à l'ouverture d'une boîte : page d'erreur du navigateur (RG-43).
- Page expirée : seul ce message est affiché ; au-delà de 8 Mo, seul le message de fichier trop volumineux (RG-20, RG-44).
- Erreurs de saisie dans la boîte, messages de succès en bandeau (RG-44).
- Boîte impossible à fermer pendant le traitement (RG-49).
- Pas de délai maximal de traitement (RG-49).
- Erreur interne affichée dans la boîte, qui reste ouverte (RG-50).
- « Annuler » sélectionné à l'ouverture d'une suppression : la touche Entrée ne supprime rien (RG-45).
- Champ sélectionné à l'ouverture de l'import et du ratio (RG-46, RG-47).
- Un bouton par division à la place du champ dans l'historique (RG-47).

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Les trois boîtes se ressemblent | OK | « Tout est OK » |
| 2. Fermer sans rien faire | OK | « Tout est OK » |
| 3. Erreurs dans la boîte | OK | « Tout est OK » |
| 4. Page de secours et panne | OK | « Tout est OK » |
| 5. Facultatif — Import puis suppression réussis | OK | « Tout est OK » |
| 6. Facultatif — Enregistrer un ratio sans le changer | OK | « Tout est OK » |
| Choix par défaut | OK | « Tout est OK » |

**Verdict : recette acceptée le 02/12/2026** par le donneur d'ordre, en une réponse globale : « Tout est OK ». Il n'a pas précisé si les scénarios facultatifs 5 et 6 ont été joués.
