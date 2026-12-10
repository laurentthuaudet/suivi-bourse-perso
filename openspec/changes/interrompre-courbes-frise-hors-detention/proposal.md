# Interrompre les courbes de la frise hors des périodes de détention

**Statut : VALIDÉE le 10/12/2026**

## Why

Sur la frise des opérations d'une ligne (RG-166 à RG-177), les trois courbes continuent hors des périodes de détention : la valeur de la ligne vaut zéro entre deux périodes et après une vente totale (RG-177), l'argent net engagé et le placement CW8 continuent jusqu'à la fin de l'axe, souvent sous zéro après une vente avec plus-value (RG-169, RG-170). Le donneur d'ordre le relève le 10/12/2026 : « Quand on a deux périodes le trait est une ligne droite entre les deux points. N'y a t-il pas moyen de supprimer ? Et sinon pour les positions soldées, je pense que ce serait mieux de ne pas finir à zéro sur la frise mais à la valeur des lignes avant la vente ». Il précise : « L'infobulle n'existe plus quand il n'y a pas détention et les deux autres courbes doivent respecter les même règles ».

## What Changes

- Les trois courbes (« Argent net engagé », « Valeur de la ligne », « CW8 à flux identiques ») ne sont tracées que pendant les périodes de détention, chaque période séparément : plus de trait entre deux périodes, ni après une vente totale (RG-191).
- Le jour d'une vente totale, chaque courbe finit sur sa valeur avant les ventes de ce jour : valeur des actions détenues au cours de clôture de ce jour, argent net engagé et placement CW8 avant le flux de la vente ; plus de chute à zéro ni sous zéro (RG-192).
- Chaque période repart de zéro : l'argent net engagé et un placement CW8 neuf n'y reçoivent que les flux retenus de la période. Au rachat de 1 250 €, l'argent net engagé repart de 1 250 € et le CW8 d'un placement de 1 250 € (RG-195, RG-169, RG-170). Un flux hors détention (dividende perçu après une vente totale) n'entre dans aucune courbe.
- L'infobulle des courbes n'apparaît que sur un jour d'une période de détention (RG-173) ; celle du point « Valeur actuelle » donne la valeur de la courbe CW8 (RG-172). Les points des opérations, même hors détention, gardent leur infobulle (RG-168 inchangée).
- Courbe CW8 non tracée seulement si un flux pris en compte par la courbe n'a pas de cours du CW8 (RG-171).
- Cas dégradés : périodes non calculables faute de ratio, l'argent net engagé et le CW8 restent tracés comme aujourd'hui, sans interruption ni remise à zéro (RG-193) ; aucune période (achats tous exclus), aucune courbe, avec un message (RG-194).
- **Seuls les tracés de la frise changent.** Les chiffres clés de la ligne et du portefeuille (RG-83 à RG-85, RG-101 à RG-105), l'axe et les bandes (RG-166), les points (RG-167) et la légende (RG-176) sont inchangés. Pour une ligne à plusieurs périodes, le bout de la courbe CW8 ne correspond donc plus au chiffre clé « CW8 à flux identiques », calculé sur tous les flux (décidé par le donneur d'ordre : « seulement les courbes de la frise, pas les chiffres clés »).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` :
  - modification de RG-169 (argent net engagé : par période, chaque période partant de zéro ; scénario « Vente avec plus-value » réécrit : fin à 1 000,00 € le jour de la vente au lieu de -500,00 € ensuite) ;
  - modification de RG-170 (placement CW8 : un placement par période) ;
  - modification de RG-171 (placement CW8 non tracé : seuls les flux pris en compte par la courbe) ;
  - modification de RG-172 (infobulle de la valeur actuelle : valeur de la courbe CW8) ;
  - modification de RG-173 (infobulle des courbes : seulement pendant une période de détention, scénario « Survol entre deux périodes » ajouté) ;
  - modification de RG-177 (valeur de la ligne : plus de zéro hors détention, scénario « Vente totale puis rachat » réécrit) ;
  - ajout de RG-191 (courbes tracées sur les seules périodes de détention), RG-192 (fin d'une période close par une vente totale), RG-193 (courbes sans périodes de détention calculables), RG-194 (frise sans période de détention), RG-195 (chaque période repart de zéro).

## Impact

- **Schéma** : aucun changement, aucune migration.
- **Données** : rien n'est stocké ni modifié ; aucune nouvelle demande aux sources de cours.
- **Calculs** : chiffres clés de la ligne et du portefeuille inchangés ; seules changent les données de dessin de la frise (découpage par période, remise à zéro par période, valeur de fin de période).
- **Code** : calcul des données de la frise (escalier, courbe CW8 par période, valeur de la ligne, point « Valeur actuelle »), fonction d'infobulle des courbes et dessin par tronçons dans le contrôleur de la frise ; tests fonctionnels du panneau, tests unitaires de la frise, tests navigateur ciblés de la frise.
- **Avis du lead tech** : non nécessaire (ni schéma, ni intégration, ni volume supplémentaire : un placement CW8 par période au lieu d'un seul, sur les mêmes jours).

## Cas limites

- RG-191 — vente totale le 01/03/2024 puis rachat le 01/06/2026 : trois courbes tracées du début de la première période au 01/03/2024, puis à partir du 01/06/2026 ; rien entre les deux.
- RG-191 — rachat le lendemain de la vente totale : deux tronçons distincts, sans trait entre le jour de la vente et celui du rachat.
- RG-191 — vente totale et rachat le même jour : une seule période (RG-87), courbes continues, sans remise à zéro, valeurs de fin de jour.
- RG-191 — trois périodes : trois tronçons par courbe, chacun partant de zéro.
- RG-191 — ligne soldée avec un dividende perçu après la vente totale : axe jusqu'au dividende (RG-166), point du dividende avec son infobulle, aucune courbe après la vente totale.
- RG-191 — axe étendu à 30 jours vers le passé (RG-166) : aucune courbe avant le premier jour de détention.
- RG-191 — ligne détenue : la période en cours garde ses fins actuelles (argent net engagé jusqu'à aujourd'hui, valeur de la ligne et placement CW8 jusqu'à la date de la valeur actuelle).
- RG-191 — ligne détenue sans valeur actuelle : la période en cours finit comme aujourd'hui (RG-170, RG-177).
- RG-191 — période d'un seul jour (achat et vente totale le même jour) : chaque courbe réduite à un point visible de sa couleur, à la valeur de RG-192.
- RG-191 — vente partielle pendant une période : courbes inchangées, valeurs de fin de jour, après la vente.
- RG-191 — opération exclue (RG-95) : les périodes sont celles calculées sans elle ; un achat exclu peut supprimer, raccourcir ou fusionner des tronçons.
- RG-191 — exclusion ou réintégration depuis le panneau : la frise du panneau à jour reflète les nouvelles périodes.
- RG-191 — valeur de la ligne non tracée (RG-178, RG-179, RG-188) : messages inchangés ; les deux autres courbes sont tracées par période.
- RG-191 — chiffres clés « Performance annualisée », « CW8 à flux identiques » et son écart, « Capital max engagé », « Rendement total » de la ligne et chiffres clés du portefeuille : valeurs inchangées.
- RG-195 — achat de -1 000,00 €, vente totale de 1 500,00 €, rachat de -1 250,00 € : argent net engagé à 1 000,00 € jusqu'au jour de la vente compris, puis 1 250,00 € au rachat ; placement CW8 neuf de 1 250,00 € au rachat.
- RG-195 — dividende perçu entre deux périodes : point affiché, ignoré par l'argent net engagé et le placement CW8 de la période suivante.
- RG-195 — flux retenu antérieur au premier jour de détention (dividende avant le premier achat retenu) : ignoré par les courbes.
- RG-195 — dividende perçu le jour du rachat : compté dans la nouvelle période.
- RG-195 — ligne à une seule période : courbes identiques à aujourd'hui pendant la période ; pour une ligne détenue, le bout de la courbe CW8 vaut le placement du chiffre clé.
- RG-195 — ligne à plusieurs périodes : le bout de la courbe CW8 diffère de la valeur du placement du chiffre clé « CW8 à flux identiques » (RG-102), calculé sur tous les flux.
- RG-169 — période avec des dividendes supérieurs à l'argent engagé, ou vente partielle avec plus-value : l'escalier peut passer sous zéro pendant une période.
- RG-170 — placement d'une période avec vente partielle très rentable : parts négatives, courbe sous zéro pendant la période.
- RG-170 — ligne soldée : la courbe finit au jour de la dernière vente totale, plus au dernier flux retenu ; le chiffre clé reste valorisé au dernier flux (RG-102).
- RG-171 — flux sans cours du CW8 hors de toute période (dividende après la vente totale) : courbe CW8 tracée, sans message.
- RG-171 — flux sans cours du CW8 dans la première période seulement : courbe CW8 non tracée sur aucune période (tout ou rien), message avec la date de ce flux.
- RG-171 — chiffre clé de la ligne « — » suivi de « Cours du CW8 inconnu au … » pour un flux hors période alors que la courbe est tracée : différence acceptée, la courbe n'utilisant pas ce flux.
- RG-171 — périodes non calculables (RG-193) : tous les flux retenus sont pris en compte, comme aujourd'hui.
- RG-172 — ligne détenue à deux périodes : l'infobulle du point « Valeur actuelle » affiche la valeur de la courbe CW8 de la période en cours, pas celle du chiffre clé.
- RG-172 — courbe CW8 non tracée : pas de ligne « CW8 à flux identiques » dans l'infobulle (inchangé).
- RG-192 — achat de 10 actions pour -1 000,00 € (CW8 à 100,00 €), vente totale de 1 500,00 € un jour où l'action clôture à 151,00 € et le CW8 à 110,00 € : fins à 1 510,00 € (valeur de la ligne), 1 000,00 € (argent net engagé), 1 100,00 € (CW8).
- RG-192 — jour de la vente totale non coté (samedi) : cours de l'action et du CW8 du dernier jour coté avant.
- RG-192 — achat et vente totale le même jour : quantité après l'achat ; argent net engagé et CW8 comptent l'achat, pas la vente.
- RG-192 — dividende perçu le jour de la vente totale : compté dans l'argent net engagé et le placement CW8 de fin de période.
- RG-192 — plusieurs ventes le jour qui clôt la période : toutes écartées.
- RG-192 — vente totale supérieure à la quantité détenue (achat exclu, quantité négative ensuite) : quantité avant les ventes du jour, positive.
- RG-192 — division d'actions le jour de la vente totale : quantité multipliée par le ratio avant les ventes (RG-09) ; recalage de RG-187 appliqué si ce jour est dans un intervalle de recalage.
- RG-192 — action cotée hors euro : valeur de fin convertie au taux de change du jour du cours retenu (RG-184).
- RG-173 — survol du jour de la vente totale : infobulle avec les valeurs de fin de RG-192.
- RG-173 — survol du lendemain d'une vente totale, entre deux périodes, ou après la dernière vente d'une ligne soldée : aucune infobulle.
- RG-173 — survol de la rangée des points d'opérations, hors d'un point, entre deux périodes : aucune infobulle.
- RG-173 — survol d'un point d'opération hors détention : infobulle de RG-168, inchangée.
- RG-173 — ligne détenue, entre la date de la valeur actuelle et aujourd'hui : seule « Argent net engagé » (inchangé).
- RG-193 — division sans ratio (RG-89) : argent net engagé du premier flux retenu à la fin de l'axe et placement CW8 jusqu'à sa date de fin, un seul placement recevant tous les flux retenus, sans interruption ni remise à zéro, comme aujourd'hui ; pas de valeur de la ligne (RG-179) ; infobulle du premier flux à la fin de l'axe.
- RG-193 — division sans ratio exclue : périodes calculables, RG-191 et RG-195 s'appliquent.
- RG-194 — achats et transferts entrants tous exclus, dividendes retenus : axe et points seuls, message de RG-194, ni « Période de détention », ni « Argent net engagé », ni « CW8 à flux identiques » dans la légende.
- RG-194 — aucune période : ni message de RG-171, ni de RG-178, RG-188 ou RG-189 ; aucune infobulle des courbes.
- RG-194 — aucun flux retenu : message de RG-174 seul, pas celui de RG-194.
- RG-176 — ligne avec périodes : légende inchangée.

## Choix par défaut

- RG-191 — rachat le lendemain d'une vente totale : deux tronçons distincts, même sans jour d'écart visible.
- RG-191 — période d'un seul jour : chaque courbe réduite à un point de sa couleur, pour rester visible.
- RG-191 — points d'opérations hors détention conservés, avec leur infobulle ; axe et bandes inchangés.
- RG-192 — fin de période : seules les ventes du jour sont écartées ; achats, transferts entrants, dividendes et divisions du jour comptent.
- RG-192 — jour non coté : cours du dernier jour coté avant, comme le reste des courbes.
- RG-195 — un flux hors de toute période (dividende après une vente totale ou avant le premier achat) n'entre dans aucune courbe.
- RG-171 — courbe CW8 tout ou rien : un flux d'une période sans cours du CW8 retire la courbe de toutes les périodes ; un flux hors période est sans effet.
- RG-172 — infobulle du point « Valeur actuelle » : valeur de la courbe CW8 à cette date, pour rester lisible face à la courbe.
- RG-173 — aucune infobulle hors période, y compris sur la rangée des points hors d'un point.
- RG-193 — périodes non calculables : argent net engagé et placement CW8 tracés comme aujourd'hui, sans interruption ni remise à zéro, plutôt que retirés.
- RG-194 — aucune période : aucune courbe, un message, et aucun autre message de courbe.

## Questions ouvertes

Aucune.

## Décisions

- 10/12/2026 — les trois courbes sont interrompues hors des périodes de détention ; une période close par une vente totale finit sur la valeur avant la vente, pour les trois courbes ; l'infobulle des courbes n'existe pas hors détention (donneur d'ordre, besoin et précision du 10/12/2026).
- 10/12/2026 — question 1, option B : « Premier question, on repart de 1250 €. Soldé totalement une position remets tout à 0. » Au rachat, l'argent net engagé et le placement CW8 repartent de zéro ; le bout de la courbe CW8 peut ne plus correspondre au chiffre clé (donneur d'ordre, round 1, RG-195, RG-169, RG-170).
- 10/12/2026 — portée de « remets tout à 0 » : « seulement les courbes de la frise, pas les chiffres clés ». Les chiffres clés (RG-83 à RG-85, RG-101 à RG-105) restent calculés sur tous les flux (donneur d'ordre, complément au round 1).
- 10/12/2026 — question 2, option A : « Valeur de la ligne finit sur la valeur avant la vente comme les autres », soit les actions détenues avant la vente × cours de clôture du jour (donneur d'ordre, round 1, RG-192).
- 10/12/2026 — RG-171 limitée aux flux pris en compte par la courbe ; RG-172 affiche la valeur de la courbe CW8 (analyste, conséquences de niveau 2 de la question 1).
- 10/12/2026 — proposition validée, sans veto sur les choix par défaut (donneur d'ordre).
