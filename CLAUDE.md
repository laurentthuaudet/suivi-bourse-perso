# projetN — Projet Symfony

Les bonnes pratiques Symfony générales (Flex, autowiring, attributs, outils `debug:*`) sont dans `AGENTS.md` :

@AGENTS.md

En cas de conflit, ce fichier-ci prime.

## Workflow par rôles

Deux circuits selon la nature du ticket :

| Circuit | Commande | Pour |
|---------|----------|------|
| **Complet** | `/besoin <description>` | Nouvelle fonctionnalité, nouvelle règle métier, changement de comportement visible |
| **Court** | `/feature <description>` | Bug, refacto, ajustement technique ou cosmétique |

### Circuit amont (spécification) — `/besoin`

```
[A] Donneur d'ordre (humain) ► .workflow/<ticket>/besoin.md   (besoin brut, mot pour mot)
   │
   ▼
[B] analyste-fonctionnel ────► spec.md (BROUILLON)
   │   ◄── questions / réponses avec le donneur d'ordre (3 rounds max)
   ▼
[C] Relecture croisée, en parallèle :
   │   lead-tech ────────────► avis-lead-tech.md   (faisabilité, impacts, estimation)
   │   testeur-fonctionnel ──► avis-testeur.md     (testabilité, cas limites)
   │   ✗ → retour [B]  (2 cycles max)
   ▼
[D] Donneur d'ordre : validation ► spec.md VALIDÉE v1.0
   │
   ▼
 Circuit de développement ci-dessous, étapes [1] à [6]
   │
   ▼
[E] Donneur d'ordre : recette métier ► recette-metier.md
       KO conformité → anomalie, retour [2]
       KO besoin mal exprimé → demande d'évolution, retour [B] (spec v1.1)
```

### Circuit de développement — `/feature` (ou suite de `/besoin`)

```
 Besoin (ou spec.md validée)
   │
   ▼
[1] lead-tech ─────────► .workflow/<ticket>/plan.md        (conception technique + traçabilité)
   │
   ▼
[2] developpeur ───────► code + tests unitaires            (implémente le plan)
   │
   ▼
[3] Quality gates (automatique, bloquant)
   │   lint, PHPStan, PHP-CS-Fixer, PHPUnit
   │   ✗ → retour [2]
   ▼
[4] reviewer ──────────► .workflow/<ticket>/review.md      (APPROUVÉ / CHANGEMENTS DEMANDÉS)
   │   ✗ → retour [2]
   ▼
[5] testeur-fonctionnel ► .workflow/<ticket>/recette.md    (tests fonctionnels vs critères)
   │   ✗ → retour [2]
   ▼
[6] lead-tech ─────────► .workflow/<ticket>/validation.md  (GO / NO-GO final)
```

### Rôles

| Rôle | Qui | Responsabilité | Écrit du code applicatif ? |
|------|-----|----------------|----------------------------|
| Donneur d'ordre (MOA / PO) | **Humain** (l'utilisateur) | Exprime le besoin, tranche toutes les questions métier, valide la spec et la recette métier | — |
| Analyste fonctionnel (MOE fonctionnelle) | `analyste-fonctionnel` | Transforme le besoin en spec, pose les questions, intègre les réponses et les relectures | Non |
| Lead tech | `lead-tech` | Relecture de spec (faisabilité), conception technique, validation finale | Non |
| Développeur | `developpeur` | Implémentation + tests unitaires | Oui |
| Reviewer | `reviewer` | Revue de code : conformité à la spec, correction, sécurité, conventions Symfony | Non |
| Testeur fonctionnel | `testeur-fonctionnel` | Relecture de spec (testabilité), tests fonctionnels, guide de recette métier | Tests uniquement |

### Règles

- **Le donneur d'ordre est le seul à décider du fonctionnel.** Aucun agent ne tranche une règle métier, même évidente : il la pose en question.
- **`spec.md` validée = source de vérité fonctionnelle.** Le plan, les tests et la review s'y réfèrent par identifiant (RGn, CAn). Une spec n'est jamais modifiée après validation sans nouvelle version et nouvelle validation.
- **Écart fonctionnel** : tout agent qui rencontre un comportement non défini par la spec (ou le plan, sans spec) le signale sous le titre « ÉCART FONCTIONNEL ». Le circuit s'arrête jusqu'à décision du donneur d'ordre.
- **Séparation des rôles** : celui qui écrit le code ne le valide pas. Le reviewer et le testeur ne corrigent pas le code applicatif, ils renvoient au développeur.
- **Les fichiers `.workflow/<ticket>/` sont la source de vérité** entre les rôles. Chaque rôle lit les fichiers des étapes précédentes.
- **Boucle limitée** : au-delà de 3 allers-retours sur une même étape, on s'arrête et on demande à l'humain.
- **Rien n'est « terminé » sans preuve** : sortie des commandes de test/analyse à l'appui.

## Definition of Done

- [ ] Toutes les règles de gestion et tous les critères d'acceptation (de `spec.md`, ou de `plan.md` sans spec) couverts par au moins un test
- [ ] Aucun écart fonctionnel ouvert
- [ ] `composer quality` vert (voir ci-dessous)
- [ ] Travail commité sur la branche du ticket, messages au format Conventional Commits
- [ ] `review.md` au statut APPROUVÉ, sans point bloquant ouvert
- [ ] `recette.md` au statut VALIDÉE
- [ ] `validation.md` au statut GO
- [ ] Migrations Doctrine générées et réversibles si le schéma change
- [ ] Circuit `/besoin` uniquement : `recette-metier.md` acceptée par le donneur d'ordre

## Quality gates (commandes)

Une seule commande, qui doit sortir en code 0 :

```bash
composer quality
```

Elle enchaîne, et chaque étape peut être lancée seule :

| Script | Contenu |
|--------|---------|
| `composer lint` | `lint:container`, `lint:yaml config`, `lint:twig templates`, `doctrine:schema:validate --skip-sync` |
| `composer cs` | PHP-CS-Fixer en lecture seule (`@Symfony`, `@PHP8x5Migration`, `declare(strict_types=1)` obligatoire) — corriger avec `composer cs:fix` |
| `composer phpstan` | PHPStan **niveau max** + extensions Symfony, Doctrine, PHPUnit |
| `composer test` | PHPUnit 13 — échoue sur toute dépréciation, notice ou warning |

Règles PHPStan : corriger la cause, jamais de `@phpstan-ignore`, de baseline, de cast ou de `@var` pour faire taire une erreur.

## Git

- **`main` ne reçoit jamais de commit direct** : chaque besoin ou ticket est développé sur sa propre branche, créée depuis `main` à jour, puis mergé.
- **Nom de branche** : `<type>/<ticket>` avec le type Conventional Commits dominant — `feat/export-commandes-csv`, `fix/calcul-tva`, `refactor/service-facturation`, `chore/maj-symfony`.
- **Commits** au format [Conventional Commits](https://www.conventionalcommits.org/) :

  ```
  <type>(<scope>): <description à l'impératif, en minuscule, sans point final>

  <corps optionnel : le pourquoi, pas le comment>

  Refs: <ticket>
  ```

  - Types : `feat`, `fix`, `refactor`, `perf`, `test`, `docs`, `style`, `build`, `ci`, `chore`, `revert`
  - Scope : le domaine métier ou technique touché (`commande`, `auth`, `workflow`…), facultatif
  - Rupture de compatibilité : `feat(api)!: …` et pied `BREAKING CHANGE: …`
  - Un commit = une intention. Les fichiers `.workflow/<ticket>/` sont versionnés avec le code qu'ils concernent.
- **Qui commite** : le coordinateur (commandes `/besoin` et `/feature`), à des jalons définis, jamais un sous-agent. Aucun commit si `composer quality` échoue.
- **Merge** : `git merge --no-ff` dans `main`, uniquement après accord explicite de l'utilisateur, puis suppression de la branche locale. Pas de `push`, pas de réécriture d'historique (`rebase`, `--force`, `reset --hard`) sans demande explicite.

## Environnement local

- PHP 8.5 (NTS) installé via winget, Composer dans `%LOCALAPPDATA%\ComposerBin`, tous deux dans le PATH utilisateur (rouvrir le terminal après installation).
- Pas de CLI Symfony : serveur de dev avec `php -S 127.0.0.1:8000 -t public`, commandes avec `php bin/console`.
- PostgreSQL 18 local (service Windows `postgresql-x64-18`, port 5432), client : `C:\Program Files\PostgreSQL\18\bin\psql.exe`.
- Bases : `app` (dev) et `app_test` (test, suffixe ajouté automatiquement par `config/packages/doctrine.yaml`). Rôle `app` avec droit `CREATEDB`.
- Identifiants réels uniquement dans des fichiers non versionnés : `.env.local` (dev) **et** `.env.test.local` (l'environnement de test ne lit pas `.env.local`). Ne jamais afficher ni commiter leur contenu.
- Après un `git pull` ou un changement de branche : `php bin/console doctrine:migrations:migrate -n` puis la même commande avec `--env=test`.

## Conventions Symfony

- **PHP 8.5, Symfony 8.x**, `declare(strict_types=1);` partout
- Avant d'utiliser une API Symfony, vérifier qu'elle existe en 8.x (`vendor/symfony/`, `composer show symfony/*`) : les dépréciations de la 7.x sont supprimées en 8.0, ne pas reproduire des exemples d'anciennes versions
- Exploiter le PHP moderne quand ça clarifie le code :
  - 8.4 : property hooks, visibilité asymétrique (`public private(set)`), `new Foo()->bar()` sans parenthèses, `array_find()` / `array_any()` / `array_all()`
  - 8.5 : pipe operator `|>`, `clone($obj, [...])` (clone with), `#[\NoDiscard]`, `array_first()` / `array_last()`, extension `Uri`
- Attributs PHP (`#[Route]`, `#[ORM\...]`, `#[Assert\...]`) plutôt que YAML ; PHPUnit en attributs (`#[Test]`, `#[DataProvider]`), pas d'annotations docblock
- Contrôleurs fins : la logique métier va dans des services (`src/Service/` ou par domaine)
- Injection de dépendances par constructeur, services `readonly` quand possible
- Pas de requête SQL dans les contrôleurs ou les templates : passer par les Repository
- Validation des entrées via Form ou `#[MapRequestPayload]` + contraintes Validator
- Sécurité : Voters pour les autorisations, jamais de vérification de rôle en dur dans un template sans `is_granted`
- Tests : `tests/Unit/` (sans kernel), `tests/Functional/` (WebTestCase / KernelTestCase)
