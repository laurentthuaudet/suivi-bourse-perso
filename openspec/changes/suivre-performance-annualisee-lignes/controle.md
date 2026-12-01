# Contrôle — suivre-performance-annualisee-lignes (itération 2)

**Verdict : CONFORME**

Référence : deltas et proposition révisés au round 7 (29 RG, 36 scénarios, 125 cas limites ; proposition revalidée le 01/12/2026). J'ai relu le diff de travail en entier (rien n'est commité), en particulier les fichiers modifiés depuis l'itération 1 :
- code : `src/Form/*` (dont le nouveau `PageExpiree.php`), `src/Controller/LigneController.php`, `src/Cours/*`, `src/Import/{ImportOperations,ImportRefuse,LecteurExportCourtier}.php`, `src/Performance/{HistoriqueLigne,Portefeuille}.php`, `src/Repository/*`, `templates/ligne/historique.html.twig` ;
- tests : `tests/**` ;
- documents : `design.md`, `tasks.md`.

## Preuves

- `composer quality` (relancé par le contrôleur) : **code de sortie 0**. Lint OK (container, 26 YAML, 3 Twig, mapping) ; CS-Fixer : 0 fichier sur 73 à corriger ; PHPStan niveau max : `[OK] No errors` ; PHPUnit : `OK (260 tests, 713 assertions)`, sans dépréciation, notice ni warning.
- `openspec validate suivre-performance-annualisee-lignes --strict` : valide ; `openspec validate --all --strict` : 1 passed, 0 failed.
- Tâches : **209/210 cochées**. Seule la 2.8 (migration de la base de dev) reste ouverte ; elle dépend du donneur d'ordre et n'est pas un défaut du code.
- Suite de tests propre : après mon exécution, `%TEMP%` ne contient plus aucun fichier `export_*`.
- Aucun `@phpstan-ignore`, aucune baseline, aucun `@var` en ligne ni cast de contournement. Il reste deux types de `@var`, qui ne contournent rien : ceux qui déclarent le type de propriétés (`numeric-string|null` des colonnes décimales, mémoire de la BCE) et le `(float)` voulu du XIRR (D2).

## Suivi des points de l'itération 1

| Point | Résolution vérifiée | État |
|-------|---------------------|------|
| [C1] Limite d'envoi PHP (2 Mo) incohérente avec RG-20 (5 Mo) | Décision du donneur d'ordre : RG-20 passe à 2 Mo = 2 097 152 octets. `LecteurExportCourtier::TAILLE_MAX_OCTETS = 2_097_152` et message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. ». PHP ne refuse un envoi que s'il dépasse strictement `upload_max_filesize = 2M` (2 097 152 octets), donc la limite et le cas « 2 097 152 accepté » valent aussi en environnement réel. Un refus de PHP (`UPLOAD_ERR_INI_SIZE`) affiche le message de RG-20 : `ImportTest::testRG20EnvoiRefuseParPhp`. | ✅ |
| [C2] `@var` / casts de contournement | Les repositories utilisent `findBy()`, typé par phpstan-doctrine. Les tris par `import` et `ligneFichier` sont conservés, et `operationsSurTitres` filtre maintenant par lignes. Les deux casts des tests sont retirés. | ✅ |
| [C3] Écarts au `design.md`, appels Yahoo séquentiels | `YahooFournisseurCours::coursDes()` envoie toutes les requêtes d'une étape en même temps. Les étapes sont : chart par symbole, puis recherche ISIN, puis chart des symboles trouvés. L'ensemble est borné à 10 s (`max_duration`/`timeout` = temps restant). `design.md` est à jour (D3 sans embeddable, D5 parallèle, D6 une requête par couple devise/date sur 14 jours). | ✅ |
| [C4] DAMA ajouté à la main dans `bundles.php` | Accepté (`allow-contrib: false`). | ✅ |
| [C5] Cellule trop longue → erreur 500 | Nouvelle règle RG-29 implémentée par `LecteurExportCourtier::limiter()` (`mb_strlen`, compte en caractères), dans les deux exports. | ✅ |
| [C6] Ratio qui s'arrondit à 0 | `RatioDivisionType::valider()` compare la valeur arrondie à 6 décimales. Au-delà de 6 décimales, le ratio est arrondi à 6 (`Operation::definirRatio`). | ✅ |
| [C7] Double requête dans l'historique | `Portefeuille::historique()` renvoie `HistoriqueLigne` (résumé + éléments) avec une seule lecture des opérations. | ✅ |
| [C8] Fichiers temporaires laissés par les tests | `gc_collect_cycles()` avant suppression dans `ClasseurExport::nettoyer()` ; 0 fichier restant. | ✅ |
| [C9] `@filesize` | Remplacé par `is_file()` / `is_readable()` puis `filesize()`. | ✅ |
| [C10] Message CSRF en anglais | Règle désormais décrite (cas limites RG-01, RG-16, RG-24). `csrf_message` = « La page a expiré : rechargez-la puis recommencez. » sur les trois formulaires (`PageExpiree::MESSAGE`, mot pour mot conforme à la proposition), et `form_errors` est rendu dans le formulaire du ratio. | ✅ |
| [E1] Résumé en tête de l'historique | Décision « Garder » : nouvelle règle RG-28, avec un scénario et 3 cas limites testés. | ✅ |

## Couverture

La couverture de l'itération 1 reste acquise (voir plus bas), avec RG-20 ramenée à 2 Mo. Les tests des scénarios et cas limites nouveaux ou modifiés au round 7 sont les suivants.

| Règle / scénario ou cas limite | Test | Résultat |
|--------------------------------|------|----------|
| RG-20 — Scénario « Fichier de 3 Mo » | `Functional/ImportTest::testRG20FichierDe3Mo` | ✅ |
| RG-20 — 2 097 152 octets accepté ; 2 097 153 refusé | `ImportTest::testRG20LimiteDeTaille`, `Unit/Import/LecteurExportCourtierTest::testRG20Taille` | ✅ |
| RG-20 — Refus avant le contenu (2 097 153 octets non Excel) | `ImportTest::testRG20RefuseAvantLeContenu`, `LecteurExportCourtierTest::testRG20RefuseAvantLeContenu` | ✅ |
| RG-20 — Envoi refusé par PHP → message RG-20 | `ImportTest::testRG20EnvoiRefuseParPhp` | ✅ |
| RG-29 — Scénario « Code ISIN trop long » (ligne 2, message exact) | `ImportTest::testRG29CodeIsinTropLong` | ✅ |
| RG-29 — ISIN 13, ID 33, symbole 33, instrument 256 : motifs exacts | `LecteurExportCourtierTest::testRG29ValeurTropLongue` (4 cas « Opérations ») | ✅ |
| RG-29 — ISIN 12, ID 32, symbole 32, instrument 255 acceptés ; « é » = 1 caractère | `LecteurExportCourtierTest::testRG29LongueursMaximalesAcceptees` (255 « é ») et cas « 256 é » refusé | ✅ |
| RG-29 — Export « Opérations sur titres » : même refus | `LecteurExportCourtierTest::testRG29ValeurTropLongue` (3 cas « titres ») | ✅ |
| RG-01 — Import après expiration de la session | `ImportTest::testRG01PageExpiree` (message exact, 0 opération) | ✅ |
| RG-16 — Actualisation après expiration | `Functional/CoursTest::testRG16PageExpiree` (message exact, aucun cours demandé, cours inchangé) | ✅ |
| RG-24 — Ratio après expiration | `Functional/HistoriqueTest::testRG24PageExpiree` (422, message exact, ratio inchangé) | ✅ |
| RG-24 — 0,0000001 refusé, ratio précédent conservé | `HistoriqueTest::testRG24RatioArrondiAZero`, `Unit/Form/RatioDivisionTypeTest` | ✅ |
| RG-24 — 0,000001 accepté | `HistoriqueTest::testRG24RatioSixDecimales`, `RatioDivisionTypeTest` | ✅ |
| RG-24 — 1,23456789 enregistré 1,234568 (et affiché « ratio 1,234568 ») | `HistoriqueTest::testRG24RatioSixDecimales`, `RatioDivisionTypeTest` | ✅ |
| RG-28 — Scénario « Résumé d'une ligne soldée » (Sanofi) | `HistoriqueTest::testRG28ResumeLigneSoldee` (instrument, ISIN, « Soldée », 0, performance identique à la liste) | ✅ |
| RG-28 — Division sans ratio : « … (division à renseigner) » et « — » | `HistoriqueTest::testRG28ResumeDivisionSansRatio` | ✅ |
| RG-28 — Moins d'un an : atténuée, sans `title` | `HistoriqueTest::testRG28ResumeAttenue` | ✅ |
| RG-28 — Détenue sans valeur actuelle : « — » | `HistoriqueTest::testRG28ResumeSansValeurActuelle` | ✅ |

**Réécriture de `tests/Unit/Cours/YahooFournisseurCoursTest.php`.** J'ai comparé avec la version relue à l'itération 1, et aucun cas n'est perdu :
- `testRG16Ticker` : les 6 cas (Paris, Nasdaq, Xetra, place inconnue, sans place, aucun symbole) ;
- `testRG16CoursParSymbole`, `testRG16PenceEnLivres` et `testRG16SecoursParIsin`, qui vérifie en plus l'URL de recherche et l'URL du chart ;
- `testRG17CoursIndisponible` : les 5 cas (injoignable, symbole et ISIN introuvables, HTTP 429, JSON tronqué, prix absent).

Le développeur a ajouté `testRG16PlusieursLignes` (un cours par code ISIN, 2 requêtes).

## À corriger

Aucun.

## Remarques non bloquantes

- [C11] Signalement du développeur : après un refus RG-20 pour plus de 10 000 lignes, le fichier envoyé reste ouvert jusqu'à la fin de la requête. La lecture openspout est interrompue en cours d'itération, et la référence circulaire n'est libérée qu'au ramasse-miettes. Pas de conséquence fonctionnelle : le fichier temporaire d'upload est supprimé par PHP en fin de requête, après la libération des ressources. Le défaut est acceptable en l'état ; un `gc_collect_cycles()` dans le `finally` de `LecteurExportCourtier::lire()` le ferait disparaître si besoin.
- [C12] La borne de 10 s de l'actualisation (`YahooFournisseurCours::DUREE_MAX`) n'est couverte par aucun test. C'est un choix de conception (D5), pas une règle des deltas.
- [C13] Import « Opérations sur titres » : `LigneRepository::parIsin()` est appelé deux fois, dans `nouvellesOperationsSurTitres()` puis dans `lignesDesOperations()`. Une requête de trop, sans impact.
- [C14] Le commentaire de `OperationRepository::toutesTriees()` (« leurs lignes sont déjà chargées par la liste ») ne reflète pas l'ordre réel : les opérations sont lues avant les lignes. Le résultat est juste : la requête `LigneRepository::toutes()` initialise les objets de ligne déjà référencés par les opérations, sans N+1.
- [C15] Un import envoyé sans fichier **et** après expiration affiche les deux messages. Ce cas n'est pas décrit et est sans enjeu.

## Écarts fonctionnels

Aucun.

## Reste à faire hors contrôle (Definition of Done)

- Tâche 2.8 : migration de la base de dev, après vidage par le donneur d'ordre.
- Recette métier (`recette-metier.md`), puis archivage et commit.

---

# Historique — itération 1 (verdict À CORRIGER)

**Verdict : À CORRIGER**

Périmètre relu : diff de travail non commité (`git diff` des fichiers suivis + fichiers non suivis sous `src/`, `tests/`, `templates/`, `migrations/`, `config/`), hors `.exemple/` et `composer.phar`. Chaque fichier modifié ou créé a été lu en entier.

### Preuves

- `composer quality` (relancé par le contrôleur, `php "$LOCALAPPDATA/ComposerBin/composer.phar" quality`) : **code de sortie 0**
  - lint : container, YAML, Twig OK ; `doctrine:schema:validate --skip-sync` : mapping correct
  - PHP-CS-Fixer : 0 fichier sur 71 à corriger
  - PHPStan niveau max : `[OK] No errors`
  - PHPUnit 13.4.7 : `OK (237 tests, 642 assertions)`, aucune dépréciation, notice ni warning
- `openspec validate suivre-performance-annualisee-lignes --strict` : `Change 'suivre-performance-annualisee-lignes' is valid` (code 0) ; `openspec validate --all --strict` : 1 passed, 0 failed
- Tâches (`openspec instructions apply`) : **189/190 cochées** — seule la 2.8 (migration de la base de dev) reste ouverte ; elle dépend du donneur d'ordre (vidage de la base de dev) et n'est pas comptée comme défaut du code. La base de test est migrée (tests verts).
- Aucun appel réseau en test : `mock_response_factory` → `App\Tests\Double\ReseauInterdit` (lève une exception), prouvé par `ReseauInterditTest::testAucunAppelReseau` ; doublures en mémoire de `FournisseurCours` et `FournisseurTauxChange` en `when@test` (`ReseauInterditTest::testDoublures`).
- Aucune donnée de `.exemple/` dans les tests : fichiers .xlsx générés par `tests/Support/ClasseurExport.php` (données fictives), aucune référence à `.exemple`.
- Aucun `dump()`/`dd()`/`var_dump`, aucun `|raw`, aucun secret, `declare(strict_types=1)` présent dans tous les fichiers PHP créés.
- Migration `Version20261201174849` : `up()` crée `import`, `ligne`, `operation` (UNIQUE `isin`, UNIQUE `id_courtier`, index `(ligne_id, date)`, 2 FK) ; `down()` supprime les trois tables dans l'ordre inverse des dépendances : réversible.

### Couverture

### Scénarios des deltas (34)

| Règle / scénario | Test | Résultat |
|------------------|------|----------|
| RG-01 — Import d'un export « Opérations » | `Functional/ImportTest::testRG01ImportExportOperations` | ✅ |
| RG-02 — Fichier CSV | `Functional/ImportTest::testRG02FichierCsv` | ✅ |
| RG-03 — Type d'opération inconnu (ligne 4) | `Functional/ImportTest::testRG03TypeOperationInconnu` | ✅ |
| RG-03 — Dividende sans montant (ligne 3) | `Functional/ImportTest::testRG03DividendeSansMontant` | ✅ |
| RG-04 — Ré-import du même fichier | `Functional/ImportTest::testRG04ReimportDuMemeFichier` | ✅ |
| RG-04 — Dividendes identiques en partie déjà importés | `Functional/ImportTest::testRG04DividendesIdentiquesEnPartieDejaImportes` | ✅ |
| RG-05 — Deux achats du même titre | `Functional/ImportTest::testRG05DeuxAchatsDuMemeTitre` | ✅ |
| RG-06 — Achat d'une action en dollars | `Functional/ImportTest::testRG06AchatEnDollars` | ✅ |
| RG-07 — Transfert entrant de 30 actions | `Functional/ImportTest::testRG07TransfertEntrant`, `Unit/Import/MontantTransfertTest` | ✅ |
| RG-07 — Transfert entrant en dollars un samedi | `Functional/ImportTest::testRG07TransfertEnDollarsUnSamedi` | ✅ |
| RG-20 — Fichier de 6 Mo | `Functional/ImportTest::testRG20FichierDe6Mo` | ✅ (en test ; voir [C1] pour l'environnement réel) |
| RG-21 — Événement inconnu (ligne 5) | `Functional/ImportTest::testRG21EvenementInconnu` | ✅ |
| RG-22 — Import sans fichier | `Functional/ImportTest::testRG22ImportSansFichier` | ✅ |
| RG-08 — Aucune opération importée | `Functional/ListeLignesTest::testRG08AucuneOperationImportee` | ✅ |
| RG-09 — Division d'actions renseignée | `Functional/ListeLignesTest::testRG09DivisionRenseignee`, `Unit/Performance/CalculPerformanceTest::testRG09DivisionRenseignee` | ✅ |
| RG-09 — Division sans ratio | `Functional/ListeLignesTest::testRG09DivisionSansRatio`, `CalculPerformanceTest::testRG09DivisionSansRatio` | ✅ |
| RG-10 — Ligne entièrement vendue | `CalculPerformanceTest::testRG10LigneEntierementVendue`, `ListeLignesTest::testRG10RG23LigneSoldee` | ✅ |
| RG-11 — Valorisation au dernier cours récupéré | `ListeLignesTest::testRG11ValorisationAuDernierCours`, `CalculPerformanceTest::testRG11ValorisationAuDernierCours` | ✅ |
| RG-11 — Cours antérieur au dernier achat | `CalculPerformanceTest::testRG11CoursAnterieurAuDernierAchat` | ✅ |
| RG-12 — Ligne soldée sur un an (10,00 %) | `ListeLignesTest::testRG12LigneSoldeeSurUnAn`, `XirrTest::testRG12LigneSoldeeSurUnAn` | ✅ |
| RG-13 — Ligne détenue jamais valorisée | `ListeLignesTest::testRG13LigneDetenueJamaisValorisee` | ✅ |
| RG-14 — Historique d'une ligne soldée | `Functional/HistoriqueTest::testRG14HistoriqueLigneSoldee` | ✅ |
| RG-15 — Ligne détenue non valorisée | `ListeLignesTest::testRG15LigneDetenueNonValorisee` | ✅ |
| RG-15 — Ligne détenue avec division sans ratio | `ListeLignesTest::testRG15DivisionSansRatio` | ✅ |
| RG-19 — Ligne achetée récemment (atténuée, sans survol) | `ListeLignesTest::testRG19LigneAcheteeRecemment` (rendu visuel : recette manuelle) | ✅ |
| RG-23 — Totaux de la ligne Sanofi | `CalculPerformanceTest::testRG23TotauxSanofi`, `ListeLignesTest::testRG10RG23LigneSoldee` | ✅ |
| RG-24 — Ratio de regroupement 0,5 | `HistoriqueTest::testRG24RatioDeRegroupement` | ✅ |
| RG-24 — Ratio nul | `HistoriqueTest::testRG24RatioNul` | ✅ |
| RG-25 — Division renseignée dans l'historique | `HistoriqueTest::testRG25DivisionRenseignee` | ✅ |
| RG-26 — Deux lignes sans performance | `ListeLignesTest::testRG26DeuxLignesSansPerformance`, `CalculPerformanceTest::testRG26DeuxLignesSansPerformance` | ✅ |
| RG-27 — Toutes les lignes soldées | `ListeLignesTest::testRG27ToutesLesLignesSoldees` | ✅ |
| RG-16 — Tous les cours obtenus | `Functional/CoursTest::testRG16TousLesCoursObtenus` | ✅ |
| RG-17 — Source injoignable avec un cours déjà connu | `CoursTest::testRG17SourceInjoignableAvecUnCoursConnu` | ✅ |
| RG-18 — Action cotée en dollars (162,00 €) | `CoursTest::testRG18ActionCoteeEnDollars` | ✅ |

### Cas limites de la proposition (110), regroupés par règle

| Règle — cas limites | Tests | Résultat |
|---------------------|-------|----------|
| RG-01 — export « Opérations » / « Opérations sur titres » reconnu à ses en-têtes quel que soit le nom ; colonnes supplémentaires ; date Excel et date texte | `Unit/Import/LecteurExportCourtierTest::testRG01ExportOperationsReconnuAuxEntetes`, `::testRG01ExportOperationsSurTitresReconnuAuxEntetes`, `::testRG01ColonnesSupplementairesTolerees`, `::testRG01DateExcelEtDateTexte` | ✅ |
| RG-02 — .csv / .pdf refusés ; en-têtes inconnus ; .xlsx vide accepté (0/0) | `ImportTest::testRG02FichierNonExcel` (2 cas), `::testRG02EntetesInconnus`, `::testRG02FichierVide`, `LecteurExportCourtierTest::testRG02*` | ✅ |
| RG-03 — type / événement inconnu ; ISIN, date, quantité ; montant absent ; cours illisible ; invalide en dernière ligne ; n° Excel (en-tête et lignes vides compris) ; première opération = ligne 2 ; seule la première erreur citée | `LecteurExportCourtierTest::testRG03RG21MotifsDeRefus` (16 cas), `::testRG03NumeroDeLigneExcel`, `::testRG03PremiereOperationInvalide`, `::testRG03SeuleLaPremiereInvalideEstCitee`, `ImportTest::testRG03InvalideEnDerniereLigne`, `::testRG03AucuneLigneCreee` | ✅ |
| RG-21 — chaque motif mot pour mot (ISIN, date vide/illisible, quantité « abc », montant « - »/vide/« abc », ID vide, cours « abc », « Coupon » ×2) ; division sans montant acceptée | `LecteurExportCourtierTest::testRG03RG21MotifsDeRefus`, `::testRG21DivisionSansMontantAcceptee`, `ImportTest::testRG21IdOperationManquant` | ✅ |
| RG-22 — aucun fichier | `ImportTest::testRG22ImportSansFichier` | ✅ |
| RG-04 — ré-import « Opérations » ; période plus longue ; ré-import « Opérations sur titres » ; multi-ensemble (0/2, 1/2, 2/1) ; même ID deux fois dans un fichier | `ImportTest::testRG04ReimportDuMemeFichier`, `::testRG04PeriodePlusLongue`, `::testRG04ReimportOperationsSurTitres`, `::testRG04DividendesIdentiques` (3 cas), `::testRG04IdEnDoubleDansLeFichier` | ✅ |
| RG-05 — nom le plus récent (y compris ré-import d'un fichier plus ancien) ; soldée puis rachetée ; dividende seul → « Soldée », 0 | `ImportTest::testRG05NomLePlusRecent`, `::testRG05SoldeePuisRachetee`, `::testRG05DividendeSeul` | ✅ |
| RG-06 — devise étrangère : montant EUR du fichier seul ; vente sans frais | `ImportTest::testRG06DeviseEtrangere`, `::testRG06VenteSansFrais` | ✅ |
| RG-07 — 30 × 80 ; taux du jour ; dimanche et 1er mai ; jour de l'import avant publication ; taux introuvable → refus avec message exact | `MontantTransfertTest::testRG07MontantTransfert` (3 cas), `ImportTest::testRG07TauxDuJourDuTransfert`, `::testRG07JourSansTauxPublie` (2 cas), `::testRG07TransfertDuJourAvantPublication`, `::testRG07TauxIndisponible`, `SerieTauxTest`, `BceFournisseurTauxChangeTest` | ✅ |
| RG-20 — 5 242 880 / 5 242 881 octets ; 10 000 / 10 001 lignes ; refus avant le contenu | `ImportTest::testRG20LimiteDeTaille`, `::testRG20RefuseAvantLeContenu`, `LecteurExportCourtierTest::testRG20Taille`, `::testRG20NombreDeLignes`, `::testRG20RefuseAvantLeContenu`, `::testRG20LignesAvantLeContenu` | ✅ (en test ; voir [C1]) |
| RG-08 — aucune ligne | `ListeLignesTest::testRG08AucuneOperationImportee` | ✅ |
| RG-26 — « — » en fin ; même performance → alphabétique ; plusieurs « — » → alphabétique | `CalculPerformanceTest::testRG26Tri`, `::testRG26DeuxLignesSansPerformance`, `ListeLignesTest::testRG26DeuxLignesSansPerformance` | ✅ |
| RG-23 — investi (frais inclus, positif) ; perçu 0,00 € ; dividendes seuls ; division hors totaux | `CalculPerformanceTest::testRG23TotalInvestiEtPercuNul`, `::testRG23DividendesSeuls`, `::testRG23DivisionDansAucunTotal`, `::testRG23TotauxSanofi` | ✅ |
| RG-09 — achat/vente même jour (deux ordres) ; division × ratio ; sans ratio ; achat après ; opération le jour même ; deux divisions (3 cas) | `CalculPerformanceTest::testRG09*` | ✅ |
| RG-10 — quantité nulle / positive | `CalculPerformanceTest::testRG10Statut` | ✅ |
| RG-11 — soldée sans « Cours du » ; sans cours ; division sans ratio avec cours ; cours antérieur ; même jour | `CalculPerformanceTest::testRG11*`, `ListeLignesTest::testRG09DivisionSansRatio`, `::testRG10RG23LigneSoldee` | ✅ |
| RG-12 — flux du même jour additionnés ; soldée ; détenue ; 365 jours / bissextiles ; perte « -12,35 % » | `XirrTest::testRG12FluxDuMemeJourAdditionnes`, `::testRG12CasDeReference` (5 cas), `CalculPerformanceTest::testRG12LigneSoldee`, `::testRG12LigneDetenue`, `FormatExtensionTest::testRG12Pourcentage` | ✅ |
| RG-19 — 364 / 365 / >365 jours ; soldée sur moins d'un an ; « — » jamais atténuée ; aucun texte au survol ; total atténué | `CalculPerformanceTest::testRG19*`, `ListeLignesTest::testRG19LigneAcheteeRecemment`, `::testRG13LigneDetenueJamaisValorisee` | ✅ |
| RG-13 — détenue sans valeur ; même signe ; sans solution | `CalculPerformanceTest::testRG13*`, `XirrTest::testRG13SansSolution` (5 cas) | ✅ |
| RG-14 — date égale → ordre du fichier ; « Valeur actuelle » (quantité, cours converti, montant) ; pas de ligne « Valeur actuelle » sans valeur ; en dernière position | `HistoriqueTest::testRG14DateEgaleOrdreDuFichier`, `::testRG14ValeurActuelleCoursConverti`, `::testRG14SansValeurActuelle`, `::testRG14ValeurActuelleEnDernier` | ✅ |
| RG-24 — « abc » / négatif ; « 1,5 » / « 1.5 » ; ratio 1 ; champ vidé ; ratio modifié | `HistoriqueTest::testRG24RatioInvalide` (2 cas), `::testRG24RatioDecimal` (2 cas), `::testRG24RatioUn`, `::testRG24RatioEfface`, `::testRG24RatioModifie`, `RatioDivisionTypeTest::testRG24Validation` (10 cas), `CalculPerformanceTest::testRG24*` | ✅ |
| RG-25 — libellés ; division sans ratio ; ratio décimal « 0,5 » ; dividende ; division ; vente « -30 » | `ElementHistoriqueTest::testRG25*`, `HistoriqueTest::testRG25*` | ✅ |
| RG-15 — total « — » (sans valeur, division sans ratio) ; toutes soldées → XIRR des seuls flux | `CalculPerformanceTest::testRG15LigneDetenueNonValorisee`, `::testRG15DivisionSansRatio`, `::testRG15ToutesSoldees` | ✅ |
| RG-27 — totaux du total ; valeur actuelle somme / vide ; toutes soldées | `CalculPerformanceTest::testRG27Totaux`, `::testRG27ValeurActuelleVideSansLigneDetenue`, `ListeLignesTest::testRG27Totaux`, `::testRG27ToutesLesLignesSoldees` | ✅ |
| RG-16 — 0 sur 0 ; actualisation répétée ; soldées non actualisées | `CoursTest::testRG16AucuneLigneDetenue`, `::testRG16ActualisationRepetee`, `::testRG16LignesSoldeesNonActualisees`, `YahooFournisseurCoursTest::testRG16*` | ✅ |
| RG-17 — injoignable pour toutes ; action introuvable ; jamais obtenu | `CoursTest::testRG17SourceInjoignablePourToutes`, `::testRG17ActionIntrouvable`, `::testRG17CoursJamaisObtenu`, `YahooFournisseurCoursTest::testRG17CoursIndisponible` (5 cas) | ✅ |
| RG-18 — euros sans conversion ; jour sans taux ; taux indisponible | `CoursTest::testRG18CoursEnEuros`, `::testRG18JourSansTauxPublie`, `::testRG18TauxIndisponible` | ✅ |

Les tests lus vérifient bien le résultat attendu des scénarios (messages comparés mot pour mot, valeurs en base, contenu des cellules), pas seulement l'absence d'erreur. Parcours de bout en bout : `ParcoursCompletTest::testParcoursComplet`.

### À corriger

- [C1] **RG-20 non respectée dans l'environnement réel** — `src/Form/ImportType.php:45` associe l'erreur d'upload PHP `UPLOAD_ERR_INI_SIZE` au message « Import refusé : le fichier dépasse 5 Mo ou 10 000 lignes. ». Or le PHP du poste (`php.ini` de winget) a `upload_max_filesize = 2M` (vérifié : `php -r 'echo ini_get("upload_max_filesize");'` → `2M` ; `post_max_size = 8M`). Avec le serveur documenté (`php -S 127.0.0.1:8000 -t public`), un export de 3 Mo est refusé avec un message qui affirme qu'il dépasse 5 Mo, et le cas limite « 5 242 880 octets : accepté » échoue. Les tests passent uniquement parce que le client de test contourne les limites d'upload de PHP. Correction suggérée : garantir `upload_max_filesize` ≥ 5 Mo (et `post_max_size` au-dessus) pour l'application, par exemple en lançant `php -d upload_max_filesize=6M -d post_max_size=8M -S 127.0.0.1:8000 -t public`, et le faire documenter dans « Environnement local » (décision du coordinateur, `CLAUDE.md` n'est pas modifiable par un sous-agent) ; le guide de recette reprendra cette commande.
- [C2] **Règle PHPStan du projet enfreinte (`@var` pour typer un résultat `mixed`)** — `src/Repository/LigneRepository.php:32` et `:52`, `src/Repository/OperationRepository.php:31`, `:46`, `:69`, `:93` : `/** @var list<…> $x */` sur `getResult()` / `getSingleColumnResult()`. `CLAUDE.md` interdit « @var pour faire taire une erreur ». Correction suggérée : utiliser les méthodes typées par l'extension phpstan-doctrine (`findBy(['isin' => $isins])`, `findBy([], ['id' => 'ASC'])`), ou déclarer un `objectManagerLoader` dans `phpstan.dist.neon` pour que l'extension infère le type des requêtes DQL. Même règle pour les casts de contournement dans les tests : `tests/Functional/ListeLignesTest.php:176` (`(string) …->attr('class')`) et `tests/Unit/Form/RatioDivisionTypeTest.php:22` (`(string) $v->getMessage()`). Le cast `(float)` de `src/Performance/Xirr.php:38` est une conversion voulue (D2), pas un contournement.

### Remarques non bloquantes

- [C3] Écarts au `design.md`, jugés acceptables sur le fond :
  - dernier cours en colonnes de `Ligne` au lieu de l'embeddable `DernierCours` : même schéma, plus simple, sans effet fonctionnel ;
  - une requête BCE par couple devise/date, mémorisée par requête HTTP (`BceFournisseurTauxChange::$memoire`), au lieu d'une requête multi-devises : volume négligeable (quelques lignes) ;
  - fenêtre de 14 jours pour retrouver le dernier taux publié : couvre largement les fermetures TARGET (4 jours consécutifs au plus, à Pâques) ;
  - **appels Yahoo séquentiels** au lieu de parallèles (D5) : la borne « ~10 s » du design ne tient plus ; au pire 3 requêtes de 10 s par ligne détenue (chart, recherche ISIN, chart) quand Yahoo ne répond pas, soit plus d'une minute pour 3 lignes avant tout message. Le résultat reste juste (RG-17). À accepter explicitement, ou paralléliser avec `HttpClientInterface::stream()`.
  - Mettre `design.md` en accord avec ces choix (D3, D5, D6) pour que le document reste vrai.
- [C4] `config/bundles.php` : enregistrement manuel de `DAMADoctrineTestBundle` justifié, car `composer.json` a `"allow-contrib": false` (la recette contrib n'a pas été appliquée, `symfony.lock` n'a aucune entrée `recipe` pour ce paquet). Extension PHPUnit déclarée dans `phpunit.dist.xml`. Acceptable ; l'alternative serait d'autoriser les recettes contrib.
- [C5] Longueurs de colonnes non contrôlées à l'import : `isin` VARCHAR(12), `id_courtier` VARCHAR(32), `symbole` VARCHAR(32), `instrument` VARCHAR(255). Une cellule plus longue (ex. ISIN de 13 caractères) provoque une erreur SQL, donc une page d'erreur 500 au lieu d'un refus propre (aucune écriture grâce à la transaction). Aucun motif de RG-21 ne couvre ce cas : si on veut le traiter, il faut poser la question au donneur d'ordre via l'analyste.
- [C6] Ratio de division : `RatioDivisionType::valider()` accepte tout nombre > 0, mais `Operation::definirRatio()` arrondit à 6 décimales (`NUMERIC(18,6)`). Une saisie de `0,0000001` est donc enregistrée à `0`, et la ligne passe à quantité 0 / « Soldée ». C'est un cas irréaliste, mais il contredit « strictement positif ». Il suffit de refuser un nombre qui s'arrondit à 0 (message RG-24 inchangé).
- [C7] Historique : `LigneController::afficherHistorique()` appelle `Portefeuille::historique()` puis `Portefeuille::performance()`, ce qui exécute deux fois la même requête `OperationRepository::deLaLigne()`. Sans impact à ce volume ; le calcul pourrait être fait une seule fois.
- [C8] Fichiers temporaires laissés par la suite de tests : après mon exécution, deux classeurs d'environ 338 Ko (`export_*.xlsx`, ceux de 9 999 et 10 000 opérations de `LecteurExportCourtierTest::testRG20NombreDeLignes`) restent dans `%TEMP%` (34 fichiers `export_*` accumulés au total, dont des fichiers de 5 Mo). `ClasseurExport::nettoyer()` est pourtant appelé en `tearDown` : vérifier pourquoi ces fichiers lui échappent.
- [C9] `src/Import/LecteurExportCourtier.php:60` : `@filesize()` masque l'avertissement. Un `is_file()`/`is_readable()` préalable serait plus lisible (le cas est déjà filtré en amont par la contrainte `File`).
- [C10] Si le jeton CSRF est invalide, le message de l'erreur de formulaire s'affiche en anglais (« The CSRF token is invalid… ») sur les trois formulaires. Ce cas n'est pas décrit et sans enjeu pour un seul utilisateur.

### Écarts fonctionnels

- [E1] **Résumé en tête de l'historique** (`templates/ligne/historique.html.twig:9-14`) : la page d'historique affiche en tête « Code ISIN », « Statut », « Quantité détenue » (avec « (division à renseigner) ») et « Performance annualisée » (atténuée sur moins d'un an). RG-14 ne décrit que le tableau des opérations et la ligne « Valeur actuelle ». Ce comportement est sans risque, et le test `HistoriqueTest::testRG24*` s'appuie sur `#resume`, mais il n'est décrit nulle part : il faut le faire accepter tel quel par le donneur d'ordre (et compléter RG-14) ou le retirer.
