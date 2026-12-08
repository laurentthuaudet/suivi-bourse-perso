# Contrôle — remplacer-menu-par-panneau-lateral (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : relancé par le contrôleur (PowerShell), code de sortie 0 ; lint, cs, phpstan verts, PHPUnit OK (1600 tests, 6220 assertions) ; durée 4 min 22 s.
- Tests navigateur ciblés : `TEST_TOKEN=_navigateur php bin/phpunit --testsuite navigateur --filter 'MenuLateralTest|ThemeTest|PresentationTest|PanneauLigneTest|PanneauImportTest|TriRechercheListeTest|PortefeuilleActuelTest|ObjectifsCoursTest|OuvertureEtFermetureTest|PageDeSecoursTest|ClicSurLaLigneTest|ExclusionOperationTest'`, équivalent de `composer test:navigateur`, lancé depuis Bash parce que le `|` du motif est mal transmis par `composer` sous PowerShell.
  - Résultat : OK (327 tests, 2172 assertions), code 0, en 11 min 59 s.
  - Pourquoi le motif complet : `menu_controller.js` a changé dans `connect()` et dans les écouteurs Turbo, qui s'exécutent sur chaque page.
- openspec validate --strict : `Change 'remplacer-menu-par-panneau-lateral' is valid`, code 0.
- Tâches : 21/21 cochées.

## Couverture
Scénarios : 12/12 ; cas limites : 38/38.

Aucun manque bloquant. Deux cas limites restent couverts de façon indirecte, voir [C3] et [C4].

Les preuves que le développeur n'a pas pu obtenir directement ont été jugées suffisantes à l'itération 1 et n'ont pas changé :
- infobulle (attribut `title`) ;
- autre navigateur (`localStorage`, aucun cookie) ;
- onglets (« au prochain affichage ») ;
- lecteur d'écran (attributs ARIA) ;
- bfcache (relecture du code) ;
- absence de flash (journal injecté avant chargement, animations réactivées par `reduireLesAnimations(false)`).

## Points de l'itération 1
- [C1] Résolu. `#synchroniser()` réaligne l'état et l'inertie même quand `data-menu` ne change pas. Elle est appelée par `connect`, `turbo:before-render`, `pageshow` et le passage de seuil. `testRG164FenetreAgrandieMenuOuvertPageUtilisable` prouve que la page est inerte avant l'agrandissement et plus rien d'inerte après, et que Tab atteint un élément de la page.
- [C2] Résolu. `testRG164RetourApresImporter` fait un vrai import (9 opérations), menu retenu fermé. Le journal donne `['ferme']` et aucune transition.
- [C5] Résolu. `testRG163TabReste` exige en plus que les quatre liens et le champ « Thème » soient parcourus. Une sélection qui sortirait du menu sans revenir ferait échouer le test.
- [C8] Résolu. Les messages de `tests/Functional/ThemeTest.php` parlent du menu latéral.

## À corriger
Aucun.

## Remarques non bloquantes
- [C3] Panneau d'un import ouvert : l'état du menu après la fermeture n'est pas vérifié. Le risque est faible : c'est le même `<dialog>` modal et le même `panneau_controller` que le panneau d'une ligne, qui est testé, et Tab est vérifié dans `PanneauImportTest`.
- [C4] Le défilement « au doigt » de la page derrière le menu ouvert n'est pas essayé, seule la molette l'est.
- [C6] Le contraste de l'icône du bouton et du contour de sélection des liens du menu n'est pas mesuré directement. Ce sont les mêmes couleurs que `.theme select`, qui est mesuré.
- [C7] Le chemin bfcache (`pageshow` avec `persisted`) n'est exercé par aucun test.
- [C9] `tests/Navigateur/MenuLateralTest.php` :
  - l. 650 : le TestDox de `testRG164RetourApresLesActions` annonce encore « Importer », alors que le test ne joue qu'« Actualiser les cours ». L'import est couvert par `testRG164RetourApresImporter`.
  - l. 670 et 692 (5 occurrences dans le fichier) : `\x27` dans une chaîne PHP entre apostrophes s'affiche tel quel (« l\x27état »). Il faut écrire `\'`.
  - Ce sont des défauts de libellé, les tests eux-mêmes sont corrects.

## Écarts fonctionnels
Aucun.
