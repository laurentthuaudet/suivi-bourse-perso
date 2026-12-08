## 1. Schéma de données (D1, D2) — RG-153

- [x] 1.1 Entité `App\Entity\ObjectifCours` (`ManyToOne` unidirectionnel vers `Ligne`, `JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')`, `bas`/`central`/`haut` `NUMERIC(11,4)` nullables, `non_applicable` booléen) et `ObjectifCoursRepository` (RG-144, RG-147, RG-153)
- [x] 1.2 Migration générée par `make:migration`, relue : `CREATE TABLE objectif_cours` + index unique `ligne_id` + FK `ON DELETE CASCADE NOT DEFERRABLE` ; `down()` : suppression de la FK puis `DROP TABLE` (RG-153)
- [x] 1.3 Appliquer la migration aux trois bases (`app`, `--env=test`, `--env=test` avec `TEST_TOKEN=_navigateur`), tester `migrate prev` puis re-`migrate` sur `app_test` seulement (`app` contient les vraies données) ; aucune base supprimée ni recréée

## 2. Une seule définition de « détenue » (D3) — RG-153, RG-10

- [x] 2.1 `QuantiteDetenue::estDetenue()` et sa fonction statique sur une quantité ; `CalculPerformance::ligne`, `PerformanceLigne::estDetenue()` et `PeriodesDetention` s'y appuient (la comparaison à zéro n'existe plus qu'à un endroit) (RG-10, RG-153)
- [x] 2.2 `OperationRepository::desLignes(list<int>)` (même ordre que `toutesTriees()`, `HINT_REFRESH`) et `Portefeuille::detenues(list<int>): array<int, bool>` passant par `OperationsLigne::depuis()` puis `QuantiteDetenue::calculer()` (RG-153, RG-95, RG-09)

## 3. Suppression des objectifs et point d'entrée unique (D4, D5) — RG-153

- [x] 3.1 `NettoyageObjectifs::apresEcriture()` : `flush()`, ids des lignes ayant des objectifs, `Portefeuille::detenues()`, `DELETE` DQL des rangées des lignes non détenues, sans entité chargée (RG-153)
- [x] 3.2 `EcritureOperations::executer($ecriture, $preparation)` : verrou (constante `VERROU` déplacée depuis `ImportOperations`), préparation hors transaction, écriture + nettoyage dans une même transaction (RG-153)
- [x] 3.3 Brancher l'import, la suppression d'import, l'exclusion / réintégration et le ratio de division sur `EcritureOperations` sans changer leurs messages ni leurs résultats ; docblocks « à n'appeler que dans `EcritureOperations::executer()` » sur les cinq méthodes d'écriture (RG-153)
- [x] 3.4 Test de garde (unitaire) : tout fichier de `src/` qui appelle une des cinq méthodes d'écriture figure dans une liste blanche de classes passant par `EcritureOperations` (RG-153)

## 4. Calculs purs (D6, D7) — RG-143 à RG-151

- [x] 4.1 `SaisieObjectif` : lecture unique d'une saisie (espaces, virgule ou point, bornes, 4 décimales hors zéros finaux) et message de RG-144 (RG-144)
- [x] 4.2 `OrdreParValeur` extrait de `RepartitionPortefeuille` (nom puis ISIN, valeur décroissante, sans valeur en fin) et réutilisé par les deux pages (RG-142, RG-117)
- [x] 4.3 `EcartObjectif` (RG-148), `Fourchette` (positions, hors fourchette, texte équivalent) (RG-149), `TableauObjectifs` (lignes, potentiel pondéré RG-150, compte RG-151) ; filtre Twig d'affichage d'un écart signé
- [x] 4.4 Cours d'une ligne dans sa devise de cotation (« 700,00 € », « 180,00 USD », « — ») (RG-143)

## 5. Page « Objectifs de cours » en lecture (D6, D8) — RG-141, RG-142, RG-143, RG-152, RG-154, RG-65

- [x] 5.1 `ObjectifsCoursController` (`GET /objectifs`, `objectifs_cours`), gabarit (titre, date des cours, chiffres clés, tableau, pages vides), `turbo-cache-control: no-cache` (RG-141, RG-152, RG-154)
- [x] 5.2 Menu : lien « Objectifs de cours » entre « Portefeuille actuel » et « Imports », signalé sur sa page (RG-65)
- [x] 5.3 Feuille de style : tableau dans son cadre défilant, champs dans le tableau, ligne estompée, fourchette HTML/CSS (piste, traits, point plein ou évidé, thèmes clair et sombre), menu à 360 px (RG-141, RG-147, RG-149, RG-65)

## 6. Saisie et enregistrement (D7) — RG-144, RG-145, RG-146, RG-147

- [x] 6.1 `ObjectifsType` racine (`objectifs`, jeton, `allow_extra_fields`, champ témoin en dernier) et `ObjectifLigneType` par ligne (`l<id>`) : validation de champ (RG-144) et d'ordre (RG-145) (RG-144, RG-145)
- [x] 6.2 `EnregistrementObjectifs` : créer, mettre à jour ou supprimer la rangée de chaque ligne envoyée dans `EcritureOperations::executer()`, tout ou rien (RG-146, RG-147)
- [x] 6.3 `POST /objectifs` : succès (flash « Objectifs enregistrés. », 303), erreur (422, saisies conservées, message en haut, chiffres sur l'enregistré), page expirée, témoin absent (RG-146)
- [x] 6.4 Contrôleur Stimulus `objectifs` : coche « N/A » = champs `readonly` (jamais `disabled`) (RG-147)

## 7. Tests (une tâche par RG) — D9

- [x] 7.1 RG-141 : colonnes, ISIN seul sans symbole, lignes soldées absentes, ligne masquée du portefeuille actuel présente, titre de l'onglet, soldée par exclusion puis réintégrée (fonctionnel)
- [x] 7.2 RG-142 : ordre par valeur, égalité, sans valeur, stabilité après enregistrement et coche (unitaire `OrdreParValeur` et fonctionnel)
- [x] 7.3 RG-143 : cours EUR / USD / GBP, sans cours, sans devise, division sans ratio, cours ancien, cours 0,00, date sous le titre (fonctionnel et unitaire)
- [x] 7.4 RG-144 : `SaisieObjectif` en `DataProvider` (tous les cas limites) ; fonctionnel : décimal, nul, affichage sans zéro inutile, champ vidé, ligne sans cours, Londres
- [x] 7.5 RG-145 : égalités, bas > haut, central > haut, format et ordre sur la même ligne, ligne « N/A » (unitaire et fonctionnel)
- [x] 7.6 RG-146 : succès, plusieurs erreurs, saisies conservées, tout ou rien, sans modification, page expirée, ligne soldée / redevenue détenue / devenue détenue entre affichage et envoi, double envoi, témoin absent, sans JavaScript (fonctionnel)
- [x] 7.7 RG-147 : coche sur ligne sans objectif, estompée, exclue des chiffres, objectifs conservés après décochage, toutes les lignes cochées (fonctionnel) ; navigateur : champs inactifs aussitôt, objectifs conservés à l'enregistrement
- [x] 7.8 RG-148 : maquette +48,63 %, négatif, nul, arrondi nul, moitié, > 1 000 %, sans central / cours / cours nul, division sans ratio (unitaire `DataProvider` et filtre Twig)
- [x] 7.9 RG-149 : positions de la maquette, central ou cours absent, bas ou haut absent, bas = haut, extrémités, hors fourchette, « N/A », texte équivalent, présence des éléments (unitaire et fonctionnel)
- [x] 7.10 RG-150 : exemple +1,00 %, une ligne, sans valeur actuelle, sans cours, sans central, poids nul, arrondi, couleur (unitaire)
- [x] 7.11 RG-151 : compte, central sans cours, aucune ligne avec un central, « N/A » (unitaire)
- [x] 7.12 RG-152 : chiffres inchangés pendant la saisie et après un refus (fonctionnel)
- [x] 7.13 RG-153 : une tâche fonctionnelle par action (import : vente totale, vente totale puis rachat, vente partielle ; suppression d'import : ligne supprimée, soldée, redevenue détenue ; exclusion et réintégration ; ratio saisi, modifié, effacé ; actualisation des cours, changement de nom sans effet ; masquée, sans valeur, « N/A », sans ouvrir la page) ; `QuantiteDetenue::estDetenue` ; `Portefeuille::detenues` ; test de garde
- [x] 7.14 RG-154 : aucune ligne, lignes toutes soldées (fonctionnel)
- [x] 7.15 RG-65 : menu à quatre liens, lien signalé, scénario « Ouvrir les objectifs de cours » ; navigateur : 360 px sans défilement de la page (menu et page)
- [x] 7.16 RG-41 : champs modifiables directement dans le tableau, sans boîte de dialogue ; saisie du ratio, import, suppression d'import toujours en boîte

## 8. Contrôles

- [x] 8.1 Tests navigateur ciblés (page des objectifs, menu, panneau de ligne, imports) ; jamais la suite complète
- [x] 8.2 `openspec validate saisir-objectifs-cours --strict`
- [x] 8.3 `composer quality` vert
- [x] 8.4 Wording tranché par l'analyste : noms accessibles « Objectif bas : <instrument> » (et central, haut), « Non applicable : <instrument> » gardé ; test `testRG144RG147NomsAccessibles` (RG-144, RG-147, RG-149)
