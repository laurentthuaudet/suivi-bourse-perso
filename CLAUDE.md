# projetN — Projet Symfony

Les bonnes pratiques Symfony générales (Flex, autowiring, attributs, outils `debug:*`) sont dans `AGENTS.md` :

@AGENTS.md

En cas de conflit, ce fichier-ci prime.

## Workflow OpenSpec

Le comportement de l'application est décrit dans `openspec/` ([OpenSpec](https://github.com/Fission-AI/OpenSpec)) :

- `openspec/specs/<NN-capacité>/spec.md` : **ce que fait l'application aujourd'hui**, par capacité, règles préfixées par leur identifiant (RG-nn) ;
- `openspec/changes/<change>/` : un changement en cours (`besoin.md`, `proposal.md`, deltas `specs/`, `design.md` éventuel, `tasks.md`, `controle.md`, `recette-metier.md`) ;
- `openspec/changes/archive/` : les changements terminés, avec leur pourquoi ;
- `openspec/config.yaml` : contexte du projet et règles d'écriture des specs.

Deux circuits selon la nature de la demande :

| Circuit | Commande | Pour |
|---------|----------|------|
| **Complet** | `/besoin <description>` | Tout ajout ou changement de comportement : nouvelle fonctionnalité, règle, calcul, message |
| **Court** | `/feature <description>` | Bug (le code s'écarte de `openspec/specs/`), refacto, ajustement technique ou cosmétique : **aucun changement de comportement** |

### Avant les circuits — `/explorer` (facultatif)

Pour une idée encore floue : `/explorer <idée>` ouvre une conversation (pistes, maquettes, une question à la fois) sans rien écrire. Sur accord du donneur d'ordre, elle crée la branche et `besoin.md`, que `/besoin <change>` reprend à l'étape B. Une idée claire va directement à `/besoin` ou `/feature`.

Elle se mène dans la conversation principale, sans sous-agent, avec le modèle de la session : Opus conseillé.

### Circuit complet — `/besoin`

```
[A] Donneur d'ordre ► openspec/changes/<change>/besoin.md   (mot pour mot)
   ▼
[B] analyste-fonctionnel ► proposal.md + deltas de specs     (BROUILLON)
   │   ◄── questions de niveau 1 au donneur d'ordre (3 rounds max, tout le circuit)
   ▼
[C] lead-tech ► design.md     (seulement si risque technique : schéma, intégration, performance)
   ▼
[D] Donneur d'ordre : validation de la proposition ► VALIDÉE   (une seule fois)
   ▼
[E] developpeur ► tasks.md, puis code + tests          ► quality gates (bloquant)
   ▼
[F] controleur ► controle.md  (CONFORME / À CORRIGER)  ✗ → retour [E]
   ▼
[G] Donneur d'ordre : recette métier (3 scénarios au plus) ► recette-metier.md
   │   KO conformité → retour [E] ; KO besoin mal exprimé → retour [B]
   ▼
[H] openspec archive ► deltas fusionnés dans openspec/specs/
   ▼
[I] Merge dans main (accord explicite)
   ▼
[J] Mise à jour de suivi.md (pense-bête hors git)
```

### Circuit court — `/feature`

```
developpeur (test qui reproduit, puis correction) ► quality gates ► controleur ► commit ► merge ► suivi.md
```

Aucun changement OpenSpec : la référence est la spec existante. Si le comportement attendu doit changer, ou n'est décrit nulle part, on bascule sur `/besoin`.

### Rôles

| Rôle | Qui | Modèle | Responsabilité | Écrit du code ? |
|------|-----|--------|----------------|-----------------|
| Donneur d'ordre | **Humain** (l'utilisateur) | — | Exprime le besoin, tranche les questions de niveau 1, valide la proposition et la recette métier, autorise le merge | — |
| Analyste fonctionnel | `analyste-fonctionnel` | Opus | Proposition, deltas de specs, cas limites, choix par défaut, wording, questions au donneur d'ordre | Non |
| Développeur | `developpeur` | Sonnet | `tasks.md` (et `design.md` courant), code, **tous** les tests | Oui |
| Contrôleur | `controleur` | Opus | Revue du diff, couverture des scénarios et cas limites, preuves relancées, guide de recette métier | Non |
| Lead tech (à la demande) | `lead-tech` | Opus | `design.md` d'un changement à risque technique | Non |

### Qui décide quoi

| Niveau | Sujets | Décideur |
|--------|--------|----------|
| 1 | Ce qui change un chiffre ou un calcul, le périmètre, une perte ou une altération de données, une dépendance externe, un coût, un risque | **Donneur d'ordre**, par une question |
| 2 | Tri, cases vides, formats, bornes techniques, états vides, comportement d'un formulaire | **Analyste**, dans la section « Choix par défaut » de la proposition ; veto du donneur d'ordre à la validation ou à la recette |
| 3 | Wording : messages, libellés, boutons | **Analyste seul**, selon le guide de style de `openspec/config.yaml` ; jamais soumis au donneur d'ordre |

Dans le doute entre 1 et 2, c'est 1. Aucun autre agent ne tranche le fonctionnel, quel que soit le niveau.

### Règles

- **`openspec/specs/` = vérité sur le comportement actuel.** Elle n'est modifiée que par l'archivage d'un changement validé, jamais à la main. Tests et contrôle s'y réfèrent par RG et par scénario (CA-nn).
- **Une proposition validée = contrat du changement.** Avant l'archivage, une correction modifie directement la proposition et les deltas (décision notée dans la section « Décisions »). Une réponse du donneur d'ordre vaut validation du point tranché ; une revalidation n'est demandée que pour un point de niveau 1 qu'il n'a pas tranché. Après l'archivage, toute évolution est un nouveau changement.
- **Specs courtes, tests exhaustifs** : un ou deux scénarios par règle ; la liste complète des cas limites est dans la proposition et chacun devient un test qui cite sa RG.
- **Écart fonctionnel** : tout agent qui rencontre un comportement non décrit le signale sous le titre « ÉCART FONCTIONNEL ». L'analyste tranche les niveaux 2 et 3 ; pour le niveau 1, la partie concernée s'arrête jusqu'à décision du donneur d'ordre.
- **Séparation des rôles** : celui qui écrit le code ne le valide pas. Le contrôleur ne corrige pas, il renvoie au développeur.
- **Boucle limitée** : au-delà de 3 retours vers le développeur, on s'arrête et on demande à l'humain.
- **Bases de données** : aucun agent ne supprime ni ne recrée une base, `app_test` comprise, sans accord explicite du donneur d'ordre.
- **Rien n'est « terminé » sans preuve** : sortie des commandes à l'appui.

## Definition of Done

- [ ] Chaque scénario des deltas et chaque cas limite de la proposition couvert par au moins un test qui passe
- [ ] Toutes les tâches de `tasks.md` cochées
- [ ] Aucun écart fonctionnel ouvert
- [ ] `composer quality` vert (voir ci-dessous) et `openspec validate --all --strict` vert
- [ ] Tests navigateur **ciblés** verts si le changement touche les boîtes de dialogue, `assets/`, `importmap.php` ou une page qui en ouvre une (voir « Tests navigateur » ci-dessous) ; la suite complète n'en fait pas partie
- [ ] `controle.md` au verdict CONFORME
- [ ] Migrations Doctrine générées et réversibles si le schéma change
- [ ] Recette métier acceptée par le donneur d'ordre (si le changement est visible à l'écran)
- [ ] Changement archivé : `openspec/specs/` à jour
- [ ] Travail commité sur la branche du changement, messages au format Conventional Commits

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
| `composer test` | PHPUnit 13 réparti sur plusieurs processus (ParaTest), une base par processus — échoue sur toute dépréciation, notice ou warning. Pour un seul test, sans parallélisme : `php bin/phpunit --filter <motif>` (base `app_test`) |

`composer test:navigateur` lance à part, dans un vrai Chrome (Symfony Panther, base `app_test_navigateur`), les tests de `tests/Navigateur/` ; il n'est pas compris dans `composer quality`. Le pilote Chrome est installé par `vendor/bin/bdi detect drivers` (dossier `drivers/`, non versionné) et se remet à niveau après une mise à jour majeure de Chrome.

### Tests navigateur

La suite complète dure 15 à 20 minutes : elle est **hors des circuits** `/besoin` et `/feature`.

Pendant `composer test:navigateur`, un PowerShell compagnon (`tests/Support/EmpecheurDeVeille.php`, lancé par `tests/bootstrap.php`) empêche la veille de Windows et s'arrête seul avec PHP ; sans effet hors Windows.

- **Dans un circuit**, le développeur et le contrôleur ne lancent que les tests navigateur que le changement crée ou modifie, et ceux des pages ou des contrôleurs Stimulus qu'il touche : `composer test:navigateur -- --filter '<motif>'` (par exemple `'PanneauImportTest|PanneauLigneTest'`). Le motif lancé et le résultat figurent dans le rapport et dans `controle.md`.
- **Suite complète, à part** : lancée par le coordinateur, sur `main` à jour, après 4 ou 5 changements mergés depuis la dernière suite complète (compteur dans `suivi.md`), ou plus tôt à la demande du donneur d'ordre. Une seule suite à la fois. Un échec y ouvre un `/feature` (ou un `/besoin` si le comportement attendu n'est pas décrit).

Règles PHPStan : corriger la cause, jamais de `@phpstan-ignore`, de baseline, de cast ou de `@var` pour faire taire une erreur.

## Git

- **`main` ne reçoit jamais de commit direct** : chaque besoin ou ticket est développé sur sa propre branche, créée depuis `main` à jour, puis mergé.
- **Nom de branche** : `<type>/<ticket>` avec le type Conventional Commits dominant — `feat/export-commandes-csv`, `fix/calcul-tva`, `refactor/service-facturation`, `chore/maj-symfony`. Pour `/besoin`, le ticket est le nom du changement OpenSpec.
- **Commits** au format [Conventional Commits](https://www.conventionalcommits.org/) :

  ```
  <type>(<scope>): <description à l'impératif, en minuscule, sans point final>

  <corps optionnel : le pourquoi, pas le comment>

  Refs: <ticket>
  ```

  - Types : `feat`, `fix`, `refactor`, `perf`, `test`, `docs`, `style`, `build`, `ci`, `chore`, `revert`
  - Scope : le domaine métier ou technique touché (`commande`, `auth`, `workflow`…), facultatif
  - Rupture de compatibilité : `feat(api)!: …` et pied `BREAKING CHANGE: …`
  - Un commit = une intention. Les fichiers `openspec/changes/<change>/` sont versionnés avec le code qu'ils concernent ; l'archivage fait l'objet de son propre commit.
- **Qui commite** : le coordinateur (commandes `/besoin` et `/feature`), à des jalons définis, jamais un sous-agent. Aucun commit si `composer quality` échoue.
- **Merge** : `git merge --no-ff` dans `main`, uniquement après accord explicite de l'utilisateur, puis suppression de la branche locale. Pas de `push`, pas de réécriture d'historique (`rebase`, `--force`, `reset --hard`) sans demande explicite.

## Environnement local

- PHP 8.5 (NTS) installé via winget, Composer dans `%LOCALAPPDATA%\ComposerBin`, tous deux dans le PATH utilisateur (rouvrir le terminal après installation).
- Pas de CLI Symfony : serveur de dev avec `php -S 127.0.0.1:8000 -t public`, commandes avec `php bin/console`.
- Import de plusieurs fichiers, prérequis PHP du serveur : `output_buffering` actif (ou `display_startup_errors=Off`) et `max_file_uploads` à 16 au moins.
- OpenSpec 2.x (CLI `openspec`, paquet npm `@fission-ai/openspec`), Node.js géré par fnm : charger l'environnement avant chaque appel, et couper la télémétrie :
  - Bash : `eval "$(fnm env --shell bash)" && export OPENSPEC_TELEMETRY=0`
  - PowerShell : `fnm env --shell powershell | Out-String | Invoke-Expression; $env:OPENSPEC_TELEMETRY='0'`
- PostgreSQL 18 local (service Windows `postgresql-x64-18`, port 5432), client : `C:\Program Files\PostgreSQL\18\bin\psql.exe`.
- Bases : `app` (dev) et `app_test` (test, suffixe ajouté automatiquement par `config/packages/doctrine.yaml`). Rôle `app` avec droit `CREATEDB`. La suite en parallèle utilise en plus `app_test1`, `app_test2`… : `composer test:bases` crée celles qui manquent et applique les migrations, sans rien supprimer (`composer test` le fait avant chaque passage). Le nombre de processus est défini dans `tests/parallele.php`.
- Identifiants réels uniquement dans des fichiers non versionnés : `.env.local` (dev) **et** `.env.test.local` (l'environnement de test ne lit pas `.env.local`). Ne jamais afficher ni commiter leur contenu.
- Après un `git pull` ou un changement de branche : `php bin/console doctrine:migrations:migrate -n` puis la même commande avec `--env=test`, et une troisième avec `--env=test` et `TEST_TOKEN=_navigateur` (base `app_test_navigateur` des tests navigateur, créée une seule fois). Les bases `app_test1`, `app_test2`… se mettent à jour avec `composer test:bases`.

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
