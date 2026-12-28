# Contrôle — enregistrer-actions-scission (itération 3, changement entier)

**Verdict : CONFORME**

## Preuves

- `composer quality`, étapes lancées à part par le coordinateur, journaux relus : lint, cs, phpstan et `openspec validate --all --strict` en code 0 ; PHPUnit 2676 tests, 12278 assertions, code 0 (5 min 25 s).
- Tests navigateur ciblés, une classe par commande, tous verts (code 0) : `ActionsRecuesBoiteTest`, `ActionsRecuesPanneauTest`, `ActionsRecuesFriseTest`, `SaisieEffetBoiteTest`, `EcrituresPanneauEffetTest`, `BoutonsDuPanneauTest`, `ExclusionOperationTest`, `RattachementNavigationTest`, `PanneauLigneTest`, `FriseLigneTest`, `PanneauImportTest`. Lancés par `php bin/phpunit --testsuite navigateur`, la commande que `composer test:navigateur` exécute.
- `openspec validate enregistrer-actions-scission --strict` : valide. Schéma de `app_test` synchronisé avec les entités.
- Tâches : 40/40 cochées.
- Après la correction de C6 (feuille de style seule, `composer quality` non relancé) : captures reprises à 1200 et 360 pixels, liste sans puces, boutons inchangés ; `ActionsRecuesPanneauTest`, `BoutonsDuPanneauTest` et le motif `PresentationTest` (41 tests) verts.
- Sondes du contrôleur, hors du dépôt, données inventées :
  - 360 portefeuilles tirés au hasard (anciens titres, scissions, réceptions, plusieurs imports), 286 suppressions d'import et 559 saisies modifiées ou annulées : nombres annoncés égaux à ce qui disparaît, aucune ligne orpheline, aucune erreur de clé étrangère, mêmes chiffres dans la liste et le panneau sur 4 060 lignes ;
  - requêtes forgées (autre type d'opération, autre ligne, saisie inexistante, titre ou champ invalide, envoi vide) : refusées, rien d'enregistré ;
  - nom contenant du code HTML : échappé sur les six pages, la boîte et les messages ;
  - trois actualisations de suite : l'historique depuis la scission n'est demandé qu'une fois ;
  - ligne de l'adresse supprimée par l'annulation : retour sur la ligne du titre d'origine.
- Quantités : 10 000 nouvelles lignes au hasard comparées au calcul indépendant, aucun écart.
- Dix erreurs introduites volontairement hors du dépôt (écriture avant relecture, marque « traité », exclusion, nom à remplacer, lignes et nombres à la suppression d'un import, bornes des cours, réceptions internes) : toutes détectées par les tests du changement.
- Rendu, captures à 1200 et 360 pixels : boîte (vide et refusée), panneau du titre reçu et du titre d'origine ; aucun débordement horizontal de la boîte, boutons toujours visibles.

## Couverture

Scénarios : 25/25 ; cas limites : 59/59.

Aucun manque.

## À corriger

Aucun point.

## Remarques non bloquantes

- [C7] Frise d'une ligne sans achat, quand ni le CW8 ni la valeur ne sont tracés : tous les montants valent 0 et l'axe répète « 0 € » et « 1 € ». Présentation déjà possible avant ce changement, mais plus visible avec lui ; elle disparaît dès que les cours sont connus. À traiter à part si elle gêne.

## Points résolus

- [C1] commentaire de `detenues()` : corrigé.
- [C2] annexe de `tasks.md` : 59 cas, C59 rattaché à la tâche 6.2, renvoi de 6.1 retiré.
- [C3] rattachement postérieur recalculé : test ajouté.
- [C4] `flush()` avant relecture : respecté à la saisie (prouvé par un test) et à l'annulation (relu dans le code).
- [C5] tâche 10.7 : cochée.
- [C6] liste « Actions reçues lors d'une scission » : même style que « Anciens titres », règle limitée à la liste.

## Point de doute du développeur

« 0 action remplacée par 0 », puis « 12 actions remplacées par 12 » après la saisie : conforme. Le rattachement a été saisi pour 12 actions ; sans la réception il n'en trouve aucune, le nombre est donc recalculé et signalé (RG-231). La réception, antérieure, rétablit les 12 actions et retire le signalement (RG-255).

## Écarts fonctionnels

Aucun.
