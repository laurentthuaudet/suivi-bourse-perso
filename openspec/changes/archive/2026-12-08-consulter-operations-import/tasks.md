## 1. Schéma de données (D1, D2, D3) — RG-134, RG-135

- [x] 1.1 Entité `App\Entity\OperationIgnoree` (constructeur promu, `public private(set)`, arrondis comme `Operation`, `ManyToOne` vers `Import` sans collection inverse, `onDelete: 'CASCADE'`) et `OperationIgnoreeRepository` (RG-134)
- [x] 1.2 `Import::$detailIgnoreesConserve` (`options: ['default' => false]`, `true` dans le constructeur) (RG-135)
- [x] 1.3 Migration générée par `make:migration`, relue : `CREATE TABLE operation_ignoree` + index `import_id` + FK `ON DELETE CASCADE NOT DEFERRABLE`, `ALTER TABLE import ADD detail_ignorees_conserve BOOLEAN DEFAULT false NOT NULL` ; `down()` : `DROP TABLE` puis `DROP` de la colonne (RG-134, RG-135)
- [x] 1.4 Appliquer la migration aux trois bases (`app`, `--env=test`, `--env=test` avec `TEST_TOKEN=_navigateur`), tester `migrate prev` puis re-`migrate` (fait sur `app_test`, pas sur `app`, qui contient les vraies données) ; aucune base supprimée ni recréée
- [x] 1.5 Test : les imports existants prennent `false`, un nouvel `Import` prend `true` (RG-135 : ancien / récent)

## 2. Import : partition nouvelles / ignorées (D4) — RG-134

- [x] 2.1 Objet de valeur `Partition` ; `nouvellesOperations()` et `nouvellesOperationsSurTitres()` (devenues `Dedoublonnage::operations()` et `::operationsSurTitres()`, classe extraite d'`ImportOperations` pour être testable sans base) renvoient la partition, sans changer la logique de RG-04 (RG-134)
- [x] 2.2 `consigner()` reçoit les deux nombres ; remplacer le calcul par différence par le contrôle `nouvelles + ignorées = nbOperations` (`LogicException`) (RG-134)
- [x] 2.3 `OperationIgnoreeRepository::inserer()` : lots de `TAILLE_LOT`, `json_to_recordset`, `ORDER BY ligne_fichier`, appelé dans la transaction de l'envoi après les nouvelles ; liste libérée avec `FichierLu::liberer()` (RG-134, RG-52)
- [x] 2.3b Compléter le docblock de `SuppressionImport` (cascade) sans changer sa logique (RG-134, RG-32)
- [x] 2.4 Tests unitaires de la partition, un `#[DataProvider]` couvrant : ID déjà connu ; ID en double plus haut dans le fichier ; ID importé par un fichier précédent du même envoi (RG-54) ; surnombre d'opérations sur titres identiques (2 dividendes identiques dont 1 déjà présent : 1 importé, 1 ignoré) ; division ignorée (RG-134)
- [x] 2.5 Tests fonctionnels (`ImportTest`, `ImportPlusieursFichiersTest`) : nom et ISIN du fichier conservés même si la ligne porte un autre nom ; montant du transfert entrant calculé (RG-07) ; nombre de lignes stockées = `nb_ignorees` ; import refusé ou en erreur : aucune ligne stockée (RG-52) ; fichier entièrement déjà présent : tout est stocké ; non-régression des messages d'import et du verrou (RG-134)
- [x] 2.6 Tests fonctionnels de suppression (`SuppressionImportTest`) : détail supprimé avec l'import (cascade), message RG-31 à RG-35 inchangés, opération ignorée supprimée ne compte pas comme déjà importée (RG-04), ré-import possible (RG-134)

## 3. Lecture du panneau (D5) — RG-131, RG-132, RG-133, RG-134, RG-135, RG-136

- [x] 3.1 Factoriser la règle des cases vides de RG-25 (dividende sans quantité, division sans quantité ni montant) pour `ElementHistorique` et l'élément d'une opération ignorée (RG-132, RG-134)
- [x] 3.2 `OperationRepository::deLImport()` (jointure sur la ligne, tri `date, ligneFichier`) et `OperationIgnoreeRepository::deLImport()` (RG-132, RG-134)
- [x] 3.3 `LecturePanneauImport` + `PanneauImport` : importées via `ElementHistorique::depuisOperation()`, ignorées ou `null` selon D3 (ordre : `nbIgnorees = 0` → RG-136 ; drapeau `false` → RG-135 ; sinon tableau), nombre d'exclues compté en PHP (RG-131, RG-135, RG-136)
- [x] 3.4 Tests unitaires RG-131 : résumé « n opération(s) importée(s), m déjà présente(s) ignorée(s). » identique au message de fin d'import ; ligne des exclues présente / absente ; deux imports du même nom distingués par la date
- [x] 3.5 Tests unitaires RG-132 (`#[DataProvider]`) : tri date puis ordre du fichier ; plusieurs lignes mêlées ; libellés Achat / Vente / Transfert entrant / Dividende / Division avec ratio ou « ratio à renseigner » ; vente « -30 » ; dividende sans quantité ; division sans quantité ni montant ; quantité décimale ; montant de transfert entrant signé ; nom actuel de la ligne (RG-36, RG-40) ; ratio en cours après saisie
- [x] 3.6 Tests unitaires RG-133 : exclue = montant sans couleur + « Exclue du calcul » ; non exclue = case vide ; division exclue sans ratio ; exclusion visible après rechargement
- [x] 3.7 Tests unitaires RG-134 : instrument du fichier, ligne supprimée depuis (RG-33), opération déjà présente supprimée depuis (RG-32, RG-34), division « Division d'actions » seule, montants sans couleur et signés, tri, pas de colonne « Calcul », égalité listées = nombre « Opérations ignorées »
- [x] 3.8 Tests unitaires RG-135 / RG-136 : import ancien avec ignorées (texte RG-135, nombre de l'en-tête) ; ancien sans ignorée (« Aucune opération ignorée. ») ; sans importée (« Aucune opération importée par ce fichier. ») ; sans ignorée
- [x] 3.9 Test de volume : import de 10 000 opérations, toutes lues sans pagination (RG-132, RG-134)

## 4. Route, contrôleur et gabarits (D6) — RG-130, RG-131, RG-138, RG-139, RG-140, RG-65

- [x] 4.1 `GET /imports/{id}` (`import_panneau`, `\d+`) dans `ImportsController` : cadre `Turbo-Frame: panneau` → `imports/panneau.html.twig` ; sinon page « Imports » avec panneau ouvert ; `Import` absent → flash erreur RG-140 et redirection ; méthode de rendu privée partagée avec `liste()` ; lecture seule (RG-130, RG-138, RG-140)
- [x] 4.2 Gabarit partiel commun du squelette `<dialog>` (Fermer, message, annonce, `aria-labelledby`, `closedby`, `data-secours`) inclus par la liste des lignes et la page « Imports » (RG-130, RG-139)
- [x] 4.3 `imports/panneau.html.twig` : `h2#panneau-titre` = nom du fichier (renvoi à la ligne, sans défilement horizontal), export et date d'import, résumé, ligne des exclues, deux sections, tableaux dans leur cadre défilant (RG-131, RG-132, RG-134, RG-136)
- [x] 4.4 Page « Imports » : nom du fichier devenu lien `data-panneau-lien` (`data-turbo="false"`, `data-turbo-prefetch="false"`), titre de la page = nom du fichier panneau ouvert, « Imports » signalé dans le menu (RG-130, RG-65)
- [x] 4.5 Tests fonctionnels RG-130 : panneau en cadre seul sans modification en base (nombres, exclusions, ratios, lignes inchangés) ; aucun bouton « Exclure », « Réintégrer », ratio, « Supprimer » ; `<dialog>` annoncé avec le nom du fichier
- [x] 4.6 Tests fonctionnels RG-138 / RG-139 : adresse ouverte hors cadre = page « Imports » + panneau ; page de secours au même contenu avec « Imports » signalé (RG-65)
- [x] 4.7 Tests fonctionnels RG-140 : identifiant inconnu ou import supprimé = redirection vers « Imports » avec le message, rien modifié ; requête en cadre idem
- [x] 4.8 Tests fonctionnels RG-65 (`PresentationTest`) : « Imports » signalé panneau ouvert et page de secours ; scénarios existants inchangés

## 5. Interface Stimulus et CSS (D6) — RG-130, RG-137, RG-138, RG-139

- [x] 5.1 Paramétrer `panneau_controller.js` : valeur `data-panneau-adresse-value` à la place de `^/ligne/(\d+)$`, attribut générique `data-panneau-id` à la place de `data-ligne` pour la refocalisation ; mettre à jour la page des lignes en conséquence, sans changer son comportement (RG-137, RG-138)
- [x] 5.2 `rangee_panneau_controller.js` sur le `<tbody>` de la page « Imports » : clic hors `a, button` et hors sélection de texte ouvre le panneau ; clic du milieu = nouvel onglet ; seul le nom du fichier et « Supprimer » atteints par Tab (RG-130)
- [x] 5.3 CSS : classe commune pour la page de secours (masque la page « Imports » comme `#page-liste`), noms longs, tableaux, contraste clair et sombre à 4,5 pour 1 (RG-130, RG-139, RG-68)

## 6. Tests navigateur (`composer test:navigateur`) — RG-130, RG-137, RG-138, RG-139

- [x] 6.1 Non-régression du panneau d'une ligne : `PanneauLigneTest`, `ClicSurLaLigneTest`, `ExclusionOperationTest`, `ThemeTest`, `PageDeSecoursTest`, `OuvertureEtFermetureTest` verts sans modifier leurs attentes
- [x] 6.2 Nouveau test : clic sur le nom du fichier ou sur une autre case de la ligne ouvre le panneau ; sélection de texte n'ouvre rien (RG-130)
- [x] 6.3 Nouveau test : « Supprimer » n'ouvre que sa boîte de dialogue (RG-45), pas le panneau (RG-130)
- [x] 6.4 Nouveau test clavier : Tab n'atteint que le nom du fichier et « Supprimer » ; Entrée ouvre ; focus sur « Fermer », Tab ne quitte pas le panneau ; page derrière inerte (clic, défilement) (RG-130)
- [x] 6.5 Nouveau test fermeture : « × », Échap, clic hors du panneau, page précédente ; même position de la page ; focus sur le nom du fichier ; page précédente après ouverture-fermeture = page avant « Imports » ; import supprimé dans un autre onglet puis fermeture (RG-137)
- [x] 6.6 Nouveau test : rechargement avec panneau ouvert ; adresse ouverte hors cadre ; adresse d'un import supprimé / clic sur un import supprimé depuis une page restée affichée (RG-138, RG-140)
- [x] 6.7 Nouveau test : écran de 360 px sans défilement horizontal, en-tête et « Fermer » visibles lors du défilement, thème clair et sombre (RG-130, RG-68, RG-67)
- [x] 6.8 Nouveau test : application injoignable (`ServeurPannes`) et erreur interne : messages de RG-130, « Fermer » utilisable ; page de secours (RG-139)

## 7. Mesures manuelles de durée (risque du design)

- [x] 7.1 AVANT le code d'import : mesurer la durée d'un import d'un fichier de 10 000 lignes, puis de son réimport complet (tout ignoré) ; consigner les chiffres ici : fichier de 9 999 opérations (maximum accepté : en-tête compris, RG-20), tests fonctionnels sur `app_test` (lecture du classeur, verrou et transaction compris), 3 passages sur le même code, avant modification : import 1,91 à 2,00 s ; réimport complet (tout ignoré) 2,76 à 2,96 s ; second réimport 2,26 à 2,36 s
- [x] 7.2 APRÈS : mêmes deux mesures ; consigner les chiffres ici et la comparaison : mêmes conditions, 2 passages : import 1,87 à 1,91 s ; réimport complet (9 999 lignes ignorées écrites) 2,93 à 3,27 s ; second réimport 2,43 à 2,45 s. Comparaison : import d'un fichier neuf inchangé ; réimport complet plus long de 0,1 à 0,3 s (+4 à +10 %), l'écriture des ignorées étant du même ordre que celle des importées mais la lecture du classeur dominant la durée
- [x] 7.3 Mesurer l'ouverture du panneau d'un import de 10 000 opérations (durée de réponse et poids de la page) ; si inacceptable, signaler un ÉCART FONCTIONNEL (pagination = changement fonctionnel), ne pas paginer : réponse du cadre en test fonctionnel (noyau Symfony, sans réseau) pour 9 999 opérations : importées 1,35 à 1,62 s, 6,9 Mo de HTML (40 Ko compressé) ; ignorées 1,00 à 1,09 s, 6,5 Mo (46 Ko compressé). Constat sans écart fonctionnel déclaré : la durée côté serveur est de l'ordre d'une à deux secondes pour le pire cas ; le poids brut (6,5 à 7 Mo) est important mais sans pagination demandée par la proposition. Dans Chrome (serveur PHP intégré, base `app_test_navigateur`), du clic à l'affichage des 10 000 lignes du panneau : 2,7 s. Aucune pagination ajoutée ; à juger par le donneur d'ordre à la recette

## 8. Quality gates et clôture

- [x] 8.1 Chaque scénario des deltas et chaque cas limite de la proposition relu face aux tests (une tâche de test par RG : 130 à 140 et 65)
- [x] 8.2 `composer quality` vert (lint, cs, phpstan niveau max, test)
- [x] 8.3 `composer test:navigateur` vert
- [x] 8.4 `openspec validate consulter-operations-import --strict` vert
