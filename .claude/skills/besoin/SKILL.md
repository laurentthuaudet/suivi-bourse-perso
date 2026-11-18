---
name: besoin
description: Circuit complet pour une nouvelle fonctionnalité ou un changement de règle métier — expression du besoin par le donneur d'ordre, spécification par l'analyste fonctionnel, relecture croisée, validation, puis développement (/feature) et recette métier. Usage : /besoin <description du besoin>
argument-hint: <description du besoin en quelques phrases>
disable-model-invocation: true
---

Tu es le **coordinateur** du circuit amont décrit dans `CLAUDE.md`. L'utilisateur est le **donneur d'ordre** : c'est lui, et lui seul, qui tranche les questions métier. Tu ne rédiges pas la spec toi-même : tu délègues aux sous-agents (outil Agent, `subagent_type` = nom du rôle) et tu fais le relais entre eux et le donneur d'ordre.

Besoin : $ARGUMENTS

## A. Expression du besoin

- Si le besoin est vide ou tient en quelques mots, demande au donneur d'ordre de le décrire : qui, quoi, pourquoi.
- Vérifie l'état git : tu dois être sur `main` avec un arbre propre (`git status --porcelain` vide). Sinon, arrête-toi et demande à l'utilisateur quoi faire des modifications en cours — ne les mets jamais de côté ou ne les supprime jamais de toi-même.
- Choisis un identifiant de ticket en kebab-case et crée la branche `git switch -c feat/<ticket>` (une nouvelle fonctionnalité ou règle métier est un `feat`).
- Crée `.workflow/<ticket>/` et écris `besoin.md` avec le besoin **mot pour mot**, daté.
- Annonce le ticket et la branche : « Étape A/E — ticket `<ticket>` créé sur `feat/<ticket>` ».

## B. Spécification — `analyste-fonctionnel`

Boucle, **3 rounds de questions maximum** :

1. Appelle l'analyste en mode « analyse » sur le ticket.
2. S'il renvoie des questions, transmets-les au donneur d'ordre :
   - questions à choix → AskUserQuestion (4 questions max par appel, enchaîne si besoin) ; garde la proposition de l'analyste en première option avec « (Recommandé) » ;
   - questions ouvertes → pose-les en texte, numérotées, et attends la réponse.
3. Écris les réponses, datées et mot pour mot, à la suite de `besoin.md` (section « Réponses du donneur d'ordre »), puis relance l'analyste.

Si après 3 rounds il reste des questions bloquantes, dis-le au donneur d'ordre et demande-lui s'il veut continuer à préciser ou réduire le périmètre.

## C. Relecture croisée — `lead-tech` + `testeur-fonctionnel`

Lance **en parallèle** :
- `lead-tech` en mode « relecture de spec » → `.workflow/<ticket>/avis-lead-tech.md`
- `testeur-fonctionnel` en mode « relecture de spec » → `.workflow/<ticket>/avis-testeur.md`

S'il y a des remarques bloquantes : `analyste-fonctionnel` en mode « révision ». S'il en sort de nouvelles questions métier, repasse par le donneur d'ordre (B.2). **2 cycles de relecture maximum**, ensuite tu présentes les points restants au donneur d'ordre pour arbitrage.

## D. Validation de la spec — donneur d'ordre

Présente un résumé court de `spec.md` : user stories, règles de gestion (une ligne chacune), hors périmètre, estimation et risques du lead tech. Donne le lien vers le fichier complet.

Demande explicitement : valider / modifier. Tant que ce n'est pas validé, **rien n'est développé**.
Validé → `analyste-fonctionnel` en mode « validation » (statut VALIDÉE, version 1.0).

Puis commite le dossier `.workflow/<ticket>/` sur la branche :

```
docs(<ticket>): valider la spécification v1.0

Refs: <ticket>
```

Chaque nouvelle version de spec validée plus tard (demande d'évolution) fait l'objet du même type de commit (`docs(<ticket>): valider la spécification v1.1`).

## Développement

Lis `.claude/skills/feature/SKILL.md` et déroule ses étapes 1 à 7 (jusqu'au commit, **sans merger**) **sur le ticket et la branche existants** (ne recrée pas de ticket, ne repasse pas par le cadrage du besoin : le lead tech part de `spec.md` validée).

Règle de garde pendant le développement : si un agent signale un **ÉCART FONCTIONNEL** (comportement non couvert ou contredit par la spec), suspends le développement, fais traiter l'écart par l'analyste en mode « demande d'évolution », fais trancher le donneur d'ordre, revalide la spec (D), puis reprends.

## E. Recette métier — donneur d'ordre

Une fois le GO technique obtenu :

1. Demande au `testeur-fonctionnel` (mode « guide de recette métier ») d'écrire `.workflow/<ticket>/recette-metier.md` : comment lancer l'application et les scénarios manuels à dérouler, un par user story.
2. Présente le guide au donneur d'ordre et demande, scénario par scénario, OK ou KO avec description.
3. Écris le verdict dans `recette-metier.md` (section « Résultats »).
4. KO :
   - le livrable ne respecte pas la spec → **anomalie** : retour au développeur (étape 2 de /feature) ;
   - la spec ne correspondait pas au vrai besoin → **demande d'évolution** : retour à B, nouvelle version de la spec.
5. Tous les scénarios OK → commite `recette-metier.md` (`test(<ticket>): consigner la recette métier acceptée`).

## F. Merge dans `main`

Présente le résumé (branche, `git log --oneline main..HEAD`, version de spec, recette acceptée) et demande au donneur d'ordre l'autorisation de merger. Sur accord explicite :

```bash
git switch main
git merge --no-ff feat/<ticket>
git branch -d feat/<ticket>
```

En cas de conflit, arrête-toi et montre-le : ne le résous pas seul.

## Garde-fous

- Ne réponds **jamais** à la place du donneur d'ordre, même pour une question qui te semble évidente.
- Un sous-agent ne voit pas cette conversation : donne-lui à chaque appel le chemin du ticket, le mode attendu, et le contenu des réponses du donneur d'ordre s'il y en a de nouvelles.
- Une ligne d'information à chaque changement d'étape (« Étape C/E — relecture, cycle 1 »).
- Tous les commits se font sur la branche du ticket, jamais sur `main`, et seulement aux jalons prévus (spec validée, GO technique, recette acceptée). Pas de `push` ni de réécriture d'historique sans demande explicite.

## Rapport final

Statut (recette métier acceptée ou non, merge effectué ou non), branche et commits, version de la spec, nombre de rounds de questions et d'itérations, liens vers tous les fichiers de `.workflow/<ticket>/`.
