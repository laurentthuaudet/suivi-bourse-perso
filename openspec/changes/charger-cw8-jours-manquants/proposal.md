# Charger seulement les jours manquants du CW8

**Statut : VALIDÉE le 08/12/2026**

## Why

Chaque actualisation des cours redemande aujourd'hui à Yahoo tout l'historique quotidien du CW8 depuis la plus ancienne opération (environ 4 500 jours depuis 2009) et le réécrit (RG-106). Ne demander que les jours manquants réduit les données échangées avec une source non officielle, accélère l'actualisation et la rend moins exposée à une coupure de Yahoo.

## What Changes

- Vers le présent, l'actualisation ne demande plus que les cours du dernier jour conservé, inclus (sa clôture a pu être lue en pleine séance), jusqu'au jour même (RG-106 modifiée).
- Vers le passé, elle ne remonte que si la plus ancienne opération importée, exclues comprises, est antérieure au plus ancien cours conservé (RG-158).
- Pour limiter la contrepartie (un cours ancien corrigé après coup par Yahoo ne serait plus remplacé), tout l'historique est rechargé automatiquement si le dernier rechargement complet date de plus de 90 jours (RG-159).
- Si le cours du dernier jour conservé, obtenu de nouveau, s'écarte de plus de 20 % de celui conservé (signe d'un historique réécrit par Yahoo), tout l'historique est rechargé dans la même actualisation (RG-160).
- L'avertissement « Cours indisponible pour le CW8 » ne porte plus que sur la récupération jusqu'au jour même ; l'échec de la seule remontée vers le passé est silencieux et retenté à l'actualisation suivante (RG-107 modifiée).
- Les calculs de comparaison au CW8 (RG-101 à RG-105, RG-108, RG-112) et leurs résultats ne changent pas.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `03-cours-en-ligne` : RG-106 (période récupérée vers le présent), RG-107 (portée de l'avertissement), ajout de RG-158 (remontée vers le passé), RG-159 (rechargement complet périodique) et RG-160 (rechargement sur rupture d'historique).

## Impact

- **Schéma** : une seule donnée nouvelle à conserver, la date du dernier rechargement complet réussi de l'historique du CW8 (RG-159, RG-160) ; migration réversible. Rien d'autre ne change dans la conservation des cours du CW8 (un cours par jour).
- **Données** : aucune perte ni réécriture à la mise en service. Aucun rechargement complet n'ayant encore été daté, la première actualisation qui suit recharge tout l'historique, comme aujourd'hui. Ensuite, un cours ancien corrigé par Yahoo, ou un jour manquant au milieu de l'historique conservé, reste tel quel jusqu'au rechargement complet suivant (au plus 90 jours) ; un historique réécrit en bloc (écart de plus de 20 %) est rechargé aussitôt (RG-160).
- **Dépendance** : même source (Yahoo Finance, CW8.PA) ; deux demandes au plus par actualisation (passé, présent) au lieu d'une, chacune bien plus courte. Aucune nouvelle dépendance.
- **Performance** : une actualisation courante demande quelques jours au lieu de ~4 500 ; une fois tous les 90 jours, ou sur rupture d'historique, elle redemande l'historique complet, avec la durée actuelle.
- **Code** : actualisation des cours et source de l'historique du CW8 ; aucune page ni message nouveau.

## Cas limites

- RG-106 — dernier cours conservé daté du jour même : seul ce jour est demandé, et son cours est remplacé.
- RG-106 — dernier cours conservé un vendredi, actualisation le dimanche : seul le vendredi est obtenu et remplacé ; aucun message.
- RG-106 — la réponse ne contient pas le dernier jour conservé mais des jours suivants : les cours obtenus sont conservés, celui du dernier jour conservé reste inchangé, aucun message.
- RG-106 — la réponse ne contient aucun cours : l'actualisation du CW8 est indisponible (RG-107).
- RG-106 — aucun cours conservé : récupération depuis le dernier jour coté au plus tard le jour de la plus ancienne opération, comme aujourd'hui (scénario « Première actualisation »).
- RG-106 — aucune opération importée, cours du CW8 déjà conservés : rien n'est récupéré, les cours conservés restent.
- RG-106 — cours conservés antérieurs au dernier jour conservé : jamais redemandés ni modifiés hors remontée (RG-158) et rechargement complet (RG-159), même si Yahoo les a corrigés.
- RG-106 — jour manquant au milieu de l'historique conservé : non comblé hors rechargement complet (RG-159).
- RG-158 — plus ancienne opération le jour même du plus ancien cours conservé : aucune remontée.
- RG-158 — plus ancienne opération un samedi, plus ancien cours conservé le lundi suivant : remontée ; le cours du vendredi précédent est conservé.
- RG-158 — la plus ancienne opération est exclue : elle compte pour la remontée.
- RG-158 — plus ancienne opération antérieure au début de la cotation du CW8 (transfert entrant du 05/01/2009, plus ancien cours conservé du 16/06/2009) : la remontée est redemandée à chaque actualisation, n'obtient rien, aucun message ; la comparaison affiche toujours « Cours du CW8 inconnu au 05/01/2009 » (RG-104).
- RG-158 — la réponse de la remontée contient aussi des jours déjà conservés : leurs cours sont remplacés par ceux obtenus.
- RG-158 — remontée en échec, présent obtenu : les cours du présent sont conservés, aucun message ; la remontée est retentée à l'actualisation suivante.
- RG-158 — remontée obtenue, présent en échec : les cours de la remontée sont conservés et le message de RG-107 est affiché.
- RG-158 — remontée due la même fois qu'un rechargement complet : le rechargement complet la couvre, pas de demande séparée.
- RG-159 — aucun rechargement complet jamais daté (première actualisation après la mise en service) : rechargement complet.
- RG-159 — dernier rechargement complet il y a exactement 90 jours : pas de rechargement ; il y a 91 jours : rechargement.
- RG-159 — rechargement complet en échec : cours conservés inchangés, message de RG-107, date du dernier rechargement inchangée ; il est retenté à l'actualisation suivante.
- RG-159 — rechargement complet ne renvoyant qu'une partie de l'historique : les cours obtenus sont conservés, le rechargement compte comme fait.
- RG-159 — cours conservé pour un jour absent de la réponse du rechargement : il est conservé, jamais supprimé.
- RG-159 — aucun cours du CW8 conservé alors qu'un rechargement complet est daté (possible seulement par une intervention hors de l'application) : récupération de tout l'historique, traitée comme un rechargement complet, date mise à jour.
- RG-159 — aucune opération importée : pas de rechargement, la date du dernier rechargement est inchangée.
- RG-160 — écart de 25 % entre le cours conservé du dernier jour et celui obtenu : rechargement complet dans la même actualisation.
- RG-160 — écart de 20 % exactement : pas de rechargement ; écart de 20,01 % : rechargement.
- RG-160 — écart à la baisse comme à la hausse (cours obtenu de -25 % ou de +25 %) : rechargement.
- RG-160 — réponse ne contenant pas le dernier jour conservé : pas de comparaison, pas de rechargement.
- RG-160 — rechargement complet déjà dû (RG-159) la même fois : un seul rechargement, pas de comparaison nécessaire.
- RG-160 — rechargement déclenché puis en échec : aucun cours du CW8 obtenu (présent, remontée) n'est conservé, les cours des lignes le sont, message de RG-107, date du dernier rechargement inchangée ; la rupture est de nouveau détectée à l'actualisation suivante.
- RG-160 — rechargement déclenché et réussi : la date du dernier rechargement complet devient celle du jour (RG-159 repart de zéro).
- RG-107 — échec jusqu'au jour même sans aucun cours conservé : « Cours indisponible pour le CW8 : aucun cours connu. »

## Choix par défaut

- RG-106 — le « jour même » est celui de Paris, comme la date des cours du CW8.
- RG-107 — l'échec de la seule remontée vers le passé n'affiche aucun message : le « — » suivi de « Cours du CW8 inconnu au <date> » (RG-104) le signale déjà, et elle est retentée à chaque actualisation.
- RG-158 — la remontée vers le passé est redemandée à chaque actualisation tant qu'aucun cours n'est conservé au plus tard le jour de la plus ancienne opération, même si la source n'a rien avant (demande courte, sans effet visible).
- RG-159 — un rechargement complet compte comme fait dès qu'il obtient au moins un cours, même partiel, comme l'actualisation actuelle qui conserve un historique partiel sans avertissement.
- RG-159 — le délai se compte en jours calendaires de Paris : pas de rechargement à 90 jours exactement, rechargement à partir de 91.
- RG-159 — sans aucun cours du CW8 conservé, la récupération de tout l'historique (RG-106) compte comme un rechargement complet et date celui-ci, même si un rechargement récent est déjà daté.
- RG-160 — l'écart se mesure par rapport au cours conservé (|obtenu − conservé| ÷ conservé), strictement supérieur à 20 %.
- RG-160 — si le rechargement déclenché échoue, aucun cours du CW8 obtenu lors de cette actualisation n'est conservé (présent ni remontée), pour ne pas mélanger deux échelles de cours ; les cours des lignes le sont.
- RG-160 — un rechargement déclenché par une rupture n'affiche aucun message et compte comme rechargement complet (RG-159).

## Questions ouvertes

Aucune.

## Décisions

- 08/12/2026 — corrections de Yahoo limitées par un rechargement complet automatique de l'historique du CW8 au-delà de 90 jours (donneur d'ordre, Q1).
- 08/12/2026 — rupture d'historique détectée : écart de plus de 20 % sur le dernier jour conservé, rechargement complet immédiat (donneur d'ordre, Q2).
- 08/12/2026 — RG-160 : en cas d'échec du rechargement déclenché, seuls les cours du CW8 ne sont pas conservés, ceux des lignes le sont (analyste, précision de rédaction).
- 08/12/2026 — historique du CW8 vide avec un rechargement daté : traité comme un rechargement complet, date mise à jour (analyste, choix par défaut).
- 08/12/2026 — proposition validée (donneur d'ordre).
