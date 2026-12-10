# Design — Interrompre les courbes de la frise hors des périodes de détention

## Context

Motivation et périmètre : voir `proposal.md`. Règles : delta `specs/02-performance-lignes/spec.md` (RG-169 à RG-173, RG-177, RG-191 à RG-195). Ni schéma, ni dépendance, ni nouvelle demande aux sources de cours : seul change le format des données de dessin de la frise (archives `2026-12-09-afficher-frise-operations` et `2026-12-09-tracer-valeur-ligne-frise`).

## Decisions

- **D1 — Un tronçon par période.** `TronconDeFrise::decouper()` rend un tronçon par période de détention (RG-191), avec ses seuls flux retenus (RG-195) et sans les flux des ventes du jour qui la clôt (RG-192) ; un seul tronçon, du premier flux retenu à la fin de l'axe, quand les périodes ne sont pas calculables (RG-193) ; aucun sans période (RG-194). `FriseLigne` en tire l'argent net engagé et le placement CW8 (parts remises à zéro à chaque tronçon) ; `ValeurDeLaLigne` parcourt les mêmes périodes.
- **D2 — Format JSON : séries plates avec marqueur de coupure.** `escalier`, `ligne.j/c` et `cw8.j/c` gardent leur forme (couples ou tableaux parallèles). Entre deux tronçons, un marqueur est inséré au lendemain de la fin du tronçon précédent : `[jour, null]` pour l'escalier, `c = null` pour `ligne` et `cw8`. Après le dernier tronçon, aucun marqueur : la série s'arrête à son dernier point. Chaque tronçon a un point à son dernier jour (l'escalier ne le recevait plus du contrôleur).
- **D3 — Coupure dans Chart.js.** Le contrôleur convertit `null` en `NaN` (avec `parsing: false`, `null` serait lu comme zéro) : Chart.js ne relie pas un point `NaN` à ses voisins (`spanGaps` faux). Un point isolé (tronçon d'un seul jour) reçoit un rayon de 3 pixels, les autres points aucun.
- **D4 — Infobulle.** `infobulleDuJour` cherche, pour chaque série, le dernier point au plus tard le jour survolé ; un jour avant le premier point, après le dernier, ou dont le point est une coupure (`null`) n'a pas de valeur. Sans valeur d'argent net engagé, aucune infobulle (RG-173).
- **D5 — Message RG-194.** `FriseLigne::$sansPeriode` ; rendu par Twig comme les autres messages de la frise.
