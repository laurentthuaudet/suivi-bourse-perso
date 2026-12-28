# Tasks

Conventions de ce plan :

- **Cnn** = nᵉ puce de la section « Cas limites » de `proposal.md`, dans l'ordre qu'elle avait à la planification (C01 à C75). Les trois puces ajoutées pendant le contrôle sont numérotées C76 à C78, hors de cet ordre, pour ne pas décaler les autres : C76, « Aucune action détenue… » sous la date ou en haut de la boîte (RG-234) ; C77, « Nouveau titre » ouvert sur un choix vide (RG-227, RG-234) ; C78, « action » au singulier en dessous de 2 (RG-230, RG-242). Chaque Cnn est attribué à **une seule** tâche de test (table en fin de fichier).
- Une tâche de test couvre aussi **tous les scénarios** de sa RG dans les deltas. Chaque test cite sa RG (nom ou `#[TestDox]`).
- Données inventées seulement (Alpha, Beta, Gamma, codes ISIN fictifs) : le dépôt est public.
- Aucune base n'est supprimée ni recréée. La base de développement `app` n'est pas touchée pendant l'implémentation.
- Tests navigateur : **une classe par commande** (`composer test:navigateur -- --filter '<Classe>'`), environ 2 minutes au plus. Jamais la suite complète.

## 1. Un seul parcours des quantités, à comportement constant (avant tout effet)

- [x] 1.1 (RG-09, RG-84, RG-87, RG-177, RG-192) Avant de toucher au code, ajouter les tests de caractérisation manquants dans `tests/Unit/Portefeuille/Detention/` et `Panneau/Frise/` (division le jour d'un achat et d'une vente, division sans ratio, ventes supérieures à la quantité, sortie puis rachat le même jour, quantité avant les ventes d'une période close). Vérification : ils passent sur le code actuel.
- [x] 1.2 (RG-09, RG-87) Créer `App\Portefeuille\Detention\ParcoursQuantites` (design D5, sans effet ni rattachement) : pour chaque jour, quantité après les achats et après les ventes, et présence d'une division sans ratio. Vérification : test unitaire du parcours.
- [x] 1.3 (RG-09, RG-84, RG-87, RG-177, RG-192) Faire passer `QuantiteDetenue`, `PeriodesDetention` et `ValeurDeLaLigne` par ce parcours ; supprimer les deux anciennes boucles. Vérification : tous les tests existants verts **sans en modifier aucun**.
- [x] 1.4 **Point d'arrêt** : `composer quality` vert ; `git diff --stat -- tests` ne montre que des ajouts ; aucune migration, aucun gabarit, aucun texte affiché modifié. Rendre la main pour contrôle et commit (`refactor`) avant le groupe 2.

## 2. Schéma

- [x] 2.1 (RG-224, RG-227, RG-232) Créer l'entité `EffetTitres` et son dépôt (design D1 : unicité de l'événement, index partiel du successeur, aucun côté inverse sur `Operation`) et `Operation::$evenementTraite` (D2). Vérification : `composer lint` et `composer phpstan` verts.
- [x] 2.2 (RG-224, RG-227, RG-232) Générer la migration avec `doctrine:migrations:diff --env=test` (jamais contre `app`), ajouter les `CHECK` à la main, relire `down()`. Sur `app_test` seulement : `up`, `down`, `up`, puis un `diff` qui ne propose plus rien. Ensuite `up` sur `app_test_navigateur` (`TEST_TOKEN=_navigateur`). Vérification : sorties des commandes dans le rapport.
- [x] 2.3 (RG-226, RG-227, RG-232) Test fonctionnel des contraintes en base (un effet par événement, un successeur par titre, quantités positives, cible différente du titre, événement ou cible obligatoire) et des cascades de D9. Vérification : test vert.

## 3. Calcul des effets et des rattachements (classes pures)

- [x] 3.1 (RG-225, RG-229, RG-230) Créer `App\Portefeuille\Titres\ChainesDeTitres` (racine, titres d'une ligne, cibles possibles, opérations triées) et étendre `OperationsLigne::depuis($operations, $effets = [])` (D3, D4). Vérification : tests unitaires ; les appels existants restent inchangés.
- [x] 3.2 (RG-225, RG-229, RG-231) Ajouter au parcours les soldes par titre, les effets (ordre de D5) et le nombre recalculé en proportion (D6) ; il renvoie pour chaque effet la quantité avant, le nombre à jour et « à vérifier », et permet un effet provisoire pour la quantité rappelée. Périodes, capital max et valeur de la ligne en profitent. Vérification : tests 3.4 à 3.6.
- [x] 3.3 (RG-223, RG-232) Compter les événements **en attente** (ni exclus, ni avec effet, ni traités) à la place de tous les événements retenus ; `PerformanceLigne` transporte ce nombre, les anciens titres et les saisies à vérifier. Vérification : `ChainesDeTitresTest` (`testRG223EnAttente`), tests existants verts.
- [x] 3.4 Test RG-225 (C15, C16, C17, C18, C19). Vérification : tests unitaires verts.
- [x] 3.5 Test RG-229 (C20 à C26), avec une chaîne dont les dates ne sont pas dans l'ordre. Vérification : tests unitaires verts.
- [x] 3.6 Test RG-231, partie calcul (C27, C28, C29, C33), dont le ratio d'une division antérieure saisi après coup ; les mentions affichées (C30) sont ajoutées à ce test en 6.1. Vérification : tests unitaires verts.

## 4. Une seule ligne par chaîne

- [x] 4.1 (RG-228, RG-230) Dans `Portefeuille`, lire tous les effets en une requête et regrouper avant tout calcul : `analyser()` n'itère que sur les racines, `panneau()` lit tous les titres de la ligne en une requête, `detenues()` ne répond que pour les racines, avec les opérations de toute la chaîne (D4, D7). Aucun regroupement ailleurs. Vérification : tests 4.5 et 4.6.
- [x] 4.2 (RG-228, RG-37) L'adresse d'un ancien titre est redirigée vers sa ligne (paramètres de liste conservés) ; exclusion, réintégration et ratio de division acceptent une opération de la même racine. Vérification : test 4.5, et RG-37 en 4.7.
- [x] 4.3 (RG-73) Ajouter le nom et le code ISIN des anciens titres à `RechercheLignes::texte()`. Vérification : test 4.6.
- [x] 4.4 (RG-228) Test du nombre de requêtes : la liste, le panneau et le portefeuille actuel font le même nombre de requêtes avec une ou plusieurs chaînes, courtes ou longues (modèle : `FrisePortefeuilleTest::nombreDeRequetes()`). Vérification : test vert.
- [x] 4.5 Test RG-228 (C46, C47, C48, C49, C50, C53, C54), effets posés directement en base. Vérification : tests fonctionnels verts.
- [x] 4.6 Test RG-73 (C51, C52), sur le texte servi au navigateur. Vérification : test vert.
- [x] 4.7 Test RG-37 (les nouvelles routes sont ajoutées en 5.3). Vérification : test vert.

## 5. Saisies

- [x] 5.1 (RG-224, RG-226, RG-227, RG-232, RG-233, RG-234, RG-238, RG-243) Créer `SaisieEffets` (D10) : enregistrer, annuler, marquer, remettre à traiter, chacun dans `EcritureOperations::executer()`, état relu et revérifié sous le verrou, résultat sans exception. Ajouter à l'exclusion le refus d'un événement avec effet. Vérification : tests 5.6 à 5.13.
- [x] 5.2 (RG-224, RG-227, RG-234) Formulaire unique, date facultative selon le cas ; contrôle du nombre partagé avec `RatioDivisionType`. Vérification : `RatioDivisionTypeTest` inchangé et vert, test unitaire du nouveau formulaire.
- [x] 5.3 (RG-224, RG-227, RG-233, RG-243, RG-37) Créer `EffetTitresController`, les boîtes de dialogue (et leurs pages de secours), les messages (« Effet enregistré. » depuis un événement ; « Titre rattaché à <instrument>. » et « Rattachement modifié. » sans événement), le préremplissage de « Modifier » avec le nombre recalculé (le nombre d'origine s'il est nul ou négatif) et la redirection vers le panneau de la ligne d'arrivée. Vérification : tests 4.7, 5.6 à 5.13.
- [x] 5.4 (RG-93, RG-224, RG-227, RG-232, RG-233) Boutons des opérations importées selon l'état de l'événement, nommés « <bouton> : <événement> du <date> » pour les lecteurs d'écran, et bouton « Rattacher à un autre titre ». Vérification : tests 5.6, 5.11 et 5.14.
- [x] 5.5 (RG-224, RG-227, RG-232) Tests navigateur, deux classes courtes : `SaisieEffetBoiteTest` (ouverture, refus sans fermeture, enregistrement, sélection clavier) et `EcrituresPanneauEffetTest` (marquer, remettre à traiter, annuler sans rechargement parasite). Vérification : chaque classe verte, durée notée.
- [x] 5.6 Test RG-224 (C02, C03, C08, C09, C10, C31, C32, C41). Vérification : tests fonctionnels verts.
- [x] 5.7 Test RG-226 (C34, C43, C44, C45). Vérification : tests verts.
- [x] 5.8 Test RG-227 (C39). Vérification : test vert.
- [x] 5.9 Test RG-233 (C56, C59), dont la comparaison de tous les chiffres avant rattachement et après annulation. Vérification : tests verts.
- [x] 5.10 Test RG-234 (C01, C04, C05, C06, C07), valeurs en `#[DataProvider]`. Vérification : tests verts.
- [x] 5.11 Test RG-232 (C12, C13, C14, C75). Vérification : tests verts.
- [x] 5.12 Test RG-238 (C58), chaque action sur un élément disparu ou dont l'état a changé. Vérification : tests verts.
- [x] 5.13 Test RG-243 (C35, C36). Vérification : tests verts.
- [x] 5.14 Test RG-93 (C11). Vérification : tests verts.

## 6. Panneau et liste

- [x] 6.1 (RG-219, RG-220, RG-223, RG-231) Avertissement du panneau et mention de la liste sur les seuls événements en attente ; messages (un seul par date, par date croissante) et mention « nombre d'actions à vérifier » (`PerformanceLigne::$saisiesAVerifier`). Vérification : tests 3.6 (complété avec C30), 6.6 à 6.8.
- [x] 6.2 (RG-230) Section « Anciens titres » (par date, puis nom et code ISIN ; boutons nommés « <bouton> : <instrument>, remplacé le <date> ») et mention « Ancien titre : … » dans les opérations importées. Vérification : test 6.9.
- [x] 6.3 (RG-242) Une seule méthode pour le complément de libellé (D11), ajoutée aux opérations importées, aux flux retenus et aux infobulles des deux frises ; rien dans le panneau d'un import ; « remplacé par <instrument> » nomme le titre choisi dans la saisie. Vérification : test 6.10.
- [x] 6.4 (RG-235) Route, service et bouton « Tout réintégrer ». Vérification : test 6.11.
- [x] 6.5 (RG-228, RG-73, RG-235) Test navigateur, classe courte `RattachementNavigationTest` : après un rattachement, panneau de la ligne d'arrivée, fermeture, emplacement de la sélection clavier, rechargement ; recherche d'un ancien titre ; « Tout réintégrer ». Vérification : classe verte, durée notée.
- [x] 6.6 Test RG-223. Vérification : test vert.
- [x] 6.7 Test RG-219. Vérification : test vert.
- [x] 6.8 Test RG-220. Vérification : test vert.
- [x] 6.9 Test RG-230 (C40, C42, C55). Vérification : tests verts.
- [x] 6.10 Test RG-242 (C37, C38, C70). Vérification : tests verts.
- [x] 6.11 Test RG-235 (C57). Vérification : tests verts.

## 7. Frises

- [x] 7.1 (RG-236, RG-204) Nouveau cas de `CourbeLigneAbsente` (« … a été remplacé par un autre titre le <date>. », rattachement le plus ancien : par date, puis nom et code ISIN) pour une ligne avec un ancien titre, après le ratio manquant et l'absence de période ; la frise du portefeuille écarte la ligne par son mécanisme actuel (D7). Vérification : tests 7.3 et 7.4.
- [x] 7.2 (RG-237, RG-187 à RG-189, RG-213) `ConcordanceDivisions` reçoit la liste des changements attendus (jour, libellé, règle de concordance) ; les effets qui changent le nombre du même titre y entrent. Vérification : test 7.5 ; tests existants de concordance et de frise verts.
- [x] 7.3 Test RG-236 (C68, C69, C74). Vérification : tests fonctionnels verts.
- [x] 7.4 Test RG-204. Vérification : tests verts.
- [x] 7.5 Test RG-237 (C71, C72, C73), dont la tolérance « moins d'une action » à sa borne et la frise du portefeuille. Vérification : tests unitaires et fonctionnels verts.

## 8. Cours et objectifs

- [x] 8.1 (RG-239, RG-106, RG-241, RG-153) Vérifier que l'actualisation et le nettoyage des objectifs ne voient que les lignes affichées (D7) ; aucun changement de code attendu, sinon le signaler dans le rapport. Vérification : tests 8.2 et 8.3.
- [x] 8.2 Test RG-239 (C66, C67) : demandes de cours et d'historique observées sur les doubles, ligne détenue et soldée, annulation puis reprise. Vérification : tests verts.
- [x] 8.3 Test RG-241 (C60), dont un envoi de la page « Objectifs de cours » restée ouverte avant le rattachement. Vérification : tests verts.

## 9. Suppression d'un import

- [x] 9.1 (RG-31, RG-32, RG-240) Compter `<x>` par une requête (D9), l'ajouter à la confirmation ; `SuppressionImport` inchangé, les cascades font le travail. Vérification : tests 9.2 à 9.4.
- [x] 9.2 Test RG-240 (C61, C62, C63, C65), dont l'égalité entre `<x>` annoncé et ce qui disparaît, et un maillon intermédiaire de chaîne supprimé. Vérification : tests verts.
- [x] 9.3 Test RG-31 (C64) ; mettre à jour le texte attendu dans les tests existants. Vérification : tests verts.
- [x] 9.4 Test RG-32. Vérification : test vert.
- [x] 9.5 Test RG-216. Vérification : test vert.

## 10. Vérifications d'ensemble

- [x] 10.1 (RG-228, RG-236) Test fonctionnel sur une chaîne de trois titres : liste, panneau (les trois adresses), chiffres clés, portefeuille actuel, objectifs et les deux frises montrent la même ligne, la même quantité et les mêmes montants ; les titres anciens n'apparaissent nulle part comme lignes. Vérification : test vert.
- [x] 10.2 Relire la table ci-dessous : chaque Cnn et chaque scénario des quatre deltas a au moins un test. Vérification : liste des tests par RG (`php bin/phpunit --testdox`) dans le rapport.
- [x] 10.3 Tests navigateur ciblés, une classe par commande : les trois nouvelles, puis les classes des pages et contrôleurs touchés (`ExclusionOperationTest`, `PanneauLigneTest`, `TriRechercheListeTest`, `PanneauImportTest`, `OuvertureEtFermetureTest`). Une classe qui dépasse 2 minutes est lancée en plusieurs commandes filtrées par méthode. Vérification : motifs, résultats et durées dans le rapport.
- [x] 10.4 `composer quality` vert et `openspec validate appliquer-evenements-de-titres --strict` vert. Vérification : sorties dans le rapport.

## Cas limites et tâches de test

| Tâche | Cas limites |
|---|---|
| 3.4 / 3.5 / 3.6 | C15–C19 / C20–C26 / C27–C30, C33 |
| 4.5 / 4.6 | C46–C50, C53, C54 / C51, C52 |
| 5.6 / 5.7 / 5.8 | C02, C03, C08–C10, C31, C32, C41 / C34, C43–C45 / C39 |
| 5.9 / 5.10 / 5.11 | C56, C59 / C01, C04–C07 / C12–C14, C75 |
| 5.12 / 5.13 / 5.14 | C58 / C35, C36 / C11 |
| 6.9 / 6.10 / 6.11 | C40, C42, C55 / C37, C38, C70 / C57 |
| 7.3 / 7.5 | C68, C69, C74 / C71–C73 |
| 8.2 / 8.3 | C66, C67 / C60 |
| 9.2 / 9.3 | C61–C63, C65 / C64 |
| 5.10 (complément) | C76 : `testRG234OperationsToutesExclues`, `testRG234QuantiteNulleOuNegative` |
| 5.8 et 5.10 (complément) | C77 : `testRG227ChangementDeCode`, `testRG234TitreRefuse` (« aucun titre choisi ») |
| 6.9 et 6.10 (complément) | C78 : `testRG230Accord` |

## Workflow follow-up

- La migration de la base de développement `app` a été passée par le donneur d'ordre : rien à lancer avant la recette métier.
- Archiver le changement après contrôle et recette.
