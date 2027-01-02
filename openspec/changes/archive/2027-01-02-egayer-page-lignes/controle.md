# Contrôle — egayer-page-lignes (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0, lancé par le coordinateur sur cet état (3302 tests, 16123 assertions) ; non relancé en entier.
- Tests navigateur ciblés, relancés sur l'état final : `PanneauLigneTest|ClicSurLaLigne|ThemeTest|PeriodeCalcul|MenuLateral|PageLignesVisuelle` : 178 tests, 1158 assertions, code 0. `LignesACorriger|TriRechercheListe|PositionDeLaListe|PresentationTest` : verts à l'itération 1 ; relancés depuis par le développeur seul.
- openspec validate --strict : valide.
- Tâches : 18/18 cochées.
- Modifié depuis l'itération 1 : `app.css`, les deux `PageLignesVisuelleTest.php` et `tasks.md`. Code PHP et gabarits inchangés (empreintes) : recalcul indépendant des barres toujours valable (367 rendements, 3600 paires, aucun écart).
- Mutations de ce retour : 9 essayées, 7 détectées (voir C6). Fichiers rétablis, empreintes identiques.

## Couverture
Scénarios : 20/20 ; cas limites : 80/80.

Aucun manque.

## À corriger
Rien.

## Remarques non bloquantes
- [C6] `testRG306NeufColonnesA1440` détecte le retour aux anciennes largeurs, mais pas celui de la piste seule ou des marges seules : ses données laissent quelques pixels de marge. Le résultat utile est bien vérifié.
- [C7] Quand le zéro est ramené à 8 px du bord, la grande barre perd jusqu'à 8 px (519,5 au lieu de 526,3 px à 1440 px ; 274,2 au lieu de 281,6 à 360 px). C'est le prix d'une petite barre visible ; rien ne change dès que la petite atteint 8 px.

Points résolus :
- [C1] très petite performance de signe opposé : 8 px visibles dans les quatre sens, à 1440 et 360 px ; proportions ordinaires, zéro commun et zéro au bord inchangés ; le test échoue sans la correction.
- [C2] neuf colonnes sans défilement à 1440 px, menu ouvert : tableau de 1143 px dans un cadre de 1143, 1117 px au minimum avec des montants fictifs à six chiffres ; colonne des noms à 263 px.
- [C3] barre minimale à 4 px : seuls les rendements sous un dixième environ du plus grand ont la même barre.
- [C4] cours actualisés, exclusion et réintégration par les vrais boutons : une échelle qui ne suivrait pas est détectée.
- [C5] très petite perte mesurée à l'écran : absence de largeur minimale et mauvais côté détectés.

## Écarts fonctionnels
Aucun.
