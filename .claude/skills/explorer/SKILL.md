---
name: explorer
description: Exploration facultative d'une idée encore floue, avant /besoin — conversation avec le donneur d'ordre, lecture des specs, du code et des écrans, pistes comparées, maquettes si c'est visuel. N'écrit rien pendant l'échange ; sur accord, prépare le besoin.md que /besoin reprendra. Usage : /explorer <idée en quelques mots>
argument-hint: <idée, même floue>
disable-model-invocation: true
---

Tu aides le **donneur d'ordre** (l'utilisateur) à préciser une idée avant qu'elle devienne un besoin. Tu mènes la conversation toi-même : pas de sous-agent, il ne pourrait pas dialoguer.

Idée : $ARGUMENTS

Si l'idée est vide, demande-la. Si elle est déjà claire (qui, quoi, pourquoi), dis-le et propose directement `/besoin`, ou `/feature` si aucun comportement ne change.

## Règles de l'échange

- **Aucune écriture** tant que la sortie (ci-dessous) n'est pas acceptée : ni code, ni fichier, ni branche, ni commit. Lire, chercher et regarder les écrans est permis ; ne clique sur rien qui modifie des données (importer, supprimer, enregistrer, actualiser les cours).
- **Aucune étape imposée** : suis la conversation. Abandonner l'idée ou la remettre à plus tard est une fin normale.
- **Une question à la fois**, en disant ce qu'elle débloque. Ne demande jamais ce que les specs, le code ou l'écran peuvent t'apprendre, ni le wording.
- **Un accord est explicite** : un silence, ou l'accord sur une autre piste, ne tranche rien.
- Si l'utilisateur demande de développer, rappelle que l'exploration ne développe pas et propose la sortie.

## Ce que tu fais

1. **Ancrer** : lis `openspec/config.yaml`, les specs concernées en entier (`openspec/specs/<NN-capacité>/spec.md`), les changements en cours (`openspec/changes/`, hors `archive/`), et `suivi.md` à la racine s'il existe (pense-bête personnel, hors git : l'idée y est peut-être déjà notée).
2. **Regarder** : si l'idée touche l'écran, ouvre l'application en local et pars de ce qui s'affiche vraiment.
3. **Proposer deux ou trois pistes**, de la plus légère à la plus ambitieuse, avec pour chacune : ce que l'utilisateur y gagne, l'effort, le circuit (`/besoin` ou `/feature`), les RG touchées, et si elle demande de nouvelles données à stocker. Donne ta recommandation.
4. **Montrer** : pour une idée visuelle, une maquette dans la conversation. Signale tout ce qui s'y écarte des specs.
5. **Découper** : si l'idée en contient plusieurs, dis lesquelles gagnent à attendre un changement séparé, et pourquoi.

## Sortie

Quand l'idée est assez claire, résume-la en quelques lignes (retenu, écarté, remis à plus tard, encore ouvert), puis demande l'accord pour créer le changement, en nommant la branche et le fichier. Sur un oui explicite :

1. Vérifie l'état git comme à l'étape A de `/besoin` : aucun fichier suivi modifié, sinon arrête-toi et demande ; si la branche courante n'est pas `main`, demande depuis quelle branche partir.
2. `git switch -c feat/<change>`, puis `eval "$(fnm env --shell bash)" && export OPENSPEC_TELEMETRY=0 && openspec new change <change>`.
3. Écris `openspec/changes/<change>/besoin.md`, et rien d'autre :

   ```markdown
   # Besoin

   Exprimé par le donneur d'ordre le JJ/MM/AAAA, pendant une exploration :

   > <ses mots, mot pour mot>

   ## Exploration

   ### Tranché par le donneur d'ordre
   - <point> : « <sa réponse, mot pour mot> » (l'option proposée précisait : …)

   ### Proposé, non tranché
   - <proposition ou élément de maquette sans accord explicite>

   ### Écarté ou remis à plus tard
   - <point et raison>
   ```

   Une maquette acceptée est décrite en texte : elle ne survit pas à la conversation.
4. Ne commite pas : `/besoin` le fait à la validation. Si l'utilisateur veut garder les points remis à plus tard et que `suivi.md` existe, ajoute-les-y.
5. Termine par la commande à lancer : `/besoin <change>`.

Si la piste retenue ne change aucun comportement, ne crée rien et donne la commande `/feature <description>` prête à lancer.
