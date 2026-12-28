# Importer les événements en argent des exports « Opérations sur titres »

**Statut : VALIDÉE le 28/12/2026**

## Why

L'application ne connaît que deux événements de l'export « Opérations sur titres » : « Dividende en espèces » et « Division d'actions ». Tout autre événement fait refuser le fichier entier : des sommes réellement perçues manquent dans les totaux et la performance, et l'utilisateur ne peut pas importer ses exports tels quels.

## What Changes

- **Événements en argent** (RG-215) : réinvestissement de dividendes, dividende optionnel, contre-passation de dividende, remboursement de prime d'émission et remboursement de capital deviennent des flux de leur ligne, avec leur signe, comme un dividende.
- **Événements de titres** (RG-216) : fusion, regroupement, scission ou distribution de BSA, sa contre-passation, change et place boursière sont importés, conservés et visibles, sans effet sur les quantités. Leur part en argent éventuelle est un flux (RG-217).
- **Signalement** (RG-219, RG-220) : une ligne qui a un événement de titres le dit dans la liste et dans son panneau, car sa quantité peut être inexacte.
- **Affichage** (RG-221, RG-222) : historique, flux retenus, détail d'un import et frises nomment chaque événement ; les légendes des frises sont élargies.
- **Nom des lignes** (RG-218) : un nom annoté par le courtier (« *Delisted … ») ne remplace plus le vrai nom.

Hors périmètre :

- l'effet des événements de titres sur les quantités : second besoin ;
- la reconnaissance d'un transfert sortant : reportée par le donneur d'ordre ;
- un événement absent des listes de RG-01 : il fait toujours refuser le fichier (RG-03, RG-21), pour ne jamais perdre une somme en silence ;
- le montant éventuel d'une « Division d'actions », toujours ignoré (RG-06).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : ajout de RG-215 à RG-218 ; modification de RG-01, RG-05, RG-06 et RG-21.
- `02-performance-lignes` : ajout de RG-219 à RG-222 ; modification de RG-23, RG-25, RG-84, RG-90, RG-167, RG-168, RG-169, RG-176, RG-198, RG-199 et RG-212.

## Cas limites

Lecture du fichier :

- RG-215, RG-216 — nom d'événement avec espaces au début ou à la fin (insécables compris), apostrophe droite ou courbe : reconnu.
- RG-21 — nom d'événement dans une autre casse, ou inconnu (« Coupon ») : fichier refusé, « événement « <valeur> » inconnu ».
- RG-21 — événement en argent au montant vide ou « - » : refusé, « montant en euros manquant ».
- RG-06 — événement en argent au montant 0 : importé, flux de 0,00 €, comme un dividende aujourd'hui.
- RG-217 — événement de titres au montant 0, vide ou « - » : importé sans montant.
- RG-21 — événement de titres au montant illisible (« abc ») : refusé, « montant en euros manquant ».
- RG-21, RG-06, RG-07 — « Division d'actions » ou « Transfert entrant » au montant en euros absent ou illisible : importé, ce montant n'est pas lu.
- RG-06 — montant 23,699999999999999 : 23,70 €.
- RG-217 — montant d'un événement de titres arrondi à 0,00 € : sans montant.
- RG-215 — brut vide et montant net renseigné (taxe rendue) : importé au montant net ; seule la colonne du montant net est lue.
- RG-217 — « Fusion », « Regroupement d'actions », « Change » ou « Place boursière » au montant non nul : flux, comme pour une scission.
- RG-06, RG-215, RG-217 — mêmes résultats avec la colonne « Montant comptabilisé (EUR) ».

Opérations déjà importées :

- RG-04 — deux événements de même date, même ISIN et même montant mais de noms différents : deux opérations distinctes.
- RG-04 — même événement, même date, même ISIN, montants différents : deux opérations distinctes, y compris montants opposés.
- RG-04 — événements de titres sans montant, l'un à 0, l'autre à « - » : identiques.
- RG-04 — « Dividende en espèces » importé avant ce changement : toujours reconnu et ignoré.
- RG-04 — événement importé auparavant sous un autre nom, dans un fichier retouché à la main : non reconnu, importé de nouveau.
- RG-04, RG-95 — événement exclu puis réimporté : ignoré, il reste exclu.
- RG-134 — événement déjà présent : listé dans « Opérations ignorées » sous son libellé, montant vide s'il n'en a pas.

Lignes :

- RG-05 — événement d'un ISIN sans autre opération : la ligne est créée, « Soldée », quantité 0.
- RG-23, RG-13, RG-85 — ligne n'ayant que des sommes perçues : gain égal au total perçu, rendement total et performance « — » ; ses flux comptent dans les chiffres clés du portefeuille.
- RG-100, RG-174 — ligne n'ayant qu'un événement de titres sans montant : « Aucun flux retenu pour le calcul. » et pas de frise.
- RG-198 — cette même ligne n'a aucun point sur la frise du portefeuille.
- RG-195 — somme perçue après la vente totale : compte dans les totaux et la performance, dans aucune courbe.
- RG-23 — total perçu négatif (contre-passation seule) : affiché avec son signe.
- RG-84 — un remboursement de capital ne diminue pas le capital max engagé.
- RG-101 — montant négatif d'un événement : achète des parts de CW8, comme tout flux négatif.
- RG-169 — montant négatif d'un événement : augmente l'argent net engagé.
- RG-33 — import supprimé : une ligne créée par un seul événement disparaît avec lui.
- RG-218 — ligne créée avec un nom annoté : elle garde ce nom jusqu'à une opération au nom sans « * », même plus ancienne ou ignorée (RG-04) ; cette opération remplace aussi le symbole si elle en a un, sinon le symbole est conservé.
- RG-218 — ligne « Alpha » sans symbole, opération « *Delisted Alpha » avec un symbole : la ligne reste sans symbole, son cours est cherché par son code ISIN.
- RG-218 — deux noms annotés : le plus récent l'emporte (RG-05).
- RG-218 — remplacement attendu après une suppression (RG-36), ligne au nom sans « * », import ne contenant que des noms annotés : nom et symbole restent en place, le remplacement reste attendu.
- RG-218 — même situation, ligne au nom déjà annoté : le nom annoté le plus récent de l'import remplace l'ancien (RG-36), son symbole suit RG-39, et le remplacement n'est plus attendu ; un nom sans « * » le remplacera toujours, quelle que soit sa date.

Signalement et affichage :

- RG-219, RG-220 — scission avec part en argent : signalée aussi, son effet sur les titres restant inconnu.
- RG-219, RG-220 — ligne soldée : signalée de la même façon.
- RG-219 — ligne avec une opération exclue et un événement de titres : « FR0000120073 · 1 opération exclue · 1 événement de titres non pris en compte ».
- RG-219, RG-220 — événement réintégré : les mentions reviennent.
- RG-167 — scission avec montant : petit point vert ; sans montant : point gris.
- RG-168, RG-222 — événement sans montant : libellé seul, sans « : ».
- RG-176, RG-212 — ligne ou portefeuille n'ayant ni division ni événement de titres sans montant : pas d'entrée « Division ou autre événement de titres ».
- RG-189, RG-213 — regroupement en attente que la source des cours publie comme une division : le message existant « […] absente de vos opérations […] » s'affiche.

## Choix par défaut

- RG-05 — un événement sur un titre sans autre opération crée sa ligne, pour que le second besoin la retrouve.
- RG-23 — un total perçu négatif s'affiche avec son signe, sans couleur.
- RG-90 — à la même date, les événements viennent après les achats, transferts et ventes, comme les dividendes, dans l'ordre du fichier.
- RG-167 — un montant négatif a le même petit point vert qu'un dividende.
- RG-215 — chaque ligne du fichier reste une opération distincte : un remboursement et sa taxe ne sont pas fusionnés.
- RG-218 — un nom commençant par « * » n'est retenu que faute de mieux, et son symbole avec lui : il ne complète pas une ligne au nom sans « * », car il peut désigner un titre remplacé ou une place fictive.
- RG-219 — toute la famille est signalée, place boursière comprise ; exclure l'événement retire la mention sans changer les chiffres s'il n'a pas de montant.
- RG-219, RG-220 — signalement dans la liste et le panneau seulement, ni sur les chiffres clés du portefeuille, ni sur la page « Portefeuille actuel ».

## Questions ouvertes

Aucune.

## Impact

- **Données** : aucune reprise des données existantes ; les dividendes et divisions déjà importés sont inchangés. Aucun changement de schéma n'est nécessaire a priori (à confirmer par le développeur). Les fichiers refusés jusqu'ici sont à importer.
- **Chiffres** : totaux, gains, performances et comparaison au CW8 changent dès l'import des nouveaux événements, pas avant.
- **Dépendances** : aucune.
- **Code** : lecture et reconnaissance des opérations sur titres, nom des lignes, calculs et affichage des opérations, frises et légendes.

## Décisions

- 28/12/2026 — les événements en argent sont importés ; les événements de titres ne bloquent plus l'import, leur effet sur les quantités relève d'un second besoin (donneur d'ordre)
- 28/12/2026 — la reconnaissance d'un transfert sortant est reportée (donneur d'ordre)
- 28/12/2026 — RG-219, RG-220 : les chiffres d'une ligne qui a un événement de titres restent affichés, avec une mention dans la liste et un avertissement dans le panneau, sans mention sur les chiffres clés du portefeuille ; exclure l'événement retire la mention (donneur d'ordre)
- 28/12/2026 — RG-23 : les remboursements de capital et de prime d'émission sont ajoutés au « Total perçu », comme un dividende (donneur d'ordre)
- 28/12/2026 — RG-216 : les événements de titres sont conservés et visibles dans l'historique de la ligne ; le second besoin pourra s'en servir sans réimport (donneur d'ordre)
- 28/12/2026 — RG-217 : le montant éventuel d'une fusion, d'un regroupement, d'un change ou d'une place boursière est ajouté au « Total perçu », comme pour une scission (donneur d'ordre)
- 28/12/2026 — proposition validée, choix par défaut compris (donneur d'ordre)
- 28/12/2026 — RG-21 : le refus pour montant illisible ne vise ni la « Division d'actions » ni le « Transfert entrant » ; RG-220 : la « Fusion » du scénario est sans montant ; précisions de texte, sans changement de règle (analyste)
- 28/12/2026 — RG-218 : le symbole d'une opération annotée ne complète pas une ligne au nom sans « * » ; une opération au nom sans « * » remplace aussi le symbole si elle en a un ; entre deux noms annotés, les règles habituelles s'appliquent, remplacement après suppression compris (analyste)
