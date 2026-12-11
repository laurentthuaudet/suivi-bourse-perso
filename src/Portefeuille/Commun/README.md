# Commun

N'y ranger que ce qu'**au moins deux sous-domaines** de `src/Portefeuille/` utilisent (`Detention`, `Liste`, `Panneau`, `Performance`, `Repartition`, …).

- Utilisé par un seul sous-domaine : la classe va dans ce sous-domaine.
- Utilisé par un seul sous-domaine aujourd'hui et un second demain : elle reste dans le premier, on la déplace ici quand le second apparaît.

Cela évite que `Commun` devienne un fourre-tout.
