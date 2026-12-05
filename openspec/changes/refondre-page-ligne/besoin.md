# Besoin — refondre-page-ligne

Exprimé le 05/12/2026 par le donneur d'ordre, mot pour mot :

> Je voudrais une refonte de la page qui s'inspire de cette maquette.
> La chiffre de comparaison à l'instrument CW8 sera à faire dans un autre besoin. Il faut avoir Rendement annualisé, Rendement total, +/- value, Capital max engagé et cours retenue. Il faut afficher les périodes de détention de l'action et séparé les flux retenus des opérations pour pouvoir exclure des opérations aux besoins. La page ligne s'ouvrira sous la forme d'un panneau qui s'affichera par dessus la page de performance de lignes. Tu as le droit de proposer de découper le besoin si tu le trouves trop gros.

## Maquette jointe

Capture d'écran fournie dans la conversation, non versionnée (montants d'un portefeuille réel). Description de sa structure, de haut en bas, thème sombre :

1. En-tête : nom de l'action (« Sumitomo Corp. »), puis ISIN et code de place (« JP3404600003 · 8053:xtks ») ; bouton de fermeture « × » à droite.
2. Six tuiles en grille 3 × 2 :
   - « Rendement annualisé » : +86,13 % (en vert) ;
   - « CW8 à flux identiques » : +16,74 %, sous-ligne « Écart : +69,4 pts » (hors périmètre, voir besoin) ;
   - « Rendement total » : +46,08 % (vert) ;
   - « +/- value » : 7 479,01 € (vert) ;
   - « Capital max engagé » : 16 231,50 €, sous-ligne « sur 30 530,41 € d'achats cumulés » ;
   - « Cours retenu » : 9,39 €, sous-ligne « 8053.T · 1 648 JPY · 05/12/2026 02:29 ».
3. « PÉRIODES DE DÉTENTION (11 MOIS AU TOTAL) » : une ligne par période, « 17/06/2025 → 27/01/2026 » à gauche, « 7 mois » à droite ; « 18/08/2026 → aujourd'hui », « 4 mois ».
4. « FLUX RETENUS POUR LE CALCUL » : tableau date, libellé, montant signé (négatif en rouge, positif en vert) : achats, dividendes en espèces, vente, et une dernière ligne « Valeur actuelle » datée du jour.
5. « OPÉRATIONS IMPORTÉES » : tableau Date, Opération, Qté, Cours (en devise, ex. « 3 633,5 JPY »), Montant (€), et un lien « Exclure » sur les achats et ventes (pas sur les dividendes).

## Réponses du donneur d'ordre

### Round 1 — 05/12/2026

- **Q1 — Découpage du besoin** : « 2 lots (Recommandé) ». Lot 1 dans ce changement : panneau, chiffres clés, périodes de détention, flux retenus et opérations importées, en lecture seule. Lot 2 dans un nouveau changement, après la recette du lot 1 : l'exclusion d'opérations. Le CW8 reste un besoin à part.
- **Q2 — Capital max engagé** : « Le capital max engagé se calcule dividendes non déduits et est remis à zéro à chaque vente total. Dans ce cas, le max est 1250, le prix du rachat car il est supérieur à 1200 »
- **Q3 — Rendement total** : « Gain ÷ total investi ».

### Round 2 — 05/12/2026

- **Q4 — Capital max engagé après une vente partielle très rentable** : « Cumul négatif conservé (Recommandé) ». L'argent déjà récupéré finance d'abord le rachat : achat de 1 000 €, vente partielle de 1 500 €, rachat de 1 200 € donnent 1 000 €.
