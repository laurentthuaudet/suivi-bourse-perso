# Recette métier — Frise du portefeuille dans la liste des lignes

Ce guide se déroule sur votre portefeuille habituel, sans rien importer, exclure ni supprimer : la recette ne modifie aucune donnée.

## Préparer

1. Ouvrez un terminal dans le dossier du projet et lancez l'application :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
2. Ouvrez http://127.0.0.1:8000/ dans le navigateur : c'est la page « Performance des lignes ».
3. Aucun fichier à importer.

Selon votre portefeuille, certains cas peuvent ne pas se présenter, par exemple aucune ligne écartée ou aucune période sans action. Notez alors « sans objet » dans les résultats.

## Scénarios

### S1 — La frise est là, au bon endroit
1. Ouvrez la page « Performance des lignes ».

**Résultat attendu** :
- une section « Frise du portefeuille » apparaît sous les chiffres clés et au-dessus du champ « Rechercher une ligne » (RG-196, CA « Une ligne détenue et une ligne soldée ») ;
- son axe part de votre plus ancienne opération ;
- si vous détenez encore une ligne, l'axe va jusqu'à aujourd'hui ; si toutes vos lignes sont soldées, il s'arrête à votre plus récente opération (CA « Lignes toutes soldées ») ;
- les graduations sont par année si l'axe couvre plus de deux ans, par mois sinon.

### S2 — Les points d'opérations et leur infobulle nomment la ligne
1. Passez la souris sur un point orange (achat ou transfert entrant), puis sur un point vert (vente), un petit point vert (dividende) et un point gris (division d'actions) s'il y en a.
2. Cherchez un jour où deux lignes ont une opération et survolez ce point.

**Résultat attendu** :
- un seul point par jour et par type d'opération, toutes lignes confondues (RG-198) ;
- l'infobulle affiche la date, puis une ligne par opération qui nomme l'instrument, par exemple « Achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE : -1 000,00 € », « Dividende de Sanofi : 100,80 € » ou « Division d'actions de NVIDIA Corp. (ratio 10) » (RG-199, CA « Deux achats le même jour ») ;
- les opérations sont classées par nom d'instrument ;
- au-delà de 10 opérations le même jour, l'infobulle en liste 9 puis « Et <n> autres opérations. » ;
- une opération que vous avez exclue n'a pas de point.

### S3 — Les trois courbes et les périodes de détention
1. Regardez les bandes grises et les trois courbes : argent net engagé (escalier pointillé), valeur du portefeuille et CW8 à flux identiques.
2. Survolez un jour situé dans une bande grise, hors d'un point.

**Résultat attendu** :
- une bande grise couvre chaque période où au moins une de vos lignes était détenue (RG-197) ;
- l'infobulle affiche la date, « Argent net engagé : … », « Valeur du portefeuille : … » et « CW8 à flux identiques : … » (RG-208, CA « Survol d'un jour de détention ») ;
- l'argent net engagé monte à chaque achat et baisse à chaque vente ou dividende ; deux flux le même jour donnent une seule marche (RG-200).

### S4 — Vendre une ligne pendant qu'une autre est détenue ne coupe rien
1. Repérez la vente totale d'une ligne survenue alors qu'une autre ligne était encore détenue.
2. Suivez les courbes de part et d'autre de cette date.

**Résultat attendu** :
- les courbes continuent sans interruption ni retour à zéro (RG-197, RG-200, RG-201, CA « Vente totale d'une ligne pendant la détention d'une autre » et « Ligne vendue pendant la détention d'une autre ») ;
- l'argent net engagé baisse du montant de la vente ;
- la valeur du portefeuille ne compte plus la ligne vendue à partir de ce jour.

Si cela n'existe pas dans votre portefeuille : sans objet.

### S5 — Portefeuille entièrement vendu puis racheté : coupure et remise à zéro
1. Repérez une période où vous ne déteniez plus aucune ligne, entre deux bandes grises.
2. Survolez un jour de cet intervalle, puis le dernier jour de la bande qui le précède et le premier jour de la bande qui le suit.

**Résultat attendu** :
- aucune courbe n'est tracée entre les deux bandes, et le survol n'y affiche aucune infobulle (RG-208, CA « Survol entre deux périodes ») ;
- le dernier jour de la bande précédente, les courbes finissent sur leurs valeurs juste avant la dernière vente (RG-203) ;
- au premier jour de la bande suivante, les trois courbes repartent du montant du nouvel achat, pas de leur ancienne valeur (RG-200, RG-202).

Si vous n'avez jamais tout vendu : sans objet.

### S6 — Le placement CW8 reçoit les flux de toutes les lignes
1. Survolez la courbe « CW8 à flux identiques » à quelques dates de la période en cours.
2. Comparez son bout, à droite, avec le chiffre clé « CW8 à flux identiques ».

**Résultat attendu** :
- la courbe CW8 réagit à chaque achat, vente ou dividende de n'importe quelle ligne, comme un seul placement (RG-202, CA « Achats de deux lignes ») ;
- si vous n'avez qu'une seule période de détention, qu'aucune ligne n'est écartée et que tous vos flux en font partie, le bout de la courbe correspond à la valeur du placement du chiffre clé (CA « Concordance avec le chiffre clé ») ; sinon il peut en différer, et c'est voulu.

### S7 — Le point « Valeur actuelle » au bout de la frise
1. Si vous détenez au moins une ligne, repérez le point « Valeur actuelle » à droite et survolez-le.

**Résultat attendu** :
- l'infobulle affiche sa date, « Valeur actuelle : <montant> », qui est le chiffre clé « Valeur actuelle », et « CW8 à flux identiques : <montant> » (RG-207, CA « Comparaison au bout de la frise ») ;
- entre ce point et aujourd'hui, le survol n'affiche plus que « Argent net engagé » ;
- pas de point si aucune ligne n'est détenue, si le chiffre clé affiche « — » ou si une ligne est écartée (S8).

### S8 — Lignes écartées et messages sous la frise (s'il y en a)
1. Regardez les messages sous la frise, au-dessus de la légende.

**Résultat attendu** :
- une ligne dont la valeur n'est pas tracée sur sa propre frise est nommée : « Valeur de <instrument> non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison. » (RG-204, RG-205, CA « Ligne sans cours historique ») ;
- une ligne dont une opération précède l'historique du CW8 est signalée par « Cours du CW8 inconnu au <date> pour <instrument> : la ligne est écartée des courbes. » (CA « Flux antérieur à l'historique du CW8 ») ;
- les points de ces lignes restent affichés, mais leurs montants n'entrent dans aucune des trois courbes ;
- une division d'actions publiée en ligne mais absente de vos opérations est signalée par « Division d'actions du <date> de <instrument> présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n'en tient pas compte. » (RG-213) ;
- si aucun cours du CW8 n'est connu : « Cours du CW8 inconnu au <date> : le placement CW8 n'est pas tracé. », sans courbe CW8 (RG-206) ;
- sans aucun message, rien à vérifier : sans objet.

### S9 — La légende
1. Lisez la légende sous la frise.

**Résultat attendu** :
- dans cet ordre, seulement ce qui figure sur la frise : « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Valeur actuelle », « Achat ou transfert entrant », « Vente », « Dividende », « Division d'actions » (RG-212, CA « Lignes toutes soldées, sans division »).

### S10 — La recherche et le tri ne touchent pas la frise
1. Tapez le nom d'une de vos lignes dans « Rechercher une ligne ».
2. Effacez la recherche, puis triez le tableau par une colonne et rétablissez l'ordre par défaut.

**Résultat attendu** :
- le tableau se filtre et se trie, mais la frise garde les mêmes points, courbes et légende, sans clignoter ni se redessiner (RG-76, CA « Frise pendant une recherche ») ;
- les chiffres clés ne changent pas non plus.

### S11 — La frise d'une ligne reste celle d'avant
1. Cliquez sur une ligne du tableau pour ouvrir son panneau.
2. Regardez la frise du panneau et survolez une de ses courbes.

**Résultat attendu** :
- la frise de la ligne est dessinée dans le panneau comme avant : son infobulle dit « Valeur de la ligne », et ses points ne répètent pas le nom de l'instrument ;
- derrière le panneau, la frise du portefeuille reste en place, estompée (RG-79) ;
- les chiffres clés, les colonnes du tableau et le panneau affichent les mêmes chiffres qu'avant ce changement.

### S12 — Thème sombre et écran étroit
1. Passez en thème sombre, avec puis sans panneau ouvert.
2. Rétrécissez la fenêtre au plus étroit, ou ouvrez la page sur un téléphone, puis ouvrez le menu latéral sur une fenêtre large.

**Résultat attendu** :
- les deux frises sont redessinées dans le nouveau thème sans recharger la page, et une infobulle ouverte se ferme (RG-91) ;
- les textes et les courbes restent bien lisibles et distincts (RG-68) ;
- en fenêtre étroite, la frise occupe la largeur de la page sans défilement horizontal, et la légende passe à la ligne (RG-67) ;
- quand le menu latéral est ouvert, la frise se resserre avec la page (RG-162).

## Choix par défaut

Vous pouvez encore refuser chacun de ces choix.

- RG-196 — La frise est toujours affichée, sous les chiffres clés, sans bouton pour la replier.
- RG-196 — Même présentation que la frise d'une ligne : hauteur fixe, sans animation, couleurs de chaque thème.
- RG-196 — Les lecteurs d'écran l'annoncent comme « Frise du portefeuille » ; ses points ne sont pas atteignables au clavier.
- RG-197 — Vendre une ligne et en acheter une autre le même jour ne coupe pas la période ; acheter le lendemain la coupe.
- RG-198 — Un point par jour et par type d'opération, toutes lignes confondues.
- RG-198 — Un clic sur un point n'ouvre pas le panneau de la ligne.
- RG-199 — L'infobulle d'un point se limite à 10 lignes, triées par nom d'instrument.
- RG-199 — L'instrument est nommé sans code ISIN ni symbole.
- RG-200, RG-202 — Le dividende d'une ligne soldée, perçu pendant qu'une autre ligne est détenue, compte dans les courbes.
- RG-201 — La valeur est calculée jour par jour : une vente totale fait baisser la courbe dès ce jour-là.
- RG-201 — Une ligne dont la valeur actuelle est plus ancienne reste comptée pour cette valeur jusqu'au bout de la courbe.
- RG-202 — La période en cours s'arrête à la valeur actuelle la plus récente des lignes prises en compte.
- RG-204 — Une ligne dont une opération précède l'historique du CW8 est écartée, plutôt que de retirer toute la courbe CW8.
- RG-205 — Un seul message par ligne écartée, avec la raison la plus utile.
- RG-206 — Sans aucun cours du CW8, seule la courbe CW8 disparaît.
- RG-207 — Pas de point « Valeur actuelle » si une ligne est écartée.
- RG-211 — Si la frise ne peut pas s'afficher, un message renvoie aux chiffres clés et au tableau.
- RG-213 — L'alerte de division manquante est reprise une fois par ligne concernée.
- **Ajouté après votre validation** (10/12/2026), RG-198 — Une ligne sans aucun montant retenu, par exemple une ligne dont tous les achats sont exclus et qui garde une division d'actions, n'a aucun point sur la frise du portefeuille et ne compte pas pour le début de l'axe, comme sur sa propre frise.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| S1 — Présence et place de la frise | OK | |
| S2 — Points et infobulle avec noms | OK | |
| S3 — Trois courbes et périodes | OK | |
| S4 — Vente pendant une autre détention | OK | |
| S5 — Portefeuille vidé puis racheté | OK | |
| S6 — Placement CW8 commun | OK | |
| S7 — Point « Valeur actuelle » | OK | |
| S8 — Lignes écartées et messages | OK | |
| S9 — Légende | OK | |
| S10 — Recherche et tri sans effet | OK | |
| S11 — Frise d'une ligne inchangée | OK | |
| S12 — Thème sombre et écran étroit | OK | |

Verdict du donneur d'ordre le 10/12/2026 : « Tout OK ». Recette acceptée.
