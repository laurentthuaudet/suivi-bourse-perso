## 1. Schéma de données (D1, D5 — RG-106)

- [x] 1.1 Créer l'entité `App\Entity\CoursCw8` (`id` technique, `jour` `DATE_IMMUTABLE` à contrainte unique, `cloture` `DECIMAL(14, 4)`) et `CoursCw8Repository` (squelette) (RG-106)
- [x] 1.2 Générer la migration (`make:migration`), la relire : `up` = création de `cours_cw8` avec index unique sur `jour`, `down` = suppression de la table ; aucune reprise de données (RG-106)
- [x] 1.3 Appliquer la migration sur `app`, puis `--env=test`, puis `--env=test` avec `TEST_TOKEN=_navigateur` (sans supprimer ni recréer de base) ; vérifier le retour arrière par `migrate prev` puis re-migrer sur `app` seulement (RG-106)

## 2. Dépôt des cours du CW8 (D1 — RG-106)

- [x] 2.1 `CoursCw8Repository::remplacer(array<string, Number>)` : une seule requête `INSERT … ON CONFLICT (jour) DO UPDATE` via paramètre JSON, clôture arrondie à 4 décimales (RG-106)
- [x] 2.2 `CoursCw8Repository::serie(): SerieCw8` (une requête DBAL, triée par jour) et `dernierJour(): ?\DateTimeImmutable` (RG-106, RG-107)
- [x] 2.3 `OperationRepository::plusAncienneDate(): ?\DateTimeImmutable` : `MIN(date)` sans filtre d'exclusion (RG-106)

## 3. Source : historique Yahoo (D2 — RG-106, RG-107)

- [x] 3.1 Extraire `lire()` et `chemin()` de `YahooFournisseurCours` dans `ReponseYahoo` sans changer son comportement (tests existants verts) (RG-106)
- [x] 3.2 Interface `App\Cours\FournisseurHistoriqueCw8` (`demander(\DateTimeImmutable $depuis)` rend une attente lisible) et implémentation `YahooHistoriqueCw8` : `CW8.PA`, `period1` = jour − 14 jours à minuit Europe/Paris, `period2` = maintenant + 1 jour, `interval=1d`, jamais `range`, `max_duration` 10 s (RG-106)
- [x] 3.3 Lecture : jour obtenu dans le fuseau `exchangeTimezoneName`, clôture nulle ou non positive ignorée, devise autre que l'euro rejetée ; `null` si injoignable, HTTP en erreur, JSON illisible, délai dépassé ou aucun cours exploitable (RG-107)

## 4. Calcul : série et comparaison (D4 — RG-101 à RG-105, RG-108, RG-95)

- [x] 4.1 `App\Performance\SerieCw8` (immuable, `coursAu(\DateTimeImmutable): ?Number` par recherche dichotomique du dernier jour ≤ jour demandé, `null` avant le premier cours) (RG-101)
- [x] 4.2 `App\Performance\ComparaisonCw8` (fonctions pures, BcMath échelle 12) : parts par flux (négatif achète, positif vend, solde négatif permis), flux de fin = parts × cours à la date de valorisation, `Xirr::calculer` ; résultat `performance: ?float` et `jourSansCours: ?\DateTimeImmutable` (RG-101, RG-102, RG-104)
- [x] 4.3 `CalculPerformance::ligne()` conserve les flux d'opérations retenues séparément de la valeur actuelle (`PerformanceLigne::fluxOperations`) ; `ComparaisonCw8::ligne(PerformanceLigne, SerieCw8)` reste pure et séparée de `CalculPerformance` (écart au design D4, qui passait la série à `CalculPerformance` : aucune signature existante n'est modifiée) ; date de valorisation = date de la valeur actuelle ou dernier flux retenu si soldée, ordre des « — » : performance de la ligne « — » → cours manquant → sans solution (RG-102, RG-104, RG-95)
- [x] 4.4 `ComparaisonCw8::portefeuille()` : un seul placement sur les flux retenus de toutes les lignes, valorisation à la valeur actuelle la plus récente sinon dernier flux retenu ; « — » seulement pour performance annualisée « — », cours manquant ou sans solution ; une ligne entièrement exclue ou sans solution propre n'empêche pas le calcul (RG-105, RG-108)
- [x] 4.5 Écart (RG-103) calculé sur les valeurs non arrondies puis arrondi à 1 décimale, exposé aux gabarits ; `Portefeuille::lignes()` et `::panneau()` lisent la série, nouvelle méthode `Portefeuille::comparaisonCw8(lignes, chiffres)` utilisée par le contrôleur de la liste (au lieu de `chiffresCles`), `ResultatCw8` porte performance, écart et jour sans cours (RG-103, RG-105, RG-76)

## 5. Actualisation des cours (D3 — RG-106, RG-107)

- [x] 5.1 `ActualisationCours::actualiser()` : `plusAncienneDate()` ; `null` → aucune demande ni message ; sinon `demander()` avant le traitement des lignes (y compris sans ligne détenue), lecture après, `remplacer()` si cours obtenus (RG-106)
- [x] 5.2 Avertissement CW8 dans `ResultatActualisation` (« dernier cours connu du <date> conservé » ou « aucun cours connu »), affiché après le message RG-16 et après les avertissements des lignes ; historique partiel conservé sans avertissement ; le compteur « n sur total » ne compte que les lignes détenues (RG-107, RG-16)

## 6. Gabarits (RG-61, RG-76, RG-83, RG-102 à RG-105, RG-108)

- [x] 6.1 Panneau : tuile « CW8 à flux identiques » en 2e position après « Performance annualisée », pourcentage à 2 décimales selon RG-62, sous-ligne « Écart : <n> pts » (signe et couleur selon RG-103), « — » sans écart, sous-ligne « Cours du CW8 inconnu au <date> » seulement si un cours manque ; ligne soldée : cinq tuiles (RG-83, RG-102, RG-103, RG-104)
- [x] 6.2 Liste des lignes : sixième chiffre clé « CW8 à flux identiques » en dernière position, même présentation, inchangé par la recherche, absent sans ligne (RG-61, RG-76, RG-105, RG-108)
- [x] 6.3 Vérifier la grille des chiffres clés du panneau et de la liste avec six tuiles (RG-61, RG-83)

## 7. Doubles et jeu d'essai (D6)

- [x] 7.1 `tests/Double/HistoriqueCw8EnMemoire` (état statique remis à zéro, cours définis par le test et source disponible par défaut dans `TestFonctionnel`, mode indisponible, dates `depuis` enregistrées) et alias dans `config/services.yaml` (`when@test`) (RG-106, RG-107)
- [x] 7.2 `JeuDEssai` : aide qui remplit `cours_cw8` ; adapter les tests existants que le sixième chiffre clé ou la tuile supplémentaire modifient (RG-61, RG-83)

## 8. Tests unitaires (`tests/Unit/`)

- [x] 8.1 `SerieCw8Test` — RG-101 : jour coté, samedi, dimanche, jour férié (dernier jour coté avant), premier jour de la série utilisé, avant le premier cours `null`, série vide (RG-101, RG-104)
- [x] 8.2 `ComparaisonCw8Test` RG-101 (`#[DataProvider]`) : scénario achat puis dividende (2 parts puis 1,9 part), vente supérieure aux parts (solde négatif), transfert entrant comme achat, plusieurs flux le même jour dans les deux ordres (même résultat), division d'actions sans effet, parts fractionnaires sans arrondi ni frais, flux un week-end ou jour férié (RG-101)
- [x] 8.3 `ComparaisonCw8Test` RG-102 : scénario ligne détenue (10,00 %), scénario ligne soldée (parts finales -400,00 €, 10,00 %), valorisation au dernier cours conservé (05/12 valorisé au cours du 04/12), soldée valorisée à la date du dernier flux retenu avec parts positives, nulles ou négatives, performance négative (rouge), arrondie à 0,00 % (ni signe ni couleur, RG-62) (RG-102)
- [x] 8.4 Écart RG-103 : scénario 86,13 % et 16,74 % → « +69,4 pts » vert, écart négatif rouge, nul « 0,0 pts » sans couleur, calculé sur valeurs non arrondies (RG-103)
- [x] 8.5 `CalculPerformance` RG-104 : ligne détenue sans valeur actuelle, division sans ratio, ligne entièrement exclue, aucun cours conservé (date du plus ancien flux retenu), plus ancien flux avant le premier cours (scénario 05/01/2009 vs 16/06/2009), calcul sans solution (sans écart ni sous-ligne), performance de la ligne « — » mais calcul CW8 possible → « — » quand même (RG-104)
- [x] 8.6 `CalculPerformance::portefeuille` RG-105 : scénario 6,00 % / 8,00 % → « Écart : -2,0 pts », toutes lignes soldées (valorisation au dernier flux retenu), valeurs actuelles à dates différentes (la plus récente) (RG-105)
- [x] 8.7 `CalculPerformance::portefeuille` RG-108 : une ligne détenue sans valeur actuelle (« — »), flux retenu d'une ligne sans cours (date du plus ancien flux sans cours), performance annualisée « — » (valeur absente, division sans ratio, flux de même signe, sans solution), ligne entièrement exclue ignorée, ligne sans solution propre mais flux du portefeuille calculables, placement du portefeuille sans solution (RG-108)
- [x] 8.8 `YahooHistoriqueCw8Test` (`MockHttpClient`) : paramètres envoyés (`period1` = jour − 14 jours, `interval=1d`, pas de `range`), conversion de fuseau, clôture `null` ignorée, devise non euro rejetée, réponse vide, HTTP 500, JSON illisible, délai dépassé → `null` ; `YahooFournisseurCoursTest` inchangé et vert après extraction (RG-106, RG-107)

## 9. Tests fonctionnels (`tests/Functional/`)

- [x] 9.1 `HistoriqueCw8Test` (dépôt) : cours inséré, cours déjà conservé remplacé sans doublon (RG-106), `serie()` triée, `dernierJour()`, `plusAncienneDate()` exclues comprises (RG-106)
- [x] 9.2 `HistoriqueCw8Test` RG-106 : première actualisation (opération du samedi 01/02/2020 → historique demandé depuis le vendredi 31/01/2020 et ligne comparable), long week-end ou série de jours fériés, plus ancienne opération exclue comprise, aucune ligne détenue (CW8 quand même actualisé), aucune opération (rien demandé, aucun message), import d'opérations plus anciennes (complété à l'actualisation suivante, RG-104 d'ici là) (RG-106)
- [x] 9.3 `HistoriqueCw8Test` RG-107 : source indisponible avec historique conservé (« dernier cours connu du 28/11/2026 conservé »), sans historique (« aucun cours connu »), historique partiel conservé sans avertissement, cours des lignes obtenus mais CW8 indisponible (« Cours actualisés : n sur total. » suivi de l'avertissement) (RG-107)
- [x] 9.4 `ComparaisonCw8Test` (panneau) et `PanneauLigneTest` RG-83, RG-102 à RG-104 : six tuiles dans l'ordre pour une ligne détenue, cinq pour une soldée, valeur, écart signé et coloré, « — » avec sous-ligne « Cours du CW8 inconnu au <date> » (avant la première actualisation, flux du 05/01/2009), « — » sans sous-ligne (sans valeur actuelle, division sans ratio, entièrement exclue, sans solution) (RG-83, RG-102, RG-103, RG-104)
- [x] 9.5 `ComparaisonCw8Test` (liste), `ListeLignesTest` et `TriFiltreListeTest` RG-61, RG-76, RG-105, RG-108 : six chiffres clés dans l'ordre, scénario « Portefeuille moins performant que le CW8 », inchangé par la recherche (« sanofi »), absent sans ligne (message de RG-08), « — » et sous-ligne pour un cours manquant, « — » sans écart pour une ligne non valorisée, ligne entièrement exclue ignorée (RG-61, RG-76, RG-105, RG-108)
- [x] 9.6 `ExclusionOperationTest` RG-95 : exclure un achat change la performance CW8 de la ligne et du portefeuille, le réintégrer la rétablit (RG-95)

## 10. Qualité et clôture

- [x] 10.1 `composer test:navigateur` vert (panneau et liste à six tuiles) et ajout d'une assertion au test navigateur du panneau si nécessaire (RG-61, RG-83)
- [x] 10.2 Relire les cas limites de chaque RG de la proposition et vérifier un test pour chacun (RG-95, RG-101 à RG-108)
- [x] 10.3 `composer quality` vert (lint, cs, phpstan niveau max, phpunit), sortie vue
- [x] 10.4 `openspec validate comparer-au-cw8 --strict` vert, sortie vue
