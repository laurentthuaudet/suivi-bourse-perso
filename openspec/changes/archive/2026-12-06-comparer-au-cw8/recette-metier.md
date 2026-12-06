# Recette métier — Comparer au CW8 à flux identiques

## À lire avant de commencer

L'application compare maintenant chaque ligne à un placement fictif dans le CW8 (Amundi MSCI World) : chaque achat de la ligne achète des parts de CW8 pour le même montant, le même jour ; chaque vente et chaque dividende en revend pour le même montant. Ce qui reste est valorisé à la date de la valeur actuelle de la ligne (ou de sa dernière opération si elle est soldée).

- Dans le **panneau d'une ligne**, une nouvelle tuile « CW8 à flux identiques », en 2e position, donne la performance annualisée de ce placement et, en dessous, « Écart : <n> pts » : la performance de la ligne moins celle du CW8.
- Dans la **liste des lignes**, un sixième chiffre clé « CW8 à flux identiques » fait la même comparaison pour tout le portefeuille.
- **« Actualiser les cours »** récupère aussi l'historique des cours du CW8 sur Yahoo Finance (Internet nécessaire).

La recette se fait avec vos données réelles. Les scénarios 5 et 6 excluent des opérations : **à la fin de ces scénarios, réintégrez ce que vous avez exclu** (le scénario le rappelle). Notez vos chiffres clés au début pour comparer à la fin.

Les textes entre « » doivent apparaître mot pour mot ; `<n>` ou `<date>` désignent un nombre ou une date.

## Préparer

1. À la racine du projet, dans un terminal :

   ```bash
   php bin/console doctrine:migrations:migrate -n
   php -S 127.0.0.1:8000 -t public
   ```

   La première commande ne fait rien si la mise à jour est déjà appliquée ; sinon elle crée l'emplacement où sont conservés les cours du CW8, vide au départ. Aucun de vos chiffres existants ne change. Laissez le terminal ouvert.
2. Ouvrez http://127.0.0.1:8000/ dans Chrome, puis rechargez avec `Ctrl+F5`.
3. Vérifiez que vos lignes et les cinq premiers chiffres clés sont **identiques** à ceux d'avant la mise à jour.

Aucun fichier à importer : vos opérations déjà importées suffisent.

## Scénarios

### 1. Avant la première actualisation

À faire **avant** tout clic sur « Actualiser les cours » depuis la mise à jour (sinon passez au scénario 2 et notez-le en commentaire).

1. Regardez le sixième chiffre clé de la liste.
2. Ouvrez le panneau d'une ligne détenue dont la « Performance annualisée » est affichée.

**Attendu**
- Le chiffre clé s'appelle « CW8 à flux identiques », en dernière position après « Performance annualisée » ; il affiche « — » et, en dessous, « Cours du CW8 inconnu au <date> », date de votre plus ancienne opération (RG-61, RG-108).
- Dans le panneau, la tuile « CW8 à flux identiques » est la 2e, juste après « Performance annualisée » ; elle affiche « — » et « Cours du CW8 inconnu au <date> », date de la plus ancienne opération de cette ligne ; pas d'écart (RG-83, RG-104).

### 2. Actualiser les cours

1. Fermez le panneau et cliquez sur « Actualiser les cours » (Internet).

**Attendu**
- Le message habituel « Cours actualisés : <n> sur <total>. » s'affiche ; il compte toujours vos seules lignes détenues ; aucun avertissement sur le CW8 (RG-16, RG-106).
- Le chiffre clé « CW8 à flux identiques » affiche maintenant un pourcentage à 2 décimales et, en dessous, « Écart : <n> pts » (RG-105).
- Si l'une de vos opérations est antérieure au 16/06/2009 (début de l'historique du CW8), le chiffre clé reste « — » avec « Cours du CW8 inconnu au <date de cette opération> » (RG-108) : notez-le.

### 3. Une ligne détenue dans le panneau

1. Ouvrez le panneau d'une ligne détenue qui fait **mieux** que le marché (performance annualisée élevée).
2. Puis celui d'une ligne détenue qui fait **moins bien** (performance faible ou négative).

**Attendu**
- Six tuiles dans l'ordre : « Performance annualisée », « CW8 à flux identiques », « Rendement total », « Gain », « Capital max engagé », « Dernier cours » (RG-83).
- La tuile CW8 affiche un pourcentage à 2 décimales, vert s'il est positif, rouge s'il est négatif, sans couleur ni signe s'il vaut « 0,00 % » (RG-102, RG-62).
- En dessous : « Écart : <n> pts », avec 1 décimale. L'écart vaut à peu près la performance annualisée de la ligne moins celle du CW8 (par exemple 86,13 % et 16,74 % donnent « Écart : +69,4 pts ») (RG-103).
- Ligne qui fait mieux : écart précédé de « + », en vert. Ligne qui fait moins bien : écart précédé de « - », en rouge. Un écart de « 0,0 pts » n'a ni signe ni couleur (RG-103).
- Pas de mention « moins d'un an » sous la tuile CW8, même pour une ligne récente (RG-102).

### 4. Une ligne soldée

1. Ouvrez le panneau d'une ligne soldée, si possible vendue avec un fort gain.

**Attendu**
- Cinq tuiles, sans « Dernier cours », la tuile CW8 toujours en 2e position (RG-83).
- La tuile CW8 affiche un pourcentage et son écart : le placement CW8 est arrêté au jour de la dernière opération de la ligne (RG-102). Une vente plus forte que ce que valait le placement CW8 est permise : le calcul se fait quand même (RG-101).

### 5. Exclure puis réintégrer un achat

1. Notez la tuile CW8 d'une ligne détenue qui a au moins deux achats, et le chiffre clé « CW8 à flux identiques » de la liste.
2. Dans son panneau, cliquez sur « Exclure » pour l'achat le plus ancien.
3. Cliquez sur « Réintégrer » pour ce même achat.

**Attendu**
- Étape 2 : la tuile CW8 de la ligne et son écart changent ; le chiffre clé « CW8 à flux identiques » de la liste aussi (RG-95).
- Étape 3 : la tuile et le chiffre clé reviennent **exactement** aux valeurs notées (RG-95).

### 6. Quand la comparaison affiche « — »

1. Choisissez une ligne soldée par une vente totale. Dans son panneau, excluez la vente : la ligne redevient détenue. Si elle affiche alors une valeur actuelle (un ancien cours était connu), réintégrez la vente et essayez une autre ligne soldée : il en faut une dont la valeur actuelle devient « — ».
2. Regardez la tuile CW8 de la ligne, puis le chiffre clé de la liste.
3. Réintégrez la vente.
4. Choisissez une autre ligne soldée et excluez **toutes** ses opérations. Regardez sa tuile CW8 et le chiffre clé de la liste.
5. Réintégrez toutes ses opérations.

**Attendu**
- Étape 2 : la « Performance annualisée » de la ligne est « — », donc sa tuile CW8 aussi, **sans écart ni autre texte** (RG-104). Dans la liste, « Performance annualisée » et « CW8 à flux identiques » sont « — », sans écart (RG-108).
- Étape 3 : tout revient comme avant.
- Étape 4 : la tuile CW8 de cette ligne est « — », sans écart ni autre texte (RG-104) ; le chiffre clé de la liste reste **calculé**, avec son écart : il ignore simplement cette ligne (RG-108, RG-95).
- Étape 5 : tout revient comme avant.

### 7. Le chiffre clé du portefeuille

1. Fermez le panneau et regardez la rangée des chiffres clés.

**Attendu**
- Six chiffres clés dans l'ordre : « Total investi », « Total perçu », « Valeur actuelle », « Gain total », « Performance annualisée », « CW8 à flux identiques » (RG-61).
- Le dernier affiche un pourcentage et « Écart : <n> pts » : à peu près « Performance annualisée » moins ce pourcentage ; « + » et vert si votre portefeuille fait mieux, « - » et rouge sinon (par exemple 6,00 % contre 8,00 % donne « Écart : -2,0 pts » en rouge) (RG-105, RG-103).
- Il porte sur toutes vos lignes, détenues et soldées, comme un seul placement CW8 qui aurait reçu tout votre argent aux mêmes dates (RG-105).
- Le tableau des lignes n'a pas de colonne CW8 (hors périmètre).

### 8. La recherche ne change pas le chiffre clé

1. Notez le chiffre clé « CW8 à flux identiques » et son écart.
2. Tapez le nom d'une seule de vos lignes dans « Rechercher une ligne », puis effacez la recherche.

**Attendu**
- Pendant la recherche, le chiffre clé et son écart sont exactement les mêmes : ils portent toujours sur tout le portefeuille (RG-76).

### 9. Actualisation sans Internet

1. Coupez votre connexion Internet (Wi-Fi désactivé).
2. Cliquez sur « Actualiser les cours ».
3. Rétablissez la connexion et cliquez de nouveau sur « Actualiser les cours ».

**Attendu**
- Étape 2 : « Cours actualisés : 0 sur <total>. », puis les avertissements habituels pour chaque ligne, puis en dernier « Cours indisponible pour le CW8 : dernier cours connu du <date> conservé. » (RG-107, RG-17).
- Les tuiles et le chiffre clé CW8 restent calculés, avec les cours déjà conservés (RG-107).
- Étape 3 : plus aucun avertissement sur le CW8.

### 10. Lisibilité en thème clair et sombre (recette manuelle)

1. Dans le champ « Thème », choisissez « Clair », ouvrez le panneau d'une ligne qui fait mieux que le CW8 puis d'une qui fait moins bien ; regardez aussi le chiffre clé de la liste.
2. Recommencez avec « Sombre ».

**Attendu**
- Dans les deux thèmes, la tuile CW8 et le chiffre clé se lisent sans effort : le texte « Écart : … pts » est plus petit que le pourcentage, vert ou rouge nettement visible, « Cours du CW8 inconnu au <date> » en gris lisible (RG-103, RG-62).
- La grille des tuiles du panneau reste alignée avec six tuiles (cinq pour une ligne soldée), sans débordement ; la rangée des six chiffres clés de la liste aussi, y compris en réduisant la largeur de la fenêtre (RG-83, RG-61).

## Choix par défaut

Pris par l'analyste ; vous pouvez encore les refuser.

- RG-101 — Cours de clôture du CW8 du jour de l'opération ; jour non coté : dernière clôture avant.
- RG-101 — Mêmes montants que vos opérations, frais du courtier compris ; aucun frais ajouté côté CW8.
- RG-102 — Placement CW8 valorisé à la date de la valeur actuelle de la ligne, ou de sa dernière opération si elle est soldée.
- RG-102 — Pourcentage à 2 décimales, mêmes couleurs que les autres chiffres ; pas de mention « moins d'un an ».
- RG-103 — Écart = performance de la ligne moins performance CW8, en points, 1 décimale, toujours signé, vert si la ligne fait mieux, rouge sinon.
- RG-104 — « — » dès que la performance de la ligne est « — » : pas de comparaison sans chiffre à comparer.
- RG-104 — Texte explicatif sous « — » seulement quand il manque un cours du CW8 (une actualisation peut y remédier).
- RG-83 — Tuile placée en 2e position, juste après « Performance annualisée », comme sur la maquette.
- RG-61 — Chiffre clé ajouté en 6e et dernière position.
- RG-105 — Un seul placement CW8 pour tout le portefeuille, valorisé à la date de la valeur actuelle la plus récente.
- RG-106 — Historique du CW8 récupéré à chaque « Actualiser les cours », depuis le dernier jour coté avant votre plus ancienne opération, opérations exclues comprises.
- RG-106 — Le message « Cours actualisés : <n> sur <total>. » ne compte toujours que les lignes détenues.
- RG-107 — Avertissement CW8 sur le modèle de celui des lignes.
- RG-108 — Le chiffre clé du portefeuille n'affiche « — » que pour une donnée manquante ou un calcul impossible ; une ligne entièrement exclue ou sans performance propre ne l'empêche pas.
- RG-108 — Le chiffre clé du portefeuille affiche aussi « Cours du CW8 inconnu au <date> » quand il manque un cours.

Aucun choix n'a été ajouté depuis la validation de la proposition.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Avant la première actualisation | OK | |
| 2. Actualiser les cours | OK | |
| 3. Une ligne détenue dans le panneau | OK | |
| 4. Une ligne soldée | OK | |
| 5. Exclure puis réintégrer un achat | OK | |
| 6. Quand la comparaison affiche « — » | OK | |
| 7. Le chiffre clé du portefeuille | OK | |
| 8. La recherche ne change pas le chiffre clé | OK | |
| 9. Actualisation sans Internet | OK | |
| 10. Lisibilité en thème clair et sombre | OK | |
| Choix par défaut | OK | |

Recette acceptée le 06/12/2026 par le donneur d'ordre : « Tout est OK ».
