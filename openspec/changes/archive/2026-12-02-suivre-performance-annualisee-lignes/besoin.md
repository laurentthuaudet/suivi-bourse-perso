# Besoin — suivre-performance-annualisee-lignes

## Expression initiale (2026-12-01)

> importer les fichiers excel dans le dossier exemple pour afficher la performance annualisé des lignes

## Précisions du donneur d'ordre (2026-12-01)

> 1. Qui: Moi seul 2. Quoi: Une ligne désigne une action détenu. Elle comprends tout les flux d'argent La performance annualisé est en XIRR. L'import se fera par un boutton importer. 3. le but est d'avoir une vision globale des performances des lignes et un historique de ces investissements. La branche ne doit pas être consulté.

Fichiers d'exemple (non versionnés) :
- `.exemple/Trades_00000000_2021-01-01_2026-11-01.xlsx`
- `.exemple/CorporateActions_00000000_2021-01-01_2026-11-01.xlsx`

## Réponses du donneur d'ordre

### Round 1 (2026-12-01)

- Q1 (valorisation d'une ligne détenue) : « Cours récupéré en ligne »
- Q2 (transfert entrant) : « Quantité × cours (Recommandé) »
- Q3 (ré-import) : « Ignorer les doublons (Recommandé) »
- Q4 (ligne soldée puis rachetée) : « Une seule ligne (Recommandé) »
- Q5 (division d'actions) : « Ratio saisi (Recommandé) »
- Q6 (contenu de la liste) : « Complète + total (Recommandé) »
- Q7 (opération invalide) : « Refuser tout le fichier (Recommandé) »

### Round 2 (2026-12-01)

- Q8 (moment de récupération du cours) : « Bouton Actualiser (Recommandé) »
- Q9 (cours indisponible) : « Dernier cours connu (Recommandé) »
- Q10 (action cotée hors euro) : « Conversion du jour (Recommandé) »
- Q11 (source des cours) : « Gratuite sans compte (Recommandé) »
- Q12 (reconnaissance de l'action) : « Symbole + place (Recommandé) »
- Q13 (transfert entrant hors euro) : « Taux du jour du transfert (Recommandé) »
- Q14 (ligne de moins d'un an) : « XIRR avec un peu d'opacité »
- Q15 (suppression d'un import erroné) : « Non, plus tard »

### Round 3 (2026-12-01)

- Q16 (interprétation de l'opacité) : « Sans texte au survol »
- Q17 (taux de change indisponible pour un transfert entrant) : « Refuser le fichier (Recommandé) »

### Round 4 — questions du lead-tech (2026-12-01)

- QT-1 (jour sans taux de change BCE) : « Dernier taux publié (Recommandé) »
- QT-2 (opération le jour d'une division) : « Non (Recommandé) »
- QT-3 (date de la valeur actuelle si le cours précède le dernier flux) : « La plus tardive (Recommandé) »
- QT-4 (dividendes identiques partiellement en base) : « Un seul (Recommandé) »
- QT-5 (source non officielle Yahoo Finance) : « Accepter Yahoo (Recommandé) »
- QT-6 (Total portefeuille avec une division sans ratio) : « Oui, « — » (Recommandé) »
- QT-7 (numérotation « ligne n du fichier ») : « Numéro Excel (Recommandé) »
- QT-8 (fichier trop gros) : « Message dédié (Recommandé) »

### Round 5 — écarts fonctionnels du développeur (2026-12-01)

- E1 (motifs de refus, dividende sans montant) : « Motifs précis, refus (Recommandé) »
- E3 (totaux et ligne Total portefeuille) : « Totaux complets (Recommandé) »
- E4 (ligne sans ratio de division) : « Quantité brute, valeur vide (Recommandé) »
- E5 (formulaire du ratio) : « Souple, modifiable (Recommandé) »
- E2, E6, E7, E8 (message sans fichier, libellés de l'historique, tri secondaire, définition de 5 Mo) : pas de choix explicite ; message du donneur d'ordre : « Pour les messages je laisse l'analyste choisir »
- E7 et E8, confirmation (2026-12-01) : « ok pour le tri par nom et 5 242 880 »

### Round 6 — écarts relevés à l'implémentation (2026-12-01)

- E9 (valeur actuelle du Total portefeuille sans ligne détenue) : « Case vide (Recommandé) »
- E10 (ID d'opération vide dans l'export « Opérations ») : « Refuser le fichier (Recommandé) » — motif « ID d'opération manquant »
- Choix du développeur sans règle écrite (ligne « Valeur actuelle » dans l'historique ; quantité d'une vente signée ; colonnes supplémentaires tolérées ; même ID deux fois dans un fichier → la seconde « déjà présente » ; montant « abc » d'un achat → « montant en euros manquant ») : « Oui, tels quels (Recommandé) »
- Base de dev occupée par l'ancien schéma : « Vider et migrer (Recommandé) »

### Round 7 — contrôle, itération 1 (2026-12-01)

- Résumé en tête de la page d'historique (ISIN, statut, quantité, performance) : « Garder (Recommandé) »
- Limite d'envoi PHP locale à 2 Mo, incohérente avec RG-20 (5 Mo) : « limiter les envois à 2mo »
- Actualisation des cours Yahoo séquentielle : « Paralléliser (Recommandé) »
- Cellule trop longue (ISIN, ID d'opération, symbole, nom d'instrument) : « Refus avec motif (Recommandé) »
- Revalidation des specs révisées (RG-20 à 2 Mo, RG-28, RG-29, message d'expiration, ratio arrondi à 0) : « Je revalide »
- Ratio saisi avec plus de 6 décimales : « Arrondi à 6 décimales (Recommandé) »
