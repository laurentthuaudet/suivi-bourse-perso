# Importer les émissions d'actions gratuites

**Statut : VALIDÉE le 29/12/2026**

## Why

Un export « Opérations sur titres » qui contient une « Émission d'actions gratuites » est refusé en entier (RG-21). De plus, le courtier n'indique ni le nombre d'actions reçues ni le ratio : sans saisie, la quantité détenue est fausse, parfois sans aucun signalement. Le donneur d'ordre veut importer cet événement et saisir le nombre d'actions reçues, à valeur zéro.

## What Changes

- **Import** (RG-216, RG-217) : « Émission d'actions gratuites » devient un événement de titres. Son petit montant éventuel (rompus versés en argent) est un flux. L'événement est signalé tant qu'il n'est pas traité.
- **Saisie** (RG-266, RG-268) : un seul champ, le nombre d'actions reçues. Le titre n'est pas demandé : c'est celui de l'événement. Si l'émission occupe deux lignes, une seule saisie ; l'autre se marque comme traitée.
- **Quantité et chiffres** (RG-267) : les actions s'ajoutent à la date de l'événement, sans aucun flux. Tout ce qu'elles rapportent est de la plus-value.
- **Annulation, refus, exclusion, suppression d'un import, libellé** (RG-93, RG-223, RG-240, RG-257 à RG-259) : comme pour une scission.
- **Division publiée par la source des cours** (RG-269) : si elle correspond à l'émission, elle n'est plus signalée comme absente des opérations, et la courbe de la valeur n'a pas de creux entre les deux dates. Si la source ne publie rien, la courbe est tracée aux cours cotés.

### Exemple chiffré

Valeurs inventées : 80 Gamma achetées 1 600 €, 90 reçues gratuitement avec 4,10 € de rompus, 170 vendues 2 550 €, puis 50 rachetées 800 €, cotées 18 €.

| Gamma | Aujourd'hui (fichier refusé) | Importé, sans saisie | Après la saisie de 90 |
|---|---|---|---|
| Quantité | -40 | -40 | 50 |
| Statut | Soldée | Soldée | 50 actions |
| Signalement | plus d'actions vendues que détenues | 1 événement de titres non pris en compte | aucun |
| Total investi | 2 400,00 € | 2 400,00 € | 2 400,00 € |
| Total perçu | 2 550,00 € | 2 554,10 € | 2 554,10 € |
| Valeur actuelle | vide | vide | 900,00 € |
| Gain | +150,00 € | +154,10 € | +1 054,10 € |

Avec 100 actions rachetées au lieu de 50, la ligne afficherait aujourd'hui 10 actions au lieu de 100, sans aucun signalement.

### Règles de la scission laissées telles quelles

- RG-252 à RG-254, RG-263, RG-265 : choix du titre, création d'une ligne, aides et avertissement sur les BSA ne concernent que la scission.
- RG-255, RG-256 : RG-267 en est l'équivalent quand le titre reçu est celui de l'événement.
- RG-260, RG-261 : elles ne concernent que des actions reçues d'une autre ligne. Ici, l'événement figure déjà dans les opérations et sur la frise (RG-167).
- RG-33, RG-262 : l'événement est lui-même une opération de la ligne ; rien à ajouter.

### Hors périmètre

- actions gratuites d'un autre titre que celui de l'événement ;
- signaler une quantité négative à une date passée (autre besoin) ;
- émission qui n'a donné aucune action, trop peu étant détenues : elle se marque comme traitée. Si la source la publie comme une division, celle-ci reste signalée comme absente des opérations (RG-189, RG-249).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : modification de RG-216 et RG-240.
- `02-performance-lignes` : ajout de RG-266 à RG-269 ; modification de RG-09, RG-93, RG-223, RG-257, RG-258 et RG-259.

## Cas limites

Import :

- RG-216 — « Émission d’actions gratuites » avec une apostrophe typographique ou droite : même événement.
- RG-216, RG-21 — « Émission d'actions gratuites - Contre-passation », jamais observée : fichier refusé, « événement « Émission d'actions gratuites - Contre-passation » inconnu ».
- RG-217 — montant vide, « - » ou 0 : pas de flux ; montant négatif : flux négatif.
- RG-21 — montant illisible : « montant en euros manquant ».
- RG-04 — les deux lignes d'une émission, de dates différentes : deux opérations ; réimport : toutes deux ignorées, saisie inchangée.
- RG-05 — événement d'un code ISIN sans ligne : la ligne est créée, comme pour tout événement de titres.

Saisie :

- RG-266 — « Émission d'actions gratuites » : ni « Saisir l'effet », ni choix du titre.
- RG-266 — événement avec montant : saisie possible ; le montant reste un flux, sans double compte.
- RG-266 — événement déjà marqué comme traité : la saisie reste possible et remplace la marque ; annulée ensuite, l'événement est en attente.
- RG-266 — événement exclu : ni « Saisir les actions reçues », ni « Marquer comme traité ».
- RG-266 — « Modifier les actions reçues » : champ prérempli du nombre saisi.
- RG-266 — saisie sur les deux lignes d'une même émission : acceptée et additionnée, malgré l'aide de RG-268.
- RG-266 — aucune action détenue à la date de l'événement : saisie acceptée.
- RG-257 — nombre vide, 0, négatif, illisible, arrondi à 0 à 6 décimales ou de plus de 12 chiffres avant la virgule : refusé.
- RG-257 — nombre décimal, avec virgule ou point : accepté, arrondi à 6 décimales.
- RG-266, RG-258 — page expirée : « La page a expiré : rechargez-la puis recommencez. », rien n'est enregistré.
- RG-238 — événement supprimé, exclu ou déjà pourvu dans un autre onglet, second clic sur « Annuler les actions reçues » : message de RG-238.
- RG-93 — événement dont les actions reçues sont saisies : pas de bouton « Exclure ».
- RG-258 — annulation : « Actions reçues annulées. », sans ligne supprimée, l'événement restant une opération de la ligne.

Quantités et chiffres :

- RG-267 — vente le jour même : appliquée après la réception.
- RG-267 — vente et achat à 0,00 € de même quantité le même jour (transfert entre deux comptes), avant, après ou le jour de l'émission : quantité et période de détention inchangées.
- RG-267 — division postérieure : appliquée aux actions reçues ; du même jour ou antérieure : non.
- RG-267, RG-229 — événement inscrit sur un ancien titre avant son rattachement : les actions s'ajoutent à l'ancien titre ; après : à la ligne.
- RG-267, RG-231 — effet ou rattachement postérieur déjà saisi : nombre recalculé en proportion et signalé.
- RG-267 — achats importés, exclus ou supprimés ensuite : le nombre reçu ne change pas.
- RG-267, RG-95 — achats tous exclus : les actions reçues restent comptées.
- RG-267, RG-153 — ligne qui n'est plus détenue après une modification ou une annulation : ses objectifs sont supprimés.

Cours en ligne :

- RG-269 — écart de 7 jours : concorde ; de 8 jours : non.
- RG-269 — écart d'une action exactement : ne concorde pas ; de moins d'une action (rompus) : concorde.
- RG-269 — division publiée après la date de l'événement : cours divisé par le ratio entre les deux dates.
- RG-269 — saisies de deux lignes du même jour : additionnées avant la comparaison.
- RG-269 — achat ou vente le jour de l'événement : sans effet sur la comparaison, faite sur la quantité de la veille.
- RG-269 — ligne ayant aussi une division du courtier : chaque division publiée ne sert qu'une fois, la plus proche en date d'abord.
- RG-269, RG-189, RG-249 — division publiée qui ne concorde pas, par exemple après une erreur de saisie : signalée comme absente des opérations, courbe tracée.
- RG-269, RG-189 — événement en attente ou marqué comme traité, sans saisie : la division publiée reste signalée sur la frise ; l'accueil ne la signale pas tant que l'événement est en attente (RG-249).
- RG-269, RG-236 — ligne avec un ancien titre : valeur non tracée, aucun message sur la division.
- RG-269, RG-188 — division du courtier introuvable dans les cours en ligne : la valeur reste non tracée, actions gratuites ou non.

Suppression et affichage :

- RG-240 — import portant l'événement : actions reçues retirées et comptées dans les effets annoncés ; à saisir de nouveau après un réimport.
- RG-240 — import ne portant que l'autre ligne de l'émission : saisie conservée.
- RG-259 — une seule action : « Émission d'actions gratuites (1 action reçue) ».
- RG-259, RG-132 — panneau d'un import : libellé simple de l'événement.
- RG-167, RG-168 — point gris sans montant, petit point vert avec montant ; l'infobulle porte le libellé de RG-259.
- RG-260, RG-261 — aucune section « Actions reçues lors d'une scission », aucun second point sur la frise.

Précisions sur RG-269, après le développement :

- RG-269 — émission datée après le dernier cours conservé : elle concorde quand même avec une division publiée, à la différence d'une division du courtier (RG-188).
- RG-269 — aucune action détenue la veille et moins d'une action reçue : concorde avec toute division publiée à 7 jours près.
- RG-269 — division du courtier le jour même de l'émission : la comparaison reste faite sur la quantité de la veille ; la division publiée pour l'émission peut être signalée comme absente des opérations.
- RG-269, RG-188 — division publiée qui convient à la fois à l'émission et à une division du courtier : elle va à la plus proche en date ; si la division du courtier reste seule, la valeur n'est pas tracée.

## Choix par défaut

- RG-266 — seul le nombre est demandé, sans choix du titre.
- RG-267 — la date est celle de la ligne sur laquelle on saisit, non modifiable ; l'utilisateur choisit la ligne.
- RG-268 — une aide prévient de la double saisie, sans contrôle.
- RG-267 — le nombre reçu n'est pas recalculé si les autres opérations changent : c'est celui du courtier.
- RG-258 — pas de confirmation avant l'annulation.
- RG-93 — un événement dont les actions reçues sont saisies ne s'exclut pas : il faut d'abord annuler la saisie.
- RG-21 — une contre-passation, jamais observée, fait refuser le fichier plutôt que d'être devinée.
- RG-269 — tolérance de 7 jours et de moins d'une action, comme RG-187 et RG-237.
- RG-269 — émission absente des cours en ligne : courbe tracée aux cours cotés, sans message.

## Questions ouvertes

Aucune.

## Impact

- **Données** : le **schéma ne change pas**. Les actions reçues vont dans la table existante ; aucune migration.
- **Chiffres** : rien ne change tant que rien n'est importé. Ensuite, le montant des rompus entre dans le total perçu ; la saisie change la quantité, donc la valeur actuelle, le gain et la performance de la ligne et du portefeuille.
- **Code** : lecture de l'export, types d'opération, boîte de saisie, panneau, comparaison avec les divisions publiées. Le parcours des quantités n'est pas modifié.
- **Dépendances** : aucune.
- **Tests** : tests navigateur ciblés sur la boîte de dialogue et le panneau d'une ligne.

## Décisions

- 29/12/2026 — importer l'événement et saisir le nombre d'actions reçues, à valeur zéro (donneur d'ordre, besoin)
- 29/12/2026 — saisie limitée au nombre, titre de l'événement (analyste, d'après le besoin)
- 29/12/2026 — proposition validée, choix par défaut compris (donneur d'ordre)
- 29/12/2026 — RG-269 : quatre lectures du développeur confirmées, sans changement de règle ; les trois dernières sont des cas rarissimes laissés sans traitement particulier (analyste)
