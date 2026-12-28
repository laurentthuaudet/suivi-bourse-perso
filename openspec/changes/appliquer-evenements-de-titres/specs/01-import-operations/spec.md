## ADDED Requirements

### Requirement: RG-240 Effets supprimés avec un import
La suppression d'un import (RG-32) SHALL supprimer aussi l'effet saisi (RG-224) et la marque « traité » (RG-232) de chaque événement de titres de cet import, ainsi que tout rattachement (RG-226, RG-227) dont l'ancien ou le nouveau titre n'a plus aucune opération (RG-33). Un ancien titre qui a encore des opérations redevient alors une ligne séparée. Dans la confirmation (RG-31), <x> est le nombre de ces effets, marques et rattachements, chacun compté une fois.

#### Scenario: Import portant une fusion rattachée
- **WHEN** l'import à supprimer n'a créé que la « Fusion » de la ligne Alpha, qui la rattache à la ligne Alpha NV, et l'utilisateur confirme la suppression
- **THEN** la confirmation annonçait « 1 effet(s) d'événement de titres saisi(s) » et les lignes Alpha et Alpha NV sont de nouveau séparées, chacune avec ses autres opérations

## MODIFIED Requirements

### Requirement: RG-31 Confirmation avant suppression
Un clic sur « Supprimer » MUST ne rien supprimer et afficher « Supprimer l'import « <fichier> » du <date> ? Seront supprimés : <n> opération(s), <r> ratio(s) de division saisi(s), <x> effet(s) d'événement de titres saisi(s) et <l> ligne(s) sans autre opération. Cette suppression est définitive. », où <x> suit RG-240 et <date> est la date et l'heure de Paris de l'import, avec les boutons « Confirmer la suppression » et « Annuler ».

#### Scenario: Suppression annulée
- **WHEN** l'utilisateur clique sur « Supprimer » puis sur « Annuler »
- **THEN** la page « Imports » est affichée et l'import est conservé avec ses opérations

### Requirement: RG-32 Suppression d'un import
Un clic sur « Confirmer la suppression » SHALL supprimer définitivement l'import, toutes les opérations qu'il a créées, leurs ratios de division saisis et les saisies de RG-240, sans toucher aux opérations des autres imports. Le message est « Import supprimé : <n> opération(s) et <l> ligne(s) supprimée(s). » Les opérations supprimées ne comptent plus comme déjà importées (RG-04).

#### Scenario: Suppression puis réimport
- **WHEN** l'utilisateur supprime son seul import, de 9 opérations sur 4 lignes, puis réimporte le même fichier
- **THEN** les messages « Import supprimé : 9 opération(s) et 4 ligne(s) supprimée(s). » puis « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » sont affichés

### Requirement: RG-216 Événements de titres
L'application SHALL importer et conserver comme événements de titres les événements « Fusion », « Regroupement d'actions », « Scission ou distribution de BSA », « Scission ou distribution de BSA - Contre-passation », « Change » et « Place boursière » de l'export « Opérations sur titres ». Tant qu'aucun effet n'est saisi (RG-224), un événement de titres ne modifie ni la quantité détenue (RG-09), ni le statut, ni les périodes de détention.

#### Scenario: Fichier contenant une fusion
- **WHEN** l'utilisateur importe un export « Opérations sur titres » jamais importé, d'un « Dividende en espèces » et d'une « Fusion » au montant de 0
- **THEN** le message « 2 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

#### Scenario: Regroupement d'une ligne détenue
- **WHEN** la ligne Alpha détient 1 000 actions et l'utilisateur importe un « Regroupement d'actions » de cette ligne
- **THEN** la ligne Alpha affiche toujours 1 000 actions


## RENAMED Requirements

- FROM: `### Requirement: RG-216 Événements de titres conservés sans effet sur les quantités`
- TO: `### Requirement: RG-216 Événements de titres`
