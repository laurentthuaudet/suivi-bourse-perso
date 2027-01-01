# Besoin — refondre-page-ligne

Exprimé le 05/12/2026 par le donneur d'ordre, mot pour mot :

> Je voudrais une refonte de la page qui s'inspire de cette maquette.
> La chiffre de comparaison à l'instrument CW8 sera à faire dans un autre besoin. Il faut avoir Rendement annualisé, Rendement total, +/- value, Capital max engagé et cours retenue. Il faut afficher les périodes de détention de l'action et séparé les flux retenus des opérations pour pouvoir exclure des opérations aux besoins. La page ligne s'ouvrira sous la forme d'un panneau qui s'affichera par dessus la page de performance de lignes. Tu as le droit de proposer de découper le besoin si tu le trouves trop gros.

## Maquette jointe

Capture d'écran fournie dans la conversation, non versionnée (montants d'un portefeuille réel). Nom, code ISIN, montants, pourcentages et dates remplacés par un exemple fictif le 01/01/2027. Description de sa structure, de haut en bas, thème sombre :

1. En-tête : nom de l'action (« Alpha »), puis ISIN et code de place (« FR0000000008 · ALPHA:xtks ») ; bouton de fermeture « × » à droite.
2. Six tuiles en grille 3 × 2 :
   - « Rendement annualisé » : +42,18 % (en vert) ;
   - « CW8 à flux identiques » : +12,79 %, sous-ligne « Écart : +29,4 pts » (hors périmètre, voir besoin) ;
   - « Rendement total » : +25,00 % (vert) ;
   - « +/- value » : 2 000,00 € (vert) ;
   - « Capital max engagé » : 5 000,00 €, sous-ligne « sur 8 000,00 € d'achats cumulés » ;
   - « Cours retenu » : 20,00 €, sous-ligne « ALPHA.T · 3 200 JPY · 05/12/2026 02:29 ».
3. « PÉRIODES DE DÉTENTION (11 MOIS AU TOTAL) » : une ligne par période, « 10/03/2025 → 15/10/2025 » à gauche, « 7 mois » à droite ; « 01/08/2026 → aujourd'hui », « 4 mois ».
4. « FLUX RETENUS POUR LE CALCUL » : tableau date, libellé, montant signé (négatif en rouge, positif en vert) : achats, dividendes en espèces, vente, et une dernière ligne « Valeur actuelle » datée du jour.
5. « OPÉRATIONS IMPORTÉES » : tableau Date, Opération, Qté, Cours (en devise, ex. « 3 500,5 JPY »), Montant (€), et un lien « Exclure » sur les achats et ventes (pas sur les dividendes).

## Réponses du donneur d'ordre

### Round 1 — 05/12/2026

- **Q1 — Découpage du besoin** : « 2 lots (Recommandé) ». Lot 1 dans ce changement : panneau, chiffres clés, périodes de détention, flux retenus et opérations importées, en lecture seule. Lot 2 dans un nouveau changement, après la recette du lot 1 : l'exclusion d'opérations. Le CW8 reste un besoin à part.
- **Q2 — Capital max engagé** : « Le capital max engagé se calcule dividendes non déduits et est remis à zéro à chaque vente total. Dans ce cas, le max est 1250, le prix du rachat car il est supérieur à 1200 »
- **Q3 — Rendement total** : « Gain ÷ total investi ».

### Round 2 — 05/12/2026

- **Q4 — Capital max engagé après une vente partielle très rentable** : « Cumul négatif conservé (Recommandé) ». L'argent déjà récupéré finance d'abord le rachat : achat de 1 000 €, vente partielle de 1 500 €, rachat de 1 200 € donnent 1 000 €.
