# Contrôle — confirmer-par-boite-de-dialogue (itération 2)

**Verdict : CONFORME**

[Cn] désigne un point de contrôle ; « cas n » désigne le n-ième cas limite de la proposition.

## Preuves
- `composer quality` : code 0 (lint, cs, PHPStan max, 393 tests, 1625 assertions)
- `composer test:navigateur` : code 0 (106 tests, 364 assertions, 4 min 39 s)
- `openspec validate --all --strict` : 4/4
- Tâches : 37/37 cochées
- Sondes jetables hors dépôt (base `app_test_navigateur`), supprimées : citées là où elles servent ; elles ne remplacent pas les tests.

## Couverture
Scénarios : 11/11 ; cas limites : 34/34. Aucun manque.

Partiels acceptés :
- Cas 6 : une seule boîte testée, composant commun.
- Cas 10 : côté serveur seulement, la page de secours n'a pas de comportement propre au navigateur.
- Cas 22 : lenteur simulée par le réseau, pas par le serveur.
- Cas 23 : « sans limite » vérifié sur 11 s ; aucun délai dans le code.
- Cas 24 : test sur la suppression seule. Suffisant : le cas n'exige pas les trois actions, et le composant est commun. Sonde sur l'import et le ratio : action aboutie, page à jour, bandeau absent pour l'un et exact pour l'autre.
- Aspect visuel : recette métier.
- Garde-fous 1, 3 et 4 de D5 : pas de test dédié, D5 ne l'exige que pour le 2. Le 1 et le 4 ont été essayés à la main en itération 1 ; le 3 est vérifié par lecture.

## Points de l'itération 1
- [C1] Résolu : réponse coupée à l'ouverture, la page de secours s'ouvre ; `testRG43ReponseCoupeeALOuverture` sur les trois boîtes (échec constaté par la sonde avant correction).
- [C2] Résolu : `testRG43ErreurInterneALOuverture` sur les trois boîtes.
- [C3] Résolu : le test attend l'action aboutie en base, boîte encore en traitement, puis recharge et vérifie la page et le bandeau.
- [C4] Résolu : vidage direct dans `#fermer` ; `testRG42NavigationTurboAvecLaBoiteOuverte`. Pas de régression : sélection rendue après « Annuler » et Échap sur les trois boîtes (sonde).
- [C5] Résolu : `#focusApresFin` remis à faux dans `#vider()`.
- [C6] Résolu : 422 ; `testRG44RatioSansChamps`.
- [C7] Résolu : intitulés corrigés, `testRG38DivisionSupprimeeALEnregistrement` ajouté, envois comptés au double clic du ratio.
- [C8] Résolu : `testRG48RecommencerApresLeMessage`, trois boîtes et deux pannes.
- [C9] Résolu : un import est créé avant l'essai d'effacement.
- [C10] Résolu : `phpunit.dist.xml` en LF.
- [C11] Non traité, sans conséquence : le nombre d'assertions dépend d'une boucle d'attente (explication probable, écart non reproduit).
- [E1] Tranché par l'analyste (niveau 2) : cas 24, choix par défaut et décision alignés entre eux, avec RG-49 et avec le comportement constaté.

## À corriger
Aucun.

## Remarques non bloquantes
- [C12] `CLAUDE.md` : le paragraphe des quality gates et la commande de migration **ne sont pas couverts par l'accord QT-1** ; à soumettre au donneur d'ordre avant le commit, à retirer s'il refuse.
- [C13] `boite_controller.js`, `#reponseRecue` — par lecture, non reproduit : le `catch` de l'ouverture réagit aussi à une requête annulée par Turbo (autre bouton d'ouverture cliqué pendant la réception de la réponse) et ouvrirait alors la page de secours du premier bouton. Fenêtre de quelques millisecondes en local, aucune donnée en jeu. Suggestion : ignorer `AbortError`.
- Le choix par défaut E1 a été ajouté après la validation : à signaler dans le guide de recette.

## Écarts fonctionnels
Aucun
