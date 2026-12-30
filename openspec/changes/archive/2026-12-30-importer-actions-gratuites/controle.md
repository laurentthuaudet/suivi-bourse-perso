# Contrôle — importer-actions-gratuites (itération 1, changement entier)

**Verdict : CONFORME**

## Preuves

- `composer quality`, étapes lancées à part par le coordinateur, journaux relus : lint, cs, phpstan et `openspec validate --all --strict` en code 0 ; PHPUnit 1499 tests unitaires (3693 assertions) et 1277 fonctionnels (9181 assertions), code 0.
- Après l'ajout des tests des quatre derniers cas limites : cs et phpstan relancés par le contrôleur, code 0 ; tests unitaires du changement (155 tests, 523 assertions) verts. La suite unitaire entière n'a pas été relancée depuis cet ajout.
- Tests navigateur ciblés, une classe par commande : `ActionsGratuitesBoiteTest`, puis `ActionsRecuesBoiteTest` (boîte partagée avec la scission), verts. `ActionsRecuesPanneauTest` et `PanneauLigneTest`, lancés par le développeur, non relancés : le panneau n'est pas modifié.
- `openspec validate importer-actions-gratuites --strict` : valide.
- Tâches : 12/13 cochées ; 4.3 attendait la suite complète, à cocher par le coordinateur.
- Sondes du contrôleur, hors du dépôt, données inventées :
  - RG-269 : 25 500 lignes tirées au hasard (environ 40 900 jours d'émission, divisions du courtier, transferts à 0,00 €, ventes totales, publications décalées de 9 jours au plus) comparées à un calcul indépendant : courbe, division signalée et accord entre la frise et l'accueil, aucun écart ;
  - continuité : 25 500 émissions publiées à 7 jours près, ratio à 4 décimales : aucun saut de plus d'une action (rompus) ;
  - sans action gratuite : 6 400 lignes environ, avec divisions et effets, même résultat que le code de `main` (RG-187 à RG-189, RG-237, RG-249) ;
  - neuf erreurs introduites volontairement dans la comparaison : toutes détectées par les tests du changement ;
  - saisies forgées (titre, nom ou code ISIN envoyés, autre type d'opération, autre ligne, saisie inexistante, envoi vide, annulation depuis une autre ligne) : refusées, rien d'enregistré ;
  - import : apostrophes droite et typographique équivalentes d'un import à l'autre, contre-passation refusée sans rien importer.
- Scission : textes, choix du titre et aides inchangés ; aucun test de la scission modifié.
- Rendu, captures à 1200 et 360 pixels, boîte vide et refusée : aucun débordement, boutons visibles.

## Couverture

Scénarios : 19/19 ; cas limites : 47/47.

Aucun manque.

Tests existants modifiés : `ImportEvenementsTest` (scénario de RG-216 modifié par le delta), `TypeOperationTest` et `LecteurEvenementsTest` (cas ajoutés). Justifiés.

## À corriger

Aucun point.

## Remarques non bloquantes

- [C1] `src/Entity/ActionsRecues.php:13`, `src/Portefeuille/Titres/SaisieActionsRecues.php:17` et `src/Portefeuille/Panneau/Frise/ChangementAttendu.php` (commentaire de `concorde()`) : commentaires mal repliés après l'ajout, lignes trop longues ou coupées trop tôt. Cosmétique.

## Écarts fonctionnels

Aucun. Les quatre lectures de RG-269 signalées par le développeur sont tranchées dans la proposition (« Décisions ») et testées.
