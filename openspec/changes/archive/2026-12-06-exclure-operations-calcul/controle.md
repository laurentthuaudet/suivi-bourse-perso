# Contrôle — exclure-operations-calcul (itération 3)

**Verdict : CONFORME**

Itération ouverte par une anomalie de recette (scénario 1 KO : « La page a expiré » dès le premier « Exclure » en dev). Diff contrôlé : `git diff c66df99`.

## Preuves
- composer quality : code de sortie 0 (lint OK, CS 0 fichier à corriger, PHPStan sans erreur, PHPUnit OK 911 tests, 3564 assertions), relancé par le contrôleur.
- composer test:navigateur : code de sortie 0, OK 265 tests, 1358 assertions (10 min 20 s), relancé par le contrôleur.
- openspec validate exclure-operations-calcul --strict : valide.
- Tâches : 37/37 cochées.

## Anomalie de recette
- **Cause confirmée.** `config/packages/csrf.yaml` rend le jeton des formulaires (`submit`) sans état : `SameOriginCsrfTokenManager::isTokenValid()` (lignes 150-169) refuse une requête sans double envoi dès qu'une requête précédente de la session l'a utilisé. Le double envoi est fait par `csrf_protection_controller.js`, qui ne trouve que les champs `input[data-controller="csrf-protection"]` ; l'attribut est ajouté par le rendu Symfony du champ (`framework.form.csrf_protection.field_attr`). Le champ écrit à la main dans `panneau.html.twig` ne l'avait pas : après un ratio ou un import, le premier « Exclure » était refusé. Les tests fonctionnels (sans JavaScript) et navigateur (session neuve) ne pouvaient pas le voir.
- **Correction conforme.** `form_widget(formulaire._token)` avec une vue de formulaire par opération (un champ ne se rend qu'une fois), identifiants uniques. Elle vaut pour « Exclure » et « Réintégrer » (même ligne du gabarit) et pour la page de secours (même gabarit inclus).
- **Autres formulaires du lot ou du projet** : aucun autre champ `_token` écrit à la main dans `templates/` ; la boîte « Supprimer un import » (RG-99) rend son jeton par `form_end` (attribut présent). Rien d'autre à corriger.
- **Tests** : `tests/Navigateur/ExclusionOperationTest::testRG93ExclusionApresUnAutreFormulaire` (ratio enregistré, puis « Exclure » accepté) reproduit l'anomalie ; `tests/Functional/ExclusionOperationTest::testRG93JetonDoubleParLeNavigateur` vérifie l'attribut et l'unicité des identifiants sur chaque bouton.

## Couverture
Scénarios : 16/16 ; cas limites : 52/52.

Aucun manque.

## Points des itérations précédentes
- [C1] Résolu (itération 2) : position de la liste conservée.
- [C2] Résolu (itération 2) : message annoncé par la région `#annonce-panneau`.
- [C3] Résolu (itération 2) : injoignable et erreur interne testés pour les deux boutons.
- [C4] Résolu (itération 2) : couvertures partielles complétées.
- [C6] Résolu (itération 2) : `nombreExclues` sans défaut.
- [C7] Accepté : focus par donnée de session à usage unique.

## À corriger
Aucun.

## Remarques non bloquantes
- [C5] Contraste de la ligne exclue : à confirmer en recette (scénario 12, clair et sombre).
- [C8] `ElementHistorique::$division` duplique `$operation` pour une division. Lisibilité seulement.
- [C9] La clé `panneau-defilement` reste en sessionStorage après un envoi en échec ou une ligne supprimée (RG-37) : un rechargement ultérieur d'une page de panneau, dans le même onglet, rétablit cette ancienne position. Sans perte ni erreur.
- [C10] `src/Controller/LigneController.php`, `formulairesExclusion()` — `(int) $element->operation->getId()` : cast contraire à la règle PHPStan du projet (« jamais de cast pour faire taire une erreur »). Sans effet réel (opération toujours persistée), mais `getId() ?? throw new \LogicException(...)` respecterait la règle.

## Écarts fonctionnels
Aucun.
