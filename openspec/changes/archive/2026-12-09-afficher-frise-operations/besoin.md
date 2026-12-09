# Besoin

Exprimé par le donneur d'ordre le 09/12/2026, pendant une exploration :

> une frise des opérations sur la période avec une comparaison avec le benchmark cw8

Contexte : reprise de l'entrée « Accueil, niveau 3 » de `suivi.md` (« frise des opérations sur la page d'une ligne », exploration du 03/12/2026, `rendre-accueil-lisible`).

## Exploration

Trois pistes ont été proposées :
- **A** : frise seule, avec le cours du CW8 en fond ;
- **B** : frise, argent net engagé et valeur quotidienne du même argent placé en CW8 ;
- **C** : vraie courbe de la ligne, qui demande un historique de cours par ligne.

### Tranché par le donneur d'ordre

- **Piste** : « Piste B ».
  - L'option proposée précisait : dans le panneau d'une ligne, une frise des opérations (achats, ventes, dividendes) sur un axe de temps, avec les périodes de détention (RG-87) en fond.
  - Deux tracés s'y ajoutent : l'argent net engagé, en escalier (achats moins ventes et dividendes), et la valeur quotidienne du placement CW8 à flux identiques (RG-101), calculée à partir de l'historique conservé (RG-106).
  - La valeur actuelle de la ligne est placée au bout pour comparaison.
  - Aucune donnée nouvelle n'est stockée. La ligne elle-même n'a pas de courbe, puisque seul son dernier cours est conservé (RG-16).
- **Infobulles** : « Je rajouterai le fait d'avoir des infobulles sur les points oranges et verts avec la description de l'opération par exemple Vento 50 TTE XXX€. »
  - Dans la maquette, les points orange sont les achats ; les points verts sont les ventes et les dividendes.
  - « Vento » s'entend « Vente » : l'exemple vise le type d'opération, la quantité, le symbole et le montant. Le texte exact relève de l'analyste (niveau 3).
- **Emplacement** : « La frise se placera sous les chiffres. » Dans le panneau d'une ligne, juste sous les chiffres clés (RG-83).
- **Opération exclue** : « Si une opération est exclue elle ne s'affiche pas. » Elle reste ignorée comme dans tous les calculs (RG-95).
- **Sans JavaScript** : « Sans javascript la frise ne s'affiche tout simplement pas(peut-être mettre un message d'avertissement à la place. » L'opportunité et le texte du message relèvent de l'analyste.
- **Frise du portefeuille** : « Plus tard, à part (Recommandé) ».
  - L'option précisait : ce changement ne touche que le panneau d'une ligne.
  - La frise de tout le portefeuille (flux de toutes les lignes, placement CW8 de RG-105) est notée dans `suivi.md`. Elle sera reprise avec ce qu'on aura appris : lisibilité avec des centaines d'opérations, emplacement sur la liste des lignes.

### Proposé, non tranché

- Maquette montrée pendant l'exploration (le dessin ne survit pas à la conversation), de haut en bas :
  - une section « Frise des opérations » dans le panneau ;
  - un axe horizontal des années, avec les périodes de détention en bandes grises ;
  - l'argent net engagé en escalier pointillé ;
  - le même argent en CW8 en courbe pleine ;
  - un point « Valeur actuelle » au bout de la période en cours ;
  - sous l'axe, un point par opération : orange pour un achat, vert pour une vente ou un dividende, plus petit pour un dividende ;
  - une légende sous le graphique.
- Moyen technique évoqué : Chart.js, déjà intégré (RG-115).
- Points laissés à l'analyste (niveau 2) :
  - représentation d'une division d'actions, qui n'est pas un flux (RG-90), et d'une division sans ratio (RG-89) ;
  - ligne dont un flux retenu est antérieur au premier cours du CW8 conservé (RG-104) ;
  - ligne sans flux retenu (RG-100) ;
  - échelles et formats du graphique ;
  - ligne soldée, sans valeur actuelle ;
  - affichage sur écran étroit (RG-67) et thème clair ou sombre (RG-68).

### Écarté ou remis à plus tard

- **Piste C**, vraie courbe de la ligne : il faudrait stocker un historique quotidien des cours de chaque ligne et solliciter davantage Yahoo, à rebours de `charger-cw8-jours-manquants`. À rouvrir si la courbe de la ligne manque à l'usage.
- **Frise de tout le portefeuille** : remise à un changement séparé (voir plus haut).
