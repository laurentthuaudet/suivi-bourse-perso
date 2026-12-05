## Context

Le thème suit aujourd'hui `prefers-color-scheme` (RG-68), via un bloc `@media` dans `assets/styles/app.css` et `color-scheme: light dark`. Turbo (8.0.23) est installé : les navigations remplacent le `<body>` sans recharger la page. Aucune donnée n'est enregistrée côté serveur (RG-92).

## Décisions

- **Attribut `data-theme` sur `<html>`** (`clair` | `sombre`), absent pour « Comme l'appareil ». Le CSS garde un seul jeu de variables par thème : les valeurs sombres passent dans deux sélecteurs, `:root[data-theme="sombre"]` et `@media (prefers-color-scheme: dark) { :root:not([data-theme="clair"]) }`. Les valeurs ne changent pas (hors périmètre : pas de nouvelles couleurs).
- **`color-scheme`** : `light dark` par défaut, `light` pour `data-theme="clair"`, `dark` pour `data-theme="sombre"` (barres de défilement, bouton de fichiers, listes déroulantes, RG-68). La balise `<meta name="color-scheme">` reste `light dark` : la propriété CSS prime.
- **Stockage** : `localStorage`, clé `theme`, valeurs `clair` / `sombre` ; « Comme l'appareil » supprime la clé. Sans limite de durée, propre à chaque navigateur, partagé entre onglets (RG-92). Tout accès est dans un `try/catch` : si le stockage est refusé, le choix s'applique à la page en cours (attribut posé) et rien n'est retenu, sans message.
- **Anti-flash** : petit script **inline synchrone** dans `<head>` de `base.html.twig`, placé avant la feuille de style, qui lit `localStorage` et pose `data-theme` avant le premier rendu. Les inline scripts sont autorisés (aucune CSP dans le projet). Pas de `defer`/module pour ce script.
- **Turbo** : `<html>` n'est pas remplacé par une visite Turbo ; l'attribut posé survit, mais un autre onglet peut avoir changé le choix. Un écouteur `turbo:before-render` relit `localStorage` et pose l'attribut sur `<html>` avant l'échange du body (prochain affichage de page, RG-92). Le champ est dans le `<body>` : à chaque rendu, il est réaligné sur le choix lu (`turbo:load`/connexion du contrôleur).
- **Champ** : `<select id="theme">` avec `<label for>` « Thème » dans `<header class="entete">`, géré par un contrôleur Stimulus `theme` (`change` → pose l'attribut, écrit le stockage). **Rendu masqué par défaut** (`hidden`) et révélé par le contrôleur : sans scripts, il n'est jamais affiché (RG-92). Le champ est `inert` avec le reste de la page quand une boîte ou le panneau est ouvert (comportement existant, à vérifier). Pas de rechargement ni de requête : tri, recherche, saisie, message et défilement ne sont pas touchés.
- **Dialogues** : `<dialog>` hérite des variables de `:root` ; aucune règle propre au thème n'est à ajouter. Les pages de secours et la page de message (RG-37, RG-43, RG-82) étendent `base.html.twig` et reçoivent donc le champ et le script ; à vérifier pour chaque gabarit autonome.
- **Écart de conception à surveiller** : si une page de secours ne passe pas par `base.html.twig`, y ajouter le même script et le même champ plutôt que de dupliquer le thème.

## Risques

- Éclair de l'autre thème : couvert par le script inline synchrone ; test navigateur qui enregistre le thème de la première peinture (`injecterAvantChargement` / observation de `data-theme` à `DOMContentLoaded`).
- Contrastes : les valeurs sont inchangées, mais les mesures de RG-68 doivent être rejouées avec un thème choisi à l'opposé de l'appareil.
