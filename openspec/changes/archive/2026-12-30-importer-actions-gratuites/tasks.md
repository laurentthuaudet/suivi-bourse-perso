# Tasks

Numérotation de l'annexe : `C<n>` est le n-ième point de « Cas limites » de la proposition (47 points, dans l'ordre). Données de test inventées seulement. Aucune migration : le schéma ne change pas (table et service des actions reçues réutilisés), pas de `design.md`.

## 1. Import

- [x] 1.1 (RG-216, RG-217) `TypeOperation::ActionsGratuites` (`actions_gratuites`, événement de titres, distribue des actions, titre non choisi) et son nom dans `LecteurExportCourtier`. Vérifier : tests existants verts, hors le scénario de RG-216 (3 opérations au lieu de 2)
- [x] 1.2 (RG-216, RG-217, RG-21, RG-04, RG-05) Tests : `LecteurEvenementsTest`, `TypeOperationTest`, `ImportEvenementsTest` et `ActionsGratuitesImportTest` (deux rangées, apostrophe typographique). Vérifier : tests verts

## 2. Saisie, quantités, affichage

- [x] 2.1 (RG-266, RG-268) `ActionsRecuesType` (option `titre_au_choix`), boîte « Actions gratuites reçues le <date> », `SaisieActionsRecues` : titre de l'événement. Rien ne change pour une scission. Vérifier : tests de la scission verts sans modification
- [x] 2.2 (RG-266, RG-268, RG-238) Test de la saisie : `ActionsGratuitesSaisieTest`. Vérifier : test vert
- [x] 2.3 (RG-257, RG-258, RG-93) Tests du refus, de l'annulation et de l'exclusion : `ActionsGratuitesSaisieTest`, sans code nouveau. Vérifier : test vert
- [x] 2.4 (RG-267, RG-09) Tests des quantités : `ActionsGratuitesQuantitesTest` et `ActionsGratuitesSaisieTest`, parcours des quantités inchangé. Vérifier : tests verts
- [x] 2.5 (RG-259, RG-167, RG-168, RG-260, RG-261) Tests du libellé, du point de frise et de l'absence de section « Actions reçues » : `ActionsGratuitesSaisieTest`, sans code nouveau. Vérifier : test vert
- [x] 2.6 (RG-240) Tests de la suppression d'un import : `ActionsGratuitesSaisieTest`, sans code nouveau. Vérifier : test vert

## 3. Cours en ligne

- [x] 3.1 (RG-269) `ChangementAttendu::actionsGratuites()` (publication non exigée), `ParcoursQuantites::quantiteLaVeille()`, `ConcordanceDivisions` et `ValeurDeLaLigne` : un seul point pour la frise et l'accueil. Vérifier : tests de frise et de RG-249 verts sans modification
- [x] 3.2 (RG-269, RG-189, RG-249) Tests : `ActionsGratuitesCoursTest` unitaire (frise et date de l'accueil comparées) et fonctionnel (motif de l'accueil avant et après la saisie). Vérifier : tests verts

## 4. Vérification d'ensemble

- [x] 4.1 (RG-266) Vocabulaire de `openspec/config.yaml`
- [x] 4.2 (RG-266, RG-268) `tests/Navigateur/ActionsGratuitesBoiteTest` ; tests navigateur ciblés `ActionsRecuesBoiteTest`, `ActionsRecuesPanneauTest`, `PanneauLigneTest`, une classe par commande. Vérifier : verts
- [x] 4.3 (toutes les RG) `composer quality` vert (lancé par le coordinateur) ; `openspec validate importer-actions-gratuites --strict` vert

## Annexe — Rattachement des scénarios et des cas limites

| Test | Scénarios | Cas limites |
|---|---|---|
| `LecteurEvenementsTest` (`testRG216NomReconnu`, `testRG217SansMontant`, `testRG217AvecMontant`, `testRG21Refus`) | — | C1, C2, C3, C4 |
| `ImportEvenementsTest::testRG216FichierAvecUneFusion` ; `testRG216RegroupementDUneLigneDetenue` (existant) | RG-216, deux | — |
| `ActionsGratuitesImportTest` | — | C5, C6 |
| `ActionsGratuitesSaisieTest::testRG266ActionsGratuitesRecues` | RG-266, RG-223 (existant) | C7 |
| `ActionsGratuitesSaisieTest` : `testRG266Montant`, `testRG266Traite`, `testRG266Exclu`, `testRG266Modification`, `testRG266DeuxSaisies`, `testRG266AucuneActionDetenue` | — | C8, C9, C10, C11, C12, C13 |
| `ActionsGratuitesSaisieTest::testRG268EmissionEnDeuxLignes` | RG-268 | — |
| `ActionsGratuitesSaisieTest` : `testRG257NombreRefuse`, `testRG257NombreDecimal`, `testRG266PageExpiree`, `testRG238SaisieImpossible`, `testRG93PasDExclusion`, `testRG258Annulation` | RG-257, « nombre nul » ; « Titre déjà connu » et RG-258 (existants) ; RG-93, deux (existants) | C14, C15, C16, C17 (second clic : `testRG258Annulation`), C18, C19 |
| `ActionsGratuitesQuantitesTest` | RG-267 ; RG-09, deux (existants) | C20, C21, C22, C23, C24 |
| `ActionsGratuitesSaisieTest` : `testRG267AchatsExclusOuSupprimes`, `testRG267Objectifs`, `testRG267ObjectifsApresModification` | — | C25, C26, C27 |
| `ActionsGratuitesCoursTest` (unitaire) | RG-269, deux | C28, C29, C30, C31, C32, C33, C34, C35, C36, C37 |
| `ActionsGratuitesCoursTest` (fonctionnel) | — | C34, C35 |
| `ActionsGratuitesSaisieTest` : `testRG240ImportPortantLEvenement`, `testRG240AutreLigneDeLEmission` ; `SuppressionImport*Test` (existants) | RG-240, deux (existants) | C38, C39 |
| `ActionsGratuitesSaisieTest` : `testRG259Libelle`, `testRG259PanneauDUnImport`, `testRG167PointDeLaFrise` | RG-259, deux (un existant) | C40, C41, C42, C43 |
| `ActionsGratuitesCoursTest` (unitaire) : `testRG269ApresLeDernierCours`, `testRG269RienLaVeilleEtMoinsDUneAction`, `testRG269DivisionDuCourtierLeJourMeme`, `testRG269LaPlusProcheDAbord` | — | C44, C45, C46, C47 |
