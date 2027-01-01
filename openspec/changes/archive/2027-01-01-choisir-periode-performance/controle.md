# Contrôle — choisir-periode-performance (itération 3)

**Verdict : CONFORME**

## Preuves
- composer quality : code 0, lancé par le coordinateur, journal relu (3184 tests, 15585 assertions). Relancés ici : 1018 tests unitaires du portefeuille, verts.
- Tests navigateur ciblés : `PeriodeCalculTest` : 6 tests, 92 assertions, verts à l'itération 2, non relancés (pages, scripts et styles inchangés depuis ; itération 1, motif plus large : 113 tests verts).
- openspec validate --strict : valide.
- Tâches : 79/79 cochées.
- Modifié depuis l'itération 2 : `ValeurConnueTest.php` seul. Code inchangé : empreinte des fichiers suivis identique, aucun fichier de code non suivi modifié.
- Mutations : les 3 restées vertes à l'itération 2 sont détectées. Code rétabli, empreintes identiques.
- Recalcul indépendant (itération 2, code identique depuis) : 47 975 lignes-périodes fictives, aucun écart.

## Couverture
Scénarios : 52/52 ; cas limites : 102/102.

Aucun manque.

## À corriger
Rien.

## Remarques non bloquantes
- [C12] Non couvert par RG-283 : division publiée en ligne, sans aucun cours conservé entre sa date et la date demandée. L'ancien cours est alors multiplié par la nouvelle quantité, comme sur la frise (RG-187). Obtenu seulement avec des données fabriquées. À joindre au besoin séparé sur la valeur actuelle et les actions gratuites.

Points résolus :
- [C1] ordre par défaut à la date de fin : testé.
- [C2] performance « — » sans valeur au début : testé.
- [C3] perte totale du portefeuille : testé.
- [C4] chiffres clés du panneau : testés.
- [C5] portefeuille sans performance annualisée : testé.
- [C6] deux divisions sans équivalent : le cours du test suit maintenant la première, seule la seconde est en cause.
- [C7] ligne visible par les seules actions reçues : testé.
- [C8] ordre alphabétique des noms : testé.
- [C9] « Derniers cours » avec une fin passée : testé.
- [C10] paramètre `$auPlusTot` : commenté et testé.
- [C11] date égale à celle de la division ou de l'effet, avec un cours ce jour-là : deux cas ajoutés.

## Écarts fonctionnels
Aucun. [E1] tranché par le donneur d'ordre (« Valeur inconnue », round 2) : RG-283, CL-43, code et tests concordent.
