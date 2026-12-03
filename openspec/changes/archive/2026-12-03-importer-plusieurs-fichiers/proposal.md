# Importer plusieurs fichiers d'un coup

**Statut : VALIDÉE le 02/12/2026**

## Why

Le donneur d'ordre doit aujourd'hui importer les exports du courtier un par un, en rouvrant la boîte de dialogue à chaque fichier. Il veut pouvoir choisir plusieurs fichiers et les importer en une seule fois.

## What Changes

- La boîte de dialogue d'import accepte un ou plusieurs fichiers, des deux exports, mélangés ou non.
- Chaque fichier reste un import distinct dans la page « Imports », supprimable séparément.
- Si un fichier est refusé, aucun fichier de l'envoi n'est importé.
- Les fichiers sont traités du plus ancien au plus récent, d'après leurs opérations ; à même date la plus récente, d'abord celui qui remonte le plus loin dans le temps.
- Un envoi est limité à 15 fichiers et 8 Mo au total ; au-delà, il est refusé avec un message, jamais tronqué sans le dire.
- L'import d'un seul fichier ne change pas, sauf les messages au-delà de 8 Mo (RG-56) et pour un fichier mal reçu (RG-58), et les libellés de la boîte de dialogue (RG-46).

### Constats sur l'existant

- Chaque fichier est enregistré séparément : sans règle nouvelle, un échec au troisième fichier laisserait les deux premiers importés.
- Au-delà de 20 fichiers, le serveur local ignore les suivants ; au-delà de 8 Mo au total, l'application ne reçoit aucun fichier (vérifié par un envoi réel, hors de l'application).
- L'ordre de traitement peut changer :
  - le symbole d'une ligne, qui sert à chercher son cours en ligne (donc sa valeur actuelle), et son nom à date égale (RG-05, RG-36, RG-39, RG-40) ;
  - l'import auquel est rattachée une opération présente dans deux fichiers, donc ce que supprime la suppression d'un import (RG-32) ;
  - les valeurs retenues si deux fichiers décrivent différemment une opération de même ID : le premier traité l'emporte (RG-04).
- L'ordre de traitement ne change pas le nombre d'opérations sur titres identiques retenues (RG-04).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : RG-01, RG-20 et RG-46 modifiées ; RG-51 à RG-58 ajoutées.

## Impact

- Boîte de dialogue d'import et sa page de secours, message affiché sur la liste des lignes.
- Pages « Imports » et historique d'une ligne : inchangées, conformément à la demande du donneur d'ordre sur le changement précédent.
- Aucune donnée existante modifiée, aucune dépendance externe nouvelle.
- À examiner côté technique : enregistrement de tout l'envoi ou de rien ; mémoire et durée pour 15 fichiers de 10 000 lignes ; avertissement en anglais que le serveur local ajoute à la réponse au-delà de 20 fichiers ou de 8 Mo, et qui ne doit être ni affiché ni gênant pour la boîte de dialogue.

## Cas limites

- RG-51 — Un seul fichier choisi : mêmes contrôles, messages et effets qu'aujourd'hui, sans nom de fichier dans les messages.
- RG-51 — Exports « Opérations » et « Opérations sur titres » dans le même envoi : tous importés.
- RG-51 — Deux fichiers de même nom : deux imports distincts.
- RG-51 — Page de secours : plusieurs fichiers acceptés, mêmes contrôles et messages.
- RG-22 — Aucun fichier choisi : « Choisissez un fichier à importer. »
- RG-22 — Envoi de 8 Mo au plus sans aucun champ du formulaire (impossible depuis l'interface) : « Choisissez un fichier à importer. », rien n'est importé.
- RG-52 — Un fichier refusé en premier, au milieu ou en dernier : aucune opération, aucune ligne et aucun import enregistrés ; noms et symboles des lignes inchangés.
- RG-52 — Taux de change indisponible pour un seul fichier (RG-07) : aucun fichier importé.
- RG-52 — Erreur interne pendant l'enregistrement d'un des fichiers (RG-50) : aucun fichier importé.
- RG-52 — Un autre import ou une suppression lancé au même moment : traité avant ou après tout l'envoi, jamais entre deux fichiers.
- RG-53 — Plusieurs fichiers refusés pour des motifs différents (RG-02, RG-03, RG-07, RG-20, RG-21, RG-29, RG-58) : un message par fichier refusé, dans l'ordre reçu, puis le message final, une seule fois.
- RG-53 — Fichier de plus de 2 Mo et, dans un autre fichier, opération invalide : les deux sont signalés en une fois.
- RG-53 — Plusieurs défauts dans un même fichier : seul le premier est affiché, comme aujourd'hui.
- RG-53 — Fichier de plus de 2 Mo, vide ou non .xlsx parmi d'autres valides : message précédé de son nom ; aucun fichier importé.
- RG-53 — Nom de fichier contenant « < », « & » ou une apostrophe : affiché tel quel.
- RG-54 — Mêmes fichiers envoyés dans un ordre ou dans l'autre : même résultat.
- RG-54 — Même fichier sous deux noms : le premier par nom crée les opérations, le second est un import à 0 opération importée, toutes ignorées.
- RG-54 — Opération de même ID dans deux fichiers avec des montants différents : une seule enregistrée, avec les valeurs du premier fichier traité.
- RG-54 — Dividende présent une fois dans un fichier et deux fois à l'identique dans l'autre : deux dividendes au total (RG-04).
- RG-54 — Fichier sans opération (en-têtes seuls) : accepté comme aujourd'hui, traité en premier.
- RG-54 — Même date la plus récente : le fichier dont la première opération est la plus ancienne d'abord.
- RG-54 — Mêmes dates la plus récente et la plus ancienne : ordre alphabétique des noms, sans tenir compte des majuscules.
- RG-54 — Mêmes dates et même nom, contenus différents : ordre fixe tiré du contenu des fichiers, jamais de l'ordre reçu ; même résultat dans les deux ordres d'envoi.
- RG-54 — Ligne dont le nom est à remplacer après une suppression (RG-36), présente dans deux fichiers : le premier traité remplace nom et symbole, le second suit RG-40.
- RG-54 — Page « Imports » : le dernier fichier traité est affiché en premier (RG-30) et compte comme le plus récent pour RG-34, même à la même seconde.
- RG-55 — 15 fichiers : acceptés. 16, 20, 21 ou 25 fichiers : refusés avec le seul message de RG-55, même si un fichier est aussi invalide.
- RG-56 — Envoi de plus de 8 Mo, d'un ou de plusieurs fichiers, session expirée ou non, boîte de dialogue ou page de secours : seul message de RG-56, sans aucun autre texte.
- RG-56 — Fichiers totalisant exactement 8 388 608 octets : refusés, les données de transmission s'y ajoutant ; envoi d'exactement 8 388 608 octets en tout : pas de refus par RG-56.
- RG-58 — Fichier reçu en partie ou impossible à conserver, seul ou parmi d'autres (message alors précédé de son nom) : message de RG-58, aucun fichier importé, aucun texte en anglais.
- RG-56 — Plus de 15 fichiers et plus de 8 Mo : seul message de RG-56.
- RG-44 — Session expirée et envoi de 8 Mo au plus : seul message « La page a expiré : rechargez-la puis recommencez. », quels que soient le nombre et l'état des fichiers.
- RG-44 — Après un refus : boîte ouverte, fichiers à choisir de nouveau.
- RG-57 — Toutes les opérations déjà présentes : « 2 fichiers importés : 0 opération(s) importée(s), 18 déjà présente(s) ignorée(s). »
- RG-57 — Opération présente dans deux fichiers du même envoi : comptée une fois importée et une fois ignorée.

## Choix par défaut

- RG-51 — Un import par fichier dans la page « Imports », qui ne change pas ; pas de suppression groupée d'un envoi.
- RG-51 — Les fichiers se choisissent ensemble dans la fenêtre du navigateur ; un nouveau choix remplace le précédent, et l'affichage du choix est celui du navigateur.
- RG-53 — Tous les fichiers refusés sont signalés en une fois, pour tout corriger avant de recommencer.
- RG-54 — À mêmes dates et même nom, ordre fixe tiré du contenu des fichiers (EF-2).
- RG-22 — Envoi sans aucun champ : même message que sans fichier choisi (EF-3).
- RG-55 — 15 fichiers au maximum : sous la limite de 20 du serveur, un dépassement est toujours détecté.
- RG-56 — 8 Mo pour l'envoi entier, données de transmission comprises (environ 200 octets par fichier) : limite actuelle du serveur, conservée (EF-1) ; 2 Mo et 10 000 lignes par fichier inchangés (RG-20).
- RG-57 — Un seul message avec les totaux ; le détail par fichier est dans la page « Imports ».

## Hors périmètre

- Choix d'un dossier entier, fichiers compressés, ajout de fichiers en plusieurs fois avant l'import.
- Progression fichier par fichier : « Traitement en cours. » (RG-49) vaut pour tout l'envoi.

## Questions ouvertes

Aucune.

## Décisions

- 02/12/2026 — Besoin exprimé : importer plusieurs fichiers d'un coup, « dans un changement séparé » (donneur d'ordre).
- 02/12/2026 — Un import par fichier : seule lecture qui laisse la page « Imports » inchangée, comme demandé pour le changement précédent (analyste, à voir à la validation).
- 02/12/2026 — Q1 : si un fichier est refusé parmi plusieurs, ne rien importer (RG-52, RG-53) (donneur d'ordre : « Ne rien importer (Recommandé) »).
- 02/12/2026 — Q2 : fichiers traités du plus ancien au plus récent, d'après l'opération la plus récente de chacun (RG-54) (donneur d'ordre : « Du plus ancien au plus récent (Recommandé) »).
- 02/12/2026 — EF-1 classé niveau 2 : les 8 Mo portent sur l'envoi entier, données de transmission comprises (RG-56) (analyste).
- 02/12/2026 — EF-2 : à mêmes dates et même nom, ordre tiré du contenu, niveau 2 (analyste). Le départage à même date la plus récente, d'abord mis en choix par défaut, relève du niveau 1 car il change ce que supprime une suppression d'import : question Q3 (RG-54) (analyste).
- 02/12/2026 — EF-3 classé niveau 2 : message de RG-22, rien n'est importé (analyste).
- 02/12/2026 — EF-4 classé niveau 3 et inclus : le refus existe déjà, seul son message anglais est remplacé (RG-58) (analyste).
- 02/12/2026 — Q3 : à même date d'opération la plus récente, d'abord le fichier qui remonte le plus loin dans le temps, puis par nom de fichier (RG-54) (donneur d'ordre : « Le plus long historique (Recommandé) »).
- 02/12/2026 — Proposition validée, choix par défaut compris, sans modification : « Je valide » (donneur d'ordre, transmis par le coordinateur).
