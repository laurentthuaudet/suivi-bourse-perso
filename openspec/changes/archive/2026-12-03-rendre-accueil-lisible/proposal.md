# Rendre l'accueil lisible

**Statut : VALIDÉE le 03/12/2026**

## Why

La liste des lignes est un tableau brut : l'essentiel (combien j'ai investi, combien je gagne) n'y est pas visible d'un coup d'œil et le gain en euros n'est affiché nulle part. Le donneur d'ordre veut une application plus agréable et une lecture immédiate (« niveau 2 » de l'exploration).

## What Changes

- Cinq chiffres clés au-dessus du tableau : « Total investi », « Total perçu », « Valeur actuelle », « Gain total », « Performance annualisée ». Ils remplacent la ligne « Total portefeuille », supprimée.
- Une colonne « Gain » : total perçu + valeur actuelle − total investi.
- Gain et performance en vert s'ils sont positifs, en rouge s'ils sont négatifs.
- Colonne « Cours du » supprimée : la date du dernier cours est affichée sous le titre, une ligne dont le cours est plus ancien le signale sous sa valeur actuelle, et le dernier cours d'une ligne est affiché en tête de sa page.
- Code ISIN et statut affichés sous le nom de l'instrument, au lieu de deux colonnes.
- Lignes soldées en bas de la liste.
- Mention « moins d'un an » à la place de l'opacité réduite.
- Habillage de toutes les pages et boîtes de dialogue : typographie et boutons homogènes, menu commun, affichage sur téléphone, thème sombre.

### Hors périmètre

- Tri par colonne et filtre par nom ou code ISIN : changement suivant.
- Répartition de la valeur actuelle et frise des opérations (niveau 3), courbe de valeur dans le temps.
- Gain sur la page d'une ligne : non demandé, le résumé n'y ajoute que le dernier cours.
- Emplacement et contenu des messages de succès, d'avertissement et d'erreur : inchangés.

## Capabilities

### New Capabilities

- `05-presentation` : menu commun, boutons mis en avant, affichage sur écran étroit et thème sombre de toutes les pages (RG-65 à RG-68).

### Modified Capabilities

- `02-performance-lignes` : RG-08, RG-11, RG-15, RG-19, RG-26, RG-27 et RG-28 modifiées (RG-19 et RG-27 renommées) ; RG-59 à RG-64 ajoutées.
- `03-cours-en-ligne` : RG-16 modifiée (son scénario citait la colonne « Cours du »).

## Impact

- Liste des lignes, page d'une ligne, page « Imports », boîtes de dialogue et pages de secours.
- Tous les chiffres existants d'une ligne sont inchangés. Seules la valeur actuelle et la performance du portefeuille peuvent passer à « — », si une ligne soldée a une division sans ratio (RG-15, RG-27).
- Aucune donnée enregistrée modifiée, aucune dépendance externe nouvelle (ni police, ni service en ligne).

## Cas limites

- RG-08 — Aucune ligne : ni chiffres clés, ni date des cours, ni tableau ; message et bouton « Importer » affichés.
- RG-08 — La ligne « Total portefeuille » et la colonne « Cours du » n'apparaissent plus nulle part.
- RG-11 — Ligne détenue sans cours, ou avec une division sans ratio : « — » en « Valeur actuelle ». Ligne soldée : case vide.
- RG-59 — Ligne soldée, toutes divisions renseignées : il ne reste aucune action, la valeur actuelle compte pour 0 ; gain = total perçu − total investi.
- RG-59 — Ligne détenue valorisée, sans vente ni dividende : total perçu de 0 ; gain = valeur actuelle − total investi.
- RG-59 — Ligne détenue sans cours : « — ».
- RG-59 — Ligne détenue ou soldée avec une division sans ratio : « — », même si un cours est connu.
- RG-59 — Performance « — » parce que tous les flux sont de même signe ou que le calcul n'a pas de solution : le gain reste affiché.
- RG-59 — Ventes supérieures aux achats connus (quantité détenue négative) : gain = total perçu − total investi, comme toute ligne soldée ; il est surestimé tant que les achats manquent.
- RG-60 — Une seule ligne au gain « — » : « Gain total » affiche « — ».
- RG-60 — Toutes les lignes soldées : gain total = total perçu − total investi.
- RG-60 — Gain total calculable : toujours égal à total perçu + valeur actuelle − total investi des chiffres clés, au centime près.
- RG-27 — Toutes les lignes soldées, divisions renseignées : « Valeur actuelle » affiche « 0,00 € ».
- RG-27 — Une ligne détenue sans valeur actuelle : « Valeur actuelle » affiche « — » ; « Total investi » et « Total perçu » restent affichés.
- RG-15, RG-27, RG-60 — Ligne soldée avec une division sans ratio : « Valeur actuelle », « Gain total » et « Performance annualisée » affichent « — » jusqu'à la saisie du ratio ; « Total investi » et « Total perçu » restent affichés.
- RG-15 — Performance globale sans solution, ou flux tous de même signe : « — » ; les quatre autres chiffres clés ne sont pas touchés.
- RG-19 — 364 jours entre les deux dates : mention affichée ; 365 jours : pas de mention.
- RG-19 — Performance « — » : pas de mention, dans la liste, les chiffres clés et sur la page d'une ligne.
- RG-19 — Ligne soldée en moins d'un an : mention affichée, même si la vente est ancienne.
- RG-19 — Plus aucune performance n'est affichée en opacité réduite.
- RG-26 — Ligne soldée à 50 % et ligne détenue à -10 % ou à « — » : la ligne détenue d'abord.
- RG-26 — Dans chaque groupe : performance décroissante, « — » en fin de groupe, puis nom ; performances égales une fois arrondies à 2 décimales départagées par nom.
- RG-28 — Ligne détenue sans cours connu : dernier cours « — ». Ligne soldée : dernier cours non affiché, même si un ancien cours est conservé.
- RG-28 — Ligne détenue avec une division sans ratio et un cours connu : dernier cours et date affichés.
- RG-28 — Cours à plus de 2 décimales : mêmes décimales que dans l'historique (RG-14).
- RG-62 — Valeur affichée « 0,00 € » ou « 0,00 % », y compris après arrondi (-0,001 %) : ni signe, ni couleur.
- RG-62 — « — » : sans couleur.
- RG-62 — Performance positive : pas de « + », format inchangé (RG-12).
- RG-63 — Lignes détenues ayant des cours de dates différentes : la plus récente est affichée.
- RG-63 — Cours d'une ligne soldée plus récent que ceux des lignes détenues : ignoré.
- RG-63 — Cours d'une ligne détenue avec une division sans ratio : pris en compte.
- RG-63 — Aucune ligne détenue : aucune date ni message. Lignes détenues toutes sans cours : « Aucun cours connu. Actualisez les cours. »
- RG-64 — Cours de même date que la date affichée, ligne sans cours, ligne soldée : pas de signalement.
- RG-64 — Cours plus ancien et division sans ratio : « — », avec le signalement.
- RG-64 — Cours antérieur au dernier flux (RG-11) : c'est la date du cours qui est comparée et affichée, pas celle de la valeur actuelle.
- RG-65 — Page d'une ligne : « Lignes » signalée comme page en cours ; page de secours : aucune entrée signalée.
- RG-65 — Boîte de dialogue : pas de menu dans la boîte.
- RG-65 — « Performance des lignes » n'apparaît qu'une fois dans le contenu de la liste des lignes : son titre. Le texte du haut de page, « Portefeuille », est le même partout, pages de secours comprises.
- RG-66 — Boîte de suppression : « Annuler » reste sélectionné à l'ouverture (RG-45), et la sélection au clavier est visible.
- RG-67 — Nom d'instrument ou de fichier de 255 caractères sans espace : coupé sur plusieurs lignes, la page ne défile pas horizontalement.
- RG-67 — Boîtes de dialogue à 360 pixels de large : contenu et boutons accessibles.
- RG-68 — Changement de thème de l'appareil, page ouverte : la page suit, sans rechargement.
- RG-68 — Messages de succès, d'avertissement et d'erreur, boîtes de dialogue, champs et boutons : lisibles dans les deux thèmes (4,5 pour 1), hors exceptions ci-dessous.
- RG-68 — Pendant « Traitement en cours. », dans les trois boîtes et les deux thèmes : message, titre, texte, libellés et valeurs des champs gardent 4,5 pour 1 ; l'estompage compte dans la mesure.
- RG-68 — Bouton inactif (« Annuler », bouton de l'action, choix des fichiers) : estompé, sans contraste minimal ; il retrouve 4,5 pour 1 dès qu'il redevient actif (RG-44, RG-48, RG-50).
- RG-68 — Page derrière une boîte de dialogue ouverte : sans contraste minimal, mais toujours visible (RG-41).

## Choix par défaut

- RG-61 — Chiffres clés au-dessus du tableau, dans l'ordre : investi, perçu, valeur actuelle, gain total, performance annualisée.
- RG-08 — Code ISIN et statut sous le nom de l'instrument ; sept colonnes au lieu de neuf.
- RG-11, RG-27 — « — » quand une valeur actuelle manque (case vide aujourd'hui) ; case vide seulement pour une ligne soldée.
- RG-27 — Valeur actuelle du portefeuille à « 0,00 € » quand toutes les lignes sont soldées (case vide aujourd'hui) : l'égalité avec le gain total reste lisible.
- RG-62 — Gain positif précédé de « + » ; couleur décidée sur la valeur affichée, zéro neutre ; le signe « - » double le rouge.
- RG-63 — Date du cours le plus récent des seules lignes détenues.
- RG-64 — Cours ancien signalé par « Cours du <date> » en petit sous la valeur actuelle, sans couleur d'alerte : un simple décalage entre places boursières suffit à le déclencher.
- RG-28 — Dernier cours en euros avec sa date ; rien pour une ligne soldée.
- RG-26 — Pas d'intertitre entre lignes détenues et soldées : le statut de chaque ligne suffit.
- RG-65 — Menu « Lignes » et « Imports » en haut de chaque page ; il remplace les liens « Retour à la liste des lignes ». « Importer » et « Actualiser les cours » restent sur la liste des lignes, à droite du titre.
- RG-66 — Bouton principal mis en avant ; « Confirmer la suppression » en rouge.
- RG-67 — Largeur minimale de 360 pixels ; un tableau trop large défile dans son cadre, le nom de l'instrument restant visible.
- RG-68 — Le thème suit le réglage de l'appareil, sans bouton pour en changer.
- RG-68 — Pendant un traitement, seuls les boutons sont estompés, pas le texte de la boîte : il reste lisible. Le contraste minimal ne vise ni les boutons inactifs, ni la page derrière une boîte ouverte.

## Questions ouvertes

Aucune.

## Décisions

- 03/12/2026 — périmètre « niveau 2 », tri et filtre dans un changement séparé (donneur d'ordre).
- 03/12/2026 — gain = total perçu + valeur actuelle − total investi ; « — » si le cours manque ou qu'une division est à renseigner, sur la ligne comme sur le gain total (donneur d'ordre).
- 03/12/2026 — « Total portefeuille » supprimé, remplacé par des chiffres clés (donneur d'ordre).
- 03/12/2026 — dernière date des cours sous le titre, cours de la ligne sur sa page (donneur d'ordre).
- 03/12/2026 — lignes soldées en bas de la liste ; mention « moins d'un an » (donneur d'ordre).
- 03/12/2026 — forme du signalement d'un cours ancien : RG-64 (analyste, sur délégation du donneur d'ordre).
- 03/12/2026 — division sans ratio, même sur une ligne soldée : « — » pour la valeur actuelle, le gain total et la performance du portefeuille (donneur d'ordre).
- 03/12/2026 — plus de ventes que d'achats connus : gain = total perçu − total investi, comme toute ligne soldée (donneur d'ordre).
- 03/12/2026 — contraste (E1) : exception limitée aux boutons inactifs et à la page derrière une boîte ouverte ; le texte de la boîte reste lisible pendant un traitement (analyste, choix par défaut).
- 03/12/2026 — texte du haut de page : « Portefeuille » (analyste).
