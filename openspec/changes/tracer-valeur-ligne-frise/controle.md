# Contrôle — tracer-valeur-ligne-frise (itération 3)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0. CS 0/276, PHPStan niveau max « No errors », PHPUnit OK (1893 tests, 7249 assertions).
- Tests navigateur ciblés : `TEST_TOKEN=_navigateur php bin/phpunit --testsuite navigateur --filter 'FriseLigneTest'`, lancé 2 fois, OK les 2 fois (20 tests, 136 assertions). `ThemeTest` (28 tests), `PanneauLigneTest` (25) et `PortefeuilleActuelTest` (52) étaient verts à l'itération 2. Depuis, seuls `ValeurDeLaLigne.php` (calcul côté serveur), des tests et `design.md` ont changé : rien dans `assets/`.
- openspec validate --strict : valide.
- Tâches : 41/41 cochées.
- Aucun `@phpstan-ignore`, aucune baseline, aucun cast ni `@var` de contournement (relus à l'itération 2, rien d'ajouté depuis).

## Couverture
Scénarios : 18/18 ; cas limites : 123/123.

Aucun manque.

## Points des itérations précédentes
- [C1] Résolu (itération 2). La clôture est ramenée à 7 chiffres significatifs avant reconstitution, ce qui reste dans la précision de la source. D1 est aligné.
- [C2], [C3], [C4], [C5], [C8], [C9], [C10] Résolus (itération 2).
- [C12] Clos : le cas limite RG-180 a été reformulé par l'analyste.
- [C14] Résolu. Le contrôle RG-178 du taux porte sur le jour du cours retenu pour le premier jour de détention (`ValeurDeLaLigne.php:60-66`). Le message reste daté du premier jour de détention. Tests `FriseLigneValeurTest::testRG178TauxAbsentAuJourDuCoursRetenu` et `ValeurLigneFriseTest::testRG178TauxAbsentAuJourDuCoursRetenu`, sur le scénario de la sonde du contrôleur.

  Le raisonnement du développeur (aucun autre chemin de `valeur()` ne lève la `LogicException`) est vérifié de deux façons :
  - par lecture : `valeur()` n'est appelé que pour des jours compris entre le premier jour de détention et la fin de la courbe, à quantité positive. `jourAu()` est croissant, donc un cours existe pour tous ces jours. Le taux, lu au plus tard à un jour postérieur ou égal à `jourCoursDebut`, existe aussi. Les taux (CSV filtré sur > 0) et les ratios (contrôlés à la lecture et en base) ne sont jamais nuls.
  - par sonde : un balayage aléatoire de 1 500 cas, lancé hors du dépôt, donne 0 exception (710 courbes tracées, 790 non tracées avec message). Il couvre des achats, des ventes, des dividendes et des divisions à des dates quelconques, des trous de cotation de 2 à 40 jours, des séries de taux à trous commençant avant ou après le premier achat, et des divisions publiées. La sonde de l'itération 2 rend désormais « Taux de change USD inconnu au 20/01/2025 : la valeur de la ligne n'est pas tracée. ».
- [C15] Résolu : `design.md` aligné (D1 : 7 chiffres significatifs ; D8 : taux au jour du cours retenu).
- [C16] Résolu : le commentaire de `testRG179DivisionSansRatio` dit « la courbe est tracée de nouveau ».

## À corriger
Aucun.

## Remarques non bloquantes
- [C6] Ouverte. Une remontée vide après filtrage sur la période déclenche une recherche par code ISIN puis un second historique complet. C'est un surcoût de demandes à Yahoo, au plus une fois tous les 91 jours par ligne en attente (RG-186). Aucun effet sur les données ni sur les chiffres.
- [C7] Ouverte. Les index `IDX_…` sur `ligne_id` de `cours_ligne` et `division_cours_ligne` font doublon avec la clé primaire `(ligne_id, jour)` (D2). Cela ne coûte que de la place et du temps d'écriture.

## Écarts fonctionnels
Aucun.
