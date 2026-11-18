# <ticket> — <titre>

**Statut : BROUILLON | EN RELECTURE | VALIDÉE**
**Version : 0.1** — **Donneur d'ordre :** <nom> — **Validée le :** <date ou —>

## 1. Contexte et objectif

Pourquoi on fait ça, quel problème métier cela résout.

**Indicateur de réussite :** comment on saura que c'est utile (ex. « l'admin n'a plus besoin d'exporter à la main depuis la base »).

## 2. Acteurs et droits

| Acteur | Rôle Symfony | Peut… | Ne peut pas… |
|--------|--------------|-------|--------------|
| Administrateur | `ROLE_ADMIN` | ... | ... |
| Visiteur anonyme | — | ... | ... |

## 3. User stories

- **US1** — En tant que <acteur>, je veux <action> afin de <bénéfice>.
- **US2** — ...

## 4. Règles de gestion

- **RG1** — <règle précise, sans ambiguïté : calcul, contrainte, condition>
- **RG2** — ...

États et transitions (si objet à cycle de vie) :

```
brouillon ──publier──► publié ──archiver──► archivé
```

## 5. Critères d'acceptation

Chaque critère est rattaché à une règle de gestion ou une user story.

- **CA1** (RG1) —
  Étant donné <contexte>
  Quand <action>
  Alors <résultat observable>
- **CA2** (RG1, cas d'erreur) — ...

## 6. Données

| Champ | Type / format | Obligatoire | Contraintes / valeurs limites | Exemple |
|-------|---------------|-------------|-------------------------------|---------|
| email | email | oui | unique, 180 car. max | jean@exemple.fr |

## 7. Écrans et interactions

Description textuelle de chaque écran : champs affichés, actions possibles, messages de succès et d'erreur (texte exact si important).

## 8. Cas d'erreur et cas limites

- Liste vide, doublon, saisie invalide, accès non autorisé, ressource supprimée entre-temps, volumétrie…

## 9. Hors périmètre

- Ce qui **ne sera pas** fait dans ce ticket, explicitement.

## 10. Questions ouvertes

- **Q1** — <question> *(bloquante / non bloquante)*

## 11. Journal des décisions

| Date | Décision | Décidée par |
|------|----------|-------------|
| <date> | <réponse à Q1 : ...> | Donneur d'ordre |
