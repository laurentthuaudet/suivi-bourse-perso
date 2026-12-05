## 1. Thème : CSS et anti-flash (RG-68, RG-92)

- [x] 1.1 `assets/styles/app.css` : variables sombres sous `:root[data-theme="sombre"]` et `@media (prefers-color-scheme: dark) { :root:not([data-theme="clair"]) }` ; `color-scheme` suit le thème choisi ; commentaire d'en-tête mis à jour (RG-68)
- [x] 1.2 `templates/base.html.twig` : script inline synchrone dans `<head>` avant la feuille de style, lecture de `localStorage` (`try/catch`), pose de `data-theme` sur `<html>` ; vérifier que les gabarits de secours (RG-37, RG-43, RG-82) passent par `base.html.twig` (RG-92)

## 2. Champ « Thème » (RG-91, RG-92)

- [x] 2.1 `templates/base.html.twig` : `<select id="theme">` + libellé « Thème » dans `.entete`, à droite du menu, trois choix dans l'ordre « Comme l'appareil », « Clair », « Sombre », masqué par défaut (RG-91, RG-92 scripts désactivés)
- [x] 2.2 `assets/controllers/theme_controller.js` : révèle le champ, aligne le choix affiché sur le stockage, applique le choix sans rechargement, écrit/supprime la clé, tolère un stockage refusé sans message, ignore un choix identique (RG-91, RG-92)
- [x] 2.3 Réaligner le thème et le champ à chaque affichage de page Turbo (`turbo:before-render`, onglets multiples, retour arrière) (RG-92)
- [x] 2.4 `assets/styles/app.css` : style du champ (contraste 4,5:1 repos, survol, sélection clavier ; contour lisible ; passage sous le menu à 360 px sans défilement horizontal) (RG-91, RG-67, RG-68)

## 3. Tests fonctionnels (`tests/Functional/`)

- [x] 3.1 RG-91 : le champ « Thème » (libellé, trois choix dans l'ordre, masqué sans script) est présent sur la liste, « Imports », les pages de secours boîte et panneau et une page de message (RG-37), et absent des boîtes de dialogue et du panneau
- [x] 3.2 RG-92 : aucune donnée enregistrée par l'application (aucun cookie ni champ ajouté pour le thème) ; le script anti-flash précède la feuille de style dans le `<head>` de chaque type de page

## 4. Tests navigateur (`tests/Navigateur/`, Panther)

- [x] 4.1 RG-91 : scénario « Thème sombre pendant une recherche » (appareil clair, recherche « sanofi », choix « Sombre » : thème sombre, filtre gardé, même document, adresse inchangée) ; tri, défilement et message d'action (RG-78) conservés ; saisie en cours conservée ; même choix repris sans effet
- [x] 4.2 RG-91 : clavier (Tab atteint le champ, changement au clavier, focus resté sur le champ), nom accessible « Thème » avec la valeur en cours, champ indiquant « Comme l'appareil » sur appareil sombre, champ inutilisable avec une boîte ou le panneau ouvert, écran de 360 px sans défilement horizontal
- [x] 4.3 RG-92 : scénario « Visite suivante » (choix « Clair » sur appareil sombre, nouveau contexte/fermeture, liste directement claire, champ « Clair ») ; première visite = « Comme l'appareil » ; retour à « Comme l'appareil » ; données effacées ; réglage de l'appareil changé entre deux visites
- [x] 4.4 RG-92 : aucun éclair (thème correct dès la première peinture) au passage liste/« Imports »/panneau/page de secours, retour après « Importer » et « Actualiser les cours », et au rechargement ; deux onglets (le second applique le choix à son prochain affichage de page)
- [x] 4.5 RG-92 : stockage refusé (localStorage qui lève une exception) : choix appliqué à la page, « Comme l'appareil » à la page suivante, aucun message ; scripts désactivés (CDP `Emulation.setScriptExecutionDisabled`) : champ non affiché, thème de l'appareil
- [x] 4.6 RG-68 : « Clair » sur appareil sombre et « Sombre » sur appareil clair ; réglage de l'appareil changé page ouverte avec choix « Clair/Sombre » (page inchangée) et avec « Comme l'appareil » (page suit) ; éléments natifs (`color-scheme` calculé) dans le thème choisi ; boîte ouverte après changement de thème, y compris « Traitement en cours. » (RG-49)
- [x] 4.7 RG-68 : rejouer les mesures de contraste existantes (texte, vert, rouge, messages, boîtes, champs, boutons, survol, traitement en cours) avec thème choisi opposé à l'appareil, et mesurer le champ « Thème » (libellé, choix, contour, survol, sélection clavier) dans les deux thèmes

## 5. Finition

- [x] 5.1 `composer quality`, `composer test:navigateur`, `openspec validate ajouter-interrupteur-theme --strict`
