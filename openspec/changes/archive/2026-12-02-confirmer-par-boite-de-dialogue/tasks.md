## Conventions

- Composer s'appelle `composer.bat` dans Git Bash.
- Cas limites de `proposal.md`, numérotés **C1 à C34 dans l'ordre de la section « Cas limites »** (C1 = double clic d'ouverture, C34 = ligne ou division supprimée entre-temps). Chaque test cite sa RG et son scénario ou son cas (`testRG44_ratioRefuse`, `#[TestDox('RG-44 — Ratio refusé (C12)')]`).
- « Serveur » = PHPUnit actuel (`tests/Unit/`, `tests/Functional/`) ; « Navigateur » = suite `navigateur` (`tests/Navigateur/`, `composer test:navigateur`).
- Accord QT-1 = A : installer `symfony/panther` (dev) et un pilote Chrome, créer **une seule** base `app_test_navigateur`, compléter `CLAUDE.md`. Aucune base supprimée ni recréée ; `app` et `app_test` jamais touchées par ces tâches.

## 1. Essai de faisabilité du test dans un navigateur (D5) — bloquant

- [x] 1.1 (RG-42) Installer `symfony/panther` en dev et le pilote Chrome (`dbrekelmans/bdi`, version majeure de Chrome 158). Écrire **un seul** test d'essai sous Windows avec PHPUnit 13 : ouvrir une page, ouvrir un `<dialog>` de test, Échap, bandeaux avec la session `mock_file` compris. **Si l'essai échoue : ARRÊT et signalement au coordinateur.** Le repli `chrome-php/chrome` n'est pas couvert par l'accord QT-1 ; ne pas l'installer sans nouvel accord.
- [x] 1.2 Si l'essai passe : conserver le dispositif pour 2.x, jeter le test d'essai (remplacé par 8.x).

## 2. Socle de test dans un navigateur (D5)

- [x] 2.1 (RG-41 à RG-50) `phpunit.dist.xml` : suite `navigateur` (`tests/Navigateur/`) distincte, exclue de la suite par défaut (`defaultTestSuite`) ; `PANTHER_APP_ENV=test` en `force="true"`.
- [x] 2.2 `composer.json` : script `test:navigateur` qui fixe `TEST_TOKEN=_navigateur` puis lance la suite `navigateur` ; description ; vérifier que `composer quality` ne lance pas Chrome mais que PHPStan et PHP-CS-Fixer analysent `tests/Navigateur/`.
- [x] 2.3 Créer `app_test_navigateur` (rôle `app`, `CREATEDB`) **une seule fois, sans rien supprimer**, puis la migrer (`doctrine:migrations:migrate -n` avec `TEST_TOKEN=_navigateur`). `app` et `app_test` non touchées. Si la création bloque, signaler.
- [x] 2.4 Classe de base des tests navigateur, avec les garde-fous de D5 :
  1. environnement imposé (`APP_ENV=test` et `TEST_TOKEN` passés explicitement au serveur) ;
  2. `SELECT current_database()` sur la connexion qui efface ; différent de `app_test_navigateur` : exception sans aucune écriture ; l'effacement n'existe qu'à cet endroit ;
  3. contrôle du serveur : import au nom unique enregistré, relu via `/imports` par le serveur, sinon arrêt de la suite ;
  4. échec si `PANTHER_EXTERNAL_BASE_URI` ou `SYMFONY_PROJECT_DEFAULT_ROUTE_URL` est défini ;
  5. classes en `#[SkipDatabaseRollback]` ; lignes effacées avant chaque test, exports en euros (doublures de cours et taux vides).
- [x] 2.5 Test serveur (suite par défaut) du garde-fou 2 : un autre nom de base est refusé, sans écriture.
- [x] 2.6 `tests/Support/` : petit serveur de pannes (autre port, en-têtes CORS, réponse à `OPTIONS`) pour réponse lente, erreur 500 et réponse coupée ; helper qui redirige `detail.url` sur `turbo:before-fetch-request` ; connexion impossible = port fermé. Attentes explicites sur l'état du `<dialog>`, jamais de pause fixe.

## 3. Composant commun (RG-41, RG-42, RG-43, RG-49, RG-48, RG-50)

- [x] 3.1 `templates/base.html.twig` : `<dialog data-controller="boite">` unique avec zone `role="status"` hors du cadre, textes de RG-48 à RG-50 et « Traitement en cours. » dans le Twig.
- [x] 3.2 `assets/controllers/boite_controller.js` (aucun JS propre à une boîte) : D2 points 1 à 12 (cadre créé si `HTMLDialogElement`, `showModal()` protégé par `dialog.open`, `turbo:frame-missing` avec `detail.visit(detail.response)`, erreur interne avant ce point, RG-48 avant et pendant la réponse, panne à l'ouverture vers `window.location`, « Annuler » intercepté, fermeture et vidage sur `close`, `turbo:before-cache` et `pagehide`, sélection rendue au bouton) et D3 (`closedby="none"`, `inert`, `keydown` Échap en capture sous verrou, déverrouillage jamais sur `turbo:submit-end`).
- [x] 3.3 `templates/boite/page.html.twig` (blocs `titre`, `contenu`, `actions`, dans `<turbo-frame id="boite" target="_top">`, boutons « Annuler » en formulaire GET) et `templates/boite/_ouvrir.html.twig` (formulaire GET `data-turbo-frame="boite"`, jamais un lien `<a>`) ; CSS (hauteur bornée, contenu défilant, boutons hors zone défilante, `overflow-wrap: anywhere`, aspect grisé de `inert`).
- [x] 3.4 `assets/app.js` : importer `csrf_protection_controller.js` (D4, CSRF) ; vérifier `importmap.php`.
- [x] 3.5 (RG-41, RG-43) Test serveur : aucune page ordinaire ne contient `turbo-frame#boite` (D2 point 4), pages de toutes les boîtes comprises.

## 4. Suppression d'un import (RG-45, RG-31, RG-32, RG-34, RG-35, RG-43)

- [x] 4.1 `confirmation.html.twig` sur `boite/page.html.twig` (titre « Supprimer un import », `autofocus` sur « Annuler », nombres et avertissement RG-34), bouton de la liste par `_ouvrir` ; `ImportsController` inchangé.
- [x] 4.2 (RG-45) Adapter `SuppressionImportTest` ; test serveur : scénario « Ouverture de la confirmation », titre, `autofocus`, nombres du moment du clic (C26), import sans opération à 0 (C27), page de secours avec mêmes contrôles et effets, « Annuler » vers la page d'origine (C9 pour la suppression), double envoi sans suppression de plus (C10), session expirée (C30), import déjà supprimé à l'ouverture et à la confirmation (C29), succès avec bandeau RG-32 (C28).

## 5. Import dans une boîte (RG-46, RG-22, RG-20, RG-44)

- [x] 5.1 `GET /import` ajouté (gabarit sur `boite/page.html.twig`, titre « Importer un export », champ « Export du courtier (.xlsx) », `autofocus`, `required: false`) ; tout refus (contraintes, `ImportRefuse`) devient une erreur de formulaire en **422** ; succès inchangé ; branche `!isSubmitted()` gardée en 422.
- [x] 5.2 Un seul message pour la page expirée (EF-6) : après `handleRequest()`, si une erreur de la racine a pour cause un `CsrfToken`, `clearErrors(true)` puis cette seule erreur ; partagé par l'import et le ratio.
- [x] 5.3 Option `upload_max_size_message` d'`ImportType` renvoyant `ImportRefuse::FICHIER_TROP_VOLUMINEUX` (défaut « au-delà de 8 Mo », message de RG-20).
- [x] 5.4 Adapter `TestFonctionnel::importer()` (`GET /import`, 422, refus lus dans le formulaire) ; mettre à jour `ImportTest`, `HistoriqueTest` et `ParcoursCompletTest` ; bouton « Importer » de la liste des lignes par `_ouvrir`, champ de la page retiré.
- [x] 5.5 (RG-46, RG-22) Test serveur : scénarios « Import depuis la boîte de dialogue » et « Import sans fichier » ; aucune ligne, bouton affiché et ouvre la boîte (C31) ; fichier refusé RG-02, RG-03, RG-20, RG-21, RG-29 ou taux indisponible RG-07 : 422, message existant, rien d'importé (C13) ; fichier > 2 Mo et envoi de 8 Mo au plus (C15, session valide et expirée) ; page de secours : mêmes contrôles, messages et effets, erreur affichée sur la page, double envoi = second import à 0 opération (C9, C10).
- [x] 5.6 (RG-20, RG-44, RG-22) Test serveur : envoi > 8 Mo, message de RG-20 seul, session expirée ou non (C14) ; session expirée + ratio ou import : « La page a expiré… » et rien d'enregistré (C16) ; session expirée + aucun fichier, fichier refusé ou ratio invalide : page expirée seule, boîte comme page de secours (C17). Test unitaire de la règle EF-6 par `#[DataProvider]` si extraite dans un service ou un écouteur.

## 6. Ratio dans une boîte (RG-47, RG-24, RG-37, RG-38, RG-44)

- [x] 6.1 `GET /ligne/{id}/division/{division}` ajouté, mêmes contrôles que le POST (RG-37, RG-38) ; gabarit de la boîte « Ratio de la division du <date> » prérempli du ratio actuel, `autofocus` sur le champ ; 422 sur ce gabarit ; l'historique n'a plus que les boutons « Saisir le ratio » / « Modifier le ratio » (un par division) ; champ historique retiré. À réaliser en dernier des trois boîtes.
- [x] 6.2 (RG-47, RG-44, RG-24) Adapter `HistoriqueTest` ; test serveur : scénarios « Modifier un ratio » et « Ratio refusé » ; ratio « abc », 0 ou négatif, valeur conservée, ratio enregistré inchangé (C12) ; champ vidé = ratio effacé, « Ratio de division enregistré. », bouton « Saisir le ratio » (C32) ; plusieurs divisions, un bouton chacune, chaque boîte agit sur la sienne (C33) ; ligne ou division supprimée à l'ouverture comme à l'enregistrement : pas de boîte, page et message de RG-37 ou RG-38 (C34) ; page de secours : mêmes contrôles et effets (C9).

## 7. Documentation

- [x] 7.1 `CLAUDE.md`, Definition of Done : ajouter « `composer test:navigateur` vert si le changement touche les boîtes de dialogue, `assets/`, `importmap.php` ou une page qui en ouvre une », et la commande dans la section des quality gates.
- [x] 7.2 Test serveur transversal des rôles de chaque boîte : titre, contenu, bouton d'action et « Annuler » identiques (RG-41, scénario « Même présentation partout »), via `#[DataProvider]` sur les trois boîtes.

## 8. Tests dans un navigateur (D5 ; DataProvider sur les trois boîtes pour les contrôles communs)

- [x] 8.1 (RG-41) Ouverture des trois boîtes, scénario « Même présentation partout » ; double clic à l'ouverture (C1) ; ouverture pour un élément, annulation, ouverture pour un autre (C2) ; contenu long et nom de fichier très long, boutons accessibles (C3) ; double clic sur le bouton de l'action, une seule action, message de la première (C18).
- [x] 8.2 (RG-42) « Annuler » et Échap sur les trois boîtes, rien d'enregistré (C4) ; scénario « Touche Échap » (suppression) ; valeur ou fichier perdu à la réouverture (C5) ; clic en dehors, boîte ouverte, saisie conservée (C6) ; rechargement et retour arrière boîte ouverte (C7) ; position de la page et sélection rendue au bouton.
- [x] 8.3 (RG-43) Boîte non prise en charge : page de secours, scénario « Boîte de dialogue indisponible » ; contenu impossible à charger (C8) ; application arrêtée au clic d'ouverture : page d'erreur du navigateur, rien d'enregistré (C11).
- [x] 8.4 (RG-44 à RG-47, RG-35, RG-31, RG-32, RG-37, RG-38) Boîte conservée après refus avec valeur et message (scénario « Ratio refusé », C12, C13) ; fermée après succès avec bandeau visible (scénarios « Import depuis la boîte de dialogue », « Modifier un ratio », « Ouverture de la confirmation », C28) ; import déjà supprimé (C29) ; session expirée sur import, ratio et confirmation (C16, C30) ; > 8 Mo et > 2 Mo (C14, C15) ; page expirée seule (C17) ; ligne ou division supprimée (C34) ; champ vidé (C32) ; plusieurs divisions (C33) ; nombres au clic (C26, C27) ; aucune ligne (C31) ; scénario « Import sans fichier ».
- [x] 8.5 (RG-48) Connexion impossible sur les trois boîtes (scénario « Application arrêtée », C19) ; coupée pendant la réponse sur une boîte ; boutons et Échap de nouveau actifs, saisie conservée (C20).
- [x] 8.6 (RG-49) « Traitement en cours. », boutons inactifs ; « Annuler » et Échap répétés sans effet, résultat affiché (scénario « Échap pendant un import », C21) ; import > 10 s sans message d'échec (C22) ; application figée : réponse jamais envoyée, la boîte attend sans message d'échec puis un rechargement de la page permet d'en sortir (C23, partiel : « sans limite » n'est vérifiable que sur une durée finie) ; page rechargée pendant le traitement (C24).
- [x] 8.7 (RG-50) Erreur interne sur les trois boîtes : message, boîte ouverte, page d'erreur absente, saisie conservée (scénario « Erreur pendant une suppression », C25) ; RG-48 et RG-50 : sélection rendue au bouton, Échap referme ensuite (C20).

## 9. Vérifications finales

- [x] 9.1 Relire les 34 cas limites C1 à C34 et les scénarios des deltas (RG-22, 41 à 50) : chacun est cité par au moins un test ; ce qui n'est pas testable automatiquement est listé dans le rapport.
- [x] 9.2 `composer.bat test:navigateur` vert, sortie vue.
- [x] 9.3 `composer.bat quality` vert, sortie vue.
- [x] 9.4 `openspec validate confirmer-par-boite-de-dialogue --strict` vert.
- [x] 9.5 Cocher les tâches, ne laisser aucun `dump()`, TODO ou code mort ; aucun commit.
