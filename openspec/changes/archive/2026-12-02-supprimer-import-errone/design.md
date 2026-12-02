# Design

## Context

Voir `proposal.md` et les deltas `01-import-operations` et `02-performance-lignes`. Ce qui justifie l'avis technique : première suppression de données de l'application, et une information à retenir sur la ligne (RG-36).

- `operation.ligne_id` et `operation.import_id` sont des clés étrangères NOT NULL, sans cascade et non différables ; `ligne` et `import` ne se référencent pas.
- `Ligne::$instrumentDate` (privée, lue seulement par `renseignerInstrument()`) est la date de l'opération qui a fourni le nom : une opération strictement plus ancienne est sans effet.
- `ImportOperations::lignesDesOperations()` parcourt **toutes** les opérations du fichier, ignorées comprises.
- L'import prend le verrou `import-operations` (`symfony/lock`, store `flock`), puis écrit dans une transaction. L'actualisation des cours et la saisie d'un ratio ne prennent pas ce verrou.

## Goals / Non-Goals

**Goals:** suppression tout ou rien, sérialisée avec les imports, sans changement de schéma ni reprise de données.

**Non-Goals:** suppression logique, historique des noms et symboles, conservation des fichiers, verrou sur l'actualisation des cours.

## Decisions

### D1 — RG-36, RG-39, RG-40 : date sentinelle dans `instrument_date`, schéma inchangé

| Option | Pour | Contre |
|--------|------|--------|
| **`instrument_date` = 0001-01-01** (retenu) | Aucune migration ; `renseignerInstrument()` inchangée | Valeur conventionnelle, à nommer et documenter |
| `instrument_date` NULL | Plus explicite | Migration ; `down()` devrait remplir les NULL, donc réintroduire la sentinelle |
| Booléen « à remplacer » | Explicite | Migration ; à remettre à faux dès la première opération de l'import, sinon la plus récente ne l'emporte pas |
| Date de la plus récente opération restante | Aucune migration | Contredit RG-36 : un import plus ancien ne remplacerait pas le nom |

Mise en œuvre dans `Ligne` : constante privée, méthode `remplacerInstrumentAuProchainImport()`, seule à écrire la sentinelle, et méthode `instrumentARemplacer(): bool`, seule à la reconnaître. Le docblock de `$instrumentDate` la mentionne. `renseignerInstrument()` ne change pas.

**Ajustement de l'import (RG-39)**, dans `ImportOperations::lignesDesOperations()`, seul endroit modifié dans l'import :

1. juste après `parIsin()`, **avant la boucle**, relever les codes ISIN des lignes dont `instrumentARemplacer()` est vrai (la première opération appliquée efface la sentinelle) ;
2. pour ces seules lignes, appliquer `renseignerInstrument()` à leurs opérations triées par date croissante (tri stable de PHP : à date égale, ordre du fichier) ;
3. pour les autres lignes, existantes ou créées par cet import, garder la boucle actuelle dans l'ordre du fichier.

Avec ce tri, chaque opération passe la comparaison et `$symbole ?? $this->symbole` ne retient que les symboles non vides : la ligne finit avec le nom de la plus récente et le symbole non vide le plus récent. Les opérations ignorées (RG-04) comptent, comme aujourd'hui.

- Écarté : trier toutes les opérations du fichier. Cela changerait le choix du symbole des imports ordinaires (RG-05), hors périmètre.
- Écarté : trier dans `enregistrer()` ou dans le lecteur. Cela toucherait aussi la détection des doublons (RG-04).

Cas limites de RG-36, RG-39 et RG-40 (par lecture du code) :

| Cas | Résultat |
|-----|----------|
| Prochain import plus ancien | Toute date d'export est postérieure à la sentinelle : remplacé |
| Plusieurs opérations dans cet import | Nom de la plus récente, quel que soit l'ordre du fichier ; à date égale, la dernière du fichier |
| La plus récente n'a pas de symbole, une plus ancienne en a un | Symbole non vide le plus récent de cet import, quel que soit l'ordre du fichier (RG-39) |
| Opérations toutes ignorées (RG-04) | Elles passent aussi par `lignesDesOperations()` : remplacé |
| Aucun symbole dans cet import | Nom remplacé, symbole conservé (RG-39) |
| Fichier refusé | Rien n'est écrit : la sentinelle reste |
| Imports suivants | `instrument_date` est la date de l'opération qui a fourni le nom ; comparaison actuelle, sans ajout : reste 2024, import de 2020 puis de 2022, 2022 l'emporte (RG-40) |
| Import suivant plus ancien que l'opération qui a fourni le nom | Sans effet (RG-40) |
| Import suivant plus récent ou de même date, sans symbole | Nom remplacé, symbole conservé (RG-40) |
| Ligne sans opération créée par l'import supprimé | Non touchée |
| Suppressions successives | Sans effet supplémentaire |

### D2 — Un service `SuppressionImport`, une transaction, un ordre fixe

Dans `src/Import/`, appelé avec l'**identifiant** de l'import. Dans `EntityManager::wrapInTransaction()` :

1. `find()` de l'import ; absent : résultat « déjà supprimé » (RG-35), rien n'est écrit ;
2. lecture des identifiants des lignes touchées (`SELECT DISTINCT` sur ses opérations) ;
3. `DELETE` DQL des opérations de l'import ; le nombre renvoyé est le <n> du message. Les ratios partent avec elles ;
4. `DELETE` DQL des lignes **touchées** sans aucune opération (`NOT EXISTS`) ; le nombre renvoyé est le <l> (RG-33). Le cours est porté par la ligne ;
5. chargement des lignes touchées restantes et appel de la méthode de D1 ;
6. `remove()` de l'import, `flush`, commit.

- Toute exception annule l'ensemble (RG-32). Les clés étrangères restent le filet de sécurité : une ligne qui a encore une opération ne peut pas être supprimée.
- Le DQL contourne les entités déjà chargées : ne charger ni opération ni ligne avant l'étape 5.
- Écarté : `ON DELETE CASCADE` (migration, suppression silencieuse, pas de décompte) ; `remove()` opération par opération (jusqu'à 10 000 requêtes).
- L'étape 4 se limite aux lignes touchées : un import sans opération doit afficher « 0 ligne(s) » (RG-32).
- Les requêtes vont dans les Repository ; les trois nombres de RG-31 sont des `COUNT`, recalculés à chaque affichage. Le message final donne les nombres réellement supprimés.

### D3 — Concurrence : le même verrou que l'import

`SuppressionImport` prend le verrou `import-operations` (constante partagée avec `ImportOperations`) **avant** d'ouvrir la transaction et le relâche après le commit, dans un `finally`.

- Deux suppressions simultanées : la seconde attend, ne trouve plus l'import, RG-35. Pour cela, le contrôleur ne charge pas l'import avant le service (pas de `MapEntity` : il donnerait un 404 ou une entité périmée).
- Import et suppression simultanés : exécutés l'un après l'autre. Sans verrou, l'import pourrait rattacher une opération à une ligne en cours de suppression, ou ignorer (RG-04) une opération sur le point de disparaître.
- La suppression peut attendre la fin d'un import qui récupère des taux de change : accepté.
- Actualisation des cours simultanée : Doctrine n'écrit que les colonnes modifiées, donc `instrument_date` est préservée ; sur une ligne supprimée, la mise à jour touche 0 ligne sans erreur (entité sans version). Idem pour un ratio saisi au même moment. Pas de verrou.

### D4 — Écrans

- Confirmation en GET sans aucun effet, suppression en POST (Form et CSRF, `PageExpiree::MESSAGE`, sur le modèle d'`ActualiserCoursType`), puis redirection vers « Imports ».
- « Plus récent » (RG-30, RG-34) : un seul ordre, `(importe_le, id)`.
- Heure de Paris (RG-30, RG-31) : PHP tourne en UTC sur ce poste, donc `importe_le` est enregistré en UTC. Conversion à l'affichage seulement, avec un seul filtre Twig (dans `FormatExtension`) pour la liste et la confirmation, fuseau `Europe/Paris` : les imports passés sont couverts, été comme hiver. Ne pas changer le fuseau de PHP : il servirait à relire les valeurs déjà enregistrées.

### D5 — Ligne ou division supprimée (RG-37, RG-38)

Dans `LigneController`, les arguments d'entité deviennent nullables (`?Ligne $ligne`, `#[MapEntity(id: 'division')] ?Operation $division`) : le résolveur de Doctrine fournit alors `null` au lieu de lever une 404. Contrôles dans cet ordre, avant le formulaire :

| Situation | Réponse |
|-----------|---------|
| Ligne absente (`historique` et `ratioDivision`) | Message « erreur » de RG-37, redirection vers `ligne_liste` |
| Ligne présente, division absente | Message « erreur » de RG-38, redirection vers `ligne_historique` |
| Opération présente, mais d'une autre ligne ou pas une division | 404 actuelle conservée : adresse forgée, inaccessible depuis l'interface |

- Écarté : un écouteur global des 404, qui toucherait toutes les routes.
- Les identifiants PostgreSQL ne sont pas réattribués : une ligne recréée par un réimport a un nouvel identifiant, donc l'ancienne page donne bien RG-37.
- Une ligne qui n'a jamais existé est indiscernable d'une ligne supprimée : même réponse.

### D6 — Tests

- `HistoriqueTest::testRG14LigneInconnue` attend une 404 sur `/ligne/999999` : le remplacer par un test RG-37 (redirection vers `/`, message de RG-37). Ce n'est pas une régression : RG-37 change ce comportement, qu'aucune spec ne décrivait.
- RG-37 : historique rechargé, ratio enregistré, ligne recréée par réimport. RG-38 : division supprimée, ligne conservée, ratio des autres divisions inchangé.
- RG-30, RG-31 : les deux dates UTC (hiver, été) de la proposition.
- Incident en cours de suppression : écouteur Doctrine `preRemove` sur `Import` qui lève une exception, donc après les `DELETE` ; vérifier que tout est conservé, en relisant les données avec un entity manager neuf (`wrapInTransaction()` ferme le sien).
- Concurrence : tester RG-35 séquentiellement (confirmation ouverte, import supprimé, confirmation envoyée) ; la prise du verrou se vérifie en revue ou avec un store en mémoire.
- RG-36, RG-39, RG-40 : un test par cas du tableau D1, avec le fichier trié dans les deux sens pour « plusieurs opérations » et pour le symbole absent ; un test de non-régression sur un import ordinaire (ordre du fichier toujours appliqué au symbole).
- Aucune base n'est supprimée ni recréée.

## Risks / Trade-offs

- [Perte définitive de données] → confirmation chiffrée (RG-31), avertissement (RG-34), transaction unique. Pas de sauvegarde automatique.
- [Sentinelle affichée ou utilisée dans un calcul] → propriété privée ; seul `instrumentARemplacer()` est exposé, jamais la date.
- [Ratio enregistré pendant la suppression elle-même] → si la division disparaît entre sa lecture et l'écriture, rien n'est enregistré mais « Ratio de division enregistré. » s'affiche. Fenêtre de quelques millisecondes, un seul utilisateur : accepté.
- [Fuseau de PHP modifié plus tard] → les heures d'import passées seraient décalées ; ne pas le modifier sans reprise.
- [Ligne sans opération créée par un import] → possible aujourd'hui si une opération ignorée (ID connu) porte un autre code ISIN. Comportement existant, non corrigé ici ; une telle ligne n'est supprimée par aucun import.
- [Performance] → quelques requêtes ; index existants sur `import_id` et `ligne_id`.

## Migration Plan

Aucune migration ni reprise de données. Retour arrière : revenir au code précédent suffit ; il lit la sentinelle comme une date très ancienne, donc sans erreur. Les données supprimées ne reviennent qu'en réimportant les fichiers.

## Open Questions

Aucune. Écarts fonctionnels signalés par le lead-tech, tous tranchés le 02/12/2026 :

- **EF-1** (imports suivants, RG-40) : option A, on compare à l'opération qui a fourni le nom (donneur d'ordre) → D1, sans ajout.
- **EF-2** (symbole absent de la plus récente, RG-39) : option B, symbole non vide le plus récent du premier import suivant la suppression (donneur d'ordre) → D1. Le flou équivalent de RG-05 pour les imports ordinaires reste hors périmètre.
- **EF-3** (RG-30, RG-31) : heure de Paris, imports passés compris (analyste) → D4.
- **EF-4** (page restée ouverte) : RG-37 et RG-38 (analyste) → D5.
