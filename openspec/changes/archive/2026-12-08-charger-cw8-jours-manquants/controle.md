# Contrôle — charger-cw8-jours-manquants (itération 1)

**Verdict : CONFORME**

## Preuves
- composer quality : code de sortie 0 — lint (container, YAML, Twig, mapping Doctrine) OK, PHP-CS-Fixer 0 fichier à corriger sur 228, PHPStan max « No errors », PHPUnit OK (1580 tests, 6069 assertions, 3 min 53 s).
- Tests navigateur ciblés : `composer test:navigateur -- --filter 'testRG77ActualisationEtImport|testRG78MessagePendantRechercheEtTris|testRG78DisparitionDuMessage|testRG91ChoixPendantUnTriAvecUnMessage|testRG92PassageDUnePageALAutre|testRG120LigneQuiRetrouveUnCours'` : OK (7 tests, 49 assertions, 40 s). Motif suffisant : aucune page, aucun `assets/` ni contrôleur Stimulus touché ; seule la doublure `HistoriqueCw8EnMemoire`, partagée avec `NavigateurTestCase`, change. Le motif couvre tous les tests navigateur qui cliquent sur « Actualiser les cours » (`#formulaire-actualisation button` : ThemeTest l. 84 et 359, TriRechercheListeTest l. 395, 431, 442 et `actualiser()`), et leur passage prouve que la table `etat_historique_cw8` existe dans `app_test_navigateur`.
- openspec validate --strict : « Change 'charger-cw8-jours-manquants' is valid », code 0.
- Tâches : 17/17 cochées (`openspec instructions apply` : « All tracked tasks are complete »).
- Migration `Version20261208181005` : `up()` = `CREATE TABLE etat_historique_cw8`, aucune donnée insérée ; `down()` = `DROP TABLE etat_historique_cw8`, inverse exact (réversible). Appliquée sur `app` et `app_test` (`doctrine:migrations:list`). `migrate prev` non rejoué par le contrôle (pas de modification de base).

## Couverture
Scénarios : 6/6 ; cas limites : 31/31.

Aucun manque. Tous les tests cités sont dans `tests/Functional/HistoriqueCw8Test.php`, `tests/Unit/Cours/PlanHistoriqueCw8Test.php`, `tests/Unit/Cours/RuptureHistoriqueCw8Test.php`, `tests/Unit/Cours/YahooHistoriqueCw8Test.php` et `tests/Functional/EtatHistoriqueCw8Test.php` ; chacun cite sa RG et vérifie les périodes demandées, les cours conservés, les messages et la date du rechargement.

Points vérifiés en plus :
- Atomicité RG-160 : aucune écriture avant la lecture de toutes les réponses ; écriture unique (cours et date) dans `Connection::transactional()` ; `testRG160RechargementEnEchec` vérifie que ni le présent ni la remontée ne sont conservés, que le cours de la ligne l'est, le message RG-107, la date inchangée et la rupture redétectée au clic suivant.
- Non-régression RG-101 à RG-112 : `SerieCw8`, `ComparaisonCw8`, `CoursCw8Repository::serie()` et `Portefeuille` hors du diff ; la suite existante passe.

## À corriger
Aucun.

## Remarques non bloquantes
- [C1] `tests/Double/HistoriqueCw8EnMemoire.php` — `design.md` (D6) prévoit une doublure qui « ne rend que les cours de la période » ; elle rend tous les cours définis, quelle que soit la période (docblock explicite). Pas d'effet sur la couverture : les scénarios fixent la réponse de chaque demande, et le filtre du présent est prouvé par `testRG106CoursAnterieursJamaisModifies`. Il faut quand même noter cet écart dans `design.md` ou aligner la doublure.
- [C2] `tests/Unit/Cours/PlanHistoriqueCw8Test.php::presentDemande` — le cas « dernier cours un vendredi, actualisation le dimanche » garde le jour même au mardi 08/12/2026 : il ne teste pas un dimanche. La vraie preuve est `HistoriqueCw8Test::testRG106VendrediPuisDimanche`, avec une horloge réglée au 06/12/2026. Le libellé du test unitaire induit en erreur.
- [C3] `src/Cours/ActualisationCw8.php` (`terminerCourant`) — si la réponse du présent ne contient que des jours antérieurs au dernier jour conservé, le filtre la vide : rien n'est écrit et aucun avertissement RG-107 n'est rendu. Ce cas ne peut pas arriver avec Yahoo, puisque `period1` = dernier jour conservé à 00:00 heure de Paris et que les barres sont horodatées à l'ouverture. Simple mention.
- [C4] `src/Entity/EtatHistoriqueCw8.php` — `getId()` et `getDernierRechargementComplet()` ne sont jamais appelés. L'entité ne sert qu'au mapping, la lecture et l'écriture passant par SQL direct comme le prévoit D1. Ces deux accesseurs pourraient être supprimés.

## Écarts fonctionnels
Aucun.
