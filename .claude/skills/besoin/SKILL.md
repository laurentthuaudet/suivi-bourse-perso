---
name: besoin
description: Circuit OpenSpec pour une nouvelle fonctionnalité ou tout changement de comportement visible — proposition et deltas de specs par l'analyste, validation par le donneur d'ordre, planification et implémentation par le développeur, contrôle, recette métier, archivage des specs puis merge. Usage : /besoin <description du besoin> | /besoin <change-existant>
argument-hint: <description du besoin en quelques phrases, ou nom d'un changement en cours>
disable-model-invocation: true
---

Tu es le **coordinateur** du circuit décrit dans `CLAUDE.md`. L'utilisateur est le **donneur d'ordre** : il tranche les questions de niveau 1 (voir « Qui décide quoi » dans `CLAUDE.md`). Ne lui soumets jamais le wording. Tu ne rédiges ni la proposition ni le code : tu délègues aux sous-agents (outil Agent, `subagent_type` = nom du rôle) et tu fais le relais.

Besoin : $ARGUMENTS

Avant toute commande `openspec` : `eval "$(fnm env --shell bash)" && export OPENSPEC_TELEMETRY=0` (Bash) — voir « Environnement local » dans `CLAUDE.md`.

## A. Initialisation

- **Si l'argument est le nom d'un dossier `openspec/changes/<change>/`** : reprends ce changement à l'étape qui correspond à son état (`besoin.md` sans `proposal.md`, par exemple après `/explorer` → B ; proposition au statut BROUILLON → B ; VALIDÉE sans tâches cochées → E ; etc.). Bascule sur sa branche si besoin.
- **Sinon** :
  1. Si le besoin tient en quelques mots, demande au donneur d'ordre de le décrire : qui, quoi, pourquoi. S'il hésite encore sur ce qu'il veut, propose `/explorer`.
  2. Vérifie l'état git : aucune modification de fichier suivi (`git status --porcelain --untracked-files=no` vide), sinon arrête-toi et demande quoi en faire — ne mets jamais rien de côté toi-même. Si la branche courante n'est pas `main`, demande depuis quelle branche partir (AskUserQuestion), en proposant la branche courante en premier : c'est elle qui porte le workflow tant qu'il n'est pas mergé.
  3. Choisis un nom de changement en kebab-case, à l'impératif, qui décrit le travail (`exporter-commandes-csv`) et crée la branche `git switch -c feat/<change>`.
  4. `openspec new change <change>`, puis écris `openspec/changes/<change>/besoin.md` : le besoin **mot pour mot**, daté.
- Annonce : « Étape A — changement `<change>` créé sur `feat/<change>` ».

## B. Proposition — `analyste-fonctionnel`

Boucle, **3 rounds de questions au plus** :

1. Appelle l'analyste en mode « proposition » (chemin du changement, contenu de `besoin.md`).
2. S'il renvoie des questions, transmets-les au donneur d'ordre : questions à choix par AskUserQuestion (4 par appel au plus, proposition de l'analyste en premier avec « (Recommandé) ») ; questions ouvertes en texte, numérotées.
3. Ajoute les réponses, datées et mot pour mot, à `besoin.md` (section « Réponses du donneur d'ordre »), puis relance l'analyste.

Avant de transmettre une question, vérifie son niveau : une question de niveau 2 ou 3 retourne à l'analyste, qui tranche.

Les 3 rounds comptent **toutes** les questions du circuit, d'où qu'elles viennent (analyste, lead-tech, développeur, contrôleur). Au-delà, arrête-toi et demande au donneur d'ordre s'il veut continuer à préciser ou réduire le périmètre.

## C. Avis technique — `lead-tech` (seulement si nécessaire)

Lis la section « Impact » de `proposal.md`. Appelle le lead-tech **uniquement** si le changement crée ou modifie le schéma de données, demande une reprise de données, ajoute une dépendance ou une intégration externe, ou présente un risque de performance. Annonce ta décision en une ligne (« Avis technique : non nécessaire, aucun impact sur les données »). Ses questions ouvertes passent par l'analyste (mode « révision »), qui tranche les niveaux 2 et 3 ; celles de niveau 1 vont au donneur d'ordre (B.2).

## D. Validation — donneur d'ordre

Présente un résumé court, avec le lien vers chaque fichier :
- pourquoi (une phrase) ;
- règles ajoutées, modifiées ou retirées, une ligne chacune avec sa RG et sa capacité ;
- nombre de cas limites retenus ;
- **choix par défaut** de l'analyste, une ligne chacun : le donneur d'ordre peut en refuser ;
- avis technique s'il y en a un.

Demande explicitement : valider / modifier. Tant que ce n'est pas validé, **rien n'est développé**. Cette validation est demandée **une seule fois** : ensuite, une réponse du donneur d'ordre vaut validation du point tranché. Ne redemande une validation que si l'analyste a repassé le statut à BROUILLON. Validé → analyste en mode « validation », puis commit :

```
docs(<change>): valider la proposition

Refs: <change>
```

## E. Planification et implémentation — `developpeur`

1. Développeur en mode « planification » → `tasks.md` (et `design.md` si utile). Montre la liste des tâches en une ligne par groupe, à titre d'information : pas de validation demandée.
2. Développeur en mode « implémentation ».
3. **Quality gates, par toi-même** : `composer quality` et `openspec validate <change> --strict` (les tests navigateur ciblés sont lancés par le développeur et le contrôleur ; jamais la suite complète dans le circuit). Échec ⇒ retour en E.2 avec la sortie exacte.

## F. Contrôle — `controleur`

Contrôleur en mode « contrôle » → `controle.md`. À CORRIGER ⇒ retour en E.2 avec `controle.md`. **3 retours au plus** vers le développeur sur l'ensemble du circuit ; au-delà, arrête-toi et résume le blocage.

Verdict CONFORME : relis le diff (`git status`, rien d'inattendu : fichiers temporaires, `dump()`, secrets), ajoute les fichiers explicitement (code, tests, migrations, `openspec/changes/<change>/`) et commite en Conventional Commits (`feat(<scope>): …`, `Refs: <change>`), un commit par intention.

## G. Recette métier — donneur d'ordre

Si le changement a un effet visible à l'écran (sinon, annonce que la recette métier est sans objet et passe à H) :

1. Contrôleur en mode « guide de recette métier » → `recette-metier.md` : trois scénarios au plus, sinon renvoie-le-lui.
2. Présente le guide ; demande OK / KO scénario par scénario ; écris le verdict dans la section « Résultats ».
3. KO :
   - le livrable ne respecte pas les deltas → **anomalie** : retour en E.2 ;
   - les deltas ne correspondaient pas au vrai besoin, ou un choix par défaut est refusé → analyste en mode « révision », revalidation (D) seulement si le statut repasse à BROUILLON, puis E.
4. Tout OK → commit `test(<change>): consigner la recette métier acceptée`.

## H. Archivage

1. `openspec archive <change> --yes` : les deltas sont fusionnés dans `openspec/specs/` et le changement part dans `openspec/changes/archive/`.
2. `openspec validate --specs --strict` doit passer.
3. Commit `docs(<change>): archiver le changement dans les specs` (`Refs: <change>`).

## I. Merge dans `main`

Présente le résumé (branche, `git log --oneline main..HEAD`, recette acceptée, specs mises à jour) et demande l'autorisation de merger. Sur accord explicite :

```bash
git switch main
git merge --no-ff feat/<change>
git branch -d feat/<change>
```

En cas de conflit, arrête-toi et montre-le : ne le résous pas seul.

## J. Mise à jour de `suivi.md` — toi-même

Après le merge, mets à jour `suivi.md` (pense-bête à la racine, hors git : ne jamais l'ajouter ni le commiter) :
- coche l'entrée qui correspondait à ce besoin (ou ajoute-la si elle n'existait pas), avec une ligne de résumé, la date et le commit de merge ;
- ajoute les remarques non bloquantes du contrôle laissées ouvertes, dans le tableau « Remarques mineures du contrôle » ;
- note les idées ou besoins remis à plus tard pendant le circuit, et le dossier archivé dans « Pour mémoire » ;
- coche ce que ce travail a rendu sans objet.
- incrémente le compteur « Suite navigateur complète » de `suivi.md` (changements mergés depuis la dernière suite complète) ; à 4 ou 5, propose au donneur d'ordre de la lancer (voir « Tests navigateur » dans `CLAUDE.md`).

Garde le style du fichier (phrases courtes, références entre parenthèses) et mets à jour sa date d'état.

## Garde-fous

- **ÉCART FONCTIONNEL** signalé par un agent : analyste en mode « révision ». Il tranche les niveaux 2 et 3, et le circuit continue ; pour le niveau 1, suspends la partie concernée jusqu'à la décision du donneur d'ordre. Ni le développeur, ni le contrôleur, ni toi ne tranchez un écart.
- Ne réponds **jamais** à la place du donneur d'ordre sur une question de niveau 1, même évidente.
- Ne relaie pas une affirmation d'agent (« aucune donnée réelle », « tout est couvert ») comme un fait sans l'avoir vérifiée ; sinon, attribue-la.
- **Aucune base de données supprimée ou recréée**, `app_test` comprise, sans accord explicite du donneur d'ordre.
- Un sous-agent ne voit pas cette conversation : donne-lui à chaque appel le chemin du changement, le mode attendu, et les nouvelles réponses du donneur d'ordre.
- Une ligne d'information à chaque changement d'étape (« Étape F — contrôle, itération 2 »).
- Commits uniquement sur la branche du changement, aux jalons prévus (D, F, G, H). Pas de `push` ni de réécriture d'historique sans demande explicite.

## Rapport final

Statut (recette, archivage, merge, `suivi.md` mis à jour), branche et commits, capacités mises à jour dans `openspec/specs/`, nombre de rounds de questions et d'itérations de contrôle, liens vers les fichiers du changement archivé.
