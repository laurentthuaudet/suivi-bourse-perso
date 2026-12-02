# Tasks

Références : RG-01 à RG-26 (deltas `01-import-operations`, `02-performance-lignes`, `03-cours-en-ligne`), décisions D1 à D9 de `design.md`, décisions E1 à E8 de la proposition. Chaque test cite sa RG et son scénario ou cas limite dans son nom ou un `#[TestDox]`.

## 1. Dépendances et environnement

- [x] 1.1 Resynchroniser `vendor/` avec `composer install` (retire `phpoffice/phpspreadsheet` et `phpoffice/wmf`, non déclarés) ; vérifier que `vendor/phpoffice` n'existe plus (D1)
- [x] 1.2 `composer require openspout/openspout` (lecture .xlsx, RG-01) et vérifier sa présence dans `composer.json` et `composer.lock` (D1)
- [x] 1.3 `composer require symfony/lock` (verrou d'import, RG-04) ; vérifier la recette Flex (`config/packages/lock.yaml`, `LOCK_DSN=flock`) et `debug:autowiring LockFactory` (D4)
- [x] 1.4 `composer require --dev dama/doctrine-test-bundle`, bundle activé en environnement `test` et extension PHPUnit déclarée dans `phpunit.dist.xml` ; vérifier qu'un test fonctionnel laisse `app_test` vide (D7)
- [x] 1.5 Déclarer `ext-bcmath`, `ext-intl`, `ext-xmlreader`, `ext-zip` dans `require` de `composer.json` ; vérifier `composer validate` (D1, D2, D8)
- [x] 1.6 Clients HTTP nommés `yahoo.client` et `bce.client` (`framework.http_client.scoped_clients` : URL de base, `User-Agent` générique, délai 10 s, `max_host_connections: 4`) ; vérifier `debug:container yahoo.client` (RG-07, RG-16, D5, D6)
- [x] 1.7 En `when@test`, `framework.http_client.mock_response_factory` pointant vers une fabrique qui lève une exception ; test qui prouve qu'un appel réseau en environnement de test échoue (D7)
- [x] 1.8 Compléter le contexte métier de `openspec/config.yaml` (objet de l'application, vocabulaire : ligne, opération, opération sur titres, flux, valeur actuelle, performance annualisée) ; vérifier `openspec validate --all --strict` (Impact de la proposition)

## 2. Schéma de données et migration

- [x] 2.1 Enums `TypeOperation` (`ACHAT`, `VENTE`, `TRANSFERT_ENTRANT`, `DIVIDENDE`, `DIVISION`) et `TypeImport` (`OPERATIONS`, `OPERATIONS_SUR_TITRES`) ; libellés d'historique de RG-25 portés par `TypeOperation` (RG-01, RG-03, RG-25, D3)
- [x] 2.2 Entité `Ligne` (`isin` unique, `instrument`, `instrument_date`, `symbole` ; nom et symbole remplacés seulement par une opération plus récente) et embeddable `DernierCours` (`cours_eur`, `cours_date`, valeur et devise d'origine, taux) ; `doctrine:schema:validate --skip-sync` vert (RG-05, RG-11, RG-16, RG-17, RG-18, D3)
- [x] 2.3 Entité `Import` (`type`, `nom_fichier`, `importe_le`, `nb_importees`, `nb_ignorees`) (RG-04, RG-14, D3)
- [x] 2.4 Entité `Operation` (FK `ligne` et `import`, `ligne_fichier`, `type`, `date`, `id_courtier` unique nullable, `quantite`, `cours`, `devise_cours`, `montant_eur`, `taux_change`, `ratio_division`, index `(ligne_id, date)`) ; décimaux manipulés en `BcMath\Number` (RG-04, RG-06, RG-07, RG-09, RG-14, RG-24, D2, D3)
- [x] 2.5 Repositories `LigneRepository`, `OperationRepository` (opérations triées par date, import, ligne du fichier ; `id_courtier` existants par lot ; comptage des opérations sur titres par clé date + ISIN + type + montant) (RG-04, RG-08, RG-14, D9)
- [x] 2.6 Générer la migration (`doctrine:migrations:diff` / `make:migration`) ; relire le SQL (UNIQUE `isin`, UNIQUE `id_courtier`, FK, index) et le `down()` (D3)
- [x] 2.7 `doctrine:migrations:migrate -n` en `--env=test`, puis `migrate prev` et re-migration pour prouver la réversibilité (D3)
- [x] 2.8 `doctrine:migrations:migrate -n` en dev (D3)

## 3. Import des opérations (01-import-operations)

Implémentation

- [x] 3.1 `LecteurExportCourtier` (openspout, lignes vides conservées) : type d'export reconnu aux en-têtes normalisés de la ligne 1 (trim, `’` → `'`, NFC), colonnes repérées par leur nom, numéro de ligne Excel conservé (RG-01, RG-02, RG-03, D1)
- [x] 3.2 Conversion des cellules : date Excel ou texte `JJ/MM/AAAA`, quantités et montants en `Number` (montants au centime), cours « <nombre> <DEVISE> », « - » ou vide = montant absent (RG-01, RG-03, RG-06, D2)
- [x] 3.3 Exception de domaine `ImportRefuse` (n° de ligne et motif), première opération invalide = arrêt ; motifs RG-21 mot pour mot ; division sans montant acceptée (RG-03, RG-21)
- [x] 3.4 Contrôle du volume avant toute lecture du contenu : plus de 2 097 152 octets ou plus de 10 000 lignes (en-tête compris) → « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » ; refus PHP `UPLOAD_ERR_INI_SIZE`/`FORM_SIZE` : même message (RG-20)
- [x] 3.5 Interface `FournisseurTauxChange` (dernier taux publié à la date ou avant ; EUR → 1 sans appel) et `BceFournisseurTauxChange` (API BCE `EXR`, `csvdata`, toute erreur → `null`) (RG-07, RG-18, D6)
- [x] 3.6 Montant d'un transfert entrant : `-(quantité × cours)`, hors euro `÷ taux BCE`, arrondi unique au centime, taux stocké ; taux absent → « Import refusé : ligne <n> du fichier, taux de change <DEV> du <JJ/MM/AAAA> indisponible. Aucune opération n'a été importée. » (RG-07, D2)
- [x] 3.7 Service `ImportOperations` en trois phases (lecture/validation, taux hors transaction, écriture transactionnelle), verrou `LockFactory`, doublons par `id_courtier` et par multi-ensemble, ligne par ISIN, compte rendu « <n> opération(s) importée(s), <m> déjà présente(s) ignorée(s). » (RG-01, RG-04, RG-05, D4)
- [x] 3.8 Formulaire `ImportType` et action `POST /import` (CSRF, flash, redirection) : « Choisissez un fichier à importer. » sans fichier, message RG-02 pour un fichier non .xlsx ou d'en-têtes inconnus, message RG-20 pour un fichier trop gros (RG-01, RG-02, RG-20, RG-22)

Tests des scénarios

- [x] 3.9 Test RG-01 — scénario « Import d'un export « Opérations » » : 9 opérations, « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »
- [x] 3.10 Test RG-02 — scénario « Fichier CSV » : message RG-02, aucune opération en base
- [x] 3.11 Test RG-03 — scénario « Type d'opération inconnu » : « Coupon » en ligne 4, message exact
- [x] 3.12 Test RG-03 — scénario « Dividende sans montant » : ligne 3, « montant en euros manquant »
- [x] 3.13 Test RG-04 — scénario « Ré-import du même fichier » : « 0 opération(s) importée(s), 9 déjà présente(s) ignorée(s). »
- [x] 3.14 Test RG-04 — scénario « Dividendes identiques en partie déjà importés » : « 1 opération(s) importée(s), 1 déjà présente(s) ignorée(s). »
- [x] 3.15 Test RG-05 — scénario « Deux achats du même titre » : une seule ligne « Air Liquide SA »
- [x] 3.16 Test RG-06 — scénario « Achat d'une action en dollars » : flux de -925,30 €
- [x] 3.17 Test RG-07 — scénario « Transfert entrant de 30 actions » : -2 400,00 € au 05/01/2021
- [x] 3.18 Test RG-07 — scénario « Transfert entrant en dollars un samedi » : -900,00 € au 07/03/2026
- [x] 3.19 Test RG-20 — scénario « Fichier de 3 Mo » : message RG-20, aucune opération en base
- [x] 3.20 Test RG-21 — scénario « Événement inconnu » : ligne 5, « événement « Coupon » inconnu »
- [x] 3.21 Test RG-22 — scénario « Import sans fichier » : « Choisissez un fichier à importer. », aucune opération en base

Tests des cas limites

- [x] 3.22 Test RG-01 — fichier « Opérations » reconnu à ses en-têtes quel que soit son nom
- [x] 3.23 Test RG-01 — fichier « Opérations sur titres » reconnu à ses en-têtes quel que soit son nom
- [x] 3.24 Test RG-01 — date Excel et date texte « JJ/MM/AAAA » acceptées
- [x] 3.25 Test RG-02 — fichier non .xlsx (.csv, .pdf) refusé
- [x] 3.26 Test RG-02 — .xlsx d'en-têtes inconnus refusé
- [x] 3.27 Test RG-02 — .xlsx vide (en-têtes seuls) : « 0 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »
- [x] 3.28 Test RG-03 — type « Achat/Vente » inconnu : fichier entier refusé
- [x] 3.29 Test RG-03 — événement inconnu : fichier entier refusé
- [x] 3.30 Test RG-03 — ISIN vide, date vide ou illisible, quantité non numérique : fichier entier refusé
- [x] 3.31 Test RG-03 — achat, vente ou dividende sans montant (« - » ou vide) : fichier entier refusé
- [x] 3.32 Test RG-03 — cours illisible sur un transfert entrant : fichier entier refusé
- [x] 3.33 Test RG-03 — opération invalide en dernière ligne : aucune opération précédente importée
- [x] 3.34 Test RG-03 — numéro de ligne = numéro Excel, en-tête compris, lignes vides comprises
- [x] 3.35 Test RG-03 — première opération invalide : « Import refusé : ligne 2 du fichier, … »
- [x] 3.36 Test RG-03 — plusieurs opérations invalides : seule la première est citée
- [x] 3.37 Test RG-21 — ISIN vide : « code ISIN manquant »
- [x] 3.38 Test RG-21 — date vide ou non reconnue : « date manquante ou illisible »
- [x] 3.39 Test RG-21 — quantité « abc » : « quantité « abc » illisible »
- [x] 3.40 Test RG-21 — montant « - » ou vide (achat, vente, dividende) : « montant en euros manquant »
- [x] 3.41 Test RG-21 — transfert au cours « abc » : « cours « abc » illisible »
- [x] 3.42 Test RG-21 — type « Coupon » et événement « Coupon » : motifs respectifs
- [x] 3.43 Test RG-21 — division d'actions sans montant : acceptée
- [x] 3.44 Test RG-22 — aucun fichier choisi : « Choisissez un fichier à importer. », aucune opération importée
- [x] 3.45 Test RG-04 — ré-import du même fichier « Opérations » : toutes ignorées
- [x] 3.46 Test RG-04 — fichier « Opérations » sur une période plus longue : seules les opérations d'ID inconnu ajoutées
- [x] 3.47 Test RG-04 — ré-import du même fichier « Opérations sur titres » : ignorées
- [x] 3.48 Test RG-04 — deux dividendes identiques dans le même fichier : les deux importés
- [x] 3.49 Test RG-04 — un dividende en base, deux identiques dans le fichier : un importé, un ignoré
- [x] 3.50 Test RG-04 — deux dividendes en base, un seul dans le fichier : aucun importé, un ignoré
- [x] 3.51 Test RG-05 — nom d'instrument différent : même ligne, nom de l'opération la plus récente
- [x] 3.52 Test RG-05 — ligne soldée puis rachetée : une seule ligne
- [x] 3.53 Test RG-05 — dividende sur un ISIN sans achat ni transfert : ligne « Soldée », quantité 0
- [x] 3.54 Test RG-06 — devise étrangère : seul le montant en euros du fichier est utilisé
- [x] 3.55 Test RG-06 — vente sans frais : montant pris tel quel
- [x] 3.56 Test RG-07 — transfert entrant : 30 × 80,00 = -2 400,00 €
- [x] 3.57 Test RG-07 — transfert hors euro : taux du jour du transfert
- [x] 3.58 Test RG-07 — transfert hors euro un samedi, dimanche ou jour férié : dernier taux publié avant
- [x] 3.59 Test RG-07 — transfert hors euro du jour de l'import, avant publication : dernier taux publié avant
- [x] 3.60 Test RG-07 — aucun taux obtenable : « Import refusé : ligne <n> du fichier, taux de change USD du 02/03/2026 indisponible. Aucune opération n'a été importée. »
- [x] 3.61 Test RG-20 — 2 097 152 octets accepté ; 2 097 153 refusé avec le message RG-20
- [x] 3.62 Test RG-20 — 10 000 lignes (en-tête compris) accepté ; 10 001 refusé
- [x] 3.63 Test RG-20 — fichier trop volumineux refusé avant toute vérification du contenu
- [x] 3.64 Test unitaire RG-07, RG-18 — `BceFournisseurTauxChange` avec `MockHttpClient` : taux nominal, jour sans taux, erreur HTTP, réponse vide → `null`
- [x] 3.65 Contrôle de l'« ID d'opération » : vide → « ID d'opération manquant » (RG-03, RG-21)
- [x] 3.66 Test RG-01 — colonnes supplémentaires ignorées, export reconnu
- [x] 3.67 Test RG-21 — achat au montant « abc » : « montant en euros manquant »
- [x] 3.68 Test RG-21 — « ID d'opération » vide : « Import refusé : ligne <n> du fichier, ID d'opération manquant. Aucune opération n'a été importée. »
- [x] 3.69 Test RG-04 — même ID d'opération deux fois dans un fichier (base vide) : « 1 opération(s) importée(s), 1 déjà présente(s) ignorée(s). »
- [x] 3.70 Longueurs maximales des cellules, comptées en caractères, dans les deux exports : code ISIN 12, ID d'opération 32, symbole 32, nom d'instrument 255 (RG-29)
- [x] 3.71 Test RG-29 — scénario « Code ISIN trop long » : « FR00001205789 » en ligne 2, message exact
- [x] 3.72 Test RG-29 — ISIN 12 / 13, ID 32 / 33, symbole 32 / 33, instrument 255 / 256 caractères ; accents comptés pour 1 caractère ; export « Opérations sur titres »
- [x] 3.73 Message « La page a expiré : rechargez-la puis recommencez. » sur jeton de sécurité invalide (option `csrf_message` des trois formulaires) (RG-01, RG-16, RG-24)
- [x] 3.74 Test RG-01 — formulaire d'import expiré : message, aucune opération importée
- [x] 3.75 Test RG-20 — refus de PHP (`UPLOAD_ERR_INI_SIZE`) : message RG-20
- [x] 3.76 Lecture du fichier sans `@filesize` (contrôle `is_file`/`is_readable` préalable) ; tests sans fichier temporaire résiduel (C8, C9)

## 4. Quantité, totaux et performance (02-performance-lignes)

Implémentation

- [x] 4.1 Calcul de la quantité détenue : opérations triées (date, import, ligne du fichier), division appliquée à la quantité détenue strictement avant sa date, division sans ratio ignorée et signalée (RG-09, RG-10, D8)
- [x] 4.2 Service pur `Xirr` : préconditions, Newton-Raphson depuis 0,1, repli grille + bissection, `null` sans solution, jours / 365 (RG-12, RG-13, D8)
- [x] 4.3 `CalculPerformance` : totaux investi/perçu, flux par jour, valeur actuelle (vide si pas de cours ou division sans ratio) datée du plus tardif entre cours et dernier flux, XIRR, statut, atténuation (RG-09 à RG-13, RG-19, RG-23)
- [x] 4.4 « Total portefeuille » : sommes des totaux, valeur actuelle des lignes détenues (vide si l'une manque), XIRR global, « — » si une ligne détenue n'a pas de valeur actuelle ou a une division sans ratio, atténuation (RG-15, RG-19, RG-27)
- [x] 4.5 Tri : performance décroissante, « — » en fin, puis nom d'instrument alphabétique (RG-26)
- [x] 4.6 Historique : opérations par date puis ordre du fichier, libellés et cases vides de RG-25, « Valeur actuelle » en dernier (RG-14, RG-25)
- [x] 4.7 Saisie du ratio : formulaire « Nombre d'actions obtenues pour 1 action », bouton « Enregistrer », virgule ou point, champ vide = ratio effacé, « Ratio de division enregistré. » / « Le ratio doit être un nombre strictement positif. » (RG-24)

Tests des scénarios

- [x] 4.8 Test RG-08 — scénario « Aucune opération importée » : message et bouton « Importer »
- [x] 4.9 Test RG-09 — scénario « Division d'actions renseignée » : 5, ratio 10 → 50
- [x] 4.10 Test RG-09 — scénario « Division sans ratio » : « 5 (division à renseigner) »
- [x] 4.11 Test RG-10 — scénario « Ligne entièrement vendue » : « Soldée »
- [x] 4.12 Test RG-11 — scénario « Valorisation au dernier cours récupéré » : 1 400,00 €, « Cours du » 01/12/2026
- [x] 4.13 Test RG-11 — scénario « Cours antérieur au dernier achat » : valeur datée du 01/12/2026, « Cours du » 30/11/2026
- [x] 4.14 Test RG-12 — scénario « Ligne soldée sur un an » : « 10,00 % »
- [x] 4.15 Test RG-13 — scénario « Ligne détenue jamais valorisée » : « — »
- [x] 4.16 Test RG-14 — scénario « Historique d'une ligne soldée » : transfert, dividende, vente dans l'ordre
- [x] 4.17 Test RG-15 — scénario « Ligne détenue non valorisée » : total à « — »
- [x] 4.18 Test RG-15 — scénario « Ligne détenue avec division sans ratio » : total à « — »
- [x] 4.19 Test RG-19 — scénario « Ligne achetée récemment » : atténuée, sans `title` (rendu visuel en recette manuelle)
- [x] 4.20 Test RG-23 — scénario « Totaux de la ligne Sanofi » : investi 2 400,00 €, perçu 2 797,30 €
- [x] 4.21 Test RG-24 — scénario « Ratio de regroupement » : 0,5 accepté, quantité multipliée par 0,5
- [x] 4.22 Test RG-24 — scénario « Ratio nul » : message d'erreur, ratio précédent conservé
- [x] 4.23 Test RG-25 — scénario « Division renseignée dans l'historique » : « Division d'actions (ratio 10) », sans quantité, cours ni montant
- [x] 4.24 Test RG-26 — scénario « Deux lignes sans performance » : LVMH avant NVIDIA, en fin de liste

Tests des cas limites

- [x] 4.25 Test RG-08 — aucune opération : « Aucune ligne. Importez un export de votre courtier. »
- [x] 4.26 Test RG-26 — lignes à « — » en fin de liste
- [x] 4.27 Test RG-26 — même performance : ordre alphabétique
- [x] 4.28 Test RG-26 — plusieurs lignes à « — » : ordre alphabétique
- [x] 4.29 Test RG-23 — total investi : achats et transferts, frais inclus, en positif
- [x] 4.30 Test RG-23 — total perçu : ventes et dividendes ; sans vente ni dividende : 0,00 €
- [x] 4.31 Test RG-23 — ligne de dividendes seuls : total investi 0,00 €
- [x] 4.32 Test RG-23 — division : dans aucun total
- [x] 4.33 Test RG-09 — achat et vente le même jour, quel que soit l'ordre
- [x] 4.34 Test RG-09 — division : quantité avant la date × ratio
- [x] 4.35 Test RG-09 — division sans ratio : ignorée, « (division à renseigner) », valeur actuelle vide, « — »
- [x] 4.36 Test RG-09 — achat après une division : non multiplié
- [x] 4.37 Test RG-09 — achat ou vente le jour de la division : non multiplié
- [x] 4.38 Test RG-09 — deux divisions : un ratio chacune ; l'un manque → « (division à renseigner) »
- [x] 4.39 Test RG-10 — quantité nulle « Soldée », positive « Détenue »
- [x] 4.40 Test RG-11 — ligne soldée : pas de valeur actuelle, « Cours du » vide
- [x] 4.41 Test RG-11 — ligne détenue sans cours : « Valeur actuelle » et « Cours du » vides
- [x] 4.42 Test RG-11 — division sans ratio avec cours : « Valeur actuelle » vide, « Cours du » affiché
- [x] 4.43 Test RG-11 — cours antérieur au dernier flux : valeur datée du dernier flux
- [x] 4.44 Test RG-11 — cours du même jour que le dernier flux : valeur datée de ce jour
- [x] 4.45 Test RG-12 — flux du même jour additionnés
- [x] 4.46 Test RG-12 — ligne soldée : XIRR sur ses seuls flux
- [x] 4.47 Test RG-12 — ligne détenue : valeur actuelle comme flux positif
- [x] 4.48 Test RG-12 — année de 365 jours, bissextiles comprises
- [x] 4.49 Test RG-12 — perte avec signe moins (« -12,35 % »)
- [x] 4.50 Test RG-19 — 364 jours : atténuée
- [x] 4.51 Test RG-19 — 365 jours ou plus : normale
- [x] 4.52 Test RG-19 — ligne soldée sur moins de 365 jours : atténuée
- [x] 4.53 Test RG-19 — « — » jamais atténuée
- [x] 4.54 Test RG-19 — atténuée : aucun texte au survol
- [x] 4.55 Test RG-19 — « Total portefeuille » sur moins de 365 jours : atténué
- [x] 4.56 Test RG-13 — ligne détenue sans valeur actuelle : « — »
- [x] 4.57 Test RG-13 — flux tous de même signe : « — »
- [x] 4.58 Test RG-13 — calcul sans solution : « — »
- [x] 4.59 Test RG-14 — tri par date croissante, à date égale ordre du fichier
- [x] 4.60 Test RG-14 — « Valeur actuelle » en dernière position
- [x] 4.61 Test RG-24 — ratio « abc » ou négatif : message d'erreur, ratio précédent conservé
- [x] 4.62 Test RG-24 — ratio « 1,5 » ou « 1.5 » accepté
- [x] 4.63 Test RG-24 — ratio 1 accepté, quantité inchangée
- [x] 4.64 Test RG-24 — champ vidé : ratio effacé, « (division à renseigner) » et « — »
- [x] 4.65 Test RG-24 — ratio modifié : quantité, valeur et performances recalculées
- [x] 4.66 Test RG-25 — libellés « Achat », « Vente », « Dividende »
- [x] 4.67 Test RG-25 — division sans ratio : « Division d'actions (ratio à renseigner) »
- [x] 4.68 Test RG-25 — ratio décimal avec virgule : « Division d'actions (ratio 0,5) »
- [x] 4.69 Test RG-25 — dividende : quantité et cours vides, montant affiché
- [x] 4.70 Test RG-25 — division : quantité, cours et montant vides
- [x] 4.71 Test RG-15 — total « — » si une ligne détenue sans valeur actuelle
- [x] 4.72 Test RG-15 — total « — » si une ligne détenue a une division sans ratio
- [x] 4.73 Test RG-27 — totaux investi/perçu du total : somme de toutes les lignes
- [x] 4.74 Test RG-27 — valeur actuelle du total : somme des détenues, vide si l'une manque
- [x] 4.75 Test RG-15 — toutes les lignes soldées : performance globale sur les seuls flux
- [x] 4.76 Test RG-27 — scénario « Toutes les lignes soldées » : « Valeur actuelle » du total vide, totaux affichés
- [x] 4.77 Test RG-27 — toutes les lignes soldées : valeur actuelle du total vide (calcul)
- [x] 4.78 Test RG-14 — ligne « Valeur actuelle » : quantité détenue, cours en euros converti hors euro, montant
- [x] 4.79 Test RG-14 — ligne détenue sans valeur actuelle (aucun cours, division sans ratio) : pas de ligne « Valeur actuelle »
- [x] 4.80 Test RG-25 — vente « -30 », achat et transfert entrant en positif
- [x] 4.81 Résumé en tête de l'historique (instrument, code ISIN, statut, quantité détenue, performance), calculé une seule fois avec l'historique (RG-28, C7)
- [x] 4.82 Test RG-28 — scénario « Résumé d'une ligne soldée » (Sanofi)
- [x] 4.83 Test RG-28 — division sans ratio : « … (division à renseigner) » et « — »
- [x] 4.84 Test RG-28 — ligne de moins d'un an : performance atténuée
- [x] 4.85 Test RG-28 — ligne détenue sans valeur actuelle : « — »
- [x] 4.86 Ratio qui vaut 0 une fois arrondi à 6 décimales refusé ; ratio enregistré arrondi à 6 décimales (RG-24, C6)
- [x] 4.87 Test RG-24 — 0,0000001 refusé, ratio précédent conservé
- [x] 4.88 Test RG-24 — 0,000001 accepté ; 1,23456789 enregistré 1,234568
- [x] 4.89 Test RG-24 — formulaire du ratio expiré : ratio inchangé, message d'expiration
- [x] 4.90 Repositories sans `@var` ni requête DQL non typée : `findBy` typés (C2)

## 5. Cours et taux en ligne (03-cours-en-ligne)

Implémentation

- [x] 5.1 Interface `FournisseurCours` et `YahooFournisseurCours` : symbole + place MIC → suffixe Yahoo, secours par ISIN, `GBp` → GBP ÷ 100, toute erreur → `null` (RG-16, RG-17, D5)
- [x] 5.2 Service `ActualisationCours` : lignes détenues seulement, conversion `÷ taux`, dernier cours remplacé, « Cours actualisés : <n> sur <total>. » et un message RG-17 par ligne en échec (RG-16, RG-17, RG-18)
- [x] 5.3 Action `POST /cours/actualiser` (CSRF, flash, redirection) (RG-16)
- [x] 5.4 Doublures en mémoire de `FournisseurCours` et `FournisseurTauxChange` en environnement `test` (D7)

Tests des scénarios

- [x] 5.5 Test RG-16 — scénario « Tous les cours obtenus » : « Cours actualisés : 3 sur 3. », « Cours du » renseigné
- [x] 5.6 Test RG-17 — scénario « Source injoignable avec un cours déjà connu » : message, valeur actuelle conservée
- [x] 5.7 Test RG-18 — scénario « Action cotée en dollars » : 162,00 €

Tests des cas limites

- [x] 5.8 Test RG-16 — aucune ligne détenue : « Cours actualisés : 0 sur 0. »
- [x] 5.9 Test RG-16 — actualisation répétée : le plus récent remplace le précédent
- [x] 5.10 Test RG-16 — lignes soldées non actualisées
- [x] 5.11 Test RG-17 — source injoignable pour toutes : un message par ligne, derniers cours conservés
- [x] 5.12 Test RG-17 — action introuvable : cours indisponible
- [x] 5.13 Test RG-17 — cours jamais obtenu : « … aucun cours connu. » et « — »
- [x] 5.14 Test RG-18 — cours en euros : aucune conversion
- [x] 5.15 Test RG-18 — jour sans taux publié : dernier taux publié avant
- [x] 5.16 Test RG-18 — taux indisponible : cours indisponible
- [x] 5.17 Test unitaire RG-16, RG-17 — `YahooFournisseurCours` avec `MockHttpClient` : place EU et US, `GBp`, secours ISIN, symbole inconnu, HTTP 429, JSON tronqué
- [x] 5.18 Appels Yahoo en parallèle (requêtes lancées avant lecture, par étape), actualisation bornée à 10 s ; `design.md` mis à jour (D3, D5, D6) (RG-16, C3)
- [x] 5.19 Test RG-16 — plusieurs lignes : requêtes lancées ensemble, un cours par code ISIN
- [x] 5.20 Test RG-16 — « Actualiser les cours » expiré : aucun cours récupéré, message d'expiration

## 6. Écrans Twig

- [x] 6.1 Gabarit de base : messages flash, classe d'atténuation sans `title` ; `lint:twig` vert (RG-19)
- [x] 6.2 Liste `GET /` : colonnes de RG-08, « Total portefeuille », boutons « Importer » et « Actualiser les cours », liens vers l'historique (RG-08, RG-15, RG-16)
- [x] 6.3 Extension Twig de formatage (pourcentage à 2 décimales, montants en euros, quantités, dates JJ/MM/AAAA, ratio avec virgule) ; test unitaire RG-12, RG-25
- [x] 6.4 Historique `GET /ligne/{id}` avec formulaire de ratio pour chaque division ; 404 pour une ligne inconnue (RG-14, RG-24, RG-25)

## 7. Intégration et quality gates

- [x] 7.1 Parcours de bout en bout sur fichiers synthétiques : import « Opérations » puis « Opérations sur titres », saisie du ratio, actualisation, liste et historique (RG-01 à RG-26)
- [x] 7.2 Aucun fichier de `.exemple/` dans les fixtures, aucun appel réseau en test (D7)
- [x] 7.3 `composer quality` vert — sortie à l'appui
- [x] 7.4 `openspec validate suivre-performance-annualisee-lignes --strict` vert — sortie à l'appui

## Workflow follow-up

- Contrôle par le `controleur` (`controle.md` au verdict CONFORME).
- Recette métier par le donneur d'ordre (`recette-metier.md`), dont le rendu atténué de RG-19 et un import des vrais fichiers de `.exemple/`.
- Archivage `openspec archive suivre-performance-annualisee-lignes` (commit dédié), puis merge `--no-ff` dans `main` sur accord explicite.
