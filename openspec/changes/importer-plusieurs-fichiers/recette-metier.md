# Recette métier — Importer plusieurs fichiers d'un coup

## À lire avant de commencer

La recette se fait sur **vos données réelles**. **Une suppression est définitive : ni corbeille, ni annulation.**

- Les scénarios 1 à 3 sont des refus : ils n'enregistrent rien. Vous pouvez vous arrêter après eux.
- Les scénarios 4 à 6, marqués **[MODIFIE]**, vont ensemble : 4 et 5 ajoutent des données fictives, 6 les retire. Si vous commencez le 4, allez jusqu'au 6.
- Tous les fichiers fournis portent sur un seul titre inventé, « Titre Recette Lot » (code ISIN `RECETTE00002`), absent de votre base au moment de la préparation.
- **N'utilisez pas vos exports habituels à la place.** Même avec « 0 importée », un import peut changer le nom ou le symbole d'une vraie ligne (RG-05, RG-36), et supprimer cet import ne les remet pas comme avant.
- **Ne cliquez pas sur « Actualiser les cours »** tant que « Titre Recette Lot » existe : son symbole est inventé.
- Avant chaque « Confirmer la suppression », vérifiez que le nom du fichier commence par « recette- ». Sinon, « Annuler ».

### Ce que les scénarios 4 et 5 ajoutent, et ce qui reste ensuite

| | Ajouté par 4 et 5 | Après le scénario 6 |
|---|---|---|
| Page « Imports » | 4 entrées | retirées |
| Lignes | 1, « Titre Recette Lot » | retirée avec sa dernière opération (RG-33) |
| Opérations | 4 | retirées (RG-32) |
| Vos vraies lignes : nom, symbole, cours, ratios | rien | rien à remettre en état |
| « Total portefeuille » | change pendant la recette | identique au départ |

**Traces qui restent**, sans effet sur vos chiffres :
- les numéros internes utilisés ne resservent pas : l'adresse d'une future ligne aura un numéro plus grand ;
- le journal technique de l'application garde la trace des imports et des suppressions.

En général, supprimer un import ne redonne pas à une ligne **conservée** son nom et son symbole d'avant : ils restent tels quels jusqu'au prochain import qui la contient (RG-36, RG-39, RG-40). Ici, cela ne touche que « Titre Recette Lot », qui disparaît.

## Préparer

1. **Application** : ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`. Si elle ne répond pas, lancez à la racine du projet, dans un terminal à laisser ouvert :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

2. Notez le « Total portefeuille » et le nombre d'entrées de la page « Imports » (4 au moment de la préparation).
3. **Sauvegarde conseillée avant le scénario 4**, dans PowerShell (le mot de passe de la base est demandé) :

   ```powershell
   & "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -h 127.0.0.1 -U app -Fc -f "$HOME\sauvegarde-recette-plusieurs-fichiers.dump" app
   ```

4. **Fichiers** : ils sont prêts, dans quatre dossiers. C'est un emplacement temporaire, qu'un nettoyage de Windows peut vider : s'ils ont disparu, demandez qu'ils soient recréés.

   ```
   C:\Users\laure\AppData\Local\Temp\claude\e5983b910c628ea6\0745ba05-b1d2-4dbf-bb9f-dfa76586dd9d\scratchpad\recette-import\1-refus
   C:\Users\laure\AppData\Local\Temp\claude\e5983b910c628ea6\0745ba05-b1d2-4dbf-bb9f-dfa76586dd9d\scratchpad\recette-import\2-trop-nombreux
   C:\Users\laure\AppData\Local\Temp\claude\e5983b910c628ea6\0745ba05-b1d2-4dbf-bb9f-dfa76586dd9d\scratchpad\recette-import\3-trop-lourds
   C:\Users\laure\AppData\Local\Temp\claude\e5983b910c628ea6\0745ba05-b1d2-4dbf-bb9f-dfa76586dd9d\scratchpad\recette-import\4-import
   ```

   **Pour choisir tous les fichiers d'un dossier** : dans la fenêtre de choix, collez le chemin du dossier dans « Nom du fichier », appuyez sur Entrée, cliquez sur un des fichiers, puis `Ctrl+A` et « Ouvrir ».

## Scénarios

À suivre dans l'ordre. Les messages entre « » doivent apparaître mot pour mot.

### 1. Un fichier refusé parmi plusieurs (rien n'est enregistré)

1. Sur la liste des lignes, cliquez sur « Importer ».
2. Choisissez les 3 fichiers du dossier `1-refus`, puis cliquez sur « Importer » dans la boîte.
3. Choisissez maintenant `recette-invalide.xlsx` **seul** et cliquez sur « Importer ». Refermez avec « Annuler ».
4. Ouvrez la page « Imports ».

**Résultat attendu**
- Étape 1 : boîte « Importer des exports », champ « Exports du courtier (.xlsx) » (RG-46).
- Étape 2 : la boîte reste ouverte avec trois messages (RG-52, RG-53). L'ordre des deux premiers dépend de celui transmis par le navigateur :
  - « « recette-faux.xlsx » — Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. »
  - « « recette-invalide.xlsx » — Import refusé : ligne 2 du fichier, type d'opération « Coupon » inconnu. Aucune opération n'a été importée. »
  - « Aucun des 3 fichiers choisis n'a été importé. »
- Étape 3 : « Import refusé : ligne 2 du fichier, type d'opération « Coupon » inconnu. Aucune opération n'a été importée. », sans nom de fichier (RG-51).
- Étape 4 : aucune entrée nouvelle, alors que `recette-valide.xlsx` était correct (RG-52).
- **À juger** : plusieurs messages à la fois restent lisibles.

### 2. Plus de 15 fichiers (rien n'est enregistré)

1. Ouvrez la boîte « Importer », choisissez les 21 fichiers du dossier `2-trop-nombreux` et cliquez sur « Importer ». Refermez avec « Annuler ».

**Résultat attendu** : un seul message, « Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n'a été importée. », sans texte en anglais (RG-55).

### 3. Plus de 8 Mo (rien n'est enregistré)

1. Ouvrez la boîte « Importer », choisissez les 5 fichiers du dossier `3-trop-lourds` (1,9 Mo chacun) et cliquez sur « Importer ». Refermez avec « Annuler ».

**Résultat attendu** : un seul message, « Import refusé : l'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n'a été importée. », sans texte en anglais (RG-56).

### 4. Trois fichiers ensemble, dont une opération commune [MODIFIE]

`recette-a-recent.xlsx` et `recette-b-ancien.xlsx` contiennent la même vente du 20/12/2024. `recette-c-titres.xlsx` est un export « Opérations sur titres ».

1. **[MODIFIE]** Ouvrez la boîte « Importer », choisissez les 3 fichiers du dossier `4-import` et cliquez sur « Importer ».
2. Ouvrez la page « Imports ».
3. Ouvrez l'historique de « Titre Recette Lot ».

**Résultat attendu**
- Étape 1 : la boîte se ferme et un seul message s'affiche : « 3 fichiers importés : 4 opération(s) importée(s), 1 déjà présente(s) ignorée(s). » (RG-57).
- Étape 2 : trois entrées nouvelles, à la même heure, chacune avec son bouton « Supprimer » (RG-51), dans cet ordre (RG-30, RG-54) :

| Fichier | Export | Importées | Ignorées |
|---|---|---|---|
| `recette-a-recent.xlsx` | Opérations | 1 | 1 |
| `recette-b-ancien.xlsx` | Opérations | 2 | 0 |
| `recette-c-titres.xlsx` | Opérations sur titres | 1 | 0 |

  Le dernier traité est en haut. L'opération commune est dans `recette-b-ancien.xlsx`, le plus ancien des deux, bien que son nom vienne après.
- Étape 3 : quatre opérations, la vente du 20/12/2024 une seule fois (RG-04). Dans la liste, la ligne est « Soldée ».

### 5. Un fichier seul : comme avant [MODIFIE]

1. **[MODIFIE]** Importez `recette-a-recent.xlsx` **seul**.

**Résultat attendu** : « 0 opération(s) importée(s), 2 déjà présente(s) ignorée(s). », le message habituel, sans « fichiers importés » (RG-51). Une entrée de plus dans « Imports ».

### 6. Tout remettre comme au départ [MODIFIE]

Dans « Imports », supprimez les quatre entrées « recette- », **de haut en bas**. À chaque fois, comparez les nombres annoncés au tableau **avant** de confirmer. S'ils diffèrent, cliquez sur « Annuler » et signalez-le.

| Ordre | Entrée à supprimer | Annoncé avant de confirmer | Message après |
|---|---|---|---|
| 1 | `recette-a-recent.xlsx` (la plus haute, 0 importée) | 0 opération, 0 ratio, 0 ligne | « Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s). » |
| 2 | `recette-a-recent.xlsx` (1 importée) | 1 opération, 0 ratio, 0 ligne | « Import supprimé : 1 opération(s) et 0 ligne(s) supprimée(s). » |
| 3 | `recette-b-ancien.xlsx` | 2 opérations, 0 ratio, 0 ligne | « Import supprimé : 2 opération(s) et 0 ligne(s) supprimée(s). » |
| 4 | `recette-c-titres.xlsx` | 1 opération, 0 ratio, 1 ligne | « Import supprimé : 1 opération(s) et 1 ligne(s) supprimée(s). » |

**Résultat attendu**
- Chaque fichier se supprime séparément (RG-32, RG-51).
- Entre les suppressions 2 et 3, « Titre Recette Lot » redevient « Détenue » sans cours : la performance du « Total portefeuille » affiche « — ». C'est normal (RG-15).
- À la fin : « Titre Recette Lot » a disparu, « Imports » a retrouvé son nombre d'entrées et le « Total portefeuille » est celui noté au départ.

## Choix par défaut

Vous pouvez encore les refuser. **Aucun n'a été ajouté depuis votre validation.**

- Un import par fichier dans « Imports », page inchangée ; pas de suppression groupée d'un envoi (RG-51).
- Les fichiers se choisissent ensemble ; un nouveau choix remplace le précédent, affiché par le navigateur (RG-51).
- Tous les fichiers refusés sont signalés en une fois (RG-53).
- À mêmes dates et même nom, ordre fixe tiré du contenu des fichiers (RG-54).
- Envoi sans aucun champ : même message que sans fichier choisi (RG-22).
- 15 fichiers au maximum (RG-55).
- 8 Mo pour l'envoi entier, données de transmission comprises ; 2 Mo et 10 000 lignes par fichier inchangés (RG-20, RG-56).
- Un seul message de succès avec les totaux ; le détail est dans « Imports » (RG-57).

## Résultats

Remplis par le coordinateur, d'après la réponse du donneur d'ordre.

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Un fichier refusé parmi plusieurs | OK | |
| 2. Plus de 15 fichiers | OK | |
| 3. Plus de 8 Mo | OK | |
| 4. Trois fichiers ensemble, dont une opération commune | OK | |
| 5. Un fichier seul : comme avant | OK | |
| 6. Tout remettre comme au départ | OK | |
| Choix par défaut | OK | |

**Verdict :** recette ACCEPTÉE le 03/12/2026. Réponse globale du donneur d'ordre, sans commentaire par scénario : « Tout est OK ».
