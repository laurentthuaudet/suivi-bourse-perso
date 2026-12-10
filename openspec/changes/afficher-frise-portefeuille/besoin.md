# Besoin — afficher-frise-portefeuille

Exprimé le 10/12/2026 par le donneur d'ordre, mot pour mot :

> maintenant faisons une frise globale du portefeuille dans la page des lignes qui reprend les mêmes règles

Contexte, ajouté par le coordinateur et non tranché par le donneur d'ordre :
- La frise d'une ligne (panneau de la ligne) est décrite par RG-166 à RG-177 et RG-187 à RG-195 (`afficher-frise-operations`, `tracer-valeur-ligne-frise`, `interrompre-courbes-frise-hors-detention`) : points d'opérations avec infobulles, argent net engagé en escalier, valeur de la ligne, placement CW8 à flux identiques, courbes tracées seulement pendant les périodes de détention et remises à zéro à chaque période, valeur actuelle au bout.
- `suivi.md` notait, le 09/12/2026, une « Frise de tout le portefeuille » remise à plus tard : même frise pour les flux de toutes les lignes, comparés au placement CW8 de RG-105 ; points ouverts alors : lisibilité avec des centaines d'opérations, emplacement sur la liste des lignes.

## Réponses du donneur d'ordre

Round 1, le 10/12/2026 (questions de l'analyste, réponses choisies parmi les options proposées) :

- **Remise à 0** — « Pour la frise du portefeuille, quand les courbes s'arrêtent-elles et repartent-elles de zéro ? » : « Portefeuille vide (Recommandé) » (courbes continues tant qu'au moins une ligne est détenue ; un seul placement CW8 reçoit tous les flux).
- **Sans valeur** — « Que fait la frise du portefeuille d'une ligne dont la valeur n'est pas tracée sur sa frise, ou dont un flux précède l'historique du CW8 ? » : « Ligne écartée (Recommandé) » (ses flux et sa valeur sortent des trois courbes, ses points restent, un message la nomme).
- **Périmètre** — « Quelles lignes la frise du portefeuille couvre-t-elle ? » : « Toutes (Recommandé) » (détenues et soldées, quelle que soit la recherche).
- **Points** — « Quels points d'opérations afficher ? » : « Tous, par jour (Recommandé) » (un point par jour et par type, infobulle listant les opérations du jour avec le nom de la ligne, 10 au plus).
