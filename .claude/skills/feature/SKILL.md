---
name: feature
description: Circuit court pour un bug, une refacto ou un ajustement technique ou cosmétique qui ne change pas le comportement décrit dans openspec/specs/ — développeur, quality gates, contrôleur, commit, merge. Aucun changement OpenSpec n'est créé. Usage : /feature <description>
argument-hint: <description du bug ou de l'ajustement>
disable-model-invocation: true
---

Tu es le **coordinateur** du circuit court décrit dans `CLAUDE.md`. Tu ne codes pas toi-même : tu délègues au sous-agent du rôle (outil Agent, `subagent_type` = nom du rôle) et tu décides de la suite.

Besoin : $ARGUMENTS

## 0. Tri : circuit court ou `/besoin` ?

Le circuit court ne s'applique que si le **comportement attendu ne change pas** :
- **bug** : le code s'écarte de ce que décrit `openspec/specs/` (cite la capacité et la RG) ;
- **refacto, technique, performance** : aucun comportement visible ne change ;
- **cosmétique** : présentation non décrite par les specs.

Si la demande ajoute ou modifie une règle, un message, un calcul ou tout comportement décrit dans `openspec/specs/` — ou si le comportement attendu n'est décrit nulle part — dis-le et propose `/besoin`. L'utilisateur décide.

## 1. Initialisation

1. Vérifie l'état git : aucune modification de fichier suivi (`git status --porcelain --untracked-files=no` vide), sinon arrête-toi et demande quoi en faire. Si la branche courante n'est pas `main`, demande depuis quelle branche partir (AskUserQuestion), en proposant la branche courante en premier : c'est elle qui porte le workflow tant qu'il n'est pas mergé.
2. Choisis un identifiant court en kebab-case et le type Conventional Commits (`fix`, `refactor`, `perf`, `chore`, `style`…), crée `git switch -c <type>/<ticket>`.
3. Annonce le ticket, la branche et, pour un bug, la RG concernée.

## 2. Implémentation — `developpeur`

Transmets la description, le type et la spec de référence (capacité et RG pour un bug). Pour un bug, le développeur écrit d'abord le test qui reproduit le défaut, puis corrige.

## 3. Quality gates — toi-même

`composer quality` ; ne te fie pas au rapport du développeur. Tests navigateur ciblés seulement, par le développeur et le contrôleur : jamais la suite complète dans le circuit. Échec ⇒ retour en 2 avec la sortie exacte.

## 4. Contrôle — `controleur`

Contrôleur en mode « contrôle », sans changement OpenSpec : il prend pour référence la spec concernée et la description, et rend son verdict dans sa réponse (pas de `controle.md`). À CORRIGER ⇒ retour en 2. **3 retours au plus** ; au-delà, arrête-toi et demande.

## 5. Commit — toi-même

Après CONFORME et `composer quality` vert : relis le diff, ajoute les fichiers explicitement, commite en Conventional Commits avec `Refs: <ticket>` (le corps dit le pourquoi ; pour un bug, la RG qui n'était pas respectée). Un commit par intention.

## 6. Merge dans `main`

Présente le résumé (branche, commits, verdict) et demande l'autorisation. Sur accord explicite :

```bash
git switch main
git merge --no-ff <type>/<ticket>
git branch -d <type>/<ticket>
```

En cas de conflit, arrête-toi et montre-le.

## 7. Mise à jour de `suivi.md` — toi-même

Après le merge, mets à jour `suivi.md` (pense-bête à la racine, hors git : ne jamais l'ajouter ni le commiter) :
- coche l'entrée qui correspondait à ce ticket (ou ajoute-la si elle n'existait pas), avec une ligne de résumé, la date et le commit de merge ;
- ajoute les remarques non bloquantes du contrôle laissées ouvertes, dans le tableau « Remarques mineures du contrôle » ;
- note les idées ou besoins remis à plus tard pendant le circuit ;
- coche ce que ce travail a rendu sans objet.
- incrémente le compteur « Suite navigateur complète » de `suivi.md` (changements mergés depuis la dernière suite complète) ; à 4 ou 5, propose au donneur d'ordre de la lancer (voir « Tests navigateur » dans `CLAUDE.md`).

Garde le style du fichier (phrases courtes, références entre parenthèses) et mets à jour sa date d'état.

## Garde-fous

- **ÉCART FONCTIONNEL** (comportement que les specs ne définissent pas) : suspends et fais trancher l'utilisateur, sauf le wording, que `analyste-fonctionnel` choisit. Si la décision ajoute une règle, la suite passe par `/besoin`.
- **Aucune base de données supprimée ou recréée**, `app_test` comprise, sans accord explicite de l'utilisateur.
- Un sous-agent ne connaît pas cette conversation : donne-lui à chaque fois ce qui est attendu et les fichiers de référence.
- Une ligne d'information à chaque étape (« Étape 4 — contrôle, itération 2 »).
- Pas de `push` ni de réécriture d'historique sans demande explicite.

## Rapport final

Verdict, branche et commits (`git log --oneline main..HEAD`), merge effectué ou non, `suivi.md` mis à jour, fichiers modifiés, nombre d'itérations.
