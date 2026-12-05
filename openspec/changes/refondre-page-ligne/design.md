## Context

La page d'une ligne (`ligne_historique`, `templates/ligne/historique.html.twig`) devient un panneau par-dessus la liste. Le projet a déjà : Turbo 8.0.23 et Stimulus, `<dialog id="dialogue">` + `turbo-frame#boite` pour les boîtes de dialogue (contrôleur `boite_controller.js`, boutons d'ouverture en formulaire GET, jamais en lien pour éviter le préchargement de Turbo), une liste triée et filtrée dans le navigateur (`liste_controller.js`, adresse mise à jour par `history.replaceState`, page `turbo-cache-control: no-cache`), et des tests Panther.

Pourquoi un `design.md` : plusieurs conceptions sont possibles pour le panneau (historique du navigateur, drapeau de fermeture, piège de focus, page de secours), et deux calculs (RG-84, RG-87) partagent le même parcours des opérations.

## Goals / Non-Goals

**Goals** : panneau = `<dialog>` modal natif ; adresse propre ; Échap, clic extérieur, « Fermer » et « Précédent » ont le même effet ; liste derrière intacte (tri, recherche, défilement, message) ; calculs exacts en décimal (`BcMath\Number`) ou en entiers.

**Non-Goals** : exclusion d'opérations (lot 2), CW8, changement des boîtes de dialogue. La maquette (montants réels) n'est pas copiée dans le dépôt.

## Decisions

### D1 — `<dialog>` natif et Turbo Frame `panneau`, comme les boîtes (RG-79)

Un second `<dialog class="panneau">` est rendu par `ligne/liste.html.twig`, contenant `<turbo-frame id="panneau">` et un titre `id="panneau-titre"` (`aria-labelledby`, donc le lecteur d'écran annonce le nom de l'instrument). `showModal()` rend le reste du document inerte (ni clic, ni défilement, ni Tab hors du panneau : le piège de focus est natif, aucun code). Les boîtes de dialogue (`#dialogue`) s'ouvrent après lui, donc au-dessus dans la couche supérieure : Échap ne ferme que la plus haute (RG-80), et la boîte du ratio garde le comportement de RG-42, RG-44 et RG-49 (`closedby="none"` pendant un traitement : le panneau, dessous, est inerte).

Nouveau contrôleur Stimulus `panneau_controller.js`, sur le `<dialog>`, un seul rôle : ouvrir, fermer, gérer l'adresse. Le contenu vient du serveur.

Le nom de l'instrument reste un `<a href="/ligne/{id}?tri=…&q=…">` (lien de secours, RG-82 ; le serveur y met le tri et la recherche de l'adresse de la liste) avec `data-turbo="false"` et `data-turbo-prefetch="false"` : Turbo ne le prend pas, le contrôleur l'intercepte (clic sans modificateur, seulement si `<dialog>` est pris en charge) et charge le cadre : `frame.src = href + location.search`. `location.search` est le tri et la recherche courants de la liste (RG-77, tenus à jour par `liste_controller.js`) ; c'est ainsi qu'ils entrent dans l'adresse du panneau (D3). Sans `<dialog>`, ou sans JavaScript, le lien navigue normalement vers la page de secours (D4).

À `turbo:frame-render` du cadre `panneau` : `showModal()` si fermé, focus sur le bouton « Fermer » (`autofocus`, RG-79). Le `<turbo-frame id="panneau">` n'est rendu par la liste que si le panneau l'est : une réponse à la liste seule n'en contient pas (sinon Turbo prendrait le cadre vide de la liste pour la réponse). Le contrôleur le crée quand il manque. Une réponse sans cadre (ligne supprimée : redirection vers la liste, RG-37) déclenche `turbo:frame-missing` : même traitement que `boite_controller.js` (`event.detail.visit(response)`) ; la liste s'affiche avec son message, sans panneau. Application injoignable ou erreur 5xx à l'ouverture : le contrôleur écrit dans le panneau, ouvert, « L'application ne répond pas. Rechargez la page. » ou « L'application a rencontré une erreur. Rechargez la page. » (valeurs `data-panneau-*` du Twig, comme `boite`), « Fermer » restant actif (RG-79).

### D2 — Adresse et historique du navigateur (RG-80, RG-81)

- **Ouverture depuis la liste** : après le rendu du cadre, `history.pushState({panneau: true}, '', adresseDuPanneau)`. Turbo ignore cette entrée (pas de clé `turbo`).
- **Turbo n'écoute plus « popstate » tant que le panneau est ouvert** (`Turbo.session.history.stop()`, relancé par `start()` à la fermeture). Mesuré dans Chrome : revenir à l'entrée de la liste, qui porte l'état de Turbo, lui fait revisiter la liste, qui est rechargée (la page est `no-cache`) et perd son message (RG-78, RG-79), et l'écouteur du contrôleur, même en phase de capture, passe après celui de Turbo. L'API de navigation ne change rien (elle envoie « popstate » aussi). L'état « arrêté » est une variable du module, car la page est remplacée par une visite quand un ratio est enregistré (D3). Ce recours à `Turbo.session.history` est le point à surveiller lors d'une mise à jour de Turbo.
- **« Précédent »** : événement `popstate`, que seul le contrôleur reçoit ; si le panneau est ouvert et que l'adresse est celle de la liste, il se ferme (`close()`), rien d'autre ; vers une autre page de l'application, il se ferme et la page est chargée (`location.reload()`, Turbo n'ayant pas vu l'événement).
- **« Fermer », Échap, clic sur la liste estompée** : tous passent par l'événement `cancel` du `<dialog>` (`closedby="any"` : Échap et clic extérieur déclenchent `cancel`) et par le clic sur le lien « Fermer ». Le contrôleur fait `preventDefault()` puis la même fermeture : `history.back()` si l'entrée a été poussée à l'ouverture (la liste reste donc l'entrée précédente : « Précédent » ensuite va à la page avant la liste), sinon (D3) `history.replaceState` vers l'adresse de la liste, puis `close()`. À vérifier en Chrome : que `cancel` part bien au clic extérieur ; sinon, un clic sur `event.target === dialog` fait l'office.
- **Drapeau « poussé »** : `sessionStorage['panneau-pousse'] = navigation.currentEntry.key`, écrit à l'ouverture, effacé à la fermeture et au chargement d'une liste sans panneau. La clé d'une entrée d'historique survit au rechargement et au remplacement d'adresse par Turbo (D3, ratio enregistré), mais pas à une autre entrée de même adresse (favori ouvert dans le même onglet) : le drapeau ne peut pas être périmé. On ne le met pas dans `history.state`, que Turbo remplace quand la page est revisitée. Sans l'API de navigation, le chemin du panneau en tient lieu.
- **Rechargement** (RG-81) : le serveur rend la liste avec le panneau déjà rempli ; au `connect()`, le contrôleur voit `data-ouvert` et appelle `showModal()`. Le drapeau subsiste dans l'onglet : « Fermer » fait `history.back()`, vers la liste. Depuis un favori ou un autre onglet, le drapeau manque : « Fermer » remplace l'adresse (`replaceState`) par celle de la liste et ferme, sans entrée ajoutée.
- **Avant mise en cache et `pagehide`** : le panneau est fermé, comme `boite`, pour qu'aucune copie de page ne le contienne ouvert.
- **Retour de la sélection clavier** (RG-80) : à la fermeture, le contrôleur fait `focus({preventScroll: true})` sur `a[data-ligne="<id>"]` de la liste ; si la liste a été remplacée par une visite (D3), l'élément est retrouvé dans la nouvelle page, à sa nouvelle place.

### D3 — Routes, tri et recherche, ratio enregistré (RG-37, RG-38, RG-47, RG-80, RG-81)

- `GET /ligne/{id}` (renommée `ligne_panneau`) :
  - requête du cadre (en-tête `Turbo-Frame: panneau`) : seulement `ligne/panneau.html.twig` (le `<turbo-frame id="panneau">`, avec les messages de la session) ;
  - autre requête : la page complète de la liste (`ligne/liste.html.twig` avec `EtatListe::depuisRequete`, donc `?tri=…&q=…`, RG-77) et le panneau rempli, `data-ouvert`. Sans paramètres : ordre par défaut, sans recherche (favori, RG-81).
  - ligne inconnue : `ligneSupprimee()` (RG-37), inchangé.
- Les messages (`app.flashes`) : dans la page complète avec panneau, **le panneau les affiche en haut et la liste ne les affiche pas** (bloc `messages` de `base.html.twig` rendu vide par la liste quand le panneau est ouvert). Ainsi le message d'un ratio enregistré est lu dans le panneau puis a disparu quand la liste réapparaît (RG-80), et le message d'une action précédente n'est plus affiché après rechargement (RG-81). Un message déjà affiché sur la liste avant l'ouverture reste dans le DOM de la liste, derrière (RG-79).
- Ratio : l'adresse de la boîte (`ligne_ratio_division`) et sa redirection reçoivent les paramètres `tri` et `q` (`EtatListe::parametres()`, déjà utilisé pour « Importer ») ; l'enregistrement redirige vers `ligne_panneau` avec ces paramètres. La redirection n'est pas un cadre : `boite_controller.js` la visite (`turbo:frame-missing`) ; cette visite est faite avec `action: 'replace'` pour qu'elle n'ajoute pas d'entrée d'historique (« Précédent » ensuite ferme le panneau, ne le rouvre pas). La page rendue est la liste **à jour** avec le panneau à jour (RG-47), et le drapeau de D2 permet à « Fermer » de revenir à la liste.
- Division supprimée (RG-38) : même redirection, message d'erreur dans le panneau.
- Les liens vers `ligne_historique` (tests, `liste.html.twig`) sont renommés ; l'ancienne route disparaît (pas d'application publique, aucune redirection à conserver).

### D4 — Page de secours (RG-82)

La page complète de D3 est aussi la page de secours : le serveur y met `data-secours` sur le `<dialog>`. Le contrôleur ne le retire que s'il peut ouvrir le `<dialog>` (JavaScript chargé et `showModal` présent) puis `showModal()`. Tant qu'il est là (sans JavaScript, navigateur sans `<dialog>`, panne de chargement des scripts), le CSS affiche le panneau comme le contenu de la page (`dialog[data-secours]` en flux normal, `display: block`, liste masquée par `body:has(dialog[data-secours])`). Le lien « Fermer » est un vrai `<a>` vers la liste avec `tri` et `q` ; le contrôleur l'intercepte seulement en mode panneau. Boîte du ratio depuis la page de secours : RG-43, inchangée (le bouton d'ouverture ouvre la page elle-même).

Le menu (RG-65) : `menu_courant` vaut `lignes` pour le panneau comme pour la page de secours.

### D5 — Calculs (RG-84, RG-85, RG-87, RG-88)

Un seul parcours des opérations de la ligne, `PeriodesDetention::calculer(array $operations)`, dans `src/Performance/`, rend les périodes **et** le capital max engagé (même découpage en périodes). `QuantiteDetenue` garde RG-09 ; le nouveau parcours en reprend les règles (jours triés, division appliquée avant les opérations du jour, division sans ratio ignorée et signalée).

Pour chaque jour trié :
1. diviseur : chaque division avec ratio multiplie la quantité (sans effet sur les périodes ni le capital) ; une division sans ratio met `calculable = false` ;
2. achats et transferts entrants du jour (`abs(montantEur)`), quantité ajoutée ; si la quantité est strictement positive et qu'aucune période n'est ouverte : **ouvrir** une période à ce jour, cumul = 0 ; si une période est ouverte : `cumul += achats`, `max = max(max, cumul)` ; à l'ouverture, `cumul = achats du jour`, `max = max(max, cumul)` ; un achat qui laisse la quantité ≤ 0 sans période ouverte ne compte pas (RG-84, dernier cas) ;
3. ventes du jour : quantité diminuée ; `cumul -= montant` si une période est ouverte (cumul sans plancher, Q4) ; si la quantité est ≤ 0 et qu'une période est ouverte : **fermer** à ce jour.
4. les dividendes : ignorés. En fin de parcours, une période ouverte se termine « aujourd'hui ».

Les achats avant les ventes d'un même jour donnent d'un coup : période d'un jour pour achat + vente totale, pas de coupure pour vente totale + rachat (RG-87), 1 000,00 € pour achat de 1 000 € et vente totale à 1 200 € (RG-84). Résultat : `list<PeriodeDetention {debut, fin|null}>`, `Number $capitalMax` (0 sans période), `bool $calculable`. Division sans ratio : périodes et capital « — » (RG-84, RG-89).

**Rendement total** (RG-85) : `gain × 100 ÷ totalInvesti`, `round(2, RoundingMode::HalfAwayFromZero)` en `BcMath\Number` (pas de flottant : la moitié s'arrondit comme RG-12 le prévoit) ; `null` si gain `null` ou total investi nul. Le signe et la couleur (RG-62, filtre `tendance`) se lisent sur la valeur arrondie : 0,00 % est neutre.

**Durée** (RG-88), `DureeDetention`, entiers seulement : `jours = Jours::entre(debut, fin)` ; `mois = intdiv(jours × 96 + 1461, 2922)` (= arrondi à l'écart de zéro de `jours × 12 ÷ 365,25`, exact, 1461 = 4 × 365,25). Affichage : `mois = 0` → `jours` (« moins d'un jour » pour 0, « 1 jour », « n jours ») ; `mois < 12` → « n mois » ; sinon « a an(s) » et « et m mois » si `m > 0` (« 1 an », « 2 ans », « 1 an et 1 mois »). La durée totale est calculée sur la somme des jours (pas des mois). 15 jours → 0 mois (« 15 jours »), 16 jours → 1 mois.

**« aujourd'hui »** : date du jour à Paris, donnée par `Symfony\Component\Clock\ClockInterface` (composant à ajouter à `composer.json`, il n'y est que par dépendance) : `$horloge->now()->setTimezone(Europe/Paris)`. Les tests figent la date avec `MockClock`.

**Flux retenus** (RG-90) : `FluxRetenu {date, libelle, ?montant}` construits depuis les opérations (hors divisions), triés par date puis rang du type (achat/transfert, vente, dividende), le tri étant stable pour garder l'ordre du fichier entre deux flux du même rang ; la ligne « Valeur actuelle » est ajoutée en dernier avec `PerformanceLigne::valeurActuelle` et `dateValeurActuelle` (date et montant de RG-11, non recalculés) ; ligne détenue sans valeur actuelle : « Valeur actuelle » sans date, « — ». Le montant de chaque flux et celui de « Valeur actuelle » sont ceux déjà utilisés pour le gain et la performance : aucune divergence possible avec la liste (RG-83).

### D6 — Performance

La page d'une ligne ne charge que les opérations de la ligne (`OperationRepository::deLaLigne`, une requête, déjà utilisée par `Portefeuille::historique`), sans recalculer tout le portefeuille : la requête de cadre ne coûte pas plus qu'aujourd'hui. Les périodes et le capital sont un seul parcours trié des opérations de la ligne ; aucune requête de plus. La page complète (rechargement, favori, page de secours) rend la liste : même coût que la liste (deux requêtes, D9 de `suivre-performance-annualisee-lignes`) plus une requête pour la ligne.

### D7 — Contenu et mise en page

Gabarit `ligne/panneau.html.twig` ; sections : en-tête (« Fermer » = `×`, `aria-label` « Fermer »), `<dl>` de cinq tuiles (3 colonnes grand écran, 2 tablette, 1 téléphone), « Périodes de détention », « Flux retenus pour le calcul », « Opérations importées ». Le panneau est un tiroir à droite, hauteur de l'écran, pleine largeur sur téléphone ; l'en-tête est collant, le contenu défile dans le panneau, `overscroll-behavior: contain`, `::backdrop` estompé. Montants colorés par les classes de `tendance` déjà employées dans la liste. Les couleurs vert et rouge existantes (RG-68) sont reprises : à contrôler à 4,5 pour 1 dans le panneau, en clair et en sombre. La maquette fournie sert de repère visuel seulement.

## Risks / Trade-offs

- **Historique** : le panneau est ouvert par `pushState` hors de Turbo ; c'est le point le plus fragile. Une tâche de maquette jetable (hors dépôt) vérifie en Chrome : `cancel` au clic extérieur, Précédent après ratio enregistré, rechargement puis « Fermer ». Si une version de Turbo change `history.stop()` ou `start()`, basculer sur `data-turbo-action="advance"` du cadre, au prix d'un rechargement de la liste (le message de RG-79 serait alors perdu : à signaler).
- **Drapeau en `sessionStorage`** : onglet unique, lié à la clé de l'entrée d'historique, effacé dès qu'une liste sans panneau se charge.
- **`data-turbo="false"` sur le nom** : le lien ne bénéficie plus de la navigation Turbo en mode de secours : sans effet, c'est une page complète de toute façon.
- **Durées** : l'arrondi à 365,25 jours peut donner « 12 mois » à 365 jours (« 1 an ») : voulu par RG-88.

## Migration Plan

Aucune donnée, aucun schéma. L'ancienne route et ses tests sont remplacés dans le même commit.

## Open Questions

Aucune.
