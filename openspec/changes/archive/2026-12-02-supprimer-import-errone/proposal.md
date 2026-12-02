# Supprimer un import erroné

**Statut : VALIDÉE le 02/12/2026**

## Why

Quand un mauvais fichier a été importé, ses opérations faussent les quantités, les totaux et les performances, et rien ne permet de les retirer. Le donneur d'ordre avait reporté ce besoin (Q15 du changement `suivre-performance-annualisee-lignes`) ; il le demande maintenant.

## What Changes

- Une page « Imports » liste les imports faits, y compris ceux antérieurs à ce changement.
- Chaque import peut être supprimé, après confirmation, avec toutes les opérations qu'il a créées.
- Les ratios de division saisis sur ces opérations sont supprimés avec elles.
- Une ligne qui n'a plus aucune opération est supprimée, avec son dernier cours.
- Un avertissement signale qu'un import plus récent a pu ignorer des opérations qui vont disparaître.
- Le nom et le symbole d'une ligne conservée sont remplacés au prochain import qui la contient.
- Une page restée ouverte sur une ligne ou une division supprimée affiche un message clair au lieu d'une page d'erreur.

### Constats sur l'existant

- Chaque opération garde la trace de l'import qui l'a créée : tout import passé peut être supprimé.
- Une opération ignorée (RG-04) n'est pas conservée : seul le nombre d'opérations ignorées de chaque import est connu.
- Le nom et le symbole sont conservés sur la ligne, pas sur l'opération : les valeurs antérieures à un import ne peuvent pas être retrouvées. Le symbole sert à choisir le cours (RG-16).
- Les fichiers importés ne sont pas conservés : une suppression ne s'annule qu'en réimportant le fichier.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : ajout de la liste des imports et de leur suppression (RG-30 à RG-36, RG-39, RG-40) ; RG-05 complétée par un renvoi à RG-36 et RG-40.
- `02-performance-lignes` : ajout du comportement d'une page restée ouverte sur une ligne ou une division supprimée (RG-37, RG-38).

## Impact

- Un écran « Imports » et un écran de confirmation ; un lien « Imports » sur la liste des lignes.
- Suppression définitive de données : opérations, ratios saisis, lignes devenues vides et leur dernier cours.
- Quantités, totaux et performances sont recalculés à l'affichage suivant selon les règles existantes (RG-08 à RG-28), inchangées.
- **Schéma de données inchangé, aucune migration, aucune reprise de données** (`design.md`, D1) : RG-36 demande seulement de retenir, sur la ligne, que son nom et son symbole sont à remplacer au prochain import. Cette information tient dans la date déjà enregistrée avec le nom de la ligne.
- La liste des imports, la suppression et l'avertissement (RG-30 à RG-35) n'utilisent que des informations déjà enregistrées.
- L'import est ajusté pour le choix du symbole après une suppression (RG-39).
- RG-37 remplace la page « introuvable » donnée aujourd’hui pour toute ligne inconnue, vérifiée par un test existant (« RG-14 — Ligne inconnue : page introuvable ») mais décrite dans aucune spec : ce test est à adapter.
- Aucune nouvelle dépendance externe. Réimporter un transfert entrant hors euro redemande le taux de change en ligne (RG-07).

## Cas limites

- RG-30 — Aucun import : « Aucun import. Importez un export de votre courtier. ».
- RG-30 — Import n'ayant créé aucune opération (tout ignoré ou fichier vide) : listé avec 0, supprimable.
- RG-30 — Fichier refusé (RG-02, RG-03, RG-20) : n'apparaît pas dans la liste.
- RG-30 — Deux imports du même fichier : deux entrées distinctes.
- RG-30 — Import enregistré le 01/12/2026 à 23:30 UTC : affiché « 02/12/2026 00:30 » (heure de Paris, hiver).
- RG-30 — Import enregistré le 01/07/2026 à 12:00 UTC : affiché « 01/07/2026 14:00 » (heure de Paris, été).
- RG-31 — Clic sur « Annuler » : rien n'est supprimé, retour à la page « Imports ».
- RG-31 — Aucun ratio saisi ou aucune ligne à supprimer : le nombre 0 est affiché.
- RG-31 — Division sans ratio saisi : non comptée dans les ratios.
- RG-31 — Confirmation envoyée après expiration de la session : rien n'est supprimé, « La page a expiré : rechargez-la puis recommencez. ».
- RG-32 — Opérations des autres imports sur la même ligne : conservées, avec leurs ratios.
- RG-32 — Import n'ayant créé aucune opération : retiré de la liste, « Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s). ».
- RG-32 — Incident pendant la suppression : tout est conservé, aucune suppression partielle.
- RG-32 — Réimport du fichier après suppression : ses opérations ne sont plus « déjà présentes » et sont importées ; les ratios sont à saisir de nouveau.
- RG-32 — Achats supprimés, ventes d'un autre import conservées : quantité négative, statut « Soldée » (RG-10), performance calculée sur les flux restants (RG-12, RG-13).
- RG-33 — Ligne dont il ne reste qu'un dividende : conservée, « Soldée ».
- RG-33 — Ligne conservée : son dernier cours est conservé.
- RG-33 — Plus aucune ligne : la liste des lignes affiche « Aucune ligne. Importez un export de votre courtier. » (RG-08).
- RG-33 — Ligne déjà sans opération avant la suppression et sans lien avec l'import : non touchée, non comptée.
- RG-34 — Import plus récent du même export, 0 ignorée : pas d'avertissement.
- RG-34 — Import plus récent de l'autre export avec des ignorées : pas d'avertissement.
- RG-34 — Import plus ancien du même export avec des ignorées : pas d'avertissement.
- RG-34 — Import à supprimer n'ayant créé aucune opération : pas d'avertissement.
- RG-35 — Import déjà supprimé dans un autre onglet, à l'ouverture de la confirmation comme à sa validation : message de RG-35.
- RG-36 — Prochain import plus ancien que l'opération supprimée : nom et symbole remplacés quand même.
- RG-36 — Plusieurs opérations de la ligne dans ce prochain import : nom de la plus récente, quel que soit l'ordre du fichier.
- RG-39 — Opération la plus récente sans symbole, une plus ancienne en a un : symbole de la plus ancienne, dans les deux ordres du fichier.
- RG-39 — Plusieurs opérations avec symbole : celui de la plus récente d'entre elles.
- RG-36 — Opérations de ce prochain import toutes ignorées (RG-04) : nom et symbole remplacés aussi.
- RG-39 — Aucun symbole pour cette ligne dans ce prochain import : le nom est remplacé, le symbole conservé.
- RG-40 — Imports suivants : une opération remplace le nom et le symbole si elle est de même date ou plus récente que celle qui a fourni le nom depuis la suppression, même si la ligne a une opération plus récente importée avant (reste 2024, import de 2020 puis de 2022 : 2022 l'emporte).
- RG-40 — Import suivant plus ancien que l'opération qui a fourni le nom (2022 puis 2021) : nom et symbole inchangés.
- RG-40 — Import suivant plus récent mais sans symbole : nom remplacé, symbole conservé.
- RG-36 — Suppression d'un import n'ayant créé aucune opération sur la ligne : nom et symbole suivent RG-05 sans changement.
- RG-37 — Historique rechargé, ou ratio enregistré, sur une ligne supprimée : retour à la liste des lignes avec le message de RG-37.
- RG-37 — Ligne supprimée puis recréée par un réimport : l'ancienne page donne aussi le message de RG-37.
- RG-38 — Ratio enregistré sur une division supprimée d'une ligne conservée : message de RG-38, aucun ratio modifié.

## Choix par défaut

- RG-30 — Liste sur une page dédiée, ouverte par un lien « Imports » de la liste des lignes.
- RG-30 — Tri du plus récent au plus ancien ; à la même date et heure, le dernier importé en premier.
- RG-30, RG-31 — Date et heure de Paris, au format « 02/12/2026 14:05 », imports passés compris ; pas de ligne de total, pas de pagination.
- RG-30 — Tout import peut être supprimé, pas seulement le dernier (lecture du besoin « un import erroné »).
- RG-31 — Confirmation sur une page dédiée, sans texte à recopier.
- RG-32 — Retour à la page « Imports » après la suppression.
- RG-37 — Page d'une ligne supprimée : retour à la liste des lignes avec un message, pas de page d'erreur.
- RG-38 — Division supprimée d'une ligne conservée : retour à l'historique de la ligne avec un message.

## Hors périmètre

- Suppression d'une opération isolée.
- Annulation d'une suppression (corbeille).

## Questions ouvertes

Aucune.

## Décisions

- 02/12/2026 — Besoin exprimé : supprimer un import erroné avec les opérations qu'il a créées (donneur d'ordre).
- 02/12/2026 — Q1 : supprimer les opérations de l'import même si un import plus récent les contenait aussi, avec un avertissement invitant à réimporter les fichiers plus récents (RG-32, RG-34) (donneur d'ordre : « Supprimer et avertir »).
- 02/12/2026 — Q2 : suppression définitive des ratios saisis et des lignes sans opération, avec leur dernier cours, après une confirmation qui en donne le nombre (RG-31, RG-32, RG-33) (donneur d'ordre : « Tout supprimer »).
- 02/12/2026 — Q3 : nom et symbole d'une ligne conservée gardés, puis remplacés au prochain import contenant cette ligne, même plus ancien (RG-36) (donneur d'ordre : « Remplacer au prochain import »).
- 02/12/2026 — Schéma inchangé pour RG-36 (lead-tech, `design.md` D1).
- 02/12/2026 — EF-1 et EF-2 classés niveau 1 (le symbole choisit le cours) : questions Q4 et Q5 (analyste).
- 02/12/2026 — EF-3 classé niveau 2 : heure de Paris (RG-30, RG-31) (analyste).
- 02/12/2026 — EF-4 classé niveau 2 : message au lieu d'une page d'erreur (RG-37), étendu à une division supprimée d'une ligne conservée (RG-38) (analyste).
- 02/12/2026 — Q4 : après le remplacement, l'opération la plus récente importée depuis la suppression fournit le nom et le symbole, même si la ligne garde une opération plus récente (RG-40) (donneur d'ordre : « Celui de 2022 »).
- 02/12/2026 — Q5 : si l'opération la plus récente n'a pas de symbole, prendre le symbole le plus récent présent dans l'import (RG-39) (donneur d'ordre : « Celui de l'import »).
- 02/12/2026 — Q4, Q5 et l'heure de Paris inscrites dans les deltas (RG-39, RG-40 ; RG-30, RG-31) pour être conservées à l'archivage (analyste).
- 02/12/2026 — Proposition validée, choix par défaut compris, sans modification : « Valider » (donneur d'ordre).
