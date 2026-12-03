## 1. État de la liste, tri et recherche (src/Performance, aucune logique dans Twig)

- [x] 1.1 `EtatListe` (+ énumérations des colonnes et du sens) : lit `tri` (`colonne.sens`) et `q` de la requête, ignore sans message toute valeur inconnue ou non textuelle, coupe `q` à 100 caractères ; fournit les paramètres d'adresse, l'ordre suivant de chaque colonne (premier sens : « Instrument » croissant, autres décroissant ; puis inverse) (RG-69, RG-77).
- [x] 1.2 `TriLignes` : tri sur les valeurs réelles arrondies comme affichées, « — » puis cases vides toujours en fin, égalités par nom puis ISIN toujours croissants, lignes détenues et soldées mêlées (RG-69, RG-70).
- [x] 1.3 `RechercheLignes` : mots séparés, chacun dans le nom ou l'ISIN, sans casse ni accents, ponctuation et jokers pris tels quels, statut non cherché (RG-73).

## 2. Contrôleurs et gabarit

- [x] 2.1 `LigneController::liste()` : chiffres clés et date sur toutes les lignes, tri puis filtre, nombre de lignes affichées et total (RG-26, RG-74, RG-76).
- [x] 2.2 `liste.html.twig` : formulaire GET de recherche (champ, `maxlength` 100, texte d'exemple), en-têtes triables (boutons, `aria-sort`, flèche), « Rétablir l'ordre par défaut », « Effacer la recherche », nombre de lignes, message d'absence de résultat, rien de tout cela sans ligne (RG-71, RG-72, RG-73, RG-74, RG-75).
- [x] 2.3 Conservation après actions : « Actualiser les cours », « Importer » (boîte et page de secours, « Annuler » compris) transmettent l'état, les redirections le reprennent ; le lien « Lignes » et la redirection de RG-37 restent sur `/` (RG-77).

## 3. Interface avec JavaScript et feuille de style

- [x] 3.1 Contrôleur Stimulus `liste` : envoi après saisie (visite `replace`), focus et position rendus au champ ou à l'en-tête, zone d'annonce `role="status"`, Échap = « Effacer la recherche », valeur du champ dans la copie en cache de Turbo (RG-72, RG-73, RG-74, RG-75, RG-77).
- [x] 3.2 `app.css` : champ de recherche, en-têtes triables et flèche, nombre de lignes, message, boutons, 360 px sans défilement de la page, deux thèmes à 4,5 pour 1 (RG-67, RG-68).

## 4. Tests unitaires (tests/Unit, une tâche par RG, cas limites en `#[DataProvider]`)

- [x] 4.1 RG-69 : premier sens par colonne, inversion, mêlée détenues/soldées, nom sans casse ni accents, quantité (« division à renseigner », négative, soldée à 0), « Total perçu » à zéro, gains et performances négatifs.
- [x] 4.2 RG-70 : « — » puis cases vides en fin dans les deux sens, égalités à l'arrondi affiché départagées par nom puis ISIN dans les deux sens, plusieurs « — », même nom.
- [x] 4.3 RG-73 : accents, casse, partie de mot ou d'ISIN, plusieurs mots dans le désordre, ISIN saisi avec espaces, espaces superflus, champ vide, ponctuation, `% _ * ?`, statut non cherché, coupure à 100.
- [x] 4.4 RG-77 : `EtatListe` ignore colonne inexistante, sens inconnu, valeurs non textuelles, recherche trop longue ; paramètres d'adresse vides par défaut.

## 5. Tests fonctionnels (tests/Functional)

- [x] 5.1 RG-26 et RG-71 : ordre par défaut inchangé, « Rétablir » absent par défaut, présent pendant un tri, conserve la recherche.
- [x] 5.2 RG-69, RG-70, RG-72 : tri par adresse sur les sept colonnes dans l'ordre attendu, `aria-sort` et flèche seulement sur la colonne triée, ordre suivant des boutons.
- [x] 5.3 RG-73 à RG-75 (singulier et pluriel du nombre de lignes, aucune ligne trouvée) : filtre par adresse, nombre de lignes, message d'absence de résultat à la place du tableau, aucun champ ni tri sans ligne, « Effacer la recherche », champ vide.
- [x] 5.4 RG-76 : chiffres clés, date sous le titre et « Cours du » identiques avec ou sans recherche (une ligne soldée, aucune détenue, ligne au cours le plus récent exclue, gain « — »).
- [x] 5.5 RG-77 : « Actualiser les cours » et import conservent tri et recherche avec leur message, page de secours de l'import, lien « Lignes » et RG-37 à l'ordre par défaut, paramètres invalides ignorés.
- [x] 5.6 RG-61 : chiffres clés inchangés par le tri.

## 6. Tests navigateur (tests/Navigateur, Panther)

- [x] 6.1 RG-73, RG-74, RG-75 : saisie en direct, nombre de lignes annoncé, Échap, « Effacer la recherche », focus gardé dans le champ.
- [x] 6.2 RG-72 : Tab, Entrée et Espace sur un en-tête, focus conservé sur l'en-tête.
- [x] 6.3 RG-77 : rechargement, clic sur une ligne puis « Précédent », actualisation des cours pendant tri et recherche, lien « Lignes ».
- [x] 6.4 RG-67 et RG-68 : 360 px (aucun défilement de la page, éléments dans la largeur) ; contraste 4,5 pour 1 des nouveaux éléments dans les deux thèmes.

## 7. Retour de contrôle 1 (C1 à C4, RG-71 révisée, RG-78)

- [x] 7.1 C1, RG-73 : tests navigateur d'Entrée dans le champ, avec JavaScript (tri conservé, focus, délai de saisie coupé) et sans JavaScript (formulaire soumis par le bouton par défaut caché) ; échec prouvé sans ce bouton.
- [x] 7.2 RG-78 : le contrôleur `liste` recopie le message de l'action dans la page rendue pendant recherche, tri, effacement et « Rétablir », ne le garde pas dans la copie de Turbo (« Précédent »), et ne l'annonce pas ; tests fonctionnels (une seule fois, RG-37) et navigateur (recherche après actualisation, sans résultat, disparition au rechargement, par « Lignes », ligne puis « Précédent », RG-37, compte rendu d'import).
- [x] 7.3 RG-71 : « Rétablir l'ordre par défaut » devient un lien ; la sélection clavier passe sur l'en-tête « Instrument », ou sur le champ si le tableau est masqué ; tests navigateur.
- [x] 7.4 C3, RG-69 et RG-70 : test unitaire de noms égaux à la casse ou à l'accent près, départagés par ISIN.
- [x] 7.5 C4 : pas de paramètre vide dans l'adresse (bouton par défaut sans `name` hors tri, lien « Rétablir », paramètres vides retirés de la requête Turbo).

## 8. Vérifications

- [x] 8.1 Captures (clair, sombre, 360 px, tri et recherche actifs) relues et corrigées ; `composer quality`, `composer test:navigateur`, `openspec validate trier-filtrer-lignes --strict`.
