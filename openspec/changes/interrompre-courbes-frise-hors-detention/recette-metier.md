# Recette métier — Interrompre les courbes de la frise hors détention

Ce guide vous permet de vérifier vous-même, sur vos vraies données, que les trois courbes de la frise des opérations (« Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques ») ne sont plus tracées quand vous ne détenez pas la ligne. Chaque période de détention a ses propres tronçons, qui repartent de zéro, et une période close par une vente totale finit sur la valeur d'avant la vente, sans chute à zéro.

**Montants** : ceux de l'argent net engagé ne dépendent que de vos opérations, ils sont donnés au centime. La valeur de la ligne et le CW8 dépendent des cours : pour eux, le guide donne des vérifications de cohérence (ordre de grandeur, où la courbe commence et finit), sauf le premier jour d'une période, où le CW8 vaut exactement l'argent engagé.

**Seuls les dessins de la frise changent** : les chiffres clés (performance, comparaison au CW8, capital max engagé…) doivent rester ceux d'avant.

Aucun import n'est nécessaire. Les scénarios 8, 9 et 10 modifient temporairement une ligne (exclusion d'opérations, ratio d'une division) : chacun finit en remettant exactement l'état de départ. Ils évitent Air Liquide et LVMH, qui ont des objectifs de cours : ceux-ci seraient supprimés définitivement si la ligne devenait soldée, même un instant (RG-153).

## Préparer

1. **Lancer l'application** : dans un terminal, à la racine du projet :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 dans votre navigateur (Chrome conseillé, pour le scénario 12).
2. **Si la frise semble ancienne** (un trait relie encore deux périodes de TotalEnergies) : rechargez la page avec **Ctrl+F5**. Si cela ne suffit pas : arrêtez le serveur (Ctrl+C), lancez `php bin/console cache:clear`, relancez le serveur et rechargez avec Ctrl+F5.
3. **Base de données** : rien à faire, ce changement ne la modifie pas.
4. **Fichiers à importer** : aucun.
5. **Ne cliquez pas sur « Actualiser les cours »** pendant la recette, sauf si vous le souhaitez : ce n'est pas nécessaire, et cela ferait bouger les valeurs actuelles entre deux scénarios.
6. Pour ouvrir le panneau d'une ligne : page « Lignes », clic sur le nom de l'instrument. La frise est la section « Frise des opérations », sous les chiffres clés.

Vos lignes, pour vous repérer :
- **TotalEnergies SE** : achat de 40 actions le 01/03/2023, dividende le 01/06/2023, achat de 20 actions le 15/09/2023, **vente totale** des 60 actions le 10/04/2024 (3 892,20 €), **rachat** de 30 actions le 03/02/2025 (1 773,54 €), dividende le 20/06/2025. Deux périodes.
- **Sanofi** : transfert entrant de 30 actions le 05/01/2021, dividende le 10/05/2022, **vente totale** le 01/03/2024 (2 696,50 €). Soldée.
- **Air Liquide SA** : détenue depuis le 15/03/2021, ventes partielles, une seule période.
- **NVIDIA Corp.** : détenue depuis le 01/02/2023, cotée en dollars, division d'actions de ratio 10 le 10/06/2024, une seule période.

## Scénarios

### 1. Deux périodes, aucun trait entre elles : TotalEnergies

1. Ouvrez le panneau de « TotalEnergies SE ».
2. Regardez la frise entre le 10/04/2024 (vente totale) et le 03/02/2025 (rachat).
3. Regardez la fin de la première période, le 10/04/2024, pour chacune des trois courbes.

**Résultat attendu**
- Les deux bandes grises des périodes de détention sont inchangées : du 01/03/2023 au 10/04/2024, puis du 03/02/2025 à aujourd'hui (RG-166).
- Entre le 11/04/2024 et le 02/02/2025, **aucune des trois courbes n'est tracée** : ni ligne droite d'un point à l'autre, ni courbe à zéro, ni pointillé (RG-191, CA « Deux périodes de détention » ; RG-177, CA « Vente totale puis rachat »).
- Les points des opérations (orange pour les achats, vert pour la vente et les dividendes) restent tous affichés (RG-167).
- Le 10/04/2024, chaque courbe s'arrête **en haut**, sur sa valeur d'avant la vente, sans plonger (RG-192) :
  - « Valeur de la ligne » finit autour de 3 900 € (60 actions au cours de clôture de ce jour), proche du montant de la vente, 3 892,20 € ;
  - « Argent net engagé » finit à **3 417,40 €**, et non plus à -474,80 € (ce qu'il valait avant ce changement, une fois la vente déduite) (RG-169, CA « Vente avec plus-value ») ;
  - « CW8 à flux identiques » finit sur sa valeur du jour, positive, sans chute.
- Avant le 01/03/2023 (marge éventuelle de l'axe), aucune courbe (RG-191).

### 2. La nouvelle période repart de zéro : TotalEnergies

1. Toujours sur TotalEnergies, survolez la frise (hors d'un point) le 03/02/2025, jour du rachat.
2. Survolez un jour de mars 2025, puis un jour de juillet 2025.
3. Suivez les trois courbes jusqu'à leur fin, à droite.
4. Survolez le point violet « Valeur actuelle », puis la courbe CW8 juste à sa gauche, le même jour.

**Résultat attendu**
- Étape 1 : infobulle « 03/02/2025 », « Argent net engagé : 1 773,54 € », « Valeur de la ligne : … » (environ 1 770 €, 30 actions au cours de clôture de ce jour), « CW8 à flux identiques : 1 773,54 € ». L'argent net engagé et le CW8 repartent du seul montant du rachat, **sans rien garder de la première période** (RG-195, CA « Rachat après une vente totale » ; RG-169 ; RG-170).
- Étape 2 : « Argent net engagé : 1 773,54 € » en mars 2025, puis **1 750,14 €** à partir du 20/06/2025 (dividende de 23,40 € déduit) (RG-169).
- Étape 3 : les courbes de la deuxième période sont à une hauteur cohérente avec 30 actions (autour de 1 750 à 2 500 €), bien en dessous de la fin de la première période (environ 3 400 à 3 900 €) : les deux périodes ne s'additionnent pas (RG-195).
- Étape 3 : « Valeur de la ligne » et le CW8 finissent sur la date du point « Valeur actuelle » (09/12/2026 si vous n'avez pas actualisé les cours) ; la valeur de la ligne finit **exactement sur ce point** (RG-177, RG-170). Seul « Argent net engagé » continue jusqu'à aujourd'hui ; le survol entre ces deux dates n'affiche que « Argent net engagé » (RG-173, inchangé).
- Étape 4 : l'infobulle du point affiche la date, « Valeur actuelle : … » (2 423,40 € si vous n'avez pas actualisé : 30 actions à 80,78 €) et « CW8 à flux identiques : … », **le même montant que la courbe CW8 à cette date** (étape 4, second survol) : c'est la valeur du placement CW8 de la deuxième période seule (RG-172, CA « Comparaison au bout de la frise »).

### 3. Infobulles : rien hors détention, les points gardent la leur

1. Toujours sur TotalEnergies, survolez la frise hors d'un point un jour de l'été 2024, puis un jour de décembre 2024 (entre les deux périodes).
2. Faites de même sur la rangée des points, en bas de la frise, entre deux points, à ces mêmes dates.
3. Survolez la frise le 10/04/2024 (jour de la vente totale), hors du point.
4. Survolez le point vert de la vente du 10/04/2024, puis le point d'un dividende.

**Résultat attendu**
- Étapes 1 et 2 : **aucune infobulle** ne s'affiche (RG-173, CA « Survol entre deux périodes »). Une infobulle restée ouverte d'un survol précédent se ferme.
- Étape 3 : l'infobulle affiche « 10/04/2024 », « Argent net engagé : 3 417,40 € », puis la valeur de la ligne et le CW8 de fin de période, les mêmes qu'au scénario 1, jamais 0,00 € ni un montant négatif (RG-173, RG-192).
- Étape 4 : les infobulles des points sont inchangées : « Vente de 60 action(s) : 3 892,20 € » pour la vente, « Dividende : … » pour un dividende (RG-168).

### 4. Une ligne soldée : Sanofi

1. Ouvrez le panneau de « Sanofi ».
2. Survolez la frise (hors d'un point) un jour de 2023, puis le 01/03/2024, dernier jour de l'axe.
3. Regardez la légende.

**Résultat attendu**
- L'axe va toujours du 05/01/2021 au 01/03/2024, avec une seule bande grise (RG-166).
- Les trois courbes vont du 05/01/2021 au 01/03/2024 et **finissent en haut**, sans chute à zéro le dernier jour (RG-191, RG-192).
- En 2023 : « Argent net engagé : 2 299,20 € » (2 400,00 € engagés moins le dividende de 100,80 € du 10/05/2022) (RG-169).
- Le 01/03/2024 : « Argent net engagé : **2 299,20 €** » et non plus -397,30 € ; « Valeur de la ligne » autour de 2 700 €, proche du montant de la vente (2 696,50 €) ; « CW8 à flux identiques » positif, sans chute (RG-192, CA « Vente totale avec plus-value » ; RG-169, CA « Vente avec plus-value »).
- Pas de point « Valeur actuelle » : la ligne est soldée (RG-172).
- Légende inchangée : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente », « Dividende » (RG-176).

### 5. Une ligne détenue sur une seule période : Air Liquide (inchangée)

Ce scénario ne fait que regarder : ne cliquez sur aucun bouton du panneau d'Air Liquide.

1. Ouvrez le panneau d'« Air Liquide SA ».
2. Survolez la frise aux dates suivantes et relevez « Argent net engagé » : 15/03/2021, 10/05/2022, 18/05/2022, 01/06/2022, 17/05/2023, 12/09/2023, un jour récent.
3. Regardez la fin des courbes.

**Résultat attendu**
- Une seule période, donc des courbes **continues**, sans coupure ni remise à zéro, comme avant ce changement (RG-191, RG-195).
- Argent net engagé : 2 705,40 € (15/03/2021), 4 209,90 € (10/05/2022), 4 151,70 € (18/05/2022), 4 151,70 € le 01/06/2022 (achat et vente du même montant le même jour), 4 091,20 € (17/05/2023), **1 545,40 €** à partir du 12/09/2023 (vente partielle de 15 actions) (RG-169).
- Le 12/09/2023, la valeur de la ligne baisse d'environ la moitié **sans s'interrompre** : une vente partielle ne clôt pas de période (RG-177, RG-191).
- La valeur de la ligne et le CW8 finissent sur la date du point « Valeur actuelle », la valeur de la ligne exactement sur ce point (RG-177, RG-170).
- Infobulle du point « Valeur actuelle » : le montant « CW8 à flux identiques » est celui de la courbe CW8 à cette date (RG-172). Pour une ligne à une seule période, la courbe CW8 est la même qu'avant ce changement.
- Si un message sur une division d'actions présente chez Yahoo apparaissait déjà avant ce changement sous la frise d'Air Liquide, il est toujours là, à l'identique.

### 6. Une ligne détenue en dollars : NVIDIA (inchangée)

1. Ouvrez le panneau de « NVIDIA Corp. ».
2. Survolez la frise le 01/02/2023, un jour de 2024, puis un jour d'août 2025.
3. Survolez les environs du 10/06/2024 (division d'actions) et regardez la fin des courbes.

**Résultat attendu**
- Une seule période, courbes continues du 01/02/2023 à la fin, sans coupure (RG-191).
- « Argent net engagé : 925,30 € » jusqu'au 02/07/2025, puis **923,60 €** à partir du 03/07/2025 (dividende de 1,70 €) (RG-169).
- Le 01/02/2023, le CW8 vaut exactement 925,30 € ; la valeur de la ligne est du même ordre (RG-170, RG-177).
- Autour du 10/06/2024, pas de coupure ni de saut d'un facteur 10 : une division ne clôt pas de période (RG-191, RG-177).
- La valeur de la ligne finit exactement sur le point « Valeur actuelle » ; l'infobulle de ce point donne pour le CW8 le montant de la courbe CW8 à cette date (RG-172, RG-177).

### 7. Les chiffres clés n'ont pas changé

Ce changement ne touche que les dessins de la frise : aucun chiffre ne doit bouger.

1. Sur la page « Lignes », notez pour TotalEnergies SE et Sanofi les valeurs affichées dans la liste (performance, comparaison au CW8, etc.).
2. Ouvrez leur panneau et comparez les chiffres clés : « Performance annualisée », « CW8 à flux identiques » et son écart, « Rendement total », « Gain », « Capital max engagé », « Total perçu ».
3. Si vous avez gardé une capture d'écran de ces panneaux ou de la page « Portefeuille actuel » prise avant ce changement, comparez-la.
4. Ouvrez « Portefeuille actuel » et « Objectifs de cours ».

**Résultat attendu**
- Les chiffres du panneau sont identiques à ceux de la liste « Lignes » (RG-83).
- Avec une capture d'avant, tous les chiffres clés sont identiques (aux cours actualisés près, si vous avez cliqué sur « Actualiser les cours » entre-temps) (RG-195, proposition « Seuls les tracés de la frise changent »).
- Pour TotalEnergies, le chiffre clé « CW8 à flux identiques » reste calculé sur **toutes** vos opérations, les deux périodes ensemble : il n'a pas à correspondre au bout de la courbe CW8 de la frise, qui ne porte que sur la deuxième période. C'est voulu (décision du 10/12/2026, RG-195).
- « Portefeuille actuel » et « Objectifs de cours » s'affichent comme avant ; Air Liquide et LVMH gardent leurs objectifs.

### 8. Exclure la vente totale de TotalEnergies, puis la réintégrer : les deux périodes fusionnent

À la fin de ce scénario, TotalEnergies revient exactement à son état de départ. TotalEnergies n'a pas d'objectif de cours et reste détenue tout du long.

1. Dans le panneau de « TotalEnergies SE », section « Opérations importées », cliquez sur « Exclure » pour la vente du 10/04/2024.
2. Regardez la frise, les périodes de détention et survolez la frise un jour de l'été 2024, le 03/02/2025 et un jour de juillet 2025.
3. **Remise en état** : cliquez sur « Réintégrer » pour cette même vente.

**Résultat attendu**
- Étape 1 : « Opération exclue du calcul. » ; le panneau reste ouvert et se met à jour (RG-95).
- Étape 2 : une seule bande grise, du 01/03/2023 à aujourd'hui ; le point de la vente a disparu ; les trois courbes sont **continues**, sans coupure ni remise à zéro au 03/02/2025 (RG-191, cas limite « opération exclue… fusionner des tronçons »).
- Étape 2 : « Argent net engagé » : 3 417,40 € à l'été 2024, **5 190,94 €** le 03/02/2025 (3 417,40 € + 1 773,54 €), **5 167,54 €** en juillet 2025 (RG-169). Une infobulle s'affiche aussi entre l'ancienne vente et le rachat, puisque vous êtes désormais considéré comme détenteur (RG-173).
- Étape 2 : la valeur de la ligne reste tracée tout du long (60 actions, puis 90 à partir du 03/02/2025) et finit sur le point « Valeur actuelle », lui aussi environ trois fois plus haut ; les chiffres clés changent, puisque la vente n'est plus comptée (RG-95).
- Étape 3 : « Opération réintégrée dans le calcul. » ; la frise, les chiffres clés et les périodes sont redevenus ceux des scénarios 1 et 2 : deux tronçons, rien entre les deux.

### 9. Plus aucune période de détention : Sanofi sans son transfert ni sa vente

À la fin de ce scénario, Sanofi revient exactement à son état de départ. Sanofi n'a pas d'objectif de cours.

1. Dans le panneau de « Sanofi », section « Opérations importées », cliquez sur « Exclure » pour le transfert entrant du 05/01/2021, puis sur « Exclure » pour la vente du 01/03/2024.
2. Regardez la frise, ce qui est écrit dessous, la légende et la section des périodes de détention.
3. Survolez la frise hors d'un point, puis le point du dividende.
4. **Remise en état** : cliquez sur « Réintégrer » pour la vente, puis sur « Réintégrer » pour le transfert entrant.

**Résultat attendu**
- Étape 2 : la frise n'affiche que le point du dividende du 10/05/2022, **sans aucune courbe**, suivi de « Aucune période de détention : les courbes ne sont pas tracées. », seul message sous la frise (RG-194, CA « Achats tous exclus »).
- Étape 2 : la légende ne contient ni « Période de détention », ni « Argent net engagé », ni « Valeur de la ligne », ni « CW8 à flux identiques » (RG-194, RG-176) ; la section des périodes indique « Aucune période de détention. ».
- Étape 3 : aucune infobulle hors du point ; celle du point affiche « 10/05/2022 » et « Dividende : 100,80 € » (RG-194, RG-168).
- Étape 4 : messages « Opération réintégrée dans le calcul. » ; la frise est redevenue celle du scénario 4.

### 10. Périodes non calculables : NVIDIA sans ratio de division

À la fin de ce scénario, NVIDIA revient exactement à son état de départ (ratio 10). NVIDIA n'a pas d'objectif de cours.

1. Dans le panneau de « NVIDIA Corp. », section « Opérations importées », cliquez sur « Modifier le ratio » pour la division du 10/06/2024, effacez le champ et cliquez sur « Enregistrer ».
2. Regardez la frise et ce qui est écrit dessous, et survolez la frise un jour de 2024 et un jour récent.
3. **Remise en état** : cliquez sur « Saisir le ratio », saisissez 10 et cliquez sur « Enregistrer ».

**Résultat attendu**
- Étape 2 : sans ratio, les périodes de détention ne sont plus calculables (le panneau l'indique dans la section des périodes). « Argent net engagé » et « CW8 à flux identiques » restent tracés **sans interruption ni remise à zéro**, l'argent engagé du 01/02/2023 jusqu'à aujourd'hui ; la valeur de la ligne n'est pas tracée, avec sous la frise « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. » (RG-193, CA « Division sans ratio » ; RG-179).
- Étape 2 : **pas** de message « Aucune période de détention » (RG-193, RG-194) ; l'infobulle des courbes s'affiche sur tout l'axe à partir du 01/02/2023, avec « Argent net engagé » (925,30 € puis 923,60 €) et « CW8 à flux identiques », sans « Valeur de la ligne » (RG-193, RG-173).
- Étape 3 : « Ratio de division enregistré. » ; la frise est redevenue celle du scénario 6, sans message.

### 11. Thème clair et thème sombre

1. Ouvrez le panneau de TotalEnergies SE en thème clair et regardez les deux tronçons des trois courbes.
2. Dans le menu, choisissez « Sombre » dans le champ « Thème ».
3. Regardez de nouveau la frise, puis survolez un jour de chaque période et un jour entre les deux.
4. Remettez votre réglage habituel.

**Résultat attendu**
- Dans les deux thèmes, les couleurs des courbes sont celles d'avant ce changement, et les deux tronçons de chaque courbe ont la même couleur (RG-176).
- Au changement de thème, la frise est redessinée aussitôt, **toujours sans trait entre les deux périodes** (RG-91, RG-191).
- En thème sombre aussi : infobulle sur chaque période, aucune entre les deux (RG-173).

### 12. Fenêtre étroite

1. Rétrécissez la fenêtre au maximum (ou, dans Chrome, F12 puis l'icône téléphone, largeur 360 pixels) et ouvrez le panneau de TotalEnergies SE, puis celui de Sanofi.
2. Optionnel, en mode téléphone de Chrome : touchez la frise sur la première période, puis entre les deux périodes, puis un autre endroit de la page.

**Résultat attendu**
- La frise occupe la largeur du panneau, sans défilement de côté ; les deux tronçons restent séparés, sans trait entre eux ; la légende passe à la ligne (RG-67, RG-191).
- Étape 2 : l'infobulle s'ouvre au toucher sur la période ; au toucher entre les deux périodes, aucune infobulle (la précédente se ferme) ; elle se ferme aussi au toucher d'un autre endroit (RG-173).

**Non testé ici** (couvert par les tests automatiques, comme tous les cas limites de la proposition) : la période d'un seul jour (achat et vente totale le même jour, courbes réduites à un point), le rachat le lendemain d'une vente totale, la vente et le rachat le même jour, trois périodes, un dividende perçu après une vente totale ou le jour d'un rachat, une division ou plusieurs ventes le jour d'une vente totale, une vente totale un jour non coté ou d'une action en dollars, et le CW8 sans cours pour un flux (RG-171) : vos données n'ont pas ces situations.

## Remise en état

- **Rien à défaire** à la fin de la recette : les scénarios 8, 9 et 10 remettent eux-mêmes TotalEnergies, Sanofi et NVIDIA dans leur état de départ. Avant de conclure, vérifiez dans chacun des trois panneaux qu'aucune opération n'est marquée exclue et que la division de NVIDIA a bien le ratio 10.
- Ce changement ne modifie pas la base de données : aucune migration à défaire.

## Choix par défaut

Choix faits par l'analyste et validés avec la proposition. Vous pouvez encore en refuser un :

- RG-191 : rachat le lendemain d'une vente totale : deux tronçons distincts, même sans jour d'écart visible.
- RG-191 : période d'un seul jour : chaque courbe réduite à un point de sa couleur, pour rester visible.
- RG-191 : points des opérations hors détention conservés, avec leur infobulle ; axe et bandes grises inchangés.
- RG-192 : fin de période : seules les ventes du jour sont écartées ; achats, transferts entrants, dividendes et divisions du jour comptent.
- RG-192 : jour non coté : cours du dernier jour coté avant, comme le reste des courbes.
- RG-195 : un flux hors de toute période (dividende après une vente totale ou avant le premier achat) n'entre dans aucune courbe.
- RG-171 : courbe CW8 tout ou rien : un flux d'une période sans cours du CW8 retire la courbe de toutes les périodes ; un flux hors période est sans effet.
- RG-172 : infobulle du point « Valeur actuelle » : valeur de la courbe CW8 à cette date, pour rester lisible face à la courbe.
- RG-173 : aucune infobulle hors période, y compris sur la rangée des points hors d'un point.
- RG-193 : périodes non calculables : argent net engagé et placement CW8 tracés comme avant, sans interruption ni remise à zéro, plutôt que retirés.
- RG-194 : aucune période : aucune courbe, un message, et aucun autre message de courbe.

Ajoutés depuis la validation : aucun.

## Résultats

Recette acceptée par le donneur d'ordre le 10/12/2026 : « Tout OK ».

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Deux périodes, aucun trait entre elles : TotalEnergies | OK | « Tout OK » (10/12/2026) |
| 2. La nouvelle période repart de zéro : TotalEnergies | OK | « Tout OK » (10/12/2026) |
| 3. Infobulles : rien hors détention, les points gardent la leur | OK | « Tout OK » (10/12/2026) |
| 4. Une ligne soldée : Sanofi | OK | « Tout OK » (10/12/2026) |
| 5. Une ligne détenue sur une seule période : Air Liquide | OK | « Tout OK » (10/12/2026) |
| 6. Une ligne détenue en dollars : NVIDIA | OK | « Tout OK » (10/12/2026) |
| 7. Les chiffres clés n'ont pas changé | OK | « Tout OK » (10/12/2026) |
| 8. Exclure la vente totale de TotalEnergies, puis la réintégrer | OK | « Tout OK » (10/12/2026) |
| 9. Plus aucune période de détention : Sanofi | OK | « Tout OK » (10/12/2026) |
| 10. Périodes non calculables : NVIDIA sans ratio | OK | « Tout OK » (10/12/2026) |
| 11. Thème clair et thème sombre | OK | « Tout OK » (10/12/2026) |
| 12. Fenêtre étroite | OK | « Tout OK » (10/12/2026) |
| Choix par défaut | OK | « Tout OK » (10/12/2026) |
