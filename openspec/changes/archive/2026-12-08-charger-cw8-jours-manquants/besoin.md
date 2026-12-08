# Besoin — charger-cw8-jours-manquants

Exprimé le 08/12/2026 par le donneur d'ordre, mot pour mot :

> Aujourd'hui, chaque actualisation des cours redemande à Yahoo tout l'historique quotidien du CW8 depuis 2009 et le réécrit dans cours_cw8 (RG-106). Je voudrais ne demander que les jours manquants. Vers le présent : repartir du dernier jour conservé, inclus, car sa clôture a pu être lue en pleine séance et doit être remplacée. Vers le passé : ne remonter que si une opération est plus ancienne que le premier cours conservé. Pourquoi : moins de données échangées avec une source non officielle, une actualisation plus rapide et moins exposée à une coupure de Yahoo. Contrepartie connue : un cours ancien corrigé après coup par Yahoo ne serait plus remplacé ; je veux qu'on me pose la question de cette perte et des moyens de la limiter (par exemple un rechargement complet possible ou périodique). Les calculs de comparaison au CW8 et leurs résultats ne changent pas.

## Réponses du donneur d'ordre

### Round 1 — 08/12/2026

- **Q1 — Corrections** (limiter la perte des cours anciens corrigés par Yahoo) : « Recharger tout les 90 jours ».
- **Q2 — Rupture** (détecter une réécriture de l'historique par Yahoo) : « Oui, au-delà de 20 % (Recommandé) ».
