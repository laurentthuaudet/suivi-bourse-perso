# Recette métier — Tracer la valeur de la ligne sur la frise

Ce guide vous permet de vérifier vous-même la nouvelle courbe « Valeur de la ligne » de la frise des opérations, sur vos vraies données. Elle montre, jour après jour, ce que valaient les actions que vous déteniez, à comparer avec la courbe du même argent placé en CW8.

**Particularité de cette recette** : la courbe a besoin de l'historique des cours de chaque ligne, que l'application n'a pas encore. La recette commence donc par la **mise en service réelle** : vous constatez d'abord que la courbe manque, puis vous chargez l'historique en cliquant sur « Actualiser les cours », ce qui interroge réellement Yahoo Finance (cours) et la Banque centrale européenne (taux de change).

**Montants** : ils dépendent des cours du jour où vous faites la recette. Ce guide ne donne donc pas de montants figés pour la courbe, mais des **vérifications de cohérence** (où la courbe commence, où elle finit, quand elle vaut zéro, si elle saute ou non). Les seuls textes exacts sont les messages et les libellés.

Aucun import n'est nécessaire. Les scénarios 7 et 8 modifient temporairement une opération de NVIDIA : chacun se termine en remettant exactement l'état de départ.

## Préparer

1. **Base de données** : dans un terminal, à la racine du projet, lancez vous-même :
   ```
   php bin/console doctrine:migrations:migrate -n
   ```
   Elle ajoute à la base de quoi conserver l'historique des cours, les taux de change et les divisions publiées par Yahoo, sans toucher à vos données. Sur votre poste, elle a déjà été appliquée pendant le développement : la commande répond alors qu'il n'y a rien à faire (« Already at latest version »), c'est normal.
2. **Lancer l'application** :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 dans votre navigateur (Chrome conseillé, pour le scénario 11).
3. **Si la page semble ancienne** (pas de nouvelle couleur, légende inchangée) : arrêtez le serveur (Ctrl+C), lancez `php bin/console cache:clear`, relancez le serveur, puis rechargez la page avec Ctrl+F5.
4. **Connexion Internet** nécessaire à partir du scénario 2.
5. **Fichiers à importer** : aucun.
6. Pour ouvrir le panneau d'une ligne : page « Lignes », clic sur le nom de l'instrument. La frise est la section « Frise des opérations », sous les chiffres clés.

Vos lignes, pour vous repérer : TotalEnergies SE (détenue, soldée puis rachetée), Sanofi (soldée), Air Liquide SA (détenue, ventes partielles), NVIDIA Corp. (détenue, cotée en dollars, une division d'actions de ratio 10 le 10/06/2024), LVMH Moët Hennessy Louis Vuitton SE (détenue depuis le 01/06/2026).

## Scénarios

### 1. Avant tout chargement : la courbe est absente, avec un message

**Ne cliquez pas encore sur « Actualiser les cours ».**

1. Ouvrez le panneau de « TotalEnergies SE » et regardez sous la frise.
2. Passez la souris sur la frise ailleurs que sur un point, puis regardez la légende.
3. Faites de même pour Sanofi, Air Liquide SA, NVIDIA Corp. et LVMH.

**Résultat attendu**
- La frise est dessinée comme avant ce changement (bandes grises, argent net engagé, courbe CW8, points, valeur actuelle), mais **sans** la courbe de la valeur de la ligne (RG-178).
- Sous la frise, un message daté du premier jour de détention (RG-178, CA « Cours jamais actualisés ») :
  - « Cours de TotalEnergies SE inconnu au 01/03/2023 : la valeur de la ligne n'est pas tracée. »
  - « Cours de Sanofi inconnu au 05/01/2021 : la valeur de la ligne n'est pas tracée. »
  - « Cours de Air Liquide SA inconnu au 15/03/2021 : la valeur de la ligne n'est pas tracée. »
  - « Cours de NVIDIA Corp. inconnu au 01/02/2023 : la valeur de la ligne n'est pas tracée. »
  - « Cours de LVMH Moët Hennessy Louis Vuitton SE inconnu au 01/06/2026 : la valeur de la ligne n'est pas tracée. »
- L'infobulle des courbes n'affiche que « Argent net engagé » et « CW8 à flux identiques », sans « Valeur de la ligne » (RG-173).
- La légende ne contient pas « Valeur de la ligne » (RG-176).

### 2. Charger l'historique : « Actualiser les cours »

1. Sur la page « Lignes », cliquez sur « Actualiser les cours ». Patientez : la première fois, l'application demande à Yahoo tout l'historique de chacune de vos lignes, soldées comprises, et à la BCE l'historique du dollar. Cela peut prendre plusieurs secondes.
2. Lisez le message affiché.
3. Ouvrez les panneaux des cinq lignes. Si l'une affiche encore le message du scénario 1, revenez sur « Lignes », cliquez de nouveau sur « Actualiser les cours », et recommencez. Deux ou trois clics peuvent être nécessaires la première fois.
4. Une fois toutes les courbes affichées, cliquez encore une fois sur « Actualiser les cours ».

**Résultat attendu**
- Étape 2 : le message est le même qu'avant ce changement, « Cours actualisés : <n> sur 4. » (vos 4 lignes détenues) ; aucun message ne parle de l'historique, même s'il n'a pas pu être chargé pour une ligne (RG-16, RG-183, CA « Historique en échec, cours actuel obtenu »). Si Yahoo limite les demandes ce jour-là, un message « Cours indisponible pour … » peut apparaître pour une ligne, comme aujourd'hui (RG-17) : recliquez un peu plus tard.
- Étape 3 : une ligne dont l'historique n'a pas abouti garde le message du scénario 1, sans autre alerte ; il est redemandé au clic suivant, et la courbe apparaît alors (RG-183, RG-180).
- Étape 4 : ce clic est nettement plus rapide que le premier : seuls les derniers jours sont demandés, et plus rien pour Sanofi, ligne soldée (RG-180, CA « Actualisation suivante » et « Ligne soldée déjà couverte »). Les courbes restent identiques.
- Si une ligne n'affiche jamais sa courbe après plusieurs clics, notez-le en KO avec son nom et le message affiché.

### 3. Une ligne détenue en euros, soldée puis rachetée : TotalEnergies

1. Ouvrez le panneau de « TotalEnergies SE ». Repérez la nouvelle courbe pleine, d'une couleur bleu-vert (cyan en thème sombre), distincte de la courbe bleue du CW8 et du point violet « Valeur actuelle ».
2. Suivez-la de gauche à droite, puis passez la souris à plusieurs dates : le 01/03/2023 (premier achat), un jour de l'été 2024, le 03/02/2025 (rachat), un jour récent.
3. Regardez la fin de la courbe et la légende.

**Résultat attendu**
- La courbe commence le 01/03/2023, jour du premier achat, et pas avant (RG-177).
- Le 01/03/2023, elle est **proche de l'argent net engagé** (2 245,60 €), à la différence près entre votre prix d'achat (frais compris) et le cours de clôture de ce jour-là, et de la courbe CW8, qui vaut exactement ce montant ce jour-là (RG-177, RG-170).
- Elle monte d'un coup le 15/09/2023 (achat de 20 actions de plus), et ne bouge pas le 01/06/2023 ni le 20/06/2025, jours de dividende : un dividende ne change pas la valeur des actions détenues (RG-177).
- Elle **tombe à zéro le 10/04/2024**, jour de la vente totale, reste à zéro jusqu'au 02/02/2025, puis repart le 03/02/2025 au rachat de 30 actions. Au survol d'un jour de l'été 2024 : « Valeur de la ligne : 0,00 € » (RG-177, CA « Vente totale puis rachat » ; RG-173).
- Elle avance par fines marches d'un jour coté à l'autre, comme la courbe CW8, sans lissage (RG-177).
- Elle **finit exactement sur le point violet « Valeur actuelle »**, à sa date, et pas au-delà (RG-177).
- L'infobulle des courbes affiche, dans cet ordre : la date, « Argent net engagé : … », « Valeur de la ligne : … », « CW8 à flux identiques : … » (RG-173, CA « Survol d'un jour entre deux opérations »).
- La légende affiche, dans cet ordre : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende » (RG-176).
- Le message du scénario 1 a disparu.

### 4. Une ligne détenue avec ventes partielles : Air Liquide

1. Ouvrez le panneau d'« Air Liquide SA ». Suivez la courbe de la valeur de la ligne, en survolant les jours d'opération : 10/05/2022, 01/06/2022, 12/09/2023.
2. Regardez la fin de la courbe et sous la frise.

**Résultat attendu**
- La courbe commence le 15/03/2021, proche de l'argent engagé ce jour-là (2 705,40 €) (RG-177).
- Le 10/05/2022, elle monte (achat de 10 actions) ; le 01/06/2022, achat et vente de 10 actions le même jour : aucune marche, la quantité de fin de journée est inchangée ; le 12/09/2023, elle baisse d'environ la moitié (vente de 15 actions sur 30), sans tomber à zéro (RG-177, cas limites « achat et vente le même jour », « vente partielle »).
- Les jours de dividende (18/05/2022, 17/05/2023), pas de marche sur cette courbe (RG-177).
- Elle finit exactement sur le point « Valeur actuelle » (RG-177).
- **À savoir** : Air Liquide distribue régulièrement des actions gratuites, que Yahoo enregistre comme des divisions d'actions. Si l'export du courtier ne les contient pas, un message s'affiche sous la frise : « Division d'actions du <date> présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. », et la courbe montre une petite marche vers le bas à cette date (environ -9 % pour une action offerte pour 10). C'est le comportement prévu (RG-189) : la courbe reste tracée, cohérente avec la valeur actuelle, et le message vous signale que vos opérations importées ne connaissent pas cette attribution. Si ce message apparaît, notez la date indiquée dans votre commentaire ; s'il n'apparaît pas, c'est aussi correct.

### 5. Une ligne soldée : Sanofi

1. Ouvrez le panneau de « Sanofi ».
2. Suivez la courbe, survolez le 10/05/2022 (dividende), un jour de 2023, puis le 01/03/2024 (vente totale).
3. Regardez la légende.

**Résultat attendu**
- La courbe commence le 05/01/2021 (transfert entrant de 30 actions), proche de 2 400,00 €, l'argent engagé ce jour-là (RG-177 ; un transfert entrant compte comme un achat).
- Aucune marche le 10/05/2022 : le dividende ne change pas la valeur des actions (RG-177).
- Le 01/03/2024, jour de la vente totale et fin de l'axe, « Valeur de la ligne : 0,00 € » (RG-177, cas limite « ligne soldée »).
- Pas de point « Valeur actuelle » : la ligne est soldée.
- Légende : « Période de détention », « Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente », « Dividende », sans « Valeur actuelle » ni « Division d'actions » (RG-176, CA « Ligne soldée sans division »).

### 6. Une action en dollars avec division : NVIDIA

1. Ouvrez le panneau de « NVIDIA Corp. ».
2. Survolez le 01/02/2023 (achat de 5 actions pour 925,30 €).
3. Survolez la courbe juste avant la division (07/06/2024, un vendredi) puis le jour de la division (10/06/2024, un lundi) et le lendemain.
4. Regardez la fin de la courbe et sous la frise.

**Résultat attendu**
- Le 01/02/2023, « Valeur de la ligne » est du même ordre que l'argent engagé, 925,30 € : le cours en dollars de ce jour-là a été converti en euros au taux de la BCE de ce jour (RG-184). Une valeur environ 10 fois trop forte ou trop faible serait un KO.
- Autour du 10/06/2024 : **pas de saut d'un facteur 10**. Avant la division, 5 actions à environ 1 200 dollars ; après, 50 actions à environ 120 dollars : la courbe passe d'un jour à l'autre avec un écart de quelques pour cent au plus, celui de la variation normale du cours (RG-177, cas limite « division d'actions de ratio 10 le 10/06/2024 » ; RG-180).
- Aucun message sous la frise : la division de votre export et celle publiée par Yahoo sont à la même date et de même ratio (RG-187, cas limite « même date des deux côtés »).
- La courbe finit exactement sur le point « Valeur actuelle » (RG-177). La légende contient « Valeur de la ligne » et « Division d'actions » (RG-176).

### 7. Exclure la division de NVIDIA, puis la réintégrer

À la fin de ce scénario, NVIDIA revient exactement à son état de départ.

1. Dans le panneau de NVIDIA Corp., notez la « Valeur actuelle » des chiffres clés.
2. Dans « Opérations importées », cliquez sur « Exclure » pour la division d'actions du 10/06/2024.
3. Regardez la frise, sous la frise, et la « Valeur actuelle ».
4. **Remise en état** : cliquez sur « Réintégrer » pour cette même division.

**Résultat attendu**
- Étape 2 : « Opération exclue du calcul. » ; le panneau reste ouvert et se met à jour.
- Étape 3 : la courbe est toujours tracée, mais avec une **forte marche vers le bas le 10/06/2024** (la valeur est divisée par 10 environ) : sans la division, l'application compte toujours 5 actions, alors que le cours est passé à environ 120 dollars (RG-189, CA « Division manquante dans l'export »).
- Étape 3 : sous la frise, « Division d'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. » (RG-189 ; cas limite « division du courtier exclue par l'utilisateur et publiée par Yahoo »).
- Étape 3 : la « Valeur actuelle » des chiffres clés est elle aussi divisée par 10 environ, et la courbe finit toujours sur le point violet : courbe et chiffres restent cohérents (RG-95, RG-177).
- Étape 4 : « Opération réintégrée dans le calcul. » ; le message disparaît, la marche aussi, et la frise, la valeur actuelle et la légende sont redevenues celles du scénario 6.

### 8. Ratio de la division modifié, puis effacé, puis rétabli (NVIDIA)

À la fin de ce scénario, NVIDIA revient exactement à son état de départ (ratio 10). Aucun objectif de cours n'est en jeu pour NVIDIA.

1. Dans le panneau de NVIDIA Corp., « Opérations importées », cliquez sur « Modifier le ratio » pour la division du 10/06/2024. Saisissez 5 et cliquez sur « Enregistrer ».
2. Regardez sous la frise et la légende.
3. Cliquez de nouveau sur « Modifier le ratio », effacez le champ et cliquez sur « Enregistrer ».
4. Regardez sous la frise.
5. **Remise en état** : cliquez sur « Saisir le ratio », saisissez 10 et cliquez sur « Enregistrer ».

**Résultat attendu**
- Étape 2 : « Ratio de division enregistré. » ; la courbe de la valeur de la ligne n'est **plus tracée** (le reste de la frise l'est), et sous la frise : « Division d'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n'est pas tracée. » Yahoo publie une division de ratio 10, pas 5 : l'application refuse de tracer une courbe faussée. Le changement s'applique aussitôt, sans actualiser les cours (RG-188, RG-187 ; cas limites « ratios différents » et « ratio modifié par l'utilisateur »).
- Étape 2 : ni la légende ni l'infobulle ne mentionnent « Valeur de la ligne » ; aucun second message sur la division de Yahoo (RG-188, RG-176, RG-173).
- Étape 4 : sous la frise, « Valeur de la ligne non tracée : saisissez le ratio de la division d'actions. », seul message sur la courbe ; la courbe n'est pas tracée (RG-179, CA « Division sans ratio »). D'autres messages, déjà existants, peuvent signaler le ratio manquant ailleurs dans le panneau.
- Étape 5 : « Ratio de division enregistré. » ; la frise est redevenue celle du scénario 6, sans message.

### 9. Thème clair et thème sombre

1. Ouvrez le panneau de TotalEnergies SE en thème clair et regardez les trois courbes (pointillé de l'argent engagé, valeur de la ligne, CW8) et le point « Valeur actuelle ».
2. Survolez la frise pour ouvrir une infobulle, puis, dans le menu, choisissez « Sombre » dans le champ « Thème ».
3. Regardez de nouveau la frise et la légende, puis rouvrez une infobulle.
4. Remettez votre réglage habituel.

**Résultat attendu**
- Dans les deux thèmes, la courbe de la valeur de la ligne a sa propre couleur, nettement distincte de la courbe CW8, du point violet et du pointillé, et se lit facilement sur le fond (RG-177, RG-68).
- Au changement de thème, la frise est redessinée aussitôt dans les nouvelles couleurs, courbe de la valeur de la ligne comprise, sans rechargement ; l'infobulle ouverte se ferme (RG-91).
- Le petit trait de la légende « Valeur de la ligne » a la couleur de la courbe (RG-176).

### 10. Fenêtre étroite

1. Rétrécissez la fenêtre au maximum (ou, dans Chrome, F12 puis l'icône téléphone, largeur 360 pixels) et ouvrez le panneau de TotalEnergies SE, puis celui de NVIDIA Corp.
2. Optionnel, en mode téléphone de Chrome : touchez la frise hors d'un point, puis un autre endroit de la page.

**Résultat attendu**
- La frise occupe la largeur du panneau, sans défilement de côté ; la courbe de la valeur de la ligne reste visible et distincte ; la légende, avec « Valeur de la ligne », passe à la ligne ; les messages sous la frise restent lisibles (RG-67, RG-176).
- Étape 2 : l'infobulle s'ouvre au toucher avec « Valeur de la ligne » entre « Argent net engagé » et « CW8 à flux identiques », et se ferme au toucher d'un autre endroit (RG-173).

### 11. Non-régression rapide

1. Sur « Lignes », ouvrez et fermez les panneaux de plusieurs lignes à la suite.
2. Comparez, pour deux lignes, les chiffres clés du panneau (performance, comparaison au CW8, capital max engagé) avec ce que vous connaissez de ces lignes.
3. Ouvrez « Portefeuille actuel », « Objectifs de cours » et « Imports ».

**Résultat attendu**
- Chaque panneau affiche la courbe de sa propre ligne, jamais celle de la précédente.
- Les chiffres clés sont calculés comme avant, à partir du dernier cours : seules les valeurs mises à jour par l'actualisation du jour ont bougé, et seule la frise a gagné une courbe (proposition, « Aucun calcul existant ne change »).
- Les autres pages s'affichent comme avant ; Air Liquide garde ses objectifs et sa coche « N/A », LVMH les siens.

**Non testé ici** (couvert par les tests automatiques, comme tous les cas limites de la proposition) : la remontée de l'historique après import d'une opération plus ancienne (RG-181), le rechargement complet tous les 90 jours (RG-182) ou sur rupture des cours (RG-185), l'espacement à 90 jours d'une demande sans résultat (RG-186), le recalage d'une division datée différemment par le courtier et par Yahoo (RG-187), un taux de change manquant (RG-178) et les actions cotées en pence à Londres : vos données ne s'y prêtent pas, ou il faudrait attendre plusieurs mois.

## Remise en état

- **Rien à défaire** à la fin de la recette : les scénarios 7 et 8 remettent eux-mêmes NVIDIA dans son état de départ (division réintégrée, ratio 10).
- La migration reste en place : elle fait partie du changement. L'historique des cours chargé pendant la recette reste aussi conservé ; c'est le fonctionnement normal, les actualisations suivantes ne demanderont que les jours manquants.
- Si la recette était refusée et le changement abandonné, le retour en arrière de la base serait fait par le coordinateur, pas par vous.

## Choix par défaut

Choix faits par l'analyste et validés avec la proposition. Vous pouvez encore en refuser un :

- RG-177 : courbe pleine en fines marches, comme le CW8, d'une couleur propre à chaque thème et distincte du CW8.
- RG-177 : courbe à zéro entre deux périodes et après une vente totale, plutôt qu'interrompue, pour rester comparable au CW8.
- RG-177 : pour une ligne détenue, la courbe s'arrête au point « Valeur actuelle », pas à aujourd'hui.
- RG-177 : quantité avec vos ratios de division et sans les opérations exclues ; cours tels que cotés chaque jour, non corrigés des divisions ultérieures ni des dividendes.
- RG-178 : tout ou rien : pas de courbe partielle si le début de la détention n'a pas de cours ; un trou au milieu est comblé par le dernier cours connu.
- RG-179 : division sans ratio : courbe non tracée.
- RG-173, RG-176 : « Valeur de la ligne » placée avant « CW8 à flux identiques », la ligne puis son point de comparaison.
- RG-180 : le jour d'un cours est celui de sa place de cotation ; « aujourd'hui » est celui de Paris.
- RG-180 : ligne soldée : historique demandé jusqu'à sa dernière opération, puis plus jamais (sauf remontée).
- RG-182, RG-185 : mêmes seuils que le CW8 (90 jours, écart de plus de 20 %), ligne par ligne ; lignes soldées exclues.
- RG-182 : un rechargement complet efface puis réinscrit l'historique de la ligne : un jour absent de la réponse disparaît.
- RG-182 : pas de limite au nombre d'historiques complets demandés par actualisation ; les lignes non abouties reprennent au clic suivant.
- RG-185 : un changement de devise de cotation est traité comme une rupture.
- RG-180 : opérations exclues comprises pour délimiter la période demandée ; une ligne soldée est couverte dès qu'une demande a abouti jusqu'à sa dernière opération.
- RG-183 : échec de l'historique silencieux ; le message de la frise signale déjà la courbe absente.
- RG-186 : « sans résultat » = action inconnue de Yahoo ou aucun cours assez ancien ; toute autre erreur est retentée au clic suivant.
- RG-186 : une demande sans résultat n'est renouvelée qu'au bout de 90 jours, pour ne pas redemander un historique complet à chaque clic.
- RG-187 : division recalée si même ratio et à 7 jours près, week-ends compris ; la plus proche en date l'emporte.
- RG-187 : recalage fait à l'ouverture du panneau : un ratio modifié s'applique sans actualiser les cours.
- RG-188 : une division plus récente que l'historique chargé compte comme introuvable jusqu'à l'actualisation suivante.
- RG-188 : un seul message sur la courbe absente, par ordre de priorité : ratio manquant, puis cours manquant, puis division introuvable.
- RG-189 : division de Yahoo absente de vos opérations : courbe tracée avec un message d'alerte, seulement si elle tombe pendant une détention.
- RG-184 : taux de change de la BCE de chaque jour, même source que pour le dernier cours.
- RG-32 : l'historique d'une ligne supprimée est supprimé avec elle.

Ajoutés depuis la validation : aucun.

## Résultats

Recette acceptée par le donneur d'ordre le 09/12/2026 : « Tout OK ».

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Avant tout chargement : la courbe est absente, avec un message | OK | « Tout OK » (09/12/2026) |
| 2. Charger l'historique : « Actualiser les cours » | OK | « Tout OK » (09/12/2026) |
| 3. Une ligne détenue en euros, soldée puis rachetée : TotalEnergies | OK | « Tout OK » (09/12/2026) |
| 4. Une ligne détenue avec ventes partielles : Air Liquide | OK | « Tout OK » (09/12/2026) |
| 5. Une ligne soldée : Sanofi | OK | « Tout OK » (09/12/2026) |
| 6. Une action en dollars avec division : NVIDIA | OK | « Tout OK » (09/12/2026) |
| 7. Exclure la division de NVIDIA, puis la réintégrer | OK | « Tout OK » (09/12/2026) |
| 8. Ratio de la division modifié, puis effacé, puis rétabli | OK | « Tout OK » (09/12/2026) |
| 9. Thème clair et thème sombre | OK | « Tout OK » (09/12/2026) |
| 10. Fenêtre étroite | OK | « Tout OK » (09/12/2026) |
| 11. Non-régression rapide | OK | « Tout OK » (09/12/2026) |
| Choix par défaut | OK | « Tout OK » (09/12/2026) |
