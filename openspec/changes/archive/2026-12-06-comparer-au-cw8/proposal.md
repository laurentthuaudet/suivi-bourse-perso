# Comparer au CW8 à flux identiques

**Statut : VALIDÉE le 06/12/2026**

## Why

La performance annualisée d'une ligne ne dit pas si choisir cette action a valu mieux que placer le même argent, aux mêmes dates, dans un fonds indiciel mondial. Le donneur d'ordre veut cette comparaison au CW8 (Amundi MSCI World), sur le panneau de chaque ligne et pour tout le portefeuille, comme prévu par la maquette du 05/12/2026.

## What Changes

- Pour chaque ligne, un **placement CW8 à flux identiques** est simulé : chaque flux retenu (RG-90) achète ou vend des parts de CW8 pour le même montant, à la même date ; les parts restantes sont valorisées à la date de la valeur actuelle de la ligne, ou de son dernier flux si elle est soldée.
- Le panneau d'une ligne affiche un nouveau chiffre clé « CW8 à flux identiques » : la performance annualisée de ce placement, et en sous-ligne « Écart : <n> pts » avec la performance annualisée de la ligne (maquette : +16,74 %, « Écart : +69,4 pts »).
- La liste des lignes affiche un sixième chiffre clé « CW8 à flux identiques » : la même comparaison sur un seul placement CW8 recevant les flux retenus de toutes les lignes, avec son écart avec le chiffre clé « Performance annualisée ».
- « Actualiser les cours » récupère et conserve aussi l'historique des cours de clôture quotidiens du CW8, avec un avertissement s'il est indisponible.
- Les opérations exclues (RG-95) sont aussi ignorées par la comparaison au CW8.
- Hors périmètre : pas de colonne CW8 dans le tableau de la liste des lignes, pas de comparaison à un autre indice, pas de saisie manuelle de cours.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : placement CW8 à flux identiques d'une ligne (RG-101), sa performance (RG-102), l'écart (RG-103), le cas non calculable (RG-104), le chiffre clé du portefeuille (RG-105) et son cas non calculable (RG-108) ; chiffres clés du panneau (RG-83) et de la liste (RG-61, RG-76) ; opération exclue (RG-95).
- `03-cours-en-ligne` : historique des cours du CW8 (RG-106) et son indisponibilité (RG-107).

## Impact

- **Source externe (nouvelle donnée)** : il faut un **historique** de cours quotidiens du CW8 depuis la date du plus ancien flux, alors que l'application ne récupère aujourd'hui que le **dernier** cours de chaque ligne détenue (API « chart » de Yahoo Finance, non officielle, `range=5d`, actualisation bornée à 10 secondes). La même API sait fournir un historique quotidien (symbole « CW8.PA ») : retenue par le donneur d'ordre (Q1). Vérifié par le lead-tech le 06/12/2026 : Yahoo renvoie 4 474 cours quotidiens du 16/06/2009 au 04/12/2026. Avant 2018, ce sont ceux de l'ancien fonds FR0010756098, absorbé par le CW8 actuel (LU1681043599) et raccordé sans saut de cours. Seuls des flux antérieurs au 16/06/2009 afficheraient « — » (Q5).
- **Stockage (schéma)** : aucun historique de cours n'est conservé aujourd'hui (le dernier cours est stocké sur la ligne elle-même). Il faut conserver les cours quotidiens du CW8 (environ 250 par an, 4 500 depuis 2009) : nouvelle donnée persistée, donc migration de schéma.
- **Reprise de données** : rien à migrer ; l'historique est rempli à la première actualisation des cours après mise en service. Avant elle, la comparaison affiche « — » partout.
- **Calcul** : réutilise le calcul de performance annualisée (XIRR) existant ; un calcul par ligne dans le panneau, un sur tous les flux pour le chiffre clé de la liste. Volume faible.
- **Risque** : dépendance accrue à une source non officielle (changement de format, refus) ; requête d'historique plus lourde dans la même actualisation bornée à 10 secondes.
- **Avis lead-tech** : rendu dans `design.md`.
- Code touché : actualisation des cours, calculs de performance (panneau, portefeuille), gabarits du panneau et de la liste, tests (source de cours simulée).

## Cas limites

- RG-101 — Flux un samedi, un dimanche ou un jour férié de bourse : cours de clôture du dernier jour coté avant.
- RG-101 — Flux le jour même de la première cotation conservée : ce cours est utilisé.
- RG-101 — Dividende : retire du placement CW8 des parts pour son montant (Q4, donneur d'ordre).
- RG-101 — Vente supérieure à la valeur des parts CW8 détenues : le solde de parts devient négatif (Q3, donneur d'ordre).
- RG-101 — Plusieurs flux le même jour : traités dans l'ordre des flux retenus, résultat identique quel que soit l'ordre.
- RG-101 — Transfert entrant : traité comme un achat de son montant.
- RG-101 — Division d'actions : sans effet sur le placement CW8 (ce n'est pas un flux).
- RG-101 — Parts de CW8 fractionnaires, sans arrondi ni frais.
- RG-102 — Ligne détenue valorisée au 05/12/2026, dernier cours CW8 conservé au 04/12/2026 : parts restantes valorisées au cours du 04/12/2026.
- RG-102 — Ligne soldée : parts restantes (positives, nulles ou négatives) valorisées au cours du CW8 à la date du dernier flux retenu.
- RG-102 — Performance CW8 négative : affichée en rouge ; arrondie à 0,00 % : ni signe ni couleur (RG-62).
- RG-103 — Écart positif, négatif, nul (« Écart : 0,0 pts », sans couleur).
- RG-103 — Écart calculé sur les performances non arrondies, puis arrondi à 1 décimale (86,13 % et 16,74 % donnent « +69,4 pts »).
- RG-104 — Ligne détenue sans valeur actuelle : « — », sans écart.
- RG-104 — Ligne avec une division d'actions sans ratio : « — », sans écart.
- RG-104 — Ligne dont toutes les opérations sont exclues : « — », sans écart.
- RG-104 — Aucun cours CW8 conservé (avant la première actualisation) : « — » et « Cours du CW8 inconnu au <date du plus ancien flux retenu> »
- RG-104 — Plus ancien flux antérieur au premier cours CW8 conservé : « — » et « Cours du CW8 inconnu au <date de ce flux> »
- RG-104 — Calcul sans solution : « — », sans écart ni sous-ligne.
- RG-104 — Flux le 05/01/2009, avant le premier cours conservé du 16/06/2009 : « — » et « Cours du CW8 inconnu au 05/01/2009 ».
- RG-104 — Performance de la ligne « — » mais calcul CW8 possible : « — » quand même.
- RG-105 — Toutes les lignes soldées : placement valorisé à la date du dernier flux retenu du portefeuille.
- RG-105 — Lignes détenues valorisées à des dates différentes : placement valorisé à la plus récente.
- RG-108 — Un flux retenu d'une seule ligne sans cours du CW8 (Q7, donneur d'ordre) : chiffre clé « — » et « Cours du CW8 inconnu au <date du plus ancien flux sans cours> ».
- RG-108 — Chiffre clé « Performance annualisée » « — » (valeur actuelle absente, division sans ratio, flux de même signe, sans solution) : « CW8 à flux identiques » « — », sans écart.
- RG-108 — Ligne entièrement exclue : chiffre clé calculé sans elle (RG-95).
- RG-108 — Ligne dont la performance est « — » faute de solution, flux du portefeuille calculables : chiffre clé calculé avec ses flux.
- RG-108 — Placement CW8 du portefeuille sans solution : « — », sans écart ni sous-ligne.
- RG-105 — Recherche en cours : chiffre clé inchangé (RG-76).
- RG-105 — Aucune ligne : pas de chiffre clé (message de RG-08).
- RG-95 — Exclure un achat change la performance CW8 de la ligne et du portefeuille ; le réintégrer la rétablit.
- RG-106 — Plus ancienne opération un samedi 01/02/2020 : historique récupéré à partir du vendredi 31/01/2020, la ligne reste comparable.
- RG-106 — Plus ancienne opération après un long week-end ou une série de jours fériés : historique récupéré à partir du dernier jour coté avant.
- RG-106 — Aucune ligne détenue : l'historique du CW8 est quand même actualisé.
- RG-106 — Aucune opération importée : rien n'est récupéré pour le CW8, aucun message.
- RG-106 — Cours CW8 déjà conservé pour un jour et de nouveau obtenu : remplacé par le nouveau.
- RG-106 — Import d'opérations plus anciennes que l'historique conservé : l'historique est complété à la prochaine actualisation ; d'ici là, RG-104.
- RG-107 — Source injoignable, réponse illisible ou historique vide : cours CW8 déjà conservés gardés, avertissement affiché.
- RG-107 — Historique partiel (ne remonte pas jusqu'au plus ancien flux) : cours obtenus conservés, sans avertissement ; les lignes concernées suivent RG-104.
- RG-107 — Cours des lignes obtenus mais CW8 indisponible : « Cours actualisés : <n> sur <total>. » suivi de l'avertissement CW8.

## Choix par défaut

- RG-101 — Cours de clôture du CW8 du jour du flux ; jour non coté : dernière clôture conservée avant, comme pour les taux de change (RG-18).
- RG-101 — Mêmes montants que les flux retenus, frais du courtier compris ; aucun frais ajouté côté CW8.
- RG-102 — Parts restantes valorisées à la date de la valeur actuelle de la ligne (même date de fin que la ligne), ou de son dernier flux retenu si elle est soldée.
- RG-102 — Affichage en pourcentage à 2 décimales, couleur selon RG-62 ; pas de mention « moins d'un an » (même période que la ligne, déjà signalée).
- RG-103 — Écart = performance de la ligne moins performance CW8, en points, 1 décimale, toujours signé, vert si la ligne fait mieux, rouge sinon.
- RG-104 — « — » dès que la performance de la ligne est « — » : pas de comparaison sans chiffre à comparer.
- RG-104 — Sous-ligne explicative seulement quand il manque un cours du CW8 (l'utilisateur peut y remédier en actualisant les cours).
- RG-83 — Tuile placée en 2e position, juste après « Performance annualisée », comme sur la maquette.
- RG-61 — Chiffre clé ajouté en 6e et dernière position, après « Performance annualisée ».
- RG-105 — Un seul placement CW8 pour tout le portefeuille (Q6, donneur d'ordre), valorisé à la date de la valeur actuelle la plus récente.
- RG-106 — Historique récupéré à chaque « Actualiser les cours », à partir du dernier jour coté au plus tard le jour de la plus ancienne opération importée, exclues comprises (réintégrer une opération ne demande pas de nouvelle actualisation).
- RG-106 — Le message « Cours actualisés : <n> sur <total>. » ne compte toujours que les lignes détenues.
- RG-107 — Avertissement CW8 calqué sur RG-17.
- RG-108 — Le chiffre clé du portefeuille ne vaut « — » que pour une donnée manquante ou un calcul sans solution, comme RG-15 ; une ligne entièrement exclue ou sans solution propre ne l'empêche pas (RG-95, Q7 portait sur un cours manquant).
- RG-108 — Le chiffre clé du portefeuille affiche la sous-ligne « Cours du CW8 inconnu au <date> » comme le panneau.

## Questions ouvertes

Aucune.

## Décisions

- 06/12/2026 — Comparaison au CW8 à flux identiques sur le panneau d'une ligne, et en chiffre clé de la liste des lignes pour tout le portefeuille (donneur d'ordre, besoin).
- 06/12/2026 — Les opérations exclues sont aussi ignorées par la comparaison au CW8, en application de RG-95 « ignorée par tous les calculs » (analyste).
- 06/12/2026 — Historique des cours du CW8 pris sur Yahoo Finance, symbole « CW8.PA » (donneur d'ordre, Q1).
- 06/12/2026 — Le chiffre comparé est la performance annualisée (XIRR), écart en points (donneur d'ordre, Q2).
- 06/12/2026 — Flux strictement identiques : le solde de parts CW8 peut devenir négatif (donneur d'ordre, Q3).
- 06/12/2026 — Un dividende de la ligne retire du placement CW8 des parts pour le même montant (donneur d'ordre, Q4).
- 06/12/2026 — Flux antérieur au premier cours connu du CW8 : « — » pour la ligne (donneur d'ordre, Q5).
- 06/12/2026 — Chiffre clé du portefeuille sur toutes les lignes, détenues et soldées, en un seul placement CW8 (donneur d'ordre, Q6).
- 06/12/2026 — Une ligne non comparable au CW8 rend le chiffre clé du portefeuille « — » (donneur d'ordre, Q7).
- 06/12/2026 — Historique du CW8 récupéré à partir du dernier jour coté au plus tard le jour de la plus ancienne opération, pour qu'une opération un jour non coté reste comparable (analyste, Q-A du lead-tech).
- 06/12/2026 — Chiffre clé du portefeuille « — » seulement pour une donnée manquante ou un calcul sans solution, comme RG-15 ; une ligne entièrement exclue ou sans solution propre ne l'empêche pas (analyste, Q-B du lead-tech ; Q7 visait un cours manquant). Sous-ligne « Cours du CW8 inconnu au <date> » aussi sur ce chiffre clé (analyste).
- 06/12/2026 — Historique Yahoo « CW8.PA » disponible depuis le 16/06/2009, ancien fonds FR0010756098 compris avant 2018 (lead-tech, vérification de la source).
- 06/12/2026 — Proposition validée, choix par défaut compris (donneur d'ordre, « Je valide »).
