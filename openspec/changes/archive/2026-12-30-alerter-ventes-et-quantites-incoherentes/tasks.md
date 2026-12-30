# Tasks

Schéma inchangé : pas de migration, pas de `design.md`.

## 1. Calcul

- [x] 1.1 (RG-270) `Performance/VenteSansAchat` : premier jour d'une vente à 0,00 € sans achat équivalent, sur les opérations retenues ; porté par `PerformanceLigne`. Vérifier : tests de 1.4 verts
- [x] 1.2 (RG-271) `QuantiteDetenue::premierJourDeManque()` sur le parcours des quantités ; porté par `PerformanceLigne`. Vérifier : tests de 1.5 verts
- [x] 1.3 (RG-246, RG-270, RG-271) `LignesACorriger` : les deux motifs, leur ordre et leur masquage. Adapter les deux cas « vente antérieure à l'achat » de `LignesACorrigerTest`. Vérifier : `LignesACorrigerTest` vert
- [x] 1.4 (RG-270) Tests : `AlertesVentesEtQuantitesTest` (unitaire et fonctionnel). Vérifier : tests verts
- [x] 1.5 (RG-271) Tests : `AlertesVentesEtQuantitesTest` (unitaire et fonctionnel). Vérifier : tests verts
- [x] 1.6 (RG-246) Tests : `AlertesVentesEtQuantitesTest` (les deux motifs sur une ligne) et `LignesACorrigerPresentationTest` (360 pixels). Vérifier : tests verts

## 2. Panneau

- [x] 2.1 (RG-272) `ligne/panneau.html.twig` : explication après les mentions de RG-220 et RG-231. Vérifier : test de 2.2 vert
- [x] 2.2 (RG-272) Tests : `AlertesVentesEtQuantitesTest` fonctionnel (panneau, page de secours, exclure et réintégrer). Vérifier : test vert

## 3. Vérification d'ensemble

- [x] 3.1 (toutes les RG) Tests navigateur ciblés `PanneauLigneTest`, `LignesACorrigerTest`, `LignesACorrigerPresentationTest`, une classe par commande. Vérifier : verts
- [x] 3.2 (toutes les RG) `composer quality` vert ; `openspec validate alerter-ventes-et-quantites-incoherentes --strict` vert

## Annexe — Rattachement des scénarios et des cas limites

Les cas limites sont numérotés C1 à C37 dans l'ordre de la proposition. « U » : `tests/Unit/Portefeuille/Liste/AlertesVentesEtQuantitesTest` ; « F » : `tests/Functional/AlertesVentesEtQuantitesTest`.

| Scénario | Test |
|---|---|
| RG-246 « Ligne avec deux motifs », « Opération exclue » (inchangés) | `LignesACorrigerTest` (existants) |
| RG-270 « Transfert sortant » | F `testRG270TransfertSortant` |
| RG-270 « Transfert entre deux comptes » | F `testRG270TransfertEntreComptes` |
| RG-271 « Vente puis rachat » | F `testRG271VentePuisRachat` |
| RG-272 « Vente exclue » | F `testRG272ExclurePuisReintegrer` |

| Cas | Test |
|---|---|
| C1 | U `testRG270` (avant et après la vente) ; F `testRG270TransfertEntreComptes` (autre fichier, deux ordres d'import) |
| C2, C3 | U `testRG270` (veille, lendemain, montant non nul, -0,01 €) |
| C4 | U `testRG270` (transferts entrants) ; F `testRG270TransfertEntreComptes` |
| C5, C6, C7, C8, C9, C10 | U `testRG270` |
| C11 | U `testRG270PlusieursJours` |
| C12 | U `testRG270` (ligne soldée : « transfert sortant » ; « ligne encore détenue ») |
| C13 | U `testRG270` (trois cas d'exclusion) ; F `testRG272ExclurePuisReintegrer` |
| C14 | F `testRG272ExclurePuisReintegrer` |
| C15 | F `testRG270SuppressionDImport` |
| C16 | U `testRG270AncienTitre` |
| C17 | U `testRG270AutreLigne` |
| C18 | U `testRG270ActionsRecuesDUneScission`, `testRG270ActionsGratuites` |
| C19 | U `testRG270AvecUnAutreMotif`, `testRG270NombreAVerifier` |
| C20 | U `testRG270EtQuantiteNegative` |
| C21 | F `testRG272SansMotif`, `testRG272PlusieursJours` |
| C22 | F `testRG272PageDeSecours` |
| C23 | F `testRG272ApresLesAutresMentions` |
| C24, C25, C26, C27, C28 | U `testRG271` (premier passage corrigé compris) |
| C29 | U `testRG271` (événement, division), `testRG271NombreAVerifier` ; F `testRG271EvenementTraite` |
| C30 | U `testRG271` ; F `testRG271EvenementTraite` |
| C31 | U `testRG271` (achat exclu, vente exclue) |
| C32 | U `testRG271AncienTitre` |
| C33 | U `testRG271VenteDuNouveauTitreAvantLeRattachement` |
| C34 | U `testRG271ActionsRecuesDUneScission`, `testRG271ActionsGratuites` |
| C35 | U `testRG271AvecDivisionAbsente` |
| C36 | U `testRG246DeuxNouveauxMotifs` ; F `testRG246DeuxNouveauxMotifs` |
| C37 | `LignesACorrigerPresentationTest::testRG67MotifsDatesA360Pixels` ; `testRG67MessageEtChiffres` (existant) |
