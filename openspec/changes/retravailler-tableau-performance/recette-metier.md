# Recette métier : retravailler le tableau des lignes

## À lire avant de commencer

Le tableau de la page « Lignes » change :

- il a neuf colonnes : « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée », « Écart avec le CW8 » ;
- un clic n'importe où sur une ligne ouvre son panneau ;
- le tableau n'a plus aucun trait vertical ;
- le total perçu quitte le tableau et devient une tuile du panneau.

Aucun calcul ne change : les nouvelles colonnes reprennent les chiffres que le panneau affiche déjà.

La recette se fait sur **vos données réelles**. Les scénarios parlent d'« une ligne détenue », d'« une ligne soldée », d'« une ligne qui a eu deux périodes de détention » : choisissez-les dans votre liste. Le seul geste qui modifie un calcul est l'exclusion du scénario 12, que **vous réintégrez à la fin** (le scénario le rappelle).

Les textes entre « » doivent apparaître tels quels. Les références (RG-nn, CA-nn) servent au suivi, vous pouvez les ignorer.

## Préparer

1. À la racine du projet, dans un terminal :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

   Aucune mise à jour de la base n'est nécessaire. Laissez le terminal ouvert.
2. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5` pour charger la nouvelle présentation.
3. Si vos cours datent, cliquez sur « Actualiser les cours » (Internet nécessaire).
4. Aucun fichier à importer.

## Scénarios

### 1. Les neuf colonnes et la sous-ligne de l'instrument

1. Regardez les en-têtes du tableau, puis quelques lignes.
2. Trouvez une ligne qui a un symbole boursier et, si vous en avez, une ligne sans symbole.

**Attendu**
- Les en-têtes sont, de gauche à droite : « Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée », « Écart avec le CW8 ». Les colonnes « Quantité détenue » et « Total perçu » ont disparu (RG-08, CA « Colonnes d'une ligne »).
- Sous le nom de l'instrument, en gras, une sous-ligne plus petite et grisée : « <code ISIN> · <symbole> », par exemple « FR0000120578 · SAN:xpar ». Sans symbole : le code ISIN seul, sans « · ». Le statut n'y figure plus (RG-08).
- « Instrument » et « Statut » sont alignées à gauche, les sept autres colonnes à droite. La performance annualisée est en italique.
- Une ligne soldée a une case « Valeur actuelle » vide, comme avant (RG-11).
- Les six chiffres clés au-dessus du tableau sont inchangés.

### 2. Colonne « Statut »

1. Regardez la colonne « Statut » d'une ligne détenue, puis d'une ligne soldée.
2. Si vous en avez une, regardez une ligne détenue d'une seule action, ou une ligne dont une division d'actions attend son ratio.

**Attendu**
- Ligne détenue : une pastille bleue « <quantité> actions », par exemple « 9 000 actions ». En dessous de 2 actions, « action » au singulier (« 1 action », « 1,5 action ») (RG-109, CA « Ligne détenue »).
- Ligne soldée : une pastille grise « Soldée », sans quantité (RG-109, CA « Ligne soldée »).
- Division d'actions sans ratio : la pastille est suivie de « (division à renseigner) » (RG-109).
- Les pastilles sont lisibles (RG-68).

### 3. Colonne « Durée de détention »

1. Prenez une ligne qui a été vendue en totalité puis rachetée (deux périodes de détention). Notez sa durée dans la liste.
2. Ouvrez son panneau et lisez le titre « Périodes de détention (<durée> au total) ».
3. Faites de même avec une ligne achetée une seule fois et jamais vendue.

**Attendu**
- Ligne à deux périodes : la durée totale (par exemple « 3 ans et 8 mois »), avec en dessous, en petit et grisé, « 2 périodes » (RG-111, CA « Deux périodes »).
- Ligne à une seule période : la durée seule, sans nombre de périodes (RG-111, CA « Une seule période »).
- Dans les deux cas, la durée est **identique** à celle du titre du panneau (RG-111).
- Une ligne sans aucune période (par exemple, seulement des dividendes) a une case vide. Une ligne avec une division sans ratio affiche « — » (RG-111).
- Demain, la durée d'une ligne détenue aura avancé d'un jour.

### 4. « Rendement total » et « Écart avec le CW8 »

1. Prenez une ligne détenue valorisée. Notez son rendement total et son écart avec le CW8 dans la liste.
2. Ouvrez son panneau : comparez avec la tuile « Rendement total » et avec « Écart : … pts » sous la tuile « CW8 à flux identiques ».
3. Faites de même avec une ligne soldée.
4. Si vous en avez une, regardez une ligne dont la performance annualisée est « — ».

**Attendu**
- « Rendement total » : un pourcentage à 2 décimales, vert si positif, rouge si négatif, **sans** la mention « Total investi : … ». C'est la même valeur que dans le panneau (RG-85, CA « Ligne en gain »).
- « Écart avec le CW8 » : par exemple « +30,3 pts » en vert ou « -106,0 pts » en rouge. Un écart nul s'affiche « 0,0 pts », sans couleur. C'est la même valeur que dans le panneau (RG-112, CA « Ligne plus performante que le CW8 »).
- La ligne soldée a aussi un écart calculé (RG-112).
- Quand la comparaison n'est pas possible (performance « — », ligne jamais valorisée, cours du CW8 manquant), la case affiche « — », sans couleur et sans la mention « Cours du CW8 inconnu au … » (RG-112, CA « Ligne détenue jamais valorisée »).

### 5. Tri par les nouvelles colonnes, et recherche

1. Cliquez sur l'en-tête « Statut », puis cliquez dessus une seconde fois.
2. Faites de même avec « Rendement total », « Durée de détention » et « Écart avec le CW8 ».
3. Tapez dans « Rechercher une ligne » une partie d'un nom, puis triez par « Écart avec le CW8 ».
4. Si vous avez un favori ou une adresse enregistrée triée par « Quantité détenue » ou « Total perçu », ouvrez-le.

**Attendu**
- Premier clic sur « Statut » : les lignes détenues de la plus grande quantité à la plus petite, puis les lignes soldées. Second clic : l'ordre inverse, avec les soldées en tête. Une flèche ▼ puis ▲ suit « Statut » (RG-110, CA « Premier clic sur « Statut » »).
- « Rendement total », « Durée de détention », « Écart avec le CW8 » : premier clic du plus grand au plus petit, second clic l'inverse.
- Les cases « — » restent en fin de liste dans les deux sens. Pour la durée, les « — » passent avant les cases vides (RG-70, RG-111, RG-112).
- Pour la durée, « 12 jours » vient avant « 1 mois » en ordre croissant (RG-111).
- La recherche filtre toujours par nom ou code ISIN, et le tri s'applique aux lignes trouvées (RG-73).
- Un ancien favori trié par une colonne disparue affiche l'ordre par défaut, sans message (RG-77).
- Avant tout tri, aucune flèche ne s'affiche sur « Statut » (RG-26).

### 6. Plus de traits verticaux, en fenêtre étroite et dans les deux thèmes

1. Regardez le tableau en plein écran.
2. Rétrécissez la fenêtre de Chrome au plus étroit, ou passez en vue téléphone (`F12`, puis l'icône téléphone, largeur 360). Faites défiler le tableau vers la droite jusqu'à « Écart avec le CW8 ».
3. Dans « Thème » en haut à droite, choisissez « Clair », puis « Sombre », et refaites les étapes 1 et 2.

**Attendu**
- Aucun trait vertical dans le tableau, en particulier entre « Instrument » et les autres colonnes. Seuls des traits horizontaux séparent les lignes, visibles dans les deux thèmes (RG-114).
- En fenêtre étroite, le nom de chaque instrument reste visible à gauche pendant le défilement. Les cases qui passent dessous sont masquées, sans trait vertical (RG-114, CA « Liste des lignes sur téléphone » ; RG-67).
- Les en-têtes longs peuvent passer sur deux lignes, les chiffres ne sont jamais coupés.

### 7. Un clic n'importe où sur la ligne ouvre son panneau

1. Tapez « sanofi » (ou une partie du nom d'une de vos lignes) dans la recherche.
2. Survolez la ligne, puis cliquez sur son gain.
3. Fermez le panneau avec « Fermer ».
4. Recommencez en cliquant sur la pastille, puis sur la sous-ligne grise sous le nom, puis sur un espace vide d'une case.
5. Ouvrez une ligne par un clic sur un chiffre, puis utilisez le bouton « Précédent » de Chrome.
6. Cliquez sur un en-tête de colonne.

**Attendu**
- Au survol, toute la ligne est mise en évidence et le pointeur prend la forme d'une main (RG-113).
- Le clic ouvre le panneau de cette ligne par-dessus la liste, qui reste filtrée derrière lui, exactement comme un clic sur le nom (RG-113, CA « Clic sur un chiffre »).
- À la fermeture, le nom de l'instrument de la ligne porte le cadre de sélection du clavier (RG-80).
- « Précédent » ferme le panneau et laisse la liste telle qu'elle était (RG-81).
- Un clic sur un en-tête trie la liste, sans ouvrir de panneau (RG-113).

### 8. Sélectionner du texte dans une ligne

1. Dans une ligne, sélectionnez le code ISIN **en glissant** la souris dessus, bouton enfoncé, puis copiez-le (`Ctrl+C`).
2. Puis **double-cliquez** sur le code ISIN d'une autre ligne pour le sélectionner.

**Attendu**
- Étape 1 : le code est sélectionné et copié, aucun panneau ne s'ouvre (RG-113).
- Étape 2 : **point à constater et à commenter**. Le premier clic du double-clic ouvre le panneau avant que le texte soit sélectionné. Dites dans « Résultats » si cela vous gêne : le glisser reste le moyen de copier un code. Éviter l'ouverture au double-clic retarderait chaque ouverture par un clic.

### 9. Ouvrir une ligne dans un nouvel onglet

1. Triez la liste par « Gain ».
2. Maintenez `Ctrl` et cliquez sur un chiffre d'une ligne (pas sur le nom).
3. Cliquez avec le bouton du milieu (molette) sur un chiffre d'une autre ligne.
4. Pour comparer, faites `Ctrl` + clic sur le **nom** d'une ligne.

**Attendu**
- Aux étapes 2 et 3, un nouvel onglet s'ouvre sur le panneau de la ligne, avec le tri par « Gain ». Dans l'onglet d'origine, la liste reste telle quelle, sans panneau ouvert (RG-113).
- Aucun défilement automatique ne se déclenche au clic du milieu.
- Notez toute différence avec l'étape 4, par exemple un onglet qui passe au premier plan au lieu de rester en arrière.

### 10. Au clavier

1. Cliquez dans le champ de recherche, puis appuyez plusieurs fois sur `Tab`.
2. Quand le nom d'une ligne est sélectionné, appuyez sur `Entrée`.
3. Fermez le panneau avec `Échap`.

**Attendu**
- Après les en-têtes de colonnes, `Tab` passe d'un nom d'instrument au suivant : **un seul arrêt par ligne**. Ni la ligne elle-même, ni la pastille, ni les chiffres ne sont atteints (RG-113).
- `Entrée` ouvre le panneau. À la fermeture, le nom de la ligne porte de nouveau le cadre de sélection (RG-113, CA « Ouverture au clavier »).

### 11. Tuile « Total perçu » dans le panneau

1. Ouvrez le panneau d'une ligne détenue qui a reçu des dividendes.
2. Ouvrez le panneau d'une ligne soldée.
3. Si vous en avez une, ouvrez une ligne détenue sans aucune vente ni dividende.
4. Additionnez de tête les « Total perçu » de quelques lignes : leur somme sur toutes les lignes doit faire le chiffre clé « Total perçu » au-dessus de la liste.

**Attendu**
- Ligne détenue : sept tuiles, dans l'ordre « Performance annualisée », « CW8 à flux identiques », « Rendement total », « Gain », « Capital max engagé », « Total perçu », « Dernier cours ». « Dernier cours » est seule sur la troisième rangée en grand écran (RG-83, CA « Ligne détenue »).
- Ligne soldée : six tuiles, « Total perçu » en dernier, avec la somme de ses ventes et dividendes (RG-83, CA « Ligne soldée »).
- « Total perçu » est en euros avec 2 décimales, sans signe ni couleur, sans sous-ligne. Il vaut « 0,00 € » sans vente ni dividende, et reste affiché même quand le gain est « — » (RG-83).
- Le « Gain » du panneau est identique à celui de la liste.

### 12. Opération exclue

1. Ouvrez le panneau d'une ligne qui a reçu un dividende. Notez sa tuile « Total perçu ».
2. Dans « Opérations importées », cliquez sur « Exclure » à la ligne du dividende.
3. Fermez le panneau et regardez la ligne dans la liste.
4. Rouvrez le panneau et cliquez sur « Réintégrer » pour ce même dividende. **Ne sautez pas cette étape.**

**Attendu**
- Après l'exclusion, le panneau affiche « Opération exclue du calcul. », et sa tuile « Total perçu » a baissé du montant du dividende (RG-93, CA « Exclure un dividende »).
- Dans la liste, la sous-ligne grise devient « <code ISIN> · <symbole> · 1 opération exclue », sans le statut (RG-97, CA « Une opération exclue »).
- La pastille, la durée, le rendement total et l'écart avec le CW8 de la ligne sont recalculés sans le dividende (RG-95).
- Après la réintégration : « Opération réintégrée dans le calcul. », la tuile « Total perçu » retrouve sa valeur de départ et la mention « 1 opération exclue » disparaît (RG-94, CA « Réintégrer un dividende »).

## Choix par défaut

Ces choix ont été faits par l'analyste et validés avec la proposition. Aucun n'a été ajouté depuis. Vous pouvez encore en refuser un : dites-le dans la dernière ligne de « Résultats ».

- Libellés des specs plutôt que ceux de la maquette : « Total investi », « Gain », « Performance annualisée », « Durée de détention », « Écart avec le CW8 ».
- Ordre des colonnes de la maquette ; chiffres alignés à droite, « Statut » à gauche ; en-têtes sur deux lignes si besoin.
- « Soldée » au lieu de « Clôturée », et « actions » au lieu de « titres ».
- Pastille bleue pour une ligne détenue, grise pour une ligne soldée, lisible dans les deux thèmes.
- Tri par « Statut » sur la quantité détenue, une ligne soldée comptant pour 0 : le premier clic met les lignes détenues en tête.
- Pas de flèche sur « Statut » tant qu'on ne trie pas par cette colonne.
- Valeur actuelle d'une ligne soldée : case vide, et non « — » comme sur la maquette.
- Durée de détention : case vide sans période, « — » pour une division sans ratio.
- « <n> périodes » en petit et grisé, seulement à partir de 2 périodes.
- Écart non calculable : « — » seul dans la liste ; le détail reste dans le panneau et dans le chiffre clé du portefeuille.
- Tuiles du panneau : trois colonnes en grand écran, deux sur tablette, une sur téléphone ; « Dernier cours » seule sur la troisième rangée.
- « Total perçu » sans sous-ligne dans le panneau.
- Performance annualisée en italique ; nom de l'instrument en gras ; sous-ligne plus petite et grisée.
- Au survol, toute la ligne est mise en évidence et le pointeur indique un lien.
- Recherche inchangée : par nom ou code ISIN, pas par symbole.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Les neuf colonnes et la sous-ligne de l'instrument | OK | |
| 2. Colonne « Statut » | OK | |
| 3. Colonne « Durée de détention » | OK | |
| 4. « Rendement total » et « Écart avec le CW8 » | OK | |
| 5. Tri par les nouvelles colonnes, et recherche | OK | |
| 6. Plus de traits verticaux, en fenêtre étroite et dans les deux thèmes | OK | |
| 7. Un clic n'importe où sur la ligne ouvre son panneau | OK | |
| 8. Sélectionner du texte dans une ligne (glisser, double-clic) | OK | |
| 9. Ouvrir une ligne dans un nouvel onglet | OK | |
| 10. Au clavier | OK | |
| 11. Tuile « Total perçu » dans le panneau | OK | |
| 12. Opération exclue | OK | |
| Choix par défaut | OK | |

Recette acceptée le 07/12/2026 par le donneur d'ordre : « Tout est OK ».
