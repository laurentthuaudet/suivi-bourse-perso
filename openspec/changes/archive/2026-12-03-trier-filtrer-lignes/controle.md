# Contrôle — trier-filtrer-lignes (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0, relancé par le coordinateur : 708 tests, 2481 assertions. Les tests unitaires et fonctionnels du changement ont été relancés par le contrôleur : 219 tests, verts.
- composer test:navigateur : 181 tests, 787 assertions, à vert selon le coordinateur. La suite n'a pas été relancée en entier, mais les tests navigateur ciblés ont été relancés pour les mutations ci-dessous.
- openspec validate trier-filtrer-lignes --strict : valide ; `--all --strict` : 6 passés, 0 en échec.
- Tâches : 28/28 cochées.
- Mutations rejouées par le contrôleur (fichiers restaurés ensuite, empreintes vérifiées). Toutes sont tuées :
  - Collator TERTIARY et SECONDARY au lieu de PRIMARY (C3) ;
  - RG-78 : message non restitué après une recherche (`testRG78MessagePendantRechercheEtTris`) ;
  - RG-78 : copie de page non vidée avant « Précédent » (`testRG78DisparitionDuMessage`) ;
  - RG-71 : pas de focus sur « Instrument » après « Rétablir », puis pas de repli sur le champ quand le tableau est masqué (`testRG71FocusApresRetablir`) ;
  - C1 : bouton par défaut retiré (`testRG73EntreeAvecJavaScript` et `testRG73EntreeSansJavaScript`).
  - Itération 1 : 21 mutants tués sur 22 ; le survivant (C3) est maintenant tué.

## Couverture
Scénarios : 16/16 ; cas limites : 57/57.

Aucun manque.

## Points de l'itération 1
- [C1] Résolu : Entrée dans le champ testée avec JavaScript (délai de saisie coupé, tri et focus conservés) et sans JavaScript (`Emulation.setScriptExecutionDisabled`).
- [C2] Résolu par RG-71 révisée (focus sur « Instrument », sur le champ si le tableau est masqué), testée.
- [C3] Résolu : `TriLignesTest` couvre les noms qui ne diffèrent que par la casse ou un accent ; le mutant est tué.
- [C4] Résolu avec JavaScript : les paramètres vides sont retirés de l'adresse. Sans JavaScript, `q=` reste dans l'adresse d'un tri lancé champ vide. C'est acceptable : l'état lu est juste (aucun filtre), c'est seulement l'adresse qui l'affiche, et le parcours sans JavaScript est un mode de secours.
- [C5] Conforme, sans changement.
- [C6] Sûreté : toujours vérifiée. Le message est restitué par `innerHTML` à partir du DOM déjà échappé par Twig, sans donnée nouvelle ; aucun risque d'injection.
- [C7] Pas de régression sur RG-61 à RG-68 (suite navigateur à vert).
- [E1] Tranché par l'analyste (RG-78) et implémenté. Les tests couvrent les cas suivants :
  - le message reste à l'identique pendant la recherche, le tri, l'absence de résultat, « Effacer » et « Rétablir » ;
  - il n'est ni dupliqué ni annoncé de nouveau (aucune zone annoncée sur `#messages`) ;
  - il disparaît au rechargement, par « Lignes » et par une ligne puis « Précédent » ;
  - il disparaît aussi sans JavaScript ;
  - le message RG-37 et le compte rendu d'import se comportent de la même façon.

## À corriger
Aucun.

## Remarques non bloquantes
- [C8] `templates/ligne/liste.html.twig`. « Rétablir l'ordre par défaut » est devenu un lien dont l'adresse est calculée au dernier affichage. Si l'utilisateur tape dans le champ puis clique sur « Rétablir » avant la réponse du serveur (réseau lent, ou moins de 250 ms après la frappe), le texte tapé mais pas encore appliqué est perdu : la recherche affichée revient à la précédente. Constaté à la lecture du code, non reproduit. Correction possible : construire l'adresse à partir de la valeur courante du champ dans `retablir()`.
- [C9] « Rétablir l'ordre par défaut » et « Effacer la recherche » sont des liens qui ont l'apparence de boutons. Entrée les active, Espace non. RG-71 et RG-75 ne demandent rien sur ce point.

## Écarts fonctionnels
Aucun.
