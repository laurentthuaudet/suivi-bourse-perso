# Commun

N'y ranger que ce qu'utilisent **au moins deux sous-domaines** de `src/Portefeuille/` (`Detention`, `Liste`, `Panneau`, `Performance`, `Repartition`, …), ou **un sous-domaine et un autre domaine** de `src/` (`Objectif`, `Cours`, …).

- Utilisé par un seul sous-domaine et par aucun autre domaine : la classe va dans ce sous-domaine.
- Utilisé par un seul sous-domaine aujourd'hui et un second demain : elle reste dans le premier, on la déplace ici quand le second apparaît.

Cela évite que `Commun` devienne un fourre-tout.
