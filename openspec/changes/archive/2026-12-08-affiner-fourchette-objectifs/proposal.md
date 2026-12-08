# Affiner la fourchette et le chiffre clé des objectifs

**Statut : VALIDÉE le 08/12/2026**

## Why

Sur la page « Objectifs de cours », un cours hors de la fourchette est aujourd'hui collé à l'extrémité de la barre (RG-149) : on ne voit pas d'un coup d'œil où il se situe par rapport aux objectifs, et les trois objectifs ne se distinguent pas nettement. Le chiffre clé « Lignes avec un objectif central » compte les lignes mais ne dit pas quelle part du portefeuille est réellement couverte par des objectifs.

## What Changes

- **Fourchette** (maquette [fourchette-v2.png](fourchette-v2.png)) : la barre porte trois repères, fin pour l'objectif bas, plus épais et plus haut pour l'objectif central, fin pour l'objectif haut ; le cours est toujours un point plein (fin du point évidé).
- **Cours hors de la fourchette** : dessiné à l'extérieur de la barre, à gauche sous l'objectif bas, à droite au-delà de l'objectif haut, relié à la barre par un trait fin ; l'échelle s'étend jusqu'au cours, la barre gardant au moins la moitié de la largeur (réponse du donneur d'ordre).
- **Chiffre clé « Lignes avec un objectif central »** (maquette [chiffre-lignes-v2.png](chiffre-lignes-v2.png)) : « 12 / 13 » au lieu de « 12 sur 13 » ; dessous, en plus petit, « 88,94 % de la valeur concernée · 2 lignes non applicables ».
- **Part de la valeur concernée** : valeur actuelle des lignes non « N/A » ayant un objectif central ÷ valeur actuelle des lignes non « N/A » (réponse du donneur d'ordre).
- Inchangés : écart à l'objectif central (RG-148), potentiel moyen pondéré (RG-150), saisie et enregistrement des objectifs, ordre du tableau, cas où la fourchette n'est pas dessinée (bas ou haut absent, bas = haut, ligne « N/A »).
- Hors périmètre : fourchette sans objectif bas ou haut, info-bulle au survol de la fourchette, couleur des lignes du tableau selon la position du cours.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `07-objectifs-cours` :
  - RG-147 modifiée : une ligne « N/A » reste exclue des chiffres clés, sauf du nombre de lignes non applicables ;
  - RG-149 modifiée : trois repères, point toujours plein ; le scénario « Cours au-dessus de l'objectif haut » est conservé et réécrit (point hors de la barre, relié par un trait fin) ;
  - RG-151 modifiée : format « <n> / <total> » ;
  - RG-155 ajoutée : cours hors de la fourchette ;
  - RG-156 ajoutée : part de la valeur concernée ;
  - RG-157 ajoutée : nombre de lignes non applicables.

## Impact

- **Schéma de données** : aucun changement, aucune migration.
- **Dépendance** : aucune nouvelle bibliothèque ; la fourchette reste dessinée avec la feuille de style de l'application.
- **Intégration externe** : aucune.
- **Performance** : négligeable (quelques sommes sur les lignes déjà chargées).
- **Interface** : calcul des positions de la fourchette et de son texte équivalent, calcul du chiffre clé, gabarit de la page, feuille de style (repères, trait, point, thèmes clair et sombre).
- **Tests** : tests unitaires des positions (dedans, dehors à l'échelle, dehors plafonné, distance minimale) et du chiffre clé (pourcentage, mentions omises, singulier et pluriel) ; tests fonctionnels de la page ; `composer test:navigateur` pour l'affichage de la fourchette sur écran de 360 pixels et dans les deux thèmes.
- **Lead tech** : non nécessaire.

## Cas limites

- RG-149 — Cours entre bas et haut : point plein sur la barre, sans trait.
- RG-149 — Cours égal à l'objectif bas ou haut : dans la fourchette, point plein sur le repère, sans trait.
- RG-149 — Bas et haut saisis, central absent : barre avec repères bas et haut, sans repère central.
- RG-149 — Central égal au bas ou au haut : repère central superposé au repère bas ou haut, le repère central visible par-dessus.
- RG-149 — bas = central = haut, ou bas = haut : case vide, comme aujourd'hui.
- RG-149 — Bas ou haut absent (central seul, bas et central, central et haut…) : case vide, comme aujourd'hui.
- RG-149 — Cours absent, ou cours « — » faute de devise connue (RG-143) : barre et repères, sans point ni trait.
- RG-149 — Ligne cochée « N/A » : case vide.
- RG-149 — Texte équivalent pour lecteur d'écran, cours dans la fourchette, inchangé : « Cours 19,04 € : objectif bas 10,8, central 28,3, haut 46,8. » ; sans cours : « Objectif bas 10, central 15, haut 20. » ; sans central : « Cours 19,04 € : objectif bas 10,8, haut 46,8. ».
- RG-149 — Thèmes clair et sombre (RG-68) : barre, trois repères, trait et point distincts du fond et entre eux ; le repère central se distingue des repères bas et haut par l'épaisseur et la hauteur, pas seulement par la couleur.
- RG-149 — Point du cours d'une seule couleur neutre, la couleur d'accentuation de l'application, ni verte ni rouge, quelle que soit sa position (dans la fourchette, sous le bas, au-dessus du haut).
- RG-155 — Cours 5,00 €, objectifs 10,8 / 28,3 / 46,8 : point au bord gauche, repère bas vers 14 %, central vers 56 %, haut au bord droit de la barre.
- RG-155 — Cours 50,00 €, mêmes objectifs : à l'échelle, point au bord droit, barre de 10,8 à 46,8 sur environ 92 % de la largeur.
- RG-155 — Cours 200,00 €, mêmes objectifs : écart hors barre trop grand, barre sur la moitié gauche, point au bord droit.
- RG-155 — Cours juste sous le bas (10,79 pour un bas de 10,8) : point séparé de la barre par un trait court mais visible, jamais posé sur la barre ni sur le repère bas.
- RG-155 — Cours de 0,00 €, objectifs 10,8 / 28,3 / 46,8 : sous l'objectif bas, placé à l'échelle comme les autres, l'axe partant de 0 : point au bord gauche, barre sur environ 77 % de la largeur ; plafonné au bord si la barre descendait sous la moitié.
- RG-155 — Cours hors de la fourchette et central absent : point et trait, barre avec repères bas et haut seulement.
- RG-155 — Texte équivalent, cours sous le bas : « Cours 5,00 €, sous l'objectif bas : objectif bas 10,8, central 28,3, haut 46,8. » ; au-dessus du haut : « Cours 50,00 €, au-dessus de l'objectif haut : objectif bas 10,8, central 28,3, haut 46,8. » ; identique quand le point est plafonné au bord.
- RG-155 — Cours égal au bas ou au haut : dans la fourchette (RG-149), pas de trait, texte équivalent sans « sous » ni « au-dessus ».
- RG-155 — Écran de 360 pixels : la fourchette garde sa largeur, le point hors barre reste entièrement visible dans la case.
- RG-151 — Aucune ligne avec un objectif central : « 0 / <total> ».
- RG-151 — Toutes les lignes cochées « N/A » : « 0 / 0 ».
- RG-151 — Ligne avec un objectif central mais sans cours : compte dans <n>.
- RG-156 — Exemple : LVMH 1 400,00 € avec central, NVIDIA Corp. 600,00 € sans, Air Liquide 5 000,00 € « N/A » : « 70,00 % de la valeur concernée ».
- RG-156 — Toutes les lignes de <total> ont un objectif central et une valeur actuelle : « 100,00 % de la valeur concernée ».
- RG-156 — Aucune ligne avec un objectif central mais des valeurs actuelles : « 0,00 % de la valeur concernée ».
- RG-156 — Ligne sans valeur actuelle (aucun cours, division d'actions sans ratio) : ne pèse ni au numérateur ni au dénominateur, qu'elle ait un objectif central ou non ; elle reste comptée dans <n> / <total>.
- RG-156 — Ligne de valeur actuelle 0,00 € : poids nul.
- RG-156 — Lignes de <total> toutes sans valeur actuelle ou à 0,00 €, ou <total> = 0 : mention omise.
- RG-156 — Valeurs actuelles prises au centime, comme affichées (comme RG-150) ; pourcentage arrondi à 2 décimales, la moitié en s'éloignant de zéro : 88,945 % → « 88,95 % ».
- RG-156 — Arrondi à « 100,00 % » alors qu'une ligne de faible valeur n'a pas d'objectif central (part ≥ 99,995 %) : affiché « 100,00 % », <n> / <total> montrant l'écart.
- RG-156 — Ligne cochée « N/A » : exclue des deux sommes, quelle que soit sa valeur et ses objectifs.
- RG-156 — Format : virgule décimale, séparateur de milliers inutile, pas de signe, pas de couleur.
- RG-157 — Aucune ligne cochée : « 88,94 % de la valeur concernée », sans « · ».
- RG-157 — Une ligne cochée : « 88,94 % de la valeur concernée · 1 ligne non applicable ».
- RG-157 — Deux lignes cochées ou plus : « · <k> lignes non applicables ».
- RG-157 — Toutes les lignes cochées « N/A » (trois lignes) : « 0 / 0 » et dessous « 3 lignes non applicables » seul.
- RG-157 — Une seule ligne détenue, cochée « N/A » : « 0 / 0 » et dessous « 1 ligne non applicable ».
- RG-157 — Ni part de la valeur concernée ni ligne cochée : pas de seconde ligne sous « <n> / <total> ».
- RG-157 — Ligne cochée « N/A » mais non enregistrée : non comptée (RG-152).
- RG-152 — Pourcentage et nombre de lignes non applicables calculés sur les objectifs et coches enregistrés, inchangés pendant la saisie et après un refus.
- RG-147 — Ligne cochée « N/A » : exclue du potentiel, de <n>, de <total> et de la part de la valeur concernée, comptée dans les lignes non applicables.

## Choix par défaut

- RG-149 — Barre légèrement plus longue que l'écart entre les repères bas et haut, bouts arrondis, comme la maquette ; positions mesurées entre les repères.
- RG-149 — Repère central de la couleur du texte, repères bas et haut gris, comme la maquette.
- RG-149 — Point du cours toujours plein ; la position hors barre et le trait remplacent le point évidé.
- RG-149 — Cas sans dessin inchangés : bas ou haut absent, bas = haut, ligne « N/A ».
- RG-155 — La fourchette garde la même largeur sur toutes les lignes ; seule la barre raccourcit quand le cours est dehors.
- RG-155 — Barre jamais plus courte que la moitié de la largeur de la fourchette ; au-delà, point au bord, sans autre signe (l'écart et le texte équivalent donnent la valeur).
- RG-155 — Distance minimale entre le point et la barre, pour que le trait reste visible.
- RG-156 — Valeurs actuelles au centime et arrondi de la moitié en s'éloignant de zéro, comme le potentiel moyen pondéré (RG-150).
- RG-156 — Mention omise plutôt que « — » quand aucune valeur actuelle n'est connue.
- RG-156, RG-157 — Seconde ligne en plus petit et plus pâle que « <n> / <total> », sans couleur, comme la maquette ; elle passe à la ligne sur écran étroit.
- RG-157 — Mention omise quand aucune ligne n'est cochée « N/A ».

## Questions ouvertes

Aucune.

## Décisions

- 08/12/2026 — Fourchette à trois repères et cours hors de la fourchette dessiné à l'extérieur, relié par un trait fin ; chiffre clé « 12 / 13 » avec « <p> % de la valeur concernée · <k> lignes non applicables » ; écart et potentiel inchangés (donneur d'ordre, besoin).
- 08/12/2026 — Lignes « N/A » exclues de la base de la part de la valeur concernée et du total « <total> » (donneur d'ordre).
- 08/12/2026 — Choix par défaut et wording ci-dessus, dont le texte équivalent d'un cours hors de la fourchette (analyste).
- 08/12/2026 — Cours hors de la fourchette placé à l'échelle, la barre gardant au moins la moitié de la largeur, point au bord au-delà (donneur d'ordre, Q1).
- 08/12/2026 — Point du cours d'une seule couleur neutre, ni verte ni rouge, quelle que soit sa position (donneur d'ordre, Q2).
- 08/12/2026 — Proposition validée, choix par défaut acceptés sans veto (donneur d'ordre).
