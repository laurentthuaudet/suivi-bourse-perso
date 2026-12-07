# Contrôle — afficher-portefeuille-actuel (itération 2)

**Verdict : CONFORME**

## Preuves
- composer quality : vert d'après le coordinateur (avec `COMPOSER_PROCESS_TIMEOUT=0` : 0 fichier CS, PHPStan OK, OK 1135 tests / 4187 assertions, code 0).
- Tests navigateur de la page, relancés ici : `phpunit --testsuite navigateur --filter PortefeuilleActuelTest` donne **OK (52 tests, 476 assertions), code 0**.
- Suite navigateur complète : 336 tests / 1985 assertions OK, selon le développeur. Je ne l'ai pas relancée : depuis l'itération 1, où je l'avais relancée verte (323 tests), seuls ont changé les tests de cette page, l'affichage de la pastille dans `app.css` et `proposal.md`.
- openspec validate --all --strict : 6/6 (code 0).
- Tâches : 48/48 cochées.

## Couverture
Scénarios : 19/19 ; cas limites : 65/65.

Aucun manque.

## À corriger
Aucun. Points de l'itération 1 :
- [C1] Résolu : `testRG116PartsEcritesSurLesPortions` (sonde `fillText`, 70/30, 4,96 % écrit, 4,94 % non écrit, < 5 % dans la répartition seulement, disque plein « 100,0 % ») et `testRG121EtiquetteDeLaLigneMasqueeDisparait`.
- [C2] Résolu : `testRG119CoursDuDUneLigneMasquee`.
- [C3] Résolu : `testRG121LigneMasqueeEstompee`, dans les quatre configurations de thème (`--discret` sur le nom et la valeur, `--camembert-masquee` sur la pastille, couleur de portion sur une ligne non masquée).
- [C4] Résolu : `testRG123LigneSoldeeEtDeNouveauDetenue` (vente totale, ligne absente, rachat, ligne de nouveau masquée) ; TestDox de `testRG123IsinOrphelinEtLigneRevenue` corrigé.

## Remarques non bloquantes
- [C5] Le message de `<noscript>`, visible avec JavaScript coupé, se vérifie en recette manuelle.
- [C6] À vérifier à l'œil en recette manuelle : étiquettes de 5 à 8 % sur 360 px, absence de bord des portions nulles, disque plein.
- [C7] Résolu : l'exemple RG-117 est corrigé dans `proposal.md`, avec la décision notée. Il est couvert par `testRG117VoisinesDeMemeCouleurApresMasquage`, cohérent avec `RepartitionPortefeuille::couleur` (12 portions : la 11e reprend la couleur 1).
- [C8] `flex-wrap` du menu : justifié (RG-65 / RG-67), rien à faire.
- [C9] `composer test` dépasse le délai par défaut de Composer (300 s) : défaut d'outillage antérieur au changement. À régler par un `/feature` séparé (`chore`) qui ajoute `Composer\\Config::disableProcessTimeout` au script `test`.
- [C10] RG-123 « fermeture du navigateur » et « autre appareil » : simulés par un rechargement et par un stockage vide. À confirmer en recette manuelle.
- [C11] Résolu : une variable `--pastille` par classe `couleur-N` et une seule règle d'affichage.
- [C12] Ouvert, facultatif : `#ecrireLesParts` relit `getComputedStyle` à chaque image d'animation. Coût négligeable.

## Écarts fonctionnels
- Aucun.
