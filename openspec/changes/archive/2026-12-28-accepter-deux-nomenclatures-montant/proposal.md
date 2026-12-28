# Accepter les deux nomenclatures du montant en euros

**Statut : VALIDÉE le 28/12/2026**

## Why

Le courtier nomme la colonne du montant en euros « Quantité (EUR) » dans les exports du CTO et « Montant comptabilisé (EUR) » dans ceux du PEA. L'application n'accepte que la première : les exports du PEA sont refusés avec « Fichier non reconnu ». Les deux colonnes sont équivalentes : montant net, même signe (donneur d'ordre, 28/12/2026).

## What Changes

- Les exports « Opérations » et « Opérations sur titres » sont acceptés avec l'une ou l'autre colonne ; le montant y est lu de la même façon (RG-06 modifiée).
- Un export qui contient les deux colonnes à la fois est refusé, avec un message qui le dit (RG-214).
- Rien d'autre ne change : autres colonnes requises, messages de refus existants, reconnaissance des opérations déjà importées (RG-04).

Hors périmètre :

- les dates : une date enregistrée comme texte du type « 15-déc-2026 » reste refusée (« date manquante ou illisible », RG-21) ; une vraie date Excel affichée ainsi est déjà lue ;
- la distinction entre CTO et PEA : un même titre détenu sur les deux comptes forme une seule ligne (RG-05), et si les deux versent le même jour le même montant net, le second dividende importé est ignoré (RG-04, limite acceptée).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : modification de RG-06 (colonne du montant en euros) ; ajout de RG-214 (deux colonnes de montant : fichier refusé).

## Cas limites

- RG-06 — chacun des deux exports est accepté avec chacune des deux colonnes, et donne les mêmes montants.
- RG-214 — export de l'un ou l'autre type contenant les deux colonnes : refusé, même si l'une est vide ou si leurs montants sont égaux.
- RG-214 — fichier contenant les deux colonnes mais auquel il manque une autre colonne requise : « Fichier non reconnu : […] » (RG-02).
- RG-214 — envoi de plusieurs fichiers dont un contient les deux colonnes : aucun fichier importé (RG-52), message précédé du nom du fichier (RG-53).
- RG-02 — fichier ne contenant aucune des deux colonnes : refusé avec « Fichier non reconnu : […] », message inchangé.
- RG-21 — montant absent ou illisible dans « Montant comptabilisé (EUR) » : refusé avec le motif « montant en euros manquant ».
- RG-04 — opération déjà importée avec une colonne, puis présente dans un fichier utilisant l'autre : ignorée, pour les deux exports.

## Choix par défaut

Aucun.

## Questions ouvertes

Aucune.

## Impact

- **Données** : aucune donnée existante modifiée, aucune migration.
- **Dépendances** : aucune.
- **Code** : lecture des exports du courtier uniquement.

## Décisions

- 28/12/2026 — les deux colonnes sont équivalentes, montant net et même signe (donneur d'ordre)
- 28/12/2026 — fichier contenant les deux colonnes : refusé avec un message d'erreur, au lieu de lire « Quantité (EUR) » (donneur d'ordre)
- 28/12/2026 — dividendes identiques le même jour sur le CTO et le PEA : limite acceptée, le second est ignoré (donneur d'ordre)
- 28/12/2026 — proposition validée (donneur d'ordre)
