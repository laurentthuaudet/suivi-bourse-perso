# Consulter les opérations d'un import

**Statut : VALIDÉE le 08/12/2026**

## Why

La page « Imports » ne donne, pour chaque fichier importé, que deux nombres : opérations importées et opérations ignorées. Pour décider de garder ou de supprimer un import, le donneur d'ordre doit aujourd'hui rouvrir le fichier du courtier. Il veut voir directement dans l'application ce que le fichier a réellement ajouté, et ce qu'il a ignoré ou qui est exclu du calcul.

## What Changes

- **Panneau d'un import**, sur le modèle du panneau d'une ligne : un clic sur le nom du fichier, ou n'importe où sur sa ligne du tableau sauf sur « Supprimer », l'ouvre par-dessus la page « Imports », estompée derrière lui. Il a sa propre adresse, une page de secours, et se ferme comme le panneau d'une ligne.
- **En-tête** : nom du fichier, export et date d'import, nombres d'opérations importées et ignorées, et d'opérations exclues du calcul s'il y en a.
- **Section « Opérations importées »** : les opérations que l'import a créées, avec la date, l'instrument (nom et code ISIN), l'opération, la quantité, le montant, et la mention « Exclue du calcul » pour une opération exclue.
- **Section « Opérations ignorées »** : les opérations du fichier ignorées parce que déjà présentes (RG-04), avec les mêmes informations, telles que lues dans le fichier. Ce détail est désormais conservé à chaque nouvel import et supprimé avec l'import ; pour les imports faits avant ce changement, seul le nombre est connu et un texte l'explique (pas de reprise).
- **Consultation seule** : le panneau n'a ni « Exclure », ni « Réintégrer », ni saisie de ratio, ni « Supprimer ». La suppression reste sur la page « Imports », inchangée.
- Le lien « Imports » du menu reste signalé quand le panneau d'un import est ouvert.
- Inchangés : la liste des imports (RG-30), la suppression (RG-31 à RG-35), l'import lui-même et ses messages, le panneau d'une ligne, tous les calculs.
- Hors périmètre : lien du panneau d'un import vers le panneau d'une ligne, exclusion ou réintégration depuis ce panneau, indication de l'import qui contenait déjà une opération ignorée, reprise du détail des opérations ignorées des imports anciens, téléchargement ou export du contenu du panneau, recherche ou tri dans le panneau.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : panneau d'un import (RG-130 à RG-140 ajoutées).
- `05-presentation` : menu commun, « Imports » signalé quand le panneau d'un import est ouvert (RG-65 modifiée).

## Impact

- **Constat sur l'existant** : aujourd'hui, un import ne conserve que le **nombre** d'opérations ignorées. Une opération ignorée n'est enregistrée nulle part : elle est comptée puis oubliée, et le fichier du courtier n'est pas gardé. Les opérations importées, elles, sont toutes conservées avec leur import, leur ligne, leur date, leur type, leur quantité, leur montant et leur exclusion éventuelle : la section « Opérations importées » ne demande aucune nouvelle donnée.
- **Schéma de données** : conserver désormais, pour chaque nouvel import, le détail de ses opérations ignorées tel que lu dans le fichier (date, code ISIN, nom de l'instrument, opération, quantité, montant, ordre dans le fichier), supprimé avec l'import (RG-32). Migration ajoutant ce stockage, réversible, sans perte ni altération des données existantes ; elle doit permettre de distinguer un import ancien (détail non conservé, RG-135) d'un import récent.
- **Reprise de données** : impossible pour les imports déjà faits, les fichiers n'étant pas conservés ; ils n'affichent que le nombre d'opérations ignorées (RG-135). Pour avoir le détail d'un import ancien, il faudrait le supprimer puis réimporter son fichier, ce qui fait perdre les exclusions et ratios saisis sur ses opérations (RG-99, RG-31) : l'application ne le propose pas.
- **Dépendance externe** : aucune.
- **Performance** : import légèrement plus long (enregistrement des opérations ignorées, au plus 10 000 par fichier, RG-20, du même ordre que l'enregistrement des opérations importées). Panneau : au plus 10 000 lignes de tableau au total pour un fichier, lues en une fois ; affichage plus lent pour un très gros fichier, acceptable pour un seul utilisateur.
- **Lead tech** : changement de schéma à risque faible ; `design.md` (stockage des opérations ignorées, réutilisation du panneau d'une ligne pour la page « Imports »).
- **Interface** : page « Imports » (nom du fichier cliquable, ligne cliquable, panneau par-dessus), nouveau contenu de panneau, page de secours, menu.
- **Tests** : tests fonctionnels du panneau et de l'import (détail des ignorées conservé) ; `composer test:navigateur` requis (ouverture et fermeture du panneau, clic sur la ligne, touche Échap, sélection clavier, écran de 360 pixels).

## Cas limites

- RG-130 — Clic sur le nom du fichier, ou sur une autre case de la ligne de l'import (date, export, nombres) : même panneau.
- RG-130 — Clic sur « Supprimer » : boîte de dialogue de suppression (RG-45), sans ouvrir le panneau.
- RG-130 — Sélection de texte dans la ligne de l'import : n'ouvre rien.
- RG-130 — Au clavier : le nom du fichier et « Supprimer » sont les seuls éléments de la ligne atteints avec la touche Tab ; Entrée sur le nom du fichier ouvre le panneau, la sélection clavier passe sur le bouton « Fermer » et la touche Tab ne quitte pas le panneau.
- RG-130 — Page « Imports » derrière : ni clic, ni défilement, ni sélection clavier possibles tant que le panneau est ouvert.
- RG-130 — Contenu plus haut que l'écran : il défile dans le panneau, l'en-tête et le bouton « Fermer » restant visibles.
- RG-130 — Écran de 360 pixels : le panneau occupe toute la largeur, sans défilement horizontal ; les tableaux défilent dans leur cadre (RG-67).
- RG-130 — Thème clair et sombre : tout texte du panneau lisible à 4,5 pour 1 (RG-68) ; la page estompée derrière en est exclue.
- RG-130 — Aucun bouton de modification dans le panneau : ni « Exclure », ni « Réintégrer », ni « Saisir le ratio » ou « Modifier le ratio », ni « Supprimer ».
- RG-130 — Ouvrir le panneau ne modifie rien : nombres de la page « Imports », exclusions, ratios et lignes inchangés.
- RG-130 — Application injoignable à l'ouverture : le panneau affiche « L'application ne répond pas. Rechargez la page. » ; erreur interne : « L'application a rencontré une erreur. Rechargez la page. » ; « Fermer » reste utilisable (comme RG-79).
- RG-130 — Un lecteur d'écran annonce l'ouverture du panneau avec le nom du fichier.
- RG-131 — Export « Opérations sur titres » importé le 02/12/2026 à 14:05, heure de Paris : « Opérations sur titres · Importé le 02/12/2026 14:05 ».
- RG-131 — Résumé repris de l'import : « 9 opération(s) importée(s), 0 déjà présente(s) ignorée(s). », mêmes nombres que les colonnes de la page « Imports ».
- RG-131 — Au moins une opération exclue : ligne « Opération(s) exclue(s) du calcul : <e>. » sous le résumé ; aucune exclue : pas de ligne.
- RG-131 — Nom de fichier long (255 caractères) : affiché en entier, renvoyé à la ligne, sans défilement horizontal.
- RG-131 — Deux imports du même nom de fichier : chacun ouvre son propre panneau, distingués par leur date d'import.
- RG-132 — Tri par date croissante ; à date égale, ordre des lignes du fichier.
- RG-132 — Opérations de plusieurs lignes mêlées dans un même tableau, dans l'ordre des dates.
- RG-132 — Instrument : nom actuel de la ligne (RG-05, RG-36) en première ligne, code ISIN seul en dessous, sans symbole.
- RG-132 — Libellés, quantité et montant comme dans le panneau d'une ligne (RG-25) : « Achat », « Vente », « Transfert entrant », « Dividende », « Division d'actions (ratio <r>) » ou « Division d'actions (ratio à renseigner) » ; vente de 30 actions « -30 » ; dividende sans quantité ; division sans quantité ni montant.
- RG-132 — Quantité décimale : même format que dans le panneau d'une ligne.
- RG-132 — Montant d'un transfert entrant : flux calculé à l'import (RG-07), en euros, signé.
- RG-132 — Montants signés et colorés comme dans les opérations importées d'une ligne (RG-25).
- RG-132 — Ratio saisi ou modifié sur le panneau de la ligne après l'import : le panneau de l'import affiche le ratio en cours à son ouverture.
- RG-132 — Ligne au nom changé depuis l'import (RG-36, RG-40) : nom actuel.
- RG-132 — Import de 10 000 opérations : toutes affichées, sans pagination.
- RG-133 — Opération exclue : montant sans couleur, case « Calcul » « Exclue du calcul », sans bouton ; opération non exclue : case « Calcul » vide.
- RG-133 — Opération exclue ou réintégrée dans un autre onglet : visible au rechargement du panneau.
- RG-133 — Division exclue sans ratio : « Division d'actions (ratio à renseigner) » et « Exclue du calcul ».
- RG-134 — Opération ignorée parce que son ID d'opération figure plus haut dans le même fichier : listée dans les opérations ignorées.
- RG-134 — Opération ignorée parce qu'elle avait été importée par un fichier précédent du même envoi (RG-54) : listée dans les opérations ignorées de cet import.
- RG-134 — Opérations sur titres identiques en partie déjà importées (RG-04) : autant de lignes ignorées que d'opérations ignorées (2 dividendes identiques dans le fichier, 1 déjà présent : 1 importé, 1 ignoré).
- RG-134 — Instrument : nom et code ISIN tels qu'écrits dans le fichier pour cette opération, même si la ligne porte aujourd'hui un autre nom.
- RG-134 — Division d'actions ignorée : « Division d'actions », sans ratio, quantité ni montant.
- RG-134 — Montants sans couleur, signés ; transfert entrant : montant calculé comme à l'import (RG-07).
- RG-134 — Tri par date croissante ; à date égale, ordre des lignes du fichier.
- RG-134 — Pas de colonne « Calcul » : une opération ignorée n'a jamais compté dans le calcul.
- RG-134 — L'opération déjà présente qui a provoqué l'ignorance a été supprimée depuis avec son import (RG-32, RG-34) : l'opération reste listée comme ignorée, le panneau décrit l'import tel qu'il s'est passé.
- RG-134 — Ligne supprimée depuis (RG-33) : l'opération ignorée reste listée avec le nom et le code ISIN du fichier.
- RG-134 — Suppression de l'import : le détail de ses opérations ignorées est supprimé avec lui ; il ne compte pas comme déjà importé (RG-04).
- RG-134 — Nombre d'opérations listées égal au nombre « Opérations ignorées » de la page « Imports ».
- RG-135 — Import fait avant ce changement avec au moins une opération ignorée : texte de RG-135 à la place du tableau, nombre repris de l'en-tête.
- RG-134 / RG-135 — Texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. » sous le titre « Opérations ignorées » dès que l'import a au moins une opération ignorée, au-dessus du tableau (RG-134) ou du texte de RG-135 ; absent quand la section affiche « Aucune opération ignorée. » (RG-136).
- RG-135 — Import fait avant ce changement sans opération ignorée : « Aucune opération ignorée. » (RG-136), pas le texte de RG-135.
- RG-136 — Import sans opération importée (fichier entièrement déjà présent) : « Aucune opération importée par ce fichier. » sous « Opérations importées », pas de tableau.
- RG-136 — Import sans opération ignorée : « Aucune opération ignorée. » sous « Opérations ignorées », pas de tableau.
- RG-137 — Fermeture par « × », la touche Échap, un clic hors du panneau ou la page précédente du navigateur : même résultat, page « Imports » à la même position.
- RG-137 — Après la fermeture, la sélection clavier est sur le nom du fichier de l'import dans la page « Imports ».
- RG-137 — Page précédente après ouverture puis fermeture : la page qui précédait la page « Imports », pas le panneau rouvert.
- RG-137 — Import supprimé dans un autre onglet pendant que le panneau est ouvert, puis fermeture : la page « Imports » affichée telle qu'elle était, à jour au rechargement.
- RG-138 — Rechargement avec le panneau ouvert : page « Imports » à jour avec le panneau du même import par-dessus.
- RG-138 — Adresse ouverte depuis un favori ou un autre onglet : page « Imports » avec le panneau ouvert.
- RG-139 — Panneau impossible à afficher : page de secours au même contenu ; « Fermer » ramène à la page « Imports » ; menu avec « Imports » signalé.
- RG-140 — Adresse du panneau d'un import supprimé, ou identifiant inconnu : page « Imports » sans panneau, avec le message de RG-140, rien n'est modifié.
- RG-140 — Clic sur un import supprimé dans un autre onglet depuis une page « Imports » restée affichée : même résultat.
- RG-65 — Panneau d'un import ouvert, ou sa page de secours : « Imports » signalé dans le menu.

## Choix par défaut

- RG-130 — Panneau ouvert par un clic sur le nom du fichier ou sur la ligne du tableau, comme pour une ligne (RG-113) ; « Supprimer » garde son seul effet.
- RG-130 — Panneau à droite, sur toute la hauteur, sur toute la largeur sur téléphone, comme celui d'une ligne.
- RG-130 — Pas de lien vers le panneau d'une ligne depuis le panneau d'un import.
- RG-131 — Titre du panneau : le nom du fichier, comme dans la colonne « Fichier ».
- RG-131 — Résumé repris mot pour mot du message de fin d'import (RG-01) ; nombre d'exclues repris de RG-99.
- RG-132 — Colonnes limitées à celles demandées (date, instrument, opération, quantité, montant), plus « Calcul » ; pas de colonne « Cours ».
- RG-132 — Un seul tableau par section, toutes lignes mêlées, trié par date croissante puis ordre du fichier, comme dans le panneau d'une ligne (RG-14).
- RG-132 — Instrument : nom actuel de la ligne et code ISIN, sans symbole.
- RG-133 — Case « Calcul » vide pour une opération incluse, « Exclue du calcul » sinon.
- RG-134 — Opérations ignorées dans une section séparée, après les opérations importées, plutôt que mêlées avec une mention.
- RG-134 — Instrument d'une opération ignorée : nom et code ISIN du fichier (l'opération n'est rattachée à aucune ligne).
- RG-134 — Montants des opérations ignorées sans couleur, comme une opération exclue (RG-96).
- RG-134 — Une opération ignorée reste listée même si l'opération déjà présente a été supprimée depuis : le panneau montre ce qui s'est passé à l'import.
- RG-132 / RG-134 — Tout est affiché, sans pagination (au plus 10 000 opérations par fichier, RG-20).
- RG-137 — Fermeture par clic hors du panneau, comme le panneau d'une ligne (pas de saisie à perdre).
- RG-140 — Import inexistant : retour à la page « Imports » avec un message, pas de page d'erreur, comme pour une ligne (RG-37).

## Questions ouvertes

Aucune.

## Décisions

- 08/12/2026 — Panneau d'un import en consultation seule, sur le modèle du panneau d'une ligne ; suppression inchangée sur la page « Imports » (donneur d'ordre, besoin).
- 08/12/2026 — Choix par défaut et wording ci-dessus (analyste).
- 08/12/2026 — Q1 : le détail des opérations ignorées est conservé pour chaque nouvel import (date, instrument, opération, quantité, montant, tels que lus dans le fichier) et supprimé avec l'import ; les imports antérieurs n'affichent que leur nombre d'opérations ignorées, avec une explication ; pas de reprise ni d'indication de l'import qui contenait déjà l'opération (donneur d'ordre).
- 08/12/2026 — Proposition validée, choix par défaut acceptés sans veto (donneur d'ordre).
- 08/12/2026 — Écart de wording relevé au développement : le texte « Déjà présentes lors de cet import : elles n'ont pas été ajoutées. » est gardé tel quel (déjà prévu par RG-134), affiché aussi au-dessus du texte de RG-135 pour un import ancien, absent si aucune opération ignorée ; RG-135 précisée (analyste, niveau 3).
