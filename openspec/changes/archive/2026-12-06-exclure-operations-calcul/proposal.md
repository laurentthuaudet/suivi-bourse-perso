# Exclure des opérations du calcul

**Statut : VALIDÉE le 05/12/2026**

> **Lot 2 de la refonte de la page d'une ligne.** Le lot 1 (`archive/2026-12-05-refondre-page-ligne`) a séparé, dans le panneau d'une ligne, les « Flux retenus pour le calcul » des « Opérations importées ». Ce lot permet de choisir les opérations retenues.

## Why

Certaines opérations importées faussent les chiffres d'une ligne et du portefeuille (opération isolée, historique incomplet, dividende à ne pas compter…). Le donneur d'ordre veut pouvoir les écarter du calcul sans les supprimer, et les réintégrer à tout moment. Les flux retenus font foi pour tous les calculs : une exclusion a donc un effet global, de la ligne jusqu'aux chiffres clés du portefeuille.

## What Changes

- Dans les « Opérations importées » du panneau d'une ligne, une nouvelle colonne « Calcul » : un bouton « Exclure » sur chaque opération et opération sur titres (achat, vente, transfert entrant, dividende, division d'actions), et, pour une opération exclue, la mention « Exclue du calcul » avec un bouton « Réintégrer ».
- Une opération exclue est ignorée par tous les calculs, de la ligne et du portefeuille : elle disparaît des flux retenus et ne compte plus dans la quantité détenue, le statut, la valeur actuelle, les totaux, le gain, la performance annualisée, le rendement total, le capital max engagé ni les périodes de détention (Q1).
- L'exclusion est enregistrée sur l'opération et conservée jusqu'à sa réintégration ou la suppression de l'opération avec son import ; un réimport la fait revenir incluse.
- La liste des lignes signale le nombre d'opérations exclues d'une ligne, sous le nom de l'instrument.
- La confirmation de suppression d'un import prévient que ses opérations exclues reviendront incluses si le fichier est réimporté.
- « Flux retenus pour le calcul » sans aucun flux : un texte remplace le tableau vide.

### Hors périmètre

- Exclusion depuis la liste des lignes ou la page « Imports » : seulement depuis le panneau d'une ligne.
- Exclusion de plusieurs opérations en une fois.
- Conservation de l'exclusion d'une opération supprimée puis réimportée (décision du donneur d'ordre).
- Comparaison au CW8 : autre besoin.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : RG-93 à RG-98 et RG-100 ajoutées (exclusion, réintégration, effet sur les calculs, affichage, signalement dans la liste, opération supprimée, flux retenus vides) ; RG-14 (colonne « Calcul »), RG-37 (ligne supprimée pendant une exclusion) et RG-90 (flux des seules opérations non exclues) modifiées.
- `01-import-operations` : RG-99 ajoutée (avertissement sur les exclusions à la suppression d'un import) ; RG-45 modifiée (cet avertissement dans la boîte de dialogue).

## Impact

- **Données enregistrées : schéma modifié.** Chaque opération porte désormais l'information « exclue du calcul » ; migration Doctrine qui ajoute cette information à toutes les opérations existantes, à « non exclue » : aucun chiffre ne change à la mise en production. Migration réversible (le retour arrière perd les exclusions saisies).
- Aucune donnée existante altérée ni supprimée ; la suppression d'un import supprime, avec ses opérations, leurs exclusions (déjà le cas des ratios de division).
- Aucune dépendance externe, aucun coût.
- Calculs : tous les chiffres de la ligne et du portefeuille dépendent désormais des exclusions (liste des lignes, chiffres clés, tri par défaut, actualisation des cours, qui ne porte que sur les lignes détenues).
- Écrans : panneau d'une ligne (et sa page de secours), liste des lignes, boîte de dialogue de suppression d'un import. Deux nouvelles actions d'écriture (exclure, réintégrer), protégées comme les autres formulaires contre une page expirée.
- Tests navigateur (`composer test:navigateur`) concernés : action depuis le panneau, qui reste ouvert.

## Cas limites

### Exclure et réintégrer

- RG-93 — Bouton « Exclure » sur chaque type : achat, vente, transfert entrant, dividende, division d'actions avec ou sans ratio.
- RG-93 — Aucune demande de confirmation, aucune boîte de dialogue : l'exclusion est immédiate.
- RG-93 — Après le clic : le panneau à jour reste ouvert, le message « Opération exclue du calcul. » est en haut et annoncé par les lecteurs d'écran ; la sélection clavier est sur le bouton « Réintégrer » de la même opération.
- RG-93 — La liste derrière le panneau garde son tri, sa recherche et sa position ; à la fermeture du panneau, elle affiche ses chiffres à jour, sans le message (comme après un ratio, RG-80).
- RG-93 — Deux clics rapides, ou exclusion d'une opération déjà exclue depuis un autre onglet : l'opération reste exclue, même message, aucune erreur.
- RG-93 — Page expirée : rien n'est modifié, le panneau affiche « La page a expiré : rechargez-la puis recommencez. ».
- RG-93 — Application injoignable après le clic : le panneau reste ouvert et affiche « L'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer. » ; erreur interne : « L'application a rencontré une erreur. Rechargez la page pour vérifier le résultat avant de recommencer. ».
- RG-93 — Depuis la page de secours (RG-82) : même effet, la page est rechargée avec le message.
- RG-93 — Nom accessible du bouton : « Exclure » suivi de l'opération et de sa date (ex. « Exclure : Achat du 05/01/2021 ») ; idem « Réintégrer ».
- RG-93 — Réimport du même fichier sans suppression : l'opération est ignorée comme déjà importée (RG-04) et reste exclue.
- RG-93 — Suppression de l'import puis réimport : l'opération revient incluse (décision du donneur d'ordre).
- RG-93 — Suppression d'un autre import : les exclusions des opérations restantes sont conservées.
- RG-94 — Réintégration : le panneau à jour reste ouvert avec « Opération réintégrée dans le calcul. » ; la sélection clavier est sur le bouton « Exclure » de la même opération.
- RG-94 — Réintégration d'une opération déjà réintégrée depuis un autre onglet : elle reste incluse, même message.
- RG-94 — Page expirée, application injoignable, erreur interne : comme RG-93.
- RG-94 — Exclure puis réintégrer : tous les chiffres de la ligne et du portefeuille reviennent exactement à leur valeur d'avant.
- RG-98 — Exclusion ou réintégration d'une opération supprimée avec son import, ligne conservée : panneau de la ligne avec « Cette opération n'existe plus. Rien n'a été modifié. ».
- RG-98 — Identifiant d'une opération d'une autre ligne : rien n'est modifié, page introuvable (comme une division d'une autre ligne).
- RG-37 — Exclusion ou réintégration sur une ligne supprimée avec son import : liste des lignes, sans panneau, avec « Cette ligne n'existe plus. Consultez la liste des lignes. ».

### Effet sur les calculs (RG-95)

- RG-95 — Achat ou transfert entrant exclu : absent des flux retenus, du total investi, du capital max engagé ; sa quantité n'est plus détenue.
- RG-95 — Vente exclue : absente des flux retenus et du total perçu ; sa quantité reste détenue. Une ligne soldée peut redevenir « Détenue ».
- RG-95 — Ligne redevenue détenue sans aucun cours connu : valeur actuelle, gain, performance et rendement total à « — » ; chiffres clés « Valeur actuelle », « Gain total » et « Performance annualisée » du portefeuille à « — » ; elle est prise en compte par la prochaine actualisation des cours (RG-16).
- RG-95 — Ligne redevenue détenue avec un ancien cours : valorisée à ce cours, mention « Cours du <date> » dans la liste si ce cours est antérieur à la date des derniers cours (RG-64).
- RG-95 — Ligne devenue soldée par l'exclusion de ses achats : statut « Soldée », valeur actuelle vide, plus de chiffre clé « Dernier cours », plus actualisée par « Actualiser les cours ».
- RG-95 — Achat exclu mais vente conservée : quantité négative affichée à sa valeur, statut « Soldée » (RG-10, RG-28).
- RG-95 — Dividende exclu : absent des flux retenus, du total perçu, du gain et de la performance ; sans effet sur la quantité, les périodes et le capital max engagé.
- RG-95 — Division d'actions exclue avec ratio : la quantité détenue n'est plus multipliée par ce ratio ; la valeur actuelle et les périodes changent en conséquence.
- RG-95 — Division d'actions exclue sans ratio : plus de « (division à renseigner) », et elle ne met plus à « — » la valeur actuelle, le gain, la performance, le capital max engagé, les périodes de la ligne ni les chiffres clés du portefeuille.
- RG-95 — Ratio saisi ou modifié sur une division exclue : enregistré (RG-24), sans effet tant qu'elle reste exclue ; pris en compte à sa réintégration.
- RG-95 — Date de la valeur actuelle : la plus tardive entre la date du cours et le dernier flux retenu (RG-11), les opérations exclues ne comptent pas.
- RG-95 — Mention « moins d'un an » (RG-19) : calculée sur les seuls flux retenus.
- RG-95 — Périodes de détention : recalculées sans les opérations exclues ; une vente totale exclue ne termine plus la période.
- RG-95 — Toutes les opérations d'une ligne exclues : la ligne reste dans la liste, « Soldée », quantité 0, « Total investi » et « Total perçu » à 0,00 €, valeur actuelle vide, gain « 0,00 € », performance et rendement total « — », capital max engagé « 0,00 € », « Aucune période de détention. », flux retenus remplacés par « Aucun flux retenu pour le calcul. ».
- RG-95 — Ligne dont toutes les opérations sont exclues : jamais supprimée de ce fait (RG-33 ne joue qu'à la suppression d'un import).
- RG-95 — Toutes les opérations de toutes les lignes exclues : chiffres clés « Total investi », « Total perçu », « Valeur actuelle » et « Gain total » à 0,00 €, « Performance annualisée » à « — » ; le message « Aucune ligne… » n'est pas affiché.
- RG-95 — Nom et symbole de la ligne (RG-05, RG-36, RG-40) : inchangés par une exclusion.
- RG-95 — Ordre par défaut et tri par colonne : selon les chiffres recalculés (une ligne peut changer de groupe détenue / soldée).
- RG-95 — Chiffres clés du panneau identiques à ceux de la ligne dans la liste, exclusions comprises.

### Affichage

- RG-96 — Opération exclue : à sa place habituelle (date, ordre du fichier), avec ses date, libellé, quantité, cours et montant inchangés ; montant sans couleur, signe conservé.
- RG-96 — Division exclue : ses boutons « Saisir le ratio » ou « Modifier le ratio » restent disponibles.
- RG-96 — Pas d'opacité réduite : le contraste de 4,5 pour 1 (RG-68) s'applique à la ligne exclue.
- RG-14 — Colonne « Calcul » en dernière position ; sur écran étroit, elle défile avec le tableau (RG-67).
- RG-90 — Opération exclue : absente des flux retenus, quel que soit son type.
- RG-90 — Ligne détenue : la ligne « Valeur actuelle » reste la dernière, calculée sur la quantité sans les opérations exclues.
- RG-100 — Aucun flux et ligne soldée : « Aucun flux retenu pour le calcul. » à la place du tableau ; cela vaut aussi pour une ligne qui n'a que des divisions d'actions.
- RG-97 — 1 opération exclue : « 1 opération exclue » ; 2 ou plus : « <n> opérations exclues » ; aucune : rien.
- RG-97 — Les divisions et dividendes exclus comptent dans ce nombre.
- RG-97 — La recherche (RG-73) ne porte pas sur cette mention.

### Suppression d'un import

- RG-99 — Import dont aucune opération n'est exclue : pas d'avertissement.
- RG-99 — Nombre <e> : opérations de cet import exclues, toutes lignes confondues.
- RG-99 — Avec l'avertissement de RG-34 : celui de RG-99 est affiché d'abord.
- RG-45 — Les deux avertissements s'affichent dans la boîte de dialogue « Supprimer un import ».

## Choix par défaut

- RG-93 — Exclusion immédiate, sans demande de confirmation : elle ne supprime rien et se défait d'un clic.
- RG-93 — Exclusion possible sur toutes les opérations, divisions d'actions comprises (« toutes les opérations » du besoin).
- RG-93 — Après exclusion ou réintégration, le panneau reste ouvert, à jour, le message en haut, la sélection clavier sur le bouton de la même opération.
- RG-14 — Boutons dans une nouvelle dernière colonne « Calcul », pour ne pas mêler « Exclure » au bouton du ratio d'une division.
- RG-96 — Opération exclue conservée dans les opérations importées, signalée par « Exclue du calcul » et un montant sans couleur, sans opacité réduite.
- RG-97 — Nombre d'opérations exclues affiché sous le nom de l'instrument dans la liste des lignes ; rien de plus dans les chiffres clés du portefeuille.
- RG-95 — Ligne dont toutes les opérations sont exclues conservée dans la liste, pour pouvoir les réintégrer.
- RG-100 — Flux retenus vides : texte « Aucun flux retenu pour le calcul. » plutôt qu'un tableau vide.
- RG-99 — Avertissement à la suppression d'un import ayant des opérations exclues.

## Questions ouvertes

Aucune.

## Décisions

- 05/12/2026 — Une opération exclue est retirée des flux retenus, qui font foi pour tous les calculs (donneur d'ordre, besoin).
- 05/12/2026 — Portée globale : l'exclusion vaut pour la ligne, la liste des lignes et les chiffres clés du portefeuille (donneur d'ordre, besoin).
- 05/12/2026 — Toutes les opérations sont excluables, dividendes compris (donneur d'ordre, besoin).
- 05/12/2026 — Pas de mémorisation après la suppression de l'opération : supprimée avec son import puis réimportée, elle revient incluse (donneur d'ordre, besoin).
- 05/12/2026 — Une opération exclue est ignorée partout, quantité détenue comprise, comme si elle n'avait pas été importée ; exclure une division d'actions annule son effet sur la quantité (donneur d'ordre, Q1).
- 05/12/2026 — Proposition validée, choix par défaut compris (donneur d'ordre).
