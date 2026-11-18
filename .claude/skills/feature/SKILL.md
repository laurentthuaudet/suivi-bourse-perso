---
name: feature
description: Circuit court de développement par rôles (lead-tech → developpeur → quality gates → reviewer → testeur-fonctionnel → validation lead-tech) pour un bug, une refacto ou un petit ajustement Symfony — ou pour développer un ticket dont la spec a été validée via /besoin. Usage : /feature <description> | /feature <ticket-existant>
argument-hint: <description du besoin>
disable-model-invocation: true
---

Tu es le **coordinateur** du workflow décrit dans `CLAUDE.md`. Tu ne codes pas toi-même : tu délègues chaque étape au sous-agent du rôle concerné (outil Agent, `subagent_type` = nom du rôle), tu lis les fichiers qu'ils produisent et tu décides de la suite.

Besoin : $ARGUMENTS

## 0. Initialisation

- **Si l'argument désigne un dossier existant `.workflow/<ticket>/` contenant une `spec.md`** : reprends ce ticket. La spec doit être au statut VALIDÉE, sinon arrête-toi et propose `/besoin` pour la finaliser. Vérifie que tu es sur la branche du ticket (`git branch --show-current`), sinon bascule dessus.
- **Sinon** :
  1. Vérifie l'état git : tu dois être sur `main` avec un arbre propre (`git status --porcelain` vide). Sinon, arrête-toi et demande à l'utilisateur quoi faire des modifications en cours — ne les mets jamais de côté ou ne les supprime jamais de toi-même.
  2. Choisis un identifiant de ticket court en kebab-case (ex. `calcul-tva`) et le type Conventional Commits dominant (`fix`, `refactor`, `perf`, `chore`, `feat`…).
  3. Crée la branche : `git switch -c <type>/<ticket>`.
  4. Crée `.workflow/<ticket>/` et écris le besoin mot pour mot dans `besoin.md`.
  Si le besoin introduit manifestement une **nouvelle fonctionnalité ou une nouvelle règle métier**, recommande `/besoin` à l'utilisateur avant de continuer (il peut choisir de rester sur le circuit court).
- Annonce le ticket et la branche à l'utilisateur.

## 1. Conception — `lead-tech`

Demande au lead-tech (mode conception) de produire `.workflow/<ticket>/plan.md`, en précisant si une spec validée existe.
Lis le plan. **S'il contient des questions ouvertes, arrête-toi et pose-les à l'utilisateur** (AskUserQuestion), puis renvoie les réponses au lead-tech pour mettre à jour le plan.
Montre ensuite à l'utilisateur la conception (et, sans spec, les critères d'acceptation) et attends son accord avant de continuer.

## 2. Implémentation — `developpeur`

Demande au developpeur d'implémenter `.workflow/<ticket>/plan.md` (et de traiter `review.md` / `recette.md` s'ils existent).

## 3. Quality gates — toi-même

Lance toi-même les commandes de la section « Quality gates » de `CLAUDE.md`. Ne te fie pas au rapport du développeur.
Échec ⇒ retour à l'étape 2 en transmettant la sortie exacte de l'erreur.

## 4. Review — `reviewer`

Demande au reviewer de relire le diff et d'écrire `.workflow/<ticket>/review.md`.
CHANGEMENTS DEMANDÉS ⇒ retour à l'étape 2.

## 5. Recette — `testeur-fonctionnel`

Demande au testeur (mode « recette ») d'écrire et lancer les tests fonctionnels de chaque exigence (`spec.md` si elle existe, sinon critères de `plan.md`) et d'écrire `.workflow/<ticket>/recette.md`.
REFUSÉE ⇒ retour à l'étape 2 (le reviewer repassera ensuite sur le correctif).

## 6. Validation — `lead-tech`

Demande au lead-tech (mode validation) d'écrire `.workflow/<ticket>/validation.md`.
NO-GO ⇒ retour à l'étape indiquée par le lead-tech.

## 7. Commit — toi-même

Après le GO uniquement, et si `composer quality` est vert :

1. `git status` puis relis le diff complet : rien d'inattendu (fichiers temporaires, `dump()`, secrets, `.env.local`).
2. Ajoute les fichiers explicitement (pas de `git add -A` aveugle) : code, tests, migrations, et `.workflow/<ticket>/`.
3. Commit au format Conventional Commits (voir `CLAUDE.md`), par exemple :

   ```
   fix(facturation): arrondir la TVA ligne par ligne

   La TVA était arrondie sur le total, ce qui créait des écarts d'un centime
   avec les factures papier.

   Refs: calcul-tva
   ```

   Si le travail regroupe des intentions distinctes (ex. une refacto préalable puis le correctif), fais un commit par intention.

## 8. Merge dans `main`

- **Si ce circuit a été lancé par `/besoin`** : ne merge pas, rends la main à `/besoin` (la recette métier vient avant le merge).
- **Sinon** : présente le résumé (branche, commits, statut GO) et demande à l'utilisateur l'autorisation de merger. Sur accord explicite :

  ```bash
  git switch main
  git merge --no-ff <type>/<ticket>
  git branch -d <type>/<ticket>
  ```

  En cas de conflit, arrête-toi et montre-le à l'utilisateur : ne le résous pas seul.

## Garde-fous

- **ÉCART FONCTIONNEL** signalé par un agent (comportement que ni la spec ni le plan ne définissent) : suspends le circuit et fais trancher l'utilisateur. Avec une spec : fais-la amender par `analyste-fonctionnel` (mode « demande d'évolution ») et revalider avant de reprendre. Sans spec : ajoute la décision au `plan.md` via le lead-tech. Ne laisse jamais un agent décider seul.
- Maximum **3 retours** vers le développeur au total. Au-delà, arrête-toi, résume le blocage et demande à l'utilisateur.
- Un sous-agent ne connaît pas cette conversation : donne-lui à chaque fois le chemin du ticket et ce qui est attendu de lui.
- Tiens l'utilisateur informé en une ligne à chaque changement d'étape (« Étape 4/6 — review, itération 2 »).
- Tous les commits se font sur la branche du ticket, jamais sur `main`, et seulement aux jalons prévus (étape 7). Pas de `push` ni de réécriture d'historique sans demande explicite.

## Rapport final

Statut GO/NO-GO, branche et commits créés (`git log --oneline main..HEAD`), merge effectué ou non, fichiers modifiés, nombre d'itérations par étape, liens vers les fichiers de `.workflow/<ticket>/`.
