# Design

## Context

Voir `proposal.md` et les deltas. Avis demandé sur la stratégie de test et sur le composant commun. Aucune donnée, migration ni reprise.

Constats faits le 02/12/2026 dans le dépôt et sur le poste :

- **Turbo et Stimulus sont actifs.** `base.html.twig` charge `importmap('app')`, `controllers.json` active `turbo-core`, et Turbo 8.0.23 et Stimulus 3.2.2 sont dans `assets/vendor`. Les adresses versionnées des fichiers JS répondent 200 avec `php -S 127.0.0.1:<port> -t public`.
- **Aucun test n'exécute de JavaScript** : `symfony/browser-kit` simule des requêtes sans navigateur.
- Chrome et Edge 158 sont installés, sans pilote ; Firefox est absent.
- `SuppressionImport` est déjà idempotent sous verrou.
- **Défaut existant** : un envoi au-delà de `post_max_size` (8 Mo) produit « The uploaded file was too large… » au lieu du message de RG-20. Symfony soumet alors le formulaire lui-même, donc la branche `!isSubmitted()` de `ImportController` ne s'applique pas. Constaté en mémoire avec `ImportType`, corrigé par D4.

**Maquette jetable** (hors dépôt, supprimée) : Turbo 8.0.23 du projet, petit serveur HTTP local, Chrome 158.0.8127.38 sans affichage, touches et clics envoyés par le protocole de débogage. Les comportements marqués « maquette » y ont été observés ; le reste vient de la lecture du code.

## Goals / Non-Goals

**Goals:** un seul composant, sans code JavaScript propre à une boîte ; la même adresse et le même gabarit pour la boîte et la page de secours.

**Non-Goals:** import de plusieurs fichiers, évolution des bandeaux, nouvelle dépendance d'exécution, délai maximal de traitement (EF-1), gestion des pannes et du double clic sur la page de secours (EF-4).

## Decisions

### D1 — `<dialog>` natif, Turbo Frame et un contrôleur Stimulus

| Option | Pour | Contre |
|--------|------|--------|
| **`<dialog>` + Turbo Frame** (retenu) | Échap, inertie de la page, assombrissement et clic en dehors sans effet sont natifs ; envoi de fichier et en-tête CSRF gérés par Turbo | Quelques pièges de Turbo, traités en D2 |
| `<dialog>` + `fetch` maison | Contrôle total | Réécrit ce que Turbo fait déjà |
| Boîte présente dans chaque page, sans chargement | Pas de requête à l'ouverture | Nombres de RG-45 figés au chargement ; pas de page de secours sans second gabarit |

Pièces, toutes génériques :

- `assets/controllers/boite_controller.js` et un `<dialog data-controller="boite">` unique dans `base.html.twig`. Les textes (RG-48 à RG-50) sont dans le Twig, pas dans le JS. Une zone de message (`role="status"`) est dans le `<dialog>`, **hors du cadre**.
- `templates/boite/page.html.twig` : étend `base.html.twig`, blocs `titre`, `contenu` et `actions`, le tout dans `<turbo-frame id="boite" target="_top">`.
- `templates/boite/_ouvrir.html.twig` : bouton d'ouverture, soit `<form method="get" action="…" data-turbo-frame="boite"><button type="submit">`.

Une nouvelle boîte = une route GET, une route POST, un gabarit qui étend `boite/page.html.twig`.

### D2 — Cycle de vie

1. **Ouverture** (maquette). Le contrôleur crée un `<turbo-frame id="boite">` vide dans le `<dialog>`. Le serveur renvoie toujours la page entière ; Turbo en extrait le contenu du cadre. Sur `turbo:frame-render`, `showModal()` si la boîte n'est pas déjà ouverte.
2. **Page de secours (RG-43).** Le cadre n'est créé que si `HTMLDialogElement` existe et si la page n'a pas déjà un `turbo-frame#boite`. Sans cadre, Turbo fait une visite ordinaire ; sans JavaScript, le formulaire GET ouvre la page. `target="_top"` n'agit que sur la page de secours : Turbo copie le contenu du cadre, pas ses attributs.
3. **Saisie refusée (RG-44)** (maquette). Réponse **422** avec le même gabarit : contenu remplacé, boîte ouverte. Un champ de fichier ressort vide.
4. **Réponse sans cadre : succès, RG-31 expirée, RG-35, RG-37, RG-38** (maquette pour le succès). `turbo:frame-missing` : `preventDefault()` puis `detail.visit(detail.response)`, qui affiche **la réponse déjà reçue**. Ni `turbo-visit-control: reload` ni seconde requête : le bandeau, déjà consommé, serait perdu. **Aucune page ordinaire ne doit contenir `turbo-frame#boite` dans son HTML** (test serveur dédié).
5. **Erreur interne après une action (RG-50)** (maquette). Elle est interceptée **avant** le point 4, sinon la page d'erreur remplacerait la page en cours. Sur `turbo:before-fetch-response` venant d'un formulaire de la boîte, si `fetchResponse.serverError` : `preventDefault()`, message de RG-50, déverrouillage (D3). Le contenu n'est pas remplacé, donc fichier et valeur sont conservés. Vaut aussi quand l'action réussit et que la page d'arrivée échoue : « vérifier le résultat » reste juste.
6. **Connexion impossible ou coupée (RG-48)** (maquette pour une coupure avant et pendant la réponse). Deux chemins, même message, même déverrouillage :
   - avant la réponse : `turbo:fetch-request-error` venant d'un formulaire de la boîte ;
   - **pendant** la réponse : Turbo n'émet pas cet événement. Dans `turbo:before-fetch-response`, ajouter `fetchResponse.responseHTML.catch(…)`.
7. **Panne au clic d'ouverture (RG-43, EF-5).** `turbo:fetch-request-error` venant d'un bouton d'ouverture : `window.location` vers l'adresse du formulaire, donc la page de secours ou la page d'erreur du navigateur. Une réponse 500 à l'ouverture suit le point 4 et affiche la page d'erreur, comme voulu.
8. **Traitement en cours (RG-49).** Voir D3.
9. **Fermeture (RG-42).** « Annuler » est un bouton d'un formulaire GET vers la page d'origine (valable sur la page de secours) ; dans la boîte, le contrôleur l'intercepte et ferme. À l'événement `close`, cadre recréé vide et message effacé.
10. **Sélection rendue au bouton.** Turbo désactive le bouton d'ouverture pendant la requête, ce qui peut lui faire perdre la sélection. Le contrôleur mémorise le bouton et appelle `focus({preventScroll: true})`.
11. **Retour arrière et rechargement.** Fermeture et vidage sur `turbo:before-cache` et `pagehide`, traitement en cours compris, sinon la copie en cache réaffiche une boîte ouverte non modale.
12. **Double clic** (maquette : une seule requête par action). Turbo désactive le bouton dès l'envoi ; `showModal()` est protégé par `dialog.open`.

Sélection initiale : `autofocus` sur « Annuler » (RG-45) ou sur le champ (RG-46, RG-47). Mise en page : hauteur bornée à la fenêtre, contenu défilant, boutons hors de la zone défilante, `overflow-wrap: anywhere`.

Ne jamais ouvrir une boîte par un lien `<a>` : Turbo précharge les liens au survol, ce qui figerait les nombres de RG-45 et consommerait le bandeau de RG-35.

### D3 — Verrou pendant l'envoi (RG-49)

Échap envoyé à une boîte modale, état relevé après 1, 2 puis 10 appuis, touche répétée puis maintenue (maquette, Chrome 158) :

| Mécanisme | Boîte encore ouverte ? |
|-----------|------------------------|
| Aucun | Non, fermée dès le 1er appui |
| `preventDefault()` sur l'événement `cancel` | **Non : fermée au 2e appui.** À proscrire |
| **`closedby="none"` posé sur la boîte déjà ouverte** (retenu) | Oui, dans tous les cas |
| `preventDefault()` sur `keydown` Échap, en capture sur `document` | Oui, dans tous les cas |

- **Verrouiller** sur `turbo:submit-start` d'un formulaire de la boîte : `closedby="none"`, `inert` sur le cadre (boutons et champs inactifs, aspect grisé en CSS), message « Traitement en cours. ». Le `preventDefault()` sur `keydown`, actif seulement sous verrou, couvre les navigateurs sans `closedby`. Dans la maquette, `closedby` et `inert` ont tenu 6 appuis pendant un envoi réel.
- **Déverrouiller** (`closedby="closerequest"`, `inert` retiré) seulement quand un contenu remplace l'ancien (D2, point 3), qu'un message de RG-48 ou RG-50 s'affiche, ou que la page est quittée. **Jamais sur `turbo:submit-end`** : Turbo l'émet dès les en-têtes de la réponse et réactive alors le bouton, ce qui rouvrirait une fenêtre au double envoi.
- `inert` fait perdre la sélection : la rendre au bouton de l'action après RG-48 ou RG-50. Échap referme ensuite la boîte normalement (maquette).
- Aucun délai maximal. Recharger la page reste possible.

### D4 — Serveur

| Action | Changement |
|--------|------------|
| Suppression | `confirmation.html.twig` sur `boite/page.html.twig`, bouton de la liste par `_ouvrir`. `ImportsController` inchangé, session expirée comprise (RG-31) |
| Import | `GET /import` ajouté. Tout refus devient une erreur de formulaire en 422 : contraintes et `ImportRefuse`. Succès inchangé |
| Ratio (Q6 = oui) | `GET /ligne/{id}/division/{division}` ajouté, mêmes contrôles que le POST (RG-37, RG-38) ; 422 sur le gabarit de la boîte ; l'historique n'a plus que des boutons |

- **CSRF.** La protection actuelle fonctionne dans un cadre Turbo. Mais `csrf_protection_controller.js` est chargé à la demande : un formulaire arrivé dans la boîte et envoyé aussitôt peut partir avant lui, et être refusé si un envoi précédent avait utilisé le double envoi. Correction : l'importer dans `assets/app.js`. Rien n'est assoupli.
- **Page expirée, un seul message (EF-6).** Après `handleRequest()`, si une erreur de la racine a pour cause un `CsrfToken` : `clearErrors(true)` puis rajouter cette seule erreur. Un seul endroit, partagé par l'import et le ratio. Vérifié en mémoire avec `ImportType`. Vider les groupes de validation ne suffirait pas : `FileType` ajoute ses erreurs d'envoi lui-même.
- **Au-delà de `post_max_size` (RG-20).** Option `upload_max_size_message` d'`ImportType` renvoyant `ImportRefuse::FICHIER_TROP_VOLUMINEUX`. PHP a vidé la requête, Symfony ne contrôle pas le jeton : le message de RG-20 est seul, même session expirée. Vérifié en mémoire. Garder la branche `!isSubmitted()` pour une requête sans champ, en 422.

Tests existants : `TestFonctionnel::importer()` part de `#formulaire-import` sur `/` et attend une redirection ; l'adapter à `GET /import` et au 422. Les refus attendus dans `#messages` se liront dans le formulaire. Surtout `ImportTest` et `HistoriqueTest`.

### D5 — Stratégie de test (QT-1 = A)

**Côté serveur (PHPUnit actuel)** : contenu, titres, boutons et `autofocus` ; pages de secours, y compris leurs erreurs ; 422 et messages ; EF-6 et `post_max_size` ; redirections et bandeaux ; absence de `turbo-frame#boite` sur les pages ordinaires.

**Dans le navigateur** (`tests/Navigateur/`) :

| RG | Contrôles |
|----|-----------|
| RG-41 | Ouverture des trois boîtes ; double clic à l'ouverture et sur l'action ; ouverture d'un second élément après annulation ; contenu long |
| RG-42 | « Annuler » et Échap sur les trois boîtes, saisie perdue ; clic en dehors ; rechargement et retour arrière ; position et sélection rendues |
| RG-43 | Bascule vers la page de secours : boîte non prise en charge, contenu impossible à charger |
| RG-44 à RG-47, RG-35 | Boîte conservée après refus ; fermée après succès, bandeau visible ; import déjà supprimé |
| RG-48 | Connexion impossible sur les trois boîtes, coupée pendant la réponse sur une ; saisie conservée, Échap et boutons actifs ensuite |
| RG-49 | « Traitement en cours. », boutons inactifs, « Annuler » et Échap répété sans effet, aucun message d'échec après 10 s, puis résultat affiché ; page rechargée pendant le traitement |
| RG-50 | Erreur interne sur les trois boîtes : message, boîte ouverte, page d'erreur absente, saisie conservée |

Les contrôles communs sont joués sur chaque boîte par DataProvider.

| Option | Compatibilité (métadonnées et sources publiques) | Coût et risques |
|--------|------------------------------|-----------------|
| **`symfony/panther` 2.4.0** (retenu) | PHP 8.5 et Symfony 8 annoncés ; extension prévue pour PHPUnit >= 10, PHPUnit 13 **à essayer** | `chromedriver` (par `dbrekelmans/bdi`) à la version majeure de Chrome |
| `chrome-php/chrome` 1.17.0 | PHP 8.5 et Symfony 8 acceptés | Testé par ses auteurs sous Linux seulement ; serveur et assertions à écrire. Repli non couvert par l'accord QT-1 : le redemander |
| Playwright | Indépendant de PHPUnit en Node | Second langage de test et `package.json` |
| jsdom | Sans objet | Pas un navigateur réel |
| Recette manuelle | Sans objet | Écartée par QT-1 |

- Suite PHPUnit `navigateur` distincte, exclue de la suite par défaut (`defaultTestSuite`), lancée par `composer test:navigateur`. Exigée du développeur puis du contrôleur quand le diff touche `assets/`, `importmap.php`, `templates/base.html.twig`, `templates/boite/` ou une page qui ouvre une boîte.
- `composer quality` ne lance pas Chrome ; PHPStan et PHP-CS-Fixer analysent ces tests.
- **Première tâche : un essai d'un seul test** (ouvrir, Échap) sous Windows et PHPUnit 13, bandeaux avec la session `mock_file` compris. En cas d'échec, s'arrêter et le signaler.
- **Provoquer les pannes** sans route de test dans l'application : dans la page, `turbo:before-fetch-request` redirige `detail.url`. Connexion impossible : vers un port fermé. Réponse lente, erreur 500 ou réponse coupée : vers un petit serveur de `tests/Support/` (autre port, donc en-têtes CORS et réponse à la requête préalable `OPTIONS` à prévoir). Attentes explicites, jamais de pause fixe.

**Base `app_test_navigateur`.** Le navigateur parle à un autre processus PHP, qui ne voit pas la transaction annulée par DAMA : les données sont réellement enregistrées. Classes marquées `#[SkipDatabaseRollback]`. Base créée une fois et migrée à l'implémentation (accord QT-1) ; `app` et `app_test` ne sont jamais touchées. `TEST_TOKEN=_navigateur` donne ce nom par `doctrine.yaml`. Les lignes, pas la base, sont effacées avant chaque test.

Garde-fous obligatoires, dans la classe de base des tests navigateur :

1. **Environnement imposé.** `composer test:navigateur` fixe `TEST_TOKEN`. `APP_ENV=test` est forcé par `phpunit.dist.xml` pour PHPUnit, et passé **explicitement** au serveur avec `TEST_TOKEN`. `PANTHER_APP_ENV` l'emporte sur cette valeur dans Panther : la fixer à `test` dans `phpunit.dist.xml` avec `force="true"`. Avec un autre environnement, Symfony lirait `.env.local`, sans suffixe `_test` : **les vraies données**.
2. **Nom contrôlé avant tout effacement.** `SELECT current_database()` sur la connexion même qui va effacer ; s'il n'est pas exactement `app_test_navigateur`, exception, sans aucune écriture. L'effacement n'existe qu'à un seul endroit, derrière ce contrôle.
3. **Serveur contrôlé aussi.** Le contrôle précédent ne dit rien du processus serveur. Avant la première action : enregistrer un import au nom unique, ouvrir `/imports` par le serveur et vérifier qu'il s'y trouve ; sinon arrêt de la suite. Cette lecture n'écrit rien côté serveur.
4. **Pas de serveur externe.** Échec si `PANTHER_EXTERNAL_BASE_URI` ou `SYMFONY_PROJECT_DEFAULT_ROUTE_URL` est défini : Panther utiliserait alors un serveur déjà lancé, donc peut-être la base `app`.
5. **Garde-fou 2 testé** dans la suite par défaut : un autre nom de base est refusé.

Les doublures de cours et de taux sont vides dans le serveur : utiliser des exports en euros.

**Definition of Done** (`CLAUDE.md`, accord QT-1, à écrire à l'implémentation), phrase proposée : « `composer test:navigateur` vert si le changement touche les boîtes de dialogue, `assets/`, `importmap.php` ou une page qui en ouvre une ».

## Faisabilité par règle

| Règle | Avis |
|-------|------|
| RG-41 | Faisable |
| RG-42 | Faisable, hors traitement en cours (RG-49) |
| RG-43 | Peu coûteux : même adresse, même gabarit |
| RG-44 | Faisable, fichier, page expirée et `post_max_size` compris |
| RG-45 | Faisable, presque sans code serveur |
| RG-46 | Faisable ; principal coût : adapter les tests d'import |
| RG-47 | Faisable ; réaliser en dernier |
| RG-48 | Faisable, coupure pendant la réponse comprise (D2, point 6) |
| RG-49 | Faisable avec `closedby="none"`, qui résiste à un Échap répété ou maintenu (D3) |
| RG-50 | Faisable (D2, point 5) |
| RG-22 modifiée | Faisable ; garder `required: false`, sinon le navigateur affiche son propre message |

**Coûteux pour un seul utilisateur** : les tests dans un navigateur, de loin le premier poste ; RG-48 à RG-50 y demandent un petit serveur de pannes.

## Risks / Trade-offs

- [Effacement dans une mauvaise base] → garde-fous 1 à 5 de D5.
- [Chrome renvoie seul un POST coupé] → observé dans la maquette quand la connexion est réutilisable (`keep-alive`) : 3 envois pour une action. Un seul avec `Connection: close`, que `php -S` envoie. À revoir si l'application change de serveur : les données restent protégées par RG-04 et RG-35, mais le message pourrait être celui du dernier envoi.
- [Mise à jour de Chrome] → suite hors de `composer quality` ; relancer `bdi detect drivers`.
- [Tests navigateur instables] → attentes explicites sur l'état du `<dialog>`.
- [Mise à jour de Turbo] → événements de D2 couverts par la suite navigateur, à lancer aussi pour toute modification d'`importmap.php`.
- [Réponse 4xx autre que 422 à une action] → page d'erreur affichée (D2, point 4). Seule une adresse forgée y mène (division d'une autre ligne).

## Migration Plan

Aucune migration ni reprise. À l'implémentation : installer Panther et le pilote, créer et migrer `app_test_navigateur`, compléter `CLAUDE.md`. Retour arrière : annuler le merge ; la base de test peut rester, sa suppression demande un accord.

## Open Questions

Aucune question technique ouverte. Clos le 02/12/2026 : QT-1 = A et Q6 = oui (donneur d'ordre) ; EF-1 à EF-7 (analyste, voir `proposal.md`). EF-7, conforme à D4 : au-delà de 8 Mo, message de RG-20 seul ; entre 2 et 8 Mo avec session expirée, page expirée seule.
