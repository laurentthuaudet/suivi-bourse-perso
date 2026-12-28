# Tasks

Chaque tâche de test couvre tous les scénarios des deltas et tous les cas limites de `proposal.md` rattachés aux RG citées. Données inventées (dépôt public) ; classeurs Excel fabriqués par `tests/Support/ClasseurExport`, jamais à partir d'un export réel.

## 1. Types d'opérations et familles (design D1 à D3)

- [x] 1.1 Ajouter les cas de `TypeOperation` (valeurs de D1), leurs `libelle()` (RG-221), `FamilleOperation`, `famille()` et `surTitres()` ; vérifié par un test unitaire : chaque cas a sa famille, son libellé exact et une valeur de 20 caractères au plus (RG-215, RG-216, RG-221)
- [x] 1.2 Passer par la famille dans `QuantiteDetenue`, `PeriodesDetention`, `CalculPerformance`, `FluxRetenu::rang()` et `CasesOperation` ; remplacer `estUnFlux()` par le seul test du montant ; vérifié par `composer phpstan` et les tests existants (RG-23, RG-25, RG-84, RG-90, RG-216)

## 2. Lecture du fichier

- [x] 2.1 Reconnaître les événements dans `LecteurExportCourtier` (espaces insécables compris : `mb_trim`, apostrophes droite ou courbe, casse stricte) et lire le montant selon la famille : exigé pour une somme perçue ; facultatif pour un événement de titres (cellule vide ou « - », 0 ou arrondi nul → `null` ; illisible → refus) ; jamais lu pour une division (RG-215, RG-216, RG-217, RG-06, RG-21)
- [x] 2.2 Test RG-01 : les trois listes d'événements dans un même export, reconnaissance aux en-têtes inchangée
- [x] 2.3 Test RG-215 : noms (espaces, insécables, apostrophes), brut vide et net renseigné, lignes d'un remboursement et de sa taxe distinctes, les deux noms de la colonne du montant (RG-06)
- [x] 2.4 Test RG-216 : noms des six événements de titres, mêmes variantes d'écriture
- [x] 2.5 Test RG-217 : montant 0, vide, « - », arrondi à 0,00 €, non nul et négatif pour chaque événement de titres, les deux noms de la colonne
- [x] 2.6 Test RG-06 : montant signé, arrondi d'un flottant à queue binaire, événement en argent à 0, division et transfert entrant dont le montant n'est pas lu
- [x] 2.7 Test RG-21 : événement inconnu ou dans une autre casse, montant absent ou illisible selon la famille, numéro de ligne dans le message

## 3. Import, dédoublonnage et nom des lignes

- [x] 3.1 Requête `operationsSurTitres()` sur `TypeOperation::surTitres()` (RG-04)
- [x] 3.2 Test RG-04 (avec RG-95, RG-134) : noms différents, montants différents ou opposés, sans montant (0 puis « - »), dividende déjà en base, événement retouché, exclu puis réimporté, opération ignorée listée sous son libellé sans montant ; la requête réelle est exercée en test fonctionnel
- [x] 3.3 Test RG-216 et RG-215 en fonctionnel : message d'import, quantité, statut et périodes inchangés (RG-09), enregistrement par lots de chaque nouveau type
- [x] 3.4 Test RG-05 (avec RG-33) : événement seul sur un ISIN → ligne « Soldée », quantité 0 ; suppression de l'import → ligne supprimée
- [x] 3.5 Appliquer RG-218 dans `Ligne::renseignerInstrument()` (design D5)
- [x] 3.6 Test RG-218 (avec RG-05, RG-36, RG-39, RG-40) : unitaire sur l'entité, fonctionnel pour le titre radié, l'opération ignorée ou plus ancienne sans « * », deux noms annotés et la suppression d'un import
- [x] 3.7 Test RG-218 (avec RG-36, RG-39) : symbole non complété par un nom annoté ; nom sans « * » plus ancien remplaçant le symbole s'il en a un, le conservant sinon ; remplacement attendu avec des noms annotés seulement, nom actuel sans « * » puis nom actuel annoté

## 4. Calculs et panneaux

- [x] 4.1 Test RG-23 (avec RG-13, RG-85, RG-195) : total perçu avec sommes et parts en argent, scission corrigée, total négatif affiché avec son signe sans couleur, ligne sans investissement, somme perçue après la vente totale
- [x] 4.2 Test RG-84 et RG-101 : remboursement de capital sans effet sur le capital max engagé ; montant négatif qui achète des parts de CW8
- [x] 4.3 Test RG-90 (avec RG-100) : libellés exacts, ordre à date égale, événement sans montant absent, « Aucun flux retenu pour le calcul. »
- [x] 4.4 Libellés et cases dans l'historique et le panneau d'un import (`ElementHistorique`, `ElementIgnore`, commentaires des gabarits) ; vérifié par la tâche 4.5 (RG-25, RG-221)
- [x] 4.5 Test RG-221 et RG-25 : historique, opérations importées et ignorées d'un import, noms des boutons « Exclure » et « Réintégrer »

## 5. Signalement (design D4)

- [x] 5.1 Compter les événements de titres dans `OperationsLigne` et `PerformanceLigne`, puis afficher la mention dans la liste, après les opérations exclues (RG-219)
- [x] 5.2 Afficher l'avertissement sous l'en-tête du panneau, avec le style des messages d'avertissement existants (`message message-avertissement`), sans toucher à `assets/` (RG-220)
- [x] 5.3 Test RG-219 : singulier et pluriel, mention après celle des exclues, scission avec montant, place boursière, ligne soldée, exclusion puis réintégration, chiffres inchangés, aucune mention sur les chiffres clés ni sur « Portefeuille actuel »
- [x] 5.4 Test RG-220 : texte et nombre, absence sans événement, exclusion et réintégration depuis le panneau, ligne soldée

## 6. Frises et légendes (design D6)

- [x] 6.1 Écrire une fois le type de point d'une opération et l'utiliser dans les deux frises ; textes d'infobulle par famille (RG-167, RG-168, RG-198, RG-199, RG-222)
- [x] 6.2 Nouveaux libellés de légende, et mise à jour des tests existants qui les citent (RG-176, RG-212)
- [x] 6.3 Test RG-167 et RG-168 : point petit vert (montant, même négatif) ou gris (sans montant), opération exclue, infobulles avec et sans montant, ligne sans flux donc sans frise (RG-174)
- [x] 6.4 Test RG-169 (avec RG-195) : montant négatif qui augmente l'argent net engagé, événement sans montant sans marche
- [x] 6.5 Test RG-198 (avec RG-199) : points partagés, ligne sans flux absente, ordre et regroupement au-delà de 10 opérations
- [x] 6.6 Test RG-222 : textes « · instrument » avec et sans montant, « Dividende de … » inchangé (scénario du 12/06/2025)
- [x] 6.7 Test RG-176 et RG-212 : présence et absence des deux entrées renommées
- [x] 6.8 Test RG-189 et RG-213 : regroupement en attente et division publiée par la source → message existant affiché

## 7. Tests navigateur ciblés et contrôles

- [x] 7.1 Test navigateur : mettre à jour les légendes attendues (`FriseLigneTest`, `FrisePortefeuilleTest`) ; exclure un événement de titres depuis le panneau retire avertissement et mention (`PanneauLigneTest`) ; en écran étroit, libellé le plus long sans débordement du panneau ni de l'infobulle (RG-167, RG-176, RG-212, RG-219, RG-220, RG-221)
- [x] 7.2 `composer test:navigateur -- --filter 'FriseLigneTest|FrisePortefeuilleTest|PanneauLigneTest|PanneauImportTest|ExclusionOperationTest|PresentationTest'` vert (RG-219 à RG-222)
- [x] 7.3 `openspec validate importer-evenements-en-argent --strict` et `composer quality` verts (toutes les RG)
