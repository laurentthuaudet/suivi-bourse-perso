## 1. Réutilisation du calcul de la frise d'une ligne (RG-204, RG-199, RG-197, RG-200, RG-202, RG-212)

- [x] 1.1 `FriseLigne::valeurDeLaLigne()` : fabrique unique de la valeur d'une ligne (fin d'axe et dernier flux comme la frise de la ligne), utilisée par `calculer()` ; `TronconDeFrise::paires()` et `pourPeriodes()` extraits de `decouper()` ; `escalier()`, `courbe()`, `valeurAu()`, `legende()` (libellé de la valeur en paramètre) et `texte()` (instrument facultatif, libellé de division nommant l'instrument) rendus publics. Aucun changement de comportement de la frise d'une ligne (RG-197, RG-199, RG-200, RG-202, RG-204, RG-212)
- [x] 1.2 `FriseLigneTest::nombreDeGraphiques()` (navigateur) : compter le graphique du panneau parmi les deux graphiques de la liste (RG-196, RG-211)

## 2. Chargement groupé et page « Lignes » (RG-76, RG-196, RG-201, RG-204)

- [x] 2.1 `CoursLigneRepository::series()` et `divisionsParLigne()` : une requête chacune pour toutes les lignes (RG-201, RG-204)
- [x] 2.2 `Portefeuille::liste()` (remplace `lignesDeLaListe()` et `comparaisonCw8()`) : une seule lecture des opérations et du CW8, `OperationsLigne` conservées, valeur de chaque ligne par la fabrique, un taux par devise, série de chaque ligne libérée après usage ; `ListeDuPortefeuille` ; `LigneController` la passe au gabarit ; `Portefeuille::lignes()` inchangée (RG-76, RG-196, RG-201, RG-204)

## 3. Calcul de la frise du portefeuille (RG-196 à RG-213)

- [x] 3.1 `LigneDeFrise` et `FrisePortefeuille` : lignes prises en compte ou écartées (valeur non tracée, puis flux antérieur au CW8, sauf série vide), union des périodes (même jour : une période ; lendemain : deux), axe, bandes, tronçons du portefeuille (RG-196, RG-197, RG-204, RG-206)
- [x] 3.2 `FrisePortefeuille` : points par jour et par type de toutes les lignes, infobulle triée par instrument limitée à 10 lignes (RG-198, RG-199)
- [x] 3.3 `FrisePortefeuille` : escalier, placement CW8 unique, valeur du portefeuille en centimes (somme des courbes des lignes, fin d'une période sur les valeurs avant les ventes), fin de la période en cours, point de valeur actuelle (RG-200, RG-201, RG-202, RG-203, RG-207)
- [x] 3.4 `FrisePortefeuille` : messages (RG-210, RG-206, RG-205, RG-213, dans cet ordre), cas sans flux retenu, légende (RG-205, RG-206, RG-209, RG-210, RG-212, RG-213)

## 4. Gabarit, styles et dessin (RG-196, RG-208, RG-209, RG-211, RG-212)

- [x] 4.1 `templates/ligne/_frise_portefeuille.html.twig` inclus entre `#chiffres-cles` et `#liste-lignes` ; identifiants préfixés `frise-portefeuille-` ; RG-209 sans contrôleur ni `<noscript>` ; message de RG-211 ; styles de la section (RG-196, RG-209, RG-211, RG-212)
- [x] 4.2 `frise_controller.js` et `frise.js` : valeur Stimulus `libelleValeur` (« Valeur du portefeuille ») passée à l'infobulle des courbes, données lues une seule fois à la connexion (RG-208)

## 5. Tests unitaires (un fichier par groupe de règles, cas limites en jeux de données)

- [x] 5.1 RG-196 : axe (ligne détenue, lignes soldées, moins de 30 jours, graduations, division avant tout flux, opération exclue la plus ancienne, période d'un jour) et aucune ligne (`Portefeuille::liste()`)
- [x] 5.2 RG-197 : vente et achat le même jour, le lendemain, rachat pendant une autre détention, ligne écartée, division sans ratio (avec et sans exclusion), achats tous exclus, quantité négative
- [x] 5.3 RG-198 : un point par jour et par type, opération exclue, ligne écartée, transfert entrant, division, division d'une ligne sans flux retenu (E1), centaines de jours
- [x] 5.4 RG-199 : tri, 10 et 11 opérations, 12 dividendes, quantités 1, 1,5 et 2,5, vente, transfert entrant, dividende, division avec et sans ratio, quantité de l'export, opération exclue
- [x] 5.5 RG-200 : vente totale pendant une autre détention, dividende d'une ligne soldée, dividende sans ligne détenue, rachat après portefeuille vide, deux flux le même jour, ligne écartée, division, exclue, escalier sous zéro
- [x] 5.6 RG-201 : somme des lignes, jour non coté, devise étrangère, division recalée, valeur actuelle plus ancienne, ligne sans valeur actuelle, vente totale pendant une autre détention, achat le jour de la valeur actuelle, fin de courbe égale au chiffre clé
- [x] 5.7 RG-202 : scénario des deux achats, samedi, une seule période et concordance avec RG-105, plusieurs périodes, ligne écartée, dividende hors période, ligne écartée détenue, lignes soldées, sans valeur actuelle, valeur négative
- [x] 5.8 RG-203 : dernière ligne vendue un samedi, deux dernières lignes le même jour, vente totale et achat d'une autre ligne le même jour, dividende du jour, achat et vente le même jour
- [x] 5.9 RG-204 et RG-205 : valeur non tracée (cours, taux, ratio, division introuvable), division des cours absente des opérations, flux antérieur au CW8 (même hors période, exclu sans effet), ligne sans flux retenu, toutes écartées, plusieurs lignes écartées, ordre alphabétique puis ISIN, deux raisons, date du message
- [x] 5.10 RG-206, RG-207 : aucun cours du CW8 (avec et sans période), point de valeur actuelle (aucune ligne détenue, chiffre clé « — », ligne écartée, CW8 non tracé, même jour qu'un achat)
- [x] 5.11 RG-208 : survol d'un jour de fin de période, entre deux périodes, avant la première, après la dernière vente, entre la valeur actuelle et aujourd'hui, CW8 non tracé (données et fonction `infobulleDuJour` de `frise.js` par le test navigateur)
- [x] 5.12 RG-209, RG-210, RG-212, RG-213 : aucun flux retenu, seules des divisions, aucune période, légende selon le contenu, une division manquante par ligne, hors période, ligne écartée, plusieurs divisions
- [x] 5.13 Concordances (RG-200, RG-201, RG-202, RG-207) : une ligne et une période identiques à `FriseLigne`, deux lignes en cours (valeur de fin = chiffre clé, CW8 = parts de `PlacementCw8::depuis()`) ; garde de volume (10 lignes × 4 563 jours)
- [x] 5.14 Refactorisations (RG-199, RG-204) : `TronconDeFrise::pourPeriodes()`, `FriseLigne::texte()` avec instrument ; tests existants de `FriseLigne`, `TronconDeFrise`, `ValeurDeLaLigne` et `ComparaisonCw8` inchangés et verts

## 6. Tests fonctionnels et navigateur

- [x] 6.1 Fonctionnel `FrisePortefeuilleTest` : ordre des sections, aucune ligne, données décodées, messages et leur ordre, RG-209 sans toile ni `<noscript>`, RG-211 `<noscript>`, légende, recherche (RG-76), exclusion, ratio et import pris en compte, page de secours, panneau par le cadre, nombre de requêtes constant (RG-76, RG-196, RG-204 à RG-213) Comptage des requêtes : repère avant la requête, échec si la page écrit.
- [x] 6.2 Navigateur ciblé `FrisePortefeuilleTest` : dessin et légende, infobulle d'un point regroupant deux lignes (survol et toucher), infobulle des courbes, recherche puis effacement sans redessin, panneau ouvert par-dessus, changement de thème, Chart.js bloqué, 360 pixels, menu latéral ouvert, contraste du thème sombre (RG-76, RG-79, RG-91, RG-67, RG-162, RG-68, RG-198, RG-199, RG-208, RG-211)

## 7. Contrôles finaux

- [x] 7.1 Mesure du temps d'affichage de la liste sur la base de dev, avant et après la frise, consignée dans le rapport (D5)
- [x] 7.2 Tests existants de la frise d'une ligne, des chiffres clés (RG-83, RG-101 à RG-105) et de la liste verts sans changement d'attentes
- [x] 7.3 `composer quality` vert ; `openspec validate afficher-frise-portefeuille --strict` vert
- [x] 7.4 Tests navigateur ciblés verts : `FrisePortefeuilleTest|FriseLigneTest|TriRechercheListeTest|ThemeTest` (pages et contrôleur Stimulus touchés)
