# Suivi bourse perso

Application web personnelle pour suivre la **performance annualisée (XIRR)** des lignes d'un portefeuille d'actions, à partir des exports Excel du courtier.

Un seul utilisateur, une interface en français, et pas de compte à créer : l'application tourne en local.

## Ce qu'elle fait

- **Import des exports du courtier** : « Opérations » (achats, ventes, transferts entrants) et « Opérations sur titres » (dividendes, remboursements et autres sommes perçues, divisions d'actions, fusions, regroupements et autres événements de titres, dont l'effet sur les quantités n'est pas pris en compte), un ou plusieurs fichiers à la fois. Un fichier invalide est refusé en entier, avec la ligne et le motif ; les opérations déjà importées sont ignorées.
- **Liste des lignes** : quantité détenue, valeur actuelle, total investi, total perçu, gain et performance annualisée de chaque action, détenue ou soldée. On peut la trier par colonne et y chercher une ligne par nom ou code ISIN, directement dans le navigateur.
- **Chiffres clés du portefeuille** : valeur actuelle, total investi, total perçu, gain total et performance globale.
- **Historique d'une ligne** : tous ses flux, son cours à jour et la saisie du ratio d'une division d'actions.
- **Cours en ligne** : le bouton « Actualiser les cours » récupère le dernier cours des actions détenues et le convertit en euros au taux de référence de la BCE.
- **Présentation** : utilisable sur téléphone, thème clair ou sombre selon l'appareil, contrastes vérifiés.

Le comportement de l'application est décrit règle par règle (RG-nn) dans [`openspec/specs/`](openspec/specs/).

## Stack

- PHP 8.5, Symfony 8.1, Doctrine ORM, PostgreSQL 18
- Twig, Turbo et Stimulus via AssetMapper : pas d'étape de build JavaScript
- PHPUnit 13, PHPStan au niveau max, PHP-CS-Fixer, et Symfony Panther pour les tests dans un vrai Chrome

## Installation

Prérequis :
- PHP 8.5 avec les extensions `bcmath`, `intl`, `xmlreader`, `zip` et `pdo_pgsql` ;
- Composer ;
- PostgreSQL ;
- Chrome, seulement pour les tests navigateur.

```bash
git clone https://github.com/laurentthuaudet/suivi-bourse-perso.git
cd suivi-bourse-perso
composer install
```

Créez un fichier `.env.local`, non versionné, avec l'accès à votre base :

```dotenv
DATABASE_URL="postgresql://<utilisateur>:<mot de passe>@127.0.0.1:5432/app?serverVersion=18&charset=utf8"
```

Puis créez la base et lancez le serveur de développement :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php -S 127.0.0.1:8000 -t public
```

L'application répond sur <http://127.0.0.1:8000>. Pour l'essayer, importez les deux fichiers fictifs du dossier [`.exemple/`](.exemple/).

Pour importer plusieurs fichiers à la fois, réglez `max_file_uploads` à 16 au moins et activez `output_buffering` dans le `php.ini`.

## Qualité

```bash
composer quality          # lint, PHP-CS-Fixer, PHPStan niveau max, PHPUnit
composer test:navigateur  # tests dans un vrai Chrome (Symfony Panther)
```

Les tests utilisent la base `app_test`. Sa connexion se règle dans `.env.test.local`, car l'environnement de test ne lit pas `.env.local`. Les tests navigateur utilisent la base `app_test_navigateur`. Le pilote Chrome s'installe avec `vendor/bin/bdi detect drivers`.

## Méthode de travail

Le projet est développé avec [Claude Code](https://claude.com/claude-code) et [OpenSpec](https://github.com/Fission-AI/OpenSpec). Chaque changement passe par des rôles séparés : analyste fonctionnel, développeur et contrôleur. Il passe aussi par des quality gates bloquantes et une recette métier, avant d'être archivé dans les specs.

- [`CLAUDE.md`](CLAUDE.md) décrit ce circuit.
- [`.claude/`](.claude/) contient les agents et les commandes.
- [`openspec/changes/archive/`](openspec/changes/archive/) garde chaque changement avec son pourquoi.

## Avertissements

- Les cours viennent de l'API **non officielle** de Yahoo Finance, sans garantie de disponibilité ni d'exactitude. Ce projet n'est affilié ni à Yahoo, ni à la BCE, ni à aucun courtier.
- Il s'agit d'un outil personnel de suivi, pas d'un conseil en investissement.

## Licence

[MIT](LICENSE)
