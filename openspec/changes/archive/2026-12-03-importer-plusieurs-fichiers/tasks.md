## 1. Contrôles de l'envoi et formulaire (D5, D6 — RG-22, RG-44, RG-46, RG-55, RG-56, RG-58)

- [x] 1.1 `public/index.php` : première instruction, `ob_clean()` si `ob_get_length() > 0` (D5) — RG-56, RG-55
- [x] 1.2 Formulaire d'import : champ `fichiers`, `FileType` `multiple: true`, sans contrainte ; titre « Importer des exports » et libellé « Exports du courtier (.xlsx) » dans la boîte et la page de secours — RG-46, RG-51
- [x] 1.3 `ImportController` : contrôles dans l'ordre de D6 (8 Mo par `CONTENT_LENGTH` avant `handleRequest()` ; page expirée ; plus de 15 fichiers ; aucun fichier ou formulaire non soumis ; chaque fichier, premier défaut conservé) ; `clearErrors()` du champ avant `isValid()` ; `upload_max_size_message` au texte de RG-56 ; suppression de la branche « envoi sans champ = message de RG-20 » — RG-20, RG-22, RG-44, RG-55, RG-56, RG-58
- [x] 1.4 Erreurs de réception (`PARTIAL`, `NO_TMP_DIR`, `CANT_WRITE`, `EXTENSION`) : message de RG-58 d'après `UploadedFile::getError()`, aucun texte anglais — RG-58
- [x] 1.5 `set_time_limit(0)` dans `ImportController`, juste avant l'import (D4) — RG-52

## 2. Service d'import : lecture, tri, une transaction (D1, D2 — RG-52, RG-53, RG-54, RG-57)

- [x] 2.1 `ImportOperations` reçoit la liste des fichiers (chemin, nom, refus éventuel) ; un fichier seul = liste d'un élément ; un seul verrou `import-operations` — RG-51, RG-52
- [x] 2.2 Phase 1 : lecture de chaque fichier sans refus et montants de transfert (taux compris), `ImportRefuse` attrapé par fichier ; phase 2 : exception unique portant les refus dans l'ordre reçu, sans transaction ouverte — RG-52, RG-53
- [x] 2.3 Messages de refus : un seul fichier = message actuel sans nom ; plusieurs = « « fichier » — message » par fichier refusé, dans l'ordre reçu, puis « Aucun des n fichiers choisis n'a été importé. » une seule fois ; nom échappé par Twig — RG-53
- [x] 2.4 Phase 3 : tri (date la plus récente, date la plus ancienne, nom par `Collator` français `SECONDARY`, empreinte SHA-256 en cas d'égalité, puis nom octet par octet), fichier sans opération en premier — RG-54
- [x] 2.5 Un seul `importeLe` pour tout l'envoi, pris sous le verrou ; `Import` persistés dans l'ordre de traitement — RG-54, RG-30, RG-34
- [x] 2.6 Écriture dans un seul `wrapInTransaction()` ; exception en phase 3 = erreur interne (RG-50), tout annulé — RG-52
- [x] 2.7 Retour du service (nombre de fichiers, totaux) ; message de succès : message actuel pour un fichier, RG-57 pour plusieurs — RG-57

## 3. Écriture par lots (D3 — RG-04, RG-05, RG-36, RG-39, RG-40)

- [x] 3.1 Lignes et imports de tout l'envoi : un seul `parIsin()`, puis fichier par fichier dans l'ordre de D2, `lignesDesOperations()` sur les mêmes objets `Ligne`, un seul `flush()` — RG-05, RG-36, RG-39, RG-40
- [x] 3.2 `OperationRepository` : insertion par lots de 1 000 (`INSERT … SELECT … FROM json_to_recordset(:operations)`, paramètre JSON unique, nombres en chaînes, entité `Operation` construite sans persister pour arrondis et contrôles) — RG-04
- [x] 3.3 `OperationRepository` : ID déjà importés et opérations sur titres déjà importées en projections scalaires (un paramètre JSON), fichiers précédents de l'envoi compris — RG-04, RG-54
- [x] 3.4 Nombres des imports consignés puis dernier `flush()` ; pas de `clear()` ; journal et profilage SQL de Doctrine conservés, `doctrine.yaml` inchangé — RG-04

## 4. Tests unitaires (tests/Unit — chaque test cite sa RG)

- [x] 4.1 RG-54 : tri (`DataProvider` : même date la plus récente, plus longue histoire d'abord, mêmes dates et nom insensible aux majuscules et accents, même nom contenus différents, A.xlsx / a.xlsx, fichier sans opération en premier ; résultat identique pour toute permutation des fichiers reçus)
- [x] 4.2 RG-53 : composition des messages (un fichier : sans nom ; plusieurs : un message par refus dans l'ordre reçu puis message final une fois ; premier défaut seul par fichier ; nom contenant « < », « & » ou une apostrophe tel quel)
- [x] 4.3 RG-57 : message de succès (totaux, 0 importée et 18 ignorées, opération présente dans deux fichiers comptée une fois importée et une fois ignorée)
- [x] 4.4 RG-58, RG-20 : correspondance code d'erreur de réception et message (`INI_SIZE`, `FORM_SIZE`, `PARTIAL`, `NO_TMP_DIR`, `CANT_WRITE`, `EXTENSION`)

## 5. Tests fonctionnels (tests/Functional — chaque test cite sa RG et son scénario)

- [x] 5.1 Adapter l'existant (D7) : `TestFonctionnel::importer()` (`import[fichiers]`), `testRG20EnvoiRefuseParPhp`, tests de RG-46 (titre, libellé), `testRG20EnvoiAuDessusDeLaLimiteDuServeur`, `testRG20PlusDe8Mo` (message de RG-56) ; les autres tests à un fichier restent inchangés — RG-20, RG-46, RG-56
- [x] 5.2 `importerPlusieurs()` : `request('POST', …)` avec liste d'`UploadedFile` — support de test
- [x] 5.3 RG-01, RG-46, RG-51 : import « Opérations » depuis la boîte ; un fichier de chaque export ; les deux exports mélangés ; deux fichiers de même nom = deux imports ; un fichier seul avec mêmes contrôles et messages sans nom ; page de secours avec plusieurs fichiers
- [x] 5.4 RG-22 : aucun fichier choisi ; POST de 8 Mo au plus sans aucun champ, rien importé
- [x] 5.5 RG-52 : refus en premier, au milieu, en dernier (aucune opération, ligne ni import ; noms et symboles inchangés) ; taux indisponible sur un fichier (RG-07) ; erreur interne au dernier `flush()` (`preUpdate` d'un `Import`) puis `resetManager()` et comptage (RG-50) ; concurrence pendant la lecture (doublure de taux) et pendant l'écriture (écouteur), `acquire(false)` échoue
- [x] 5.6 RG-53 : refus de motifs différents (RG-02, RG-03, RG-07, RG-20, RG-21, RG-29, RG-58) ; fichier de plus de 2 Mo et opération invalide dans un autre ; plusieurs défauts dans un fichier ; fichier de plus de 2 Mo, vide ou non .xlsx parmi des valides ; nom avec « < », « & », apostrophe
- [x] 5.7 RG-54 : chaque cas dans les deux ordres d'envoi (même résultat) : même fichier sous deux noms ; ID identique avec montants différents (valeurs du premier traité) ; dividende une fois puis deux fois à l'identique (deux au total) ; fichier sans opération ; mêmes dates la plus récente puis la plus ancienne ; même nom et contenus différents ; scénarios « Opération présente dans deux fichiers » et « Même opération la plus récente » ; nom de ligne à remplacer après suppression (RG-36) présent dans deux fichiers (RG-40) ; page « Imports » : dernier traité en premier (RG-30), plus récent pour RG-34, même `importeLe`, identifiants croissants
- [x] 5.8 RG-04, RG-05, RG-36, RG-39, RG-40 : envoi groupé et imports successifs dans le même ordre donnent mêmes opérations, lignes et nombres
- [x] 5.9 D3 : équivalence colonne par colonne d'une opération insérée par lot et enregistrée par l'ORM (chaque `TypeOperation`, valeurs nulles, colonnes du mapping hors `id` et `ratio_division`) ; lots de 999, 1 000 et 1 001 opérations ; nombre de requêtes (`DebugDataHolder`) indépendant du nombre d'opérations d'un lot — RG-04
- [x] 5.10 RG-55 : 15 fichiers acceptés ; 16, 20, 21 et 25 refusés avec le seul message, même si un fichier est invalide
- [x] 5.11 RG-56 : plus de 8 Mo, un ou plusieurs fichiers, session expirée ou non, boîte et page de secours : seul message ; exactement 8 388 608 octets en tout : pas de refus par RG-56 ; fichiers totalisant 8 388 608 octets : refusés ; plus de 15 fichiers et plus de 8 Mo : seul message de RG-56 ; scénario « Cinq fichiers de 1,9 Mo »
- [x] 5.12 RG-58 : `UPLOAD_ERR_PARTIAL` et `UPLOAD_ERR_CANT_WRITE`, seul (sans nom) et parmi d'autres (avec nom), aucun texte anglais, rien importé
- [x] 5.13 RG-57 : scénario « Deux fichiers jamais importés » ; toutes opérations déjà présentes (« 2 fichiers importés : 0 opération(s) importée(s), 18 déjà présente(s) ignorée(s). ») ; opération dans deux fichiers du même envoi
- [x] 5.14 RG-44 : session expirée avec envoi de 8 Mo au plus, seul message de page expirée quels que soient nombre et état des fichiers ; après un refus, boîte ouverte et fichiers à choisir de nouveau

## 6. Tests navigateur (tests/Navigateur, Panther — D5, D7)

- [x] 6.1 Adapter les titres attendus des tests navigateur existants — RG-46
- [x] 6.2 Plusieurs fichiers par `sendKeys()` (chemins séparés par un saut de ligne, à vérifier avec le pilote) : deux fichiers importés, message de RG-57 — RG-51, RG-57
- [x] 6.3 21 et 25 fichiers ; plus de 8 Mo, un puis plusieurs fichiers, session expirée ou non ; chaque refus dans la boîte et sur la page de secours, page sans « Warning », seul message attendu — RG-55, RG-56, RG-44

## 7. Essai de charge (D7 — NE PAS LANCER avant demande explicite du coordinateur)

- [x] 7.1 Essai unique, dans `app_test_navigateur` uniquement (`app` et `app_test` non touchées, aucune base supprimée ni recréée), nom de la base contrôlé sur la connexion avant d'écrire, jusqu'à 150 000 opérations fictives supprimées ensuite ; serveur d'essai en `APP_ENV=dev`, `DATABASE_URL` de processus au nom complet de la base, `-dvariables_order=EGPCS`, port autre que 8000 ; preuve de la base lue par le serveur (import au nom unique visible sur `/imports`) avant tout envoi, sinon arrêt ; envoi HTTP de 13 fichiers de 10 000 lignes puis second envoi identique ; durée et pic mémoire après enregistrement du profil relevés pour `controle.md` ; seuil 450 Mo, au-delà retour au lead tech — RG-04, RG-52, RG-56
  - Résultats (02/12/2026, essai unique, `app_test_navigateur`, serveur `php -dvariables_order=EGPCS -S 127.0.0.1:8765`, `APP_ENV=dev`, journal et profilage actifs, PHP 8.5.12, PostgreSQL 18) : 13 fichiers de 10 000 lignes (9 999 opérations, 300 ISIN fictifs « ZZ… »), 6 060 665 octets envoyés en un seul POST, 129 987 opérations.
    - Mesures relevées par un `auto_prepend_file` (fonction d'arrêt, donc après l'enregistrement du profil) : 1er envoi 25,6 s, pic 187 Mo (`memory_get_peak_usage()`), 358 Mo de mémoire réservée (`memory_get_peak_usage(true)`) ; 2e envoi identique (tout ignoré, 0 importée et 129 987 ignorées) 20,9 s, pic 179 Mo, 200 Mo réservés. Seuil de 450 Mo respecté.
    - Hors import : la liste des lignes (`GET /`) avec ces 129 987 opérations demande 3,3 s et un pic de 301 Mo.
    - Envois réellement faits : trois POST sur le serveur d'essai, pas deux. Le premier (16:50:43) a été refusé en 422 (« La page a expiré », jeton CSRF sans état refusé faute des en-têtes `Origin` et `Sec-Fetch-Site` d'un navigateur) : rien n'a été écrit, les nombres en base n'ont pas changé. Les deux autres (1er envoi 302, 2e envoi 302) portent les mesures ci-dessus.
    - Fichiers de profil : ceux des trois POST sont absents parce que le développeur les a supprimés lui-même à la fin de l'essai, avec les fichiers générés (recherche par jeton de profil dans `var/cache/dev/profiler`). Ceux des requêtes GET ont été conservés parce que leurs jetons n'avaient pas été relevés. Cette suppression a rendu impossible de recouper après coup la mémoire des deux envois ; les lignes d'index du profileur, elles, sont restées. Les mesures viennent de la fonction d'arrêt du serveur d'essai, relevées avant cette suppression.
    - `dev.log` : environ 85 Mo écrits pour les deux envois, conservés.
    - Avant et après suppression ciblée : 1 import, 1 ligne, 2 opérations ; 26 imports, 300 lignes et 129 987 opérations supprimés.

## 8. Gates

- [x] 8.1 `composer.bat quality` vert (lint, cs, phpstan niveau max, phpunit sans dépréciation)
- [x] 8.2 `composer.bat test:navigateur` vert (le changement touche la boîte de dialogue d'import)
- [x] 8.3 `openspec validate importer-plusieurs-fichiers --strict` et `openspec validate --all --strict` verts
- [x] 8.4 Relecture : chaque scénario des deltas et chacun des cas limites de la proposition couvert par un test citant sa RG ; aucun `dump()`, TODO ou code mort
