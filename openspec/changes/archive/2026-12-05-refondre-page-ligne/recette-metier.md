# Recette métier — Refondre la page d'une ligne (lot 1)

## À lire avant de commencer

La page d'une ligne s'ouvre maintenant dans un **panneau** par-dessus la liste des lignes. Ce lot est en lecture seule : l'exclusion d'opérations viendra au lot 2, la comparaison au CW8 dans un autre besoin.

Deux façons de faire la recette :

- **Avec vos données réelles** (conseillé) : les scénarios désignent « une ligne soldée », « une ligne détenue »… Choisissez-les dans votre liste. Les chiffres se vérifient à la main avec la méthode du scénario 5, à partir de ce que le panneau affiche.
- **Avec les fichiers fictifs de `.exemple/`**, seulement sur une base qui ne contient pas vos vraies données. Ils portent les mêmes codes ISIN que de vraies actions (Sanofi, Air Liquide, NVIDIA, LVMH) et se mêleraient à vos lignes. Les valeurs attendues entre crochets **[fictif : …]** valent pour une base ne contenant que ces deux fichiers, et pour des durées calculées le 05/12/2026 (elles augmentent ensuite avec la date du jour).

Seuls deux gestes modifient des données :
- le scénario 9, qui enregistre un ratio de division : sur vos données, ressaisissez le ratio déjà présent ;
- « Actualiser les cours », facultatif, qui met à jour les cours depuis Internet.

Tout le reste ne fait que consulter.

## Préparer

1. À la racine du projet, dans un terminal :

   ```bash
   php bin/console doctrine:migrations:migrate -n
   php -S 127.0.0.1:8000 -t public
   ```

   Laissez le terminal ouvert (aucun changement de base n'est prévu par ce lot : la première commande ne fait rien si tout est à jour).
2. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`.
3. Facultatif, données fictives (base sans vos vraies données) : « Importer », choisissez ensemble `.exemple/Trades_00000000_2021-01-01_2026-11-01.xlsx` et `.exemple/CorporateActions_00000000_2021-01-01_2026-11-01.xlsx`, puis « Importer ». Ensuite « Actualiser les cours » (Internet) pour avoir des valeurs actuelles.

## Scénarios

Les textes entre « » doivent apparaître mot pour mot.

### 1. Ouvrir le panneau sans perdre la liste

1. Dans la liste, triez par « Gain » (un clic sur l'en-tête), tapez quelques lettres dans « Rechercher une ligne » pour ne garder que quelques lignes, et faites défiler la page si elle est longue.
2. Cliquez sur le nom d'une ligne soldée [fictif : « Sanofi »].

**Attendu**
- Le panneau s'ouvre à droite, sur toute la hauteur ; la liste reste visible derrière, estompée, toujours triée, filtrée et à la même position (RG-79).
- Rien n'est cliquable ni ne défile dans la liste tant que le panneau est ouvert ; la molette fait défiler le panneau seul (RG-79).
- L'adresse du navigateur est celle de la ligne (`/ligne/…`) et garde le tri et la recherche (RG-81).
- En tête : le nom de l'instrument, puis « <code ISIN> · <symbole> », puis « <statut> · Quantité détenue : <quantité> », et le bouton « × » [fictif : « Sanofi », « FR0000120578 · SAN:xpar », « Soldée · Quantité détenue : 0 »] (RG-28).
- Dans le menu, « Lignes » reste signalé (RG-65).

### 2. Fermer le panneau de quatre façons

Ouvrez chaque fois le panneau d'une même ligne détenue, puis fermez-le :
1. par le bouton « × » ;
2. par la touche Échap ;
3. par un clic sur la liste estompée, à gauche du panneau ;
4. par le bouton « Précédent » du navigateur.

**Attendu**
- Les quatre façons donnent le même résultat : le panneau disparaît, la liste est là avec son tri, sa recherche et sa position, et l'adresse est de nouveau celle de la liste (RG-80).
- Au clavier, la sélection (le contour) est sur le nom de la ligne qu'on vient de fermer (RG-80).
- Après une fermeture, « Précédent » ramène à la page d'avant la liste, sans rouvrir le panneau (RG-80).
- Au clavier : sélectionnez un nom avec Tab, appuyez sur Entrée. Le panneau s'ouvre, la sélection est sur « × », et Tab ne fait jamais revenir dans la liste ni dans le menu (RG-79).

### 3. Recharger le panneau, l'ouvrir depuis un favori

1. Après une action qui affiche un message sur la liste (par exemple « Actualiser les cours »), ouvrez le panneau d'une ligne, puis rechargez la page (F5).
2. Appuyez sur Échap.
3. Rouvrez un panneau, copiez son adresse **sans** la partie après « ? », collez-la dans un nouvel onglet, puis cliquez sur « × ».
4. Dans la barre d'adresse, tapez `http://127.0.0.1:8000/ligne/999999`.

**Attendu**
- Étape 1 : la liste se réaffiche avec son tri et sa recherche, le même panneau rouvert par-dessus ; le message de l'action précédente n'est plus affiché (RG-81).
- Étape 2 : le panneau se ferme exactement comme au scénario 2, sélection sur le nom (RG-80).
- Étape 3 : le nouvel onglet affiche la liste dans l'ordre par défaut, sans recherche, avec le panneau ouvert ; « × » laisse la liste, sans rien ajouter dans l'historique de l'onglet (RG-81).
- Étape 4 : la liste, sans panneau, avec « Cette ligne n'existe plus. Consultez la liste des lignes. » (RG-37).

### 4. Chiffres clés d'une ligne détenue

1. Ouvrez le panneau d'une ligne détenue qui a un cours [fictif : « Air Liquide SA »].
2. Comparez avec la même ligne dans la liste.

**Attendu**
- Cinq tuiles dans cet ordre : « Performance annualisée », « Rendement total », « Gain », « Capital max engagé », « Dernier cours » (RG-83).
- « Gain » et « Performance annualisée » sont identiques à ceux de la liste, au centime et au centième près ; « Total investi : <montant> » sous le rendement est le même montant que la colonne « Total investi » de la liste (RG-83, RG-85).
- « moins d'un an », s'il apparaît, est sous la performance annualisée, jamais sous le rendement total (RG-83).
- Rendement total et gain en vert s'ils sont positifs, en rouge s'ils sont négatifs ; « Capital max engagé » sans signe ni couleur (RG-85, RG-84).
- « Dernier cours » : le cours en euros, puis en dessous la date seule pour une action en euros, ou « <cours> <devise> · <date> » pour une action en devise étrangère (ex. « … USD · 01/12/2026 »), sans heure (RG-86).
- [fictif, Air Liquide : « Capital max engagé » 5 729,90 €, « Total investi : 5 729,90 € »].

### 5. Vérifier à la main le rendement total et le capital max engagé

Sur la ligne du scénario 4, puis sur une ligne que vous avez vendue en totalité puis rachetée (si vous en avez une) :

1. **Gain** : additionnez tous les montants de « Flux retenus pour le calcul », valeur actuelle comprise : vous devez retrouver le « Gain » (RG-90).
2. **Rendement total** : Gain ÷ Total investi × 100, arrondi à 2 décimales (RG-85).
3. **Capital max engagé** : pour chaque période de détention, partez de zéro et suivez les flux dans l'ordre : ajoutez chaque achat (sans son signe), retirez chaque vente, ignorez les dividendes. Notez le plus haut total atteint. Le capital max engagé est le plus haut de toutes les périodes (RG-84).

**Attendu**
- Les trois calculs retrouvent les chiffres affichés.
- Une vente partielle fait baisser le total sans le remettre à zéro. Il peut même devenir négatif : l'argent récupéré finance d'abord un rachat (Q4) (RG-84).
- Après une vente totale, le rachat repart de zéro (Q2) (RG-84).
- [fictif, Sanofi soldée : « Gain » +397,30 €, « Rendement total » 16,55 % en vert, « Total investi : 2 400,00 € », « Capital max engagé » 2 400,00 €, quatre tuiles sans « Dernier cours » (RG-83)].
- [fictif, Air Liquide, le 01/06/2022 : un achat et une vente de 1 520,00 € le même jour. L'achat est compté avant la vente, d'où le plus haut 2 705,40 + 1 504,50 + 1 520,00 = 5 729,90 €.]

### 6. Périodes de détention

1. Dans le panneau d'une ligne vendue en totalité puis rachetée (ou, à défaut, d'une ligne soldée puis d'une ligne détenue), lisez « Périodes de détention ».
2. Ouvrez une ligne qui n'a que des dividendes ou des ventes, s'il y en a une.

**Attendu**
- Le titre est « Périodes de détention (<durée totale> au total) ». En dessous, une ligne par période, de la plus ancienne à la plus récente : « <début> → <fin> » à gauche, la durée à droite ; la période en cours se termine par « aujourd'hui » (RG-87).
- Une période commence quand vous détenez au moins une action et s'arrête quand vous n'en détenez plus ; un achat complémentaire ou une vente partielle ne la coupent pas (RG-87).
- Durées : « 12 jours » sous un mois, « 7 mois », « 1 an », « 3 ans et 2 mois » ; la durée totale additionne les jours des périodes avant d'arrondir. Elle peut donc différer d'un mois de la somme des durées affichées (RG-88).
- Ligne sans période : « Aucune période de détention. » (RG-87).
- [fictif : Sanofi « 05/01/2021 → 01/03/2024 », « 3 ans et 2 mois », titre « (3 ans et 2 mois au total) » ; LVMH « 01/06/2026 → aujourd'hui », « 6 mois » ; Air Liquide « 15/03/2021 → aujourd'hui », « 5 ans et 9 mois »].

### 7. Flux retenus et opérations importées

1. Dans le panneau d'Air Liquide [fictif] ou d'une ligne détenue avec dividendes, comparez « Flux retenus pour le calcul » et « Opérations importées ».
2. Ouvrez une ligne soldée.

**Attendu**
- **Flux retenus**, du plus ancien au plus récent : date, « Achat », « Vente », « Transfert entrant » ou « Dividende », montant en euros (RG-90).
  - Un même jour : les achats avant les ventes, les dividendes après.
  - Montants négatifs précédés de « - » en rouge, positifs en vert sans « + », « 0,00 € » sans couleur. Pas de ligne de total.
  - Dernière ligne « Valeur actuelle » datée, pour une ligne détenue ; sans date et « — » si la ligne n'a pas de cours ; absente pour une ligne soldée.
  - Les divisions d'actions n'y figurent pas.
- **Opérations importées** : colonnes « Date », « Opération », « Quantité », « Cours » (dans la devise du fichier, ex. « 135,00 EUR »), « Montant ». Plus de ligne « Valeur actuelle » ; les ventes ont une quantité négative (ex. « -10 ») ; un dividende n'a ni quantité ni cours ; une division a le libellé « Division d'actions (ratio …) » sans quantité, cours ni montant (RG-14, RG-25).
- [fictif, Air Liquide, flux : 15/03/2021 Achat -2 705,40 € ; 10/05/2022 Achat -1 504,50 € ; 18/05/2022 Dividende 58,20 € ; 01/06/2022 Achat -1 520,00 € ; 01/06/2022 Vente 1 520,00 € ; 17/05/2023 Dividende 60,50 € ; 12/09/2023 Vente 2 545,80 € ; puis « Valeur actuelle »].

### 8. Ligne avec une division d'actions sans ratio

À faire avec une ligne dont la division est « (ratio à renseigner) » [fictif : « NVIDIA Corp. »]. Si vous n'en avez pas, passez au scénario 9.

**Attendu**
- En tête : « Détenue · Quantité détenue : 5 (division à renseigner) » [fictif], avec la quantité de votre ligne (RG-28).
- « Performance annualisée », « Rendement total », « Gain » et « Capital max engagé » à « — » ; « Dernier cours » affiché s'il est connu (RG-83, RG-84).
- Sous « Périodes de détention », sans durée totale : « Périodes de détention non calculables : saisissez le ratio de la division d'actions. » (RG-89).
- Flux retenus : dernière ligne « Valeur actuelle » sans date, « — » (RG-90).

### 9. Saisir un ratio depuis le panneau

1. Dans le panneau de la ligne du scénario 8 (ou de toute ligne qui a une division), cliquez sur « Saisir le ratio » ou « Modifier le ratio ».
2. Appuyez sur Échap, puis rouvrez la boîte.
3. Tapez « abc » et cliquez sur « Enregistrer ».
4. Saisissez le bon ratio [fictif : 10 ; sur vos données, le ratio déjà présent] et cliquez sur « Enregistrer ».
5. Fermez le panneau par « × », puis appuyez sur « Précédent ».

**Attendu**
- La boîte « Ratio de la division du <date> » s'ouvre au-dessus du panneau (RG-47).
- Étape 2 : Échap ne ferme que la boîte, le panneau reste ouvert ; un second Échap fermerait le panneau (RG-80).
- Étape 3 : la boîte reste ouverte avec son message d'erreur (RG-47, RG-44).
- Étape 4 : la boîte se ferme ; le panneau, resté ouvert, affiche en haut « Ratio de division enregistré. » et ses chiffres à jour (RG-47) [fictif : quantité 50, chiffres clés calculés, période « 01/02/2023 → aujourd'hui », « 3 ans et 10 mois », « Capital max engagé » 925,30 €, et « Division d'actions (ratio 10) » dans les opérations importées].
- Étape 5 : la liste est à jour (quantité, valeur actuelle, gain, performance), toujours triée et filtrée, sans le message « Ratio de division enregistré. ». « Précédent » mène à la page d'avant la liste, sans rouvrir le panneau (RG-80).

### 10. Sur téléphone

1. Dans Chrome, `F12`, puis l'icône téléphone (ou `Ctrl+Maj+M`), largeur 360. Rechargez.
2. Ouvrez le panneau d'une ligne détenue et faites-le défiler jusqu'en bas.

**Attendu**
- Le panneau occupe toute la largeur, sans défilement de côté de la page ; les chiffres clés sont sur une colonne (RG-79, RG-67).
- En défilant, le nom de l'instrument et « × » restent visibles en haut ; la liste derrière ne bouge pas (RG-79).
- Les tableaux trop larges défilent de côté dans leur cadre, pas la page (RG-67).
- Sur un écran plus large, les chiffres clés passent à deux puis trois colonnes (choix par défaut, RG-83).

### 11. Thèmes clair et sombre

1. Mettez Windows (ou Chrome) en thème sombre, rechargez, ouvrez le panneau d'une ligne en gain, puis d'une ligne en perte.
2. Refaites-le en thème clair.

**Attendu**
- Dans les deux thèmes, tout le texte du panneau se lit sans effort, y compris les montants verts et rouges, les dates et les sous-lignes grises (RG-68).
- La liste estompée derrière le panneau n'a pas à être lisible (RG-79).

## Choix par défaut

Pris par l'analyste ; vous pouvez encore les refuser.

- RG-79 — Le panneau s'ouvre par un clic sur le nom de l'instrument, seul lien de la ligne.
- RG-79 — Panneau à droite, toute la hauteur, toute la largeur sur téléphone ; liste estompée derrière.
- RG-80 — Un clic hors du panneau le ferme.
- RG-80 — « Précédent » du navigateur ferme le panneau.
- RG-81 — Le panneau a sa propre adresse : rechargement et favori le rouvrent.
- RG-83 — Chiffres clés sur trois colonnes (grand écran), deux (tablette), une (téléphone).
- RG-83 — Libellés de la liste conservés : « Performance annualisée », « Gain », « Dernier cours » (et non « Rendement annualisé », « +/- value », « Cours retenu »).
- RG-84 — « Capital max engagé » sans ligne en dessous ; « — » si une division n'a pas de ratio.
- RG-85 — Sous « Rendement total » : « Total investi : <montant> » plutôt que « sur … d'achats cumulés ».
- RG-86 — Sous « Dernier cours » : cours en devise et date, sans heure ni symbole de recherche.
- RG-87 — Périodes de la plus ancienne à la plus récente.
- RG-88 — Durées en jours sous un mois, en mois, puis en années et mois à partir de 12 mois.
- RG-89 — Division sans ratio : périodes non affichées plutôt que fausses.
- RG-90 — Montants des flux en rouge ou vert, sans « + », sans ligne de total.
- RG-90 — Ligne « Valeur actuelle » gardée avec « — » quand il n'y a pas de valeur.
- RG-14 — Colonne « Type » renommée « Opération » ; cours dans la devise du fichier, 2 décimales.
- RG-28 — En-tête : « <code ISIN> · <symbole> », puis « <statut> · Quantité détenue : <quantité> ».
- **Ajouté après la validation** — RG-28 : le suffixe « (division à renseigner) » reste accolé à la quantité détenue.
- **Ajouté après la validation** — RG-84 : plusieurs achats d'un même jour comptent ensemble, avant les ventes de ce jour (achats de 600 € et 400 € puis vente de 300 € le même jour : 1 000,00 €).

## Résultats

Recette du 05/12/2026 : le donneur d'ordre a répondu « Tout OK ». Aucun choix par défaut refusé.

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Ouvrir le panneau sans perdre la liste | OK | |
| 2. Fermer le panneau de quatre façons | OK | |
| 3. Recharger le panneau, l'ouvrir depuis un favori | OK | |
| 4. Chiffres clés d'une ligne détenue | OK | |
| 5. Vérifier à la main le rendement total et le capital max engagé | OK | |
| 6. Périodes de détention | OK | |
| 7. Flux retenus et opérations importées | OK | |
| 8. Ligne avec une division d'actions sans ratio | OK | |
| 9. Saisir un ratio depuis le panneau | OK | |
| 10. Sur téléphone | OK | |
| 11. Thèmes clair et sombre | OK | |
| Choix par défaut | OK | |
