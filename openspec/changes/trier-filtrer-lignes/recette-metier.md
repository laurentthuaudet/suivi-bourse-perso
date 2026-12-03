# Recette métier — Trier et filtrer la liste des lignes

## À lire avant de commencer

La recette se fait sur **vos données réelles** : 4 lignes (NVIDIA Corp., Air Liquide SA, LVMH, Sanofi soldée). Les chiffres et l'ordre attendus ci-dessous ont été relevés le 03/12/2026 sur votre application, en lecture seule.

- **Les scénarios 1 à 10 ne modifient rien** : trier, chercher et effacer une recherche n'enregistrent aucune donnée. Vous pouvez vous arrêter après eux.
- **Le scénario 11 met à jour vos cours** depuis Internet : les montants changeront ensuite. Faites-le en dernier.
- **Aucun import** : dans la boîte « Importer », cliquez toujours sur **« Annuler »**, sans choisir de fichier.

Si vous avez actualisé les cours entre-temps, les montants et certains ordres ne seront plus ceux indiqués. Vérifiez alors les règles (qui passe avant qui, et pourquoi), pas les chiffres exacts.

Vos données n'ont aucune valeur « — » (valeur non calculable). Leur place en fin de liste n'est donc pas visible ici ; elle est vérifiée par les tests automatiques. La case vide de Sanofi, ligne soldée, l'est.

## Préparer

1. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`. Si l'application ne répond pas, lancez à la racine du projet, dans un terminal à laisser ouvert :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

2. Aucun fichier à importer pour cette recette.

Notez, avant de commencer, les cinq chiffres clés (relevés le 03/12/2026) : « Total investi » 10 357,70 €, « Total perçu » 6 983,50 €, « Valeur actuelle » 10 633,54 €, « Gain total » +7 259,34 €, « Performance annualisée » 17,92 %, et sous le titre « Derniers cours : 03/12/2026 ».

## Scénarios

À suivre dans l'ordre. Les textes entre « » doivent apparaître mot pour mot.

### 1. Trier par une colonne, puis inverser

1. Ouvrez la liste des lignes. Ordre de départ : NVIDIA, Air Liquide, LVMH, Sanofi.
2. Cliquez sur l'en-tête « Gain ».
3. Cliquez de nouveau sur « Gain ».
4. Cliquez sur l'en-tête « Instrument », puis de nouveau sur « Instrument ».

**Attendu**
- Au départ, aucun en-tête ne porte de flèche et le bouton « Rétablir l'ordre par défaut » est absent (RG-72, RG-71).
- Étape 2 : du plus grand gain au plus petit. NVIDIA (+5 992,44 €), Air Liquide (+1 374,50 €), **Sanofi (+397,30 €, soldée) avant LVMH (-504,90 €, détenue)** : détenues et soldées sont mêlées. L'en-tête « Gain » porte la flèche ▼ (RG-69, RG-72).
- Étape 3 : ordre inverse, du plus petit gain au plus grand (LVMH, Sanofi, Air Liquide, NVIDIA), flèche ▲ (RG-69).
- Étape 4 : premier clic de A à Z (Air Liquide, LVMH, NVIDIA, Sanofi) ; second clic de Z à A. La flèche n'est plus que sur « Instrument » (RG-69, RG-72).
- Tout au long du scénario, les cinq chiffres clés et « Derniers cours : 03/12/2026 » ne changent pas (RG-61).

### 2. Les colonnes chiffrées et la case vide

1. Cliquez sur « Valeur actuelle », puis de nouveau sur « Valeur actuelle ».
2. Cliquez sur « Total perçu », puis de nouveau sur « Total perçu ».
3. Cliquez sur « Quantité détenue », puis sur « Performance annualisée ».

**Attendu**
- Valeur actuelle, premier clic : NVIDIA (6 916,04 €), Air Liquide (2 919,90 €), LVMH (797,60 €), puis Sanofi, dont la case est vide. Second clic : LVMH, Air Liquide, NVIDIA, et **Sanofi toujours en dernier** : la case vide reste en fin de liste dans les deux sens (RG-70).
- Total perçu, premier clic : Air Liquide (4 184,50 €), Sanofi (2 797,30 €), NVIDIA (1,70 €), LVMH (0,00 €). Second clic : LVMH en tête, car « 0,00 € » compte comme zéro et non comme une valeur absente (RG-69).
- Le tri suit les montants, pas l'écriture : 4 184,50 € passe avant 1,70 € (RG-69).
- Quantité détenue : NVIDIA (50), Air Liquide (15), LVMH (2), Sanofi (0).
- Performance annualisée : NVIDIA (68,91 %), Air Liquide (8,02 %), Sanofi (5,09 %), LVMH (-62,00 %). La mention « moins d'un an » de LVMH n'influe pas sur le tri (RG-69).

### 3. Rétablir l'ordre par défaut

1. Triez par « Total investi » (un clic).
2. Cliquez sur « Rétablir l'ordre par défaut ».
3. Triez de nouveau par « Total investi ». Puis, au clavier, appuyez sur `Tab` jusqu'à « Rétablir l'ordre par défaut » et appuyez sur Entrée.

**Attendu**
- Pendant le tri, le bouton « Rétablir l'ordre par défaut » est affiché, au-dessus du tableau (RG-71).
- Après le clic : l'ordre de départ revient (NVIDIA, Air Liquide, LVMH, Sanofi : détenues d'abord, par performance décroissante). Plus aucune flèche, et le bouton a disparu (RG-71, RG-26, RG-72).
- Au clavier, un contour entoure l'en-tête « Instrument » : la sélection clavier y est placée, sans flèche (RG-71).

### 4. Chercher une ligne par son nom

1. Cliquez dans le champ « Rechercher une ligne ». Vide, il affiche « Nom ou code ISIN » en grisé.
2. Tapez `moet`, sans appuyer sur Entrée.
3. Effacez, puis tapez `MOËT`. Effacez encore, puis tapez `vuitton lvmh`.
4. Effacez, puis tapez `corp.`.

**Attendu**
- La liste se filtre pendant la frappe, sans bouton à presser (RG-73).
- `moet`, `MOËT` et `vuitton lvmh` ne gardent que « LVMH Moët Hennessy Louis Vuitton SE » : pas de différence entre majuscules et minuscules ni d'accents, et les mots peuvent être dans n'importe quel ordre (RG-73).
- Sous le champ, « 1 ligne sur 4 » (RG-74).
- `corp.` trouve NVIDIA Corp. : la ponctuation est cherchée telle quelle (RG-73).
- Les cinq chiffres clés et « Derniers cours : 03/12/2026 » restent ceux de tout le portefeuille, quelle que soit la recherche (RG-76).

### 5. Chercher par code ISIN, et ce qui n'est pas cherché

1. Dans le champ, tapez `120578`.
2. Remplacez par `FR0000`.
3. Remplacez par `FR00 0012 0578`.
4. Remplacez par `soldée`.

**Attendu**
- `120578` ne garde que Sanofi (code ISIN FR0000120578), « 1 ligne sur 4 » (RG-73, RG-74).
- `FR0000` garde Air Liquide, LVMH et Sanofi, dans l'ordre affiché auparavant ; on lit « 3 lignes sur 4 » au pluriel (RG-73, RG-74).
- `FR00 0012 0578` : chaque morceau est cherché séparément, seule Sanofi reste (RG-73).
- `soldée` ne trouve rien : le statut « Détenue » ou « Soldée » n'est pas cherché, seulement le nom et le code ISIN (RG-73).

### 6. Aucune ligne trouvée, effacer la recherche

1. Triez par « Gain » (un clic).
2. Dans le champ, tapez `airbus`.
3. Cliquez sur « Effacer la recherche ».
4. Tapez `sanofi`, puis appuyez sur la touche Échap.
5. Tapez `lvmh`, puis effacez les lettres une à une avec la touche Retour arrière.

**Attendu**
- Étape 2 : le tableau, en-têtes compris, est remplacé par « Aucune ligne ne correspond à votre recherche. » Pas de nombre de lignes. Les chiffres clés et la date restent affichés. Le bouton « Effacer la recherche » est visible (RG-75, RG-76).
- Étape 3 : le champ est vide, les quatre lignes reviennent, **toujours triées par « Gain »** (flèche conservée). Le bouton « Effacer la recherche » disparaît (RG-75).
- Étape 4 : Échap a le même effet que « Effacer la recherche » (RG-75).
- Étape 5 : le champ vidé à la main donne le même résultat (RG-75).

### 7. Au clavier

1. Cliquez sur « Lignes » dans le menu, puis cliquez dans le champ « Rechercher une ligne ».
2. Appuyez sur `Tab` : la sélection passe sur l'en-tête « Instrument ». Continuez avec `Tab` jusqu'à « Valeur actuelle », puis appuyez sur Entrée.
3. Appuyez sur `Tab` (sélection sur « Gain »), puis sur la barre d'espace.
4. Cliquez dans le champ, tapez `liquide` et appuyez aussitôt sur Entrée.

**Attendu**
- Chaque en-tête est atteint avec `Tab`, entouré d'un contour bien visible (RG-72).
- Entrée trie par « Valeur actuelle », du plus grand au plus petit, avec la flèche ▼. La sélection reste sur l'en-tête (RG-72).
- La barre d'espace trie par « Gain », de même (RG-72).
- Entrée dans le champ donne le même résultat que la frappe : seule Air Liquide reste, toujours triée par « Gain ». Le curseur reste dans le champ (RG-73).

### 8. Le tri et la recherche sont conservés

1. Triez par « Gain » et tapez `fr00` dans le champ : Air Liquide, Sanofi, LVMH, « 3 lignes sur 4 ».
2. Rechargez la page (`F5`).
3. Cliquez sur « LVMH Moët Hennessy Louis Vuitton SE », puis sur le bouton « Précédent » de Chrome.
4. Cliquez sur « Importer », puis sur **« Annuler »** sans choisir de fichier.
5. Cliquez sur « Lignes » dans le menu.

**Attendu**
- Après le rechargement, après « Précédent » et après la boîte d'import fermée, on retrouve le même tri (flèche sur « Gain »), le texte `fr00` dans le champ et les mêmes lignes (RG-77).
- Le lien « Lignes » du menu rouvre la liste dans l'ordre par défaut, sans flèche, le champ vide, avec les quatre lignes (RG-77).

### 9. Un message reste affiché pendant la recherche

Ce scénario utilise le message d'une ligne introuvable. Il ne modifie rien.

1. Saisissez dans la barre d'adresse http://127.0.0.1:8000/ligne/999999 et validez.
2. Tapez `sanofi` dans le champ, puis triez par « Gain », puis cliquez sur « Effacer la recherche ».
3. Rechargez la page (`F5`).

**Attendu**
- Étape 1 : la liste s'affiche avec le message « Cette ligne n'existe plus. Consultez la liste des lignes. », dans l'ordre par défaut, sans recherche (RG-37, RG-77).
- Étape 2 : le message reste affiché à la même place, une seule fois, pendant la recherche, le tri et l'effacement (RG-78).
- Étape 3 : le message a disparu (RG-78).

### 10. Sur un téléphone, et en thème sombre

1. Dans Chrome, touche `F12`, puis l'icône téléphone (`Ctrl+Maj+M`). Choisissez « Responsive » et une largeur de **360**.
2. Ouvrez la liste, triez par « Gain » et tapez `fr00`. Faites défiler le tableau vers la droite.
3. Remplacez la recherche par `airbus`.
4. Passez en thème sombre : `F12`, menu ⋮ > « Plus d'outils » > « Rendu », « Émuler la fonctionnalité CSS prefers-color-scheme » : dark (ou le mode sombre de Windows). Refaites les étapes 2 et 3, puis revenez au mode clair et refermez les outils.

**Attendu**
- À 360 pixels, le champ, « Effacer la recherche », « 3 lignes sur 4 » et « Rétablir l'ordre par défaut » tiennent dans la largeur. La page elle-même ne défile pas de côté ; seul le tableau défile, en-têtes compris, et les noms restent visibles (RG-67).
- En sombre comme en clair, le champ, son texte d'exemple « Nom ou code ISIN », la flèche du tri, le nombre de lignes et « Aucune ligne ne correspond à votre recherche. » sont bien lisibles (RG-68).

### 11. [MODIFIE] Actualiser les cours pendant un tri et une recherche (en dernier)

Ce scénario récupère vos cours sur Internet et les enregistre : les montants changeront ensuite.

1. Sur la liste, triez par « Gain » et tapez `fr00`.
2. Cliquez sur « Actualiser les cours ».
3. Tapez un espace puis `lvmh` à la suite dans le champ, puis effacez la recherche.
4. Rechargez la page (`F5`).

**Attendu**
- Étape 2 : le message « Cours actualisés : <n> sur 3. », éventuellement suivi de messages « Cours indisponible pour … » (RG-16, RG-17). La liste reste triée par « Gain » et filtrée sur `fr00` (RG-77).
- Étape 3 : le message et ses avertissements restent affichés, à l'identique et une seule fois, pendant la recherche et après l'effacement (RG-78).
- Étape 4 : le message a disparu. Le tri par « Gain » et la recherche sont conservés (RG-78, RG-77).

## Choix par défaut à confirmer

Choix de l'analyste ; vous pouvez encore les refuser.

- RG-69 — Les sept colonnes sont triables, « Instrument » selon le nom.
- RG-69 — Premier clic : « Instrument » de A à Z, colonnes chiffrées du plus grand au plus petit ; deuxième clic : sens inverse.
- RG-70 — « — » puis cases vides toujours en fin de liste, quel que soit le sens ; égalités départagées par nom puis code ISIN.
- RG-71 — Retour à l'ordre par défaut par un bouton, visible seulement pendant un tri, plutôt que par un troisième clic.
- RG-72 — Sens du tri signalé par une flèche dans l'en-tête trié ; aucun en-tête signalé dans l'ordre par défaut.
- RG-73 — Un seul champ au-dessus du tableau, sous les chiffres clés ; filtre dès la saisie ; chaque mot cherché séparément dans le nom ou le code ISIN.
- RG-73 — Recherche limitée à 100 caractères.
- RG-73 — Statut non cherché, ponctuation non ignorée.
- RG-74 — Nombre de lignes affichées visible seulement pendant une recherche.
- RG-75 — « Effacer la recherche » visible dès que le champ contient du texte ; Échap a le même effet ; le tri est conservé.
- RG-76 — Date des derniers cours et mention « Cours du » sur tout le portefeuille, comme les chiffres clés.
- RG-77 — Tri et recherche conservés au rechargement, au retour par « Précédent » et après une action de la liste ; remis à zéro par le lien « Lignes » du menu.
- RG-77 — Tri et recherche disponibles même si JavaScript est désactivé dans le navigateur, la page étant alors rechargée.
- **Ajouté depuis votre validation** — RG-71 : après « Rétablir l'ordre par défaut », la sélection clavier passe sur l'en-tête « Instrument » (sur le champ de recherche si aucune ligne n'est affichée).
- **Ajouté depuis votre validation** — RG-78 : le message d'une action (actualisation, import, ligne introuvable) reste affiché pendant la recherche et les tris, jusqu'au rechargement de la page ou à la sortie de la liste.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Trier par une colonne, puis inverser | OK | |
| 2. Les colonnes chiffrées et la case vide | OK | |
| 3. Rétablir l'ordre par défaut | OK | |
| 4. Chercher une ligne par son nom | OK | |
| 5. Chercher par code ISIN, et ce qui n'est pas cherché | OK | |
| 6. Aucune ligne trouvée, effacer la recherche | OK | |
| 7. Au clavier | OK | |
| 8. Le tri et la recherche sont conservés | OK | |
| 9. Un message reste affiché pendant la recherche | OK | |
| 10. Sur un téléphone, et en thème sombre | OK | |
| 11. Actualiser les cours (en dernier) | OK | |
| Choix par défaut | OK | |

Recette du 03/12/2026, réponse du donneur d'ordre : « tout est ok sur les tests ».

Remarque du donneur d'ordre, de conception, sans KO :

> J'ai une remarque d'ordre plus conceptuel. Les requêtes backend à chaque recherche ne me plaise pas. je suppose qu'on aurait dû partir sur une séparation front - back pour qu'une fois que les données sont en front on peut les manipuler depuis là
