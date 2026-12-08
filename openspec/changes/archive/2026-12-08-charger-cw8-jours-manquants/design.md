# Design

## Context

Motivation et périmètre : voir `proposal.md` (Why, What Changes). Règles : delta `specs/03-cours-en-ligne/spec.md` (RG-106, RG-107, RG-158, RG-159, RG-160).

État actuel du code :

- `ActualisationCours::actualiser()` lance **une** demande d'historique (`FournisseurHistoriqueCw8::demander($depuis)`, `$depuis` = `OperationRepository::plusAncienneDate()`), récupère ensuite le cours des lignes (appel bloquant `FournisseurCours::coursDes()`), `flush()` les lignes, puis lit la réponse du CW8 et l'écrit par `CoursCw8Repository::remplacer()` (un seul `INSERT … ON CONFLICT (jour) DO UPDATE`, atomique, sans ORM).
- `YahooHistoriqueCw8` construit `period1` = date demandée à minuit de Paris **moins 14 jours** (marge `MARGE` pour trouver le dernier jour coté au plus tard ce jour-là), `period2` = maintenant + 1 jour, `interval=1d`, délai propre `DUREE_MAX` = 10 s. La réponse est transformée en `array<'AAAA-MM-JJ', Number>` (jour dans le fuseau de la bourse), ou `null` si injoignable, illisible ou vide.
- Aucun état n'est conservé sur les demandes passées : rien ne permet aujourd'hui de savoir quand l'historique a été rechargé en entier.
- Tests : doublure `tests/Double/HistoriqueCw8EnMemoire` (rend tous les cours définis quelle que soit la date, enregistre la date demandée), branchée en `when@test` ; test unitaire de `YahooHistoriqueCw8` avec `MockHttpClient` et `MockClock` ; l'horloge des tests fonctionnels se fixe par `Clock::set(new MockClock(...))`, que le service `ClockInterface` relaie.

## Goals / Non-Goals

**Goals:**

- Décider, à partir de l'état conservé et de la date du jour, quelles demandes envoyer (présent, remontée, ou rechargement complet), dans une classe pure testable sans noyau.
- Conserver la date du dernier rechargement complet réussi, avec une migration réversible.
- N'écrire en base qu'une fois toutes les réponses du CW8 lues et la décision prise, dans une seule transaction (RG-160 : rien de conservé si le rechargement déclenché échoue).
- Garder les demandes courantes (présent, remontée) en parallèle de celles des lignes, comme aujourd'hui.

**Non-Goals:**

- Aucun changement des calculs de comparaison (`SerieCw8`, `ComparaisonCw8`, RG-101 à RG-105, RG-108, RG-112) ni de leur lecture (`CoursCw8Repository::serie()`).
- Pas de suppression de cours conservés, même absents d'un rechargement complet.
- Pas de verrou entre deux actualisations simultanées (voir Risques).
- Pas de nouvelle dépendance (ni `symfony/lock`, ni planificateur : le rechargement périodique est évalué au clic, pas par une tâche planifiée).

## Decisions

### D1 — Date du dernier rechargement complet : table d'état à une rangée

Retenu : entité `EtatHistoriqueCw8`, table `etat_historique_cw8`, une rangée unique (`id` fixé à 1, non généré) et une colonne `dernier_rechargement_complet DATE NULL` (jour de Paris). Lecture et écriture par le repository, en SQL direct comme `CoursCw8Repository` (`INSERT … ON CONFLICT (id) DO UPDATE`), pour pouvoir l'inclure dans la même transaction que l'écriture des cours. Absence de rangée = « jamais rechargé » (RG-159).

Alternatives écartées :

- **Table clé/valeur générique (`parametre`)** : valeur non typée (texte à reparser), sur-généralisation pour une seule donnée ; à reconsidérer si d'autres états techniques apparaissent.
- **Colonne sur `cours_cw8`** (date d'obtention par cours) : la date du dernier rechargement ne s'en déduit pas de façon fiable (un rechargement partiel compte comme fait, RG-159, alors que les jours non renvoyés garderaient une date ancienne) ; écrit ~4 500 dates à chaque rechargement pour rien.
- **Cache Symfony ou fichier dans `var/`** : perdu par `cache:clear`, hors transaction : un rechargement réussi pourrait ne pas être daté, ou l'inverse.

Type `DATE` plutôt que `TIMESTAMP` : la règle compte des jours calendaires de Paris (choix par défaut RG-159) ; une date évite toute conversion de fuseau à la lecture.

### D2 — Planification séparée de l'exécution

Nouvelle classe pure `PlanHistoriqueCw8` (valeur, sans dépendance), construite à partir de : plus ancienne opération, plus ancien et dernier jour conservés, date du dernier rechargement complet, jour même (Paris). Elle rend l'un des cas :

| Cas | Condition | Demandes |
|-----|-----------|----------|
| Rien | aucune opération | aucune |
| Complet | aucun cours conservé, ou jamais rechargé, ou `jour même − dernier rechargement > 90 jours` | une : de la plus ancienne opération (avec marge) au jour même |
| Courant | sinon | présent : du dernier jour conservé, inclus, au jour même ; plus remontée si plus ancienne opération < plus ancien cours conservé : de la plus ancienne opération (avec marge) à la veille du plus ancien cours conservé |

Le calcul des 90 jours se fait sur des dates « AAAA-MM-JJ » interprétées en UTC (`diff()->days`), pour éviter tout effet de changement d'heure. Contrôle de l'exemple du delta : 05/09/2026 → 08/12/2026 = 94 jours, rechargement ; 08/12/2026 + 90 jours = 08/03/2027 (pas de rechargement), 09/03/2027 = 91 jours (rechargement).

Le service d'orchestration `ActualisationCw8` (extrait d'`ActualisationCours`) offre deux temps : `lancer()` (lit l'état, construit le plan, lance les demandes) avant la récupération des lignes, puis `terminer(): ?string` (lit les réponses, détecte la rupture, écrit, rend l'avertissement RG-107). `ActualisationCours` garde son rôle et délègue. Alternative écartée : tout laisser dans `ActualisationCours`, déjà chargée des lignes ; la combinatoire (présent/remontée/complet/rupture × succès/échec) y serait testable seulement par des tests fonctionnels.

### D3 — Fournisseur : période explicite `[du, au]`

`FournisseurHistoriqueCw8::demander(\DateTimeImmutable $du, ?\DateTimeImmutable $au = null)` : `$au` null = jusqu'au jour même. La **marge de 14 jours** ne s'applique plus dans le fournisseur : c'est le plan qui la retranche quand la règle dit « dernier jour coté au plus tard le jour de … » (complet, remontée), et pas pour le présent (qui part exactement du dernier jour conservé, RG-106). Le fournisseur reste un simple traducteur vers Yahoo.

Construction des paramètres Yahoo (API `v8/finance/chart`, `interval=1d`, jamais `range`) :

- `period1` = `$du` à 00:00 Europe/Paris (timestamp Unix). Les barres quotidiennes de CW8.PA sont horodatées à l'ouverture (≈ 09:00 Paris), donc le jour `$du` est inclus.
- `period2` = `$au` à 00:00 Europe/Paris (borne exclue en pratique : la barre de `$au` commence après), ou, sans `$au`, maintenant + 1 jour (comportement actuel).
- Remontée : `$au` = plus ancien jour conservé, donc la demande s'arrête à sa veille (RG-158).

Filtrage côté application, pour ne pas dépendre de l'exactitude des bornes de Yahoo :

- réponse du présent : seuls les jours `>= dernier jour conservé` sont gardés (RG-106 : les jours antérieurs ne sont jamais modifiés hors remontée et rechargement) ;
- réponse de la remontée : gardée telle quelle (cas limite : un jour déjà conservé renvoyé est remplacé).

### D4 — Ordre des demandes et rupture (RG-160)

1. `lancer()` : présent et remontée (ou complet) partent ensemble, avant les lignes, et progressent pendant `coursDes()` comme aujourd'hui (HttpClient asynchrone, délai propre de 10 s chacun).
2. `terminer()` après les lignes : lecture du présent ; si la réponse contient le dernier jour conservé et que `|obtenu − conservé| × 5 > conservé` (équivalent à « > 20 % », sans division ni arrondi intermédiaire ; obtenu arrondi à 4 décimales comme à l'écriture), une demande complète part, **séquentiellement**, et est lue.
3. Résultat :
   - rupture + complet réussi : on écrit le complet seul (il couvre présent et remontée) et la date du jour ;
   - rupture + complet en échec : on n'écrit **rien** du CW8 (ni présent, ni remontée), date inchangée, avertissement RG-107 ;
   - sans rupture : on écrit la remontée si obtenue, le présent si obtenu ; avertissement RG-107 seulement si le présent a échoué ;
   - plan « Complet » : on écrit si obtenu et on date ; sinon avertissement RG-107, date inchangée.

Alternative écartée : lire le présent avant `coursDes()` pour lancer un éventuel complet en parallèle des lignes. Cela ajouterait la latence du présent à chaque actualisation pour gagner du temps dans un cas rare (réécriture de l'historique).

### D5 — Atomicité de l'écriture

Aucune écriture n'a lieu avant que toutes les réponses du CW8 soient lues et la décision prise : RG-160 est garanti par construction (rien à annuler). L'écriture finale (un ou deux `remplacer()` et la mise à jour de la date) est enveloppée dans `Connection::transactional()` : les cours et la date du rechargement sont cohérents même si une requête échoue en cours de route (pas de date avancée sans les cours, ni l'inverse). Les cours des lignes restent écrits par leur propre `flush()`, indépendamment du CW8, comme aujourd'hui.

`remplacer()` peut recevoir deux tableaux fusionnés (`$remontee + $present`, clés distinctes ou identiques : la valeur du présent gagne) pour une seule requête ; même volume que l'actuel au pire (~4 500 jours en JSON).

### D6 — Testabilité

- **Plan** : tests unitaires de `PlanHistoriqueCw8` (sans noyau) pour tous les cas limites de dates : 90/91 jours, opération le jour du plus ancien cours, samedi/lundi, exclues comprises (fournie par `plusAncienneDate()`, déjà testée), aucune opération.
- **Rupture** : la règle des 20 % dans une méthode statique pure, testée aux bornes (20 % exactement, 20,01 %, hausse et baisse).
- **Yahoo** : `YahooHistoriqueCw8Test` étendu (`MockHttpClient`, `MockClock`) pour `period1`/`period2` avec et sans `$au`, et sans la marge interne.
- **Orchestration et RG-107** : tests fonctionnels avec `Clock::set(new MockClock(...))` et une doublure `HistoriqueCw8EnMemoire` enrichie : elle enregistre chaque période demandée (`du`, `au`), ne rend que les cours de la période, et accepte un scénario par demande (succès, échec, ou cours différents d'une demande à l'autre pour simuler une réécriture puis l'échec ou le succès du rechargement). Les assertions existantes sur `demandes()` (une date) sont à adapter à la nouvelle forme.
- La table `etat_historique_cw8` est remise à son état initial par la transaction annulée de chaque test (DAMA, `TestFonctionnel`) ; la transaction de D5 y devient un point de sauvegarde imbriqué, sans effet sur ce mécanisme.

## Risks / Trade-offs

- [Latence en cas de rupture : la demande complète part après la lecture du présent, l'actualisation peut durer jusqu'à ~10 s de plus] → cas rare (division des parts du fonds) ; délai borné par `DUREE_MAX`. Le cas courant devient plus rapide (quelques jours au lieu de ~4 500).
- [Deux demandes Yahoo au lieu d'une quand une remontée est due, dont une répétée à chaque clic tant qu'une opération précède la cotation du CW8 (transfert du 05/01/2009)] → demande très courte (≈ 6 mois) ; elle ne fait que remplacer une demande de 17 ans. Risque de limitation de débit par Yahoo (HTTP 429) non accru par rapport à l'existant.
- [Yahoo renvoie, pour une période sans séance (remontée avant la cotation), une réponse sans `timestamp` ou une erreur 404] → déjà lue comme `null` par `YahooHistoriqueCw8::cours()` ; pour la remontée, échec silencieux (RG-107).
- [Faux positif de rupture : un cours lu en pleine séance s'écarte rarement de 20 % de sa clôture] → au pire un rechargement complet de plus, sans perte ; seuil décidé par le donneur d'ordre.
- [Faux négatif : une réécriture partielle de l'historique qui laisse le dernier jour inchangé] → non détectée, corrigée au rechargement périodique (≤ 90 jours) ; contrepartie acceptée (proposition).
- [Deux actualisations simultanées (deux onglets)] → écritures idempotentes (`ON CONFLICT`), dernière date écrite gagnante ; au pire un rechargement complet en double. Un seul utilisateur : pas de verrou.
- [Effet de bord sur d'autres capacités] → `Portefeuille` ne fait que lire `cours_cw8` (`serie()`), inchangé ; aucune autre écriture dans `cours_cw8`.
- [Doctrine : `doctrine:schema:validate --skip-sync`] → l'entité `EtatHistoriqueCw8` doit être mappée (id non généré) pour que la table ne soit pas vue comme orpheline par `make:migration`.

## Migration Plan

1. Migration générée par `make:migration` : `CREATE TABLE etat_historique_cw8 (id INT NOT NULL, dernier_rechargement_complet DATE DEFAULT NULL, PRIMARY KEY (id))` ; `down()` : `DROP TABLE etat_historique_cw8`. Aucune donnée insérée : l'absence de rangée vaut « jamais rechargé », la première actualisation recharge tout, comme aujourd'hui (proposition, Impact > Données).
2. Aucune reprise de `cours_cw8`, qui ne change pas.
3. Retour arrière : `doctrine:migrations:migrate prev` puis code précédent ; seule la date est perdue, sans conséquence (le code précédent recharge tout à chaque clic). Réappliquer la migration provoque un rechargement complet au clic suivant, sans perte.
4. Appliquer sur les trois bases (`app`, `app_test`, `app_test_navigateur`) selon `CLAUDE.md`.

## Open Questions

Aucune question bloquante. Deux précisions de rédaction pour l'analyste (niveau 2 ou 3, sans effet sur l'approche) :

- RG-160 « aucun cours obtenu lors de cette actualisation n'est conservé » : le design l'applique aux seuls cours du CW8 ; les cours des lignes (RG-16) restent enregistrés. Préciser « aucun cours du CW8 » lèverait l'ambiguïté (niveau 3).
- Cours du CW8 tous absents alors qu'un rechargement complet est daté (non atteignable par l'application, seulement par une intervention manuelle en base) : le design traite ce chargement depuis la plus ancienne opération comme un rechargement complet et met la date à jour (niveau 2).
