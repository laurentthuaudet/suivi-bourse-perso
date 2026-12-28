# Tasks

Conventions de ce plan :

- **Cnn** = nᵉ puce de la section « Cas limites » de `proposal.md`, dans l'ordre (C01 à C41 : argent C01-C08, message C09-C22, motifs C23-C41 ; C42 à C50 : ajoutés en fin de section avec les décisions sur RG-247, RG-250 et RG-251). Chaque Cnn est attribué à **une seule** tâche de test (table en fin de fichier), qui couvre aussi tous les scénarios de sa RG. Chaque test cite sa RG (`#[TestDox]`).
- Données inventées seulement (Alpha, Beta, Gamma, codes ISIN fictifs) : le dépôt est public.
- Aucune migration, aucune base supprimée ou recréée.
- Tests navigateur : une classe par commande (`composer test:navigateur -- --filter '<Classe>'` ; `'<Classe>::<méthode>'` pour une classe longue). Jamais la suite complète. Classes nouvelles courtes.
- Aucun écart fonctionnel ouvert (fin de fichier).

## 1. Suppression de la frise du portefeuille

**Reste, partagé avec la frise d'une ligne, ne pas supprimer** : `Panneau/Frise/` (`FriseLigne`, `ValeurDeLaLigne`, `TronconDeFrise`, `ConcordanceDivisions`, `ChangementAttendu`, `CourbeLigneAbsente`, `TypeCourbeAbsente`, `CoursDeLaLigne`), `SerieJournaliere`, `PlacementCw8`, `frise_controller.js`, `portefeuille/frise.js`, les styles `--frise-*`, `.frise-*` et `.message-frise`, la section frise de `ligne/panneau.html.twig`, Chart.js, et les dépôts `CoursLigneRepository::divisionsParLigne()` et `EtatHistoriqueLigneRepository::tous()`.

- [x] 1.1 (RG-249) Avant toute suppression, relever sur le code actuel, pour `GET /` avec 3 lignes détenues ayant des cours (dont une en devise étrangère et une avec une division publiée), le nombre de requêtes SQL. Vérification : chiffre noté dans le rapport, repris en 4.4.
- [x] 1.2 (RG-196 à RG-213, RG-222) Supprimer `src/Portefeuille/Liste/Frise/`, `templates/ligne/_frise_portefeuille.html.twig` et son inclusion, `ListeDuPortefeuille::$frise`, `Portefeuille::lignesDeFrise()` et ses imports, la variable `frise` du contrôleur, les styles `#frise-portefeuille` de `app.css`, et dans `panneau_controller.js` l'attente de `frise:prete` (`#restaurerLeDefilement` ne garde que le rétablissement immédiat et sur `turbo:load`) et le commentaire d'en-tête associé. Mettre à jour les commentaires de `Portefeuille::liste()` et de `ListeDuPortefeuille`. Vérification : `composer lint` et `composer phpstan` verts.
- [x] 1.3 (RG-168, RG-176, RG-189) Retirer de la frise d'une ligne ce qui ne servait qu'au portefeuille : paramètre `$instrument` de `FriseLigne::texte()` et de `ElementHistorique::libelleDivision()` ; paramètre `$libelleLigne` de `FriseLigne::legende()` ; `legende`, `escalier`, `courbe`, `TronconDeFrise::paires()` et `pourPeriodes()` en `private` quand aucun autre appelant ne reste ; valeur Stimulus `libelle-valeur` de `frise_controller.js` et paramètre `libelleValeur` de `infobulleDuJour()` ; commentaires citant le portefeuille. `CoursLigneRepository::series()` est conservée pour 4.2. Vérification : tests de `tests/Unit/Portefeuille/Panneau/` verts sans changer une attente.
- [x] 1.4 (RG-167, RG-168, RG-189, RG-192) Reprendre ce que les tests supprimés prouvaient encore de valable : contrôler que la table « Tests supprimés » (fin de fichier) est exacte, ajouter à la frise d'une ligne les preuves qui manqueraient, déplacer `FriseDuPortefeuille::cours()`/`serie()` dans `tests/Support/Fabrique.php`. Vérification : `FriseEvenementsTest` vert.
- [x] 1.5 (RG-196 à RG-213, RG-222) Supprimer `tests/Functional/FrisePortefeuilleTest.php`, `tests/Navigateur/FrisePortefeuilleTest.php`, `tests/Unit/Portefeuille/Liste/Frise/`, `tests/Support/FriseDuPortefeuille.php`. Adapter en retirant les seules assertions sur la frise du portefeuille (et les titres `TestDox` qui la citent) : `FriseEtEnsembleTest`, `AffichageEvenementsTest`, `PanneauEffetsTest`, `UneSeuleLigneTest`. Retirer `attendreFrisePortefeuille()` de `NavigateurTestCase` et de ses appelants (`ClicSurLaLigne`, `ExclusionOperation`, `MenuLateral`, `PanneauLigne`, `Presentation`, `TriRechercheListe`), et le filtre `#frise-portefeuille` de `FriseLigneTest::nombreDeGraphiques()`. Vérification : `composer test` vert.
- [x] 1.6 (RG-196) Aucun reste : `grep -rniE "frise.?portefeuille|frise du portefeuille|LigneDeFrise|RG-(19[6-9]|20[0-9]|21[0-3]|222)\b" src templates assets/controllers assets/portefeuille assets/styles tests` ne trouve rien. Vérification : sortie vide, `composer quality` vert.

## 2. Argent net engagé

- [x] 2.1 (RG-244, RG-61) Ajouter `PerformancePortefeuille::argentNetEngage()` (total investi moins total perçu) et la tuile `#chiffre-argent-net-engage` entre « Total perçu » et « Valeur actuelle », sans classe de tendance, suivie de « Total investi moins total perçu ». Vérification : tests 2.2 et 2.3.
- [x] 2.2 (RG-244) Test RG-244 : C01 à C08 (unitaire dans `ChiffresClesTest`, fonctionnel pour l'affichage). Vérification : tests verts.
- [x] 2.3 (RG-61, RG-76) Test RG-61 et RG-76 « Recherche sur une seule ligne » : sept chiffres dans l'ordre ; adapter `ListeLignesTest::testRG61ChiffresCles`, `TriFiltreListeTest` (compte, libellés, titres). Vérification : tests verts.

## 3. Motifs (calcul pur)

- [x] 3.1 (RG-246, RG-247, RG-250) Créer `Liste/Intervention/LignesACorriger` et son objet ligne (design D3) : motifs dans l'ordre et le texte de RG-246, « aucun cours connu » pour une ligne détenue sans dernier cours, tri de RG-250 ; `QuantiteDetenue::manqueDesActions()` (au moins 0,01 action manquante). La date de RG-249 est reçue en paramètre. Vérification : tests 3.2 et 3.3.
- [x] 3.2 (RG-246, RG-223) Test RG-246 : C23 à C32, unitaire sur des opérations et effets réels (`OperationsLigne` puis `CalculPerformance`). Vérification : tests verts.
- [x] 3.3 (RG-247) Test RG-247 : C33 à C37, unitaire. Vérification : tests verts.

## 4. Division publiée absente des opérations

- [x] 4.1 (RG-249, RG-189) Couper `ValeurDeLaLigne` en contrôles puis tracé et exposer `divisionNonSuivie()` (design D1) ; supprimer `FriseLigne::valeurDeLaLigne()` si elle n'a plus d'appelant extérieur. Vérification : tests de la frise d'une ligne verts sans modification.
- [x] 4.2 (RG-249, RG-190) Dans `Portefeuille::liste()`, diagnostiquer les seules lignes candidates (design D2) et passer les dates à `LignesACorriger` ; `series()` prend la liste des identifiants (commentaires mis à jour) ; `ListeDuPortefeuille::$aCorriger`. Vérification : tests 4.3 et 4.4.
- [x] 4.3 (RG-249, RG-190, RG-237) Test RG-249 : C38 à C41, et la division hors détention (aucun motif) ; la quantité détenue ne change pas (RG-190) ; le scénario RG-237 existant reste vert. Fonctionnel : la date du message est celle de `#frise-division-non-suivie` du panneau. Vérification : tests verts.
- [x] 4.4 (RG-249, RG-228) Test de performance (modèle `UneSeuleLigneTest::nombreDeRequetes()`) : même nombre de requêtes avec 1 ou 3 lignes candidates (devises comprises) ; sans aucune division publiée, aucune requête sur `cours_ligne` ; total inférieur ou égal au relevé de 1.1. Vérification : test vert, chiffres avant/après dans le rapport.

## 5. Message

- [x] 5.1 (RG-245, RG-246) Gabarit `ligne/_a_corriger.html.twig` au-dessus des chiffres clés : bloc `#lignes-a-corriger` absent sans ligne concernée, phrase au singulier ou au pluriel, une entrée « <instrument> : <motifs> » par ligne ; styles aux couleurs d'avertissement, **sans** la classe `.message` (réservée aux messages d'action), `overflow-wrap: anywhere`, thèmes clair et sombre. Vérification : test 5.2.
- [x] 5.2 (RG-245, RG-76) Test RG-245 (`tests/Functional/LignesACorrigerTest.php`) : C09 à C11, C13 à C15, les deux scénarios de RG-245, ceux de RG-246 et RG-247 à l'écran, « Message pendant une recherche » (RG-76) ; la liste affichée après un import, une exclusion, un ratio enregistré et une suppression d'import est à jour. Vérification : test vert.

## 6. Ouverture du panneau et retour de la sélection

- [x] 6.1 (RG-248) Dans le bloc, le nom est le même lien que dans le tableau (`data-panneau-lien`, `data-panneau-id`, `data-turbo="false"`, paramètres de liste). Vérification : test 6.3.
- [x] 6.2 (RG-248, RG-80) `panneau_controller.js` : origine retenue et cible de la sélection (design D5) ; le lien du tableau (et celui d'un import) reste la cible des ouvertures hors message. Vérification : test 6.4.
- [x] 6.3 (RG-248) Test fonctionnel RG-248 : C17, C18 ; page de secours ouverte depuis le message, identifiants uniques. Vérification : test vert.
- [x] 6.4 (RG-248, RG-80, RG-245) Test navigateur `tests/Navigateur/LignesACorrigerTest.php` : scénario RG-248, C16, C19, C12 ; retour au nom du message après « × » et Échap, après une écriture dans le panneau (exclusion), au nom du tableau quand la ligne n'est plus signalée (scénario « Dernière ligne corrigée »), au champ de recherche si la recherche la masque ; une ouverture depuis le tableau d'une ligne signalée revient au tableau. Vérification : `--filter 'Navigateur\\LignesACorrigerTest'` vert.

## 7. Limite à cinq lignes

- [x] 7.1 (RG-250, RG-251) Bouton « Afficher les <k> autres lignes » / « Afficher l'autre ligne », CSS et `lignes_a_corriger_controller.js` (design D4) ; dépliage demandé par le panneau pour une ligne masquée (6.2). Au clic, le bouton disparaît et la sélection passe sur le sixième nom (RG-250) ; le dépliage est gardé tant qu'on reste sur la liste (RG-251). Vérification : tests 7.2 et 7.3.
- [x] 7.2 (RG-250) Test fonctionnel : C20, C21 (toutes les lignes et leurs liens dans le HTML, sans attribut `hidden`), scénario « Douze lignes », ordre détenues puis nom (ISIN : test unitaire de 3.1). Vérification : test vert.
- [x] 7.3 (RG-250, RG-251, RG-248) Test navigateur (`LignesACorrigerTest`) : 5 lignes visibles, le bouton montre les autres sans rechargement ; C42 à C46 et C50 ; message toujours déplié après une écriture, l'actualisation, l'import, le tri, la recherche et le rechargement, replié après une autre page du menu. Vérification : test vert.

## 8. Présentation et vérifications finales

- [x] 8.1 (RG-67, RG-250, RG-61) Test navigateur `tests/Navigateur/LignesACorrigerPresentationTest.php` : C22 ; à 360 et 1280 px, message et sept chiffres sans défilement horizontal ; thèmes clair et sombre, contraste du message et de son bouton d'au moins 4,5 pour 1. Relire une capture de chaque combinaison. Vérification : test vert.
- [x] 8.2 (RG-79, RG-80, RG-130) Tests navigateur ciblés, une commande chacun : `Navigateur\\PanneauLigneTest`, `PanneauImportTest`, `PageDeSecoursTest`, `ClicSurLaLigneTest`, `ExclusionOperationTest`, `FriseLigneTest`, `PresentationTest`, et les méthodes modifiées de `MenuLateralTest` et `TriRechercheListeTest`. Vérification : sorties et durées dans le rapport.
- [x] 8.3 (RG-244 à RG-250) Aucun code mort (`series()`, `divisionsParLigne()`, `tous()` utilisées, aucune méthode sans appelant), `openspec validate alleger-accueil --strict` et `composer quality` verts. Vérification : sorties dans le rapport.

## Cas limites par tâche

| Cas | Tâche |
|-----|-------|
| C01-C08 | 2.2 |
| C09-C11, C13-C15 | 5.2 |
| C12, C16, C19 | 6.4 |
| C17, C18 | 6.3 |
| C20, C21 | 7.2 |
| C22 | 8.1 |
| C23-C32 | 3.2 |
| C33-C37, C47-C49 | 3.3 |
| C38-C41 | 4.3 |
| C42-C46, C50 | 7.3 |

## Tests supprimés

Règles retirées : RG-196 à RG-213 et RG-222.

| Fichier | Ce qui reste valable | Repris par |
|---------|----------------------|------------|
| `Unit/…/Liste/Frise/*` (5) | texte d'infobulle, type de point, libellé de division sans nom d'instrument | tests de `Panneau/Frise/` (1.4) |
| idem | tronçons sans les ventes du jour de clôture | `FriseCourbesParPeriodeTest` (1.4) |
| idem, RG-213 | plus ancienne division, hors détention sans alerte | 4.3 |
| idem, RG-204 | cours, taux, ratio, division introuvable : pas d'alerte | 4.3 (C39) |
| `Functional/FrisePortefeuilleTest` | requêtes indépendantes du nombre de lignes | 4.4 |
| idem | liste à jour après import, exclusion, ratio, suppression | 5.2 |
| idem | page de secours aux identifiants uniques | 6.3 |
| idem, RG-76 | la recherche ne change rien au-dessus du tableau | 2.3, 5.2 |
| `Navigateur/FrisePortefeuilleTest` | 360 px, nom très long sans défilement | 8.1 |
| idem, RG-91 | frise du panneau redessinée au changement de thème | `FriseLigneTest` (existant) |
| `Support/FriseDuPortefeuille` | `cours()`, `serie()` | `Fabrique` (1.4) |

Tout le reste ne prouvait que des règles retirées (périodes, courbes, points et messages du portefeuille, dessin de sa frise).

## Écarts fonctionnels

Aucun ouvert. Tranchés par l'analyste (voir `proposal.md` et le delta) : bouton et sélection après le clic (RG-250), dépliage gardé (RG-251), seuil de 0,01 action (RG-247).
