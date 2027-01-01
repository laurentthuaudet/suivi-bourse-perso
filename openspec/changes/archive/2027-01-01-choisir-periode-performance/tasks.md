# Tasks

Conventions de ce fichier :

- `CL-n` désigne le n-ième cas limite de la section « Cas limites » de `proposal.md`, dans l'ordre (CL-1 à CL-102). Les tableaux de traçabilité en fin de fichier rattachent chaque cas et chaque scénario à sa tâche et à son test. La proposition et les deltas font foi sur leur contenu.
- Une tâche de test par RG. Quand une règle a un calcul (lot 3) et un écran (lot 6), elle a une tâche de test par couche : « calcul » puis « écran ».
- Chaque test cite sa RG dans son nom et dans `#[TestDox]` ; les cas limites d'une règle sont des jeux de données de `#[DataProvider]` dont le libellé reprend `CL-n`. Données fictives uniquement.
- Chaque lot se termine avec `composer quality` vert.
- Décisions prises après `design.md` : voir sa section « Open Questions ».

## 1. Témoins de « Depuis le début », sur le code actuel (aucun fichier de `src/` ni de `templates/` modifié)

- [x] 1.1 (RG-277) Écrire `tests/Functional/TemoinDepuisLeDebutTest.php::testRG277Temoin` : jeu fictif de D8 (ligne détenue, soldée, rachetée, dollars, division avec et sans ratio, effet, ancien titre, actions reçues, dividende après vente, opération exclue, ligne sans cours), horloge simulée, deux portefeuilles (calculable et non calculable). Sérialiser champ par champ le résultat de `liste()` et de chaque `panneau()` (montants en texte exact, flottants à pleine précision, lignes désignées par leur ISIN, aucun identifiant de base), ainsi que le seul texte des blocs `#derniers-cours`, `#lignes-a-corriger`, `#chiffres-cles`, `#lignes`, `#resume`, `#chiffres-ligne` et `#flux-retenus` (la page entière changera avec le choix de période). Comparer à `tests/Fixtures/temoin/depuis-le-debut.json` en égalité stricte des données décodées ; le fichier n'est écrit que sur demande explicite (variable d'environnement). Vérification : le test passe deux fois de suite sans réécriture.
- [x] 1.2 (RG-277) Dans le même fichier, `testRG277Requetes` : figer le nombre de requêtes de `/` et du cadre d'un panneau sur le code actuel, et l'absence de lecture de `cours_ligne` sans division publiée. Vérification : le test passe sur le code actuel.
- [x] 1.3 `composer quality` vert ; `git diff --stat -- src templates assets` vide.

**À la fin du lot** : le fichier témoin et le nombre de requêtes sont figés avant tout changement. Le fichier témoin ne doit plus jamais changer.
**Commit séparé (coordinateur)** : `test:` témoins seuls.

## 2. Extraction de la valorisation (aucun changement de comportement)

- [x] 2.1 (RG-282) Créer `src/Portefeuille/Valorisation/` et y déplacer `CoursDeLaLigne`, `ConcordanceDivisions` et `ChangementAttendu` ; ne changer que les `use` des appelants et des tests. Vérification : `composer phpstan` et les tests de concordance et de frise verts.
- [x] 2.2 (RG-282, RG-187, RG-237, RG-269) Créer `Valorisation/ValorisationLigne` à partir de `ValeurDeLaLigne` : changements attendus, intervalles de recalage, `valeur(quantité, jour)` non arrondie, même ordre de calcul ; `ValeurDeLaLigne` garde ses contrôles, dans leur ordre, et l'utilise. Elle ne reçoit que les opérations complètes de la ligne. Vérification : `FriseLigneValeurTest`, `ValeurLigneCaracterisationTest`, `ValeurLigneFriseTest`, `ActionsGratuitesCoursTest` et `DivisionNonSuivieTest` verts sans autre modification que des `use`.
- [x] 2.3 (RG-280) Ajouter `avantAchats` à `JourDeParcours` (solde après divisions et effets, avant achats et actions reçues). Vérification : `ParcoursQuantitesTest::testRG280SoldeAvantAchats` et `ParcoursCaracterisationTest` verts.
- [x] 2.4 `composer quality` vert ; témoin du lot 1 vert, fichier inchangé.

**À la fin du lot** : la frise, le message de RG-249 et tous les chiffres sont identiques au centime.
**Commit séparé (coordinateur)** : `refactor:` extraction seule. Ne pas commencer le lot 3 sans le témoin vert.

## 3. Calcul pur (sans base ni écran ; tests unitaires d'abord, dans l'ordre ci-dessous)

Résolution de la période (`src/Portefeuille/Periode/`)

- [x] 3.1 (RG-275 à RG-279, RG-298) Écrire `ChoixPeriode` (lecture de l'adresse selon D1 : raccourci qui l'emporte, deux textes tronqués à 10 caractères, tableau ou texte mal encodé vide, `parametres()`), l'enum `Raccourci`, `Periode` et `PeriodeResolue` (bornes ou `null`, erreurs par champ et messages de RG-279, raccourcis proposés et signalé, textes des champs, `aujourdhui`, « un an plus tôt » ramené au dernier jour du mois, format de date strict, première opération postérieure à aujourd'hui). Vérification : tâches 3.2 à 3.6 vertes.
- [x] 3.2 (RG-275, calcul) `Unit/Portefeuille/Periode/PeriodeResolueTest::testRG275PeriodeChoisie`.
- [x] 3.3 (RG-276, calcul) `PeriodeResolueTest::testRG276Raccourcis` (CL-4 à CL-8).
- [x] 3.4 (RG-277, calcul) `PeriodeResolueTest::testRG277DatesDeToutLHistorique` (CL-9, CL-11) : la période résolue est `null`, ou ne l'est pas.
- [x] 3.5 (RG-278, calcul) `PeriodeResolueTest::testRG278DatesAcceptees` (CL-14, CL-15), dont 00:30 heure de Paris l'hiver et l'été.
- [x] 3.6 (RG-279, calcul) `PeriodeResolueTest::testRG279Messages` (CL-16 à CL-18) et `testRG279ParametresDAdresse` (CL-20 à CL-22).
- [x] 3.7 (RG-298, calcul) `PeriodeResolueTest::testRG298RaccourciSuitLeJour` (CL-102).

Quantités et valeurs aux bornes

- [x] 3.8 (RG-280, RG-281) Ajouter `ParcoursQuantites::entre(début, fin)` (fin ouverte si la période finit aujourd'hui) et les quantités au début (`avantAchats` du jour, sinon la veille) et à la fin. Vérification : `Unit/Portefeuille/Detention/ParcoursBornesTest::testRG280QuantiteAuDebut` et `testRG281QuantiteALaFin` verts.
- [x] 3.9 (RG-282, RG-283) Ajouter à `ConcordanceDivisions` la liste complète des changements sans équivalent (`premierSansPaire` en est le premier), faire porter explicitement par `CoursDeLaLigne` le dernier jour de cours conservé, et ajouter `ValorisationLigne::valeurConnueAu(quantité, jour)` avec le jour du cours retenu et, pour une autre devise, le cours en devise recalé comme le cours en euros (`valeur(1, jour)` avant conversion). Aujourd'hui, le cours est `Ligne::coursEur()`, jamais `cours_ligne`. Vérification : tâches 3.10 et 3.11 vertes.
- [x] 3.10 (RG-282, calcul) `Unit/Portefeuille/Valorisation/ValeurConnueTest::testRG282CoursAUneDate` (CL-35, CL-36, CL-38) et `testRG282TauxDuJourDuCoursRetenu` (CL-37).
- [x] 3.11 (RG-283, calcul) `ValeurConnueTest::testRG283ValeurInconnue` (CL-41 à CL-45).

Chiffres d'une ligne

- [x] 3.12 (RG-280, RG-281, RG-284, RG-285, RG-290, RG-292, RG-297) Ajouter `BornesLigne` et le paramètre facultatif de `CalculPerformance::ligne()` (tableau de D4) ; `totalInvesti` devient `?Number` (ligne et portefeuille), `argentNetEngage`, `RendementTotal` et `TriLignes` le traitent, les gabarits affichent « — » ; `PerformanceLigne` porte `valeurAuDebut` et `valeurInconnueAu` ; `PeriodesDetention::depuis()` reçoit l'ouverture facultative et ses jours sont comptés jusqu'à la date de fin, non jusqu'à aujourd'hui ; visibilité décidée sur les quantités et les flux (D3), jamais sur les périodes. Vérification : tâches 3.15 à 3.21 vertes, `composer phpstan` vert, témoin inchangé.
- [x] 3.13 (RG-286) Ajouter à `FluxRetenu` « Valeur au début de la période » et « Valeur au <fin> » (valeur inconnue : « — » ; à la fin, sans date, comme RG-90). Vérification : tâche 3.17 verte.
- [x] 3.14 (RG-286, calcul) `Unit/Portefeuille/Performance/PerformanceLignePeriodeTest::testRG286FluxRetenus` (CL-56, CL-57), écrit avant 3.13.
- [x] 3.15 (RG-280, calcul) `PerformanceLignePeriodeTest::testRG280ValeurAuDebut` (CL-24 à CL-29).
- [x] 3.16 (RG-281, calcul) `PerformanceLignePeriodeTest::testRG281ValeurALaFin` (CL-30 à CL-34) et `testRG281PeriodeDUnJour` (CL-40).
- [x] 3.17 (RG-284, calcul) `PerformanceLignePeriodeTest::testRG284ChiffresDeLaPeriode` (CL-46 à CL-50).
- [x] 3.18 (RG-285, calcul) `PerformanceLignePeriodeTest::testRG285LigneSansValeur` (CL-51 à CL-54).
- [x] 3.19 (RG-290, calcul) `PerformanceLignePeriodeTest::testRG290Visibilite` (CL-77 à CL-80), dont une ligne détenue sans ratio, écartée et non masquée.
- [x] 3.20 (RG-292, calcul) `PerformanceLignePeriodeTest::testRG292StatutEtDuree` (CL-85 à CL-87).
- [x] 3.21 (RG-297, calcul) `PerformanceLignePeriodeTest::testRG297MoinsDUnAn` (CL-97), ligne et portefeuille.

Rendement, CW8, portefeuille

- [x] 3.22 (RG-287) Ajouter le paramètre `base` à `Xirr::calculer()` (365 par défaut) et le rendement de la période du portefeuille selon D5 (déduit du XIRR, sinon résolu directement, « — » si un seul jour). Vérification : tâche 3.24 verte, `XirrTest` inchangé et vert.
- [x] 3.23 (RG-289, RG-112) `ComparaisonCw8` tire d'un seul placement la performance annualisée et le rendement ; `ResultatCw8` porte `rendement` et `ecartRendement`, calculé sur les valeurs non arrondies. L'écart de rendement est donné dès que les deux rendements sont calculables, même sans performance annualisée (ligne ou CW8) ; seule la partie annualisée reste « — » (RG-104). Vérification : tâche 3.25 verte, `ComparaisonCw8Test` inchangé et vert.
- [x] 3.24 (RG-287, calcul) `Unit/Portefeuille/Performance/RendementPeriodeTest::testRG287Rendement` (CL-58 à CL-62), comparé au centième de point.
- [x] 3.25 (RG-289, calcul) `RendementPeriodeTest::testRG289RendementCw8` (CL-70, CL-71, CL-73, CL-75, CL-76).
- [x] 3.26 (RG-288, RG-291, RG-293) Composer le portefeuille de la période avec les trois ensembles de D4 : lignes visibles, lignes écartées (noms), total des valeurs au début ; `CalculPerformance::portefeuille()` et `ComparaisonCw8::portefeuille()` reçoivent les visibles non écartées, formules inchangées ; ensemble visible vide : 0,00 € ; toutes écartées : « — ». Vérification : tâches 3.27 à 3.29 vertes.
- [x] 3.27 (RG-288, calcul) `Unit/Portefeuille/Performance/PortefeuillePeriodeTest::testRG288LignesEcartees` (CL-55, CL-63 à CL-65, CL-68) et `testRG288MentionCw8` (CL-72, CL-74).
- [x] 3.28 (RG-291, calcul) `PortefeuillePeriodeTest::testRG291AucuneLigneConcernee`.
- [x] 3.29 (RG-293, calcul) `PortefeuillePeriodeTest::testRG293TotalAuDebut` (CL-66, CL-88).

Preuves des deux chemins

- [x] 3.30 (RG-277) D8 point 3 : `Unit/Portefeuille/Performance/EquivalencePeriodeTest::testRG277MemesChiffres` : bornes de la première opération à aujourd'hui, total, gain, capital max, performance et CW8 égaux au calcul de vie pour chaque ligne calculable du jeu. Vérification : test vert.
- [x] 3.31 (RG-282) D8 point 4 : `Unit/Portefeuille/Valorisation/EquivalenceFriseTest::testRG282MemeValeurQueLaFrise` : pour chaque jour tracé, hors dernier jour et jour de clôture, `valeurConnueAu()` arrondie au centime égale le point de la courbe. Vérification : test vert.
- [x] 3.32 `composer quality` vert ; témoin inchangé.

**À la fin du lot** : toutes les règles de calcul sont prouvées sans base ; « Depuis le début » inchangé. Aucun écran ne propose encore de période.

## 4. Lecture et assemblage

- [x] 4.1 (RG-282, RG-184) Ajouter `CoursLigneRepository::auxJours()` (requête latérale groupée de D6 : cours retenu, son jour, dernier jour conservé) et `TauxChangeRepository::auxJours()` (toutes devises, jour du cours retenu, absente si tout est en euros). Vérification : tâche 4.4 verte.
- [x] 4.2 (RG-277, RG-281, RG-288, RG-290, RG-296) `Portefeuille::liste()` reçoit un `ChoixPeriode` facultatif, résout la période (première opération tirée des opérations déjà chargées), demande les seules bornes passées des lignes détenues et assemble D4 ; `ListeDuPortefeuille` porte la période résolue, les lignes visibles, le nombre de masquées, les noms écartés et le total au début. Le message des lignes à corriger et « Derniers cours » restent calculés sur toutes les lignes ; le test « aucune ligne » (RG-08) porte toujours sur toutes les lignes, pas sur les visibles. La durée et l'écart de la liste viennent de la période (RG-111, RG-112). Vérification : tâche 4.4 verte, témoin inchangé.
- [x] 4.3 (RG-86, RG-286, RG-294, RG-295) `Portefeuille::panneau()` reçoit le `ChoixPeriode` et l'`aujourdhui` d'une `liste()` de la même page ; `PanneauLigne` garde `performance` et reçoit `chiffres` (période, `performance` sans période, `null` si masquée), les flux, le rendement, le CW8 et le « Cours au <fin> » de la période ; aucune lecture de cours de plus que celles de la frise ; première opération par `OperationRepository::plusAncienneDate()` seulement si une période est demandée. Vérification : tâche 4.4 verte, témoin inchangé.
- [x] 4.4 (RG-282, RG-277, RG-281) `tests/Functional/LecturePeriodeTest` : `testRG277AucuneLectureDeHistorique` (0 requête de plus), `testRG282NombreDeRequetes` (3 au plus en plus, même nombre avec 2 et 20 lignes et plusieurs devises), `testRG281CoursDuJour` (aujourd'hui : cours de la ligne, jamais `cours_ligne`), `testRG282DivisionApresLaFin` (série réduite non prise pour l'historique), `testRG282MemesChiffresQueLeCalculPur` (liste et panneau lus en base, ligne en dollars) et `testRG295LigneMasquee`. La durée n'est pas testée dans la suite (un test de temps y serait fragile, les processus se partageant la machine) : elle est mesurée à part, sans parallélisme, sur 150 lignes et 195 600 cours, et donnée dans le rapport (budget de D6 : 150 ms de plus au maximum). Vérification : tests verts.
- [x] 4.5 `composer quality` vert ; témoin et `testRG277Requetes` inchangés et verts.

**À la fin du lot** : `liste()` et `panneau()` calculent une période demandée dans le budget de D6 ; les contrôleurs n'en demandent pas encore.

## 5. Transport de la période (D7), avec les balayages, avant les écrans

- [x] 5.1 (RG-298, RG-77) `EtatListe` reçoit `ChoixPeriode`, `parametres()` l'ajoute après `tri` et `q`, `sansTri()` et `sansRecherche()` passent à `clone(...)` ; `LigneController` transmet la période à `liste()` et `panneau()`, la page de secours passe le même `aujourdhui` (D9). Vérification : `EtatListeTest::testRG298Adresse` et `testRG77Adresse` verts.
- [x] 5.2 (RG-298, RG-37) `ActionsDuPanneau::ligneSupprimee()` reçoit la requête et transmet `parametres()` (tous ses appelants) ; champs cachés de la période dans le formulaire de recherche. Vérification : tâche 5.3 verte.
- [x] 5.3 (RG-298, RG-77) `tests/Functional/TransportPeriodeTest` :
  - `testRG298LiensDesPages` (balayage 1) : avec `?tri=…&q=…&periode=1an`, puis avec deux dates, tout `a[href]` et tout `form` (champs cachés compris) de la liste, du panneau, de la page de secours et de chaque boîte vers `/`, `/ligne/…`, `/import` ou `/cours/actualiser` porte les trois. « Effacer la recherche » porte le tri et la période (sans `q`), « Rétablir l'ordre par défaut » la recherche et la période (sans `tri`) : ils sont vérifiés, non exceptés. Seules exceptions nommées : le menu (et les raccourcis au lot 6). Un nouveau lien échoue par défaut.
  - `testRG298Redirections` (balayage 2, CL-99) : les routes `ligne_*`, `import` et `cours_actualiser` lues dans le routeur figurent toutes dans le fournisseur de cas ; action acceptée, refusée et annulée gardent les paramètres.
  - `testRG298LigneSupprimee` (CL-100), `testRG298AncienTitre` (CL-101), `testRG77PeriodeConservee` (CL-98, part serveur : rechargement, « Importer », « Actualiser les cours »).
  - `testRG298ExclusionDepuisLePanneau`, `testRG298RetourParLeMenu` (scénarios).
- [x] 5.4 (RG-294, RG-278) Dans `LecturePeriodeTest`, `testRG294RequeteDuCadre` (1 requête de plus au plus pour le cadre du panneau avec une période) et `testRG278UneSeuleHorloge` (page de secours : liste et panneau sur le même jour à minuit). Vérification : tests verts.
- [x] 5.5 `composer quality` vert ; témoin inchangé.

**À la fin du lot** : une période mise dans l'adresse s'applique aux calculs et survit à tous les liens, formulaires et redirections servis par le serveur. Les libellés et le choix à l'écran manquent encore ; le tri dans le navigateur perd encore la période (lot 7).

## 6. Écrans

Choix de la période

- [x] 6.1 (RG-275, RG-276, RG-279) Bloc « Période de calcul » entre le message des lignes à corriger et les chiffres clés, absent sans ligne : raccourcis en liens (`aria-current`, `data-turbo-prefetch="false"`, tri et recherche conservés), formulaire GET `novalidate` avec `tri` et `q` cachés, champs de date « Début » et « Fin », « Appliquer » ; messages sous les champs, `aria-describedby`, `aria-invalid`, `autofocus` sur le premier champ en erreur sauf panneau ouvert ; styles, passage à la ligne à 360 pixels. Ajouter les raccourcis aux exceptions nommées du balayage, vérifiés avec leur propre période. Vérification : tâches 6.2 à 6.6 et `TransportPeriodeTest` vertes, témoin inchangé.
- [x] 6.2 (RG-275, écran) `tests/Functional/ChoixPeriodeTest::testRG275ChoixDePeriode` (CL-1, CL-3 ; scénario).
- [x] 6.3 (RG-276, écran) `ChoixPeriodeTest::testRG276Raccourcis` (scénarios).
- [x] 6.4 (RG-277, écran) `ChoixPeriodeTest::testRG277DepuisLeDebut` (scénario ; D8 point 2 : première opération → aujourd'hui saisies, même page que sans paramètre, hors adresses ; CL-9 à CL-11).
- [x] 6.5 (RG-278, écran) `ChoixPeriodeTest::testRG278PremiereOperation` (scénario ; CL-12, CL-13).
- [x] 6.6 (RG-279, écran) `ChoixPeriodeTest::testRG279PeriodeRefusee` (scénarios ; CL-19, CL-23, et messages rendus de CL-16, CL-17).

Liste

- [x] 6.7 (RG-08, RG-61, RG-64, RG-74, RG-112, RG-285, RG-288, RG-290 à RG-293, RG-297) `liste.html.twig` : libellés de RG-293 (colonnes et chiffres clés, dont les en-têtes et les annonces de tri de `ColonneTri`), huitième chiffre « Rendement de la période » avec sa mention CW8, « dont <montant> au début de la période », message des lignes écartées (`PointFinal`, noms par ordre alphabétique), « · valeur inconnue au <date> », message des lignes masquées, message « Aucune ligne détenue ni opération du … » (sans le nombre de lignes masquées), total de RG-74 sans les masquées, « Cours du » comparé aux cours retenus à la fin. Vérification : tâches 6.8 à 6.16 vertes, témoin inchangé.
- [x] 6.8 (RG-61, RG-74, RG-08, RG-64, écran) `tests/Functional/ListePeriodeTest::testRG61HuitChiffresCles` (scénario), `testRG74SansLesMasquees` (CL-81), `testRG64CoursRetenuALaFin` (CL-89).
- [x] 6.9 (RG-285, écran) `ListePeriodeTest::testRG285ValeurInconnue` (scénario, et « — » des colonnes, tri compris).
- [x] 6.10 (RG-288, écran) `ListePeriodeTest::testRG288LignesEcartees` (scénarios ; CL-67, message de toutes les écartées) et `testRG288SansEffetDepuisLeDebut` (CL-69).
- [x] 6.11 (RG-289, RG-112, écran) `ListePeriodeTest::testRG289SousLesChiffresCles` et `testRG112Periode` (scénario « Période d'un mois » ; colonne et chiffres clés de CL-72 à CL-74, CL-76).
- [x] 6.12 (RG-290, écran) `ListePeriodeTest::testRG290LignesMasquees` (scénarios ; CL-81, CL-82).
- [x] 6.13 (RG-291, écran) `ListePeriodeTest::testRG291AucuneLigne` (scénario ; CL-83, CL-84 : ni tableau, ni recherche, ni nombre de lignes masquées).
- [x] 6.14 (RG-292, RG-111, écran) `ListePeriodeTest::testRG292StatutEtDuree` (scénario ; « Soldée » et durée affichées de CL-86, CL-87).
- [x] 6.15 (RG-293, RG-297, écran) `ListePeriodeTest::testRG293Libelles` (scénario) et `testRG297MentionMoinsDUnAn` (scénario).
- [x] 6.16 (RG-296, RG-282, RG-249, écran) `ListePeriodeTest::testRG296ElementsIndependants` (scénario ; CL-96, mentions sous le nom, « Derniers cours », « Portefeuille actuel », « Objectifs de cours » et « Imports » inchangés) et `testRG282DivisionNonSuivie` (CL-39).

Panneau

- [x] 6.17 (RG-86, RG-286, RG-289, RG-292 à RG-295) `panneau.html.twig` : rappel de RG-294 au-dessus des chiffres clés, sauf pour une ligne masquée (page de secours comprise) ; chiffres clés et flux retenus lus dans `chiffres` seulement ; en-tête, avertissements, frise, périodes et opérations importées inchangés ; libellés de RG-293 ; mention CW8 sous le rendement ; « Cours au <fin> » avec cours en devise recalé, « — » sans date si inconnu, absent si non détenue à la fin ; ligne masquée : texte de RG-295 à la place des chiffres clés et « Aucun flux retenu pour le calcul. » dans « Flux retenus pour le calcul ». Vérification : tâches 6.18 à 6.22 vertes, témoin inchangé.
- [x] 6.18 (RG-294, écran) `tests/Functional/PanneauPeriodeTest::testRG294Rappel` (scénario : gain égal à celui de la liste).
- [x] 6.19 (RG-295, écran) `PanneauPeriodeTest::testRG295LigneMasquee` (scénario ; CL-92 à CL-95).
- [x] 6.20 (RG-286, écran) `PanneauPeriodeTest::testRG286FluxRetenus` (scénario).
- [x] 6.21 (RG-289, RG-292, écran) `PanneauPeriodeTest::testRG289Panneau` (scénario « Un mois » ; CL-73, CL-75) et `testRG292EnTeteDAujourdhui` (CL-86).
- [x] 6.22 (RG-86, écran) `PanneauPeriodeTest::testRG86CoursALaFin` (CL-90, CL-91).
- [x] 6.23 `composer quality` vert ; témoin inchangé.

**À la fin du lot** : sans JavaScript, tout le changement fonctionne (choix, liste, panneau, page de secours, boîtes).

## 7. Scripts et tests navigateur ciblés

- [x] 7.1 (RG-298, RG-77) `liste_controller.js`, `#mettreAJourLesAdresses` : remplacer seulement `tri` et `q`, garder tout autre paramètre, placé après eux, sur l'adresse, « Effacer », « Rétablir », « Actualiser les cours », « Importer », les raccourcis et le formulaire de période ; les cibles sont désignées par un attribut commun, le script ne connaît aucun nom de paramètre de la période. Vérification : tâche 7.3 verte.
- [x] 7.2 (RG-295, RG-248) `panneau_controller.js` : à la fermeture, ligne absente du tableau : champ « Rechercher une ligne », sinon « Début » ; le retour dans le message de RG-248 est inchangé. Vérification : tâche 7.4 verte.
- [x] 7.3 (RG-298) `tests/Navigateur/PeriodeCalculTest::testRG298TriPuisPeriode`, `testRG298PeriodePuisTri` (balayage 3 : le balayage 1 refait sur la page modifiée par le script, « Effacer » et « Rétablir » gardent la période) et `testRG298PagePrecedente` (CL-98). Vérification : tests verts.
- [x] 7.4 (RG-295, RG-248) `PeriodeCalculTest::testRG295RetourDeLaSelection` : ligne masquée ouverte depuis le message, sélection rendue au nom dans le message, puis ligne masquée sans retour dans le message : champ de recherche, ou « Début ». Vérification : test vert.
- [x] 7.5 (RG-275, RG-67) `PeriodeCalculTest::testRG275EcranEtroit` (CL-2 : 360 pixels, aucun défilement horizontal de la page). Vérification : test vert.
- [x] 7.6 Tests navigateur ciblés : `composer test:navigateur -- --filter 'PeriodeCalculTest|TriRechercheListeTest|LignesACorriger|PanneauLigneTest|PanneauImportTest|ClicSurLaLigneTest|PositionDeLaListeTest|PageDeSecoursTest|ResultatDesActionsTest|MenuLateralTest|PresentationTest|OuvertureEtFermetureTest|ExclusionOperationTest|BoutonsDuPanneauTest'`. Vérification : sortie verte, motif et résultat au rapport.
- [x] 7.7 `composer quality` vert, `openspec validate choisir-periode-performance --strict` vert, témoin inchangé depuis le lot 1.

**À la fin du lot** : la période survit au tri, à la recherche et au panneau avec JavaScript ; changement complet.

## Traçabilité des cas limites

Classes : `PR` = `PeriodeResolueTest`, `VC` = `ValeurConnueTest`, `PLP` = `PerformanceLignePeriodeTest`, `RP` = `RendementPeriodeTest`, `PP` = `PortefeuillePeriodeTest`, `CP` = `ChoixPeriodeTest`, `LP` = `ListePeriodeTest`, `PaP` = `PanneauPeriodeTest`, `TP` = `TransportPeriodeTest`, `Nav` = `Navigateur/PeriodeCalculTest`.

| CL | RG | Repère | Tâche | Test |
|---|---|---|---|---|
| 1 | 275 | aucune ligne | 6.2 | `CP::testRG275ChoixDePeriode` |
| 2 | 275, 67 | 360 pixels | 7.5 | `Nav::testRG275EcranEtroit` |
| 3 | 275 | sans JavaScript | 6.2 | `CP::testRG275ChoixDePeriode` |
| 4 | 276 | 1er janvier | 3.3 | `PR::testRG276Raccourcis` |
| 5 | 276 | 29/02/2028 | 3.3 | `PR::testRG276Raccourcis` |
| 6 | 276 | début à la première opération | 3.3 | `PR::testRG276Raccourcis` |
| 7 | 276 | première opération aujourd'hui | 3.3 | `PR::testRG276Raccourcis` |
| 8 | 276 | dates d'un raccourci | 3.3 | `PR::testRG276Raccourcis` |
| 9 | 277 | dates de tout l'historique | 3.4, 6.4 | `PR::testRG277DatesDeToutLHistorique`, `CP::testRG277DepuisLeDebut` |
| 10 | 277, 288 | tout l'historique, ligne sans cours | 6.4 | `CP::testRG277LigneSansCours` |
| 11 | 277 | fin hier | 3.4, 6.4 | `PR::testRG277DatesDeToutLHistorique`, `CP::testRG277DepuisLeDebut` |
| 12 | 278 | première opération exclue | 6.5 | `CP::testRG278PremiereOperation` |
| 13 | 278 | opération sur titres | 6.5 | `CP::testRG278PremiereOperation` |
| 14 | 278 | aujourd'hui, demain, 00:30 | 3.5 | `PR::testRG278DatesAcceptees` |
| 15 | 278 | début égal à la fin, lendemain | 3.5 | `PR::testRG278DatesAcceptees` |
| 16 | 279 | date invalide | 3.6, 6.6 | `PR::testRG279Messages`, `CP::testRG279PeriodeRefusee` |
| 17 | 279 | deux dates fausses | 3.6, 6.6 | `PR::testRG279Messages`, `CP::testRG279PeriodeRefusee` |
| 18 | 279 | trop ancien et après la fin | 3.6 | `PR::testRG279Messages` |
| 19 | 279 | message relié, sélection | 6.6 | `CP::testRG279PeriodeRefusee` |
| 20 | 279 | une seule date | 3.6 | `PR::testRG279ParametresDAdresse` |
| 21 | 279 | raccourci inconnu | 3.6 | `PR::testRG279ParametresDAdresse` |
| 22 | 279 | raccourci et dates | 3.6 | `PR::testRG279ParametresDAdresse` |
| 23 | 279 | import supprimé, panneau | 6.6 | `CP::testRG279ImportSupprime` |
| 24 | 280 | non détenue avant | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 25 | 280 | vendue le jour du début | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 26 | 280, 225 | division le jour du début | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 27 | 280, 225 | effet le jour du début | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 28 | 280, 255, 267 | actions reçues le jour du début | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 29 | 280, 09 | quantité négative | 3.15 | `PLP::testRG280ValeurAuDebut` |
| 30 | 281 | opération le jour de la fin | 3.16 | `PLP::testRG281OperationsDuJourDeFin` |
| 31 | 281 | non détenue à la fin | 3.16 | `PLP::testRG281NonDetenueALaFin` |
| 32 | 281 | fin aujourd'hui | 3.16 | `PLP::testRG281FinAujourdhui` |
| 33 | 281 | cours antérieur au début | 3.16 | `PLP::testRG281CoursPlusAncienQueLeDebut`, `PLP::testRG281CoursPlusAncienEtValeurAuDebutInconnue` |
| 34 | 281 | opération future | 3.16 | `PLP::testRG281OperationDateeApresAujourdhui` |
| 35 | 282 | samedi, férié | 3.10 | `VC::testRG282CoursAUneDate` |
| 36 | 282 | après le dernier cours | 3.10 | `VC::testRG282CoursAUneDate` |
| 37 | 282, 184 | taux du jour retenu | 3.10 | `VC::testRG282TauxDuJourDuCoursRetenu` |
| 38 | 282, 187 | entre les deux dates de division | 3.10 | `VC::testRG282CoursRecaleEntreDeuxDivisions` |
| 39 | 282, 189 | division absente des opérations | 6.16 | `LP::testRG282DivisionNonSuivie` |
| 40 | 280, 282 | période d'un jour aujourd'hui | 3.16 | `PLP::testRG281PeriodeDUnJour` |
| 41 | 283 | aucun taux | 3.11 | `VC::testRG283ValeurInconnue` |
| 42 | 283, 228 | ancien titre | 3.11 | `VC::testRG283ValeurInconnue` |
| 43 | 283, 188 | division sans équivalent | 3.11 | `VC::testRG283ValeurInconnue`, `VC::testRG283EntreDeuxDivisionsSansEquivalent`, `PLP::testRG283DivisionApresLeCoursRetenuALaFin`, `PP::testRG283DivisionApresLeCoursRetenu` |
| 44 | 283 | non détenue sans cours | 3.11 | `VC::testRG283NonDetenueSansCours` |
| 45 | 283, 219 | événement en attente | 3.11 | `VC::testRG283ValeurInconnue` |
| 46 | 284, 95 | opération exclue | 3.17 | `PLP::testRG284OperationExclue` |
| 47 | 284, 84 | capital max | 3.17 | `PLP::testRG284CapitalMax` |
| 48 | 284, 85 | dividende seul | 3.17 | `PLP::testRG284DividendeSeul` |
| 49 | 284, 256 | 12 Delta reçues | 3.17 | `PLP::testRG284ActionsRecues` |
| 50 | 284, 13 | un jour sans opération | 3.17 | `PLP::testRG284UnJourSansOperation` |
| 51 | 285 | inconnue au début | 3.18 | `PLP::testRG285LigneSansValeur`, `LP::testRG285ValeurInconnue` |
| 52 | 285 | inconnue à la fin | 3.18 | `PLP::testRG285LigneSansValeur` |
| 53 | 285 | inconnue aux deux dates | 3.18 | `PLP::testRG285LigneSansValeur` |
| 54 | 285, 84 | ratio manquant | 3.18 | `PLP::testRG285RatioManquant` |
| 55 | 285, 288 | ratio manquant, soldée | 3.27 | `PP::testRG288RatioManquantSurUneLigneSoldee` |
| 56 | 286, 100 | aucun flux | 3.14 | `PLP::testRG286AucunFlux` |
| 57 | 286 | « Valeur au <fin> » | 3.14 | `PLP::testRG286FinPassee` |
| 58 | 287 | 365 jours | 3.24 | `RP::testRG287Rendement` |
| 59 | 287 | sans solution annualisée | 3.24 | `RP::testRG287Rendement` |
| 60 | 287 | même jour | 3.24 | `RP::testRG287Rendement` |
| 61 | 287, 15 | même signe | 3.24 | `RP::testRG287Rendement`, `PP::testRG287PerteTotale` |
| 62 | 287 | aucune ligne détenue à la fin | 3.24 | `RP::testRG287Rendement` |
| 63 | 288 | écartée absente partout | 3.27 | `PP::testRG288LignesEcartees`, `PP::testRG288NiMontantNiCoursDuCw8` |
| 64 | 288 | sans valeur et masquée | 3.27 | `PP::testRG288NiMontantNiCoursDuCw8` |
| 65 | 288, 108 | écartée sans cours CW8 | 3.27 | `PP::testRG288NiMontantNiCoursDuCw8` |
| 66 | 288, 293 | absente de « dont » | 3.29 | `PP::testRG293TotalAuDebut` |
| 67 | 288 | noms, point final | 6.10 | `LP::testRG288LignesEcartees`, `LP::testRG288OrdreDesNoms` |
| 68 | 288 | toutes écartées | 3.27, 6.10 | `PP::testRG288ToutesEcartees`, `LP::testRG288LignesEcartees` |
| 69 | 288, 15 | « Depuis le début » | 6.10 | `LP::testRG288SansEffetDepuisLeDebut` |
| 70 | 289 | parts achetées au début | 3.25 | `RP::testRG289RendementCw8` |
| 71 | 289 | non détenue à la fin | 3.25 | `RP::testRG289RendementCw8` |
| 72 | 289 | mention absente | 3.27, 6.11 | `PP::testRG288MentionCw8`, `LP::testRG289SansCoursDuCw8` |
| 73 | 289, 112, 104 | écart sans annualisée | 3.25, 6.11, 6.21 | `RP::testRG289RendementCw8`, `LP::testRG289PeriodeDUnJour`, `PaP::testRG289PanneauDUnJour`, `PP::testRG289EcartSansPerformanceAnnualisee` |
| 74 | 289, 287 | un jour, portefeuille | 3.27, 6.11 | `PP::testRG288MentionCw8`, `LP::testRG289PeriodeDUnJour` |
| 75 | 289, 104 | cours du CW8 inconnu | 3.25, 6.21 | `RP::testRG289RendementCw8`, `PaP::testRG289CoursDuCw8Inconnu`, `PP::testRG104SansPerformanceNiCoursDuCw8` |
| 76 | 289, 103 | écart nul | 3.25, 6.11 | `RP::testRG289RendementCw8`, `LP::testRG112Periode` |
| 77 | 290 | vendue au début, achetée à la fin | 3.19 | `PLP::testRG290Visibilite` |
| 78 | 290 | achetée et vendue le même jour | 3.19 | `PLP::testRG290Visibilite` |
| 79 | 290 | division sans montant, non détenue | 3.19 | `PLP::testRG290Visibilite` |
| 80 | 290 | toutes exclues | 3.19 | `PLP::testRG290Visibilite` |
| 81 | 290, 74 | « 2 lignes sur 7 » | 6.8, 6.12 | `LP::testRG74SansLesMasquees`, `LP::testRG290LignesMasquees` |
| 82 | 290, 75 | recherche d'une masquée | 6.12 | `LP::testRG290RechercheDUneMasquee` |
| 83 | 291, 290 | toutes masquées, sans leur nombre | 6.13 | `LP::testRG291AucuneLigne` |
| 84 | 291 | retour à « Depuis le début » | 6.13 | `LP::testRG291AucuneLigne` |
| 85 | 292, 26 | soldée depuis | 3.20 | `PLP::testRG292StatutEtDuree`, `LP::testRG292OrdreParDefaut` |
| 86 | 292 | détenue aujourd'hui, pas à la fin | 3.20, 6.14, 6.21 | `PLP::testRG292SoldeeALaFin`, `LP::testRG292StatutEtDuree`, `PaP::testRG292EnTeteDAujourdhui` |
| 87 | 292, 88 | durée d'un jour, deux détentions | 3.20, 6.14 | `PLP::testRG292Durees`, `LP::testRG292StatutEtDuree` |
| 88 | 293 | pas de « dont » | 3.29 | `PP::testRG293TotalAuDebut` |
| 89 | 64 | « Cours du » à la fin | 6.8 | `LP::testRG64CoursRetenuALaFin` |
| 90 | 86, 283 | « Cours au » inconnu | 6.22 | `PaP::testRG86CoursALaFinInconnu` |
| 91 | 86, 282 | cours en devise recalé | 6.22 | `PaP::testRG86CoursALaFin` |
| 92 | 295, 294 | masquée, sans le rappel | 6.19 | `PaP::testRG295LigneMasquee` |
| 93 | 295, 286 | masquée, aucun flux | 6.19 | `PaP::testRG295LigneMasquee` |
| 94 | 295 | masquée par son adresse | 6.19 | `PaP::testRG295LigneMasquee` |
| 95 | 295 | tout exclu depuis le panneau | 6.19 | `PaP::testRG295ToutExcluDepuisLePanneau` |
| 96 | 296, 250 | ordre du message | 6.16 | `LP::testRG296ElementsIndependants` |
| 97 | 297 | « moins d'un an » | 3.21 | `PLP::testRG297MoinsDUnAn` |
| 98 | 298, 77 | période conservée | 5.3, 7.3 | `TP::testRG77PeriodeConservee`, `Nav::testRG298TriPuisPeriode`, `Nav::testRG298PagePrecedente` |
| 99 | 298 | actions du panneau | 5.3 | `TP::testRG298Redirections` |
| 100 | 298, 37 | ligne supprimée | 5.3 | `TP::testRG298LigneSupprimee` |
| 101 | 298, 228 | ancien titre | 5.3 | `TP::testRG298AncienTitre` |
| 102 | 298 | favori le lendemain | 3.7 | `PR::testRG298RaccourciSuitLeJour` |

## Traçabilité des scénarios

« existant » : test déjà vert, à garder vert (témoin de non-régression).

| Scénario | Tâche | Test |
|---|---|---|
| RG-275 Deux dates saisies | 6.2 | `CP::testRG275ChoixDePeriode` |
| RG-276 Un an | 6.3 | `CP::testRG276Raccourcis` |
| RG-276 Première opération récente | 6.3 | `CP::testRG276PremiereOperationRecente` |
| RG-277 Ouverture de l'application | 6.4 | `CP::testRG277DepuisLeDebut` |
| RG-278 Début le jour de la première opération | 6.5 | `CP::testRG278PremiereOperation` |
| RG-279 Début trop ancien | 6.6 | `CP::testRG279PeriodeRefusee` |
| RG-279 Import supprimé | 6.6 | `CP::testRG279ImportSupprime` |
| RG-280 Action achetée avant la période | 3.15 | `PLP::testRG280ValeurAuDebut` |
| RG-280 Achat le jour du début | 3.15 | `PLP::testRG280ValeurAuDebut` |
| RG-281 Ligne vendue après la période | 3.16 | `PLP::testRG281ValeurALaFin` |
| RG-282 Début un jour sans cotation | 3.10 | `VC::testRG282CoursAUneDate` |
| RG-283 Aucun cours au début | 3.11 | `VC::testRG283ValeurInconnue` |
| RG-284 Dividende pendant la période | 3.17 | `PLP::testRG284ChiffresDeLaPeriode` |
| RG-285 Valeur inconnue au début | 6.9 | `LP::testRG285ValeurInconnue` |
| RG-286 Ligne détenue avant la période | 6.20 | `PaP::testRG286FluxRetenus` |
| RG-287 Argent replacé | 3.24 | `RP::testRG287Rendement` |
| RG-288 Une ligne écartée | 6.10 | `LP::testRG288LignesEcartees` |
| RG-288 Comparaison au CW8 sans la ligne écartée | 6.10 | `LP::testRG288LignesEcartees` |
| RG-289 Un mois | 6.21 | `PaP::testRG289Panneau` |
| RG-290 Ligne vendue avant la période | 6.12 | `LP::testRG290LignesMasquees` |
| RG-290 Dividende après la vente | 6.12 | `LP::testRG290DividendeApresLaVente` |
| RG-291 Période entre deux détentions | 6.13 | `LP::testRG291AucuneLigne` |
| RG-292 Ligne vendue depuis | 6.14 | `LP::testRG292StatutEtDuree` |
| RG-293 Période passée | 6.15 | `LP::testRG293Libelles` |
| RG-294 Ouverture d'un panneau | 6.18 | `PaP::testRG294Rappel`, `PaP::testRG294ChiffresDeLaPeriode` |
| RG-295 Ligne ouverte depuis le message | 6.19, 7.4 | `PaP::testRG295LigneMasquee`, `Nav::testRG295RetourDeLaSelection` |
| RG-296 Ligne à corriger masquée | 6.16 | `LP::testRG296ElementsIndependants` |
| RG-297 Cours de la veille | 6.15 | `LP::testRG297MentionMoinsDUnAn` |
| RG-298 Exclusion depuis le panneau | 5.3 | `TP::testRG298ExclusionDepuisLePanneau` |
| RG-298 Retour par le menu | 5.3 | `TP::testRG298RetourParLeMenu` |
| RG-08 Aucune opération importée | 4.2 | existant `ListeLignesTest::testRG08AucuneOperationImportee` |
| RG-08 Colonnes d'une ligne | 6.7 | existant `ListeLignesTest::testRG08Colonnes` |
| RG-61 Ouverture de la liste | 6.7 | existant `ListeLignesTest::testRG61ChiffresCles` |
| RG-61 Période choisie | 6.8 | `LP::testRG61HuitChiffresCles` |
| RG-64 Un cours non actualisé | 6.7 | existant `ListeLignesTest::testRG64CoursPlusAncien` |
| RG-74 Deux lignes trouvées | 6.7 | existant `TriFiltreListeTest::testRG74NombreDeLignes` |
| RG-76 Recherche sur une seule ligne | 6.7 | existant `TriFiltreListeTest::testRG76ChiffresClesInchanges` |
| RG-76 Message pendant une recherche | 6.7 | existant `LignesACorrigerTest::testRG76MessagePendantUneRecherche` |
| RG-77 Actualisation pendant une recherche | 5.1 | existant `TriFiltreListeTest::testRG77ActualisationConserveLEtat` |
| RG-77 Retour par le menu | 7.6 | existant `Navigateur/TriRechercheListeTest::testRG77RechargementPrecedentEtMenu` |
| RG-86 Action cotée en dollars | 6.17 | existant `PanneauLigneTest::testRG86DernierCours` |
| RG-86 Action cotée en euros | 6.17 | existant `PanneauLigneTest::testRG86DernierCours` |
| RG-111 Deux périodes | 6.7 | existant `ColonnesListeTest::testRG111DeuxPeriodes` |
| RG-111 Une seule période | 6.7 | existant `ColonnesListeTest::testRG111Durees` |
| RG-112 Ligne plus performante que le CW8 | 6.7 | existant `ColonnesListeTest::testRG112Ecart` |
| RG-112 Ligne détenue jamais valorisée | 6.7 | existant `ColonnesListeTest::testRG112NonCalculable` |
| RG-112 Période d'un mois | 6.11 | `LP::testRG112Periode` |
| RG-248 Ouvrir une ligne masquée par la recherche | 7.6 | existant `Navigateur/LignesACorrigerTest::testRG248LigneMasqueeParLaRecherche` |
| RG-184 Action cotée en dollars | 2.2 | existant `ValeurLigneFriseTest::testRG184ConversionEnEuros` |
| RG-190 Division publiée | 2.4 | existant `HistoriqueLigneTest::testRG190DivisionConservee` |
| RG-41 Même présentation partout | 7.6 | existant `BoitesDeDialogueTest::testRG41PresentationCommune` |
| RG-41 Objectifs de cours saisis dans le tableau | 6.23 | existant `ObjectifsCoursTest::testRG41SansBoiteDeDialogue` |
