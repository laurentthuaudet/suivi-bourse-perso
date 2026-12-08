## 1. Schéma : date du dernier rechargement complet (RG-159, RG-160)

- [x] 1.1 Créer l'entité `EtatHistoriqueCw8` (table `etat_historique_cw8`, `id` non généré fixé à 1, `dernier_rechargement_complet` DATE nullable) et son repository en SQL direct (`INSERT … ON CONFLICT (id) DO UPDATE`, lecture ; absence de rangée = jamais rechargé), utilisable dans une transaction commune avec `CoursCw8Repository::remplacer()` (RG-159)
- [x] 1.2 `php bin/console make:migration`, relire la migration (`CREATE TABLE`, aucune donnée insérée), vérifier `down()` = `DROP TABLE`, tester `migrate`, `migrate prev`, `migrate` ; appliquer sur `app`, `app_test`, `app_test_navigateur` (RG-159)
- [x] 1.3 Test fonctionnel du repository : lecture sans rangée = null ; écriture puis relecture ; deuxième écriture remplace sans doublon (RG-159)

## 2. Planification pure `PlanHistoriqueCw8` (RG-106, RG-158, RG-159)

- [x] 2.1 Créer `PlanHistoriqueCw8` (valeur sans dépendance : plus ancienne opération, plus ancien et dernier jour conservés, date du dernier rechargement complet, jour même de Paris) rendant Rien / Complet / Courant (présent et remontée éventuelle), avec la marge de 14 jours retranchée par le plan pour « dernier jour coté au plus tard » (complet, remontée), pas pour le présent ; calcul des 90 jours en dates UTC `diff()->days` (RG-106, RG-158, RG-159)
- [x] 2.2 Tests unitaires `tests/Unit/Cours/PlanHistoriqueCw8Test.php`, un `#[DataProvider]` par règle :
  - RG-106 : dernier cours conservé du jour même (présent = ce jour seul) ; vendredi conservé, dimanche (présent depuis le vendredi) ; aucun cours conservé = Complet depuis la plus ancienne opération − marge (scénario « Première actualisation », CA) ; aucune opération = Rien, cours conservés ou non ; scénario « Actualisation suivante » (du 02/12 au 08/12/2026)
  - RG-158 : opération le jour même du plus ancien cours = pas de remontée ; opération samedi, plus ancien cours lundi suivant = remontée depuis le vendredi précédent (marge) jusqu'à la veille du lundi ; opération exclue comprise (la date fournie est déjà celle de `plusAncienneDate()`) ; opération antérieure à la cotation (05/01/2009 vs 16/06/2009) = remontée à chaque fois ; scénario « Import d'une opération plus ancienne » (15/05/2019 → 30/01/2020) ; remontée due en même temps qu'un complet = un seul plan Complet, pas de demande séparée
  - RG-159 : jamais daté = Complet ; exactement 90 jours = Courant ; 91 jours = Complet ; aucun cours conservé avec rechargement daté récent = Complet ; aucune opération = Rien, date inchangée ; scénario 05/09/2026 → 08/12/2026 (94 jours) et prochain rechargement le 09/03/2027 (08/03/2027 = pas de rechargement) ; passage à l'heure d'été/hiver sans effet sur le décompte

## 3. Règle de rupture (RG-160)

- [x] 3.1 Méthode statique pure de détection de rupture : `|obtenu − conservé| × 5 > conservé`, obtenu arrondi à 4 décimales (RG-160)
- [x] 3.2 Test unitaire `#[DataProvider]` : écart 25 % à la baisse et à la hausse = rupture ; 20 % exactement = pas de rupture ; 20,01 % = rupture ; scénario 600,00 → 60,00 = rupture ; cours identique = pas de rupture (RG-160)

## 4. Fournisseur Yahoo : période explicite (RG-106, RG-158)

- [x] 4.1 `FournisseurHistoriqueCw8::demander(\DateTimeImmutable $du, ?\DateTimeImmutable $au = null)` ; `YahooHistoriqueCw8` : `period1` = `$du` à 00:00 Paris, `period2` = `$au` à 00:00 Paris ou maintenant + 1 jour, suppression de la marge interne de 14 jours (RG-106, RG-158)
- [x] 4.2 Étendre `tests/Unit/Cours/YahooHistoriqueCw8Test.php` (`MockHttpClient`, `MockClock`) : `period1`/`period2` avec et sans `$au`, sans marge interne ; réponse vide, sans `timestamp` ou 404 = null (remontée avant la cotation, échec silencieux) (RG-106, RG-107, RG-158)
- [x] 4.3 Enrichir la doublure `tests/Double/HistoriqueCw8EnMemoire` : enregistre chaque période demandée (`du`, `au`), ne rend que les cours de la période, accepte un scénario par demande (succès, échec, cours différents d'une demande à l'autre) ; adapter les assertions existantes sur `demandes()` (RG-106 à RG-160)

## 5. Orchestration `ActualisationCw8` (RG-106, RG-107, RG-158, RG-159, RG-160)

- [x] 5.1 Créer `ActualisationCw8` : `lancer()` (lit l'état, construit le plan, lance présent et remontée/complet avant les lignes) et `terminer(): ?string` (lit les réponses, filtre le présent aux jours >= dernier jour conservé, détecte la rupture, lance le complet séquentiel si besoin, écrit dans `Connection::transactional()` cours et date, rend l'avertissement RG-107) ; déléguer depuis `ActualisationCours` sans changer son rôle pour les lignes (RG-106, RG-107, RG-158, RG-159, RG-160)
- [x] 5.2 Tests fonctionnels `tests/Functional/HistoriqueCw8Test.php` (adapter les existants à la nouvelle doublure, `Clock::set(new MockClock(...))`), un test par règle citant RG et CA :
  - RG-106 : dernier cours du jour même remplacé ; vendredi/dimanche remplacé sans message ; réponse sans le dernier jour mais avec des jours suivants = obtenus conservés, dernier jour inchangé, sans message ; réponse sans aucun cours = RG-107 ; aucune opération avec cours conservés = rien récupéré, cours conservés ; cours antérieurs au dernier jour jamais modifiés même corrigés par Yahoo ; jour manquant au milieu non comblé ; scénarios « Première actualisation » et « Actualisation suivante » ; jour même = jour de Paris
  - RG-158 : réponse de remontée contenant des jours déjà conservés = remplacés ; remontée en échec + présent obtenu = présent conservé, aucun message, retentée au clic suivant ; remontée obtenue + présent en échec = remontée conservée et message RG-107 ; opération antérieure à la cotation = redemandée à chaque clic, aucun message, « Cours du CW8 inconnu au 05/01/2009 » (RG-104) ; plus ancienne opération exclue comptée ; scénario « Import d'une opération plus ancienne »
  - RG-159 : jamais daté = complet ; 90 jours = pas de rechargement, 91 jours = rechargement ; complet en échec = cours inchangés, message RG-107, date inchangée, retenté au clic suivant ; complet partiel = cours conservés et date mise à jour ; cours conservé pour un jour absent du complet = conservé, jamais supprimé ; aucun cours conservé avec rechargement daté = complet et date mise à jour ; aucune opération = date inchangée ; scénario « Cours ancien corrigé par la source » (nouvelle date, pas de rechargement avant le 09/03/2027)
  - RG-160 : écart 25 % = complet dans la même actualisation ; 20 % exactement = pas de rechargement, 20,01 % = rechargement ; hausse et baisse ; réponse sans le dernier jour conservé = pas de comparaison, pas de rechargement ; complet déjà dû = un seul rechargement ; complet déclenché en échec = aucun cours du CW8 (présent, remontée) conservé, cours des lignes conservés, message RG-107, date inchangée, rupture redétectée au clic suivant ; complet déclenché réussi = date du jour, RG-159 repart de zéro, aucun message ; scénario « Historique réécrit par la source » (600,00 → 60,00)
  - RG-107 : échec jusqu'au jour même sans aucun cours conservé = « Cours indisponible pour le CW8 : aucun cours connu. » ; avec cours conservés = « dernier cours connu du <date> conservé » (scénario) ; échec de la seule remontée sans message ; ordre des avertissements après celui des lignes (existant)
- [x] 5.3 Test fonctionnel de non-régression : les calculs de comparaison au CW8 (RG-101 à RG-105, RG-108, RG-112) et leurs résultats sont inchangés (suite existante inchangée et verte)

## 6. Tests navigateur ciblés

- [x] 6.1 Aucune page, aucun contrôleur Stimulus ni `assets/` touchés ; la doublure `HistoriqueCw8EnMemoire` est partagée avec `NavigateurTestCase` : lancé `composer test:navigateur -- --filter 'testRG77ActualisationEtImport|testRG78MessagePendantRechercheEtTris|testRG78DisparitionDuMessage|testRG91ChoixPendantUnTriAvecUnMessage|testRG92PassageDUnePageALAutre|testRG120LigneQuiRetrouveUnCours'` (les tests qui passent par « Actualiser les cours » ; 7 tests verts) pour vérifier que la doublure modifiée ne les casse pas ; noter le motif, le résultat et la durée dans le rapport

## 7. Qualité et validation

- [x] 7.1 `composer quality` vert (lint, cs, PHPStan max sans ignore, tests) ; relancer chaque étape en échec jusqu'au vert
- [x] 7.2 `openspec validate charger-cw8-jours-manquants --strict` vert
- [x] 7.3 Relecture finale : chaque scénario des deltas et chacun des 31 cas limites de la proposition est couvert par un test qui cite sa RG ; aucun `dump()`/TODO ; écarts au design signalés dans le rapport
