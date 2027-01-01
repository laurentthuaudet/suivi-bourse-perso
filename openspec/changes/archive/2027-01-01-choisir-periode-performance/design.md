# Design

## Context

Voir `proposal.md` et les deltas. Ce qui oriente la solution dans le code actuel :

- `Portefeuille` est le seul point d'entrée des calculs. `liste()` lit déjà toutes les opérations, triées par date, toutes les divisions publiées et toute la série du CW8. Elle ne lit les cours quotidiens que des lignes candidates à RG-249.
- `CalculPerformance::ligne()` produit `flux` et `fluxOperations`. Le XIRR, les totaux du portefeuille et le placement CW8 ne partent que de ces listes.
- La valorisation à une date passée n'existe que dans `ValeurDeLaLigne` (frise), en méthodes privées, derrière des contrôles qui refusent la courbe entière.
- `EtatListe::parametres()` alimente déjà presque tous les liens, formulaires et redirections. Les exceptions sont listées en D7.

Vocabulaire : les **bornes** sont la date de début et la date de fin ; le calcul **de vie** est celui d'aujourd'hui, sans période.

## Goals / Non-Goals

**Goals:** une seule formule pour chaque chiffre, avec ou sans période ; « Depuis le début » passe par le code actuel, sans requête de plus ; un nombre de requêtes indépendant du nombre de lignes ; une seule définition des paramètres d'adresse.

**Non-Goals:** aucun changement de schéma, aucune dépendance, aucun cache, aucune valeur stockée ; la frise ne change pas.

## Decisions

### D1 — Période : une demande, puis une période résolue ou rien

Nouveau sous-domaine `src/Portefeuille/Periode/` :

| Classe | Rôle |
|---|---|
| `ChoixPeriode` | Ce que dit l'adresse, sans l'interpréter : un raccourci (`Raccourci`, enum) ou deux textes. Portée par `EtatListe`. |
| `PeriodeResolue` | Résultat de `ChoixPeriode` + aujourd'hui + première opération : `?Periode`, erreurs par champ, raccourcis proposés, raccourci signalé, textes des champs, `aujourdhui`. Calcul pur. |
| `Periode` | `debut`, `fin`, `finitAujourdhui`. N'existe que si une période est **choisie** (RG-277). |

- **`null` veut dire « Depuis le début »**, y compris pour une période refusée, un raccourci inconnu ou non proposé, et des dates qui couvrent tout l'historique. Aucun calcul de période n'est alors exécuté : RG-277 et l'exception de RG-288 en découlent sans test particulier ailleurs.
- **Adresse** : `periode=annee|1an|3ans`, ou `debut=AAAA-MM-JJ&fin=AAAA-MM-JJ`. « Depuis le début » n'a aucun paramètre. Dès que `periode` est présent, les dates sont ignorées ; une valeur inconnue est abandonnée. Si une seule des deux dates est présente, l'autre vaut le texte vide, et `parametres()` émet les deux, même vides : la saisie refusée survit aux actions du panneau. Un texte est tronqué à 10 caractères ; un tableau ou un texte mal encodé vaut vide.
- **Lecture d'une date** : format strict, puis comparaison avec la date reformatée (`31/02` et `2025-02-31` sont refusés au lieu d'être décalés).
- **Ordre des contrôles** : chaque date seule (valide, puis bornée), puis début ≤ fin seulement si aucune n'est en erreur.
- **Un an plus tôt** : `modify('-1 year')` donne le 01/03/2027 pour le 29/02/2028 (vérifié). Retirer l'année, puis ramener le jour au dernier jour du mois.
- **Première opération** : dans `liste()`, la date de la première opération déjà chargée, sans requête. Pour le cadre du panneau seul, `OperationRepository::plusAncienneDate()`, et seulement si l'adresse demande une période.

Écarté : *une période « Depuis le début » avec des bornes réelles* : tout le calcul passerait par le nouveau chemin et la non-régression ne tiendrait plus qu'aux tests. *Un formulaire Symfony* : la même règle s'applique dans le panneau et les redirections, sans formulaire ; l'adresse est déjà lue ainsi pour le tri et la recherche.

### D2 — Valorisation à une date : extraire de la frise, sans ses refus

Nouveau sous-domaine `src/Portefeuille/Valorisation/`, partagé par la frise et la période. `CoursDeLaLigne`, `ConcordanceDivisions` et `ChangementAttendu` y sont déplacées. `ValorisationLigne` reçoit de `ValeurDeLaLigne`, à l'identique :

- la liste des changements attendus (divisions, effets, actions gratuites) ;
- les intervalles de recalage ;
- `valeur(quantité, jour)`, **non arrondie, avec le même ordre de calcul** : c'est lui qui garantit le même centime.

Chacun garde ses propres contrôles :

- la frise garde les siens, dans leur ordre (ratio, période, ancien titre, cours, taux, concordance) ;
- la période demande `valeurConnueAu(quantité, jour)`, `null` si l'une des conditions de RG-283 est remplie : pas de cours ou de taux, rattachement d'un ancien titre **après** ce jour, changement sans équivalent **ce jour ou après**.

`ConcordanceDivisions` n'expose que le plus ancien changement sans équivalent. La période a besoin du **plus récent** : ajouter la liste complète, `premierSansPaire` en étant le premier élément. Elle se calcule toujours sur **toutes** les opérations de la ligne, jamais sur celles de la période.

Le « Cours au <fin> » (RG-86) est `valeur(1, jour)`, avec le jour du cours retenu : aucune autre formule de recalage.

**Aujourd'hui** (RG-282), début ou fin, le cours est `Ligne::coursEur()`, jamais `cours_ligne`.

Écarté : *tracer la courbe et y lire deux points* : tout l'historique serait lu, et les refus de la frise s'appliqueraient. *Une seconde valorisation pour la période* : les règles de RG-187, RG-237 et RG-269 seraient en double.

### D3 — La quantité aux bornes vient du parcours unique

`ParcoursQuantites` reste calculé une fois, sur toute la vie. Deux ajouts :

- `JourDeParcours` reçoit `avantAchats` : solde après divisions et effets, avant achats et actions reçues. La quantité au début est celle de ce jour, sinon `quantiteLaVeille()` ;
- `ParcoursQuantites::entre(début, fin)` : les mêmes jours, restreints, sans recalcul. La fin est ouverte si la période finit aujourd'hui (une opération datée après aujourd'hui compte alors, RG-281).

Piège : `PeriodesDetention` rend une liste vide quand un ratio manque. La visibilité (RG-290) se décide donc sur les quantités : quantité au début > 0, ou un jour de la période avec `apresAchats` > 0, ou au moins un flux retenu. Sinon une ligne détenue à laquelle il manque un ratio serait masquée au lieu d'être écartée.

### D4 — La valeur au début est un flux, la valeur à la fin remplace la valeur actuelle

`CalculPerformance::ligne()` reçoit un paramètre facultatif, `null` pour le calcul de vie :

```
BornesLigne : periode, quantiteAuDebut, valeurAuDebut (?), quantiteALaFin, valeurALaFin (?), coursALaFin (?)
```

Avec des bornes, la méthode prépare autrement ses entrées, puis suit le même code :

| Entrée | De vie | Sur une période |
|---|---|---|
| Opérations | retenues | retenues, du début à la fin |
| Premier flux | aucun | −valeur au début, à la date de début, ajouté à `flux`, à `fluxOperations` et au total investi |
| Quantité | fin du parcours | à la fin de la période |
| Valeur finale | `valeurActuelle()` | la même si la période finit aujourd'hui, sinon valeur à la fin, datée de la fin |
| Périodes, capital max | `PeriodesDetention::depuis(parcours)` | même méthode sur le parcours restreint, avec une **ouverture** facultative : période déjà commencée, cumul et maximum égaux à la valeur au début |
| « Moins d'un an » | jusqu'au dernier flux | jusqu'à la date de fin si la ligne est détenue à la fin (RG-297) |

Comme la valeur au début est dans `fluxOperations`, le placement CW8 l'achète sans modification de `PlacementCw8`.

- `totalInvesti` devient `?Number`, pour la ligne et le portefeuille : PHPStan signale alors chaque lecture à traiter (tri, totaux, gabarits). Un montant partiel accompagné d'un drapeau finirait par être affiché.
- `PerformanceLigne` porte aussi `valeurAuDebut` et `valeurInconnueAu`.
- Les mentions sous le nom (RG-296) viennent des opérations complètes, transmises telles quelles.
- Les dates des bornes sont construites depuis « AAAA-MM-JJ », comme celles de Doctrine ; les comparaisons se font sur ce texte. Sinon `valeurActuelle()` comparerait un minuit de Paris à un minuit UTC.

**Portefeuille.** Trois ensembles à ne pas confondre :

1. toutes les lignes, calcul de vie : message des lignes à corriger, « Derniers cours » sous le titre ;
2. les lignes visibles, calcul de période : tableau, `<total>` de RG-74, date comparée de RG-64, qui n'est donc plus lue dans les chiffres clés ;
3. les visibles sans les écartées (RG-285) : `CalculPerformance::portefeuille()` et `ComparaisonCw8::portefeuille()`, **sans modification de leurs formules**.

Ensemble 2 vide : 0,00 € (RG-291). Ensemble 2 non vide et ensemble 3 vide : tout à « — » (RG-288).

`liste()` calcule donc chaque ligne deux fois sur une période ; c'est mesuré négligeable (D6).

**Panneau.** `PanneauLigne` garde `performance` (en-tête, avertissements, frise, périodes) et reçoit `chiffres` : le même objet sans période, celui de la période sinon, `null` si la ligne est masquée (RG-295). Chiffres clés et flux retenus ne lisent que `chiffres`.

Écarté : *fabriquer une fausse opération « achat »* : elle entrerait dans l'historique, les exclusions et les rattachements. *Un second moteur de calcul* : chaque règle future serait à écrire deux fois.

### D5 — Rendement de la période du portefeuille et du CW8

Soit `cᵢ` les flux, `dᵢ` leur nombre de jours depuis le premier, `D` le nombre de jours du premier au dernier. Le rendement `R` est la solution de :

```
Σ cᵢ · (1 + R)^(−dᵢ / D) = 0        soit   R = (1 + r)^(D / 365) − 1,   r étant le XIRR
```

1. `D = 0` : « — ».
2. Le XIRR existe : `R` en est **déduit**. Les deux pourcentages décrivent toujours la même solution et ont le même signe, même si l'équation en a plusieurs.
3. Sinon : résolution directe, par `Xirr::calculer($flux, base: D)`. La base devient un paramètre, 365 par défaut ; l'algorithme ne change pas.
4. Toujours sans solution : « — ».

L'étape 3 est nécessaire : une baisse de 11 % en 3 jours n'a pas de XIRR dans l'intervalle cherché (vérifié), alors que `R` = −11 %.

- **365 jours** : l'exposant vaut 1, `R = r`.
- **Perte totale** : sans aucun flux positif, tous les flux sont de même signe, donc « — », comme RG-15. Le rendement d'une ligne, gain ÷ total investi, vaut, lui, −100,00 %.
- **Un jour** : « — » pour le portefeuille ; 0,00 % pour une ligne sans opération.
- **Précision** : flottants et tolérances actuels, pour un affichage à 0,01 %. Comparer les tests au centième de point, pas à l'égalité binaire, hors D8.

**Ligne** : rendement de RG-85, en décimal exact. CW8 : (somme des flux de la période + parts restantes × cours) ÷ total investi. L'écart se calcule sur les valeurs **non arrondies** ; partir des pourcentages affichés arrondirait deux fois.

`ComparaisonCw8` calcule un seul placement, dont elle tire la performance annualisée et le rendement ; `ResultatCw8` reçoit `rendement` et `ecartRendement`. Aujourd'hui, elle s'arrête si la performance de la ligne est « — ». Sur une période, ce test ne doit bloquer que la partie annualisée (voir la question 1).

### D6 — Lecture groupée des cours aux deux dates

`liste()` procède en deux temps : parcours de toutes les lignes, puis une demande (ligne, jour) pour chaque ligne **détenue** à une borne passée.

```sql
SELECT d.ligne, d.jour, c.jour, c.cloture,
       (SELECT m.jour FROM cours_ligne m WHERE m.ligne_id = d.ligne ORDER BY m.jour DESC LIMIT 1)
FROM json_to_recordset(CAST(:demandes AS json)) AS d(ligne integer, jour date)
CROSS JOIN LATERAL (SELECT jour, cloture FROM cours_ligne
                    WHERE ligne_id = d.ligne AND jour <= d.jour ORDER BY jour DESC LIMIT 1) c
```

- `CoursLigneRepository::auxJours()` : cours retenu, son jour et dernier jour conservé. Ce dernier est exigé par RG-188 et ne peut pas se déduire d'une série réduite à deux cours : `CoursDeLaLigne` le porte désormais explicitement.
- `TauxChangeRepository::auxJours()` : même forme, sur (devise, jour **du cours retenu**), toutes devises ensemble. Absente si tout est en euros.
- Les résultats forment une `SerieJournaliere` d'un ou deux cours par ligne ; `ValorisationLigne` l'interroge comme une série complète.
- CW8 : série déjà lue en entier par la page, aucune requête de plus.
- Panneau : cours, taux et divisions de la ligne sont déjà lus pour la frise et servent aux deux bornes.

**Index : ceux d'aujourd'hui suffisent.** Les clés primaires (`ligne_id`, `jour`) et (`devise`, `jour`) sont parcourues à rebours, une ligne lue par demande.

Mesures sur données fictives, en tables temporaires (150 lignes, 195 600 cours, 300 demandes) :

| Lecture | Médiane |
|---|---|
| Cours aux deux dates, groupés | 4 ms |
| Taux aux deux dates, groupés | 4 ms |
| Calcul de 150 lignes de 10 opérations et du total | 15 ms |
| Tous les cours de toutes les lignes (écarté) | 2 560 ms |

**Budget, vérifié par des tests :**

| Page | Requêtes en plus | Temps en plus |
|---|---|---|
| Liste, « Depuis le début » | **0**, et aucune lecture de `cours_ligne` sans division publiée | 0 |
| Liste, période choisie | **3 au plus** (états, cours, taux), quel que soit le nombre de lignes, de devises et de dates | 150 ms au plus |
| Cadre du panneau, période choisie | **1 au plus** (première opération) | — |

Le nombre de requêtes est le critère strict : même nombre avec 2 et 20 lignes. Le temps est la médiane de 5 appels à `Portefeuille::liste()`, avec puis sans période, sur le volume ci-dessus inséré par `generate_series` : la marge évite un échec dû à la machine, mais une lecture complète échoue nettement.

Écarté : *`DISTINCT ON`* sur `cours_ligne` : lit tous les cours antérieurs à la date. *Une requête par ligne*. *Un cache* : à invalider à chaque import, exclusion, saisie et actualisation.

### D7 — `EtatListe` transporte la période ; les exceptions sont traitées une par une

`EtatListe` reçoit `ChoixPeriode` et `parametres()` l'ajoute après `tri` et `q`. Liens, boutons du panneau, boîtes, pages de secours et redirections qui l'utilisent déjà suivent sans modification. `sansTri()` et `sansRecherche()` passent à `clone(...)` : reconstruits à la main, ils perdraient la période.

Ce qui **ne** passe **pas** par `parametres()` aujourd'hui :

| Endroit | Risque | Correction |
|---|---|---|
| `ActionsDuPanneau::ligneSupprimee()` | redirige sans paramètre | reçoit la requête, transmet `parametres()` |
| Formulaire de recherche (GET) | un formulaire GET perd les paramètres de son `action` | champs cachés de la période |
| `liste_controller.js`, `#mettreAJourLesAdresses` | réécrit l'adresse, les liens et « Importer » avec `tri` et `q` seuls : **la période disparaît au premier tri** | remplacer seulement `tri` et `q`, garder tout autre paramètre, placé après eux |
| Raccourcis et formulaire de période | tri et recherche faits dans le navigateur ignorés | mis à jour par la même méthode |
| `panneau_controller.js`, retour de la sélection | ligne absente du tableau : aucune cible | champ de recherche, sinon « Début » (RG-295) |

Le script ne connaît pas le nom des paramètres de la période. Il désigne ses cibles par un attribut commun, au lieu d'une liste d'identifiants.

Présentation :

- raccourcis : liens avec `aria-current` et `data-turbo-prefetch="false"`, sinon leur survol recalculerait la page ;
- formulaire : GET, `novalidate`, sinon le navigateur bloquerait l'envoi avant les messages de RG-279 ;
- champ en erreur : `aria-describedby`, `aria-invalid`, et `autofocus` sur le premier, sauf si un panneau est ouvert.

**Vérifier qu'aucun lien n'est oublié :**

1. *Balayage des pages* : avec `?tri=…&q=…&periode=1an`, puis avec deux dates, parcourir la liste, le panneau, la page de secours du panneau et chaque boîte. Tout `a[href]` et tout `form` (avec ses champs cachés) vers `/`, `/ligne/…`, `/import` ou `/cours/actualiser` doit porter les trois. Les exceptions (menu, raccourcis, « Effacer », « Rétablir ») sont nommées dans le test : **un nouveau lien échoue par défaut**.
2. *Balayage des routes* : les routes `ligne_*`, `import` et `cours_actualiser`, lues dans le routeur, doivent toutes figurer dans le fournisseur de cas ; chaque redirection garde les paramètres. Une nouvelle route non couverte fait échouer le test.
3. *Navigateur* : trier puis chercher, et refaire le premier balayage sur la page modifiée par le script.

Écarté : *décorer le générateur d'adresses* : effet invisible, sans action sur les formulaires GET ni le script, à désactiver pour le menu. *La session* : deux onglets se gêneraient, et un favori ne garderait pas la période.

### D8 — « Depuis le début » : non-régression prouvée

1. **Témoin, avant toute modification.** Jeu fictif couvrant : ligne détenue, soldée, rachetée ; dollars ; division avec et sans ratio ; effet ; ancien titre ; actions reçues ; dividende après vente ; opération exclue ; ligne sans cours. Horloge simulée. Deux portefeuilles, l'un calculable, l'autre non. Le résultat de `liste()` et de chaque `panneau()` est figé dans un fichier versionné, montants en texte exact et flottants à pleine précision, avec le texte des chiffres clés, du tableau et du panneau. Comparaison à l'**égalité stricte**. Le fichier est commité seul, avant le code ; le contrôleur vérifie qu'il ne change plus ensuite.
2. **Mêmes dates** : première opération → aujourd'hui, saisies, donnent la même page que sans paramètre, hors adresses.
3. **Équivalence des deux chemins** : en test unitaire, calculer chaque ligne calculable avec des bornes allant de sa première opération à aujourd'hui. Total, gain, capital max, performance et CW8 doivent être ceux du calcul de vie. Cela prouve que les formules sont les mêmes, et pas seulement que le chemin est évité.
4. **Même valeur que la frise** : pour chaque jour tracé, `valeurConnueAu()` arrondie au centime égale le point de la courbe, hors dernier jour et jour de clôture, où la frise suit RG-177 et RG-192.

Les tests existants des calculs et de la frise ne changent que leurs `use`.

### D9 — Une seule lecture de l'horloge par page

`PeriodeResolue` porte `aujourdhui`, lu une fois par `Portefeuille` (horloge Symfony, heure de Paris). `liste()` la rend ; la page de secours du panneau passe **la même** à `panneau()`. Aujourd'hui chacune lit l'horloge : à minuit, liste et panneau pourraient porter sur deux jours différents.

- Contrôleurs, gabarits et scripts ne calculent aucune date : ils reçoivent bornes, raccourcis et textes.
- Un raccourci est résolu à la réception. Une page restée ouverte après minuit et un favori donnent donc le bon jour.
- Tests à 00:30 heure de Paris, l'hiver et l'été : la date UTC est encore celle de la veille.

## Risks / Trade-offs

- [Changer le centime de la frise en extrayant la valorisation] → déplacement pur, seul dans son commit ; témoin et tests de frise avant et après.
- [Période perdue au premier tri dans le navigateur] → D7, test navigateur dédié.
- [Ratio manquant : ligne masquée au lieu d'être écartée] → visibilité sur les quantités (D3), test dédié.
- [Série réduite à deux cours prise pour l'historique complet] → dernier jour conservé explicite (D6) ; test d'une division postérieure à la fin de la période.
- [Opérations tronquées avant la concordance des divisions] → une valeur fausse serait affichée au lieu de « — » ; `ValorisationLigne` ne reçoit que les opérations complètes.
- [`Portefeuille` grossit] → il charge et assemble ; résolution, bornes et calcul sont des classes pures, testées sans base.
- [Cours ancien retenu sans limite d'âge] → voulu par RG-282 ; RG-64 le signale à la fin, rien ne le signale au début.
- [Performance annualisée démesurée sur quelques jours] → comportement actuel de RG-12 ; c'est la raison du rendement de la période.
- [Première opération datée après aujourd'hui] → aucune période n'est acceptable : seul « Depuis le début », sans erreur interne.

## Lots conseillés

Chaque lot laisse `composer quality` vert.

1. **Témoins** de D8, sur le code actuel. Aucun fichier de `src/` modifié.
2. **Extraction** de `Valorisation/` et `avantAchats` : aucun changement de comportement.
3. **Calcul pur** : résolution de la période ; quantités aux bornes ; valeur connue ou non ; ligne ; rendement et CW8 ; portefeuille et lignes écartées. Tests unitaires d'abord, dans cet ordre, puis D8 points 3 et 4.
4. **Lecture et assemblage** : requêtes groupées, `liste()`, `panneau()`, horloge. Tests du nombre de requêtes et du temps.
5. **Transport** (D7) avec les balayages 1 et 2, avant les écrans : ils guident la suite.
6. **Écrans** : choix de la période, liste, puis panneau.
7. **Scripts** et tests navigateur ciblés : tri puis période, période puis tri, fermeture du panneau d'une ligne masquée, 360 pixels.

Les lots 1 et 2 font chacun leur commit. Ne pas commencer le lot 3 sans le témoin vert après l'extraction.

## Migration Plan

Aucune migration, aucune reprise de données. Retour arrière : annuler le merge ; les adresses contenant une période sont alors ignorées.

## Open Questions

Aucune. Tranché par l'analyste après la rédaction de ce document :

1. **Comparaison au CW8 quand la performance annualisée est « — »** (période d'un jour, calcul annualisé sans solution) : l'écart avec le CW8 s'affiche dès que les deux rendements sont calculables ; seule la partie annualisée reste bloquée (RG-289, RG-112).
2. **Durée nulle** : « moins d'un jour », libellé actuel (RG-292).

Précisions :

- **D2** — le cours en devise affiché à côté du « Cours au <fin> » est recalé comme le cours en euros ; valeur inconnue à la fin : « — », sans date (RG-86).
- **D4** — ligne masquée par la période : la section « Flux retenus pour le calcul » affiche « Aucun flux retenu pour le calcul. » (RG-295, RG-286).
- **D7** — « Effacer la recherche » et « Rétablir l'ordre par défaut » gardent la période (RG-298) ; le balayage des liens le vérifie.
