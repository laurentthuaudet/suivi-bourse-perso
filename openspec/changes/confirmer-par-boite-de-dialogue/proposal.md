# Confirmer et saisir par boîte de dialogue

**Statut : VALIDÉE le 02/12/2026**

## Why

Confirmer la suppression d'un import oblige à quitter la page « Imports » pour une page dédiée, et les saisies sont dispersées dans les pages. Le donneur d'ordre veut des boîtes de dialogue plus agréables, d'une présentation commune réutilisable partout où il y en a besoin.

## What Changes

- Une boîte de dialogue commune sert à toutes les confirmations et saisies, actuelles et futures.
- La confirmation de suppression d'un import s'y affiche, au lieu d'une page.
- L'import d'un fichier et la saisie d'un ratio de division s'y font, au lieu d'un champ dans la page.
- Une saisie refusée laisse la boîte ouverte, avec le message d'erreur.
- Une page de secours existe si la boîte de dialogue ne peut pas s'afficher.

Les pages « Imports » et historique d'une ligne restent des pages de consultation ; seules les actions qu'elles portent s'ouvrent en boîte de dialogue, saisie du ratio comprise.

### Constats sur l'existant

| Écran ou action | Aujourd'hui | Ouvre une page ? |
|---|---|---|
| Supprimer un import (RG-31) | Page de confirmation dédiée | Oui |
| Saisir, modifier ou effacer un ratio (RG-24) | Champ dans l'historique de la ligne | Non |
| Importer un fichier (RG-01) | Champ et bouton sur la liste des lignes, un fichier à la fois | Non |
| Actualiser les cours (RG-16) | Bouton, sans saisie ni confirmation | Non |
| Messages de résultat | Bandeaux en haut de la page | Non |
| Page « Imports » (RG-30), historique d'une ligne (RG-14) | Pages de consultation ouvertes par un lien | Oui, pour consulter |

## Capabilities

### New Capabilities

- `04-boites-de-dialogue` : comportement commun des boîtes de dialogue (RG-41 à RG-44, RG-48 à RG-50).

### Modified Capabilities

- `01-import-operations` : suppression (RG-45) et import (RG-46) en boîte de dialogue ; RG-22 précisée.
- `02-performance-lignes` : saisie du ratio en boîte de dialogue (RG-47).

## Impact

- Page « Imports », liste des lignes, historique d'une ligne.
- Aucune donnée ni aucun calcul modifié. RG-24 et RG-30 à RG-38 restent inchangées ; les contrôles et messages des saisies aussi, sauf qu'une page expirée n'affiche plus que son propre message (RG-44).
- Exigence du donneur d'ordre : un seul composant réutilisable pour toutes les boîtes de dialogue. Sa réalisation relève du développeur.
- Défaut existant corrigé : au-delà de 8 Mo, l'import affiche un message en anglais au lieu du message de RG-20 (constaté en mémoire et à la lecture du code, pas par un envoi réel). RG-20 ne change pas.
- Vérification dans un navigateur : un outil de test gratuit, qui pilote Chrome, est installé sur le poste pour le développement seulement. Il est lancé à part, quand une boîte de dialogue change, et demande une remise à niveau après certaines mises à jour de Chrome.
- Une base de test séparée, `app_test_navigateur`, est créée. Les bases actuelles `app` et `app_test` ne sont pas touchées.
- Remplace le choix par défaut « Confirmation sur une page dédiée » de `supprimer-import-errone`.

## Cas limites

- RG-41 — Double clic sur un bouton d'ouverture : une seule boîte de dialogue.
- RG-41 — Ouverture pour un élément, annulation, puis ouverture pour un autre : seules les informations du second sont affichées.
- RG-41 — Contenu plus haut que la fenêtre ou nom de fichier très long : les boutons restent accessibles.
- RG-42 — « Annuler » ou touche Échap, pour chacune des trois boîtes : rien n'est enregistré ni supprimé.
- RG-42 — Valeur ou fichier choisi puis annulation : perdu ; à la réouverture, ratio enregistré et aucun fichier.
- RG-42 — Clic en dehors : la boîte reste ouverte, la saisie est conservée.
- RG-42 — Page rechargée ou retour arrière du navigateur, boîte ouverte, avant le clic sur le bouton de l'action : aucun effet ; la boîte est fermée quand la page est réaffichée.
- RG-43 — Contenu impossible à charger dans la boîte : la page de secours est ouverte.
- RG-43 — Page de secours, pour chacune des trois actions : mêmes contrôles, messages et effets ; « Annuler » revient à la page d'origine ; une erreur s'affiche sur la page de secours.
- RG-43 — Page de secours : RG-48 à RG-50 et les cas de double clic ne s'y appliquent pas. Une action envoyée deux fois ne crée aucune opération en double et ne supprime rien de plus (RG-04, RG-35) ; un import envoyé deux fois ajoute, comme aujourd'hui, un second import à 0 opération importée dans la page « Imports », et le message affiché peut être celui du second envoi.
- RG-43 — Application arrêtée ou en erreur au clic d'ouverture : la page d'erreur habituelle s'affiche, rien n'est enregistré ni supprimé.
- RG-44 — Ratio « abc », 0 ou négatif : boîte ouverte, valeur saisie conservée, ratio enregistré inchangé (RG-24).
- RG-44 — Fichier refusé (RG-02, RG-03, RG-20, RG-21, RG-29) ou taux de change indisponible (RG-07) : boîte ouverte avec le message existant, aucune opération importée, fichier à choisir de nouveau.
- RG-20, RG-44 — Envoi de plus de 8 Mo (limite totale du serveur) : message de RG-20 seul, dans la boîte comme sur la page de secours, session expirée ou non.
- RG-20, RG-44 — Fichier de plus de 2 Mo, envoi de 8 Mo au plus : message de RG-20 ; si la session a expiré, message de page expirée seul.
- RG-44 — Session expirée, ratio ou import : boîte ouverte, « La page a expiré : rechargez-la puis recommencez. », rien n'est enregistré.
- RG-22, RG-44 — Session expirée et aucun fichier choisi, fichier refusé ou ratio invalide : seul le message de page expirée est affiché, dans la boîte comme sur la page de secours.
- RG-41 — Double clic sur le bouton de l'action : une seule action, message de la première.
- RG-48 — Connexion impossible ou coupée, pour chacune des trois actions : boîte ouverte avec le message de RG-48.
- RG-48, RG-50 — Après le message : les boutons et la touche Échap fonctionnent de nouveau ; le fichier choisi ou la valeur saisie est conservé.
- RG-49 — « Annuler » ou Échap (une ou plusieurs fois) pendant le traitement : la boîte reste ouverte, l'action se poursuit et son résultat s'affiche.
- RG-49 — Import de plus de 10 secondes : aucun message d'échec, la boîte attend la réponse.
- RG-49 — Application figée : la boîte attend sans limite ; recharger la page permet d'en sortir.
- RG-49 — Page rechargée ou quittée pendant le traitement : l'action peut aboutir quand même ; une page ouverte une fois l'action terminée montre le résultat, avec ou sans le message de succès selon le moment. Un message affiché est celui de l'action réellement aboutie.
- RG-50 — Erreur interne, pour chacune des trois actions : boîte ouverte avec le message de RG-50, jamais la page d'erreur.
- RG-45 — Nombres et avertissement (RG-34) : ceux du moment du clic sur « Supprimer ».
- RG-45 — Import n'ayant créé aucune opération : nombres à 0.
- RG-32 — Suppression confirmée : boîte fermée, page « Imports » à jour avec le message de RG-32.
- RG-35 — Import déjà supprimé, au clic sur « Supprimer » ou à la confirmation : pas de boîte, page « Imports » à jour avec le message de RG-35.
- RG-31 — Session expirée à la confirmation : rien n'est supprimé, boîte fermée, « La page a expiré : rechargez-la puis recommencez. » sur la page « Imports ».
- RG-46 — Aucune ligne : le bouton « Importer » reste affiché (RG-08) et ouvre la boîte.
- RG-47 — Champ vidé puis « Enregistrer » : ratio effacé, « Ratio de division enregistré. », le bouton redevient « Saisir le ratio ».
- RG-47 — Plusieurs divisions sur une ligne : un bouton chacune, chaque boîte agit sur la sienne.
- RG-37, RG-38 — Ligne ou division supprimée entre-temps, à l'ouverture de la boîte comme à l'enregistrement : pas de boîte, page et message prévus par RG-37 ou RG-38.

## Choix par défaut

- RG-41 — Reste de la page assombri et inactif tant que la boîte est ouverte.
- RG-42 — Un clic en dehors ne ferme pas la boîte, pour ne pas perdre une saisie.
- RG-42 — À la fermeture, position de la page conservée et sélection rendue au bouton qui a ouvert la boîte.
- RG-43 — Page de secours pour les trois actions ; double clic, traitement en cours et pannes n'y sont pas gérés (EF-4).
- RG-43 — Application arrêtée à l'ouverture : page d'erreur du navigateur, comme pour tout autre clic aujourd'hui (EF-5).
- RG-44 — Page expirée : seul ce message est affiché, sans les autres erreurs de la saisie (EF-6), fichier de plus de 2 Mo compris ; au-delà de 8 Mo, seul le message de RG-20 est affiché (EF-7).
- RG-44 — Erreurs de saisie dans la boîte ; messages de succès toujours en bandeau.
- RG-49 — Boîte impossible à fermer pendant le traitement, pour ne pas laisser croire à une annulation (EF-2).
- RG-49 — Pas de délai maximal : un import lent mais réussi n'est jamais annoncé en panne (EF-1).
- RG-49 — Page rechargée ou quittée pendant le traitement : message de succès affiché ou non selon le moment (E1).
- RG-50 — Erreur interne affichée dans la boîte, qui reste ouverte (EF-3).
- RG-45 — « Annuler » sélectionné à l'ouverture : la touche Entrée ne supprime rien.
- RG-46, RG-47 — Champ sélectionné à l'ouverture.
- RG-47 — Un bouton par division à la place du champ dans l'historique.

## Hors périmètre

- Nouvelle confirmation sur une action qui n'en a pas (effacer un ratio, importer, actualiser les cours).
- « Actualiser les cours » : ni saisie ni confirmation, inchangé.
- Messages de résultat : évolution future.
- Pages « Imports » et historique d'une ligne : elles ne passent pas en boîte de dialogue ; seuls leurs boutons d'action ouvrent une boîte (RG-45, RG-47).
- Import de plusieurs fichiers d'un coup : changement séparé.

## Questions ouvertes

Aucune.

## Décisions

- 02/12/2026 — Besoin exprimé : des boîtes de dialogue plutôt qu'une nouvelle page, « pour les confirmations ou autres » (donneur d'ordre).
- 02/12/2026 — Q1 : « suppression d'un import et les saisies » (RG-45 à RG-47) (donneur d'ordre).
- 02/12/2026 — Q1 : un gabarit ou composant commun, repris partout où il y en a besoin (RG-41) (donneur d'ordre).
- 02/12/2026 — Q1 : « pour les messages il y aura une évolution future » (donneur d'ordre).
- 02/12/2026 — « l'import de plusieurs fichiers, dans un changement séparé. Pour l'instant pas de changement sur les pages Imports et historique d'une ligne » (donneur d'ordre). Q2 à Q5, préparées entre-temps, sont retirées ; l'option « Tout » de Q1 n'est pas retenue.
- 02/12/2026 — Lecture : la suppression d'un import, objet du besoin et confirmée en Q1, passe en boîte de dialogue ; la page « Imports » ne change pas par ailleurs (analyste, à voir à la validation).
- 02/12/2026 — Lecture incertaine pour le ratio, dont le champ est dans l'historique : question Q6 (analyste).
- 02/12/2026 — EF-1 à EF-6 classés niveau 2 et tranchés : ni calcul, ni périmètre, ni perte ou altération de données en jeu (RG-42 à RG-44, RG-48 à RG-50, « Choix par défaut ») (analyste).
- 02/12/2026 — Q6 : la saisie du ratio passe en boîte de dialogue, le reste de l'historique ne change pas (RG-47) (donneur d'ordre : « Oui »).
- 02/12/2026 — QT-1 : vérification automatique dans un navigateur, lancée à part ; vaut accord pour installer l'outil et créer la base `app_test_navigateur` (donneur d'ordre : « Auto, à part »).
- 02/12/2026 — EF-7 classé niveau 2 : session expirée et fichier de plus de 2 Mo, page expirée seule ; au-delà de 8 Mo, RG-20 seul. Rien n'est importé dans les deux cas (RG-20, RG-44) (analyste).
- 02/12/2026 — Proposition validée, choix par défaut compris, sans modification : « Valider » (donneur d'ordre).
- 02/12/2026 — E1 (contrôle) classé niveau 2 : cas limite de RG-49 corrigé, le message de succès peut s'afficher après un rechargement pendant le traitement ; il est exact et aucune donnée n'est en jeu (analyste).
