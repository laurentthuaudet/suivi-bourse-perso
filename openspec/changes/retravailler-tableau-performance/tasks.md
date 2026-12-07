## 1. Données de la liste (RG-85, RG-109 à RG-112)

- [x] 1.1 `PerformanceLigne` : porter les périodes de détention (RG-87, calculées sur les opérations retenues, RG-95), la durée totale en jours à la date du jour (heure de Paris) et l'écart avec le CW8 (RG-103) ; méthodes `rendementTotal()`, `dureeTotale()` (vide, « — » ou durée RG-88) et `nombrePeriodes()` ; `Portefeuille` renseigne durée et écart pour toutes les lignes de la liste avec une seule lecture de la série CW8, le panneau reprend les périodes déjà calculées (RG-85, RG-111, RG-112)
- [x] 1.2 `ColonneTri` : neuf colonnes dans l'ordre du tableau (« Instrument », « Statut », « Total investi », « Valeur actuelle », « Gain », « Rendement total », « Durée de détention », « Performance annualisée », « Écart avec le CW8 »), sans « Quantité détenue » ni « Total perçu » ; premier sens décroissant sauf « Instrument » ; « Statut » alignée à gauche ; phrases d'annonce du tri (RG-69, RG-72, RG-77, RG-110)
- [x] 1.3 `TriLignes` : clés de tri « Statut » (quantité détenue, soldée = 0), « Rendement total » (arrondi à 2 décimales), « Durée de détention » (durée affichée : jours en dessous d'un mois, puis mois ; « — » puis case vide en fin) et « Écart avec le CW8 » (arrondi à 1 décimale, « — » en fin) ; positions fournies au navigateur pour les dix-huit tris (RG-69, RG-70, RG-85, RG-110, RG-111, RG-112)
- [x] 1.4 `FormatExtension` : filtre d'affichage de la pastille « <quantité> actions » (« action » en dessous de 2) (RG-109)

## 2. Gabarit de la liste (RG-08, RG-85, RG-97, RG-109, RG-111, RG-112)

- [x] 2.1 `templates/ligne/liste.html.twig` : neuf colonnes, sous-ligne « <ISIN> · <symbole> » (ISIN seul sans symbole) avec les opérations exclues et sans le statut, pastille de statut (avec « (division à renseigner) »), rendement total seul, durée avec « <n> périodes » dès 2 périodes, écart signé et coloré ou « — » sans mention du jour sans cours ; colonne « Total perçu » retirée (RG-08, RG-85, RG-97, RG-109, RG-111, RG-112)
- [x] 2.2 `liste_controller.js` / feuille de style : pastille de statut (bleue détenue, grise soldée, contraste RG-68 dans les deux thèmes), performance annualisée en italique, sous-ligne de l'instrument grisée et plus petite, en-têtes sur deux lignes si besoin (RG-08, RG-62, RG-68, RG-109)

## 3. Panneau : « Total perçu » (RG-83, RG-93, RG-94)

- [x] 3.1 `templates/ligne/panneau.html.twig` : chiffre clé « Total perçu » en sixième position, après « Capital max engagé », sans signe ni couleur, sans sous-ligne, affiché même quand le gain est « — » (RG-83)

## 4. Clic sur la ligne (RG-113)

- [x] 4.1 `liste_controller.js` : un clic sur la ligne, hors du nom, ouvre le panneau comme le nom ; sélection de texte, clic d'en-tête : rien ; Ctrl/Cmd/Maj + clic et clic du milieu : adresse du panneau dans un nouvel onglet ; curseur « lien » et survol seulement avec JavaScript ; un seul arrêt de tabulation (le nom), la ligne n'est ni focalisable ni un rôle d'interaction (RG-113)

## 5. Présentation (RG-114)

- [x] 5.1 `assets/styles/app.css` : plus de bordure verticale dans `#lignes` (bordure de la colonne figée supprimée), séparations horizontales conservées dans les deux thèmes, colonne « Instrument » toujours figée avec son fond (RG-67, RG-114)

## 6. Tests unitaires (`tests/Unit/`)

- [x] 6.1 RG-109 : pastille « 9 000 actions », « 1 action », « 1,5 action », « 2,5 actions » (`FormatExtensionTest`)
- [x] 6.2 RG-110 / RG-69 / RG-72 / RG-70 : tri « Statut » (premier clic détenues par quantité décroissante puis soldées par nom, second clic inverse ; division sans ratio sur la quantité affichée ; égalités par nom puis ISIN), premier sens, annonces, positions des dix-huit tris (`TriLignesTest`)
- [x] 6.3 RG-111 : durées (« moins d'un jour », « 1 jour », « 12 jours », « 1 an », « 3 ans et 2 mois »), une période sans sous-ligne et deux périodes, durée = somme des jours du panneau, période en cours jusqu'à aujourd'hui, ligne sans période (case vide), division sans ratio (« — »), opérations exclues, tri (« 12 jours » avant « 1 mois », 240 et 245 jours à égalité, « — » puis cases vides en fin) (`PerformanceLigneTest`, `TriLignesTest`)
- [x] 6.4 RG-112 : écart arrondi, tri sur l'écart arrondi à 1 décimale, « — » en fin dans les deux sens ; écart de la liste égal à celui du panneau ; ligne soldée (`TriLignesTest`, `ColonnesListeTest`)
- [x] 6.5 RG-85 : rendement total de la liste (« — » si gain « — » ou total investi nul), tri sur la valeur arrondie à 2 décimales, « — » en fin (`TriLignesTest`, `PerformanceLigneTest`)
- [x] 6.6 RG-77 : tri par « quantite » ou « percu » ignoré, ordre par défaut (`EtatListeTest`)

## 7. Tests fonctionnels (`tests/Functional/`)

- [x] 7.1 RG-08 : neuf colonnes dans l'ordre, sans « Quantité détenue » ni « Total perçu » ; « FR… · SAN:xpar » sous le nom, ISIN seul sans symbole ; recherche active ; liste vide sans tableau (`ListeLignesTest`)
- [x] 7.2 RG-97 : « FR… · SAN:xpar · 1 opération exclue », sans symbole « FR… · 1 opération exclue », sans statut dans la sous-ligne (`ExclusionOperationTest`)
- [x] 7.3 RG-109 : pastille détenue (« 9 000 actions »), soldée (« Soldée »), division sans ratio détenue et soldée (« (division à renseigner) »), pastille qui suit une opération exclue (RG-95) (`ColonnesListeTest`, `ExclusionOperationTest`)
- [x] 7.4 RG-110 : tri par « Statut » dans la liste (scénario NVIDIA Corp., LVMH, Sanofi, deux sens), adresse ou favori trié par `quantite` ou `percu` retombant sur l'ordre par défaut (RG-77) (`TriFiltreListeTest`)
- [x] 7.5 RG-111 : « 3 ans et 8 mois » + « 2 périodes », « 6 mois » sans sous-ligne, case vide sans période, « — » division sans ratio, exclusion recalculée, tri par durée (`ColonnesListeTest`)
- [x] 7.6 RG-112 : « +10,0 pts » vert (même mécanisme que « +69,4 pts »), « -5,0 pts » rouge, « 0,0 pts » sans couleur, « — » sans couleur et sans mention du jour sans cours, ligne jamais valorisée, ligne soldée, même valeur que le panneau, tri (`ColonnesListeTest`)
- [x] 7.7 RG-85 : rendement total seul dans la liste (sans « Total investi : »), « — », même valeur que le panneau, tri (`ColonnesListeTest`, `PanneauLigneTest`)
- [x] 7.8 RG-83 / RG-93 / RG-94 : sept tuiles pour une ligne détenue (« Total perçu » sixième, « Dernier cours » septième), six pour une ligne soldée (« Total perçu » dernier, « 2 797,30 € »), « 0,00 € » sans vente ni dividende, affiché avec un gain « — », recalculé après exclusion et réintégration (« 2 696,50 € » puis « 2 797,30 € ») et égal à la contribution au chiffre clé du portefeuille (RG-27), page de secours identique (`PanneauLigneTest`, `ExclusionOperationTest`)
- [x] 7.9 RG-113 (partie vérifiable côté serveur) : le nom est le seul lien et le seul élément focalisable de la ligne, le lien du nom porte l'adresse du panneau avec le tri et la recherche, page de secours ouverte par le nom sans JavaScript (`ColonnesListeTest`)
- [x] 7.10 RG-114 (partie vérifiable côté serveur) : aucune bordure verticale déclarée pour `#lignes` dans la feuille de style (`PresentationTest`)
- [x] 7.11 Adapter les tests existants à la liste (cellules « quantité » et « total perçu » remplacées, colonnes de tri, nombre de tuiles du panneau)

## 8. Tests dans le navigateur (`tests/Navigateur/`)

- [x] 8.1 (`ClicSurLaLigneTest`) RG-113 : clic sur une case chiffrée, la pastille, la sous-ligne et l'espace vide d'une case ouvre le panneau ; liste filtrée derrière lui ; sélection de texte n'ouvre rien ; clic sur un en-tête trie sans ouvrir ; Ctrl + clic et clic du milieu ouvrent l'adresse du panneau dans un nouvel onglet ; un seul arrêt de tabulation par ligne ; Entrée sur le nom puis fermeture : sélection sur le nom ; fermeture après un clic ailleurs que sur le nom : sélection sur le nom ; historique identique à un clic sur le nom
- [x] 8.2 (`ClicSurLaLigneTest`) RG-114 : aucune bordure verticale sur les cases (thèmes clair et sombre), séparations horizontales visibles ; à 360 px la colonne « Instrument » reste figée sans trait vertical, cases masquées par son fond
- [x] 8.3 (`TriRechercheListeTest`) RG-69 à RG-77 : tri et recherche dans le navigateur sur les neuf colonnes, positions identiques à celles du serveur
- [x] 8.4 Adapter les tests navigateur existants (colonne « Quantité détenue », contraste de la pastille et des sous-lignes)

## 9. Contrôle final

- [x] 9.1 `composer quality` vert
- [x] 9.2 `openspec validate retravailler-tableau-performance --strict` vert
- [x] 9.3 `composer test:navigateur` vert (clic sur la ligne, `assets/` modifié)
