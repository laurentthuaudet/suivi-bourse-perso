# Recette métier — Alerter sur les ventes à 0 € et les quantités négatives passées

Deux scénarios, sur votre propre portefeuille. Chacun se termine par un retour à l'état de départ.

Ce fichier est public : il dit « la première ligne » et « la seconde ligne ». Leurs noms et les dates vous sont donnés dans la conversation.

## Préparer

1. **Sauvegarder vos données** : dans un terminal, à la racine du projet :
   ```
   php outils/bdd.php exporter
   ```
2. **Lancer l'application**, puis ouvrir http://127.0.0.1:8000 :
   ```
   php -S 127.0.0.1:8000 -t public
   ```
3. Aucun fichier à importer. N'actualisez pas les cours pendant la recette : les chiffres doivent rester comparables.
4. Notez le « Total investi », la « Valeur actuelle » et le « Gain total » de l'accueil.

## Scénarios

### 1. Une vente à 0,00 € qui n'a plus son achat

La première ligne a une vente et un achat à 0,00 € le même jour : un transfert entre deux de vos comptes.

1. À l'accueil, regardez le message du haut.
   → Il ne parle pas d'une vente à 0,00 € pour cette ligne.
2. Ouvrez la ligne et notez sa quantité, son « Total investi » et son gain.
   → Aucun texte sur une vente à 0,00 € sous le nom de la ligne.
3. Dans les opérations, sur l'**achat** à 0,00 €, cliquez sur « Exclure ».
   → « Opération exclue du calcul. » s'affiche. Sous le nom de la ligne, un texte explique que la vente à 0,00 € de ce jour n'a pas d'achat équivalent et propose quoi faire.
4. Fermez et regardez l'accueil.
   → La ligne est signalée : « vente à 0,00 € du … sans achat équivalent », à la même date. « Plus d'actions vendues que détenues » peut s'ajouter si vous avez revendu ces actions ensuite : c'est normal.
5. Rouvrez la ligne et cliquez sur « Réintégrer » sur le même achat.
   → « Opération réintégrée dans le calcul. » s'affiche et l'explication disparaît.

**Résultat attendu** (RG-246, RG-270, RG-272)
- L'accueil ne signale plus la vente à 0,00 €.
- La quantité, le « Total investi » et le gain de la ligne sont ceux de l'étape 2.

### 2. Une quantité passée sous zéro, puis rachetée

La seconde ligne a été achetée, revendue en partie, puis rachetée. Le premier achat est le seul avant la vente, et les rachats portent au moins sur autant d'actions que les ventes.

1. Ouvrez la ligne et notez sa quantité, son « Total investi » et son gain.
2. Sur le **premier achat**, cliquez sur « Exclure ».
   → « Opération exclue du calcul. » s'affiche et la quantité détenue diminue.
3. Fermez et regardez l'accueil.
   → La ligne est signalée : « plus d'actions vendues que détenues le … », avec la date de la première vente.
4. Rouvrez la ligne et cliquez sur « Réintégrer » sur le même achat.
   → « Opération réintégrée dans le calcul. » s'affiche.

**Résultat attendu** (RG-246, RG-271)
- L'accueil ne signale plus cette ligne pour des actions vendues en trop.
- La quantité, le « Total investi » et le gain de la ligne sont ceux de l'étape 1.
- Les trois chiffres de l'accueil notés au départ sont inchangés.

## Non couvert par ces scénarios

Rien.

## Choix par défaut

Vous pouvez encore les refuser. Aucun n'a été ajouté depuis votre validation.

- Un achat est « équivalent » s'il est sur la même ligne, le même jour et à 0,00 € ; les quantités sont comparées en total sur la journée.
- Un transfert entrant à 0,00 € vaut un achat à 0,00 €.
- Un écart de moins de 0,01 action est ignoré.
- Une ligne n'a qu'un signalement de vente à 0,00 €, à la date la plus ancienne.
- Ce signalement s'ajoute aux autres : il n'en cache aucun et aucun ne le cache.
- La quantité passée est contrôlée en fin de journée ; la date est celle du premier jour négatif.
- La quantité négative passée n'est pas signalée si la ligne a déjà un événement de titres, une division ou un nombre d'actions à régler, ou s'il lui manque encore des actions aujourd'hui.
- La vente à 0,00 € est citée avant les actions vendues en trop, dont elle peut être la cause.
- L'explication est dans le panneau de la ligne seulement ; rien n'est ajouté au tableau des lignes.

## Résultats

| Scénario | OK / KO | Commentaire du donneur d'ordre |
|----------|---------|--------------------------------|
| 1. Une vente à 0,00 € qui n'a plus son achat | OK | Accepté le 30/12/2026 : « Tout OK » |
| 2. Une quantité passée sous zéro, puis rachetée | OK | Accepté le 30/12/2026 : « Tout OK » |
