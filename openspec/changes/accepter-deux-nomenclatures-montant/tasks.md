# Tasks

## 1. Lecture des deux colonnes de montant (RG-06, RG-214)

- [x] 1.1 Lire le montant dans « Quantité (EUR) » ou « Montant comptabilisé (EUR) » (RG-06) ; vérifié par les tests 2.1
- [x] 1.2 Refuser un export contenant les deux colonnes, avec le message du delta (RG-214) ; vérifié par les tests 2.2

## 2. Tests

- [x] 2.1 Tester RG-06 (unitaire et fonctionnel, dont les en-têtes réels du PEA) ; `composer test` vert
- [x] 2.2 Tester RG-214 (unitaire et fonctionnel, dont l'envoi de plusieurs fichiers : RG-52, RG-53) ; `composer test` vert
- [x] 2.3 Tester RG-02, RG-21 et RG-04 avec la nouvelle colonne ; `composer test` vert

## 3. Vérification

- [x] 3.1 `composer quality` et `openspec validate accepter-deux-nomenclatures-montant --strict` verts
