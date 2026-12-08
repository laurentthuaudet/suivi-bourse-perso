## 1. Fourchette : calcul des positions (RG-149, RG-155)

- [x] 1.1 `Fourchette` : positions du bas, du central, du haut, du cours et du trait, en pourcentage de la largeur ; échelle étendue jusqu'au cours hors fourchette, barre jamais sous la moitié ni au-delà de 92 % de la largeur (distance minimale du point) ; arithmétique BCMath (RG-149, RG-155)
- [x] 1.2 `Fourchette` : texte équivalent d'un cours sous le bas ou au-dessus du haut (RG-155)
- [x] 1.3 Test unitaire RG-149 : positions dans la fourchette, repère central superposé, central ou cours absent, cases vides, texte équivalent inchangé
- [x] 1.4 Test unitaire RG-155 : cours hors fourchette à l'échelle, plafonné à la moitié, distance minimale, cours 0,00 €, central absent, texte équivalent, cours égal au bas ou au haut

## 2. Chiffre clé « Lignes avec un objectif central » (RG-147, RG-151, RG-156, RG-157)

- [x] 2.1 `TableauObjectifs` : part de la valeur concernée (centimes entiers, arrondi 2 décimales) et nombre de lignes non applicables (RG-156, RG-157)
- [x] 2.2 Test unitaire RG-151 et RG-147 : « <n> / <total> », lignes « N/A » exclues, toutes cochées
- [x] 2.3 Test unitaire RG-156 : exemple, 100 %, 0 %, lignes sans valeur ou à 0,00 €, mention omise, arrondi, ligne « N/A » exclue
- [x] 2.4 Test unitaire RG-157 : comptage des lignes cochées, singulier et pluriel, une seule ligne cochée

## 3. Page et styles (RG-149, RG-151, RG-155, RG-156, RG-157)

- [x] 3.1 Gabarit : repères bas, central, haut, barre, trait et point ; chiffre « <n> / <total> » et seconde ligne (RG-149, RG-151, RG-155, RG-156, RG-157)
- [x] 3.2 Feuille de style : barre aux bouts arrondis débordant les repères, repères fin / épais, trait, point plein couleur d'accentuation, thèmes clair et sombre, écran de 360 pixels (RG-149, RG-155)
- [x] 3.3 Tests fonctionnels RG-149 et RG-155 : éléments présents, positions, texte équivalent, point sans classe de couleur
- [x] 3.4 Tests fonctionnels RG-151, RG-152, RG-156, RG-157 : chiffre clé et seconde ligne, inchangés après un refus, ligne cochée non enregistrée
- [x] 3.5 Tests navigateur ciblés (RG-149, RG-155, RG-68) : dessin dans les deux thèmes, trait visible, point entièrement visible sur 360 pixels

## 4. Qualité

- [x] 4.1 `composer quality` vert
- [x] 4.2 Tests navigateur ciblés `ObjectifsCoursTest` verts
- [x] 4.3 `openspec validate affiner-fourchette-objectifs --strict` vert
