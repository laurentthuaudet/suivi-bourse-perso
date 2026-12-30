# Recette métier — Importer les émissions d'actions gratuites

Deux scénarios, sur votre propre portefeuille, à faire dans l'ordre.

Ce fichier est public : il dit « la ligne concernée ». Son nom et les nombres à saisir vous sont donnés dans la conversation.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. **Fichier à importer** : l'export « Opérations sur titres » refusé jusqu'ici à cause de l'« Émission d'actions gratuites ».
4. Ouvrez la ligne concernée et notez sa quantité, sa valeur actuelle, son « Total perçu » et son gain.

## Scénarios

### 1. Importer l'émission et saisir les actions reçues

1. Importez le fichier.
   → Il est accepté : le message indique le nombre d'opérations importées.
2. Revenez à la page « Lignes ».
   → Le message du haut signale, pour la ligne concernée, des événements de titres non pris en compte.
3. Ouvrez la ligne. Dans les opérations importées, sur la **première** rangée « Émission d'actions gratuites », cliquez sur « Saisir les actions reçues ».
   → La boîte « Actions gratuites reçues le … » ne demande que le nombre d'actions.
4. Saisissez le nombre d'actions gratuites, sans les actions déjà détenues, puis cliquez sur « Enregistrer ».
   → « Actions reçues enregistrées. » s'affiche et la rangée indique le nombre d'actions reçues.
5. Sur la **seconde** rangée, cliquez sur « Marquer comme traité ».
   → « Événement marqué comme traité. » s'affiche.
6. Regardez la frise, puis fermez.
   → La courbe de la valeur n'a ni pic ni creux autour de l'émission, et aucun message ne parle d'une division absente.

**Résultat attendu** (RG-216, RG-217, RG-266 à RG-269, RG-249)
- La quantité détenue est celle de votre courtier.
- La valeur actuelle est cette quantité multipliée par le dernier cours.
- Le « Total investi » n'a pas changé. Le « Total perçu » n'augmente que des sommes contenues dans le fichier, dont les rompus de l'émission.
- Le gain compte les actions gratuites comme de la plus-value.
- Sur la page « Lignes », la ligne concernée n'est plus signalée, ni pour un événement non pris en compte, ni pour une « division absente de vos opérations ».

### 2. Se tromper de nombre, puis se rattraper

1. Rouvrez la ligne. Sur la première rangée, cliquez sur « Modifier les actions reçues ».
   → Le nombre déjà saisi est affiché.
2. Remplacez-le par un nombre faux, par exemple 1, puis enregistrez.
   → La quantité détenue change aussitôt. Un message peut signaler une division absente de vos opérations : c'est normal, le nombre ne correspond plus.
3. Sur la même rangée, cliquez sur « Annuler les actions reçues ».
   → « Actions reçues annulées. » s'affiche ; les boutons « Saisir les actions reçues » et « Marquer comme traité » reviennent.
4. Cliquez sur « Saisir les actions reçues », saisissez le bon nombre et enregistrez.
   → « Actions reçues enregistrées. » s'affiche.

**Résultat attendu** (RG-257, RG-258, RG-266)
- La quantité, la valeur et le gain sont revenus à ceux de la fin du scénario 1.
- La ligne concernée n'est plus signalée sur la page « Lignes ».

## Non couvert par ces scénarios

- L'aspect de la boîte sur un écran étroit : vérifié sur des captures, sans test automatique.

## Choix par défaut

Vous pouvez encore les refuser. Ceux marqués « précisé » l'ont été après votre validation.

- Seul le nombre d'actions est demandé : le titre est toujours celui de l'événement.
- La date est celle de la rangée sur laquelle vous saisissez ; elle ne se modifie pas.
- Une aide prévient du risque de saisir deux fois la même émission, sans l'empêcher.
- Le nombre reçu ne change pas si vous modifiez ensuite les autres opérations.
- L'annulation se fait sans confirmation.
- Une émission dont les actions reçues sont saisies ne peut pas être exclue : il faut d'abord annuler la saisie.
- L'annulation d'une émission par le courtier, jamais observée, fait refuser le fichier.
- L'émission est rapprochée d'une division des cours en ligne à 7 jours près et à moins d'une action près.
- Si les cours en ligne ne connaissent pas l'émission, la courbe est tracée aux cours cotés, sans message.
- **Précisé** : une émission plus récente que le dernier cours connu est quand même rapprochée.
- **Précisé** : trois cas très rares restent sans traitement particulier. Une fraction d'action reçue sans rien détenir la veille est rapprochée de n'importe quelle division proche. Une division le jour même de l'émission peut laisser un signalement. Une division en ligne qui convient à deux opérations va à la plus proche en date.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Importer l'émission et saisir les actions reçues | OK | Accepté le 30/12/2026 : « Tout OK » |
| 2. Se tromper de nombre, puis se rattraper | OK | Accepté le 30/12/2026 : « Tout OK » |
