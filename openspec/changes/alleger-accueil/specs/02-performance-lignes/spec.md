# Spec Delta

## ADDED Requirements

### Requirement: RG-244 Argent net engagé du portefeuille
Le chiffre clé « Argent net engagé » SHALL être le chiffre clé « Total investi » moins le chiffre clé « Total perçu » (RG-27), toutes lignes confondues, détenues et soldées : l'argent sorti pour acheter et pas encore revenu. Il est affiché en euros avec 2 décimales, sans couleur, suivi de « Total investi moins total perçu ». Il est toujours calculable et peut être négatif.

#### Scenario: Une ligne soldée et une ligne détenue
- **WHEN** la ligne Alpha a un achat de 1 000,00 € et une vente totale de 1 500,00 €, et la ligne Beta un achat de 2 000,00 € et un dividende de 100,00 €
- **THEN** le chiffre clé « Argent net engagé » affiche « 1 400,00 € »

#### Scenario: Plus d'argent revenu que d'argent sorti
- **WHEN** les seules opérations sont un achat de 1 000,00 € et une vente de 1 500,00 €
- **THEN** le chiffre clé « Argent net engagé » affiche « -500,00 € », sans couleur

### Requirement: RG-245 Message des lignes à corriger
Lorsqu'au moins une ligne a un motif (RG-246), la liste des lignes SHALL afficher au-dessus des chiffres clés « <n> lignes demandent votre intervention. Leurs chiffres et ceux du portefeuille peuvent être inexacts ou absents. », au singulier « 1 ligne demande votre intervention. Ses chiffres et ceux du portefeuille peuvent être inexacts ou absents. » Le message n'a pas de bouton pour le fermer : il disparaît quand plus aucune ligne n'a de motif.

#### Scenario: Deux lignes concernées
- **WHEN** la ligne Alpha a un événement de titres en attente, la division de NVIDIA Corp. n'a pas de ratio et l'utilisateur ouvre la liste des lignes
- **THEN** « 2 lignes demandent votre intervention. Leurs chiffres et ceux du portefeuille peuvent être inexacts ou absents. » est affiché au-dessus des chiffres clés

#### Scenario: Dernière ligne corrigée
- **WHEN** NVIDIA Corp. est la seule ligne concernée et l'utilisateur enregistre le ratio de sa division, puis ferme le panneau
- **THEN** la liste des lignes n'affiche plus le message

### Requirement: RG-246 Motifs d'intervention sur une ligne
Sous ce message, chaque ligne concernée SHALL être présentée par « <instrument> : <motifs> », séparés par « ; », dans cet ordre : « <n> événement(s) de titres non pris en compte » (RG-223), « division à renseigner » (RG-09), « nombre d'actions à vérifier » (RG-231), « plus d'actions vendues que détenues » (RG-247), « division du <date> absente de vos opérations » (RG-249) et, pour une ligne détenue, « aucun cours connu » (RG-11).

#### Scenario: Ligne avec deux motifs
- **WHEN** la ligne détenue Alpha a un événement de titres en attente et aucun cours connu
- **THEN** le message affiche « Alpha : 1 événement de titres non pris en compte ; aucun cours connu »

#### Scenario: Opération exclue
- **WHEN** la ligne Sanofi a un dividende exclu du calcul et aucun motif
- **THEN** Sanofi ne figure pas dans le message

### Requirement: RG-247 Plus d'actions vendues que détenues
Une ligne à laquelle il manque au moins 0,01 action, c'est-à-dire dont la quantité détenue (RG-09) est inférieure ou égale à -0,01, SHALL avoir le motif « plus d'actions vendues que détenues », sauf si elle a déjà un événement de titres en attente, une division sans ratio ou un nombre d'actions à vérifier, qui peuvent en être la cause.

#### Scenario: Achat jamais importé
- **WHEN** la ligne Alpha n'a qu'une vente de 600 actions
- **THEN** le message affiche « Alpha : plus d'actions vendues que détenues » et la ligne garde le statut « Soldée »

### Requirement: RG-248 Accès à une ligne à corriger
Dans le message de RG-245, le nom de chaque instrument SHALL ouvrir le panneau de la ligne, comme dans le tableau (RG-79, RG-82). Par exception à RG-80, à la fermeture du panneau, la sélection clavier revient sur ce nom dans le message, déplié si besoin (RG-250), ou, si la ligne n'y figure plus, sur son nom dans le tableau ; si la recherche masque la ligne, sur le champ « Rechercher une ligne ».

#### Scenario: Ouvrir une ligne masquée par la recherche
- **WHEN** la recherche « sanofi » est active et l'utilisateur clique sur « Alpha » dans le message
- **THEN** le panneau d'Alpha s'affiche par-dessus la liste, qui reste filtrée sur Sanofi

### Requirement: RG-249 Division des cours en ligne absente des opérations signalée
Une ligne détenue dont la frise signale une division présente dans les cours en ligne mais absente des opérations (RG-189) SHALL avoir le motif « division du <date> absente de vos opérations », à la même date, sauf si elle a déjà un événement de titres en attente.

#### Scenario: Division manquante dans l'export
- **WHEN** la source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne, toujours détenue, n'a aucune division d'actions
- **THEN** le message affiche « NVIDIA Corp. : division du 10/06/2024 absente de vos opérations »

### Requirement: RG-250 Nombreuses lignes à corriger
Au-delà de 5 lignes concernées, le message SHALL n'afficher d'abord que les 5 premières, suivies d'un bouton « Afficher les <k> autres lignes », ou « Afficher l'autre ligne » s'il n'en reste qu'une. Un clic montre toutes les lignes sans rechargement ; le bouton disparaît et la sélection clavier passe sur le nom de la sixième. Les lignes détenues viennent avant les lignes soldées ; dans chaque groupe, elles sont triées par nom d'instrument, puis par code ISIN.

#### Scenario: Douze lignes concernées
- **WHEN** 12 lignes ont un motif et l'utilisateur ouvre la liste des lignes
- **THEN** le message annonce 12 lignes, en présente 5 et propose « Afficher les 7 autres lignes »

### Requirement: RG-251 Message déplié conservé
Une fois toutes les lignes du message affichées (RG-250), elles SHALL le rester tant que l'utilisateur reste sur la liste des lignes : ouverture, saisie et fermeture d'un panneau, « Actualiser les cours », « Importer », tri, recherche et rechargement compris. Le message est de nouveau limité à 5 lignes quand l'utilisateur revient d'une autre page du menu ou clique sur « Lignes ».

#### Scenario: Corriger les lignes l'une après l'autre
- **WHEN** 12 lignes ont un motif, l'utilisateur les affiche toutes, ouvre la huitième, corrige son seul motif et ferme le panneau
- **THEN** le message présente les 11 lignes restantes, sans bouton « Afficher les 6 autres lignes »

### Requirement: RG-76 Chiffres clés et message indépendants de la recherche
Les sept chiffres clés (RG-61), la date des derniers cours (RG-63), les mentions « Cours du <date> » (RG-64) et le message des lignes à corriger (RG-245) SHALL toujours être calculés sur toutes les lignes du portefeuille, quelle que soit la recherche en cours.

#### Scenario: Recherche sur une seule ligne
- **WHEN** l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée
- **THEN** les sept chiffres clés affichent les mêmes valeurs qu'avant la recherche

#### Scenario: Message pendant une recherche
- **WHEN** la ligne Alpha a un événement de titres en attente, l'utilisateur recherche « sanofi » et seule la ligne Sanofi est affichée dans le tableau
- **THEN** le message des lignes à corriger présente toujours Alpha

## MODIFIED Requirements

### Requirement: RG-61 Chiffres clés du portefeuille
Lorsqu'il existe au moins une ligne, la liste des lignes SHALL afficher au-dessus du tableau sept chiffres clés, dans cet ordre : « Total investi », « Total perçu » (RG-27), « Argent net engagé » (RG-244), « Valeur actuelle » (RG-27), « Gain total » (RG-60), « Performance annualisée » (RG-15, RG-19) et « CW8 à flux identiques » (RG-105, RG-108).

#### Scenario: Ouverture de la liste
- **WHEN** l'utilisateur ouvre la liste des lignes avec au moins une ligne
- **THEN** les sept chiffres clés sont affichés au-dessus du tableau, qui n'a pas de ligne de total

### Requirement: RG-223 Événement de titres en attente
Un événement de titres (RG-216) SHALL être en attente tant qu'il n'est ni exclu du calcul (RG-93), ni pourvu d'un effet saisi (RG-224), ni marqué comme traité (RG-232). Seul un événement en attente est signalé comme non pris en compte (RG-219, RG-220, RG-246).

#### Scenario: Deux événements dont un traité
- **WHEN** la ligne Alpha a un « Regroupement d'actions » sans effet saisi et une « Place boursière » marquée comme traitée
- **THEN** « · 1 événement de titres non pris en compte » est affiché sous « Alpha » dans la liste des lignes

### Requirement: RG-237 Effet comparé aux divisions des cours en ligne
Pour RG-187 à RG-189, un événement dont l'effet change le nombre d'actions du même titre SHALL compter comme une division d'actions. Il concorde avec une division publiée à 7 jours près si la quantité détenue avant, multipliée par le ratio publié, donne le nombre saisi à moins d'une action près ; ce ratio publié est alors utilisé. Sans concordance, le texte de RG-188 commence par « <événement> du <date> » au lieu de « Division d'actions du <date> ».

#### Scenario: Regroupement à 7 pour 1 avec rompus
- **WHEN** un regroupement du 03/03/2025 remplace 1 000 actions par 142 et la source publie le même jour une division de ratio 0,142857
- **THEN** la courbe de la valeur de la ligne est tracée, sans saut dû au regroupement ni message

## REMOVED Requirements

### Requirement: RG-196 Frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-197 Périodes de détention du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-198 Points des opérations sur la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-199 Infobulle d'un point de la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-200 Argent net engagé du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Le chiffre clé « Argent net engagé » (RG-244) donne le montant actuel pour tout le portefeuille, sans remise à zéro par période ni ligne écartée.

### Requirement: RG-201 Valeur du portefeuille sur la frise
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Le chiffre clé « Valeur actuelle » (RG-27) garde la valeur du jour ; son évolution dans le temps n'est plus affichée que ligne par ligne (RG-177).

### Requirement: RG-202 Placement CW8 sur la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Le chiffre clé « CW8 à flux identiques » (RG-105) garde la comparaison du portefeuille au CW8 ; la frise de chaque ligne garde sa courbe (RG-170).

### Requirement: RG-203 Fin d'une période du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-204 Lignes écartées des courbes du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-205 Messages des lignes écartées
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: La raison d'une valeur non tracée reste affichée sous la frise de la ligne (RG-178, RG-179, RG-188, RG-236).

### Requirement: RG-206 Placement CW8 du portefeuille non tracé
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-207 Valeur actuelle sur la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Le chiffre clé « Valeur actuelle » (RG-27) garde la valeur du jour ; son évolution dans le temps n'est plus affichée que ligne par ligne (RG-177).

### Requirement: RG-208 Infobulle des courbes du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-209 Frise du portefeuille sans flux retenu
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-210 Frise du portefeuille sans période de détention
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-211 Frise du portefeuille indisponible
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-212 Légende de la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. La frise de chaque ligne reste dans son panneau (RG-166).

### Requirement: RG-213 Division des cours en ligne absente des opérations d'une ligne du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: L'alerte passe dans le message des lignes à corriger pour une ligne détenue (RG-249) et reste sous la frise de la ligne (RG-189).

### Requirement: RG-222 Infobulle d'un événement sur la frise du portefeuille
**Reason**: La frise du portefeuille est supprimée de la liste des lignes : elle n'est pas lisible avec toutes les opérations.
**Migration**: Aucune. L'infobulle de la frise de la ligne reste décrite par RG-168.

### Requirement: RG-76 Chiffres clés indépendants de la recherche
**Reason**: Le scénario « Frise pendant une recherche » n'a plus d'objet sans la frise du portefeuille.
**Migration**: RG-76 est réécrite sous le titre « Chiffres clés et message indépendants de la recherche », avec le même numéro.
