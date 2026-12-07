# Besoin — retravailler-tableau-performance

Exprimé le 06/12/2026 par le donneur d'ordre, mot pour mot :

> Je voudrais qu'on retravaille le tableau de la table performance. Premier point: le panneau latéral s'ouvre quand on clique sur la ligne. Deuxième point: Pas de bordure de séparation entre l'instrument et le reste de le ligne. Troisième point: Une ligne contient Instrument, le statut(nb de titres le total investi, la valeur actuelle, le gain, le rendement total, la durée de détention cumulé, le rendement annualisé et la comparaison vs CW8. Je te mets un exemple avec des chiffres bidons pour information(l'image ne doit pas être historisé)

## Maquette jointe

Capture d'écran fournie dans la conversation, **non versionnée** à la demande du donneur d'ordre (chiffres fictifs, pour information). Description de sa structure, thème sombre :

- En-têtes de colonnes, de gauche à droite : « Instrument », « Statut ▼ » (indicateur de tri), « Investi », « Valeur actuelle », « +/- value », « Rendement total », « Durée », « Rendement annualisé », « vs CW8 ». Les colonnes de chiffres sont alignées à droite.
- Colonne « Instrument » : nom de l'action en gras, puis en dessous, en plus petit et grisé, l'ISIN et le code de place (« ISIN · SYMBOLE:place »). Aucune bordure verticale entre cette colonne et les suivantes ; seules des séparations horizontales entre les lignes.
- Colonne « Statut » : une pastille. Ligne détenue : pastille bleue « <n> titres » (ex. « 9 000 titres ») ; ligne soldée : pastille grise « Clôturée ».
- « Valeur actuelle » : « — » pour une ligne clôturée.
- « +/- value » : montant coloré, vert si positif, rouge si négatif (signe « - » détaché dans l'exemple).
- « Rendement total » : pourcentage signé, coloré.
- « Durée » : durée de détention cumulée (« 8 mois »), avec en sous-ligne grisée le nombre de périodes quand il y en a plusieurs (« 2 périodes ») ; une seule ligne sinon (« 3 mois »).
- « Rendement annualisé » : pourcentage signé, coloré, en italique.
- « vs CW8 » : écart en points signé et coloré (« +30,3 pts », « -106,0 pts »).

## Réponses du donneur d'ordre

### Round 1 — 06/12/2026

- **Q1 — Total perçu de chaque ligne** : « afficher dans le panneau en sixième position juste après le capital max engagé ».
