# Tasks

Numérotation de l'annexe : `C<n>` est le n-ième point de « Cas limites » de la proposition (59 points, dans l'ordre). Données de test inventées seulement (dépôt public). Aucune base n'est supprimée ni recréée.

## 1. Schéma et quantités

Pendant tout le groupe : sans saisie, aucun chiffre ne change ; les tests existants passent sans être modifiés.

- [x] 1.1 (RG-252, RG-255) Entité `ActionsRecues`, `ActionsRecuesRepository::toutes()` (une requête jointe, relue en base) et migration selon D1, `CHECK` compris, `down()` selon le Migration Plan (table, puis lignes sans opération). Vérifier : migration relue, `doctrine:migrations:diff` ne propose rien pour la table
- [x] 1.2 (RG-252, RG-255) Sur `app_test` seulement : `up`, `down`, `up`, avec une ligne sans opération (et ses actions reçues) présente avant `down`. Vérifier : la ligne et la table disparaissent, opérations et autres lignes intactes. Puis passer `up` sur `app_test_navigateur` ; la base de dev `app` est migrée par le donneur d'ordre
- [x] 1.3 (RG-252, RG-93) `tests/Functional/ActionsRecuesSchemaTest` : `CHECK` de quantité, unicité par événement, cascade de l'événement supprimé, refus de supprimer un titre qui a des actions reçues, scission inscrite sur le titre reçu admise. Vérifier : test vert
- [x] 1.4 (RG-09, RG-255) Réceptions dans `ParcoursQuantites` (paramètre facultatif, étape des achats, avant `apresAchats` ; jour sans opération daté par la réception), `ChainesDeTitres` (réceptions et distributions, transmises par `avec()`), `OperationsLigne` et `Portefeuille::chaines()` (D3). Vérifier : `composer test` vert, aucun test modifié, sauf le plafond de requêtes de `DivisionNonSuivieTest::testRG249NombreDeRequetesConstant` relevé de 8 à 9 (lecture des actions reçues, D1 et D3 ; autorisé)
- [x] 1.5 (RG-223) `OperationsLigne` : un événement distributeur n'est plus en attente (D3) ; test unitaire couvrant ses scénarios et l'annulation. Vérifier : test vert
- [x] 1.6 (RG-09, RG-255) Tests de la règle dans `tests/Unit/Portefeuille/Titres/ActionsRecuesQuantitesTest` (cas limites en `DataProvider`, périodes et capital max compris, ancien titre avant et après son rattachement, quantité d'avant de RG-234 avec des réceptions). Vérifier : test vert
- [x] 1.7 (RG-256) Tests des chiffres d'une ligne et du portefeuille avec actions reçues (`tests/Unit/Portefeuille/Performance/ActionsRecuesCalculTest`) : tableau « sans achat » de la proposition, scénarios et cas limites. Vérifier : test vert, aucun calcul de performance, de gain ou de CW8 modifié

## 2. Lignes sans opération (D6)

Les données sont posées directement en base (outil dans `tests/Functional/TestActionsRecues`). Le tableau « D6 » de l'annexe donne le test de chaque endroit.

- [x] 2.1 (RG-254, RG-09) `TestActionsRecues` et `LignesSansOperationTest` : calculs, liste, tri, recherche, « Portefeuille actuel », « Objectifs de cours » et leur nettoyage, actualisation du dernier cours, panneau d'un import, avec une ligne sans aucune opération détenue puis soldée. Vérifier : tests verts
- [x] 2.2 (RG-264) Panneau : « Aucune opération importée pour cette ligne. » à la place du tableau, bouton « Rattacher à un autre titre » conservé. Test de la règle : scénario, flux retenus, frise remplacée par le texte de RG-174, rattachement depuis cette ligne. Vérifier : test vert
- [x] 2.3 (RG-05, RG-254) Test : un import d'opérations et un import d'opérations sur titres du code ISIN d'une ligne sans opération s'y rattachent, sans seconde ligne ; nom et symbole remplacés. Vérifier : test vert, sans code nouveau dans l'import

## 3. Saisie

- [x] 3.1 (RG-252, RG-93) `TypeOperation::distribueDesActions()` ; `ChainesDeTitres::estPourvu()` à la place de `existePourEvenement()` pour l'exclusion et la marque « traité » (D2). Vérifier : tests existants verts
- [x] 3.2 (RG-252, RG-253, RG-254, RG-257) `ActionsRecuesType` et `SaisieActionsRecues` (enregistrer, modifier) sous `EcritureOperations::executer()` (D5) : relecture, contrôles, code ISIN normalisé puis cherché sous le verrou, création de ligne avec nom à remplacer, effacement de la marque, `flush()` puis suppression de l'ancien titre vide. Le code ISIN déjà connu est aussi contrôlé à la validation du formulaire, pour s'afficher avec les autres erreurs. Partager, sans copier, `RatioDivisionType::nombreAccepte()`, la recherche de l'événement de `SaisieEffets` et le gabarit des champs ; contrainte `Isin`. Ajouter `LigneRepository::supprimerVides()` (D4) à la place de `supprimerSansOperation()` et mettre `EcritureOperationsGardeTest` à jour. Vérifier : `composer phpstan` vert, test de garde vert
- [x] 3.3 (RG-252, RG-253, RG-254, RG-263, RG-265, RG-93) `ActionsRecuesController`, boîte « Actions reçues le <date> » (champs, aides et avertissement toujours affichés, sans Stimulus), boutons « Saisir les actions reçues » / « Modifier les actions reçues » ; pas de bouton « Exclure » ni « Marquer comme traité » une fois saisies. Mettre à jour les attentes de boutons sur une scission (`SaisieEffetsTest` et autres). Vérifier : `composer lint` et tests existants verts
- [x] 3.4 (RG-252) Test de la règle dans `tests/Functional/SaisieActionsRecuesTest` : scénario, cas limites, RG-238 à l'enregistrement, page expirée. Vérifier : test vert
- [x] 3.5 (RG-253) Test de la règle : liste (ordre, « (ancien titre) », aucun choix initial), scénario et cas limites. Vérifier : test vert
- [x] 3.6 (RG-254) Test de la règle : ligne créée, champs ignorés ou vides, import ultérieur (nom en « * »), cours introuvable et masquage du portefeuille. Vérifier : test vert
- [x] 3.7 (RG-257) Test de la règle : chaque message sous son champ, rien d'enregistré, cas limites en `DataProvider`. Vérifier : test vert
- [x] 3.8 (RG-263, RG-265) Deux tests, un par règle : textes de la boîte, scénarios et cas limites. Vérifier : tests verts
- [x] 3.9 (RG-93) Test de la règle : pas de bouton, exclusion refusée depuis une page périmée, de nouveau possible après annulation de la saisie (retrait posé en base). Vérifier : test vert

## 4. Annulation

- [x] 4.1 (RG-258) « Annuler les actions reçues » (jeton, clé de formulaire distincte de celles des effets), suppression de la ligne vide et second message ; même message après un changement de titre. La redirection vise la ligne affichée du titre de l'événement, recalculée après l'écriture : la ligne de l'adresse peut avoir été supprimée. Vérifier : `composer test` vert
- [x] 4.2 (RG-258) Test de la règle dans `tests/Functional/AnnulationActionsRecuesTest` : scénario, cas limites, rattachements et objectifs supprimés, RG-238 (second clic), page expirée. Vérifier : test vert

## 5. Panneaux et libellés

- [x] 5.1 (RG-259) `ComplementLibelle::de()` reçoit la distribution ; ses trois appelants la passent (D8). Vérifier : `composer phpstan` vert
- [x] 5.2 (RG-260) Section « Actions reçues lors d'une scission » après « Anciens titres », réceptions dont l'événement est hors de la ligne seulement. Vérifier : `composer lint` vert
- [x] 5.3 (RG-259) Test de la règle : panneau, flux retenus, infobulle de la frise, singulier, nom actuel, titre reçu égal à celui de l'événement, panneau d'un import inchangé. Vérifier : test vert
- [x] 5.4 (RG-260) Test de la règle : scénario, ordre, singulier, nom actuel, même ligne, rattachement posé puis annulé. Vérifier : test vert

## 6. Frise

- [x] 6.1 (RG-261) `FriseLigne::calculer()` : dates des réceptions externes dans l'axe, points gris après ceux des opérations du jour, légende. Plusieurs réceptions le même jour : un point, une ligne par réception dans l'ordre de RG-260. Vérifier : tests de frise existants verts
- [x] 6.2 (RG-261) Test de la règle (unitaire sur les données de la frise, fonctionnel sur le panneau) : scénario, cas limites, valeur de la ligne tracée depuis la réception, ligne détenue avec un premier flux postérieur. Vérifier : test vert

## 7. Historique des cours

- [x] 7.1 (RG-262) `OperationRepository::bornesParLigne()` réunit opérations et réceptions par titre reçu (D7). Vérifier : tests d'historique existants verts
- [x] 7.2 (RG-262) Test de la règle dans `tests/Functional/HistoriqueActionsRecuesTest` : scénario, cas limites, ligne sans aucune opération. Vérifier : test vert, sources en mémoire seulement

## 8. Suppression d'un import

- [x] 8.1 (RG-31, RG-33, RG-240) `LigneRepository::idsSupprimesAvecLImport()` à la place de `nombreSansAutreOperation()`, `SuppressionImport` en quatre étapes et `nombreSupprimesAvecLImport()` corrigé (D4). Vérifier : tests de suppression existants verts
- [x] 8.2 (RG-33) Test de la règle dans `tests/Functional/SuppressionImportActionsRecuesTest` : pour chaque cas, nombres annoncés égaux à ce qui disparaît ; scénarios et cas limites. Vérifier : test vert
- [x] 8.3 (RG-240) Test de la règle : saisies comptées une fois, rattachement vers une ligne sans opération non annoncé pour un import étranger, réimport avec et sans suppression. Vérifier : test vert

## 9. Message de l'accueil

- [x] 9.1 (RG-252, RG-254, RG-223) Test fonctionnel des lignes à corriger : avant et après saisie et annulation (événement non pris en compte, « plus d'actions vendues que détenues », « aucun cours connu », compteur sous le nom). Vérifier : test vert, sans code nouveau

## 10. Vérification d'ensemble

- [x] 10.1 (RG-256, RG-15) `tests/Functional/ActionsRecuesEcransTest` : relever tous les écrans (liste et chiffres clés, lignes à corriger, panneau de chaque ligne, « Portefeuille actuel », « Objectifs de cours », panneau et confirmation de suppression d'un import) avant et après saisie, et n'accepter que les différences attendues. `DataProvider` : actions vendues et encore détenues, croisées avec sans chaîne, titre d'origine ancien titre, titre reçu ancien titre. Vérifier : test vert
- [x] 10.2 (RG-252, RG-255) Même classe : nombre de requêtes des pages identique avec une et plusieurs réceptions sur plusieurs lignes (déplacer `nombreDeRequetes()` de `UneSeuleLigneTest` dans `TestFonctionnel`). Vérifier : test vert
- [x] 10.3 (RG-252, RG-257) `tests/Navigateur/ActionsRecuesBoiteTest`, classe courte : ouverture, refus sans fermeture, enregistrement au clavier. Vérifier : `composer test:navigateur -- --filter 'ActionsRecuesBoiteTest'`
- [x] 10.4 (RG-258, RG-260, RG-264) `tests/Navigateur/ActionsRecuesPanneauTest`, classe courte : annulation sans rechargement avec ligne supprimée, panneau du titre reçu. Vérifier : `composer test:navigateur -- --filter 'ActionsRecuesPanneauTest'`
- [x] 10.5 (RG-261) `tests/Navigateur/ActionsRecuesFriseTest`, classe courte : infobulle du point de réception. Vérifier : `composer test:navigateur -- --filter 'ActionsRecuesFriseTest'`
- [x] 10.6 (RG-252, RG-261) Tests navigateur existants des pages touchées, une classe par commande : `SaisieEffetBoiteTest`, `EcrituresPanneauEffetTest`, `BoutonsDuPanneauTest`, `ExclusionOperationTest`, `PanneauLigneTest`, `FriseLigneTest`. Vérifier : chacune verte ; jamais la suite complète
- [x] 10.7 (toutes les RG) Relire l'annexe : chaque scénario et chaque cas limite a un test qui cite sa RG ; `composer quality` et `openspec validate enregistrer-actions-scission --strict` verts

## Annexe — Rattachement des scénarios et des cas limites

Les scénarios sont désignés par leur règle.

| Tâche (test) | Scénarios | Cas limites |
|---|---|---|
| 1.5 | RG-223 (existant) | — |
| 1.6 | RG-09, deux (existants), RG-255 | C37, C38, C39, C40, C41, C42, C43 |
| 1.7 | RG-256, deux | C44, C45, C46 |
| 2.2 | RG-264 | C36 |
| 2.3 | RG-05 (existant) | — |
| 3.4 | RG-252 | C1, C2, C3, C4, C5, C6, C7, C8, C9, C10 |
| 3.5 | RG-253 | C11, C12, C13 |
| 3.6 | RG-254 | C23, C24, C25, C26, C27, C30 |
| 3.7 | RG-257 | C15, C16, C17, C18, C19, C20, C21, C22 |
| 3.8 | RG-263, RG-265 | C28, C29 |
| 3.9 | RG-93, deux (existants) | — |
| 4.2 | RG-258 | C31, C32, C33, C34, C35 |
| 5.3 | RG-259 | C51, C52, C53 (C51 et C53 revus en 5.4 et 6.2) |
| 5.4 | RG-260 | C14 (point de la frise revu en 6.2), C54 |
| 6.2 | RG-261 | C55, C56, C59 |
| 7.2 | RG-262 | C57, C58 |
| 8.2 | RG-33, deux | C48, C49 |
| 8.3 | RG-240, deux | C47, C50 |

### D6 — test de chaque endroit

| Endroit | Tâche |
|---|---|
| `Portefeuille::analyser()`, `detenues()`, `panneau()` ; `CalculPerformance`, `Xirr`, `ComparaisonCw8` | 1.7, 2.1 |
| Liste, tri, recherche ; « Portefeuille actuel », objectifs et leur nettoyage ; `ActualisationCours` ; panneau d'un import | 2.1 |
| Message de l'accueil | 9.1 |
| `FriseLigne`, axe et points ; `ValeurDeLaLigne`, `TronconDeFrise` | 6.2 |
| `FriseLigne` sans flux ; « Opérations importées » et bouton « Rattacher » | 2.2 |
| `bornesParLigne()` ; `plusAncienneDate()` (CW8) | 7.2 |
| Import (`parIsin()`, déduplication) | 2.3 |
| Méthodes de suppression d'un import (D4) | 8.2, 8.3 |
