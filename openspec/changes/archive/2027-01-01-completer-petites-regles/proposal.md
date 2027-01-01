# Compléter quatre petites règles

**Statut : VALIDÉE le 01/01/2027**

## Why

Les contrôles des changements précédents ont laissé quatre remarques ouvertes : deux défauts mineurs que les specs ne permettent pas de corriger (message conforme à son texte, comportement non décrit) et deux comportements qui existent sans être écrits.

## What Changes

- **Double point** : un message qui se termine par un nom d'instrument n'ajoute plus de point si ce nom en a déjà un (« Titre rattaché à Beta Corp. »). Le même défaut existe dans un second message, « Ligne supprimée, faute d'opération : <instrument>. » (RG-258), corrigé aussi.
- **Numéro démesuré dans une adresse** : même réponse que pour un élément supprimé, au lieu d'une erreur (RG-273).
- **Contraste** : le seuil de 3 pour 1, déjà respecté et testé, est écrit (RG-274). Rien ne change à l'écran.
- **Position de la liste** : sa conservation après une action faite d'un clic dans le panneau est écrite (RG-79). Rien ne change à l'écran.

Hors périmètre :

- position de la liste après l'enregistrement d'une boîte de dialogue ouverte depuis le panneau (ratio, effet, rattachement, actions reçues) : la liste revient en haut, alors que RG-80 annonce sa position à la fermeture du panneau ; écart suivi à part ;
- contraste d'autres éléments graphiques : les frises et la répartition ont leurs propres règles ou tests, le reste n'a pas été mesuré ;
- adresse dont le numéro n'est pas un nombre, ou division ou opération existante d'une autre ligne : réponse actuelle inchangée.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : modification de RG-79 (position conservée), RG-227 et RG-258 (point final).
- `05-presentation` : ajout de RG-273 (numéro démesuré) et RG-274 (contraste de l'icône du menu et du contour de sélection).

## Cas limites

Point final :

- RG-227 — titre « Beta Corp. » : « Titre rattaché à Beta Corp. » ; titre « Beta » : « Titre rattaché à Beta. »
- RG-227 — nom finissant par plusieurs points (« Beta... ») : affiché tel quel, sans point ajouté.
- RG-227 — nom avec un point ailleurs qu'à la fin (« B.E.T.A Corp ») : point final ajouté.
- RG-258 — annulation qui supprime la ligne « Delta Corp. » : « Actions reçues annulées. Ligne supprimée, faute d'opération : Delta Corp. »
- RG-258 — changement de titre reçu qui supprime la ligne « Delta Corp. » : « Actions reçues enregistrées. Ligne supprimée, faute d'opération : Delta Corp. »

Numéro démesuré (chaque cas avec 2147483648, 99999999999 et un nombre de 30 chiffres) :

- RG-273, RG-37 — numéro de ligne, à l'ouverture du panneau et pour chaque boîte de dialogue ou bouton du panneau : liste des lignes, « Cette ligne n'existe plus. Consultez la liste des lignes. »
- RG-273, RG-38 — numéro de division, à l'ouverture de la boîte du ratio et à l'enregistrement : panneau de la ligne, « Cette division d'actions n'existe plus. Aucun ratio n'a été enregistré. »
- RG-273, RG-98 — numéro d'opération à exclure ou à réintégrer : panneau de la ligne, « Cette opération n'existe plus. Rien n'a été modifié. »
- RG-273, RG-238 — numéro d'événement (effet, actions reçues, « Marquer comme traité », « Remettre à traiter »), de rattachement à modifier, d'effet ou d'actions reçues à annuler : panneau de la ligne, « Cette saisie n'est plus possible : l'événement ou le rattachement a changé. Rien n'a été modifié. »
- RG-273, RG-238 — numéro de la saisie à modifier placé après le « ? » de l'adresse (`effet`, `reception`) : même réponse.
- RG-273, RG-140 — numéro d'import, à l'ouverture de son panneau : page « Imports », « Cet import n'existe plus. Consultez la liste des imports. »
- RG-273, RG-35 — numéro d'import, à l'ouverture de la confirmation et à l'envoi de la suppression : page « Imports », « Cet import a déjà été supprimé. »
- RG-273 — 2147483647, plus grand numéro possible, sans élément correspondant : mêmes réponses, déjà en place.
- RG-273 — ligne et opération toutes deux démesurées : la ligne prime (RG-37).

Contraste, dans les deux thèmes :

- RG-274 — bouton du menu, menu ouvert (« Masquer le menu ») puis menu fermé (« Afficher le menu »), au repos et au survol : 3 pour 1 au moins.
- RG-274 — contour de sélection de chacun des quatre liens du menu, lien de la page en cours compris.

Position de la liste :

- RG-79, RG-93, RG-94, RG-235 — « Exclure », « Réintégrer », « Tout réintégrer » : position conservée panneau ouvert, puis après sa fermeture.
- RG-79, RG-232, RG-233, RG-258 — « Marquer comme traité », « Remettre à traiter », « Annuler l'effet », « Annuler le rattachement », « Annuler les actions reçues » : même comportement.
- RG-79 — action refusée avec retour au panneau (page expirée, RG-98, RG-238) : position conservée.
- RG-79, RG-37 — ligne supprimée entre-temps : liste affichée sans panneau, ancienne position non rétablie.

## Choix par défaut

- RG-273 — même message que pour un élément supprimé, sans message propre au numéro démesuré.
- RG-274 — périmètre limité à ce qui est testé aujourd'hui, plus le bouton affiché menu fermé, de même style.
- RG-79 — règle écrite une seule fois ici, et non dans RG-93, car elle vaut pour tous les boutons sans boîte de dialogue.

## Questions ouvertes

Aucune.

## Impact

- **Données** : aucun changement de schéma, aucune donnée modifiée, aucun chiffre touché.
- **Dépendances, performance** : aucun effet.
- **Code à modifier** : les deux messages (`src/Controller/EffetTitresController.php`, `src/Controller/ActionsRecuesController.php`) et la lecture des numéros dans les adresses de `src/Controller/`.
- **Sans code** : RG-274 et RG-79, tests seulement (`tests/Navigateur/MenuLateralTest.php`, `tests/Navigateur/ExclusionOperationTest.php`).

## Décisions

- 01/01/2027 — la correction du double point s'étend au message de RG-258, qui a le même défaut (analyste)
- 01/01/2027 — le contraste à 3 pour 1 fait l'objet de RG-274 plutôt que d'un ajout à RG-68, qui porte sur le texte et atteint presque la longueur maximale d'une règle (analyste)
- 01/01/2027 — position de la liste après l'enregistrement d'une boîte de dialogue : non conservée, ce changement décrit l'existant (donneur d'ordre)
- 01/01/2027 — proposition validée, choix par défaut compris (donneur d'ordre)
