# Recette métier — Saisir les objectifs de cours

Ce guide vous permet de vérifier vous-même, dans l'application, la nouvelle page « Objectifs de cours ». Chaque scénario se déroule sur vos vraies données. Aucun ne modifie vos opérations ni vos imports. Seul le scénario 10 efface les objectifs d'une ligne : lisez son avertissement avant de commencer.

## Préparer

1. **Base de données** : rien à faire, elle est déjà à jour pour ce changement (vérifié le 08/12/2026, aucune mise à jour en attente).
2. **Sauvegarde (facultatif, conseillé avant le scénario 10)** : dans un terminal, à la racine du projet :
   ```
   & "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -U app -Fc -f sauvegarde-avant-recette.dump app
   ```
3. **Lancer l'application** : dans un terminal, à la racine du projet :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 dans votre navigateur.
4. **Actualiser les cours** : sur la page « Lignes », cliquez sur « Actualiser les cours » pour que chaque ligne ait un cours récent.
5. **Fichiers à importer** : aucun. La recette se fait sur vos données actuelles.
6. Gardez une calculatrice sous la main pour les scénarios 6 et 9.

À noter : la page démarre sans aucun objectif. Les objectifs que vous saisissez pendant la recette restent enregistrés, sauf ceux de la ligne choisie au scénario 10. Vous pouvez les garder comme vos vrais objectifs.

## Scénarios

### 1. Accéder à la page

1. Depuis la page « Portefeuille actuel », cliquez sur « Objectifs de cours » dans le menu.
2. Regardez le menu, le titre de l'onglet du navigateur et la ligne sous le titre de la page.
3. Optionnel : rétrécissez la fenêtre au maximum, ou ouvrez la page sur votre téléphone.

**Résultat attendu**
- Le menu affiche dans cet ordre : « Lignes », « Portefeuille actuel », « Objectifs de cours », « Imports ». « Objectifs de cours » est signalé comme page en cours (RG-65, CA « Ouvrir les objectifs de cours »).
- L'onglet du navigateur s'intitule « Objectifs de cours » (RG-141).
- Sous le titre : « Derniers cours : <date> » (RG-143, RG-63).
- Les objectifs se saisissent directement dans le tableau, sans fenêtre qui s'ouvre (RG-41, CA « Objectifs de cours saisis dans le tableau »).
- Sur un écran étroit, la page ne défile pas de côté. Le tableau défile dans son cadre et toutes ses colonnes restent accessibles, ainsi que les quatre liens du menu (RG-141, RG-65).

### 2. Colonnes, ordre des lignes et cours

1. Comparez la liste des lignes du tableau à celle de la page « Portefeuille actuel ».
2. Lisez les en-têtes de colonnes et l'ordre des lignes.
3. Repérez une action cotée hors zone euro (par exemple en dollars) et une action cotée en euros.

**Résultat attendu**
- Les mêmes lignes que sur « Portefeuille actuel » : toutes les lignes détenues, aucune ligne soldée (RG-141, CA « Deux lignes détenues et une ligne soldée »).
- Les colonnes, dans cet ordre : « Instrument », « Valeur actuelle », « Cours », « N/A », « Objectif bas », « Objectif central », « Objectif haut », « Écart à l'objectif central », « Fourchette ». Sous le nom, « <code ISIN> · <symbole> », ou le code ISIN seul s'il n'y a pas de symbole (RG-141).
- Les lignes sont classées de la plus grosse valeur actuelle à la plus petite. Les lignes sans valeur actuelle (« — ») viennent à la fin (RG-142, CA « Ligne sans valeur actuelle »).
- La valeur actuelle est en euros. Le cours est dans la devise de cotation, avec 2 décimales : « 700,00 € » pour une action en euros, « 180,00 USD » pour une action en dollars, sans conversion (RG-143, CA « Action cotée en dollars »). Une action de Londres a son cours en livres (« GBP »).
- Une ligne dont le cours est plus ancien que les autres porte « Cours du <date> » sous son cours (RG-143).

### 3. Saisir, modifier, effacer des objectifs et les retrouver

1. Sur une ligne A, saisissez « 28.3 » (avec un point) en objectif central.
2. Sur une ligne B, saisissez « 10,80 » en objectif bas et « 46 » en objectif haut, sans objectif central.
3. Sur une ligne C, saisissez « 1 234,5 » (avec une espace) en objectif haut seulement.
4. Cliquez sur « Enregistrer ».
5. Rechargez la page (touche F5), puis allez sur « Lignes » et revenez sur « Objectifs de cours ».
6. Videz l'objectif haut de la ligne C et cliquez sur « Enregistrer ».
7. Sur la ligne A, remplacez l'objectif central par « 30 », puis quittez la page par le menu sans enregistrer, et revenez.

**Résultat attendu**
- Après l'étape 4 : le message « Objectifs enregistrés. » s'affiche (RG-146, CA « Deux lignes saisies »).
- La ligne A affiche « 28,3 » (point accepté, affiché avec une virgule, RG-144, CA « Objectif décimal »). La ligne B affiche « 10,8 » et « 46 », sans zéro inutile. La ligne C affiche « 1 234,5 ». Les saisies partielles sont acceptées (RG-144).
- Après l'étape 5 : tout est toujours là (conservation après rechargement et changement de page).
- Après l'étape 6 : l'objectif haut de C est effacé ; C n'a plus aucun objectif (RG-144).
- Après l'étape 7 : la ligne A affiche toujours « 28,3 » ; la saisie non enregistrée est perdue, sans avertissement (RG-146).
- L'ordre des lignes n'a pas changé (RG-142).

### 4. Valeurs refusées et « tout ou rien »

1. Sur une ligne A, saisissez des objectifs valides, par exemple « 50 » en central.
2. Sur une ligne B, saisissez « abc » en objectif haut.
3. Sur une ligne C, saisissez « 0 » en objectif bas, et sur une ligne D « 10,12345 » (5 décimales) en objectif central.
4. Cliquez sur « Enregistrer ».
5. Corrigez : videz B, mettez « 10 » en bas pour C, « 10,1234 » (4 décimales) en central pour D, puis enregistrez.
6. Optionnel : essayez aussi « -5 », « 12,34,5 », « 1e3 » et « 10000000 » (refusés), puis « 9999999,9999 » et « 10,12340 » (acceptés, ce dernier affiché « 10,1234 »).

**Résultat attendu**
- Après l'étape 4 : en haut, « Aucun objectif n'a été enregistré : corrigez les valeurs signalées. » (RG-146, CA « Une valeur refusée »).
- Sous chaque champ refusé (B, C et D) : « L'objectif doit être un nombre strictement positif, inférieur à 10 000 000, avec au plus 4 décimales. » (RG-144, CA « Objectif nul »).
- Toutes les saisies restent à l'écran, valeurs refusées comprises, et celles de A aussi (RG-146).
- Rien n'est enregistré, pas même la ligne A : rechargez la page pour le constater, puis refaites la saisie de A (RG-146).
- Les chiffres clés, écarts et fourchettes n'ont pas bougé pendant le refus (RG-152).
- Après l'étape 5 : « Objectifs enregistrés. », D affiche « 10,1234 ».

### 5. Ordre bas, central, haut

1. Sur une ligne, saisissez « 30 » en bas et « 28,3 » en central, puis enregistrez.
2. Remplacez par bas « 40 », central vide, haut « 20 », puis enregistrez.
3. Saisissez « abc » en bas et « 10 » en central, haut « 5 », puis enregistrez.
4. Saisissez « 25 » dans les trois champs, puis enregistrez.

**Résultat attendu**
- Étapes 1 et 2 : sur la ligne, « Les objectifs doivent aller du plus bas au plus haut : bas, central, haut. », et rien n'est enregistré (RG-145, CA « Objectif bas au-dessus du central »). Un champ vide n'est pas comparé, mais bas et haut le sont entre eux.
- Étape 3 : seule l'erreur de format s'affiche sous « Objectif bas », pas celle d'ordre (RG-145).
- Étape 4 : accepté, des objectifs égaux sont permis (RG-145).

### 6. Écart à l'objectif central (à comparer à la maquette)

1. Choisissez une ligne en euros et notez son cours, par exemple 100,00 €.
2. Saisissez un objectif central égal au cours × 1,486 (148,6 pour un cours de 100), et enregistrez.
3. Sur une autre ligne, saisissez un objectif central inférieur au cours, et enregistrez.
4. Sur une troisième ligne, saisissez un objectif central exactement égal au cours affiché, et enregistrez.
5. Sur une ligne cotée en dollars, saisissez un objectif central en dollars, et enregistrez.

**Résultat attendu**
- Écart = objectif central ÷ cours − 1, en pourcentage à 2 décimales (RG-148). Étape 2 : « +48,60 % » pour un cours de 100, en vert, avec le « + », comme sur la maquette (« +48,63 % » pour 28,3 et un cours de 19,04, CA « Cours sous l'objectif central »).
- Étape 3 : écart négatif, en rouge, avec le signe « - » (par exemple « -43,40 % » pour un cours de 50 et un central de 28,3).
- Étape 4 : « 0,00 % », sans signe ni couleur.
- Étape 5 : l'écart compare l'objectif au cours en dollars, sans conversion en euros (RG-143, RG-148). Vérifiez-le à la calculatrice.
- Une ligne sans objectif central, ou sans cours, affiche « — » sans couleur.

### 7. Fourchette (à comparer à la maquette), dont cours hors fourchette

Ouvrez la maquette `openspec/changes/saisir-objectifs-cours/maquette-fourchette.png` à côté.

1. Reprenez la ligne du scénario 6 (cours 100 € dans l'exemple). Saisissez bas = cours × 0,567 (56,7), central = cours × 1,486 (148,6), haut = cours × 2,458 (245,8), et enregistrez. Ce sont les proportions de la maquette.
2. Sur une autre ligne, saisissez bas et haut tous deux **en dessous** du cours (par exemple 50 % et 80 % du cours), central entre les deux, et enregistrez.
3. Sur une autre, bas et haut tous deux **au-dessus** du cours (par exemple 120 % et 150 %), et enregistrez.
4. Sur une autre, bas et haut sans central, et enregistrez.
5. Sur une autre, seulement bas et central (pas de haut), puis bas = haut, et enregistrez.
6. Optionnel : passez l'ordinateur en thème clair puis sombre.

**Résultat attendu**
- Étape 1 : rendu semblable à la maquette : une barre de l'objectif bas à l'objectif haut, un trait pour le central vers 49 % de la longueur, un point plein pour le cours vers 23 % (RG-149, CA « Fourchette de la maquette »).
- Étape 2 : le cours est au-dessus du haut : point **évidé** à l'extrémité **droite** (RG-149, CA « Cours au-dessus de l'objectif haut »).
- Étape 3 : le cours est sous le bas : point évidé à l'extrémité **gauche** (RG-149).
- Étape 4 : barre et point, sans trait (RG-149).
- Étape 5 : case « Fourchette » vide, pas de barre (RG-149).
- Étape 6 : barre, trait et point restent bien visibles et distincts dans les deux thèmes (RG-149).

### 8. Ligne non applicable (« N/A »)

1. Choisissez une ligne qui a un objectif central, par exemple 200. Notez les deux chiffres clés.
2. Cochez sa case « N/A ».
3. Cliquez sur « Enregistrer ».
4. Décochez « N/A » et enregistrez.
5. Cochez « N/A » sur une ligne sans objectif, enregistrez, puis décochez et enregistrez.

**Résultat attendu**
- Étape 2 : dès le clic, ses trois champs deviennent inactifs (non modifiables), les objectifs restent affichés (RG-147).
- Étape 3 : la ligne est estompée, ses cases « Écart à l'objectif central » et « Fourchette » sont vides. Elle sort des deux chiffres clés : le total de « Lignes avec un objectif central » baisse de 1, et le potentiel moyen pondéré est recalculé sans elle (RG-147, RG-150, RG-151).
- Étape 4 : la ligne retrouve son objectif central de 200, son écart, sa fourchette, et compte de nouveau dans les chiffres clés (RG-147, CA « Ligne cochée puis décochée »).
- Étape 5 : accepté sans erreur (RG-147).
- Si toutes les lignes étaient cochées « N/A », les chiffres clés afficheraient « — » et « 0 sur 0 » (non demandé ici).

### 9. Chiffres clés

1. Regardez le haut de la page.
2. Faites en sorte que seule une ligne X ait un objectif central (videz les autres objectifs centraux ou cochez « N/A »), enregistrez.
3. Donnez un objectif central à une deuxième ligne Y, enregistrez.
4. Modifiez un objectif central sans enregistrer et regardez les chiffres clés.

**Résultat attendu**
- Au-dessus du tableau, dans cet ordre : « Potentiel moyen pondéré », puis « Lignes avec un objectif central » (RG-152, CA « Ouverture de la page »).
- « Lignes avec un objectif central » affiche « <n> sur <total> » : <total> = lignes détenues non cochées « N/A », <n> = celles qui ont un objectif central. Une ligne avec seulement bas et haut compte dans le total, pas dans <n> (RG-151, CA « Une ligne non applicable »).
- Étape 2 : le potentiel moyen pondéré est égal à l'écart de X (RG-150).
- Étape 3 : potentiel = (valeur actuelle de X × écart de X + valeur actuelle de Y × écart de Y) ÷ (valeur actuelle de X + valeur actuelle de Y). Exemple : 1 400,00 € à +10,00 % et 600,00 € à -20,00 % donnent « +1,00 % » (RG-150, CA « Deux lignes retenues »). Vert si positif, rouge si négatif. Une ligne sans cours ou sans valeur actuelle n'y entre pas.
- Étape 4 : les chiffres clés ne bougent pas tant que vous n'avez pas enregistré (RG-152).

### 10. Objectifs effacés quand une ligne n'est plus détenue

**Avertissement** : ce scénario efface **définitivement** les objectifs et la coche « N/A » de la ligne choisie. Rien d'autre n'est modifié : l'exclusion puis la réintégration ne changent qu'une seule marque sur l'opération (« exclue » puis « non exclue »), vos opérations, imports, ratios et calculs reviennent exactement à leur état de départ. Les objectifs des autres lignes ne sont pas touchés.

Choisissez une **petite ligne détenue qui n'a qu'un seul achat** (ou un seul transfert entrant) dans ses opérations importées, et dont les objectifs ne vous importent pas : vous saisirez des objectifs fictifs.

1. Sur « Objectifs de cours », saisissez pour cette ligne un objectif central (par exemple 200), cochez « N/A », et enregistrez.
2. Allez sur « Lignes », ouvrez cette ligne, et dans « Opérations importées », cliquez sur « Exclure » pour son achat.
3. Sans ouvrir la page des objectifs, cliquez sur « Réintégrer » pour ce même achat.
4. Allez sur « Objectifs de cours ».
5. Vérifiez sur « Lignes » que les chiffres de cette ligne sont revenus à ce qu'ils étaient avant l'étape 2.
6. Optionnel : sur une ligne qui a **plusieurs** achats, saisissez un objectif, excluez **un** seul achat, puis réintégrez-le.

**Résultat attendu**
- Étape 2 : « Opération exclue du calcul. », la ligne passe « Soldée » (RG-93, RG-10).
- Étape 3 : « Opération réintégrée dans le calcul. », la ligne est de nouveau détenue (RG-94).
- Étape 4 : la ligne figure dans le tableau **sans aucun objectif**, case « N/A » décochée : l'exclusion les a effacés, même sans ouvrir la page, et la réintégration ne les a pas restaurés (RG-153, CA « Achat exclu puis réintégré »). Aucun message n'a signalé cet effacement. Les objectifs des autres lignes sont intacts.
- Étape 5 : performance, quantités et valeur actuelle identiques à avant.
- Étape 6 : la ligne reste détenue pendant l'exclusion, ses objectifs sont **conservés** (RG-153).

La même règle s'applique quand la ligne est soldée par un import, une suppression d'import ou un ratio de division. Ces cas ne sont pas à tester ici, ils pourraient toucher vos vraies données. Les tests automatiques les couvrent tous (vente totale importée, suppression d'import puis réimport, ratio, rachat après vente, etc.).

### 11. Non-régression rapide

1. **Lignes** : la liste s'affiche comme avant ; ouvrez le panneau d'une ligne, puis fermez-le ; cliquez sur « Actualiser les cours ».
2. **Imports** : la liste des imports s'affiche ; ouvrez le panneau d'un import, puis fermez-le ; ouvrez la boîte de dialogue « Importer » puis « Annuler » ; ouvrez la confirmation de suppression d'un import puis « Annuler ».
3. **Portefeuille actuel** : le camembert et la répartition s'affichent ; cliquez sur « Masquer » pour une ligne, puis revenez sur « Objectifs de cours » ; enfin, cliquez sur « Afficher » pour la remettre.

**Résultat attendu**
- Pages, chiffres et panneaux inchangés. Le menu a son nouveau lien et signale la bonne page (RG-65).
- Import, suppression d'import et saisie d'un ratio s'ouvrent toujours dans une boîte de dialogue (RG-41, CA « Même présentation partout »).
- La ligne masquée sur « Portefeuille actuel » reste présente normalement sur « Objectifs de cours », avec ses objectifs (RG-141, RG-153).

## Choix par défaut

Choix faits par l'analyste et validés avec la proposition. Vous pouvez encore en refuser un :

- RG-65 : lien « Objectifs de cours » entre « Portefeuille actuel » et « Imports ».
- RG-141 : colonne « Valeur actuelle » (vocabulaire de l'application) ; « objectif moyen » nommé « objectif central » partout.
- RG-142 : tri par valeur actuelle décroissante, lignes sans valeur à la fin, puis par nom et code ISIN ; ni tri par colonne ni recherche.
- RG-143 : cours avec 2 décimales et sa devise ; objectifs sans unité, dans la devise du cours voisin.
- RG-143 : date des cours sous le titre et « Cours du <date> » repris de la liste des lignes.
- RG-144 : objectifs facultatifs, saisie partielle acceptée ; strictement positifs, 4 décimales au plus, moins de 10 000 000 ; virgule ou point.
- RG-144 : objectif affiché sans zéro inutile (« 10,8 »), comme la maquette.
- RG-144 : les zéros finaux ne comptent pas dans les 4 décimales (« 10,12340 » accepté).
- RG-143, RG-144 : action cotée à Londres : objectifs en livres, sans conversion des pence.
- RG-148, RG-150 : arrondi de la moitié en s'éloignant de zéro, comme les autres pourcentages.
- RG-145 : ordre bas ≤ central ≤ haut imposé, égalités acceptées.
- RG-146 : saisie dans le tableau, un seul bouton « Enregistrer », tout ou rien en cas d'erreur.
- RG-146 : écart, fourchette et chiffres clés mis à jour à l'enregistrement seulement ; pas d'avertissement en quittant la page sans enregistrer.
- RG-147 : ligne « N/A » estompée, champs inactifs, écart et fourchette vides.
- RG-148 : écart à 2 décimales, « + » si positif, vert ou rouge.
- RG-149 : fourchette dessinée seulement avec un bas et un haut différents ; cours hors fourchette en point évidé à l'extrémité la plus proche.
- RG-151 : format « <n> sur <total> » ; « 0 sur 0 » si toutes les lignes sont « N/A ».
- RG-152 : chiffres clés au-dessus du tableau, « Potentiel moyen pondéré » en premier.
- RG-153 : la coche « N/A » est effacée avec les objectifs quand la ligne n'est plus détenue.
- RG-153 : la ligne est jugée détenue ou non à la fin de chaque action (un fichier importé en entier, une exclusion…), pas opération par opération.
- RG-146 : saisies d'une ligne devenue non détenue pendant la saisie ignorées sans message.
- RG-154 : messages de page vide repris du portefeuille actuel.

Ajoutés depuis la validation : aucun. Une précision a été apportée sans nouveau choix : quand une ligne a à la fois une valeur mal écrite et des objectifs dans le désordre, seule l'erreur d'écriture s'affiche (scénario 5, étape 3).

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Accéder à la page | OK | |
| 2. Colonnes, ordre des lignes et cours | OK | |
| 3. Saisir, modifier, effacer et retrouver | OK | |
| 4. Valeurs refusées et « tout ou rien » | OK | |
| 5. Ordre bas, central, haut | OK | |
| 6. Écart à l'objectif central | OK | |
| 7. Fourchette | OK | |
| 8. Ligne non applicable (« N/A ») | OK | |
| 9. Chiffres clés | OK | |
| 10. Objectifs effacés quand une ligne n'est plus détenue | OK | |
| 11. Non-régression rapide | OK | |
| Choix par défaut | OK | |

**Verdict du donneur d'ordre (08/12/2026)** : « ok pour moi, tu peux merger ». Une évolution de la fourchette et du chiffre « Lignes avec un objectif central » est demandée à part (nouveau changement).
