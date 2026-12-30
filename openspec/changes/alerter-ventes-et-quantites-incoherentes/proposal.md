# Alerter sur les ventes à 0 € et les quantités négatives passées

**Statut : VALIDÉE le 30/12/2026**

## Why

Deux incohérences faussent les chiffres sans que rien ne le signale :

- le courtier inscrit un transfert de titres comme une vente à 0,00 €. Entre deux comptes de l'utilisateur, l'autre fichier contient un achat à 0,00 € de même quantité, le même jour, et l'ensemble est neutre. Sans cet achat (transfert sortant, ou fichier oublié), l'application compte une vente pour rien, donc une perte fausse ;
- une ligne passée sous zéro puis rachetée n'est pas signalée, car seule la quantité d'aujourd'hui est contrôlée (RG-247). Il lui manque pourtant un achat : son gain, sa durée de détention et sa frise sont faux.

Les données actuelles n'ont aucun de ces deux cas : l'alerte sert aux prochains imports.

## What Changes

- **Deux motifs de plus** dans le message « lignes à corriger » de l'accueil (RG-246) : vente à 0,00 € sans achat équivalent (RG-270) et quantité négative à une date passée (RG-271). Aucun nouveau bloc à l'accueil ; accès aux lignes, dépliage et accessibilité inchangés (RG-245, RG-248, RG-250, RG-251).
- **Une explication dans le panneau** de la ligne pour la vente à 0,00 € (RG-272), car la solution dépend de la nature du transfert.

Ce que l'utilisateur peut faire, et comment l'alerte disparaît (elle est recalculée à chaque affichage) :

| Situation | Action | Effet |
|-----------|--------|-------|
| Transfert entre ses comptes, fichier oublié | Importer le fichier de l'autre compte | Alerte retirée, ensemble neutre |
| Transfert vers un autre courtier | Exclure la vente (RG-93) | Alerte retirée ; actions comptées comme encore détenues, au cours du jour |
| Ligne transférée qu'il ne veut plus suivre | Exclure toutes les opérations de la ligne | Alerte retirée ; la ligne ne compte plus dans aucun chiffre, gains passés compris |
| Quantité négative passée | Importer les opérations manquantes, ou exclure la vente en trop | Alerte retirée |

Limites :

- si l'utilisateur exclut la vente puis importe quand même l'achat à 0,00 € de l'autre compte, les actions sont comptées deux fois, sans alerte : il doit réintégrer la vente (RG-94) ;
- une vente réellement faite pour 0,00 € (titre sans valeur) reste signalée, car sa perte est vraie et l'exclure la fausserait.

Hors périmètre : valoriser un transfert sortant au cours du jour du transfert ; signaler un achat à 0,00 € sans vente équivalente.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : ajout de RG-270, RG-271 et RG-272 ; modification de RG-246 (deux motifs de plus dans l'ordre d'affichage).

## Cas limites

Vente à 0,00 € :

- RG-270 — achat à 0,00 € de même quantité le même jour, dans le même fichier ou un autre, quel que soit l'ordre d'import : pas de motif.
- RG-270 — achat à 0,00 € la veille ou le lendemain : motif.
- RG-270 — achat du même jour, de même quantité, d'un montant non nul (-0,01 € compris) : motif, l'ensemble n'est pas neutre.
- RG-270, RG-07 — transfert entrant du même jour au cours de 0 : équivalent, pas de motif ; à un cours non nul : motif.
- RG-270 — ventes à 0,00 € de 10 et 5 actions, achat à 0,00 € de 15 le même jour : pas de motif.
- RG-270 — vente à 0,00 € de 10 actions, achat à 0,00 € de 6 le même jour : motif.
- RG-270 — vente à 0,00 € de 6 actions, achat à 0,00 € de 10 le même jour : pas de motif.
- RG-270 — excédent vendu de 0,01 action : motif ; de 0,009999 : pas de motif.
- RG-270, RG-06 — vente de 0,004 €, arrondie à 0,00 € : traitée comme une vente à 0,00 € ; vente de 0,01 € : pas de motif.
- RG-270 — vente à 0,00 € et vente à un prix normal le même jour : seule la première est comparée aux achats à 0,00 €.
- RG-270 — plusieurs jours concernés : un seul motif, à la date du plus ancien ; une fois ce jour corrigé, la date suivante apparaît.
- RG-270 — ligne détenue ou soldée : signalée dans les deux cas.
- RG-270, RG-95 — vente exclue : pas de motif ; achat équivalent exclu mais pas la vente : motif ; les deux exclus : pas de motif.
- RG-270, RG-94 — vente réintégrée : le motif revient.
- RG-270, RG-32 — import contenant l'achat équivalent supprimé : le motif revient.
- RG-270, RG-228 — vente à 0,00 € d'un ancien titre et achat à 0,00 € du titre auquel il est rattaché, même jour et même quantité : pas de motif.
- RG-270 — achat équivalent sur une autre ligne, non rattachée : motif.
- RG-270, RG-255, RG-267 — actions reçues le même jour (scission, actions gratuites) : ne sont pas un achat équivalent, motif.
- RG-270, RG-246 — événement de titres en attente, division sans ratio ou nombre à vérifier : les motifs s'ajoutent.
- RG-270, RG-247 — vente à 0,00 € qui rend aussi la quantité négative : les deux motifs, la vente à 0,00 € d'abord.
- RG-272 — ligne sans motif de RG-270 : aucun texte ; plusieurs jours : date du plus ancien, comme dans le message.
- RG-272, RG-82 — page de secours du panneau : même texte.
- RG-272, RG-220, RG-231 — les autres mentions du panneau restent affichées, avant ce texte.

Quantité négative à une date passée :

- RG-271 — vente et achat le même jour, quantité nulle ou positive en fin de journée : pas de motif, quel que soit l'ordre dans le fichier.
- RG-271 — vente un jour, achat le lendemain : motif, même si la quantité finale est nulle (ligne soldée) ou positive. Remplace la décision du changement `alleger-accueil`, où ce cas n'avait pas de motif.
- RG-271, RG-247 — quantité encore négative aujourd'hui : seul « plus d'actions vendues que détenues », sans date.
- RG-271 — plusieurs passages sous zéro : date du premier ; une fois corrigé, la date du suivant apparaît.
- RG-271 — quantité de -0,01 en fin de journée : motif ; de -0,009999 : pas de motif.
- RG-271, RG-246 — événement de titres en attente, division sans ratio ou nombre à vérifier, même postérieur au passage sous zéro : pas de motif ; il apparaît une fois ce point réglé si la quantité passée est toujours négative.
- RG-271, RG-232 — événement marqué comme traité, quantité passée négative : motif.
- RG-271, RG-95 — achat exclu qui fait passer la quantité sous zéro à une date passée : motif ; vente en trop exclue : pas de motif.
- RG-271, RG-229 — ligne avec un ancien titre : la quantité contrôlée est la somme des deux titres.
- RG-271, RG-226, RG-227 — nouveau titre vendu avant la date du rattachement : pas de motif si l'ancien titre avait assez d'actions, puisque les quantités s'additionnent.
- RG-271, RG-255, RG-267 — actions reçues le jour de la vente : comptées avant elle, pas de motif ; reçues après : motif à la date de la vente.
- RG-271, RG-249 — division absente des opérations : les deux motifs s'ajoutent.

Message :

- RG-246, RG-245 — ligne qui a les deux nouveaux motifs : compte pour une, les deux motifs séparés par « ; ».
- RG-246, RG-67 — plusieurs motifs à 360 pixels de large : retour à la ligne, sans défilement horizontal.

## Choix par défaut

- RG-270 — « équivalent » signifie : même ligne, même jour, montant de 0,00 €, quantités comparées en total sur la journée.
- RG-270 — un transfert entrant à 0,00 € vaut un achat à 0,00 €.
- RG-270 — tolérance de 0,01 action, comme RG-247.
- RG-270 — un seul motif par ligne, à la date la plus ancienne.
- RG-270 — ce motif n'en masque aucun autre et aucun autre ne le masque.
- RG-271 — quantité contrôlée en fin de journée, date du premier jour négatif.
- RG-271 — masqué par les mêmes motifs que RG-247, qui peuvent en être la cause, et par RG-247 lui-même.
- RG-246 — la vente à 0,00 € vient avant « plus d'actions vendues que détenues », dont elle peut être la cause ; la quantité négative passée prend la place de RG-247.
- RG-272 — explication dans le panneau seulement ; aucune mention ajoutée dans le tableau des lignes.

## Questions ouvertes

Aucune.

## Impact

- **Données** : le **schéma ne change pas**, aucune migration, aucune donnée modifiée.
- **Chiffres** : aucun calcul ne change ; seules des alertes s'ajoutent.
- **Dépendances** : aucune.
- **Code touché** : le calcul des motifs (`src/Portefeuille/Liste/Intervention/LignesACorriger.php`), les données de la ligne qu'il reçoit et le panneau d'une ligne.
- **Tests à adapter** : dans `tests/Unit/Portefeuille/Liste/LignesACorrigerTest.php`, les deux cas « vente antérieure à l'achat » de RG-247, qui attendent aujourd'hui l'absence de motif.

## Décisions

- 30/12/2026 — le besoin « transfert sortant » devient une alerte, sans nouveau calcul (donneur d'ordre, besoin)
- 30/12/2026 — les alertes sont des motifs du message existant, sans nouveau bloc à l'accueil (analyste)
- 30/12/2026 — RG-270 : une vente à 0,00 € qu'aucun import ne corrigera se retire de l'alerte avec le bouton « Exclure » existant, sans nouveau bouton (donneur d'ordre)
- 30/12/2026 — proposition validée, choix par défaut compris (donneur d'ordre)
