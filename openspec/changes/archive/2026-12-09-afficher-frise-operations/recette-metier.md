# Recette métier — Afficher la frise des opérations d'une ligne

Ce guide vous permet de vérifier vous-même, dans l'application, la nouvelle « Frise des opérations » du panneau d'une ligne. Tout se fait sur vos vraies données, sans import ni suppression. Deux scénarios (6 et 7) excluent ou réintègrent des opérations : chacun se termine en remettant exactement l'état de départ. Ils ne touchent ni vos objectifs de cours ni vos imports.

Les montants attendus ci-dessous ont été relevés sur vos données le 09/12/2026, avec des cours datés du 08/12/2026.

## Préparer

1. **Base de données** : rien à faire, ce changement ne la modifie pas.
2. **Lancer l'application** : dans un terminal, à la racine du projet :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 dans votre navigateur (Chrome conseillé, pour les scénarios 9 et 10).
3. **Si la frise n'apparaît pas ou si la page semble ancienne** : arrêtez le serveur (Ctrl+C), lancez `php bin/console cache:clear`, relancez le serveur, puis rechargez la page avec Ctrl+F5.
4. **Fichiers à importer** : aucun.
5. **Ne cliquez pas sur « Actualiser les cours » pendant la recette** : les montants attendus ci-dessous seraient décalés. Vous pourrez le faire après.
6. Pour ouvrir le panneau d'une ligne : page « Lignes », clic sur le nom de l'instrument.

## Scénarios

### 1. Une ligne soldée : Sanofi

1. Ouvrez le panneau de « Sanofi ».
2. Repérez la section « Frise des opérations » et regardez l'axe, la bande grise, les points et la légende.

**Résultat attendu**
- La section « Frise des opérations » est placée juste sous les chiffres clés et avant « Périodes de détention » (RG-166, CA « Ligne soldée »).
- L'axe va du 05/01/2021 au 01/03/2024, gradué par année (« 2021 », « 2022 »…), car il dépasse deux ans. Une bande grise couvre toute la période, du 05/01/2021 au 01/03/2024 (RG-166).
- L'axe des montants est en euros sans décimale (« 1 000 € »), et zéro est marqué d'un trait (RG-166).
- Trois points sous les courbes : orange au 05/01/2021 (transfert entrant), petit point vert au 10/05/2022 (dividende), vert au 01/03/2024 (vente) (RG-167).
- Pas de point « Valeur actuelle » : la ligne est soldée (RG-172).
- La légende, sous la frise, affiche dans cet ordre : « Période de détention », « Argent net engagé », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente », « Dividende », sans « Valeur actuelle » ni « Division d'actions » (RG-176, CA « Ligne soldée sans division »).
- Rien ne s'anime, ni à l'ouverture ni au survol (RG-166).

### 2. Les infobulles des points d'opération

1. Dans le panneau de Sanofi, passez la souris sur chacun des trois points, puis sortez la souris de la frise.
2. Fermez le panneau et ouvrez « Air Liquide SA ». Passez la souris sur le point du 01/06/2022.

**Résultat attendu**
- Sanofi (RG-168, CA « Survol d'une vente ») :
  - 05/01/2021 : « 05/01/2021 » puis « Transfert entrant de 30 actions : -2 400,00 € » ;
  - 10/05/2022 : « 10/05/2022 » puis « Dividende : 100,80 € » ;
  - 01/03/2024 : « 01/03/2024 » puis « Vente de 30 actions : 2 696,50 € ».
- L'infobulle disparaît quand la souris quitte la frise (RG-168).
- Air Liquide, 01/06/2022 : un achat et une vente le même jour donnent deux points superposés et **une seule** infobulle : « 01/06/2022 », « Achat de 10 actions : -1 520,00 € », puis « Vente de 10 actions : 1 520,00 € », dans l'ordre de l'import (RG-167, RG-168).
- Les quantités sont sans signe, les montants signés comme dans « Flux retenus pour le calcul » (RG-168).

### 3. Argent net engagé, courbe CW8 et infobulle des courbes

1. Ouvrez le panneau de Sanofi. Suivez le trait pointillé de gauche à droite, puis passez la souris sur la frise ailleurs que sur un point, à plusieurs dates, y compris dans la rangée des points mais entre deux points.
2. Ouvrez le panneau de « LVMH Moët Hennessy Louis Vuitton SE ». Passez la souris tout au début de la frise, sur le 01/06/2026.

**Résultat attendu**
- Sanofi : le trait pointillé (argent net engagé) est en escalier : 2 400,00 € à partir du 05/01/2021, 2 299,20 € à partir du 10/05/2022, puis -397,30 € le 01/03/2024, sous le trait du zéro : vous avez perçu plus que vous n'aviez engagé (RG-169, CA « Vente avec plus-value »).
- La courbe pleine (placement CW8 à flux identiques) part du 05/01/2021 et s'arrête au 01/03/2024, jour de la vente totale. Elle avance par fines marches d'un jour coté à l'autre, sans lissage (RG-170).
- Au survol hors d'un point, l'infobulle affiche la date du jour sous la souris, « Argent net engagé : <montant> » et « CW8 à flux identiques : <montant> ». Elle s'affiche aussi entre deux points de la rangée des opérations (RG-173, CA « Survol d'un jour entre deux opérations »).
- LVMH, 01/06/2026 : « 01/06/2026 », « Argent net engagé : 1 302,50 € » et « CW8 à flux identiques : 1 302,50 € » : le jour de l'achat, le placement CW8 vaut exactement la somme investie (RG-170, RG-173).

### 4. Une ligne détenue : la valeur actuelle face au CW8

1. Dans le panneau de LVMH, regardez l'axe, puis passez la souris sur le point final, à droite.
2. Ouvrez le panneau d'Air Liquide et faites de même.

**Résultat attendu**
- LVMH : l'axe va du 01/06/2026 à aujourd'hui, gradué par mois, libellés complets (« juin 2026 », « juillet 2026 »…) (RG-166, CA « Ligne détenue »). Une bande grise va de l'achat à aujourd'hui.
- LVMH : un point « Valeur actuelle » au 08/12/2026, date du dernier cours. Infobulle : « 08/12/2026 », « Valeur actuelle : 794,40 € » et « CW8 à flux identiques : 1 341,46 € » (à quelques centimes près) : le même argent placé en CW8 vaudrait davantage (RG-172, CA « Comparaison au bout de la frise »).
- La courbe CW8 s'arrête au 08/12/2026, même si l'axe va jusqu'à aujourd'hui (RG-170).
- Air Liquide : axe du 15/03/2021 à aujourd'hui, gradué par année ; une seule bande grise, la ligne n'ayant jamais été soldée. Argent net engagé : 2 705,40 €, puis 4 209,90 € (10/05/2022), 4 151,70 € (18/05/2022), aucune marche le 01/06/2022 (achat et vente du même montant), 4 091,20 € (17/05/2023), 1 545,40 € (12/09/2023) (RG-169).
- Air Liquide : point « Valeur actuelle » au 08/12/2026, infobulle « Valeur actuelle : 2 920,20 € » suivie du montant du placement CW8 ce jour-là (RG-172).
- Dans les deux cas, la légende comprend « Valeur actuelle » (RG-176).
- Remarque : le chiffre clé « Capital max engagé » peut différer du plus haut niveau du trait pointillé. C'est voulu : l'argent net engagé compte les dividendes et ne repart pas de zéro après une vente totale.

### 5. Une ligne soldée puis rachetée : TotalEnergies

1. Ouvrez le panneau de « TotalEnergies SE ».
2. Comparez les bandes grises à la section « Périodes de détention » juste en dessous, puis suivez le trait pointillé.

**Résultat attendu**
- Deux bandes grises : du 01/03/2023 au 10/04/2024, puis du 03/02/2025 à aujourd'hui, comme dans « Périodes de détention » (RG-166).
- Argent net engagé : 2 245,60 €, 2 214,40 € (01/06/2023), 3 417,40 € (15/09/2023), -474,80 € (10/04/2024, sous zéro), puis 1 298,74 € au rachat du 03/02/2025 (l'escalier **ne repart pas de zéro**), et 1 275,34 € (20/06/2025) (RG-169).
- Point « Valeur actuelle » au 08/12/2026 : « Valeur actuelle : 2 426,40 € » et le montant du placement CW8 (RG-172).
- Légende complète sauf « Division d'actions » (RG-176).

### 6. Exclure un dividende, puis le réintégrer (Sanofi)

À la fin de ce scénario, Sanofi revient exactement à son état de départ.

1. Ouvrez le panneau de Sanofi. Dans « Opérations importées », cliquez sur « Exclure » pour le dividende du 10/05/2022.
2. Regardez la frise.
3. Cliquez sur « Réintégrer » pour ce même dividende, et regardez de nouveau la frise.

**Résultat attendu**
- Étape 1 : le message « Opération exclue du calcul. » s'affiche ; le panneau reste ouvert et se met à jour.
- Étape 2 : plus de point au 10/05/2022 ; il reste le point orange du 05/01/2021 et le point vert du 01/03/2024 (RG-167, CA « Dividende exclu »). L'escalier n'a plus de marche au 10/05/2022 : 2 400,00 € jusqu'à la vente, puis -296,50 € (RG-169). « Dividende » a disparu de la légende (RG-176).
- Étape 3 : « Opération réintégrée dans le calcul. » ; la frise est redevenue celle du scénario 1, avec son petit point vert et « Dividende » dans la légende (RG-167).

### 7. Division d'actions et ligne sans flux retenu (NVIDIA)

État de départ à noter : les trois opérations de NVIDIA (achat du 01/02/2023, division du 10/06/2024, dividende du 03/07/2025) sont **toutes exclues**. Ce scénario en réintègre deux, puis les exclut de nouveau. NVIDIA n'a aucun objectif de cours : rien n'est effacé.

1. Ouvrez le panneau de « NVIDIA Corp. » et regardez la section « Frise des opérations ».
2. Dans « Opérations importées », cliquez sur « Réintégrer » pour la division d'actions du 10/06/2024.
3. Cliquez sur « Réintégrer » pour l'achat du 01/02/2023.
4. Passez la souris sur les deux points, puis sur le début de la frise (01/02/2023), regardez la fin des courbes, la légende et le chiffre clé « CW8 à flux identiques ».
5. **Remise en état** : cliquez sur « Exclure » pour l'achat du 01/02/2023, puis sur « Exclure » pour la division du 10/06/2024. Laissez le dividende exclu.

**Résultat attendu**
- Étape 1 : à la place du graphique, « Aucun flux retenu pour le calcul : la frise ne peut pas être tracée. », sans légende (RG-174, CA « Toutes les opérations exclues »).
- Étape 2 : toujours le même message : une division seule n'est pas un flux et n'est pas tracée (RG-174).
- Étape 3 : la frise apparaît. Point orange au 01/02/2023, point gris au 10/06/2024 (RG-167).
- Étape 4 : infobulles « 01/02/2023 » / « Achat de 5 actions : -925,30 € » (quantité de l'export, non multipliée par la division) et « 10/06/2024 » / « Division d'actions (ratio 10) » (RG-168, CA « Survol d'une division »). Au début de la frise : « Argent net engagé : 925,30 € » et « CW8 à flux identiques : 925,30 € ». Aucune marche au 10/06/2024 : une division ne change pas l'argent engagé (RG-169).
- Étape 4 : NVIDIA n'a jamais eu de cours. Pas de point « Valeur actuelle » ; la courbe CW8 est tout de même tracée, jusqu'au 08/12/2026, date du plus récent cours du CW8, alors que le chiffre clé « CW8 à flux identiques » affiche « — » (RG-170, CA « Ligne détenue jamais valorisée » ; RG-172). Légende : « Période de détention », « Argent net engagé », « CW8 à flux identiques », « Achat ou transfert entrant », « Division d'actions » (RG-176).
- Étape 5 : le panneau affiche de nouveau le message de l'étape 1 ; les trois opérations sont exclues, comme au départ.

### 8. Thème clair et thème sombre

1. Ouvrez le panneau d'Air Liquide.
2. Passez la souris sur un point pour ouvrir une infobulle, puis, dans le menu, choisissez « Sombre » dans le champ « Thème ».
3. Regardez la frise, sa légende, ses graduations, puis ouvrez une infobulle.
4. Revenez à « Clair », puis remettez votre réglage habituel.

**Résultat attendu**
- Au changement de thème, la frise est redessinée aussitôt dans les nouvelles couleurs, sans rechargement ; l'infobulle ouverte se ferme (RG-91, RG-166).
- Dans les deux thèmes, graduations, légende et infobulles se lisent sans effort ; points, bandes, trait pointillé et courbe restent bien distincts (RG-68, RG-166).

### 9. Fenêtre étroite et écran tactile

1. Rétrécissez la fenêtre du navigateur au maximum (ou, dans Chrome, F12 puis l'icône téléphone, largeur 360 pixels), et ouvrez le panneau de TotalEnergies, puis celui de LVMH.
2. Optionnel, en mode téléphone de Chrome ou sur un vrai téléphone : touchez un point de la frise, puis touchez un autre endroit de la page.

**Résultat attendu**
- La frise occupe la largeur du panneau, sans défilement de côté ; la légende passe à la ligne (RG-67).
- Les graduations restent régulières ; quand les libellés ne tiennent pas, certains sont sautés (un sur deux…), jamais abrégés ni superposés (RG-166).
- Étape 2 : l'infobulle s'ouvre au toucher et disparaît au toucher d'un autre endroit (RG-168).

### 10. Frise indisponible, scripts du navigateur désactivés

1. Dans Chrome, ouvrez http://127.0.0.1:8000/ligne/13 (page de la ligne Sanofi, affichée seule) : la frise y est dessinée.
2. Appuyez sur F12, puis Ctrl+Maj+P, tapez « Disable JavaScript » et validez. Rechargez la page (F5).
3. Fermez les outils (F12) : les scripts sont réactivés. Rechargez la page.

**Résultat attendu**
- Étape 1 : sur cette page de secours, la frise est dessinée comme dans le panneau (RG-175).
- Étape 2 : à la place de la frise, « La frise ne peut pas s'afficher. Les opérations restent indiquées dans les flux retenus et les opérations importées. » ; les chiffres clés, les périodes de détention, les flux retenus et les opérations importées sont affichés normalement (RG-175, CA « JavaScript désactivé »).
- Étape 3 : la frise est de nouveau dessinée.

### 11. Non-régression rapide

1. Sur « Lignes », ouvrez et fermez les panneaux de plusieurs lignes à la suite.
2. Ouvrez « Portefeuille actuel », puis « Objectifs de cours », puis « Imports ».

**Résultat attendu**
- Chaque panneau affiche la frise de sa propre ligne, jamais celle de la précédente.
- Les chiffres clés, périodes, flux et opérations du panneau sont inchangés par rapport à avant ce changement : la frise s'ajoute, rien d'autre ne bouge (Air Liquide garde ses objectifs et sa coche « N/A », LVMH ses objectifs).
- Les autres pages s'affichent comme avant, camembert compris.

**Non testé ici** : la courbe CW8 non tracée (RG-171) suppose une opération antérieure au 22/12/2020, plus ancien cours du CW8 conservé, ce que vos données n'ont pas ; l'échec de chargement du dessin (RG-175) se provoque difficilement à la main. Les tests automatiques couvrent ces cas, comme tous les cas limites de la proposition.

## Choix par défaut

Choix faits par l'analyste et validés avec la proposition. Vous pouvez encore en refuser un :

- RG-166 : l'axe finit aujourd'hui pour une ligne détenue, à la dernière opération pour une ligne soldée.
- RG-166 : axe d'au moins 30 jours, prolongé vers le passé pour une ligne récente.
- RG-166 : graduations par année au-delà de deux ans, par mois sinon ; montants en euros sans décimale, zéro toujours visible et marqué d'un trait.
- RG-166 : sur écran étroit, des libellés de graduation sont sautés plutôt qu'abrégés ou superposés.
- RG-166 : hauteur fixe, largeur du panneau, aucune animation.
- RG-166 : couleurs propres à chaque thème, frise redessinée aussitôt au changement de thème.
- RG-166 : sans ratio de division, pas de bandes ni de message dans la frise (celui des périodes de détention suffit).
- RG-166 : pour les lecteurs d'écran, la frise s'appelle « Frise des opérations de <instrument> » ; le détail reste dans les tableaux.
- RG-167 : transfert entrant en orange comme un achat ; division en gris, ratio renseigné ou non.
- RG-167 : opérations d'un même jour en points superposés, une seule infobulle.
- RG-168 : montant signé, quantité de l'export sans signe ni effet des divisions, « action » au singulier sous 2, symbole non repris.
- RG-169 : l'argent net engagé peut être négatif, tracé sous zéro.
- RG-170 : le placement CW8 peut être négatif (ligne soldée qui a fait mieux que le CW8), tracé sous zéro.
- RG-170 : courbe CW8 tracée même quand le chiffre clé affiche « — ».
- RG-170 : courbe CW8 en fines marches entre jours cotés, trait plein face au pointillé de l'argent net engagé.
- RG-170 : ligne détenue sans valeur actuelle : courbe jusqu'au plus récent cours du CW8 (ou au dernier flux s'il est plus récent).
- RG-171 : quand la performance est « — », le chiffre clé CW8 affiche « — » seul alors que la frise explique pourquoi sa courbe manque.
- RG-172 : ligne soldée sans point final ; on compare le bout de la courbe CW8 à zéro.
- RG-173 : infobulle sur les courbes, aussi entre les points de la rangée des opérations.
- RG-174 : le message « Aucun flux retenu » passe avant celui de la frise indisponible.
- RG-175 : même message sans scripts et en cas d'échec du dessin, comme pour le camembert.

Ajoutés depuis la validation : aucun.

## Résultats

Recette acceptée par le donneur d'ordre le 09/12/2026 : « Tout OK ».

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Une ligne soldée : Sanofi | OK | « Tout OK » (09/12/2026) |
| 2. Les infobulles des points d'opération | OK | « Tout OK » (09/12/2026) |
| 3. Argent net engagé, courbe CW8 et infobulle des courbes | OK | « Tout OK » (09/12/2026) |
| 4. Une ligne détenue : la valeur actuelle face au CW8 | OK | « Tout OK » (09/12/2026) |
| 5. Une ligne soldée puis rachetée : TotalEnergies | OK | « Tout OK » (09/12/2026) |
| 6. Exclure un dividende, puis le réintégrer | OK | « Tout OK » (09/12/2026) |
| 7. Division d'actions et ligne sans flux retenu | OK | « Tout OK » (09/12/2026) |
| 8. Thème clair et thème sombre | OK | « Tout OK » (09/12/2026) |
| 9. Fenêtre étroite et écran tactile | OK | « Tout OK » (09/12/2026) |
| 10. Frise indisponible | OK | « Tout OK » (09/12/2026) |
| 11. Non-régression rapide | OK | « Tout OK » (09/12/2026) |
| Choix par défaut | OK | « Tout OK » (09/12/2026) |
