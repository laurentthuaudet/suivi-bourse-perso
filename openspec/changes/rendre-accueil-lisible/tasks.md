## 1. Calcul du gain et des chiffres clés (src/Performance, jamais dans Twig)

- [x] 1.1 `PerformanceLigne` : ajouter `?Number $gain` (RG-59). Dans `CalculPerformance::ligne()` : gain = `totalPercu + valeurActuelle − totalInvesti`, arrondi à 2 décimales (`Number`) ; valeur actuelle comptée pour 0 si la ligne n'est pas détenue (soldée, ou quantité négative) ; `null` si la ligne détenue n'a pas de valeur actuelle, ou si `divisionARenseigner` (détenue ou soldée).
- [x] 1.2 `PerformanceLigne` : remplacer `attenuee` par un booléen « moins d'un an » conservant la règle RG-19 (performance calculable ET premier flux à moins de 365 jours du dernier flux ou de la valeur actuelle) ; renommer partout (`attenuee` → `moinsDUnAn`) pour ne laisser aucune trace de l'opacité.
- [x] 1.3 `PerformancePortefeuille` : ajouter `?Number $gainTotal` (RG-60 : somme des gains, `null` si un gain est `null`), `valeurActuelle` à `0,00` sans ligne détenue (RG-27), `null` si une détenue n'a pas de valeur ou si une ligne (soldée comprise) a une division sans ratio (RG-15, RG-27) ; performance `null` dans les mêmes cas, en plus de « flux de même signe / pas de solution » ; renommer `attenuee` comme en 1.2 ; mettre à jour les docblocks « Total portefeuille » (`CalculPerformance`, `LigneController`).
- [x] 1.4 `CalculPerformance::trier()` : détenues avant soldées, puis ordre actuel dans chaque groupe (performance arrondie à 2 décimales décroissante, « — » en fin, puis nom, `Collator fr_FR`) (RG-26).
- [x] 1.5 Date des derniers cours (RG-63) : méthode pure sur la liste des lignes (ou `PerformancePortefeuille`) renvoyant la date la plus récente de `coursDu` des seules lignes détenues (division sans ratio comprise, soldées ignorées) ; distinguer « aucune ligne détenue » (rien) de « détenues sans cours » (message).
- [x] 1.6 Signalement d'un cours ancien (RG-64) : méthode sur `PerformanceLigne` (ou calcul de la liste) vraie si la ligne est détenue, a un `coursDu` strictement antérieur à la date de 1.5 ; la date comparée et affichée est `coursDu`, jamais `dateValeurActuelle`.
- [x] 1.7 Historique (RG-28) : `PerformanceLigne::dernierCours()` expose le dernier cours (`Ligne::coursEur()`, `coursDate()`) pour une ligne détenue seulement ; « — » sans cours, rien pour une soldée, ligne à division sans ratio comprise.

## 2. Affichage des nombres : signe et couleur (RG-62)

- [x] 2.1 `FormatExtension` : filtre de gain signé (`+226,00 €`, `-74,00 €`, `0,00 €` sans signe, `—` si `null`) et filtre de performance inchangé dans son format (RG-12, pas de « + »). Fonction/filtre fournissant la classe de couleur (`positif`, `negatif`, aucune) décidée sur la valeur arrondie affichée (`-0,001 %` et `0,00` neutres), calcul fait en PHP avec `Number`/`float` arrondi, pas dans Twig. Le signe `-` est affiché sur toute valeur négative (double du rouge).

## 3. Gabarits Twig

- [x] 3.1 `base.html.twig` : menu commun « Lignes » / « Imports » (RG-65) avec entrée en cours signalée (`aria-current="page"`), variable de page pour choisir l'entrée (historique d'une ligne → « Lignes ») ; aucun menu dans le cadre de boîte de dialogue ni dans `dialog` ; pages de secours (`boite/page.html.twig`) : menu présent, aucune entrée signalée ; `<meta name="viewport">` ; `color-scheme` clair/sombre déclaré.
- [x] 3.2 `ligne/liste.html.twig` (RG-08, RG-61, RG-63) : titre à gauche, à droite « Imports » retiré du corps (désormais dans le menu), « Importer » mis en avant et « Actualiser les cours » ; sous le titre « Derniers cours : <date> » ou « Aucun cours connu. Actualisez les cours. » ; sans ligne : message seul + bouton « Importer », sans chiffres clés, sans date, sans tableau ; cinq chiffres clés dans l'ordre RG-61 (investi, perçu, valeur actuelle `—`/`0,00 €`, gain total, performance + mention « moins d'un an ») ; tableau à sept colonnes (Instrument avec ISIN et statut dessous, Quantité détenue, Total investi, Total perçu, Valeur actuelle avec « Cours du <date> » en petit dessous si ancien, Gain, Performance annualisée avec mention) ; suppression de `tfoot` « Total portefeuille » et de la colonne « Cours du » ; « — » en valeur actuelle d'une détenue sans valeur, case vide pour une soldée (RG-11) ; conserver les classes/identifiants utiles aux tests (`tr.ligne`, `data-isin`, `td.*`), identifiants des chiffres clés explicites.
- [x] 3.3 `ligne/historique.html.twig` (RG-28, RG-19, RG-62) : retirer « Retour à la liste des lignes », résumé avec « Dernier cours : 700,00 € (01/12/2026) » (décimales comme RG-14, filtre `nombre(2)`) ou « — » pour une détenue, rien pour une soldée ; performance colorée avec mention « moins d'un an » ; pas de gain ici.
- [x] 3.4 `imports/liste.html.twig` : retirer « Retour à la liste des lignes » (RG-65) ; vérifier que les pages d'import/confirmation et la boîte `ratio_boite` n'ont aucun lien de retour résiduel hors « Annuler » (RG-45).
- [x] 3.5 Boutons (RG-66) : classe « principal » sur « Importer » et sur le bouton d'action de chaque boîte (`_ouvrir`, `boite.html.twig`, `confirmation.html.twig`, `ratio_boite.html.twig`) ; classe « danger » sur « Confirmer la suppression » ; « Annuler » reste le bouton sélectionné (`autofocus`, RG-45).

## 4. Feuille de style `assets/styles/app.css` (aucune police ni ressource externe)

- [x] 4.1 Variables CSS (couleurs de fond, texte, bordures, vert, rouge, accent, messages) en thème clair et `@media (prefers-color-scheme: dark)` (RG-68) ; vert/rouge distincts par thème avec contraste ≥ 4,5:1 sur leur fond ; messages succès/avertissement/erreur, `dialog`, `::backdrop`, champs, boutons, liens et focus lisibles dans les deux thèmes.
- [x] 4.2 Typographie système, menu, boutons (principal, danger, défaut), chiffres clés en cartes, mention « moins d'un an » et « Cours du » en petit ; supprimer la règle `.attenuee` et l'opacité des performances (la règle `turbo-frame#boite[inert]` de la boîte est conservée) ; focus clavier visible, notamment sur « Annuler » (RG-66).
- [x] 4.3 Écran étroit (RG-67) : largeur minimale 360 px sans défilement horizontal de la page ; `overflow-wrap: anywhere` sur noms d'instrument/fichier ; tableaux dans un conteneur défilant (`overflow-x: auto`) avec première colonne de la liste des lignes `position: sticky` ; boîtes de dialogue utilisables à 360 px (largeur, boutons accessibles).

## 5. Tests unitaires (tests/Unit, un test par RG, cas limites en `#[DataProvider]`)

- [x] 5.1 RG-59 : `CalculPerformanceTest` — détenue valorisée (+226,00), soldée (+397,30), détenue sans vente ni dividende (perçu 0), détenue sans cours (`null`), division sans ratio avec cours connu (détenue et soldée, `null`), performance « — » mais gain affiché, quantité négative (perçu − investi).
- [x] 5.2 RG-60 : gain total (+226 et −300 → −74,00), un gain `null` → `null`, toutes soldées, égalité gain total = perçu + valeur actuelle − investi au centime.
- [x] 5.3 RG-27 et RG-15 : valeur actuelle du portefeuille (toutes soldées → 0,00, détenue sans cours → `null`, soldée avec division sans ratio → `null`, investi et perçu toujours calculés) ; performance globale `null` dans ces cas, flux de même signe, sans solution ; les quatre autres chiffres non touchés. Adapter les tests existants « Total portefeuille » (lignes 382-430 de `CalculPerformanceTest`) sans retirer leurs autres vérifications.
- [x] 5.4 RG-19 : mention à 364 jours, absente à 365, absente si performance « — », présente pour une soldée de moins d'un an même ancienne, valable pour ligne et portefeuille ; adapter `testRG19SeuilDUnAn` et les tests `attenuee` au nouveau nom.
- [x] 5.5 RG-26 : soldée à 50 % après détenue à −10 % ou « — », « — » en fin de groupe, égalité à 2 décimales arrondies départagée par nom, deux « — » par nom.
- [x] 5.6 RG-63 et RG-64 : date la plus récente, soldée plus récente ignorée, division sans ratio prise en compte, aucune détenue (rien), détenues sans cours (message) ; signalement : même date, sans cours, soldée → non ; plus ancien avec division sans ratio → oui ; cours antérieur au dernier flux → comparaison sur la date du cours.
- [x] 5.7 RG-62 : `FormatExtensionTest` — « + » du gain positif, pas de « + » de performance, `0,00 €`/`0,00 %` et `-0,001 %` neutres, « — » neutre, classes positif/négatif sur la valeur arrondie, signe `-` conservé sur négatif.
- [x] 5.8 RG-28 : dernier cours d'une détenue (700,00 € / 01/12/2026), `null` sans cours, absent pour une soldée même avec ancien cours, détenue à division sans ratio avec cours, cours à plus de 2 décimales ; adapter les tests RG-11 mentionnant « Cours du » (lignes 227-280) sans affaiblir leurs assertions de date de valeur actuelle.

## 6. Tests fonctionnels (tests/Functional, WebTestCase)

- [x] 6.1 RG-08 et RG-61 : `ListeLignesTest` — sept colonnes dans l'ordre, ISIN et statut sous le nom, aucune ligne (message + « Importer », ni chiffres clés, ni date, ni tableau), absence de « Total portefeuille » et de « Cours du » colonne ; cinq chiffres clés dans l'ordre. Remplacer les lectures de `#total-portefeuille` (`ListeLignesTest`, `HistoriqueTest:256`, `ParcoursCompletTest:25,50,51`) par les chiffres clés en conservant les valeurs attendues (11 014,00 €, regex de performance, « — »).
- [x] 6.2 RG-11, RG-27, RG-15, RG-60 : « — » / case vide / « 0,00 € » à l'écran, cas soldée avec division sans ratio (trois chiffres à « — », investi et perçu affichés), gain total et performance.
- [x] 6.3 RG-59, RG-62, RG-19 : colonne « Gain » (+226,00 €, +397,30 €, « — »), classes de couleur sur gain et performance de ligne et du portefeuille, zéro et « — » neutres, mention « moins d'un an » (liste, chiffres clés, page d'une ligne), absence totale de la classe d'opacité.
- [x] 6.4 RG-26 : ordre à l'écran détenues puis soldées, sans intertitre.
- [x] 6.5 RG-63, RG-64, RG-16 : « Derniers cours : 01/12/2026 » sous le titre, message sans cours, rien sans détenue, mention « Cours du 28/11/2026 » sous la valeur actuelle de NVIDIA seulement ; adapter `CoursTest` (lignes 21-49) et `ListeLignesTest` (colonne `cours-du`) : la date se lit désormais dans le titre et la mention, après « Actualiser les cours ».
- [x] 6.6 RG-28 : `HistoriqueTest` — « Dernier cours : 700,00 € (01/12/2026) », « — », absent pour la soldée Sanofi, cours antérieur au dernier achat (30/11/2026 affiché, valeur datée 01/12/2026).
- [x] 6.7 RG-65 : menu « Lignes » et « Imports » sur liste, historique, imports, pages de secours ; entrée en cours signalée (historique → « Lignes », secours → aucune) ; liens « Retour à la liste des lignes » absents ; pas de menu dans le contenu des boîtes ; scénario « de l'historique de Sanofi à Imports ».
- [x] 6.8 RG-66 : classes « principal » sur « Importer » et sur le bouton d'action de chaque boîte, « danger » sur « Confirmer la suppression », « Annuler » toujours `autofocus` ; la partie visuelle est prouvée en 7.
- [x] 6.9 RG-67 et RG-68, partie vérifiable : présence de `viewport`, du conteneur défilant des tableaux, de la première colonne repérable, absence de lien/feuille/police externe dans les pages (aucune URL `http` hors liens de l'application).

## 7. Tests navigateur (tests/Navigateur, `composer test:navigateur`, base app_test_navigateur)

- [x] 7.1 Adapter `OuvertureEtFermetureTest::testRG42NavigationTurboAvecLaBoiteOuverte` : le lien `#lien-imports` et le sélecteur `body > p a` disparaissent, utiliser le menu (RG-65) ; garder toutes ses assertions RG-42.
- [x] 7.2 RG-67 : fenêtre à 360 px — liste des lignes avec nom d'instrument de 255 caractères sans espace : `document.documentElement.scrollWidth <= innerWidth`, nom coupé sur plusieurs lignes ; défilement du tableau jusqu'à « Performance annualisée » : nom visible (sticky) et page non défilée ; page « Imports » avec nom de fichier de 255 caractères ; boîtes de dialogue à 360 px : contenu et boutons accessibles dans la fenêtre.
- [x] 7.3 RG-68 : émulation du thème sombre par CDP (`Emulation.setEmulatedMedia`, `prefers-color-scheme`) ; texte clair sur fond sombre ; changement de thème page ouverte sans rechargement (couleur de fond calculée change, URL et état de la page inchangés) ; contraste ≥ 4,5:1 mesuré sur les couleurs calculées (script JS) pour texte courant, gain vert, perte rouge, messages succès/avertissement/erreur, boîtes, champs, boutons, dans les deux thèmes.
- [x] 7.4 RG-66 : « Annuler » sélectionné à l'ouverture de la boîte de suppression et contour de sélection visible au clavier (style calculé de `:focus-visible`) ; « Confirmer la suppression » rouge, « Importer » distinct de « Actualiser les cours » (couleur de fond calculée).
- [x] 7.5 Vérifier que les autres tests navigateur existants passent inchangés (boîtes, pages de secours, plusieurs fichiers).

## 8. Finalisation

- [x] 8.1 Relire chaque cas limite de la proposition (42) et vérifier qu'un test le couvre ; aucune mention restante de « Total portefeuille », de la colonne « Cours du », de `attenuee` ; aucun code mort, `dump()` ni TODO.
- [x] 8.2 `composer quality` vert, `composer test:navigateur` vert (assets, boîtes et pages touchés), `openspec validate rendre-accueil-lisible --strict` vert.

## 9. Retour de contrôle 1 (controle.md)

- [x] 9.1 C1 (RG-67) : `overflow-wrap: anywhere` étendu à la page de secours (`body > turbo-frame#boite`) ; test navigateur `testRG67PageDeSecoursDeLaSuppression`.
- [x] 9.2 C2 (RG-68, RG-49) : plus d'estompage du contenu de la boîte pendant « Traitement en cours. », seuls les boutons et le choix des fichiers sont estompés ; mesure de contraste tenant compte de l'opacité ; tests `testRG68PendantLeTraitement` (3 boîtes, 2 thèmes) et `testRG68PageDerriereLeVoile`.
- [x] 9.3 C3 (RG-59, RG-15, RG-19, RG-26, RG-64, RG-67, RG-68) : tests probants pour les sept cas limites et la révision, vérifiés par mutation (RG-59 sans solution, RG-15 autres chiffres clés, RG-19 chiffres clés, RG-26 égalité après arrondi, RG-64 date du cours, C1, C2).
- [x] 9.4 RG-65 révisée : texte « Portefeuille » en haut de toutes les pages, secours comprises ; titre de la liste et titre d'onglet inchangés.
- [x] 9.5 Remarques C4 à C11 : survol non modifié (déjà conforme), « (division à renseigner) » à la ligne (C5), « Confirmer la suppression » franchement rouge en sombre (C7), contour du champ du ratio non rogné (C8), contrôle que l'élément atteint au clavier est « Annuler » (C9), trois tests moins affaiblis (C10), boîte non vide et noms de tests périmés (C11).

## 10. Retour de contrôle 2 (controle.md, itération 2)

- [x] 10.1 C12 (RG-68) : pendant un traitement, seul `::file-selector-button` est estompé ; le nom du fichier choisi est mesuré (`testRG68PendantLeTraitement`).
- [x] 10.2 C13 (RG-68, RG-44, RG-48, RG-50) : `PannesEtTraitementTest::testRG68BoutonsRedevenusActifs`, refus, absence de réponse et erreur interne, trois boîtes, deux thèmes.
- [x] 10.3 C14 (RG-68) : couleurs de survol explicites (`--danger-survol`, `--accent-survol`) au lieu d'un filtre ; `PresentationTest::testRG68ContrastesAuSurvol` mesure menu, boutons ordinaires, principaux et rouge, et lien d'instrument au survol, deux thèmes.
- [x] 10.4 C15 (RG-67) : `PresentationTest::testRG67NomDeFichierDansLeTableauDesImports` mesure la largeur et le nombre de lignes de la cellule.
- [x] 10.5 C16 : vérification en double retirée, apostrophes des TestDox, commentaire d'en-tête d'`app.css` aligné sur RG-68.
