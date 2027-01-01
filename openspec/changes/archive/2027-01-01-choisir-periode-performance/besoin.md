# Besoin

Exprimé par le donneur d'ordre le 01/01/2027 :

> Choisir la période de calcul de la performance, avec une date de début (pas avant la première opération enregistrée) et une date de fin (pas après aujourd'hui). Le choix se fait à l'accueil et s'applique aux chiffres du portefeuille, à la liste et aux chiffres clés des panneaux. Une action déjà détenue compte pour sa valeur à la date de début. Afficher le rendement de la période et la performance annualisée, et comparer au CW8 sur la même période. Masquer les lignes non concernées. Raccourcis : cette année, 1 an, 3 ans, depuis le début (par défaut). Frise, objectifs et répartition inchangé

Première formulation, le même jour :

> Maintenant, une demande un peu ambitieuse, il faudrait pouvoir choisir la période sur laquelle on calcule la performance avec une date de début et une date de fin. on ne doit pas pouvoir choisir une date dé début inférieur à la première opération enregistré et pas une date supérieure à la date du jour.

## Réponses du donneur d'ordre

### Avant le lancement, le 01/01/2027

- Où la période choisie doit-elle s'appliquer ? « Accueil et panneaux (Recommandé) » (l'option précisait : un seul choix de dates à l'accueil ; chiffres du portefeuille, liste des lignes et chiffres clés du panneau d'une ligne suivent la même période).
- Vous déteniez déjà une action avant la date de début : elle valait 1 000 € ce jour-là et vous l'aviez payée 600 €. Aujourd'hui elle vaut 1 200 €. Quel gain afficher sur la période ? « 200 € (Recommandé) » (l'option précisait : on part de la valeur de l'action au début de la période, grâce aux cours quotidiens déjà enregistrés).
- Sur une période courte, un taux annualisé devient trompeur. Quel pourcentage afficher sur une période choisie ? « Les deux (Recommandé) » (l'option précisait : le rendement de la période et la performance annualisée, avec la mention « moins d'un an » déjà en place quand la période est courte).
- Dans la liste, que faire des lignes que vous ne déteniez à aucun moment de la période choisie ? « Les masquer (Recommandé) » (l'option précisait : la liste ne montre que les lignes détenues au moins un jour dans la période, ou qui ont versé un dividende pendant ces dates ; elle reste complète quand aucune période n'est choisie).

### Proposé par le coordinateur, sans réponse explicite

- Jour sans cotation : dernier cours connu avant la date.
- L'application s'ouvre toujours sur « Depuis le début », avec les mêmes chiffres qu'aujourd'hui.
- Ligne sans cours connu à une date utile de la période : « — » pour cette ligne ; l'effet sur les totaux du portefeuille n'est pas tranché.

### Round 1, le 01/01/2027

- Gain du portefeuille quand une valeur est inconnue au début de la période (Alpha de 1 000 à 1 100 €, Beta de 2 000 à 2 100 €, Gamma payée 300 €, 500 € aujourd'hui, sans cours au début) : « Calculer sans Gamma (Recommandé) » (l'option précisait : gain affiché de 200 €, avec un message disant quelles lignes ne sont pas comptées ; chiffres disponibles, mais partiels).
- Rendement de la période pour tout le portefeuille (10 000 € au début, vente de 5 000 € replacée, 11 000 € à la fin) : « 10 % (Recommandé) » (l'option précisait : l'argent replacé n'est pas compté deux fois ; même calcul que la performance annualisée, sans la ramener à un an).
- Colonne « Écart avec le CW8 » sur une période choisie (en un mois, Alpha 3 %, CW8 2 %) : « + 1 point (Recommandé) » (l'option précisait : compare les rendements de la période ; « Depuis le début » reste annualisé).

### Round 2, le 01/01/2027 (contrôle, itération 1)

- Division absente des cours en ligne, dernier cours conservé antérieur à cette division (10 actions à 120 €, divisées par 10 le 15/06, dernier cours du 29/05, période commençant le 30/06 : 12 000 € calculés au lieu de 1 200 €) : « Valeur inconnue (Recommandé) » (l'option précisait : la ligne affiche « — » et n'est pas comptée dans les chiffres du portefeuille, avec le message qui la nomme).
