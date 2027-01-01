# 04-boites-de-dialogue Specification

## Purpose

Présenter de la même façon, dans une boîte de dialogue, toutes les demandes de confirmation et toutes les saisies de l'application, sans quitter la page en cours.

## Requirements

### Requirement: RG-41 Boîte de dialogue commune
Toute demande de confirmation et toute saisie de l'application, sauf celles des objectifs de cours, faite dans leur tableau (RG-144), et de la période de calcul, faite dans la liste des lignes (RG-275), SHALL s'afficher dans une boîte de dialogue de même présentation, au-dessus de la page en cours qui reste visible : un titre, un contenu, le bouton de l'action et le bouton « Annuler ». Son ouverture n'enregistre et ne supprime rien.

#### Scenario: Même présentation partout
- **WHEN** l'utilisateur ouvre la suppression d'un import, l'import d'un fichier ou la saisie d'un ratio
- **THEN** une boîte de dialogue avec un titre, un contenu, le bouton de l'action et le bouton « Annuler » s'affiche au-dessus de la page en cours

#### Scenario: Objectifs de cours saisis dans le tableau
- **WHEN** l'utilisateur ouvre la page « Objectifs de cours »
- **THEN** les champs des objectifs sont directement modifiables dans le tableau, sans boîte de dialogue

### Requirement: RG-42 Fermeture sans effet
En dehors d'un traitement en cours (RG-49), le bouton « Annuler » et la touche Échap MUST fermer la boîte de dialogue sans rien enregistrer ni supprimer et laisser la page en cours à la même position. Un clic en dehors de la boîte de dialogue ne la ferme pas.

#### Scenario: Touche Échap
- **WHEN** la boîte de dialogue de suppression d'un import est ouverte et l'utilisateur appuie sur la touche Échap
- **THEN** la boîte de dialogue se ferme et l'import est conservé avec ses opérations

### Requirement: RG-43 Page de secours
Si la boîte de dialogue ne peut pas s'afficher, le bouton qui l'ouvre SHALL ouvrir une page présentant le même contenu et les mêmes boutons, sans rien enregistrer ni supprimer.

#### Scenario: Boîte de dialogue indisponible
- **WHEN** le navigateur ne peut pas afficher la boîte de dialogue et l'utilisateur clique sur « Supprimer » pour un import
- **THEN** une page affiche la demande de confirmation avec les boutons « Confirmer la suppression » et « Annuler », et rien n'est supprimé

### Requirement: RG-44 Saisie refusée
Lorsqu'une saisie est refusée, la boîte de dialogue SHALL rester ouverte et afficher le message d'erreur prévu par la règle concernée. Lorsqu'elle est acceptée, la boîte de dialogue se ferme et le message de succès s'affiche en haut de la page à jour.

#### Scenario: Ratio refusé
- **WHEN** l'utilisateur saisit 0 comme ratio dans la boîte de dialogue et clique sur « Enregistrer »
- **THEN** la boîte de dialogue reste ouverte avec la valeur 0 et le message « Le ratio doit être un nombre strictement positif. »

### Requirement: RG-48 Absence de réponse
Si la connexion à l'application est impossible ou coupée après un clic sur le bouton de l'action, la boîte de dialogue SHALL rester ouverte et afficher « L'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer. »

#### Scenario: Application arrêtée
- **WHEN** l'application est arrêtée et l'utilisateur clique sur « Confirmer la suppression »
- **THEN** la boîte de dialogue reste ouverte avec le message « L'application ne répond pas. Rechargez la page pour vérifier le résultat avant de recommencer. »

### Requirement: RG-49 Traitement en cours
Après un clic sur le bouton de l'action, et jusqu'à la réponse de l'application, sans délai maximal, la boîte de dialogue SHALL afficher « Traitement en cours. » et rester ouverte : ses boutons sont inactifs et la touche Échap est sans effet.

#### Scenario: Échap pendant un import
- **WHEN** un import est en cours depuis la boîte de dialogue et l'utilisateur appuie sur la touche Échap
- **THEN** la boîte de dialogue reste ouverte avec le message « Traitement en cours. », puis le résultat de l'import est affiché

### Requirement: RG-50 Erreur interne
Si l'application rencontre une erreur interne après un clic sur le bouton de l'action, la boîte de dialogue SHALL rester ouverte et afficher « L'application a rencontré une erreur. Rechargez la page pour vérifier le résultat avant de recommencer. »

#### Scenario: Erreur pendant une suppression
- **WHEN** l'utilisateur clique sur « Confirmer la suppression » et l'application rencontre une erreur interne
- **THEN** la boîte de dialogue reste ouverte avec le message « L'application a rencontré une erreur. Rechargez la page pour vérifier le résultat avant de recommencer. »
