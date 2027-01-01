## MODIFIED Requirements

### Requirement: RG-79 Panneau d'une ligne
Un clic sur le nom d'un instrument dans la liste des lignes SHALL ouvrir le panneau de cette ligne par-dessus la liste. La liste reste visible derrière, estompée, avec son tri, sa recherche et sa position ; elle n'est pas utilisable tant que le panneau est ouvert. Une action faite d'un clic dans le panneau, sans boîte de dialogue (RG-93, RG-94, RG-232, RG-233, RG-235, RG-258), les conserve aussi. Le panneau suit RG-67 et RG-68 comme une page.

#### Scenario: Ouverture pendant une recherche
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur « Sanofi »
- **THEN** le panneau de la ligne Sanofi s'affiche par-dessus la liste, qui reste filtrée derrière lui

#### Scenario: Exclusion depuis le bas de la liste
- **WHEN** l'utilisateur a fait défiler la liste jusqu'à Sanofi, ouvre son panneau, clique sur « Exclure » pour un dividende, puis ferme le panneau
- **THEN** la liste est à la même position qu'avant l'ouverture du panneau

### Requirement: RG-227 Rattachement sans événement
Sous les opérations importées, un bouton « Rattacher à un autre titre » SHALL ouvrir la boîte de dialogue de même titre, avec « Actions détenues aujourd'hui : <n>. », les champs « Nouveau titre » (lignes de RG-226, sans « Même titre »), « Date du changement » et « Nombre d'actions après le changement », et le bouton « Enregistrer ». Il a l'effet de RG-226, à la date saisie, avec le message « Titre rattaché à <instrument>. », sans doubler le point final du nom. Il est absent sans autre ligne.

#### Scenario: Changement de code ISIN suivi d'une division
- **WHEN** la ligne Beta détient 80 actions, la ligne Beta Corp. a un achat de 10 actions puis une division de ratio 2 le 10/06/2024, et l'utilisateur rattache Beta à Beta Corp. au 02/04/2024 pour 80 actions
- **THEN** « Titre rattaché à Beta Corp. » est affiché, avec un seul point, la ligne Beta Corp. détient 180 actions et la ligne Beta n'est plus dans la liste

### Requirement: RG-258 Annulation des actions reçues
Un événement dont les actions reçues sont saisies (RG-252, RG-266) SHALL avoir un bouton « Annuler les actions reçues » à la place de « Marquer comme traité ». Un clic, sans confirmation, retire ces actions et remet l'événement en attente, avec « Actions reçues annulées. » Si l'annulation ou un changement de titre laisse une ligne sans opération ni action reçue, elle est supprimée et le message suivi de « Ligne supprimée, faute d'opération : <instrument>. », sans doubler le point final du nom.

#### Scenario: Ligne créée par la saisie
- **WHEN** la ligne Delta a été créée par la saisie des 12 actions reçues de Gamma, n'a aucune opération, et l'utilisateur clique sur « Annuler les actions reçues »
- **THEN** « Actions reçues annulées. Ligne supprimée, faute d'opération : Delta. » est affiché dans le panneau de Gamma et Delta n'est plus dans la liste
