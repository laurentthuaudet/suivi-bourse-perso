# Suivre la performance annualisée des lignes

**Statut : VALIDÉE le 01/12/2026**

_Révision du 01/12/2026 après validation (écarts fonctionnels E1 à E8) : revalidée par le donneur d'ordre le 01/12/2026._

_Révision du 01/12/2026 à l'implémentation (écarts E9, E10 et cinq choix du développeur retenus) : revalidée par le donneur d'ordre le 01/12/2026._

_Révision du 01/12/2026 après contrôle (itération 1) : résumé de l'historique, limite de 2 Mo, valeurs trop longues, formulaire expiré, ratio arrondi à 0 : revalidée par le donneur d'ordre le 01/12/2026._

## Why

Le donneur d'ordre, seul utilisateur, veut une vision globale de la performance de chacune de ses lignes (une ligne = une action détenue) et l'historique de ces investissements, à partir des exports Excel de son courtier. Aujourd'hui l'application ne fait rien : ce changement crée le socle (import des opérations, cours en ligne, calcul de la performance annualisée en XIRR, affichage).

## What Changes

- Un bouton « Importer » permet de charger un export Excel du courtier : export « Opérations » (achats, ventes, transferts entrants) ou export « Opérations sur titres » (dividendes en espèces, divisions d'actions).
- Chaque opération importée est rattachée à une ligne, identifiée par le code ISIN de l'action ; les opérations déjà importées sont ignorées.
- Le cours des actions encore détenues est récupéré automatiquement sur internet et converti en euros ; il sert à valoriser les lignes détenues.
- Une page liste toutes les lignes (détenues et soldées) avec leur performance annualisée (XIRR) calculée sur tous leurs flux d'argent, plus une ligne « Total portefeuille ».
- Une performance portant sur moins d'un an est affichée atténuée (opacité réduite), sans texte au survol.
- Chaque ligne donne accès à son historique : la liste chronologique de ses flux.
- Sur une ligne, l'utilisateur saisit le ratio de chaque division d'actions.

### Constats tirés des fichiers d'exemple

Fichier « Opérations » (onglet « Opérations ») — colonnes : ID d'opération, Date d'opération, Instrument, Symbole, Code ISIN de l'instrument, Devise de l'instrument, Achat/Vente, Quantité, Cours, Quantité (EUR).

- Types rencontrés dans « Achat/Vente » : « Acheter », « Vendre », « Transfert entrant ».
- La colonne « Quantité (EUR) » est en réalité le **montant en euros** du flux, frais inclus et déjà converti pour les actions en dollars (ex. 5 NVIDIA à 200,00 USD = -925,30 EUR). Il est négatif pour un achat, positif pour une vente. Les frais ne sont pas isolés.
- La quantité est négative pour une vente.
- Le « Transfert entrant » n'a **pas de montant** (« - ») : seuls la quantité et le cours sont connus.
- Le cours est un texte suivi de la devise (« 200.00 USD »).
- Un achat et une vente du même titre peuvent avoir lieu le même jour.
- Le symbole précise la place de cotation (« NVDA:xnas », « AI:xpar »).

Fichier « Opérations sur titres » (onglet « Opérations sur titres ») — colonnes : Date de paiement, Instrument, Symbole, Code ISIN de l'instrument, Événement, Quantité (EUR).

- Événements rencontrés : « Dividende en espèces » (montant positif en euros), « Division d'actions » (montant 0, **ratio de division absent du fichier**).
- Aucun identifiant d'opération.

Données d'exemple : 4 lignes (une soldée, trois encore détenues dont une cotée en dollars), une ligne entrée par transfert, une division d'actions.

## Capabilities

### New Capabilities

- `01-import-operations` : import des exports Excel du courtier, contrôle des fichiers (dont la taille), doublons, rattachement à une ligne, montant de chaque flux.
- `02-performance-lignes` : liste des lignes, quantité détenue, valeur actuelle, performance annualisée (XIRR) par ligne et globale, affichage atténué sur moins d'un an, historique des flux d'une ligne.
- `03-cours-en-ligne` : récupération automatique sur internet du cours des actions détenues, cours indisponible, conversion en euros.

### Modified Capabilities

Aucune (aucune capacité existante).

## Impact

- Première fonctionnalité métier de l'application : persistance des lignes, des opérations, des ratios de division et des cours récupérés ; trois écrans : liste des lignes avec boutons « Importer » et « Actualiser les cours » ; historique d'une ligne ; formulaire de saisie du ratio d'une division d'actions (RG-09), accessible depuis la ligne concernée (une ligne peut connaître plusieurs divisions, un ratio par division).
- Lecture de fichiers Excel (.xlsx) côté serveur.
- **Intégration externe (Q1 = B) — avis du lead-tech requis** : récupération en ligne des cours d'actions (places européennes et américaines), des taux de change du jour (RG-18) et des taux de change historiques à la date d'un transfert entrant (RG-07). Contraintes du donneur d'ordre : source gratuite, sans compte ni clé d'accès, cours de clôture de la veille acceptés (Q11) ; action reconnue par son symbole et sa place de cotation de l'export, code ISIN en secours (Q12). Le choix de la source (limites d'appels, conditions d'utilisation, pannes) revient au lead-tech. L'application dépend d'un accès internet pour valoriser les lignes détenues et pour importer un transfert entrant hors euro.
- **Source des cours retenue (QT-5, acceptée par le donneur d'ordre)** : Yahoo Finance, source **non officielle**, sans compte ni clé ; taux de change : source officielle de la Banque centrale européenne (BCE). Risque accepté : Yahoo peut restreindre, couper ou modifier son service sans préavis, et ses conditions d'utilisation n'autorisent pas formellement un usage automatisé (usage personnel, sans redistribution) ; dans ce cas toutes les lignes passent en « cours indisponible » (RG-17) jusqu'à un changement de source.
- Contexte métier à compléter dans `openspec/config.yaml` après validation (objet de l'application, vocabulaire : ligne, opération, opération sur titres, flux, valeur actuelle, performance annualisée).

## Cas limites

Import (01-import-operations)

- RG-01 — Fichier « Opérations » reconnu à ses en-têtes de colonnes, quel que soit le nom du fichier.
- RG-01 — Fichier « Opérations sur titres » reconnu à ses en-têtes de colonnes, quel que soit le nom du fichier.
- RG-01 — Export contenant des colonnes supplémentaires (en plus des colonnes attendues) : reconnu, colonnes supplémentaires ignorées.
- RG-01 — Dates lues au format date Excel (ex. 05/01/2021) ; une date en texte « JJ/MM/AAAA » est aussi acceptée.
- RG-02 — Fichier qui n'est pas un .xlsx (ex. .csv, .pdf) refusé.
- RG-02 — Fichier .xlsx dont les en-têtes ne correspondent à aucun des deux exports refusé.
- RG-02 — Fichier .xlsx vide (en-têtes seuls) : accepté, « 0 opération(s) importée(s), 0 déjà présente(s) ignorée(s). ».
- RG-03 — Type « Achat/Vente » inconnu (autre que « Acheter », « Vendre », « Transfert entrant ») : fichier entier refusé.
- RG-03 — Événement inconnu (autre que « Dividende en espèces », « Division d'actions ») : fichier entier refusé.
- RG-03 — Code ISIN vide, date vide ou illisible, quantité non numérique : fichier entier refusé.
- RG-03 — Achat, vente ou dividende sans montant en euros (« - » ou vide) : fichier entier refusé.
- RG-03 — Cours illisible sur un transfert entrant : fichier entier refusé.
- RG-03 — Opération invalide en dernière ligne du fichier : aucune des opérations précédentes n'est importée.
- RG-03 — Numéro de ligne cité : numéro affiché dans Excel, en-tête compris (première opération = ligne 2).
- RG-03 — Opération invalide sur la première opération du fichier : message « Import refusé : ligne 2 du fichier, … ».
- RG-03 — Plusieurs opérations invalides : seule la première (plus petit numéro de ligne) est citée.
- RG-21 — Code ISIN vide : motif « code ISIN manquant ».
- RG-21 — Date vide ou texte non reconnu comme date : motif « date manquante ou illisible ».
- RG-21 — Quantité « abc » : motif « quantité « abc » illisible ».
- RG-21 — Achat, vente ou dividende dont le montant est « - » ou vide : motif « montant en euros manquant ».
- RG-21 — Achat dont le montant est illisible (« abc ») : motif « montant en euros manquant ».
- RG-21 — Export « Opérations » dont l'« ID d'opération » est vide : fichier refusé, motif « ID d'opération manquant ».
- RG-21 — Transfert entrant au cours « abc » : motif « cours « abc » illisible ».
- RG-21 — Type « Coupon » : motif « type d'opération « Coupon » inconnu » ; événement « Coupon » : motif « événement « Coupon » inconnu ».
- RG-21 — Division d'actions sans montant : acceptée (une division n'est pas un flux).
- RG-22 — Aucun fichier choisi : « Choisissez un fichier à importer. », aucune opération importée.
- RG-29 — Code ISIN de 12 caractères : accepté ; de 13 caractères : motif « code ISIN trop long (12 caractères au maximum) ».
- RG-29 — ID d'opération de 32 caractères : accepté ; de 33 caractères : motif « ID d'opération trop long (32 caractères au maximum) ».
- RG-29 — Symbole de 32 caractères : accepté ; de 33 caractères : motif « symbole trop long (32 caractères au maximum) ».
- RG-29 — Nom d'instrument de 255 caractères : accepté ; de 256 caractères : motif « nom d'instrument trop long (255 caractères au maximum) ».
- RG-29 — Longueur comptée en caractères, accents compris (ex. « é » = 1 caractère).
- RG-29 — Valeur trop longue dans un export « Opérations sur titres » (code ISIN, symbole, nom d'instrument) : même refus.
- RG-01 — Formulaire d'import envoyé après expiration de la session (jeton de sécurité invalide) : aucune opération importée, message « La page a expiré : rechargez-la puis recommencez. ».
- RG-04 — Ré-import du même fichier « Opérations » : toutes les opérations ignorées comme déjà présentes.
- RG-04 — Fichier « Opérations » couvrant une période plus longue : seules les opérations d'ID inconnu sont ajoutées.
- RG-04 — Ré-import du même fichier « Opérations sur titres » : opérations reconnues par date, ISIN, événement et montant, ignorées.
- RG-04 — Deux dividendes identiques (même date, ISIN, événement, montant) dans le même fichier : les deux sont importés.
- RG-04 — Un dividende déjà importé, deux identiques dans le fichier : un seul importé, un ignoré.
- RG-04 — Deux dividendes identiques déjà importés, un seul dans le fichier : aucun importé, un ignoré.
- RG-04 — Même ID d'opération deux fois dans un fichier « Opérations » (base vide) : la première importée, la seconde comptée « déjà présente » (« 1 opération(s) importée(s), 1 déjà présente(s) ignorée(s). »).
- RG-05 — Même ISIN avec un nom d'instrument différent d'un fichier à l'autre : même ligne, le nom le plus récent est affiché.
- RG-05 — Ligne soldée puis rachetée : reste une seule ligne.
- RG-05 — Dividende sur un ISIN sans aucune opération d'achat ou de transfert : une ligne est créée, au statut « Soldée » (quantité 0).
- RG-06 — Action en devise étrangère : seul le montant en euros du fichier est utilisé, jamais le cours en devise.
- RG-06 — Vente sans frais (montant = quantité × cours) : montant pris tel quel.
- RG-07 — Transfert entrant : flux négatif = quantité × cours (ex. 30 × 80,00 = -2 400,00 €).
- RG-07 — Transfert entrant d'une action cotée hors euro : cours converti au taux de change du jour du transfert.
- RG-07 — Transfert entrant hors euro un samedi, un dimanche ou un jour férié sans taux publié : dernier taux publié avant cette date.
- RG-07 — Transfert entrant hors euro daté du jour de l'import, avant la publication du taux du jour : dernier taux publié avant cette date.
- RG-07 — Transfert entrant hors euro pour lequel aucun taux de change publié à sa date ou avant ne peut être obtenu (source injoignable) : fichier entier refusé, « Import refusé : ligne <n> du fichier, taux de change USD du 02/03/2026 indisponible. Aucune opération n'a été importée. ».
- RG-20 — Fichier de 2 097 152 octets exactement : accepté ; de 2 097 153 octets : refusé avec « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. ».
- RG-20 — Fichier de 10 000 lignes exactement (en-tête compris) : accepté ; de 10 001 lignes : refusé avec le même message.
- RG-20 — Fichier trop volumineux : refusé avant toute vérification de son contenu, aucune opération importée.

Performance (02-performance-lignes)

- RG-08 — Aucune opération importée : message « Aucune ligne. Importez un export de votre courtier. ».
- RG-26 — Lignes à « — » placées en fin de liste.
- RG-26 — Deux lignes de même performance : ordre alphabétique du nom d'instrument.
- RG-26 — Plusieurs lignes à « — » : ordre alphabétique du nom d'instrument.
- RG-23 — « Total investi » : achats et transferts entrants, frais inclus, affiché en positif.
- RG-23 — « Total perçu » : ventes et dividendes ; ligne sans vente ni dividende : 0,00 €.
- RG-23 — Ligne n'ayant que des dividendes : « Total investi » 0,00 €.
- RG-23 — Division d'actions : n'entre dans aucun total.
- RG-09 — Achat et vente le même jour : quantité détenue correcte quel que soit l'ordre dans le fichier.
- RG-09 — Division : quantité détenue avant la date de division multipliée par le ratio saisi (ex. 5 actions, ratio 10 → 50).
- RG-09 — Division sans ratio saisi : division ignorée dans le calcul, quantité suivie de « (division à renseigner) » (ex. « 5 (division à renseigner) »), valeur actuelle vide et performance « — ».
- RG-09 — Achat après une division : la quantité achetée n'est pas multipliée par le ratio.
- RG-09 — Achat ou vente le jour même d'une division : quantité non multipliée par le ratio.
- RG-09 — Deux divisions sur une même ligne : chacune a son propre ratio ; tant que l'un manque, « (division à renseigner) ».
- RG-10 — Quantité détenue nulle : statut « Soldée » ; strictement positive : « Détenue ».
- RG-11 — Ligne soldée : pas de valeur actuelle, colonne « Cours du » vide, même si un cours avait été récupéré auparavant.
- RG-11 — Ligne détenue sans aucun cours récupéré : « Valeur actuelle » et « Cours du » vides.
- RG-11 — Ligne détenue avec une division sans ratio et un cours récupéré : « Valeur actuelle » vide, « Cours du » affiché.
- RG-11 — Cours daté d'avant le dernier flux (ex. cours de clôture de la veille, achat du jour) : valeur actuelle datée du dernier flux ; « Cours du » affiche la date du cours.
- RG-11 — Cours daté du même jour que le dernier flux : valeur actuelle datée de ce jour.
- RG-12 — Plusieurs flux le même jour : additionnés.
- RG-12 — Ligne soldée : XIRR sur ses seuls flux, sans valorisation finale.
- RG-12 — Ligne détenue : valeur actuelle ajoutée comme flux positif à la date de la valeur actuelle (RG-11).
- RG-12 — Année de 365 jours (convention XIRR), années bissextiles comprises.
- RG-12 — Performance négative (perte) affichée avec un signe moins (ex. « -12,35 % »).
- RG-19 — Ligne dont le premier flux date de 364 jours avant la date de la valeur actuelle : performance atténuée.
- RG-19 — Ligne dont le premier flux date de 365 jours ou plus avant la date de la valeur actuelle : performance affichée normalement.
- RG-19 — Ligne soldée dont le premier et le dernier flux sont à moins de 365 jours d'écart : performance atténuée, même si la vente est ancienne.
- RG-19 — Performance « — » : jamais atténuée.
- RG-19 — Performance atténuée : aucun texte au survol.
- RG-19 — « Total portefeuille » dont le premier flux toutes lignes confondues a moins de 365 jours : atténué.
- RG-13 — Ligne détenue sans valeur actuelle : « — ».
- RG-13 — Flux tous de même signe (ex. dividende seul) : « — ».
- RG-13 — Calcul sans solution : « — ».
- RG-14 — Historique : flux triés par date croissante, à date égale dans l'ordre du fichier.
- RG-28 — Résumé d'une ligne détenue avec division sans ratio : quantité « … (division à renseigner) » et performance « — ».
- RG-28 — Résumé d'une ligne de moins d'un an : performance atténuée (RG-19).
- RG-28 — Résumé d'une ligne détenue sans valeur actuelle : performance « — ».
- RG-14 — Ligne « Valeur actuelle » de l'historique : quantité détenue, cours en euros (converti s'il est hors euro) et montant de la valeur actuelle.
- RG-14 — Ligne détenue sans valeur actuelle (aucun cours, ou division sans ratio) : pas de ligne « Valeur actuelle ».
- RG-14 — Historique d'une ligne détenue valorisée : la valeur actuelle apparaît en dernière position, libellée « Valeur actuelle ».
- RG-24 — Ratio « abc » ou négatif : « Le ratio doit être un nombre strictement positif. », ratio précédent conservé.
- RG-24 — Ratio décimal saisi avec une virgule (« 1,5 ») ou un point (« 1.5 ») : accepté.
- RG-24 — Ratio égal à 1 : accepté (la quantité ne change pas).
- RG-24 — Ratio qui vaut 0 une fois arrondi à 6 décimales (ex. 0,0000001) : refusé avec « Le ratio doit être un nombre strictement positif. », ratio précédent conservé.
- RG-24 — Ratio de 0,000001 : accepté.
- RG-24 — Ratio saisi avec plus de 6 décimales : arrondi à 6 décimales (ex. 1,23456789 enregistré 1,234568).
- RG-24 — Formulaire du ratio envoyé après expiration de la session : ratio inchangé, message « La page a expiré : rechargez-la puis recommencez. ».
- RG-24 — Champ vidé puis « Enregistrer » : ratio effacé, la ligne repasse à « (division à renseigner) » et sa performance à « — ».
- RG-24 — Ratio modifié : quantité détenue, valeur actuelle et performances recalculées à l'affichage suivant.
- RG-25 — Libellés : « Acheter » → « Achat », « Vendre » → « Vente », « Dividende en espèces » → « Dividende ».
- RG-25 — Division sans ratio : « Division d'actions (ratio à renseigner) ».
- RG-25 — Ratio décimal : affiché avec la virgule (ex. « Division d'actions (ratio 0,5) »).
- RG-25 — Dividende : quantité et cours vides, montant affiché.
- RG-25 — Division : quantité, cours et montant vides.
- RG-25 — Vente de 30 actions : quantité affichée « -30 » ; achat et transfert entrant : quantité positive.
- RG-15 — Performance globale « — » si au moins une ligne détenue n'a pas de valeur actuelle.
- RG-15 — Performance globale « — » si une ligne détenue a une division d'actions sans ratio.
- RG-27 — Colonnes « Total investi » et « Total perçu » du « Total portefeuille » : somme de toutes les lignes, détenues et soldées.
- RG-27 — « Valeur actuelle » du « Total portefeuille » : somme des lignes détenues ; vide si l'une d'elles n'a pas de valeur actuelle.
- RG-27 — Toutes les lignes soldées (aucune ligne détenue) : « Valeur actuelle » du « Total portefeuille » vide.
- RG-15 — Toutes les lignes soldées : performance globale calculée sur les seuls flux.

Cours en ligne (03-cours-en-ligne)

- RG-16 — Aucune ligne détenue : « Cours actualisés : 0 sur 0. ».
- RG-16 — Actualisation répétée le même jour : le cours le plus récent remplace le précédent.
- RG-16 — Les lignes soldées ne sont pas actualisées.
- RG-16 — Clic sur « Actualiser les cours » après expiration de la session : aucun cours récupéré, message « La page a expiré : rechargez-la puis recommencez. ».
- RG-17 — Source injoignable pour toutes les lignes : un message par ligne, derniers cours conservés.
- RG-17 — Action introuvable auprès de la source : traitée comme cours indisponible.
- RG-17 — Cours jamais obtenu : « Cours indisponible pour <Instrument> : aucun cours connu. » et performance « — ».
- RG-18 — Action cotée en euros : aucune conversion.
- RG-18 — Cours daté d'un jour sans taux publié (week-end, jour férié, avant la publication du jour) : dernier taux publié avant cette date.
- RG-18 — Cours obtenu mais taux de change indisponible : traité comme cours indisponible.

## Hors périmètre

- Suppression d'un import erroné (ex. mauvais fichier importé) : reportée à un changement ultérieur (réponse Q15).
- Saisie manuelle du cours d'une ligne détenue (écartée par Q1).
- Actualisation automatique des cours (écartée par Q8 : bouton uniquement).

## Questions ouvertes

Aucune.

## Décisions

- 01/12/2026 — Q1 : le cours des lignes détenues est récupéré automatiquement en ligne, pas saisi à la main (donneur d'ordre).
- 01/12/2026 — Q2 : un transfert entrant est un flux négatif égal à quantité × cours à la date du transfert (donneur d'ordre).
- 01/12/2026 — Q3 : au ré-import, les opérations déjà importées sont ignorées (ID d'opération ; date + ISIN + événement + montant pour les opérations sur titres), avec compte rendu (donneur d'ordre).
- 01/12/2026 — Q4 : une seule ligne par action (code ISIN), même après une vente totale suivie d'un rachat (donneur d'ordre).
- 01/12/2026 — Q5 : le ratio de division est saisi sur la ligne ; tant qu'il manque, « (division à renseigner) » et performance « — » (donneur d'ordre).
- 01/12/2026 — Q6 : liste complète des colonnes, tri par performance décroissante, ligne « Total portefeuille » avec XIRR global (donneur d'ordre).
- 01/12/2026 — Q7 : un fichier contenant une opération invalide ou inconnue est refusé en entier (donneur d'ordre).
- 01/12/2026 — Conséquence de Q1 : colonne « Cours saisi le » renommée « Cours du » ; capacité `03-cours-en-ligne` créée (RG-16 à RG-18) ; message de saisie de cours retiré.
- 01/12/2026 — Q8 : cours récupérés uniquement par le bouton « Actualiser les cours » (donneur d'ordre).
- 01/12/2026 — Q9 : cours indisponible : dernier cours connu conservé avec message ; « — » si aucun cours n'a jamais été obtenu (donneur d'ordre).
- 01/12/2026 — Q10 : cours hors euro converti au taux de change du jour récupéré en ligne (donneur d'ordre).
- 01/12/2026 — Q11 : pas de préférence de source ; gratuite, sans compte, clôture de la veille acceptée ; choix confié au lead-tech (donneur d'ordre).
- 01/12/2026 — Q12 : action reconnue par symbole et place de cotation de l'export, code ISIN en secours (donneur d'ordre).
- 01/12/2026 — Q13 : transfert entrant hors euro converti au taux de change du jour du transfert récupéré en ligne (donneur d'ordre).
- 01/12/2026 — Q14 : « XIRR avec un peu d'opacité » : XIRR affiché tel quel, atténué sur moins d'un an (RG-19) ; modalités confirmées par Q16 (donneur d'ordre).
- 01/12/2026 — Q15 : suppression d'un import erroné hors périmètre, « Non, plus tard » (donneur d'ordre).
- 01/12/2026 — Q16 : performance sur moins de 365 jours affichée telle quelle en opacité réduite, sans texte au survol, pour les lignes détenues, les lignes soldées et le « Total portefeuille » (donneur d'ordre).
- 01/12/2026 — Q17 : transfert entrant hors euro dont le taux de change du jour du transfert est indisponible : fichier entier refusé, message « Import refusé : ligne <n> du fichier, taux de change USD du 02/03/2026 indisponible. Aucune opération n'a été importée. » (donneur d'ordre).
- 01/12/2026 — QT-1 : jour sans taux de change publié (week-end, jour férié, avant la publication du jour) : dernier taux publié à cette date ou avant (RG-07, RG-18) (donneur d'ordre).
- 01/12/2026 — QT-2 : une opération datée du jour même d'une division n'est pas multipliée par le ratio (RG-09) (donneur d'ordre).
- 01/12/2026 — QT-3 : la valeur actuelle est datée du plus tardif entre la date du cours et le dernier flux ; même date pour le seuil d'un an (RG-11, RG-12, RG-19) (donneur d'ordre).
- 01/12/2026 — QT-4 : opérations sur titres identiques comptées ; seules celles en surnombre par rapport à la base sont importées (RG-04) (donneur d'ordre).
- 01/12/2026 — QT-5 : Yahoo Finance, source non officielle, acceptée pour les cours, avec le risque de coupure ou de restriction du service (Impact) (donneur d'ordre).
- 01/12/2026 — QT-6 : « Total portefeuille » à « — » si une ligne détenue a une division sans ratio (RG-15) (donneur d'ordre).
- 01/12/2026 — QT-7 : « ligne <n> du fichier » = numéro de ligne affiché dans Excel, en-tête = ligne 1 (RG-03) (donneur d'ordre).
- 01/12/2026 — QT-8 : fichier de plus de 5 Mo ou de plus de 10 000 lignes refusé avec « Import refusé : le fichier dépasse 5 Mo ou 10 000 lignes. » (RG-20) (donneur d'ordre).
- 01/12/2026 — Impact complété : formulaire de saisie du ratio de division (RG-09), signalé par le lead-tech.
- 01/12/2026 — Seuil de 10 000 lignes : l'en-tête est compté (RG-20) (donneur d'ordre, « Je valide »).
- 01/12/2026 — Fichier trop volumineux refusé avant toute vérification de son contenu, avec le message de RG-20 (donneur d'ordre, « Je valide »).
- 01/12/2026 — Proposition validée : « Je valide » (donneur d'ordre).
- 01/12/2026 — Révision après validation : 8 écarts fonctionnels (E1 à E8) signalés par le développeur lors de la planification ; statut repassé à BROUILLON, à revalider.
- 01/12/2026 — E1 : motifs de refus précis (RG-21) ; un dividende sans montant est refusé avec « montant en euros manquant » (RG-03) (donneur d'ordre).
- 01/12/2026 — E2 : aucun fichier choisi : « Choisissez un fichier à importer. » (RG-22) — choix délégué à l'analyste (« Pour les messages je laisse l'analyste choisir »).
- 01/12/2026 — E3 : « Total investi » = achats + transferts entrants, « Total perçu » = ventes + dividendes (RG-23) ; « Total portefeuille » affiche les totaux et la valeur actuelle (RG-15) (donneur d'ordre).
- 01/12/2026 — E4 : division sans ratio : quantité sans la division suivie de « (division à renseigner) », valeur actuelle vide, performance « — » (RG-09, RG-11) (donneur d'ordre).
- 01/12/2026 — E5 : formulaire du ratio : « Nombre d'actions obtenues pour 1 action », « Enregistrer », « Ratio de division enregistré. », « Le ratio doit être un nombre strictement positif. » ; décimaux et < 1 acceptés ; modifiable et effaçable (RG-24) (donneur d'ordre).
- 01/12/2026 — E6 : libellés et cases vides de l'historique (RG-25) — choix délégué à l'analyste (« Pour les messages je laisse l'analyste choisir »).
- 01/12/2026 — E7 : tri secondaire par nom d'instrument dans l'ordre alphabétique (RG-26) ; règle de tri sortie de RG-08 (donneur d'ordre : « ok pour le tri par nom et 5 242 880 »).
- 01/12/2026 — E8 : 5 Mo = 5 242 880 octets (RG-20) (donneur d'ordre : « ok pour le tri par nom et 5 242 880 »).
- 01/12/2026 — Proposition révisée revalidée : « Je revalide » (donneur d'ordre).
- 01/12/2026 — Révision à l'implémentation : statut repassé à BROUILLON, à revalider.
- 01/12/2026 — E9 : toutes les lignes soldées → « Valeur actuelle » du « Total portefeuille » vide (RG-27, totaux sortis de RG-15) (donneur d'ordre).
- 01/12/2026 — E10 : « ID d'opération » vide dans l'export « Opérations » → fichier refusé, motif « ID d'opération manquant » (RG-03, RG-21) (donneur d'ordre).
- 01/12/2026 — Choix du développeur retenus tels quels (donneur d'ordre) : ligne « Valeur actuelle » de l'historique avec quantité détenue, cours en euros et montant (RG-14) ; quantité d'une vente affichée négative (RG-25) ; colonnes supplémentaires d'un export ignorées (RG-01) ; même ID d'opération deux fois dans un fichier → la seconde « déjà présente » (RG-04) ; montant illisible → « montant en euros manquant » (RG-21).
- 01/12/2026 — RG-03 reformulée pour renvoyer à la liste des défauts de RG-21 (longueur de texte), sans changement de comportement.
- 01/12/2026 — Proposition révisée au round 6 revalidée : « Je revalide » (donneur d'ordre).
- 01/12/2026 — Révision après contrôle (itération 1) : statut repassé à BROUILLON, à revalider.
- 01/12/2026 — Résumé en tête de la page d'historique (instrument, code ISIN, statut, quantité détenue, performance annualisée) conservé (RG-28) (donneur d'ordre : « Garder »).
- 01/12/2026 — Limite d'envoi ramenée à 2 Mo, « limiter les envois à 2mo » (donneur d'ordre) ; 2 Mo = 2 097 152 octets par cohérence avec E8 ; message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » (RG-20). Remplace QT-8 et E8 sur la valeur de la limite.
- 01/12/2026 — Cellule trop longue : fichier refusé avec motif (RG-29) (donneur d'ordre) ; longueurs maximales (code ISIN 12, ID d'opération 32, symbole 32, nom d'instrument 255) et libellés des motifs choisis par l'analyste (« Pour les messages je laisse l'analyste choisir »).
- 01/12/2026 — Formulaire expiré (jeton de sécurité invalide) : message « La page a expiré : rechargez-la puis recommencez. » pour l'import, la saisie du ratio et l'actualisation des cours — libellé choisi par l'analyste (délégation des messages).
- 01/12/2026 — Ratio qui vaut 0 une fois arrondi à 6 décimales : refusé avec le message existant de RG-24 (application de la règle « nombre strictement positif », sans nouveau message).
- 01/12/2026 — Ratio saisi avec plus de 6 décimales : arrondi à 6 décimales, ex. 1,23456789 enregistré 1,234568 (RG-24) (donneur d'ordre : « Arrondi à 6 décimales »).
- 01/12/2026 — Proposition révisée après contrôle revalidée : « Je revalide » (donneur d'ordre).
