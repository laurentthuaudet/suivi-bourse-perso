# Recette métier — Exclure des opérations du calcul (lot 2)

## À lire avant de commencer

Dans le panneau d'une ligne, chaque opération importée a maintenant un bouton « Exclure » (colonne « Calcul »). Une opération exclue est ignorée par **tous** les calculs, de la ligne jusqu'aux chiffres clés du portefeuille, comme si elle n'avait pas été importée. Elle reste affichée dans les opérations importées et se réintègre d'un clic.

Deux façons de faire la recette :

- **Avec vos données réelles** : les scénarios désignent « une ligne soldée qui a reçu un dividende », « une ligne détenue »… Choisissez-les dans votre liste. Une exclusion ne supprime rien : **à la fin de chaque scénario, réintégrez ce que vous avez exclu** (le scénario le rappelle). Notez les chiffres avant de commencer pour comparer.
- **Avec les fichiers fictifs de `.exemple/`**, seulement sur une base qui ne contient pas vos vraies données (mêmes codes ISIN que de vraies actions). Les valeurs entre crochets **[fictif : …]** valent pour une base ne contenant que ces deux fichiers.

Les scénarios 9 b et 10 b suppriment un import : **base fictive uniquement**.

## Préparer

1. À la racine du projet, dans un terminal :

   ```bash
   php bin/console doctrine:migrations:migrate -n
   php -S 127.0.0.1:8000 -t public
   ```

   La première commande ajoute à chaque opération l'information « exclue du calcul », à « non » pour toutes : aucun chiffre ne change. Laissez le terminal ouvert.
2. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`.
3. Avant tout geste, vérifiez que vos chiffres clés et vos lignes sont **identiques** à ceux d'avant la mise à jour.
4. Facultatif, données fictives (base sans vos vraies données) : « Importer », choisissez ensemble `.exemple/Trades_00000000_2021-01-01_2026-11-01.xlsx` et `.exemple/CorporateActions_00000000_2021-01-01_2026-11-01.xlsx`, puis « Importer ». Ensuite « Actualiser les cours » (Internet).

## Scénarios

Les textes entre « » doivent apparaître mot pour mot.

### 1. Exclure un dividende

1. Ouvrez le panneau d'une ligne soldée qui a reçu un dividende [fictif : « Sanofi »]. Notez son « Total perçu » et son gain dans la liste [fictif : 2 797,30 € et +397,30 €].
2. Dans « Opérations importées », regardez la dernière colonne, puis cliquez sur « Exclure » à la ligne du dividende.

**Attendu**
- La dernière colonne du tableau s'appelle « Calcul » ; chaque opération, divisions et dividendes compris, a un bouton « Exclure » (RG-14, RG-93).
- Aucune demande de confirmation. Le panneau reste ouvert, avec en haut « Opération exclue du calcul. » (RG-93).
- Le dividende reste à sa place dans les opérations importées, mêmes date, libellé et montant, mais son montant n'est plus en couleur ; à droite : « Exclue du calcul » et un bouton « Réintégrer » (RG-96).
- Le dividende a disparu des « Flux retenus pour le calcul » (RG-90).
- Le « Total perçu » et le gain ont baissé du montant du dividende [fictif : 2 696,50 € et +296,50 €] ; la quantité, les périodes de détention et le capital max engagé n'ont pas changé (RG-95).

### 2. Réintégrer le dividende

1. Toujours dans le panneau du scénario 1, cliquez sur « Réintégrer » à la ligne du dividende.

**Attendu**
- Le panneau reste ouvert, avec en haut « Opération réintégrée dans le calcul. » (RG-94).
- Le dividende figure de nouveau dans les flux retenus, son montant est de nouveau en couleur, le bouton redevient « Exclure ».
- Tous les chiffres de la ligne et du portefeuille sont **exactement** ceux notés au scénario 1 [fictif : 2 797,30 €] (RG-94).

### 3. La liste derrière le panneau

1. Dans la liste, triez par « Gain » (un clic sur l'en-tête), tapez quelques lettres dans « Rechercher une ligne » pour garder la ligne du scénario 1 et quelques autres, et faites défiler la page si elle est longue.
2. Ouvrez le panneau de la ligne, cliquez sur « Exclure » pour le dividende, puis fermez le panneau (« Fermer »).
3. Tapez « exclue » dans la recherche.
4. Effacez la recherche, rouvrez le panneau, réintégrez le dividende et fermez.

**Attendu**
- Étape 2 : à la fermeture, la liste a gardé son tri, sa recherche et sa position de défilement ; elle n'affiche pas de message ; ses chiffres et les chiffres clés sont à jour (RG-93).
- Sous le nom de l'instrument : « <code ISIN> · Soldée · 1 opération exclue » [fictif : « FR0000120578 · Soldée · 1 opération exclue »] (RG-97).
- Étape 3 : la recherche ne trouve pas la ligne grâce à la mention « exclue » (RG-97).
- Étape 4 : la mention a disparu.

### 4. Exclure un achat d'une ligne détenue

1. Choisissez une ligne détenue qui a au moins deux achats [fictif : « Air Liquide SA »]. Notez sa quantité, son « Total investi », sa valeur actuelle, son gain, son capital max engagé et les chiffres clés du portefeuille.
2. Dans son panneau, excluez l'achat le plus ancien.
3. Réintégrez-le.

**Attendu**
- Étape 2 : la quantité détenue a diminué de la quantité de cet achat ; le « Total investi » et le capital max engagé ne le comptent plus ; la valeur actuelle est recalculée sur la nouvelle quantité et reste la dernière ligne des flux retenus ; le chiffre clé « Total investi » du portefeuille a diminué du montant de l'achat (RG-95, RG-90).
- Les chiffres clés du panneau sont les mêmes que ceux de la ligne dans la liste (RG-95).
- Étape 3 : tout revient aux valeurs notées (RG-94).

### 5. Exclure une vente : une ligne soldée redevient détenue

1. Choisissez une ligne soldée par une vente totale [fictif : « Sanofi »]. Dans son panneau, excluez la vente.
2. Facultatif (Internet) : fermez le panneau et cliquez sur « Actualiser les cours ».
3. Réintégrez la vente.

**Attendu**
- Étape 1 : la ligne redevient « Détenue », avec la quantité d'avant la vente ; la vente n'est plus dans le « Total perçu » ; la période de détention se termine par « aujourd'hui » (RG-95).
- Si la ligne n'a aucun cours connu : valeur actuelle, gain et performance à « — », et les chiffres clés « Valeur actuelle », « Gain total » et « Performance annualisée » du portefeuille à « — ». Si elle a un ancien cours : elle est valorisée à ce cours, avec « Cours du <date> » dans la liste si ce cours est plus ancien que les autres (RG-95, RG-64).
- La ligne peut changer de place dans l'ordre par défaut (les détenues avant les soldées) (RG-95).
- Étape 2 : la ligne fait partie des cours actualisés (RG-16).
- Étape 3 : la ligne redevient « Soldée », chiffres d'avant.

### 6. Exclure une division d'actions

1. Ouvrez le panneau d'une ligne qui a une division d'actions [fictif : « NVIDIA Corp. », division sans ratio, quantité suivie de « (division à renseigner) »]. Notez quantité, valeur actuelle et performance.
2. Excluez la division.
3. Regardez le bouton du ratio de la division, puis réintégrez-la.

**Attendu**
- Étape 2 : la division n'a jamais été dans les flux retenus et n'y est toujours pas. Sans ratio : « (division à renseigner) » disparaît, la valeur actuelle, le gain, la performance de la ligne et ceux du portefeuille sont calculés [fictif : quantité 7]. Avec ratio : la quantité n'est plus multipliée par le ratio (RG-95).
- Étape 3 : le bouton « Saisir le ratio » (ou « Modifier le ratio ») reste disponible pendant l'exclusion (RG-96). Après la réintégration, chiffres d'avant.

### 7. Exclure toutes les opérations d'une ligne

1. Dans le panneau d'une ligne soldée [fictif : « Sanofi », 3 opérations], excluez toutes les opérations une à une.
2. Fermez le panneau.
3. Rouvrez-le et réintégrez toutes les opérations.

**Attendu**
- Étape 1 : la ligne est « Soldée », quantité 0, « Total investi » et « Total perçu » à 0,00 €, gain « 0,00 € », performance et rendement total « — », capital max engagé « 0,00 € », « Aucune période de détention. », et sous « Flux retenus pour le calcul » : « Aucun flux retenu pour le calcul. » (RG-95, RG-100).
- Étape 2 : la ligne est toujours dans la liste, avec « · 3 opérations exclues » ; elle n'a pas été supprimée (RG-95, RG-97).
- Étape 3 : chiffres d'avant.

### 8. Au clavier (et avec un lecteur d'écran, facultatif)

1. Ouvrez un panneau, puis avec la touche Tab allez sur un bouton « Exclure » et appuyez sur Entrée.
2. Appuyez de nouveau sur Entrée.
3. Facultatif : refaites l'étape 1 avec le Narrateur de Windows (`Ctrl+Win+Entrée`).

**Attendu**
- Étape 1 : après l'exclusion, la sélection clavier est sur le bouton « Réintégrer » de la même opération (RG-93).
- Étape 2 : l'opération est réintégrée, la sélection est sur son bouton « Exclure » (RG-94).
- Étape 3 : le Narrateur lit « Opération exclue du calcul. » ; sur le bouton, il lit « Réintégrer : <opération> du <date> » (ex. « Réintégrer : Dividende du 10/05/2022 ») (RG-93).

### 9. Supprimer un import qui a des opérations exclues

1. Excluez deux opérations d'un même import [fictif : les deux achats d'Air Liquide de 2021 et 2022, import « Trades… »].
2. Page « Imports » : cliquez sur « Supprimer » pour cet import ; lisez la boîte, puis « Annuler ».
3. Faites de même pour un import dont aucune opération n'est exclue, puis « Annuler ».
4. **b — base fictive uniquement** : supprimez pour de bon l'import de l'étape 2, puis réimportez le même fichier.
5. Sur vos données réelles, réintégrez les deux opérations.

**Attendu**
- Étape 2 : la boîte « Supprimer un import » affiche aussi « Opération(s) exclue(s) du calcul : 2. Si vous réimportez ce fichier, elles y seront de nouveau incluses. » ; s'il y a aussi l'avertissement « Des imports plus récents ont ignoré… », celui des opérations exclues vient d'abord. Rien n'est supprimé (RG-99, RG-45).
- Étape 3 : pas d'avertissement sur les opérations exclues (RG-99).
- Étape 4 : après le réimport, les deux achats sont de nouveau inclus dans le calcul, sans mention « exclue » (RG-93).

### 10. Deux onglets

1. Ouvrez le même panneau dans deux onglets. Dans le premier, excluez une opération. Dans le second (non rechargé), cliquez sur « Exclure » pour la même opération.
2. Réintégrez-la dans un onglet, puis cliquez sur « Réintégrer » dans l'autre (non rechargé).
3. **b — base fictive uniquement** : ouvrez le panneau de « Sanofi » dans le second onglet ; dans le premier, page « Imports », supprimez l'import « CorporateActions… » (le dividende) ; dans le second, cliquez sur « Exclure » pour le dividende. Recommencez en supprimant aussi l'import « Trades… », puis en cliquant sur un bouton « Exclure » d'un panneau resté ouvert.

**Attendu**
- Étapes 1 et 2 : même message que d'habitude, aucune erreur ; l'opération reste exclue, puis reste incluse (RG-93, RG-94).
- Étape 3 : « Cette opération n'existe plus. Rien n'a été modifié. » dans le panneau de la ligne (RG-98) ; si la ligne a été supprimée avec son import : la liste, sans panneau, avec « Cette ligne n'existe plus. Consultez la liste des lignes. » (RG-37).

### 11. Sur téléphone

1. Ouvrez l'application dans Chrome en mode téléphone (`F12`, puis `Ctrl+Maj+M`, largeur 360) ou sur un vrai téléphone, et ouvrez un panneau.
2. Faites défiler horizontalement le tableau « Opérations importées », excluez puis réintégrez une opération.

**Attendu**
- La colonne « Calcul » défile avec le tableau, la page elle-même ne défile pas en largeur ; les boutons « Exclure » et « Réintégrer » se touchent facilement (RG-14, RG-67).

### 12. Lisibilité en thème clair et sombre (recette manuelle)

1. Excluez une opération d'un panneau.
2. Regardez sa ligne en thème clair, puis basculez en thème sombre avec l'interrupteur de thème.
3. Réintégrez l'opération.

**Attendu**
- La ligne exclue n'est pas grisée ni pâlie : sa date, son libellé, sa quantité, son cours et son montant (sans couleur) se lisent aussi bien que ceux des autres lignes, dans les deux thèmes ; la mention « Exclue du calcul », en italique, se lit sans effort (RG-96, RG-68).
- Le message en haut du panneau et le bouton « Réintégrer » se lisent bien dans les deux thèmes.

## Choix par défaut

Pris par l'analyste ; vous pouvez encore les refuser.

- RG-93 — Exclusion immédiate, sans demande de confirmation (elle ne supprime rien et se défait d'un clic).
- RG-93 — Toutes les opérations sont excluables, divisions d'actions comprises.
- RG-93 — Après exclusion ou réintégration, le panneau reste ouvert, à jour, message en haut, sélection clavier sur le bouton de la même opération.
- RG-14 — Boutons dans une nouvelle dernière colonne « Calcul », séparée du bouton du ratio.
- RG-96 — Opération exclue gardée dans les opérations importées, avec « Exclue du calcul » et un montant sans couleur, sans être pâlie.
- RG-97 — Nombre d'opérations exclues affiché sous le nom de l'instrument dans la liste ; rien de plus dans les chiffres clés du portefeuille.
- RG-95 — Ligne dont toutes les opérations sont exclues gardée dans la liste, pour pouvoir les réintégrer.
- RG-100 — Flux retenus vides : texte « Aucun flux retenu pour le calcul. » au lieu d'un tableau vide.
- RG-99 — Avertissement à la suppression d'un import ayant des opérations exclues.

Aucun choix n'a été ajouté depuis la validation de la proposition.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Exclure un dividende | KO (06/12/2026) | « C'est ko dès le début. Quand je cherche à exclure une opération sur Sanofo j'ai un message "La page a expiré : rechargez-la puis recommencez." » Corrigé (8ed198c), puis OK (06/12/2026) : « Tout est OK » |
| 2. Réintégrer le dividende | OK (06/12/2026) | « Tout est OK » |
| 3. La liste derrière le panneau | OK (06/12/2026) | « Tout est OK » |
| 4. Exclure un achat d'une ligne détenue | OK (06/12/2026) | « Tout est OK » |
| 5. Exclure une vente : une ligne soldée redevient détenue | OK (06/12/2026) | « Tout est OK » |
| 6. Exclure une division d'actions | OK (06/12/2026) | « Tout est OK » |
| 7. Exclure toutes les opérations d'une ligne | OK (06/12/2026) | « Tout est OK » |
| 8. Au clavier (et avec un lecteur d'écran) | OK (06/12/2026) | « Tout est OK » |
| 9. Supprimer un import qui a des opérations exclues | OK (06/12/2026) | « Tout est OK » |
| 10. Deux onglets | OK (06/12/2026) | « Tout est OK » |
| 11. Sur téléphone | OK (06/12/2026) | « Tout est OK » |
| 12. Lisibilité en thème clair et sombre | OK (06/12/2026) | « Tout est OK » |
| Choix par défaut | OK (06/12/2026) | « Tout est OK » |
