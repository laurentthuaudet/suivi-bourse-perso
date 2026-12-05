## 1. Calculs (src/Performance, aucune logique dans Twig ; D5)

- [x] 1.1 `composer require symfony/clock` (horloge injectée : « aujourd'hui » à Paris, `MockClock` dans les tests) (RG-87).
- [x] 1.2 `PeriodesDetention::calculer()` + `PeriodeDetention` : périodes (début, fin ou « aujourd'hui »), capital max engagé et indicateur « calculable » en un seul parcours des opérations triées par jour (achats et transferts avant ventes, division avec ratio sans effet sur le montant, division sans ratio = non calculable, dividendes ignorés, cumul sans plancher, une période repart de zéro) (RG-84, RG-87, RG-89).
- [x] 1.3 `DureeDetention` : jours entre deux dates, mois `intdiv(jours × 96 + 1461, 2922)`, libellés (« moins d'un jour », « 1 jour », « n jours », « n mois », « 1 an », « a ans et m mois »), durée totale sur la somme des jours (RG-88).
- [x] 1.4 Rendement total en `BcMath\Number` (gain × 100 ÷ total investi, 2 décimales, moitié à l'écart de zéro), `null` si gain `null` ou total investi nul (RG-85).
- [x] 1.5 `FluxRetenu` et leur construction : hors divisions, tri date puis rang (achat et transfert, vente, dividende), tri stable, « Valeur actuelle » en dernier avec la date et le montant de RG-11, ou sans date avec « — » ; absente d'une ligne soldée (RG-90, RG-11).
- [x] 1.6 `PanneauLigne` remplace `HistoriqueLigne` ; `Portefeuille::panneau(Ligne)` (une lecture des opérations de la ligne) fournit en-tête, cinq chiffres clés, périodes, flux retenus, opérations importées sans « Valeur actuelle » (RG-14, RG-28, RG-83, RG-86).
- [x] 1.7 Dernier cours de RG-86 : cours en euros, date, et « <cours devise> <devise> » pour une autre devise que l'euro ; date seule si la devise n'est pas conservée ou si la devise est l'euro ; « — » sans cours (RG-86).

## 2. Routes et contrôleur (D3)

- [x] 2.1 `GET /ligne/{id}` renommée `ligne_panneau` : requête du cadre `panneau` → gabarit du panneau seul ; autre requête → liste complète (état `tri` et `q` de l'adresse) avec le panneau rempli, `data-ouvert` et `data-secours` ; ligne inconnue → RG-37 (RG-79, RG-81, RG-82, RG-37).
- [x] 2.2 Messages : le panneau affiche les messages de session en haut, la liste n'affiche pas les siens quand le panneau est rendu (bloc `messages` de `base.html.twig`) (RG-80, RG-81, RG-47).
- [x] 2.3 Ratio : l'adresse de la boîte, le formulaire et la redirection portent `tri` et `q` ; l'enregistrement et la division supprimée (RG-38) redirigent vers `ligne_panneau` ; `boite_controller.js` visite cette redirection en `replace` (RG-47, RG-38, RG-80).
- [x] 2.4 Renommer les usages de `ligne_historique` (`liste.html.twig`, contrôleur, tests) ; menu : `menu_courant` = `lignes` pour le panneau et la page de secours (RG-65).

## 3. Gabarits et interface (D1, D2, D4, D7)

- [x] 3.1 `ligne/panneau.html.twig` : en-tête (nom, « <ISIN> · <symbole> » ou ISIN seul, « <statut> · Quantité détenue : <quantité> », lien « Fermer » `×`), cinq tuiles dans l'ordre, sections « Périodes de détention », « Flux retenus pour le calcul », « Opérations importées » (colonnes Date, Opération, Quantité, Cours, Montant, boutons de ratio de RG-47) ; textes « Aucune période de détention. » et RG-89 ; « Total investi : <montant> » sous le rendement ; « moins d'un an » sous la performance seulement ; montants colorés (RG-28, RG-83 à RG-90, RG-14, RG-25).
- [x] 3.2 `liste.html.twig` : `<dialog class="panneau">` avec cadre `panneau`, titre `panneau-titre`, nom de l'instrument en lien `data-turbo="false" data-turbo-prefetch="false"` avec `data-ligne` (RG-79, RG-82).
- [x] 3.3 Contrôleur Stimulus `panneau_controller.js` : interception du clic sur le nom, chargement du cadre avec `location.search`, `showModal`, `pushState`, drapeau `sessionStorage`, `cancel` (Échap, clic extérieur) et « Fermer » → `history.back()` ou `replaceState`, `popstate`, fermeture avant mise en cache et `pagehide`, focus sur « Fermer » à l'ouverture et sur le nom à la fermeture, erreurs à l'ouverture, `frame-missing` (RG-79, RG-80, RG-81).
- [x] 3.4 `app.css` : tiroir à droite, pleine largeur sur téléphone, en-tête collant, contenu défilant, liste estompée, tuiles 3, 2 et 1 colonnes, tableaux défilants dans leur cadre, mode `data-secours`, thèmes clair et sombre à 4,5 pour 1 (RG-67, RG-68, RG-79, RG-82).
- [x] 3.5 Maquette jetable, hors dépôt, des points fragiles de D2 (`cancel` au clic extérieur, « Précédent » après ratio enregistré, rechargement puis « Fermer ») avant de figer le contrôleur.

## 4. Tests unitaires (tests/Unit/Performance, une tâche par RG, cas limites en `#[DataProvider]`)

- [x] 4.1 RG-84 : une période achats seuls, vente partielle, cumul négatif conservé (1 000, -500, 700), vente totale puis rachat (1 250), dividende hors et pendant période, transfert entrant, division avec ratio, division sans ratio (« — »), même jour (achat et vente totale à 1 200 : 1 000), vente supérieure à la quantité connue, achat qui ne rend pas la quantité positive, ligne sans période (0,00 €).
- [x] 4.2 RG-85 : total investi nul, gain « — », gain nul (0,00 % neutre), gain négatif (-15,00 %), rachat après vente (15,00 % sur 2 000 €), arrondi de la moitié à l'écart de zéro, LVMH 226 / 1 200 = 18,83 %.
- [x] 4.3 RG-87 : début et fin, transfert entrant, achat complémentaire et vente partielle, même jour (période d'un jour, vente totale puis rachat sans coupure), vente supérieure à la quantité, aucune période, plusieurs périodes ordonnées, division avec ratio, « aujourd'hui » à Paris (`MockClock`, minuit proche du changement de jour), scénario 05/01/2021 → 01/03/2024 puis 01/06/2026.
- [x] 4.4 RG-88 : 0, 1, 12, 15 et 16 jours, bornes d'arrondi du mois, 11 et 12 mois, « 1 an », « 2 ans », « 1 an et 1 mois », « 3 ans et 2 mois », durée totale sur somme des jours différente de la somme des durées arrondies.
- [x] 4.5 RG-89 et RG-86 (formatage du cours) : division sans ratio non calculable ; euros, autre devise, devise non conservée, aucun cours.
- [x] 4.6 RG-90 : ordre par date, même date (achat/transfert, vente, dividende), division absente, valeur actuelle datée du dernier flux quand le cours est plus ancien, ligne détenue sans valeur, ligne soldée, tri stable.

## 5. Tests fonctionnels (tests/Functional, WebTestCase ; `HistoriqueTest` devient `PanneauLigneTest`)

- [x] 5.1 RG-14, RG-25, RG-28 : opérations importées sans « Valeur actuelle » (soldée et détenue), même date : ordre du fichier, montants colorés, division sans montant, symbole absent (ISIN seul), quantité négative « Soldée », en-tête, ancien dernier cours retiré de l'en-tête.
- [x] 5.2 RG-83 : cinq puis quatre tuiles, ligne détenue sans cours, division sans ratio, « moins d'un an » seulement sous la performance, valeurs identiques à la liste (gain, performance, total investi).
- [x] 5.3 RG-84, RG-85, RG-86 : affichage du capital max (2 décimales, sans signe ni couleur, « — »), du rendement avec « Total investi », du dernier cours (euros, dollars, devise non conservée, aucun cours, cours antérieur au dernier flux).
- [x] 5.4 RG-87, RG-88, RG-89 : titre avec durée totale, lignes par période, « aujourd'hui », « Aucune période de détention. », texte de RG-89 (`MockClock`).
- [x] 5.5 RG-90 et RG-11 : flux retenus dans l'ordre, couleurs, valeur actuelle (datée, sans date, absente), pas de total, scénario LVMH.
- [x] 5.6 RG-79, RG-81, RG-82 : requête du cadre (panneau seul) et requête normale (liste + panneau, `data-ouvert`, `data-secours`, tri et recherche de l'adresse, ordre par défaut sans paramètres), lien « Fermer » vers la liste avec tri et recherche, menu « Lignes » signalé (RG-65), pas de message de session dans la liste.
- [x] 5.7 RG-37 et RG-38 : ligne inconnue ou supprimée (ouverture, rechargement, ratio) → liste sans panneau avec le message ; division supprimée → panneau avec le message, rien enregistré.
- [x] 5.8 RG-47 et RG-80 : ratio enregistré → redirection vers le panneau avec tri et recherche, message dans le panneau et pas dans la liste, chiffres à jour ; ratio refusé : 422, boîte ouverte ; RG-43 depuis la page de secours inchangée ; RG-77 : « Lignes » du menu repart de l'ordre par défaut.
- [x] 5.9 Mettre à jour les tests existants qui visent `ligne_historique` ou `#historique` (`BoitesDeDialogueTest`, `ImportTest`, `PresentationTest`, `TriFiltreListeTest`, Navigateur).

## 6. Tests Navigateur (tests/Navigateur, Panther ; `composer test:navigateur`)

- [x] 6.1 RG-79 : ouverture pendant tri, recherche et défilement (liste inchangée derrière), message RG-78 conservé derrière, ouverture et focus au clavier (Entrée, focus sur « Fermer », Tab reste dans le panneau), titre annoncé, liste derrière inerte (clic, défilement, Tab), contenu haut défilant avec en-tête visible, 360 px sans défilement horizontal, erreurs « L'application ne répond pas… » et « L'application a rencontré une erreur… » avec « Fermer » utilisable.
- [x] 6.2 RG-80 : fermeture par « Fermer », Échap, clic sur la liste, « Précédent » (même résultat, focus sur le nom) ; Échap avec la boîte du ratio ouverte (seule la boîte se ferme, second Échap ferme le panneau) ; Échap et clic extérieur sans effet pendant un traitement (RG-49) ; ratio enregistré puis « Fermer » (liste à jour, sans message, focus sur le nom à sa nouvelle place) ; « Précédent » après ouverture puis fermeture et après ratio enregistré.
- [x] 6.3 RG-81 : rechargement (tri et recherche gardés, panneau rouvert, pas de message), adresse sans paramètre depuis un autre onglet puis « Fermer » (liste par défaut, une seule entrée d'historique), ligne inexistante (RG-37).
- [x] 6.4 RG-82 : sans JavaScript ou sans `<dialog>` (comme `PageDeSecoursTest`), page de secours au même contenu, « Fermer » vers la liste avec tri et recherche, RG-43 ; RG-65 : « Lignes » signalé panneau ouvert.
- [x] 6.5 RG-67 et RG-68 : panneau à 360 px et contraste 4,5 pour 1 en thèmes clair et sombre, vert et rouge compris (étendre `PresentationTest`).
- [x] 6.6 Contrôle, retour 1 : RG-80 / RG-81, panneau rechargé puis fermé par Échap, puis « Imports » et « Précédent » affichent la liste (C1) ; RG-80 / RG-37, ratio sur une ligne supprimée depuis le panneau, puis « Précédent » deux fois affiche la liste puis la page qui la précédait (C2).

## 7. Spécifications et livraison

- [x] 7.1 `composer quality` vert, `composer test:navigateur` vert (boîtes, `assets/`, page qui en ouvre une), `openspec validate refondre-page-ligne --strict` vert.
- [x] 7.2 Relire chaque cas limite de `proposal.md` (79) face aux tests 4 à 6 : aucun sans test.
