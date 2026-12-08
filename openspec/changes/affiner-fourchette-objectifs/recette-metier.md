# Recette métier — Affiner la fourchette et le chiffre clé des objectifs

Ce guide vérifie, sur la page « Objectifs de cours » que vous connaissez déjà, **seulement ce qui change** : le dessin de la colonne « Fourchette » et le chiffre clé « Lignes avec un objectif central ». Le reste de la page (saisie, enregistrement, écart à l'objectif central, potentiel moyen pondéré, ordre du tableau) est inchangé.

Les scénarios se déroulent sur vos vraies lignes : vous modifiez provisoirement les objectifs d'une ou deux lignes pour créer chaque cas, puis vous les remettez.

## Préparer

1. **Base de données** : rien à faire, ce changement ne modifie pas la base.
2. **Lancer l'application** : dans un terminal, à la racine du projet :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
   puis ouvrez http://127.0.0.1:8000 et allez sur « Objectifs de cours ».
3. **Noter vos objectifs actuels** : faites une capture d'écran de la page avant de commencer. Elle vous sert à remettre vos objectifs et vos cases « N/A » à la fin (scénario 7).
4. **Choisir une ligne d'essai** : une ligne cotée en euros, appelée « ligne d'essai » ci-dessous. Notez son cours. Les exemples sont donnés pour un cours de **20,00 €** ; adaptez les chiffres à votre cours (règle donnée à chaque fois).
5. **Fichiers à importer** : aucun.
6. Gardez une calculatrice (ou un tableur) sous la main pour le scénario 5.

Après chaque saisie, cliquez sur « Enregistrer » : le dessin et le chiffre clé ne changent qu'une fois les objectifs enregistrés.

## Scénarios

### 1. Cours dans la fourchette : trois repères et point neutre

1. Sur la ligne d'essai, saisissez objectif bas **10**, central **25**, haut **40** (soit : bas = moitié du cours, central = 1,25 fois le cours, haut = 2 fois le cours). Enregistrez.
2. Comparez la case « Fourchette » à la maquette [fourchette-v2.png](fourchette-v2.png), en ignorant la position et la couleur du point de la maquette (voir le résultat attendu).
3. Mettez l'objectif bas exactement égal au cours (**20**), enregistrez, et regardez de nouveau.

**Résultat attendu**
- La barre porte trois repères : un trait fin gris pour l'objectif bas, un trait plus épais et plus haut, de la couleur du texte, pour l'objectif central, un trait fin gris pour l'objectif haut. Le repère central se reconnaît à sa forme, pas seulement à sa couleur (RG-149, CA « Fourchette de la maquette »).
- Les bouts de la barre sont arrondis et dépassent légèrement les repères bas et haut, comme sur la maquette.
- Le cours est un **point plein**, posé sur la barre, environ au tiers entre les repères bas et haut (central au milieu), sans trait (RG-149).
- Le point est de la couleur d'accentuation de l'application, **ni rouge ni vert** : la maquette le montre rouge, c'est la décision Q2 qui s'applique (point toujours de la même couleur neutre, quelle que soit sa position).
- Plus aucun point évidé, sur aucune ligne de la page.
- Avec le bas égal au cours : le point est posé sur le repère bas, toujours sans trait (le cours est dans la fourchette).

### 2. Cours sous l'objectif bas et au-dessus de l'objectif haut, à l'échelle

1. Sur la ligne d'essai, saisissez bas **24**, central **30**, haut **40** (bas un peu au-dessus du cours, haut à 2 fois le cours). Enregistrez.
2. Saisissez ensuite bas **10**, central **14**, haut **18** (haut un peu sous le cours). Enregistrez.
3. Comparez avec les autres lignes de la page.

**Résultat attendu**
- Étape 1 : le point est au **bord gauche** de la case, hors de la barre, relié à elle par un trait fin. La barre occupe environ les 4/5 droits de la case, le repère bas étant vers 20 % de la largeur (RG-155, CA « Cours sous l'objectif bas »).
- Étape 2 : symétrique : le point est au **bord droit**, relié par un trait fin, la barre occupe environ les 4/5 gauches (RG-149, CA « Cours au-dessus de l'objectif haut »).
- Le point garde la même couleur neutre qu'au scénario 1, il n'est pas rouge (décision Q2).
- La fourchette a la **même largeur** sur toutes les lignes ; seule la barre raccourcit quand le cours est dehors.
- La colonne « Écart à l'objectif central » reste calculée comme avant (RG-148).

### 3. Cours très éloigné : point au bord, barre jamais sous la moitié

1. Sur la ligne d'essai, saisissez bas **2**, central **3**, haut **4** (haut au cinquième du cours). Enregistrez.
2. Saisissez ensuite bas **200**, central **300**, haut **400** (bas à 10 fois le cours). Enregistrez.

**Résultat attendu**
- Étape 1 : la barre occupe **la moitié gauche** de la case, le point est au bord droit, relié par un trait fin (RG-155, CA « Cours très au-dessus de l'objectif haut »).
- Étape 2 : la barre occupe **la moitié droite**, le point est au bord gauche, relié par un trait fin.
- Dans les deux cas, aucun signe en plus : c'est l'écart à l'objectif central qui donne l'ampleur.

### 4. Cas à juger : cours juste hors de la fourchette

1. Sur la ligne d'essai, saisissez bas **20,01** (le cours plus un centime), central **25**, haut **40**. Enregistrez.
2. Regardez de près la case « Fourchette ».
3. Faites de même de l'autre côté : bas **10**, central **15**, haut **19,99** (le cours moins un centime). Enregistrez.

**Résultat attendu**
- Le point ne touche jamais la barre ni le repère bas (ou haut) : il en est séparé par un trait court, d'environ 4 pixels, mais visible (RG-155).
- **À votre appréciation** (remarque C4 du contrôle) : ce petit trait suffit-il, à l'œil, pour comprendre que le cours est juste hors de la fourchette ? Notez votre avis dans le commentaire.

### 5. Central confondu avec le haut, central absent, thèmes et écran étroit

1. Sur la ligne d'essai, saisissez bas **10**, central **40**, haut **40** (central égal au haut). Enregistrez.
2. Videz l'objectif central (bas **10**, haut **40**). Enregistrez.
3. Remettez bas **24**, central **30**, haut **40** (cours sous le bas). Enregistrez.
4. Avec le menu « Thème », passez en thème clair, puis en thème sombre, en regardant la ligne d'essai et une ligne dont le cours est dans sa fourchette.
5. Rétrécissez la fenêtre au maximum (ou ouvrez la page sur votre téléphone) et faites défiler le tableau jusqu'à la colonne « Fourchette ».

**Résultat attendu**
- Étape 1 : le repère central, épais et haut, est visible **par-dessus** le repère haut, au bout droit de la barre (RG-149).
- Étape 2 : la barre ne porte que les repères bas et haut, sans repère central (RG-149).
- Étape 4 : dans les deux thèmes, la barre, les trois repères, le trait et le point se distinguent nettement du fond et entre eux ; le point reste de la couleur d'accentuation (RG-149, RG-68).
- Étape 5 : la fourchette garde sa largeur et le point hors de la barre est entièrement visible dans sa case, non coupé (RG-155).

### 6. Chiffre clé « n / total » et part de la valeur concernée

1. Comparez le chiffre clé « Lignes avec un objectif central » à la maquette [chiffre-lignes-v2.png](chiffre-lignes-v2.png).
2. Vérifiez le pourcentage à la main :
   - dans la colonne « Valeur actuelle », additionnez les valeurs des lignes **non cochées « N/A »** : c'est la base ;
   - additionnez les valeurs des seules lignes non cochées « N/A » **qui ont un objectif central** : c'est la part concernée ;
   - une valeur actuelle affichée « — » compte pour zéro dans les deux sommes ;
   - pourcentage = part concernée ÷ base × 100, arrondi à 2 décimales.
3. Videz l'objectif central d'une ligne qui en a un (de préférence une grosse ligne), enregistrez, et recalculez.
4. Saisissez un objectif central sur cette ligne sans enregistrer : regardez le chiffre clé.

**Résultat attendu**
- Le chiffre principal s'écrit « 12 / 13 » (avec une barre oblique), et non plus « 12 sur 13 » : le premier nombre compte les lignes non « N/A » ayant un objectif central, le second toutes les lignes non « N/A » (RG-151, CA « Une ligne non applicable »).
- Dessous, en plus petit et plus pâle, sans couleur : « <p> % de la valeur concernée », avec une virgule décimale et deux décimales, comme sur la maquette (RG-156, CA « Une ligne sans objectif central et une ligne non applicable »).
- Le pourcentage affiché est celui que vous avez calculé, au centième près (RG-156).
- Étape 3 : le premier nombre baisse de 1 et le pourcentage baisse du poids de cette ligne.
- Étape 4 : rien ne change tant que vous n'avez pas enregistré (RG-152).
- Sur écran étroit, la seconde ligne passe à la ligne au lieu de déborder.

### 7. Lignes non applicables, puis remise en état

1. Cochez « N/A » sur une ligne, enregistrez, et regardez le chiffre clé.
2. Cochez « N/A » sur une deuxième ligne, enregistrez.
3. Décochez les deux lignes et enregistrez.
4. **Remise en état** : à l'aide de votre capture d'écran, remettez sur la ligne d'essai ses objectifs d'origine (ou videz-les s'il n'y en avait pas) et vos coches « N/A » d'origine. Enregistrez et comparez la page à la capture.

**Résultat attendu**
- Étape 1 : le second nombre (« total ») baisse de 1 : la ligne cochée n'est plus comptée. Dessous : « <p> % de la valeur concernée · 1 ligne non applicable », au singulier. Le pourcentage est recalculé sans cette ligne, ni dans la base ni dans la part concernée (RG-147, RG-157).
- Étape 2 : « · 2 lignes non applicables », au pluriel (RG-157, CA « Chiffre clé de la maquette »).
- Étape 3 : la mention « lignes non applicables » et le « · » disparaissent ; seul le pourcentage reste (RG-157).
- Étape 4 : la page est identique à votre capture du début, chiffre clé compris.

## Choix par défaut

Choix faits par l'analyste et acceptés à la validation ; aucun n'a été ajouté depuis. Vous pouvez encore en refuser un.

- RG-149 — Barre un peu plus longue que l'écart entre les repères bas et haut, bouts arrondis, comme la maquette.
- RG-149 — Repère central de la couleur du texte, repères bas et haut gris.
- RG-149 — Point du cours toujours plein : sa position hors de la barre et le trait remplacent l'ancien point évidé.
- RG-149 — Pas de fourchette dessinée, comme avant, si l'objectif bas ou haut manque, si bas = haut, ou si la ligne est « N/A ».
- RG-155 — Même largeur de fourchette sur toutes les lignes ; seule la barre raccourcit quand le cours est dehors.
- RG-155 — Barre jamais plus courte que la moitié de la fourchette ; au-delà, point au bord, sans autre signe.
- RG-155 — Petite distance minimale entre le point et la barre, pour que le trait reste visible (scénario 4).
- RG-156 — Valeurs actuelles prises au centime et arrondi de la moitié vers le haut, comme le potentiel moyen pondéré.
- RG-156 — Pourcentage omis (plutôt que « — ») quand aucune ligne n'a de valeur actuelle.
- RG-156, RG-157 — Seconde ligne plus petite et plus pâle, sans couleur ; elle passe à la ligne sur écran étroit.
- RG-157 — Mention des lignes non applicables omise quand aucune ligne n'est cochée « N/A ».

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Cours dans la fourchette | OK | |
| 2. Cours sous le bas et au-dessus du haut | OK | |
| 3. Cours très éloigné | OK | |
| 4. Cours juste hors de la fourchette (à juger) | OK | |
| 5. Central = haut, central absent, thèmes, écran étroit | OK | |
| 6. Chiffre clé et part de la valeur concernée | OK | |
| 7. Lignes non applicables et remise en état | OK | |

**Verdict du donneur d'ordre (08/12/2026)** : « Tout OK » (point 4 compris : trait court accepté).
