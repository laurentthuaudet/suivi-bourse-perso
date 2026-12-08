# Recette métier — Consulter les opérations d'un import

Ce guide vous permet de vérifier vous-même, dans l'application, le nouveau panneau d'un import. Comptez environ 30 minutes. Pour chaque scénario, notez OK ou KO dans le tableau « Résultats » en fin de document, avec un commentaire si besoin.

## Préparer

1. Ouvrir un terminal dans le dossier du projet, sur la branche `feat/consulter-operations-import`.
2. Mettre la base à jour (ajoute la conservation des opérations ignorées, sans toucher à vos données) :
   ```
   php bin/console doctrine:migrations:migrate -n
   ```
3. Lancer l'application :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
4. Ouvrir http://127.0.0.1:8000 dans le navigateur, puis cliquer sur « Imports » dans le menu.

**Vos données** : la base contient vos 4 imports, faits avant ce changement. L'application n'a donc pas gardé le détail de leurs opérations ignorées, seulement leur nombre. Pour voir un import qui affiche ce détail, le scénario 5 vous fait réimporter un fichier que vous avez déjà importé.

**Fichier à importer** : l'un de vos exports déjà importés, de préférence le plus gros. Par exemple `Trades_00000000_2021-01-01_2026-11-01.xlsx` dans le dossier `.exemple` du projet, s'il fait partie de vos 4 imports.

**Sans effet sur vos opérations** : toutes les opérations d'un fichier déjà importé sont reconnues comme déjà présentes et ignorées. Le réimport n'ajoute donc aucune opération et ne modifie ni vos exclusions, ni vos ratios de division, ni vos lignes. Il crée seulement une nouvelle ligne dans la page « Imports », avec 0 opération importée. Le scénario 8 vous la fait supprimer : la suppression ne retire aucune opération ni aucune ligne, puisque cet import n'en a créé aucune.

## Scénarios

### 1. Ouvrir le panneau d'un import

1. Dans la page « Imports », cliquer sur le nom d'un fichier.
2. Fermer le panneau avec « × ». Cliquer cette fois sur la date ou sur un nombre de la même ligne du tableau.
3. Fermer le panneau. Cliquer sur « Supprimer » dans une ligne, puis sur « Annuler ».
4. Essayer de sélectionner à la souris le texte d'une ligne du tableau, par exemple le nom de l'export.

**Résultat attendu**
- Étapes 1 et 2 : le même panneau s'ouvre à droite, par-dessus la page « Imports », qui reste visible derrière mais estompée (RG-130, CA « Ouverture du panneau »). Dans le menu, « Imports » reste signalé (RG-65).
- Étape 3 : seule la boîte « Supprimer un import » s'ouvre, sans panneau. « Annuler » ne supprime rien (RG-130, CA « Clic sur « Supprimer » » ; RG-45).
- Étape 4 : la sélection de texte n'ouvre rien.

### 2. En-tête du panneau

1. Ouvrir le panneau d'un de vos imports.
2. Comparer l'en-tête avec la ligne de cet import dans la page « Imports ».

**Résultat attendu**
- En tête : le nom du fichier, puis « Opérations · Importé le JJ/MM/AAAA HH:MM » ou « Opérations sur titres · Importé le … », à l'heure de Paris (RG-131).
- Puis « <n> opération(s) importée(s), <i> déjà présente(s) ignorée(s). », avec les mêmes nombres que les colonnes de la page « Imports » (RG-131).
- Si une opération de cet import est exclue du calcul : la ligne « Opération(s) exclue(s) du calcul : <e>. » ; sinon cette ligne n'apparaît pas (RG-131, CA « Import avec une opération exclue »).
- Le bouton « × » (Fermer) en haut.

### 3. Opérations importées

1. Ouvrir le panneau de votre import « Opérations » le plus fourni.
2. Parcourir la section « Opérations importées ».
3. Facultatif, si aucune de vos opérations n'est exclue : dans la page « Lignes », ouvrir une ligne, cliquer sur « Exclure » pour une de ses opérations, rouvrir le panneau de l'import qui l'a créée, puis revenir la réintégrer.

**Résultat attendu**
- Un seul tableau, toutes lignes mélangées, par date croissante. Colonnes : « Date », « Instrument », « Opération », « Quantité », « Montant », « Calcul » (RG-132).
- Instrument : le nom actuel de la ligne, et son code ISIN en dessous, sans symbole (RG-132).
- Libellés, quantités et montants comme dans le panneau d'une ligne : « Achat », « Vente » (quantité négative, par exemple « -30 »), « Transfert entrant », « Dividende » (sans quantité), « Division d'actions (ratio …) » (sans quantité ni montant). Les montants sont signés et colorés (RG-132, CA « Import de deux lignes »).
- Une opération exclue affiche « Exclue du calcul » dans la colonne « Calcul » et son montant sans couleur. Aucun bouton « Réintégrer » n'apparaît. La case « Calcul » est vide pour les autres opérations (RG-133, CA « Dividende exclu »).
- Étape 3 : l'en-tête compte l'opération exclue. Après la réintégration, tout revient comme avant.

### 4. Import fait avant ce changement

1. Ouvrir le panneau d'un de vos 4 imports dont la colonne « Opérations ignorées » est supérieure à 0.
2. Ouvrir ensuite celui d'un import qui n'a ignoré aucune opération, s'il y en a un.

**Résultat attendu**
- Étape 1 : sous « Opérations ignorées », le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », puis « Le détail des opérations ignorées n'a pas été conservé pour cet import, antérieur à leur affichage. », sans tableau (RG-135, CA « Import antérieur avec 9 opérations ignorées »).
- Étape 2 : seulement « Aucune opération ignorée. », sans l'explication précédente (RG-136).
- Si un import n'a créé aucune opération : « Aucune opération importée par ce fichier. » sous « Opérations importées » (RG-136).

### 5. Import récent avec des opérations ignorées (réimport)

1. Dans la page « Lignes », cliquer sur « Importer », choisir le fichier indiqué dans « Préparer », puis valider.
2. Aller dans la page « Imports » et ouvrir le panneau de ce nouvel import, le plus récent.
3. Noter l'adresse affichée par le navigateur. Elle sert au scénario 8.

**Résultat attendu**
- Étape 1 : le message « 0 opération(s) importée(s), <n> déjà présente(s) ignorée(s). » s'affiche. Vos lignes et leurs chiffres sont inchangés (RG-04).
- Étape 2 : « Aucune opération importée par ce fichier. » sous « Opérations importées » (RG-136, CA « Fichier entièrement déjà importé »).
- Sous « Opérations ignorées » : le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. », puis un tableau de toutes les opérations du fichier, autant que le nombre de la colonne « Opérations ignorées » (RG-134, CA « Ré-import partiel »).
- Ces opérations sont affichées telles qu'écrites dans le fichier : date, nom et code ISIN du fichier, opération, quantité, montant. Les montants sont signés et sans couleur. Il n'y a pas de colonne « Calcul ». Le tri est par date croissante (RG-134).

### 6. Fermer le panneau

1. Faire défiler un peu la page « Imports », puis ouvrir un panneau.
2. Le fermer par « × ». Le rouvrir, le fermer par la touche Échap. Le rouvrir, le fermer d'un clic sur la page estompée à gauche. Le rouvrir, le fermer avec la flèche « page précédente » du navigateur.
3. Après la dernière fermeture, cliquer encore une fois sur « page précédente ».

**Résultat attendu**
- Les quatre fermetures ont le même effet : la page « Imports » réapparaît à la même position. La sélection clavier (cadre de mise en évidence) est sur le nom du fichier qui avait été ouvert (RG-137, CA « Fermeture par la touche Échap »).
- Étape 3 : retour à la page qui précédait la page « Imports », sans rouvrir le panneau (RG-137).

### 7. Adresse du panneau

1. Ouvrir le panneau d'un import, puis recharger la page (touche F5).
2. Copier l'adresse, la coller dans un nouvel onglet.

**Résultat attendu**
- Dans les deux cas, la page « Imports » s'affiche avec le panneau du même import ouvert par-dessus, et « Imports » signalé dans le menu (RG-138, CA « Rechargement avec le panneau ouvert » ; RG-65).

### 8. Supprimer le réimport, puis rouvrir son adresse

1. Dans la page « Imports », cliquer sur « Supprimer » pour l'import du scénario 5, puis sur « Confirmer la suppression ».
2. Coller dans la barre d'adresse l'adresse notée au scénario 5, puis valider.

**Résultat attendu**
- Étape 1 : la confirmation annonce « Seront supprimés : 0 opération(s), 0 ratio(s) de division saisi(s) et 0 ligne(s) sans autre opération. » Après confirmation, le message est « Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s). » Vos autres imports, vos lignes, vos exclusions et vos ratios sont inchangés (RG-31, RG-32).
- Étape 2 : la page « Imports » s'affiche sans panneau, avec le message « Cet import n'existe plus. Consultez la liste des imports. » Rien n'est modifié (RG-140, CA « Panneau rechargé après suppression »).

### 9. Clavier, lecture seule et page bloquée derrière

1. Dans la page « Imports », appuyer plusieurs fois sur la touche Tab.
2. Quand le nom d'un fichier est mis en évidence, appuyer sur Entrée.
3. Appuyer plusieurs fois sur Tab dans le panneau.
4. Parcourir tout le panneau d'un gros import : faire défiler son contenu, puis faire tourner la molette de la souris au-dessus de la page estompée, à gauche.

**Résultat attendu**
- Étape 1 : dans chaque ligne du tableau, seuls le nom du fichier et « Supprimer » sont atteints (RG-130).
- Étape 2 : le panneau s'ouvre, la sélection est sur le bouton « × » (RG-130).
- Étape 3 : la sélection reste dans le panneau, sans revenir à la page derrière (RG-130).
- Étape 4 : le contenu défile dans le panneau, l'en-tête et « × » restant visibles. La page derrière ne défile pas. Le panneau ne contient aucun bouton « Exclure », « Réintégrer », « Saisir le ratio », « Modifier le ratio » ni « Supprimer » (RG-130).

### 10. Écran de téléphone et thème sombre

1. Réduire la fenêtre du navigateur à sa largeur minimale, ou utiliser le mode téléphone du navigateur (touche F12, puis l'icône téléphone), et ouvrir un panneau.
2. Passer le système (ou le navigateur) en thème sombre, puis rouvrir un panneau.

**Résultat attendu**
- Étape 1 : le panneau occupe toute la largeur, sans défilement horizontal de la page. Les tableaux défilent dans leur cadre. Un nom de fichier long passe à la ligne (RG-130, RG-131, RG-67).
- Étape 2 : tous les textes du panneau restent bien lisibles (RG-68).

### 11. Page « Lignes » : le panneau d'une ligne n'a pas régressé

1. Aller dans la page « Lignes » et ouvrir le panneau d'une ligne.
2. Faire tourner la molette de la souris au-dessus de la liste estompée, à gauche.
3. Faire défiler le contenu du panneau, puis le fermer par Échap.

**Résultat attendu**
- Étape 2 (nouveau) : la liste derrière ne défile plus. Avant ce changement, elle défilait.
- Étape 3 : le panneau défile normalement. À la fermeture, la liste est à la même position, la sélection est sur le nom de la ligne, et rien d'autre n'a changé (RG-79, RG-65).

### 12. Points à juger

1. **Temps d'affichage d'un gros import** : ouvrir le panneau de votre plus gros import, puis noter le temps d'affichage. Pour information, un fichier de 10 000 opérations, le maximum accepté, met environ 3 secondes. Tout est affiché d'un coup, sans pages (choix de la proposition).
2. **Léger décalage de la page estompée** : à l'ouverture d'un panneau, que ce soit sur la page « Imports » ou « Lignes », observer la page derrière. Sous Windows, elle peut se décaler d'environ un demi-centimètre vers la droite, puis revenir à la fermeture. Cela vient de la disparition de la barre de défilement pendant que la page est bloquée. Ce décalage peut être supprimé.

**Résultat attendu** : vous jugez si ce temps d'affichage et ce décalage vous conviennent. Indiquez dans le commentaire si vous souhaitez supprimer le décalage.

## Choix par défaut

Ces choix ont été faits à votre place et acceptés à la validation. Vous pouvez encore en refuser un.

- RG-130 — Le panneau s'ouvre par un clic sur le nom du fichier ou n'importe où sur la ligne. « Supprimer » ne fait que supprimer.
- RG-130 — Panneau à droite sur toute la hauteur, sur toute la largeur sur téléphone, comme celui d'une ligne.
- RG-130 — Pas de lien du panneau d'un import vers le panneau d'une ligne.
- RG-131 — Titre du panneau : le nom du fichier.
- RG-131 — Résumé repris mot pour mot du message de fin d'import. Le nombre d'opérations exclues est présenté comme dans la confirmation de suppression.
- RG-132 — Colonnes limitées à date, instrument, opération, quantité, montant, plus « Calcul ». Pas de colonne « Cours ».
- RG-132 — Un seul tableau par section, toutes lignes mélangées, par date croissante puis dans l'ordre du fichier.
- RG-132 — Instrument : nom actuel de la ligne et code ISIN, sans symbole.
- RG-133 — Case « Calcul » vide pour une opération comptée, « Exclue du calcul » sinon.
- RG-134 — Opérations ignorées dans une section à part, après les opérations importées.
- RG-134 — Instrument d'une opération ignorée : nom et code ISIN du fichier.
- RG-134 — Montants des opérations ignorées sans couleur.
- RG-134 — Une opération ignorée reste listée même si l'opération déjà présente a été supprimée depuis.
- RG-132 / RG-134 — Tout est affiché d'un coup, sans pages (10 000 opérations au plus par fichier).
- RG-137 — Fermeture aussi par un clic hors du panneau.
- RG-140 — Import qui n'existe plus : retour à la page « Imports » avec un message, sans page d'erreur.

Aucun choix n'a été ajouté depuis la validation. Le décalage décrit au scénario 12 reste à trancher par vous.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Ouvrir le panneau d'un import | OK | |
| 2. En-tête du panneau | OK | |
| 3. Opérations importées | OK | |
| 4. Import fait avant ce changement | OK | |
| 5. Import récent avec des opérations ignorées | OK | |
| 6. Fermer le panneau | OK | |
| 7. Adresse du panneau | OK | |
| 8. Supprimer le réimport, puis rouvrir son adresse | OK | |
| 9. Clavier, lecture seule et page bloquée derrière | OK | |
| 10. Écran de téléphone et thème sombre | OK | |
| 11. Page « Lignes » : le panneau d'une ligne n'a pas régressé | OK | |
| 12. Points à juger (temps d'affichage, décalage) | OK | Temps d'affichage (C4) accepté tel quel. Décalage de la page estompée (C8) à supprimer : corrigé après la recette. |

**Verdict du donneur d'ordre (08/12/2026)** : « Tout ok. Pour les points à juger, le temps d'affichage est accepté tel quel. Le décalage est à supprimer par contre »
