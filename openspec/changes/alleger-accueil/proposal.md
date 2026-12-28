# Alléger l'accueil

**Statut : VALIDÉE le 28/12/2026**

## Why

La frise du portefeuille occupe le haut de la liste des lignes sans être lisible : elle superpose les opérations de toutes les lignes. À l'inverse, deux informations utiles manquent à cet endroit : l'argent investi, et les lignes dont les chiffres sont faux ou absents tant que l'utilisateur n'est pas intervenu.

## What Changes

- **Frise du portefeuille supprimée** (RG-196 à RG-213, RG-222). La frise de chaque ligne, dans son panneau, est inchangée. **Conséquence** : l'application ne montre plus l'évolution dans le temps de la valeur du portefeuille face au CW8. Les chiffres clés gardent la comparaison à ce jour. Aucune donnée n'est effacée : les cours conservés servent toujours à la frise des lignes.
- **Argent net engagé** (RG-244, RG-61) : un septième chiffre clé s'ajoute, les six autres restent. C'est l'argent encore engagé : achats moins ventes et sommes perçues, toutes lignes confondues.
- **Message des lignes à corriger** (RG-245 à RG-251) : au-dessus des chiffres clés, il présente chaque ligne qui demande une intervention, avec son motif et un accès direct à son panneau. Sont signalées les lignes dont un chiffre est faux ou absent, y compris une division d'actions annoncée par la source des cours mais absente des imports (RG-249). Deux signalements peuvent rester affichés sans correction possible : une action que la source des cours ne connaît pas, et une division annoncée à tort par la source.
- **Vente sans achat signalée** (RG-247) : une ligne qui a vendu plus d'actions qu'elle n'en détenait apparaît aujourd'hui comme « Soldée », sans aucun avertissement, avec un gain trop élevé.

Règles de la frise du portefeuille : aucune ne sert ailleurs. La frise d'une ligne a ses propres règles (RG-166 à RG-195, RG-236) et ses propres périodes de détention (RG-87).

Scénario retiré : « Frise pendant une recherche » (RG-76), remplacé par « Message pendant une recherche ». RG-76 garde son numéro mais change de titre ; elle figure donc dans les deltas comme retirée puis ajoutée.

Hors périmètre : l'enregistrement des actions reçues lors d'une scission, prévu dans un changement suivant. D'ici là, une scission en attente figure dans le message ; « Marquer comme traité » (RG-232) l'en retire, sans corriger les chiffres.

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `02-performance-lignes` : ajout de RG-244 à RG-251 ; modification de RG-61, RG-76 (réécrite sous un nouveau titre), RG-223 et RG-237 ; retrait de RG-196 à RG-213 et de RG-222.
- `03-cours-en-ligne` : modification de RG-190 (les divisions publiées servent aussi au message).

## Cas limites

Argent net engagé :

- RG-244 — ligne détenue sans cours, ou division sans ratio : le chiffre reste affiché, alors que « Valeur actuelle » affiche « — ».
- RG-244 — total perçu égal au total investi : « 0,00 € ».
- RG-244 — total perçu supérieur au total investi : montant négatif, sans couleur.
- RG-244, RG-95 — opération exclue : ne compte pas ; toutes les opérations exclues : « 0,00 € ».
- RG-244 — transfert entrant : compté à son montant (RG-07), comme un achat.
- RG-244, RG-215, RG-217 — événement en argent ou part en argent d'un événement de titres : diminue le chiffre s'il est positif, l'augmente s'il est négatif.
- RG-244, RG-228 — rattachement d'un ancien titre : chiffre inchangé.
- RG-244, RG-60 — quand « Gain total » est calculable, il est égal à « Valeur actuelle » moins « Argent net engagé ».

Message :

- RG-245 — aucune ligne concernée : rien n'est affiché, ni message, ni texte de confirmation, ni espace vide.
- RG-245, RG-08 — aucune ligne importée : seul le message de RG-08 est affiché.
- RG-245 — une ligne qui a plusieurs motifs compte pour une.
- RG-245, RG-80 — correction faite dans le panneau : le message est à jour à la fermeture.
- RG-245, RG-78 — message d'une action (« Cours actualisés : […] ») : affiché en plus, à sa place habituelle ; le message des lignes à corriger est à jour après l'action.
- RG-245, RG-81 — panneau ouvert ou rechargé avec son adresse : le message reste derrière, avec la liste.
- RG-245, RG-76 — recherche, y compris sans résultat, ou tri : message inchangé.
- RG-248, RG-77 — ouverture depuis le message : tri et recherche conservés.
- RG-248, RG-82 — panneau indisponible ou JavaScript désactivé : le nom ouvre la page de secours.
- RG-248 — ligne supprimée entre-temps : RG-37.
- RG-248, RG-226 — ligne qui n'existe plus à la fermeture du panneau, car rattachée à une autre : sélection clavier sur le champ « Rechercher une ligne ».
- RG-250 — 5 lignes : toutes affichées, sans bouton ; 6 lignes : 5 puis « Afficher l'autre ligne » ; 7 lignes : 5 puis « Afficher les 2 autres lignes ».
- RG-250 — JavaScript désactivé : les lignes restantes sont tout de même accessibles.
- RG-67, RG-250 — nom long ou plusieurs motifs à 360 pixels : retour à la ligne, sans défilement horizontal.

Motifs :

- RG-246 — un événement : « 1 événement de titres non pris en compte » ; plusieurs : « <n> événements de titres non pris en compte », comme RG-219.
- RG-246 — ligne soldée avec un événement en attente, une division sans ratio ou un nombre à vérifier : signalée, son gain ou sa durée peuvent être faux.
- RG-246 — plusieurs divisions sans ratio, ou plusieurs nombres à vérifier : un seul motif de chaque sorte.
- RG-246, RG-95 — division sans ratio ou événement de titres exclu : pas de motif.
- RG-246, RG-97 — opérations exclues : jamais un motif, c'est un choix de l'utilisateur.
- RG-246, RG-232 — événement marqué comme traité : pas de motif ; remis à traiter : le motif revient.
- RG-246, RG-228 — événement en attente ou division sans ratio d'un ancien titre : signalé sous le nom de la ligne.
- RG-246, RG-63 — aucune ligne détenue n'a de cours (premier import) : chacune a le motif « aucun cours connu », en plus de « Aucun cours connu. Actualisez les cours. » sous le titre.
- RG-246, RG-64 — cours plus ancien que les autres : pas de motif ; la mention « Cours du <date> » reste.
- RG-246, RG-104 — comparaison au CW8 non calculable faute de cours du CW8 : pas de motif.
- RG-247 — quantité exactement nulle : pas de motif.
- RG-247, RG-95 — quantité négative parce qu'un achat est exclu et pas la vente : signalée, le gain est faux.
- RG-247 — vente antérieure à l'achat, quantité finale nulle ou positive : pas de motif.
- RG-247, RG-226 — rattachement de l'ancien titre qui rend la quantité nulle ou positive : le motif disparaît.
- RG-247, RG-232 — événement marqué comme traité alors que la quantité est négative : le motif « plus d'actions vendues que détenues » apparaît.
- RG-249 — ligne soldée : pas de motif ; si sa quantité est fausse, elle est négative (RG-247) ou la ligne est encore détenue.
- RG-249 — frise sans courbe de la valeur (RG-178, RG-179, RG-188, RG-236) : pas de motif, le message de RG-189 n'y est pas affiché.
- RG-249 — plusieurs divisions absentes : date de la plus ancienne, comme RG-189.
- RG-249, RG-237 — regroupement dont l'effet saisi concorde avec la division publiée : pas de motif.

Précisions ajoutées pendant le développement :

- RG-250 — 6 lignes, clic sur « Afficher l'autre ligne » : même effet, la sélection clavier passe sur le nom de la sixième.
- RG-251 — page de secours d'un panneau ouverte depuis le message, puis « Fermer » : le message reste déplié.
- RG-251 — message déplié, lignes corrigées jusqu'à 5 ou moins : toutes affichées, sans bouton.
- RG-251 — retour depuis « Imports », « Portefeuille actuel » ou « Objectifs de cours », par le menu ou par la page précédente : 5 lignes, puis le bouton.
- RG-251, RG-248 — ligne ouverte depuis le tableau alors que le message est replié : il reste replié.
- RG-247 — quantité de -0,01 : signalée ; de -0,009999 ou de -0,000001 : pas de motif.
- RG-247, RG-24 — 7 000 actions, division de ratio 0,142857, puis vente de 1 000 actions : quantité de -0,001, pas de motif ; la ligne reste « Soldée ».
- RG-247 — fraction d'action réellement manquante, 0,5 action par exemple : signalée.
- RG-248, RG-250, RG-251 — message replié, ligne ouverte parmi les 5 premières, puis passée au-delà de la cinquième place par une saisie (devenue soldée, encore signalée) : à la fermeture, le message se déplie, la sélection clavier est sur son nom et le message reste déplié.

## Choix par défaut

- RG-61 — « Argent net engagé » est placé entre « Total perçu » et « Valeur actuelle ».
- RG-244 — un montant négatif est affiché avec son signe, sans couleur : ce n'est pas une perte.
- RG-245 — le message n'est affiché que sur la liste des lignes et ne peut pas être fermé : il disparaît une fois les lignes corrigées.
- RG-245 — rien n'est affiché quand aucune ligne n'est concernée.
- RG-246 — les mentions actuelles du tableau et du panneau sont conservées : elles situent le problème dans la ligne.
- RG-247 — seul le motif le plus probable est donné quand la quantité négative peut venir d'un événement, d'un ratio ou d'un nombre à vérifier.
- RG-248 — à la fermeture du panneau, la sélection clavier revient dans le message, pour passer à la ligne suivante.
- RG-250 — 5 lignes visibles, les autres sur demande ; lignes détenues d'abord, puis par nom.
- RG-250 — une fois toutes les lignes affichées, le bouton disparaît et la sélection clavier passe sur la sixième.
- RG-251 — le message reste déplié tant que l'utilisateur reste sur la liste des lignes.
- RG-247 — un manque inférieur à 0,01 action, dû aux arrondis d'un ratio, n'est pas signalé.

## Questions ouvertes

Aucune.

## Impact

- **Données** : le **schéma ne change pas**, aucune migration, aucune donnée effacée.
- **Chiffres** : aucun chiffre existant ne change ; un chiffre s'ajoute.
- **Dépendances** : aucune.
- **Code supprimé** : `src/Portefeuille/Liste/Frise/` (2 classes, 490 lignes), `templates/ligne/_frise_portefeuille.html.twig`, les styles de cette section et l'attente de son dessin dans `panneau_controller.js`. Dans `Portefeuille.php`, le calcul de la frise pour toutes les lignes disparaît ; les cours historiques et les divisions publiées restent nécessaires au signalement de RG-249.
- **Code conservé** : la frise d'une ligne et le dessin commun (`src/Portefeuille/Panneau/Frise/`, `frise_controller.js`, `frise.js`), allégés de ce qui ne servait qu'au portefeuille.
- **Tests supprimés** : `tests/Functional/FrisePortefeuilleTest.php`, `tests/Navigateur/FrisePortefeuilleTest.php` et les 5 fichiers de `tests/Unit/Portefeuille/Liste/Frise/`, soit environ 2 300 lignes.
- **Tests à adapter** : `tests/Support/FriseDuPortefeuille.php` (encore utilisé par un test de la frise d'une ligne), `FriseEtEnsembleTest`, `AffichageEvenementsTest`, `PanneauEffetsTest`, `UneSeuleLigneTest`, les tests des chiffres clés, et les tests navigateur qui attendent le dessin de la frise (`ClicSurLaLigneTest`, `ExclusionOperationTest`, `FriseLigneTest`, `MenuLateralTest`, `PanneauLigneTest`, `PresentationTest`, `TriRechercheListeTest`).
- **Tests navigateur ciblés** à prévoir : ouverture et fermeture du panneau depuis le message, bouton « Afficher les <k> autres lignes ».

## Décisions

- 28/12/2026 — frise du portefeuille supprimée, et non réduite à ses courbes : demandé deux fois par le donneur d'ordre, dont une après l'évocation de l'alternative (donneur d'ordre, besoin)
- 28/12/2026 — l'argent investi s'ajoute aux chiffres clés, sans en remplacer (donneur d'ordre, besoin : « ajouter »)
- 28/12/2026 — RG-244 : l'argent investi est l'argent encore engagé (achats moins ventes et sommes perçues), ajouté aux six chiffres clés (donneur d'ordre)
- 28/12/2026 — RG-246, RG-247 : le message signale les lignes dont un chiffre est faux ou absent ; ni les cours plus anciens que les autres, ni les opérations exclues (donneur d'ordre)
- 28/12/2026 — RG-249 : une division présente dans les cours en ligne mais absente des imports est signalée, pour les actions détenues (donneur d'ordre)
- 28/12/2026 — RG-246 : « aucun cours connu » est donné pour toute ligne détenue sans cours, même si aucune n'en a ; l'exception prévue contredisait la réponse du donneur d'ordre (analyste)
- 28/12/2026 — proposition validée, choix par défaut compris, après rappel de la perte de la courbe du portefeuille face au CW8 et des limites de RG-249 (donneur d'ordre)
- 28/12/2026 — RG-250 : après un clic, le bouton disparaît et la sélection clavier passe sur la sixième ligne (analyste)
- 28/12/2026 — RG-251 : le message déplié le reste pendant les corrections, jusqu'au départ de la liste des lignes (analyste)
- 28/12/2026 — RG-247 : signalement à partir de 0,01 action manquante, pour ignorer les restes d'arrondi ; quantité, statut et périodes de détention inchangés (analyste)
- 28/12/2026 — RG-248 : à la fermeture du panneau, le message se déplie si la ligne ouverte depuis le message n'est plus parmi les 5 premières (analyste)
