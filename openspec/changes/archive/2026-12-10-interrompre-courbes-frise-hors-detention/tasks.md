## 1. Découpage en tronçons et argent net engagé (RG-191, RG-192, RG-193, RG-194, RG-195, RG-169)

- [x] 1.1 `TronconDeFrise` : un tronçon par période de détention, flux retenus de la période seulement (jour de début et de fin compris), sans les flux des ventes du jour de clôture ; un tronçon unique sans périodes calculables ; aucun sans période (RG-191, RG-192, RG-193, RG-194, RG-195)
- [x] 1.2 `FriseLigne` : escalier par tronçon, remis à zéro, point final au dernier jour du tronçon, marqueur de coupure entre deux tronçons ; `bandes`, axe, points inchangés (RG-169, RG-191, RG-195)

## 2. Placement CW8 par période (RG-170, RG-171, RG-172, RG-195)

- [x] 2.1 `FriseLigne` : un placement CW8 par tronçon (parts remises à zéro), fin à la clôture pour une période close, selon RG-170 pour la période en cours ; coupure entre tronçons ; point « Valeur actuelle » lisant la courbe (RG-170, RG-172, RG-195)
- [x] 2.2 Courbe non tracée seulement si un flux pris en compte par la courbe n'a pas de cours du CW8 (RG-171)

## 3. Valeur de la ligne par période (RG-177, RG-192)

- [x] 3.1 `ValeurDeLaLigne` : courbe par période, plus de zéro hors détention, fin d'une période close sur la quantité détenue avant les ventes du jour × cours de clôture (recalage RG-187 et conversion RG-184 inchangés), dernier point de la période en cours = valeur actuelle (RG-177, RG-192)

## 4. Messages et dessin (RG-173, RG-191, RG-194)

- [x] 4.1 `FriseLigne` / gabarit du panneau : message « Aucune période de détention : les courbes ne sont pas tracées. » sans autre message de courbe ; légende sans « Argent net engagé » quand rien n'est tracé (RG-176, RG-194)
- [x] 4.2 `frise.js` : infobulle du jour seulement pendant une période (valeurs absentes avant, après et entre les tronçons) (RG-173)
- [x] 4.3 `frise_controller.js` : séries coupées entre tronçons (`null` → `NaN`), point visible pour un tronçon d'un seul jour (RG-191)

## 5. Tests unitaires

- [x] 5.1 RG-191 : deux et trois périodes, rachat le lendemain, vente et rachat le même jour, dividende après la vente totale, axe étendu à 30 jours, ligne détenue (avec et sans valeur actuelle), période d'un seul jour, vente partielle, opération exclue, valeur de la ligne non tracée, chiffres clés inchangés
- [x] 5.2 RG-195 : scénario du rachat à 1 250,00 €, dividende entre deux périodes, avant le premier achat, le jour du rachat, ligne à une période, ligne à plusieurs périodes (bout du CW8 ≠ chiffre clé)
- [x] 5.3 RG-169 : mises à jour (vente avec plus-value finit à 1 000,00 €), sous zéro pendant une période
- [x] 5.4 RG-170 : mises à jour (période soldée finit au jour de la vente), parts négatives pendant une période
- [x] 5.5 RG-171 : flux hors période sans cours, dans la première période seulement, périodes non calculables
- [x] 5.6 RG-172 : valeur de la courbe de la période en cours, courbe non tracée
- [x] 5.7 RG-192 : scénario 1 510,00 € / 1 000,00 € / 1 100,00 €, samedi, achat et vente le même jour, dividende du jour, plusieurs ventes, quantité négative ensuite, division du jour, recalage, devise étrangère
- [x] 5.8 RG-193 et RG-194 : division sans ratio (avec et sans exclusion), achats tous exclus, aucun flux retenu
- [x] 5.9 RG-173 et RG-176 : jours couverts par chaque série (survol hors période, jour de la vente totale, lendemain, entre deux périodes, après la valeur actuelle), légende inchangée

## 6. Tests fonctionnels et navigateur

- [x] 6.1 Fonctionnel : exclusion et réintégration depuis le panneau, message RG-194 dans la page, chiffres clés de la ligne inchangés sur une ligne à deux périodes (RG-191, RG-194, RG-195)
- [x] 6.2 Navigateur ciblé `FriseLigneTest` : pas de trait entre deux périodes, point isolé d'une période d'un jour, infobulle absente entre deux périodes et présente le jour de la vente totale, point d'opération hors détention gardant son infobulle (RG-168, RG-173, RG-191)

## 7. Contrôles finaux

- [x] 7.1 Tests existants des chiffres clés (RG-83, RG-101 à RG-105) inchangés et verts
- [x] 7.2 `composer quality` vert
- [x] 7.3 `openspec validate interrompre-courbes-frise-hors-detention --strict`
- [x] 7.4 Tests navigateur ciblés : `FriseLigneTest` (et `ThemeTest` / `PanneauLigneTest` si touchés)
