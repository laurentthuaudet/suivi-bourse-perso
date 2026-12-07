## 1. Dépendance Chart.js et squelette de la page (D1, D2, D10 — RG-65, RG-115)

- [x] 1.1 `php bin/console importmap:require chart.js@4.6.3` : `importmap.php` reçoit `chart.js` et `@kurkle/color` en version exacte ; fichiers présents dans `assets/vendor/` (non versionné) ; `importmap:audit` lancé et résultat noté dans le rapport
- [x] 1.2 Route `GET /portefeuille` (contrôleur fin, nom au choix), gabarit `templates/portefeuille/actuel.html.twig` : titre « Portefeuille actuel », bloc `menu_courant`, `turbo-cache-control: no-cache` (RG-65, RG-115)
- [x] 1.3 Lien « Portefeuille actuel » entre « Lignes » et « Imports » dans `base.html.twig` (RG-65) ; vérifier que « Lignes » reste la page d'accueil et signalé sur le panneau d'une ligne

## 2. Service de répartition côté serveur (D3 — RG-115 à RG-120, RG-125, RG-126)

- [x] 2.1 Objets de valeur et service pur `App\Performance\RepartitionPortefeuille` construit sur `Portefeuille::lignes()` et `CalculPerformance::portefeuille()` (aucune requête ni calcul de valeur nouveaux) : état sans masquage, groupes (représentable / sans valeur actuelle avec raison), ordre, parts en pour mille, valeur représentée, date des derniers cours, mentions « Cours du », rang par nom puis ISIN (`Collator('fr_FR')`), indice de couleur
- [x] 2.2 Part en pour mille par arrondi exact sur centimes entiers `floor((2000 v + S) / (2 S))`, sans flottant ; cas `S = 0` sans division (RG-116, RG-126)
- [x] 2.3 Indices de couleur cycliques 1 à 10 sur l'ordre sans masquage, dernière portion différente de ses deux voisines si elle retombe sur la première (RG-117)

## 3. Tests unitaires du service (D11 — `tests/Unit/Performance/`)

- [x] 3.1 RG-115 : lignes soldées exclues ; une seule ligne représentée = « 100,0 % » ; ligne dont une opération est exclue (RG-95) recalculée, ligne soldée par l'exclusion absente, ligne rendue détenue présente ; scénario deux lignes détenues + une soldée
- [x] 3.2 RG-116 (DataProvider) : 70,0 % / 30,0 % (1 400 / 600) ; 12,25 % → « 12,3 % » ; trois tiers 3 × « 33,3 % » sans correction ; part non nulle arrondie à 0 → « moins de 0,1 % » ; valeur 0,00 € avec autres lignes non nulles → « 0,0 % » ; seuil d'écriture sur portion appliqué à la part arrondie (4,96 % → écrite, 4,94 % → non) ; part < 5,0 % non écrite sur la portion ; même valeur actuelle que la liste des lignes (RG-11)
- [x] 3.3 RG-117 : tri par valeur décroissante, égalité par nom puis ISIN ; 12,34 % et 12,31 % (même affichage) restent dans l'ordre des valeurs ; groupes sans valeur actuelle puis masquées triés par nom puis ISIN (le masquage étant côté navigateur, le service expose le rang pour ce tri) ; ligne sans symbole : ISIN seul sans « · » ; couleurs : bouclage à 11 et 21 portions, onzième différente de la dixième et de la première ; scénario d'ordre
- [x] 3.4 RG-118 : valeur représentée = somme des valeurs des lignes représentées, 2 décimales, hors lignes sans valeur actuelle ; scénario Air Liquide masquée (2 000,00 €)
- [x] 3.5 RG-119 : date du plus récent des derniers cours, mention « Cours du <date> » sur la ligne plus ancienne ; aucune ligne détenue avec cours → « Aucun cours connu. Actualisez les cours. »
- [x] 3.6 RG-120 : ligne sans cours → « — », « Non représentée : aucun cours connu. », pas de bouton ; division sans ratio (avec ou sans cours) → « Non représentée : division d'actions à renseigner. » prioritaire ; ligne retrouvant un cours représentée
- [x] 3.7 RG-125 : aucune ligne ; lignes toutes soldées (messages, ni camembert ni répartition ni date)
- [x] 3.8 RG-126 : aucune ligne représentée sans masquage → « Aucune ligne détenue n'a de valeur actuelle. » ; lignes représentées valant ensemble 0,00 € → message dédié, parts « — », valeur « 0,00 € » ; lignes à 0,00 € avec lignes masquées non nulles → message des 0,00 € (cas du service sans masquage) ; mélange sans valeur actuelle

## 4. Gabarit serveur de la page (D4, D6 — RG-115 à RG-120, RG-125 à RG-128)

- [x] 4.1 Gabarit : titre, date des derniers cours, valeur représentée, `<canvas aria-hidden="true">` dans un conteneur carré réservé, liste « Répartition » (pastille, nom, « ISIN · symbole », valeur, part, mention, mention « Cours du ») ; nom non cliquable ; cibles Stimulus et attributs `data-isin`, `data-centimes`, `data-rang`, `data-couleur`, `data-valeur`
- [x] 4.2 Rendus de repli : message RG-128/RG-127 dans `<noscript>`, message RG-127 `hidden`, messages RG-126 rendus selon l'état sans masquage, boutons « Masquer » / « Afficher » `hidden`, messages RG-125 seuls (sans camembert ni répartition ni date)
- [x] 4.3 Classe d'attente `visibility: hidden` sur la zone, révélation CSS après 2 s, annulation par `<noscript><style>` dans le bloc `meta`

## 5. Tests fonctionnels (D11 — `tests/Functional/`, WebTestCase)

- [x] 5.1 RG-65 : route, titre de l'onglet « Portefeuille actuel », lien entre « Lignes » et « Imports », `aria-current` sur la page ; scénario « Ouvrir le portefeuille actuel » ; « Lignes » signalé sur le panneau d'une ligne
- [x] 5.2 RG-115, RG-117 : page avec LVMH, NVIDIA Corp. et une ligne soldée absente ; ordre, textes « 70,0 % » / « 30,0 % », contrat des attributs `data-*` (D4)
- [x] 5.3 RG-119, RG-120 : « Derniers cours : <date> », « Cours du <date> », « — » et mentions de non-représentation sans bouton
- [x] 5.4 RG-125 : aucune ligne ; lignes toutes soldées
- [x] 5.5 RG-126, RG-127, RG-128 (rendu serveur) : messages présents, `<noscript>` portant le message RG-127, boutons `hidden`, parts calculées sur toutes les lignes (masquage ignoré) ; scénario JavaScript désactivé
- [x] 5.6 RG-124 : la liste des lignes est identique, chiffres clés inclus (scénario « Chiffres clés après un masquage »), page de la liste inchangée

## 6. Module JavaScript de calcul (D3, D5 — RG-116 à RG-118, RG-121 à RG-123)

- [x] 6.1 `assets/portefeuille/repartition.js`, sans dépendance : part en pour mille en `BigInt` (même formule qu'en 2.2), format des montants (espace ordinaire, virgule, « € ») et des pourcentages, tri (groupe, centimes décroissants, rang), valeur représentée, cas `S = 0`, choix du message RG-126
- [x] 6.2 Lecture/écriture de `localStorage` (clé `portefeuille-masquees`, tableau JSON d'ISIN) dans `try/catch` : stockage refusé, JSON invalide ou type incorrect = aucune ligne masquée ; écriture en échec silencieuse ; ISIN orphelins conservés (RG-123)

## 7. Contrôleur Stimulus et dessin (D2, D5 à D9 — RG-115, RG-121 à RG-123, RG-126 à RG-129)

- [x] 7.1 `assets/controllers/portefeuille_controller.js` (`stimulusFetch: 'lazy'`) : `connect()` dans l'ordre D5 (lecture du stockage, recalcul et réécriture de la répartition, révélation de la zone, `import('chart.js')`, création du graphique depuis l'état déjà calculé) ; enregistrement `PieController, ArcElement, Tooltip` seulement
- [x] 7.2 Actions `masquer` / `afficher` à état explicite par ISIN, clic `event.detail > 1` ignoré, retour du focus au bouton déplacé (`preventScroll`), pas de confirmation ni message ; jeu de données à indices fixes (masquée = 0), `chart.update()`, `animation: false` si `prefers-reduced-motion: reduce`
- [x] 7.3 Greffon local d'étiquettes (D7) : part écrite au centre de l'arc dès 5,0 % affichée, texte le long de la bissectrice s'il ne tient pas, police ≥ 12 px ; portion nulle sans bord, étiquette ni infobulle
- [x] 7.4 Infobulle (D9) : titre vide, `callbacks.label` « <nom> : <valeur> · <part> » (« moins de 0,1 % » le cas échéant), pas d'`onClick`, `pointerdown` hors canvas qui la ferme ; légende Chart.js non affichée
- [x] 7.5 Repli RG-127 : échec de `import('chart.js')`, exception de `new Chart` / `update`, ou `chart.ctx` nul → graphique détruit, canvas caché, message révélé ; RG-126 prioritaire sur RG-127
- [x] 7.6 Thème à chaud (D8) : lecture des propriétés CSS, `MutationObserver` sur `data-theme` et écouteur `matchMedia`, `chart.update('none')` ; `disconnect()` détruit graphique, observateur et écouteurs

## 8. Styles (D6, D8, D10 — RG-67, RG-68, RG-115, RG-121)

- [x] 8.1 `app.css` : `--camembert-1..10`, `--camembert-N-texte`, `--camembert-masquee`, `--camembert-bord` dans les deux blocs sombres et le bloc clair ; contraste 3:1 contre la surface et 4,5:1 texte/portion
- [x] 8.2 Disposition : deux colonnes sur grand écran, une colonne au-dessous du seuil, conteneur du canvas `position: relative; min-width: 0`, aucun défilement horizontal à 360 px ; ligne masquée estompée (contraste ≥ 4,5:1), pastille grise ; menu à trois liens à 360 px

## 9. Tests navigateur (D11 — `tests/Navigateur/`, `composer test:navigateur`)

- [x] 9.1 Adapter l'aide `theme()` de `NavigateurTestCase` pour émuler à la fois thème et `prefers-reduced-motion` (`Emulation.setEmulatedMedia` remplace toute la liste) ; jeu de données Panther de la page
- [x] 9.2 RG-115, RG-116 : jeu de données du graphique (portions, ordre, début en haut) ; disque plein « 100,0 % » ; parité navigateur/serveur sans masquage sur valeurs piégeuses (12,25 %, tiers, < 0,1 %, 0,00 €, seuil 4,96 % / 4,94 %) ; portion nulle sans étiquette ni infobulle
- [x] 9.3 RG-117 : couleurs stables après masquage d'autres lignes, onzième couleur différente de la dixième et de la première sans masquage, 12 lignes de la 2e à la 10e masquées (la 1re et la 11e, de la première couleur, deviennent voisines, couleurs inchangées) ; ordre après masquage (groupe des masquées trié nom puis ISIN)
- [x] 9.4 RG-118, RG-121, RG-122 : masquer / afficher sans rechargement, valeur représentée et parts recalculées (scénarios Air Liquide), avant-dernière → « 100,0 % », dernière → message RG-126, double clic = un seul masquage sans erreur, focus et position de défilement conservés, aucune confirmation ; masquage menant à une somme nulle (parts « — », message dédié, pas de graphique) ; animation active sans préférence, absente avec `reduce`
- [x] 9.5 RG-120 : ligne sans valeur actuelle masquée auparavant reste masquée, « Afficher » la rend non masquée sans portion ; ligne qui retrouve un cours après actualisation représentée sauf si masquée
- [x] 9.6 RG-123 : persistance au rechargement et à la réouverture ; autre contexte sans masquage ; stockage refusé (script injecté avant chargement) = masquage pendant la visite, oublié au rechargement, sans message ; stockage vidé ; ISIN orphelin sans effet puis masquage au retour (ligne soldée puis détenue, supprimée puis réimportée) ; deux onglets (apparaît au rechargement) ; état du jeu de données au premier dessin avec ligne masquée (valeur 0 dès la création)
- [x] 9.7 RG-124 : liste des lignes, six chiffres clés et panneau inchangés après masquage
- [x] 9.8 RG-126, RG-127, RG-128 : messages RG-126 (toutes masquées, aucune valeur actuelle, 0,00 € avec lignes masquées non nulles, mélange masquées/sans valeur) ; Chart.js bloqué (`Network.setBlockedURLs`) puis `getContext` renvoyant `null` → message RG-127, répartition, valeur et boutons fonctionnels ; camembert indisponible sans ligne représentée → message RG-126 ; JavaScript coupé (`Emulation.setScriptExecutionDisabled`) : message, parts sur toutes les lignes, pas de bouton, pas d'infobulle ; sans valeur actuelle nulle part : message « Aucune ligne détenue n'a de valeur actuelle. »
- [x] 9.9 RG-129 : survol d'une portion (« LVMH : 1 400,00 € · 70,0 % »), nom long ou sans symbole sans ISIN, « moins de 0,1 % », portion nulle sans infobulle, toucher ouvre / toucher ailleurs ferme / aucun masquage, clic sans autre effet, thème changé pendant la visite (champ « Thème » puis émulation appareil) : couleurs relues, masquages conservés
- [x] 9.10 RG-67, RG-68, RG-115 : 360 px sans défilement horizontal, camembert au-dessus de la répartition, trois liens du menu accessibles ; contrastes des étiquettes et de la ligne estompée dans les deux thèmes (`contrastesInsuffisants`) ; description du camembert par la répartition (canvas `aria-hidden`, contenu textuel équivalent)
- [x] 9.11 RG-65 : « Portefeuille actuel » signalé dans le menu et titre d'onglet, sur la page chargée via Turbo (le contrôleur se connecte après une visite Turbo, sans fuite au départ)

## 10. Vérifications finales

- [x] 10.1 `composer quality` vert (sortie vue) ; aucune base supprimée ni recréée
- [x] 10.2 `composer test:navigateur` vert (le changement touche `assets/`, `importmap.php`)
- [x] 10.3 `openspec validate afficher-portefeuille-actuel --strict` et `openspec validate --all --strict` verts
- [x] 10.4 Relecture : chaque cas limite de la proposition est couvert par un test cité dans les groupes 3, 5 et 9 ; pas de `dump()`/TODO ; signaler en recette manuelle les points visuels (bord des portions nulles, étiquettes de 5 à 8 % sur 360 px)
