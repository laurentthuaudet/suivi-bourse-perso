## 1. Point final (RG-227, RG-258)

- [x] 1.1 RG-227, RG-258 : tests qui échouent (unitaires de la règle du point, fonctionnels des deux messages)
- [x] 1.2 RG-227, RG-258 : une seule implémentation (`App\Format\PointFinal`), appliquée dans `EffetTitresController` et `ActionsRecuesController`

## 2. Numéro démesuré (RG-273)

- [x] 2.1 RG-273 : test fonctionnel qui échoue, toutes les routes à identifiant, paramètres `effet` et `reception` compris
- [x] 2.2 RG-273 : écouteur `kernel.request` qui remplace un numéro démesuré par 0, identifiant qui n'existe jamais

## 3. Comportements existants (RG-274, RG-79)

- [x] 3.1 RG-274 : test navigateur du contraste, bouton menu fermé compris (`MenuLateralTest`)
- [x] 3.2 RG-79 : test navigateur de la position de la liste (`PositionDeLaListeTest`)

## 4. Vérifications

- [x] 4.1 `composer quality`, tests navigateur ciblés, `openspec validate completer-petites-regles --strict`
