# Besoin — tracer-valeur-ligne-frise

Exprimé le 09/12/2026 par le donneur d'ordre, mot pour mot :

> comme évolution de la frise, représenter par une ligne différente l'évolution du prix de l'investissement fait

Contexte, ajouté par le coordinateur et non tranché par le donneur d'ordre : la frise des opérations d'une ligne (RG-166 à RG-176, `afficher-frise-operations`, mergée le 09/12/2026) trace l'argent net engagé et la valeur quotidienne du même argent placé en CW8. La ligne elle-même n'y a qu'un point final, sa valeur actuelle, car seul son dernier cours est conservé (RG-16). Pendant l'exploration du 09/12/2026, la « piste C » (vraie courbe de la ligne) avait été remise à plus tard : elle demande un historique quotidien des cours de chaque ligne, donc plus de demandes à Yahoo.

## Réponses du donneur d'ordre

Round 1, le 09/12/2026 (questions de l'analyste, réponses choisies parmi les options proposées) :

- **Courbe** — « Que doit tracer exactement la nouvelle courbe de la frise ? » : « Valeur détenue (Recommandé) » (chaque jour, quantité détenue × cours du jour, en euros ; finit sur le point « Valeur actuelle », vaut zéro entre deux périodes de détention).
- **Historique** — « Comment récupérer auprès de Yahoo le cours quotidien de chaque ligne ? » : « À l'actualisation (Recommandé) » (conservé en base, complété à chaque « Actualiser les cours » par les seuls jours manquants, comme le CW8 : remontée, rechargement tous les 90 jours ou si écart > 20 %).
- **Soldées** — « Les lignes soldées doivent-elles aussi avoir leur courbe de valeur ? » : « Oui (Recommandé) » (historique demandé une fois, jusqu'à la dernière opération ; action inconnue de Yahoo → courbe absente, avec un message).
- **Devises** — « Pour une action cotée hors euro, quel taux de change utiliser ? » : « Taux du jour (Recommandé) » (taux de la BCE de chaque jour, une série historique par devise).

Round 2, le 09/12/2026 (question de l'analyste après le design du lead tech) :

- **Divisions** — « Si Yahoo et votre courtier ne datent pas une division le même jour, ou si Yahoo a corrigé ses cours sans publier la division, la courbe de la ligne est faussée autour de cette division. Que fait-on ? » : « Aligner et contrôler » (une division Yahoo à 7 jours près et de même ratio est recalée sur la date du courtier ; une division du courtier sans équivalent chez Yahoo retire la courbe, avec un message ; les divisions de Yahoo sont conservées ; règle et design à compléter).
