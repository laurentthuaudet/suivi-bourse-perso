# Enregistrer les actions reçues lors d'une scission

**Statut : VALIDÉE le 28/12/2026**

## Why

Lors d'une scission, le courtier donne des actions d'un nouveau titre sans qu'aucune opération ne les ajoute. Si elles ont été vendues, le nouveau titre a « plus d'actions vendues que détenues », sans période de détention ; si elles sont encore détenues, elles manquent dans la valeur du portefeuille. Le donneur d'ordre veut les enregistrer. Leur prix d'achat est de zéro : tout ce qu'elles rapportent est de la plus-value.

## What Changes

- **Saisie** (RG-252, RG-253, RG-257, RG-263, RG-265) : sur une « Scission ou distribution de BSA », l'utilisateur indique le titre reçu et le nombre d'actions, rien d'autre. Si la scission occupe plusieurs lignes, une seule saisie ; les autres se marquent comme traitées.
- **Scission inscrite sur le titre reçu** (RG-253) : la même saisie, en choisissant le titre de l'événement.
- **Titre reçu sans aucune ligne** (RG-254, RG-264) : l'utilisateur saisit son nom et son code ISIN ; sa ligne est créée. Un import ultérieur la complète.
- **Quantités** (RG-255) : les actions s'ajoutent au titre reçu à la date de la scission, début de sa détention. **L'ancien titre garde son nombre d'actions** : une scission en distribue en plus, elle n'en retire pas. C'est déjà le comportement actuel (RG-216).
- **Aucun flux** (RG-256) : ni cession, ni achat. L'ancien titre garde tout son prix d'achat et tous ses chiffres. Les règles actuelles d'une ligne sans achat suffisent ; aucune n'est modifiée.
- **Annulation et affichage** (RG-258 à RG-261) : saisie modifiable et annulable, visible dans le panneau des deux lignes et sur la frise du titre reçu.
- **Cours** (RG-262) : l'historique du titre reçu remonte jusqu'à la scission.
- **Suppression d'un import** (RG-33, RG-240) : une ligne qui a encore des actions reçues est conservée, même sans opération.

### Exemple chiffré

60 Gamma achetées 3 000 €, valant 2 900 € ; 12 Delta reçues, valant ou vendues 330 €.

| | Delta vendues : avant | Delta vendues : après | Delta détenues : avant | Delta détenues : après |
|---|---|---|---|---|
| Delta : quantité | -12, « à corriger » | 0 | aucune ligne | 12 |
| Delta : investi / perçu | 0 € / 330 € | 0 € / 330 € | — | 0 € / 0 € |
| Delta : valeur actuelle | vide (soldée) | vide (soldée) | — | 330 € |
| Delta : gain | +330 € | +330 € | — | +330 € |
| Gamma : gain | -100 € | -100 € | -100 € | -100 € |
| Portefeuille : gain total | +230 € | +230 € | -100 € | +230 € |

Actions vendues : aucun montant ne change, seuls la quantité, la période de détention et le signalement sont corrigés. Actions détenues : leur valeur entre dans la valeur actuelle, le gain et la performance du portefeuille.

### Chiffres d'une ligne sans achat (règles actuelles, inchangées)

| Chiffre | Résultat |
|---|---|
| Total investi, capital max engagé (RG-23, RG-84) | 0,00 € |
| Gain (RG-59) | total perçu, dividendes compris, plus valeur actuelle |
| Performance annualisée, CW8 à flux identiques et écart (RG-13, RG-104) | « — » : tous les flux sont positifs |
| Rendement total (RG-85) | « — » : total investi nul |
| Portefeuille : performance et CW8 (RG-15, RG-105) | calculés ; ventes, dividendes et valeur actuelle y entrent en positif |

### Hors périmètre

- deux titres différents reçus par une seule ligne d'événement : une ligne porte un seul titre reçu ;
- une scission qui retire aussi des actions de l'ancien titre (échange) ;
- une scission que la source des cours publierait comme une division de l'ancien titre : elle reste signalée comme « absente de vos opérations » (RG-189, RG-249).

## Capabilities

### New Capabilities

Aucune.

### Modified Capabilities

- `01-import-operations` : modification de RG-05, RG-33 et RG-240.
- `02-performance-lignes` : ajout de RG-252 à RG-261 et RG-263 à RG-265 ; modification de RG-09, RG-93 et RG-223.
- `03-cours-en-ligne` : ajout de RG-262.

## Cas limites

Saisie :

- RG-252 — « Scission ou distribution de BSA - Contre-passation », « Change », « Place boursière » : pas de bouton « Saisir les actions reçues ».
- RG-252 — scission avec montant (rompus) : saisie possible ; le montant reste un flux de sa ligne (RG-217), sans double compte.
- RG-252 — scission déjà marquée comme traitée : la saisie reste possible et remplace la marque ; annulée ensuite, la scission est en attente.
- RG-252 — scission exclue : ni « Saisir les actions reçues », ni « Marquer comme traité ».
- RG-252 — « Modifier les actions reçues » : champs préremplis ; changer le titre retire les actions du choix précédent.
- RG-252 — scission d'un ancien titre (RG-228) : saisie depuis le panneau de sa ligne ; une division ou un rattachement postérieur n'y change rien.
- RG-252 — titre d'origine déjà soldé à la date de la scission : saisie acceptée, aucune quantité n'est exigée.
- RG-252 — deux saisies sur deux lignes d'événement du même jour, même pour le même titre : acceptées et additionnées.
- RG-252, RG-258 — page expirée : « La page a expiré : rechargez-la puis recommencez. », rien n'est enregistré.
- RG-238 — scission supprimée, exclue ou déjà pourvue dans un autre onglet, second clic sur « Annuler les actions reçues » : message de RG-238.
- RG-253 — code ISIN provisoire portant une « Place boursière » : choisir le titre définitif et marquer la « Place boursière » comme traitée ; la ligne provisoire reste soldée à 0.
- RG-253 — même cas, « Place boursière » postérieure à la scission : recevoir les actions sur le titre provisoire, puis saisir l'effet de la « Place boursière » vers le définitif (RG-226), est aussi possible.
- RG-253 — titre reçu déjà rattaché à une autre ligne : il est proposé avec « (ancien titre) » ; ses actions suivent le rattachement (RG-229).
- RG-253 — titre reçu rattaché ensuite : actions, section de RG-260 et point de RG-261 passent à la ligne ; annuler le rattachement les rend.
- RG-257 — nombre vide, 0, négatif, illisible, arrondi à 0 à 6 décimales ou de plus de 12 chiffres avant la virgule : refusé.
- RG-257 — nombre décimal, avec virgule ou point : accepté, arrondi à 6 décimales.
- RG-257 — titre non choisi ou supprimé entre-temps : « Choisissez un titre de la liste. »
- RG-257 — plusieurs erreurs : toutes affichées, chacune sous son champ.
- RG-257 — nom vide, fait d'espaces ou de plus de 255 caractères : refusé.
- RG-257 — code ISIN vide, de longueur ou de forme incorrecte, ou dont le dernier chiffre de contrôle est faux : « Code ISIN incorrect : vérifiez ses 12 caractères. »
- RG-257 — code ISIN en minuscules ou avec des espaces : accepté, mis en majuscules sans espaces.
- RG-257 — code ISIN d'une ligne ou d'un ancien titre : « Ce code ISIN est déjà connu : choisissez son titre dans la liste. »
- RG-254, RG-257 — nom et code ISIN remplis avec un titre de la liste : ils sont ignorés ; sans titre choisi : « Choisissez un titre de la liste. »
- RG-254 — « Modifier les actions reçues » : « Nom du titre » et « Code ISIN » sont vides, le titre actuel étant choisi dans la liste.

Ligne créée par une saisie :

- RG-254, RG-04 — import d'opérations de ce code ISIN : elles s'ajoutent aux actions reçues ; aucune seconde ligne.
- RG-254, RG-218 — nom importé commençant par « * » : le nom saisi est conservé.
- RG-254, RG-17 — cours introuvable : « Cours indisponible pour Delta : aucun cours connu. » ; tant qu'il manque, valeur, gain et performance du portefeuille affichent « — » (RG-15, RG-27, RG-60).
- RG-265, RG-254 — BSA encore détenus et saisis malgré l'avertissement : même effet, sans cours possible ; « Annuler les actions reçues » rétablit les chiffres.
- RG-265 — BSA déjà vendus : saisie sans inconvénient, une ligne soldée n'a pas besoin de cours.
- RG-254, RG-141, RG-115 — la ligne détenue figure dans « Objectifs de cours » et, avec un cours, dans « Portefeuille actuel ».
- RG-258 — code ISIN erroné : « Modifier les actions reçues », puis « Un titre absent de la liste » avec le bon code ; la ligne erronée est supprimée.
- RG-257, RG-258 — nom erroné, code ISIN juste : « Annuler les actions reçues », puis saisir de nouveau. Par « Modifier », le même code ISIN est refusé : « Ce code ISIN est déjà connu : choisissez son titre dans la liste. » Un import de ce code ISIN corrige aussi le nom (RG-254).
- RG-258 — ligne qui a reçu des actions de deux scissions, dont une annulée : conservée.
- RG-258 — ligne supprimée à laquelle un titre était rattaché, ou elle-même rattachée : le rattachement est supprimé avec elle, comme dans RG-240.
- RG-258, RG-153 — titre reçu qui n'est plus détenu après une modification ou une annulation : ses objectifs sont supprimés.
- RG-264, RG-100, RG-174 — ligne sans opération : les flux retenus ne contiennent que « Valeur actuelle », ou « Aucun flux retenu pour le calcul. » si elle est soldée ; la frise est remplacée par le texte de RG-174.

Quantités et chiffres :

- RG-255 — vente du titre reçu le jour même : appliquée après la réception.
- RG-255 — vente du titre reçu antérieure à la date de scission donnée par le courtier : acceptée ; quantité finale juste, sans période de détention pour ces actions.
- RG-255 — division du titre reçu postérieure à la scission : appliquée aux actions reçues ; du même jour ou antérieure : non.
- RG-255, RG-231 — effet ou rattachement postérieur déjà saisi sur le titre reçu : nombre recalculé en proportion et signalé.
- RG-255, RG-231 — quantité du titre d'origine modifiée ensuite : rien à vérifier, le nombre reçu ne change pas.
- RG-255, RG-247 — quantité vendue supérieure d'au moins 0,01 à la quantité reçue : « plus d'actions vendues que détenues » demeure.
- RG-255, RG-95 — opérations du titre d'origine toutes exclues, sauf la scission : les actions reçues restent comptées.
- RG-256 — dividende perçu ensuite par le titre reçu : flux positif et gain ; performance toujours « — ».
- RG-256 — achats du même titre en plus des actions reçues : performance calculée sur ces achats ; les actions reçues l'augmentent, sans prix d'achat.
- RG-256, RG-15 — portefeuille sans aucun achat : performance « — ».

Suppression d'un import :

- RG-240 — import portant la scission : actions reçues retirées ; un titre reçu qui a d'autres opérations garde sa ligne.
- RG-31, RG-33 — une ligne sans opération supprimée avec l'import de la scission est comptée dans les lignes annoncées et supprimées.
- RG-33 — import contenant toutes les opérations du titre reçu, scission dans un autre import : ligne conservée, avec son cours, son nom et ses actions reçues.
- RG-04, RG-240 — réimport sans suppression : saisie inchangée ; suppression puis réimport : à saisir de nouveau.

Affichage :

- RG-259, RG-260, RG-261 — une seule action : « (1 action Delta reçue) », « 1 action reçue de Gamma ».
- RG-259, RG-132 — panneau d'un import : libellé simple de l'événement.
- RG-259, RG-260 — titre nommé sous son nom actuel.
- RG-260, RG-261 — titre reçu et titre d'origine dans la même ligne : ni section, ni second point ; la scission figure déjà dans les opérations et sur la frise.
- RG-261 — réception le jour d'une autre opération : un point par type, une seule infobulle, la réception en dernier.
- RG-261, RG-169, RG-170 — entre la réception et le premier flux, l'argent net engagé et le placement CW8 valent 0,00 €.
- RG-262, RG-178 — aucun cours du titre reçu à la date de la scission ou avant : message de RG-178, valeur non tracée.
- RG-262, RG-239 — actions reçues par un ancien titre de la ligne : sans effet sur les cours demandés.
- RG-261 — plusieurs réceptions le même jour : un seul point gris, une ligne d'infobulle par réception, par nom du titre d'origine, puis par code ISIN (ordre de RG-260).

## Choix par défaut

- RG-252 — la date est celle de l'événement, non modifiable.
- RG-253 — titres triés par nom, puis par code ISIN ; « Un titre absent de la liste » en dernier ; aucun n'est choisi d'avance.
- RG-254 — seuls le nom et le code ISIN sont demandés : le code ISIN suffit pour chercher le cours, le symbole viendra d'un import.
- RG-254 — « Nom du titre » et « Code ISIN » sont toujours affichés, avec une aide, plutôt que selon le choix : plus simple, pour moins de dix saisies.
- RG-258 — un nom erroné se corrige en annulant puis en saisissant de nouveau.
- RG-265 — un avertissement affiché dans la boîte, plutôt qu'un refus : l'application ne sait pas distinguer un BSA d'une action.
- RG-257 — la clé de contrôle du code ISIN est vérifiée : une faute de frappe créerait une ligne sans cours.
- RG-255 — le nombre reçu n'est pas recalculé si les opérations de l'ancien titre changent : c'est celui du courtier.
- RG-258 — pas de confirmation, même si une ligne sans opération disparaît : la saisie se refait en quelques champs.
- RG-33 — une ligne qui a encore des actions reçues est conservée plutôt que supprimée avec ses opérations.
- RG-93 — une scission dont les actions reçues sont saisies ne s'exclut pas : il faut d'abord annuler la saisie.
- RG-260 — la saisie se modifie depuis le titre d'origine seulement ; à date égale, tri par nom du titre d'origine, puis code ISIN.
- RG-261 — point gris, comme un événement de titres sans montant ; réceptions du même jour dans l'ordre de RG-260.
- RG-174 — pas de frise pour une ligne sans aucun flux, comme aujourd'hui.

## Questions ouvertes

Aucune.

## Impact

- **Données** : le **schéma change**. Une table s'ajoute pour les actions reçues (scission, titre reçu, nombre). Celle des effets ne convient pas : un effet remplace une quantité déjà détenue, une scission en ajoute, souvent à partir de zéro. Migration sans perte ; revenir en arrière efface ces saisies et laisse sans objet les lignes créées par elles, à supprimer aussi.
- **Lignes sans opération** : elles deviennent possibles. C'est le point le plus sensible : création, suppression d'un import, actualisation des cours et panneau supposent aujourd'hui au moins une opération.
- **Chiffres** : rien ne change tant que rien n'est saisi. Ensuite, aucun montant de l'ancien titre ne change ; les actions reçues encore détenues augmentent la valeur, le gain et la performance du portefeuille.
- **Dépendances** : aucune.
- **Code** : quantités, panneau et boîte de dialogue, frise d'une ligne, bornes de l'historique des cours, import, suppression d'un import. Les flux et les totaux ne sont pas touchés.
- **Tests** : des tests navigateur ciblés sont à prévoir (boîte de dialogue, panneau, frise).

## Décisions

- 28/12/2026 — enregistrer les actions reçues lors d'une scission (donneur d'ordre, besoin)
- 28/12/2026 — RG-256 : les actions reçues ont une valeur de zéro à l'achat, rien à saisir ; tout leur produit est de la plus-value. Remplace la cession et l'achat du besoin, et rend sans objet la réponse sur les totaux du portefeuille (donneur d'ordre, rounds 1 et 2)
- 28/12/2026 — RG-253, RG-254 : le titre reçu sans ligne et la scission inscrite sur le titre reçu sont traités dans ce changement (donneur d'ordre, round 1)
- 28/12/2026 — RG-33 : une ligne qui a encore des actions reçues est conservée sans opération (analyste)
- 28/12/2026 — RG-254, RG-258, RG-265 : champs du nouveau titre toujours affichés, nom erroné corrigé par une annulation, avertissement sur les BSA encore détenus (analyste, après `design.md`)
- 28/12/2026 — signalement d'une scission publiée comme une division laissé inchangé, pour ne modifier que le nécessaire (analyste)
- 28/12/2026 — proposition validée, choix par défaut compris ; une action reçue encore détenue et sans cours affiche « — » pour tout le portefeuille, RG-15 inchangée (donneur d'ordre)
- 28/12/2026 — RG-260, RG-261 : réceptions du même jour par nom du titre d'origine, puis par code ISIN, dans le panneau comme dans l'infobulle (analyste)
