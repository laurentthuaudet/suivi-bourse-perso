# Besoin — accepter-deux-nomenclatures-montant

## Demande du donneur d'ordre (28/12/2026, mot pour mot)

> Accepter les deux nomenclatures du courtier pour le montant en euros, dans les exports « Opérations » et « Opérations sur titres » : « Quantité (EUR) » (export du CTO) ou « Montant comptabilisé (EUR) » (export du PEA). Les deux colonnes sont équivalentes : montant net, même signe. Aujourd'hui, les exports du PEA sont refusés avec « Fichier non reconnu ». Rester simple. Recette métier en trois scénarios : import PEA, import CTO, pas de doublon avec les opérations déjà importées.

## Précisions données avant le lancement (28/12/2026)

En-têtes collés par le donneur d'ordre pour les exports du PEA (données client retirées) :

- « Opérations sur titres » : ID client, Instrument, Code ISIN de l'instrument, Devise de l'instrument, Description de la place boursière, Symbole, Date de paiement, Événement, Devise, Taux de change, Montant dividende (EUR), Total taxes (EUR), Montant comptabilisé (EUR)
- « Opérations » : ID client, Date d'opération, Date de valeur, Instrument (suivi d'une espace), Code ISIN de l'instrument, Devise de l'instrument, Description de la place boursière, Symbole, Produit, Achat/Vente, Ouv./Clôture, Quantité, Cours, Valeur négociée, Compte ID, Ordre ID (suivi d'une espace), ID d'opération, Taux de change, Montant comptabilisé (EUR), B/P réalisés (EUR), Coût total (EUR), De dérivés, Type d'actif sous-jacent

Exemple (titre, date et montants fictifs) pour l'export « Opérations sur titres » du CTO : mêmes colonnes, la dernière étant « Quantité (EUR) » ; Exemple Corp. ADR, EXMP:xnas, date de paiement affichée « 15-déc-2026 », « Dividende en espèces », Montant dividende 120,00, Total taxes -18,00, Quantité (EUR) 102,00.

> Je te confirme que c'est une équivalence et la nomenclature Quantité est toujours disponibles sur le cto tandis que j'importais des lignes d'un pea donc je pense qu'il faut accepter les deux nomenclatures

- Le code ISIN était absent de l'exemple collé : « Non, je l'ai effacé » (il est présent dans le fichier).
- Nature de la date (vraie date Excel ou texte) : non vérifiée.

> Avant de lancer le besoin je voulais réduire le nombre de tests de mon côté. plutôt que 12 points, je préfèrerai que tu fasses trois scénarios qui couvre le besoin sans le perfectionnisme dont tu fais preuve.

## Réponses du donneur d'ordre

### Round 1 et validation (28/12/2026, mot pour mot)

- Validation de la proposition : « Une seule règle change (RG-06) : le montant est lu dans « Quantité (EUR) » ou, si cette colonne est absente, dans « Montant comptabilisé (EUR) ». Si les deux sont présentes, un message d'erreur »
- Dividendes identiques le même jour sur le CTO et le PEA : « Accepter la limite (Recommandé) »
