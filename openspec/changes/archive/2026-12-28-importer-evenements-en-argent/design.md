# Design

## Context

Voir `proposal.md`. Contraintes techniques :

- `type` est un `VARCHAR(20)` sur `operation` et `operation_ignoree`, repris dans le `json_to_recordset` des deux insertions par lots ;
- `TypeOperation::Dividende` et `::Division` sont comparés dans une douzaine d'endroits PHP et dans une requête SQL (`OperationRepository::operationsSurTitres()`). Ni Twig ni JavaScript ne comparent le type d'opération : ils ne voient que des libellés et les types de points de la frise (`achat`, `vente`, `dividende`, `division`).

## Goals / Non-Goals

**Goals:** aucune migration, aucune reprise de données ; un seul endroit qui dit à quelle famille appartient un type ; aucune requête de plus par ligne.

**Non-Goals:** préparer l'effet des événements de titres sur les quantités (second besoin). Aucune colonne ni structure en prévision.

## Decisions

### D1 — Codes internes de 20 caractères au plus, sans migration

| Événement de l'export | Cas | Valeur en base |
|---|---|---|
| Dividende en espèces | `Dividende` (inchangé) | `dividende` |
| Réinvestissement de dividendes | `ReinvestissementDividendes` | `reinvestissement` |
| Dividende optionnel | `DividendeOptionnel` | `dividende_optionnel` |
| Dividende en espèces - Contre-passation | `ContrePassationDividende` | `dividende_annule` |
| Remboursement de prime d'émission | `RemboursementPrime` | `prime_remboursee` |
| Remboursement de capital | `RemboursementCapital` | `capital_rembourse` |
| Division d'actions | `Division` (inchangé) | `division` |
| Fusion | `Fusion` | `fusion` |
| Regroupement d'actions | `Regroupement` | `regroupement` |
| Scission ou distribution de BSA | `Scission` | `scission` |
| Scission ou distribution de BSA - Contre-passation | `ContrePassationScission` | `scission_annulee` |
| Change | `Change` | `change` |
| Place boursière | `PlaceBoursiere` | `place_boursiere` |

Alternative écartée : élargir les deux colonnes par une migration. Elle n'apporterait que des codes plus bavards, au prix d'un changement de schéma sur trois bases. `doctrine:schema:validate --skip-sync` ne contrôle pas la longueur des valeurs d'un enum : un test unitaire le fait.

### D2 — Familles portées par l'enum

Nouvel enum `FamilleOperation` : `Acquisition` (achat, transfert entrant), `Vente`, `SommePercue` (RG-215), `Division`, `EvenementDeTitres` (RG-216). `TypeOperation::famille()` le renvoie par un `match` exhaustif ; tous les autres `match`, `switch` et comparaisons à `Dividende` passent par la famille. `TypeOperation::surTitres()` liste les types des trois dernières familles, pour la requête de dédoublonnage. `Division` seule reste comparée par son type (ratio, quantité, saisie).

Alternative écartée : des méthodes booléennes (`estSommePercue()`…), qui n'obligent pas un `match` à être complet quand une famille s'ajoute.

### D3 — Un flux est une opération qui a un montant

`estUnFlux()` ne peut plus se déduire du type : il est supprimé. Le lecteur garantit que `montantEur` est `null` pour une division et pour un événement de titres au montant 0, vide, « - » ou arrondi à 0,00 € ; les trois calculs (`CalculPerformance`, `FluxRetenu`, `TronconDeFrise::paires`) ne testent plus que `null === montant`. Un événement en argent à 0 garde `0.00` et reste un flux (RG-06).

La même valeur `null` donne la clé de dédoublonnage (RG-04) : `OperationLue::cle()` écrit une chaîne vide pour un montant absent, et le type précis est déjà dans la clé. Rien à changer dans la clé elle-même.

### D4 — Nombre d'événements de titres compté à partir des opérations déjà chargées

`OperationsLigne` compte les événements de titres parmi les opérations retenues, à côté de `nombreExclues` ; `PerformanceLigne` le transporte jusqu'à la liste et au panneau. Aucune requête supplémentaire.

### D5 — Nom annoté décidé par `Ligne::renseignerInstrument()`

Seul point d'écriture du nom, donc RG-05, 36, 39 et 40 passent par lui :

| Nom actuel | Nom reçu | Effet |
|---|---|---|
| sans « * » | avec « * » | ignoré, symbole et date du nom compris : un remplacement attendu (RG-36) le reste |
| avec « * » | sans « * » | remplacé, quelle que soit la date |
| même nature | | règle de date actuelle (RG-05) |

### D6 — Frises : types de points et clés de légende inchangés

Une somme perçue et un événement de titres avec montant donnent le point `dividende` ; une division et un événement sans montant le point `division`. La règle, aujourd'hui recopiée dans les deux frises, est écrite une fois dans `FriseLigne`. Seuls les deux libellés de légende changent : `frise_controller.js` et les variables CSS ne bougent pas.

## Risks / Trade-offs

- [Une ligne créée par un seul événement est soldée, quantité 0, mais l'actualisation lui demande un historique de cours (RG-180)] → comportement déjà décrit pour toute ligne ; un échec est silencieux (RG-183).
- [Les libellés longs (« Scission ou distribution de BSA - Contre-passation ») peuvent élargir le panneau, les tableaux ou l'infobulle sur téléphone] → test navigateur en écran étroit.
- [Revenir à une version antérieure après un import des nouveaux types ferait échouer la lecture de l'enum] → supprimer d'abord ces imports.
