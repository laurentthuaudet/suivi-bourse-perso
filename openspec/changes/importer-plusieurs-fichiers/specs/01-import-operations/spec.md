# Spec Delta

## MODIFIED Requirements

### Requirement: RG-01 Import d'un export du courtier
L'application SHALL proposer un bouton « Importer » qui accepte un ou plusieurs (RG-51) fichiers Excel (.xlsx) d'export « Opérations » ou « Opérations sur titres », chacun reconnu à ses en-têtes de colonnes. Les opérations importées sont « Acheter », « Vendre », « Transfert entrant », « Dividende en espèces » et « Division d'actions ». Les colonnes supplémentaires d'un export sont ignorées.

#### Scenario: Import d'un export « Opérations »
- **WHEN** l'utilisateur importe un export « Opérations » contenant 9 opérations jamais importées
- **THEN** les 9 opérations sont enregistrées et le message « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-20 Fichier trop volumineux refusé
L'application MUST refuser, sans rien importer, un fichier de plus de 2 Mo (2 097 152 octets) ou de plus de 10 000 lignes, avec le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » Un envoi de plus de 8 Mo au total relève de RG-56.

#### Scenario: Fichier de 3 Mo
- **WHEN** l'utilisateur importe un fichier Excel de 3 Mo
- **THEN** le message « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-46 Import dans une boîte de dialogue
Le bouton « Importer » de la liste des lignes SHALL ouvrir une boîte de dialogue (RG-41) intitulée « Importer des exports », avec le champ de fichiers « Exports du courtier (.xlsx) », qui accepte un ou plusieurs fichiers, et un bouton « Importer » qui lance l'import.

#### Scenario: Import depuis la boîte de dialogue
- **WHEN** l'utilisateur ouvre la boîte de dialogue, choisit un export « Opérations » de 9 opérations jamais importées et clique sur « Importer »
- **THEN** la boîte de dialogue se ferme et la liste des lignes à jour affiche « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »

## ADDED Requirements

### Requirement: RG-51 Import de plusieurs fichiers
L'utilisateur SHALL pouvoir importer en un seul envoi plusieurs fichiers, des deux exports, mélangés ou non. Chaque fichier constitue un import distinct, présent sous son nom dans la page « Imports » (RG-30) et supprimable séparément (RG-32).

#### Scenario: Un fichier de chaque export
- **WHEN** l'utilisateur choisit « operations.xlsx » et « titres.xlsx », clique sur « Importer » et ouvre la page « Imports »
- **THEN** les deux fichiers y figurent, chacun avec son export, ses nombres d'opérations et un bouton « Supprimer »

### Requirement: RG-52 Un fichier refusé : aucun fichier importé
Si au moins un fichier de l'envoi est refusé, l'application MUST n'importer aucun des fichiers de l'envoi.

#### Scenario: Second fichier invalide
- **WHEN** l'utilisateur importe ensemble un export valide de 9 opérations et un export dont la ligne 4 est invalide
- **THEN** aucune opération n'est enregistrée et aucun import n'est ajouté à la page « Imports »

### Requirement: RG-53 Messages de refus de plusieurs fichiers
Lorsque l'envoi compte plusieurs fichiers, l'application SHALL afficher pour chaque fichier refusé « « <fichier> » — <message> », où <message> est celui prévu pour un fichier seul, puis, une seule fois, « Aucun des <n> fichiers choisis n'a été importé. », où <n> est le nombre de fichiers de l'envoi.

#### Scenario: Deux fichiers refusés sur trois
- **WHEN** l'utilisateur importe ensemble « a.xlsx », valide, « b.csv » et « c.xlsx », dont la ligne 4 a pour type d'opération « Coupon »
- **THEN** les messages « « b.csv » — Fichier non reconnu : seuls les exports « Opérations » et « Opérations sur titres » du courtier au format Excel sont acceptés. », « « c.xlsx » — Import refusé : ligne 4 du fichier, type d'opération « Coupon » inconnu. Aucune opération n'a été importée. » et « Aucun des 3 fichiers choisis n'a été importé. » sont affichés

### Requirement: RG-54 Ordre de traitement des fichiers
Les fichiers d'un envoi SHALL être traités l'un après l'autre, par date croissante de leur opération la plus récente, puis de leur opération la plus ancienne, puis par nom de fichier, quel que soit l'ordre dans lequel ils ont été choisis. Les opérations d'un fichier déjà traité comptent comme déjà importées (RG-04) pour les suivants.

#### Scenario: Opération présente dans deux fichiers
- **WHEN** l'utilisateur importe ensemble « 2025.xlsx », dont la dernière opération est du 15/12/2025, et « 2024.xlsx », dont la dernière est du 20/12/2024, avec une opération commune
- **THEN** l'opération commune est enregistrée une seule fois, dans l'import « 2024.xlsx », et comptée comme ignorée dans l'import « 2025.xlsx »

#### Scenario: Même opération la plus récente
- **WHEN** l'utilisateur importe ensemble « annee.xlsx », du 10/01/2025 au 15/12/2025, et « historique.xlsx », du 05/01/2021 au 15/12/2025, qui contient toutes les opérations de « annee.xlsx »
- **THEN** toutes les opérations sont enregistrées dans l'import « historique.xlsx » et celles de « annee.xlsx » sont comptées comme ignorées

### Requirement: RG-55 Trop de fichiers
L'application MUST refuser un envoi de plus de 15 fichiers, sans rien importer, avec le seul message « Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n'a été importée. »

#### Scenario: Vingt-cinq fichiers
- **WHEN** l'utilisateur importe 25 fichiers valides en un seul envoi
- **THEN** le message « Import refusé : plus de 15 fichiers choisis. Choisissez 15 fichiers au maximum. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-56 Envoi trop volumineux
L'application MUST refuser un envoi de plus de 8 Mo (8 388 608 octets) au total, fichiers et données de transmission compris, sans rien importer, avec le seul message « Import refusé : l'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n'a été importée. »

#### Scenario: Cinq fichiers de 1,9 Mo
- **WHEN** l'utilisateur importe ensemble 5 fichiers de 1,9 Mo
- **THEN** le message « Import refusé : l'envoi dépasse 8 Mo au total. Choisissez moins de fichiers, de 2 Mo au maximum chacun. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée

### Requirement: RG-57 Message de succès de plusieurs fichiers
Après l'import de plusieurs fichiers, l'application SHALL afficher un seul message, « <f> fichiers importés : <n> opération(s) importée(s), <i> déjà présente(s) ignorée(s). », où <f> est le nombre de fichiers de l'envoi, <n> et <i> les totaux de tous ces fichiers.

#### Scenario: Deux fichiers jamais importés
- **WHEN** l'utilisateur importe ensemble un export de 9 opérations et un export de 3 opérations sur titres, jamais importés
- **THEN** le message « 2 fichiers importés : 12 opération(s) importée(s), 0 déjà présente(s) ignorée(s). » est affiché

### Requirement: RG-58 Fichier mal reçu
L'application MUST refuser un fichier qu'elle n'a pas pu recevoir en entier ou conserver le temps de l'import, avec le message « Import refusé : le fichier n'a pas pu être reçu. Recommencez l'import. Aucune opération n'a été importée. »

#### Scenario: Fichier reçu en partie
- **WHEN** l'utilisateur importe un fichier dont l'application n'a reçu qu'une partie
- **THEN** le message « Import refusé : le fichier n'a pas pu être reçu. Recommencez l'import. Aucune opération n'a été importée. » est affiché et aucune opération n'est enregistrée
