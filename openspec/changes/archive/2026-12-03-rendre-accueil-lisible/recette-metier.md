# Recette métier — Rendre l'accueil lisible

## À lire avant de commencer

La recette se fait sur **vos données réelles** : 4 lignes (NVIDIA Corp., Air Liquide SA, LVMH, Sanofi soldée) et 4 imports. Les chiffres attendus ci-dessous ont été relevés le 03/12/2026 sur votre application, sans rien y modifier.

- **Les scénarios 1 à 8 ne modifient rien.** Vous pouvez vous arrêter après eux.
- **Le scénario 9 modifie une donnée, puis la remet** : il efface le ratio de la division NVIDIA, puis le ressaisit (10). Il est facultatif.
- **Le scénario 10 met à jour vos cours** depuis Internet : les montants changeront ensuite. Faites-le en dernier.
- **Aucune suppression** : dans la boîte « Supprimer un import », cliquez toujours sur **« Annuler »**, jamais sur « Confirmer la suppression ». Une suppression est définitive.

Si vous avez actualisé les cours entre-temps, les montants ne seront plus ceux indiqués : vérifiez alors la présentation et les règles, pas les chiffres exacts.

## Préparer

1. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`. Si l'application ne répond pas, lancez à la racine du projet, dans un terminal à laisser ouvert :

   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

2. Aucun fichier à importer pour cette recette.

## Scénarios

À suivre dans l'ordre. Les textes entre « » doivent apparaître mot pour mot.

### 1. Les chiffres clés en tête de la liste

1. Ouvrez la liste des lignes (http://127.0.0.1:8000/).

**Attendu**
- En haut de la page : « Portefeuille » à gauche, le menu « Lignes » et « Imports » à droite, avec « Lignes » signalé comme page en cours (RG-65).
- Le titre « Performance des lignes », une seule fois, et dessous « Derniers cours : 01/12/2026 » (RG-63).
- Cinq cartes, dans cet ordre (RG-61) : « Total investi » 10 357,70 €, « Total perçu » 6 983,50 €, « Valeur actuelle » 10 858,68 €, « Gain total » **+7 484,48 €** en vert, « Performance annualisée » **18,31 %** en vert (RG-27, RG-60, RG-15, RG-62).
- Vérification à la main : 6 983,50 + 10 858,68 − 10 357,70 = 7 484,48 (RG-60).
- Plus de ligne « Total portefeuille » sous le tableau, ni de colonne « Cours du » (RG-08).

### 2. Le tableau des lignes et la colonne « Gain »

1. Regardez le tableau sous les cartes.

**Attendu**
- Sept colonnes : « Instrument », « Quantité détenue », « Total investi », « Total perçu », « Valeur actuelle », « Gain », « Performance annualisée » (RG-08).
- Sous chaque nom d'instrument, en petit, le code ISIN et le statut, par exemple « US67066G1040 · Détenue » (RG-08).
- Gains (RG-59, RG-62) : NVIDIA **+6 258,48 €** et Air Liquide **+1 335,20 €** en vert ; LVMH **-506,50 €** en rouge ; Sanofi **+397,30 €** en vert. Un gain positif commence par « + » ; une performance positive n'en a pas.
- Sanofi, soldée : case « Valeur actuelle » vide, gain = 2 797,30 − 2 400,00 (RG-11, RG-59).
- La somme des quatre gains vaut le « Gain total » : +7 484,48 € (RG-60).

### 3. L'ordre des lignes et la mention « moins d'un an »

1. Lisez les noms du tableau de haut en bas.

**Attendu**
- Ordre : NVIDIA Corp. (70,71 %), Air Liquide SA (7,84 %), LVMH (-62,55 %), puis Sanofi (5,09 %). Les lignes détenues passent avant la soldée, même plus performante qu'elles, sans intertitre entre les deux groupes (RG-26).
- LVMH, achetée il y a moins d'un an : « -62,55 % » en rouge, en clair, avec la mention « moins d'un an » en petit dessous. Aucune performance n'est pâlie (RG-19, RG-62).
- Aucune mention « Cours du … » sous les valeurs actuelles : tous vos cours sont du 01/12/2026 (RG-64).

### 4. La page d'une ligne détenue

1. Cliquez sur « LVMH Moët Hennessy Louis Vuitton SE ».
2. Revenez à la liste par « Lignes » dans le menu, puis cliquez sur « NVIDIA Corp. ».

**Attendu**
- Menu en haut, avec « Lignes » signalé ; plus de lien « Retour à la liste des lignes » (RG-65).
- LVMH : « Dernier cours : 398,00 € (01/12/2026) », « Performance annualisée : -62,55 % » en rouge suivie de « moins d'un an » (RG-28, RG-19, RG-62).
- NVIDIA : « Dernier cours : 143,641698 € (01/12/2026) », avec les mêmes décimales que la ligne « Valeur actuelle » de l'historique (RG-28, RG-14).
- Pas de gain sur cette page : c'est voulu.

### 5. La page d'une ligne soldée, puis le menu

1. Revenez à la liste par « Lignes », puis cliquez sur « Sanofi ».
2. Cliquez sur « Imports » dans le menu.

**Attendu**
- Sanofi : statut « Soldée », quantité 0, performance « 5,09 % » en vert, et **pas** de « Dernier cours » (RG-28).
- La page « Imports » s'ouvre avec le même menu, où « Imports » est signalé (RG-65). Les quatre imports sont listés.

### 6. Les boutons et les boîtes de dialogue (aucune suppression)

1. Sur la liste des lignes, comparez « Importer » et « Actualiser les cours ». **Ne cliquez pas sur « Actualiser les cours »** (scénario 10).
2. Cliquez sur « Importer », puis sur « Annuler ».
3. Page « Imports » : cliquez sur « Supprimer » sur une ligne, puis sur **« Annuler »**.
4. Recommencez au clavier : touche `Tab` jusqu'à un bouton « Supprimer », touche Entrée, puis touche Échap.

**Attendu**
- « Importer » est mis en avant (bouton plein) ; « Actualiser les cours » est un bouton ordinaire (RG-66).
- Boîte d'import : bouton « Importer » mis en avant ; aucun menu dans la boîte (RG-66, RG-65).
- Boîte de suppression : « Confirmer la suppression » en rouge ; « Annuler » est le bouton sélectionné à l'ouverture (RG-66, RG-45).
- Au clavier, un contour bien visible entoure « Annuler » dès l'ouverture (RG-66).
- Échap ferme la boîte : l'import est toujours dans la liste (RG-42).

### 7. Sur un téléphone (écran de 360 pixels)

1. Dans Chrome, touche `F12`, puis l'icône téléphone (« Activer/désactiver la barre d'outils des appareils », ou `Ctrl+Maj+M`). En haut, choisissez « Responsive » et saisissez une largeur de **360**.
2. Rechargez la liste des lignes, puis faites défiler le tableau vers la droite jusqu'à « Performance annualisée ».
3. Ouvrez la page de NVIDIA, puis la page « Imports », et la boîte « Supprimer » (**« Annuler »** ensuite).
4. Refermez les outils (`F12`).

**Attendu**
- La page elle-même ne défile jamais de côté ; seul le tableau défile dans son cadre (RG-67).
- Pendant ce défilement, la colonne des noms d'instrument reste visible à gauche (RG-67).
- Les cartes des chiffres clés passent sur deux colonnes ; tout reste lisible.
- La boîte de suppression tient dans l'écran, ses deux boutons sont accessibles (RG-67).

Avec un vrai téléphone, l'application doit être ouverte au réseau local (`php -S 0.0.0.0:8000 -t public`). Elle n'a pas de mot de passe : tout appareil de votre réseau y aurait accès. Les outils de Chrome suffisent pour cette recette.

### 8. Le thème sombre

1. Laissez la liste des lignes ouverte. Passez Windows en mode sombre : Paramètres > Personnalisation > Couleurs > « Choisir votre mode » : Sombre. Autre possibilité dans Chrome : `F12`, menu ⋮ > « Plus d'outils » > « Rendu », « Émuler la fonctionnalité CSS prefers-color-scheme » : dark.
2. Sans recharger, regardez la liste, puis ouvrez la page de LVMH, la page « Imports » et la boîte « Supprimer » (**« Annuler »** ensuite).
3. Revenez au mode clair.

**Attendu**
- La page passe en sombre d'elle-même, sans rechargement, et revient en clair de même (RG-68).
- Texte clair sur fond sombre ; gains et performances bien lisibles en vert et en rouge ; « Confirmer la suppression » reste rouge (RG-68, RG-62, RG-66).
- Seule la page derrière une boîte ouverte est volontairement assombrie ; elle reste visible (RG-68, RG-41).

### 9. [MODIFIE, facultatif] Une division sans ratio

Ce scénario efface puis ressaisit le ratio de la division NVIDIA du 10/06/2024. Notez avant de commencer : ratio **10**.

1. Ouvrez la page de NVIDIA Corp., cliquez sur « Modifier le ratio », videz le champ, puis « Enregistrer ».
2. Ouvrez la liste des lignes (« Lignes »).
3. Revenez sur NVIDIA, « Saisir le ratio », saisissez **10**, « Enregistrer ».
4. Rouvrez la liste des lignes.

**Attendu**
- Après l'étape 2 : NVIDIA affiche « 5 » avec « (division à renseigner) » dessous ; « Valeur actuelle », « Gain » et « Performance annualisée » de NVIDIA à « — », sans couleur (RG-09, RG-11, RG-59, RG-62).
- Chiffres clés : « Valeur actuelle », « Gain total » et « Performance annualisée » à « — » ; « Total investi » 10 357,70 € et « Total perçu » 6 983,50 € inchangés (RG-27, RG-60, RG-15).
- NVIDIA passe en dernière position des lignes détenues, avant Sanofi (RG-26).
- La page de NVIDIA affiche toujours « Dernier cours : 143,641698 € (01/12/2026) » (RG-28).
- Après l'étape 4 : tous les chiffres du scénario 1 sont revenus.

### 10. [MODIFIE] Actualiser les cours (en dernier)

Ce scénario récupère vos cours sur Internet et les enregistre : les montants changeront ensuite.

1. Sur la liste des lignes, cliquez sur « Actualiser les cours ».

**Attendu**
- Le message « Cours actualisés : 3 sur 3. », ou un message de cours indisponible pour une ligne (RG-16, RG-17).
- Sous le titre, « Derniers cours : <date> » donne la date du cours le plus récent obtenu (RG-16, RG-63).
- Si une ligne détenue a un cours plus ancien que cette date (bourse américaine, jour férié…), « Cours du <sa date> » apparaît en petit sous sa valeur actuelle ; les autres lignes n'ont pas de mention (RG-64).
- Le « Gain total » vaut toujours « Total perçu » + « Valeur actuelle » − « Total investi » (RG-60).

## Choix par défaut à confirmer

Choix de l'analyste ; vous pouvez encore les refuser.

- RG-61 — Chiffres clés au-dessus du tableau, dans l'ordre : investi, perçu, valeur actuelle, gain total, performance.
- RG-08 — Code ISIN et statut sous le nom de l'instrument ; sept colonnes au lieu de neuf.
- RG-11, RG-27 — « — » quand une valeur actuelle manque ; case vide seulement pour une ligne soldée.
- RG-27 — « Valeur actuelle » à « 0,00 € » quand toutes les lignes sont soldées.
- RG-62 — « + » devant un gain positif ; couleur décidée sur la valeur affichée, zéro sans couleur ; le « - » double le rouge.
- RG-63 — La date sous le titre est celle du cours le plus récent des seules lignes détenues.
- RG-64 — Un cours plus ancien est signalé par « Cours du <date> » en petit, sans couleur d'alerte.
- RG-28 — Dernier cours en euros avec sa date ; rien pour une ligne soldée.
- RG-26 — Pas d'intertitre entre lignes détenues et soldées.
- RG-65 — Menu « Lignes » et « Imports » en haut de chaque page, à la place des liens « Retour à la liste des lignes » ; « Importer » et « Actualiser les cours » restent sur la liste des lignes.
- RG-66 — Bouton principal mis en avant ; « Confirmer la suppression » en rouge.
- RG-67 — Largeur minimale de 360 pixels ; un tableau trop large défile dans son cadre, le nom de l'instrument restant visible.
- RG-68 — Le thème suit le réglage de l'appareil, sans bouton pour en changer.
- **Ajouté depuis votre validation** — RG-68 : pendant « Traitement en cours. », seuls les boutons sont estompés et le texte de la boîte reste lisible ; la lisibilité minimale ne vise ni les boutons inactifs, ni la page derrière une boîte ouverte.
- **Ajouté depuis votre validation** — RG-65 : en haut de chaque page, le texte « Portefeuille », pour que « Performance des lignes » n'apparaisse qu'une fois sur la liste.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Les chiffres clés en tête de la liste | OK | |
| 2. Le tableau des lignes et la colonne « Gain » | OK | |
| 3. L'ordre des lignes et la mention « moins d'un an » | OK | |
| 4. La page d'une ligne détenue | OK | |
| 5. La page d'une ligne soldée, puis le menu | OK | |
| 6. Les boutons et les boîtes de dialogue | OK | |
| 7. Sur un téléphone | OK | |
| 8. Le thème sombre | OK | |
| 9. Une division sans ratio (facultatif) | OK | |
| 10. Actualiser les cours | OK | |
| Choix par défaut | OK | |

Recette du 03/12/2026, réponse du donneur d'ordre : « Tout est ok ». Il demande en plus de noter dans `suivi.md` l'idée d'un interrupteur thème clair / thème sombre (hors de ce changement).
