## 1. Schéma de données (D1, D3 — RG-93)

- [x] 1.1 Ajouter à `Operation` la propriété `bool $exclueDuCalcul = false` (`public private(set)`, `#[ORM\Column(options: ['default' => false])]`), sans méthode publique d'écriture (RG-93)
- [x] 1.2 Générer la migration (`make:migration`), la relire : `up` = `ADD exclue_du_calcul BOOLEAN DEFAULT false NOT NULL`, `down` = `DROP exclue_du_calcul` ; vérifier que `OperationRepository::inserer()` reste inchangé et produit des opérations incluses (RG-93)
- [x] 1.3 Appliquer la migration en `dev`, en `test` puis en `test` avec `TEST_TOKEN=_navigateur` (sans supprimer ni recréer de base) (RG-93)

## 2. Calcul : point unique de filtrage (D2 — RG-95, RG-97)

- [x] 2.1 Créer `App\Performance\OperationsLigne` (`final readonly` : `toutes`, `retenues`, `nombreExclues`, fabrique `depuis(list<Operation>)`, seul lecteur de `exclueDuCalcul` dans le code de calcul) (RG-95, RG-97)
- [x] 2.2 Faire recevoir un `OperationsLigne` à `CalculPerformance::ligne`, calculer sur `retenues` et exposer `nombreExclues` dans `PerformanceLigne` (RG-95, RG-97)
- [x] 2.3 Adapter `Portefeuille::lignes()` (un `OperationsLigne` par ligne, y compris vide) et `Portefeuille::panneau()` (`retenues` pour périodes et flux retenus, `toutes` pour les opérations importées) ; préciser les `@param` de `QuantiteDetenue`, `PeriodesDetention`, `FluxRetenu` (RG-95, RG-90, RG-14)
- [x] 2.4 Passer l'opération à `ElementHistorique` pour tous les types (identifiant et état d'exclusion) (RG-14, RG-96)
- [x] 2.5 Vérifier que `ActualisationCours`, le tri par défaut, le tri par colonne et les chiffres clés du portefeuille suivent les exclusions sans modification (RG-95)

## 3. Dépôts : écriture, déduplication, suppression d'import (D4, D5 — RG-93, RG-94, RG-98, RG-99)

- [x] 3.1 `OperationRepository::definirExclusion(Operation, bool): bool` : `UPDATE` DQL unique (`WHERE id AND ligne`), `false` si aucune ligne touchée (RG-93, RG-94, RG-98)
- [x] 3.2 `OperationRepository::nombreExcluesDeLImport(Import): int` (RG-99)
- [x] 3.3 Compléter les docblocks de `idsCourtierExistants()` et `operationsSurTitres()` : aucun filtre sur l'exclusion ; ne rien changer à `SuppressionImport`, `nombreSansAutreOperation()`, `supprimerSansOperation()` (RG-95, RG-93)

## 4. Contrôleur et formulaires (D4 — RG-93, RG-94, RG-98, RG-37)

- [x] 4.1 Type de formulaire dédié (nom constant, un seul jeton CSRF pour tous les boutons, `csrf_message` = `PageExpiree::MESSAGE`) (RG-93, RG-94)
- [x] 4.2 Routes `POST` `ligne_operation_exclure` et `ligne_operation_reintegrer` (`/ligne/{id}/operation/{operation}/exclusion` et `…/reintegration`), état cible, ordre des contrôles : ligne absente (RG-37), opération absente (RG-98), opération d'une autre ligne (404), jeton invalide (page expirée), puis écriture et redirection vers `ligne_panneau` avec tri et recherche (RG-93, RG-94, RG-98, RG-37)
- [x] 4.3 Messages « Opération exclue du calcul. » et « Opération réintégrée dans le calcul. » dans le panneau, sans message dans la liste ; « Cette opération n'existe plus. Rien n'a été modifié. » (RG-93, RG-94, RG-98)
- [x] 4.4 Transmettre l'identifiant de l'opération à la page rendue pour le focus (RG-93, RG-94)
- [x] 4.5 `ImportsController::confirmation` : nombre d'exclues transmis au gabarit (RG-99)

## 5. Gabarits et interface (D6 — RG-14, RG-96, RG-97, RG-99, RG-100, RG-93, RG-94)

- [x] 5.1 Panneau : colonne « Calcul » en dernière position (boutons « Exclure » / « Réintégrer » avec nom accessible « Exclure : Achat du 05/01/2021 », mention « Exclue du calcul », montant sans couleur, sans opacité réduite, boutons de ratio conservés) (RG-14, RG-96, RG-93, RG-94)
- [x] 5.2 Panneau : texte « Aucun flux retenu pour le calcul. » à la place du tableau vide, y compris ligne n'ayant que des divisions (RG-100, RG-90)
- [x] 5.3 Liste des lignes : mention « · 1 opération exclue » / « · <n> opérations exclues » après l'ISIN et le statut, hors recherche (RG-97)
- [x] 5.4 Boîte « Supprimer un import » : avertissement RG-99 affiché avant celui de RG-34 (RG-99, RG-45)
- [x] 5.5 Page de secours : mêmes boutons, formulaire classique, rechargement avec le message (RG-93, RG-82)
- [x] 5.6 JavaScript : focus à l'ouverture sur le bouton de la même opération (au lieu de « Fermer »), message annoncé aux lecteurs d'écran, messages « L'application ne répond pas… » et « L'application a rencontré une erreur… » sur les événements de soumission Turbo (RG-93, RG-94)

## 6. Tests unitaires (`tests/Unit/`)

- [x] 6.1 `OperationsLigne::depuis` : ordre conservé, compte, liste vide (RG-95, RG-97)
- [x] 6.2 RG-95 — `CalculPerformance::ligne` avec exclusions, `#[DataProvider]` couvrant : achat, transfert entrant, vente (ligne soldée redevenue détenue, avec et sans cours connu, avec ancien cours), dividende, division avec et sans ratio, ratio saisi sur division exclue, achat exclu et vente conservée (quantité négative), ligne devenue soldée, date de la valeur actuelle, mention « moins d'un an », périodes de détention, toutes opérations exclues (quantité 0, totaux 0,00, gain 0,00, performance et rendement « — », capital max 0,00, aucune période, flux vides), portefeuille entièrement exclu (chiffres clés, performance « — »), et exclure puis réintégrer redonne les mêmes `PerformanceLigne` et `PanneauLigne` (RG-95, RG-90, RG-94)
- [x] 6.3 RG-97 — `nombreExclues` de `PerformanceLigne` (divisions et dividendes compris) (RG-97)

## 7. Tests fonctionnels (`tests/Functional/`)

- [x] 7.1 RG-93 — Exclusion : un test par type (achat, vente, transfert entrant, dividende, division avec et sans ratio), scénario « Exclure un dividende » (CA), absence de confirmation, message et panneau ouvert à jour, liste conservant tri et recherche, double exclusion idempotente, page expirée (rien modifié), page de secours, nom accessible, réimport du même fichier (reste exclue), suppression puis réimport (revient incluse), suppression d'un autre import (exclusions conservées) (RG-93, RG-04, RG-82, RG-32)
- [x] 7.2 RG-94 — Réintégration : scénario « Réintégrer un dividende », double réintégration idempotente, page expirée, exclure puis réintégrer redonne les chiffres de la ligne et du portefeuille (RG-94)
- [x] 7.3 RG-95 — Effet global via l'interface : scénarios « Achat exclu » (ligne et chiffre clé « Total investi ») et « Division sans ratio exclue », ligne redevenue détenue sans cours (chiffres clés « — », prise en compte par l'actualisation des cours), ligne devenue soldée (plus actualisée), toutes les opérations exclues (ligne conservée, message « Aucune ligne… » absent), tri par défaut recalculé, chiffres clés du panneau identiques à la liste, nom et symbole inchangés, import créant des opérations incluses (RG-95, RG-16, RG-26, RG-83)
- [x] 7.4 RG-96 — Affichage : scénario « Achat exclu affiché » (place, cases, montant sans couleur, mention, bouton « Réintégrer », absent des flux retenus), boutons de ratio d'une division exclue, colonne « Calcul » en dernière position (RG-96, RG-14, RG-90)
- [x] 7.5 RG-97 — Mention dans la liste : scénario « Une opération exclue », pluriel, aucune mention sans exclusion, divisions et dividendes comptés, mention hors recherche (RG-97, RG-73)
- [x] 7.6 RG-98 — Opération supprimée avec son import (ligne conservée) pour l'exclusion et la réintégration, opération d'une autre ligne (404, rien modifié) ; RG-37 — ligne supprimée (liste, sans panneau, message) (RG-98, RG-37)
- [x] 7.7 RG-100 — Scénario « Toutes les opérations exclues » et ligne n'ayant que des divisions : « Aucun flux retenu pour le calcul. » à la place du tableau (RG-100, RG-90)
- [x] 7.8 RG-99 — Confirmation de suppression : scénario « Import avec deux opérations exclues », aucun avertissement sans exclusion, compte limité à l'import, ordre avant l'avertissement RG-34, présence dans la boîte « Supprimer un import » (RG-99, RG-45, RG-34)

## 8. Tests navigateur (`tests/Navigateur/`)

- [x] 8.1 RG-93, RG-94 — Exclusion et réintégration depuis le panneau : panneau ouvert, message en haut, focus sur « Réintégrer » puis « Exclure » de la même opération, liste à jour sans message à la fermeture avec tri et position conservés, messages « L'application ne répond pas… » et « L'application a rencontré une erreur… » (via `ServeurPannes`)

## 9. Finalisation

- [x] 9.1 `composer quality` vert (sortie vue)
- [x] 9.2 `composer test:navigateur` vert
- [x] 9.3 `openspec validate exclure-operations-calcul --strict` vert
