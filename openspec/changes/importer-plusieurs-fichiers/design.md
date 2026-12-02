# Design

## Context

Voir `proposal.md` et le delta. Avis demandé sur l'atomicité, la charge (15 fichiers de 10 000 lignes) et les avertissements de PHP. **Faisable avec les limites prévues (RG-20, RG-55, RG-56), journal et profilage SQL conservés, à condition d'enregistrer les opérations par lots (D3) et de lever la limite de durée (D4).**

Contraintes de l'existant :

- `ImportOperations::importer()` ouvre son verrou et sa transaction pour un seul fichier : l'appeler en boucle ne respecte pas RG-52.
- Le serveur du donneur d'ordre (`php -S`) est en `APP_ENV=dev` d'après les fichiers `.env*`. Réglages du php.ini : `memory_limit=512M`, `max_execution_time=30`, `post_max_size=8M`, `upload_max_filesize=2M`, `max_file_uploads=20`, `output_buffering=4096`, `display_startup_errors=On`.
- **Le journal et le profilage SQL de Doctrine restent actifs, et `config/packages/doctrine.yaml` n'est pas modifié** (donneur d'ordre, round 2). Ils gardent en mémoire chaque requête, ses paramètres et sa trace d'appel : en mode dev, la mémoire dépend d'abord du **nombre de requêtes**.
- `importe_le` est enregistré à la seconde ; RG-30, RG-34 et l'ordre des opérations (RG-09, RG-14) départagent déjà par l'identifiant de l'import.

### Mesures du 02/12/2026

Banc hors dépôt, PHP 8.5.12 en ligne de commande, 512 Mo. **Simulé** : vrai noyau du projet en mode dev, journal dans un fichier, collecte et enregistrement du profil compris, mais **pilote DBAL factice, sans base** (SELECT vides, INSERT sans effet). Le code d'import de plusieurs fichiers est un prototype ; « code actuel » est le vrai `ImportController`. Fichiers fictifs de 10 000 lignes (9 999 opérations), environ 600 Ko, 300 codes ISIN sauf mention.

| Option | Fichiers | Requêtes | Durée sans base | Pic mémoire |
|---|---|---|---|---|
| **Code actuel** | 1 | 10 302 | 4,1 s | 302 à 316 Mo |
| Code actuel, 9 999 codes ISIN distincts | 1 | 20 001 | 6,6 s | 502 Mo, au bord de l'échec |
| A. Une requête par opération (ORM), `clear()` entre fichiers | 1 | 10 302 | 4,1 s | 302 Mo |
| | 2 | — | — | **échec** |
| B. Lots de 1 000, un paramètre par valeur (`VALUES`) | 5 | 1 565 | 9,0 s | 224 Mo |
| | 13 | 4 069 | 25,0 s | 512 Mo, au bord de l'échec |
| | 15 | — | — | **échec** |
| C. Lots de 1 000, un seul paramètre JSON, lignes écrites fichier par fichier | 13 | 4 069 | 20,9 s | 318 Mo |
| | 15 | 4 695 | 23,9 s | 358 Mo |
| C, 2 000 codes ISIN | 15 | — | — | **échec** |
| **D. Comme C, lignes écrites une fois pour tout l'envoi (retenue)** | 1 | 314 | 2,6 s | 94 Mo |
| | 13 | 470 | 21,0 s | 278 Mo |
| | 15 | 496 | 24,5 s | **280 Mo** |
| D, 2 000 codes ISIN | 15 | 2 196 | 23,2 s | 320 Mo |
| D, 5 000 codes ISIN | 15 | 5 196 | 24,1 s | 392 Mo |
| D, 9 999 codes ISIN | 13 | 10 169 | 22,4 s | 480 Mo |
| | 15 | 10 195 | 25,2 s | 510 Mo, au bord de l'échec |

Volume maximal tenable en mode dev, par option : A, 1 fichier ; B, environ 10 fichiers avec une marge (estimé entre 5 et 13) ; C, 15 fichiers mais peu de codes ISIN ; **D, 15 fichiers jusqu'à 5 000 codes ISIN distincts, avec 120 Mo de marge**.

- **Mesuré**, vrai `LecteurExportCourtier` seul : 1,4 s et 38 Mo pour un fichier ; 21,6 s et 204 Mo pour 15 fichiers conservés.
- Les échecs ont lieu à l'enregistrement du profil, **après** la réponse et la validation en base (déduit de la pile d'erreur) : l'import serait fait, le profil perdu.
- 15 de ces fichiers pèsent 9,1 Mo, donc RG-56 les refuse ; à cette densité, 13 passent (7,9 Mo). Le cas de 15 reste possible avec des lignes qui se compressent mieux.
- Avec D et 300 codes ISIN, `dev.log` grossit de 2,8 Mo par fichier, contre 14 Mo avec le code actuel.
- **Non mesuré : PostgreSQL.** Estimation avec D : 5 à 15 s de plus pour 150 000 opérations, soit 30 à 40 s au total. À vérifier par l'essai de charge (D7).

### Avertissements de PHP

Essais par `curl` sur des serveurs isolés (ports 8123 à 8125, arrêtés), sans l'application ni base :

| Envoi | `$_FILES` | Champs suivants et jeton | Avertissement dans la réponse |
|---|---|---|---|
| 16 à 20 fichiers | tous | reçus | non |
| 21 ou 25 fichiers | 20 fichiers | **reçus** | oui |
| Plus de 8 Mo, quel que soit le nombre | vide | **absents** | oui |
| 1 fichier de 3 Mo | présent, erreur `INI_SIZE` | reçus | non |

- L'avertissement est écrit avant `public/index.php`, mais dans le tampon de sortie : `headers_sent()` est faux, statut et en-têtes restent modifiables.
- Avec `output_buffering=0`, il part aussitôt : statut 200 et en-têtes perdus. Aucun code PHP ne peut alors le rattraper.
- La limite de 8 Mo porte sur la requête entière (RG-56) : 4 fichiers totalisant exactement 8 388 608 octets font une requête de 8 389 577 octets, vidée par PHP.
- `max_execution_time` compte ici le temps réel, attentes comprises : avec une limite de 2 s, un `sleep(4)` échoue ; `set_time_limit(0)` lève la limite.

## Goals / Non-Goals

**Goals:** un envoi = un verrou et une transaction ; même code pour un ou plusieurs fichiers ; ni php.ini, ni `APP_ENV`, ni `doctrine.yaml` à modifier.

**Non-Goals:** changement de schéma, migration, reprise de données, nouvelle dépendance, traitement asynchrone, JavaScript propre à l'import (`boite_controller.js` ne change pas).

## Decisions

### D1 — Un verrou, trois phases, une transaction (RG-52, RG-53)

`ImportOperations` reçoit la liste des fichiers de l'envoi (chemin, nom, refus de réception ou de format éventuel) ; un fichier seul est une liste d'un élément. Sous le verrou `import-operations` :

1. **Lire** chaque fichier sans refus et calculer ses montants de transfert, taux compris. `ImportRefuse` est attrapé **par fichier**, puis la lecture continue.
2. Si un refus existe, lever une exception unique portant les refus dans l'ordre reçu. Aucune transaction n'a été ouverte.
3. **Trier** (D2), puis **écrire** tous les fichiers (D3) dans un seul `wrapInTransaction()`.

Aucun refus ne naît pendant l'écriture : `ImportRefuse` ne vient que de la lecture et des taux (RG-07), déjà récupérés hors transaction. Une exception en phase 3 est une erreur interne (RG-50) : tout est annulé et l'EntityManager est fermé, donc aucune requête ORM ensuite.

Le service renvoie le nombre de fichiers et les totaux. Un fichier : message actuel ; plusieurs : RG-57.

*Écarté :* une transaction par fichier avec suppression en cas d'échec (pas atomique, perd les noms et symboles) ; valider puis relire à l'écriture (double les 21,6 s de lecture).

### D2 — Ordre de traitement (RG-54, RG-30, RG-34)

Clés, dans l'ordre, toutes indépendantes de l'ordre reçu :

1. date la plus récente de **toutes** les opérations lues, ignorées comprises ; un fichier sans opération passe en premier ;
2. date la plus ancienne, croissante : à même fin, l'historique le plus long d'abord (Q3) ;
3. nom, par `Collator` français de force `SECONDARY` (ext-intl, déjà requise) : majuscules ignorées, « é » classé avec « e » ;
4. empreinte SHA-256 du fichier, calculée seulement en cas d'égalité ; puis nom comparé octet par octet, pour deux contenus identiques nommés « A.xlsx » et « a.xlsx ».

**Un seul instant `importeLe` pour tout l'envoi**, pris sous le verrou. Les `Import` sont persistés dans l'ordre de traitement : leurs identifiants croissants départagent RG-30, RG-34 et RG-14. Les requêtes existantes suffisent.

### D3 — Écriture par lots, journal et profilage actifs (RG-04, RG-05, RG-36, RG-39, RG-40)

Dans la transaction :

1. **Lignes et imports de tout l'envoi.** Un seul `parIsin()` pour tous les codes ISIN. Puis, fichier par fichier dans l'ordre de D2 : persister l'`Import` et appliquer `lignesDesOperations()` aux mêmes objets `Ligne`. Un seul `flush()`. Le calcul du nom et du symbole ne dépend pas des opérations en base, et le premier fichier qui remplace un instrument lève `instrumentARemplacer()` : le suivant applique RG-40, comme avec des imports successifs.
2. **Opérations, fichier par fichier.** Chercher celles déjà présentes **en base**, fichiers précédents de l'envoi compris (RG-04), puis insérer les nouvelles par lots de 1 000.
3. Consigner les nombres des imports ; dernier `flush()`.

`OperationRepository` porte les requêtes :

- **Insertion** : `INSERT INTO operation (…) SELECT … FROM json_to_recordset(:operations) AS o(…types des colonnes…) ORDER BY` ligne du fichier, avec un paramètre JSON unique par lot. Construire l'entité `Operation` sans la persister et lire ses accesseurs : arrondis et contrôles restent dans l'entité. Les nombres passent en chaînes, jamais en flottants.
- **ID déjà importés** : projection scalaire, liste d'ID en un seul paramètre JSON.
- **Opérations sur titres déjà importées** : projection scalaire, nombre par date, ISIN, type et montant. Aujourd'hui, ces deux lectures chargent des entités complètes.

Pas de `clear()` : seuls les `Import` et les `Ligne` sont gérés par l'ORM. Les opérations lues d'un fichier sont libérées après son insertion.

Effets sur le journal et le profileur : ils restent complets, toutes les valeurs y figurent. Une entrée décrit un lot de 1 000 opérations au lieu d'une seule ; c'est la forme des requêtes qui change, pas la collecte. L'import d'un seul fichier en profite : 94 Mo au lieu de 302 à 316 Mo.

Le SQL n'a pas été exécuté sur PostgreSQL. Un test compare, colonne par colonne, une opération insérée par lot à la même opération enregistrée par l'ORM, pour chaque `TypeOperation` et avec les valeurs nulles.

*Écarté :*

- **Couper le journal et le profilage SQL dans `config/packages/doctrine.yaml`** : **refusé par le donneur d'ordre** (round 2, « Non, garder »).
- Couper ou vider la collecte pendant la seule requête d'import : retirerait une partie de ce que le donneur d'ordre garde. Inutile avec l'option D, donc aucune question à lui poser.
- Options A, B et C : voir les mesures.
- `COPY` : absent du journal SQL.
- Grouper aussi l'écriture des lignes : utile seulement au-delà de 5 000 titres distincts dans un envoi ; plus de SQL manuel pour un cas irréaliste.

### D4 — Durée

`set_time_limit(0)` dans `ImportController`, juste avant l'import, pour cette requête seulement. C'est cohérent avec RG-49 (« sans délai maximal »). Sans cela, la limite de 30 s interromprait un gros envoi : il prend déjà 24,5 s sans base. Le php.ini ne change pas.

### D5 — Avertissements de PHP effacés dans `public/index.php`

Première instruction, avant `autoload_runtime.php` : si `ob_get_length()` est supérieur à 0, `ob_clean()`. Le tampon reste ouvert. Essayé avec Request, Response et ErrorHandler de Symfony, sans le noyau : 21 fichiers, 25 fichiers, 9,5 Mo et 47 Mo donnent le statut 422, les en-têtes et le seul contenu de l'application. L'avertissement reste dans la console du serveur (`log_errors`).

- **Aucune modification du php.ini du donneur d'ordre**, dont le tampon vaut 4096. Ailleurs, il faut `output_buffering` actif ou `display_startup_errors=Off` : prérequis ajouté à `CLAUDE.md` par le coordinateur (accordé).
- `autoload_runtime.php` inclut `index.php` une seconde fois : l'instruction y est sans effet, le tampon étant vide.
- *Écarté :* `ini_set` (trop tard), `.user.ini` (ignoré par `php -S`), contrôle JavaScript seul (contournable, absent de la page de secours sans script).

### D6 — Contrôles de l'envoi, dans cet ordre

1. **Plus de 8 Mo** (RG-56) : `CONTENT_LENGTH` supérieur à 8 388 608, constante de l'application, **avant** `handleRequest()`. Exactement 8 388 608 passe. Message seul, même session expirée. `upload_max_size_message` prend le même texte, au cas où le serveur aurait une limite plus basse.
2. **Page expirée** (RG-44) : `isolerLaPageExpiree()`. Le jeton est reçu même au-delà de 20 fichiers.
3. **Plus de 15 fichiers** (RG-55) : `count() > 15`. PHP en transmet au plus 20, donc 21 ou 25 donnent 20 : toujours détecté. `max_file_uploads` doit rester à 16 au moins.
4. **Aucun fichier** (RG-22) : liste vide, **ou formulaire non soumis** (POST de 8 Mo au plus sans aucun champ). Même message dans les deux cas ; la branche actuelle qui répond par le message de RG-20 disparaît.
5. **Chaque fichier**, premier défaut conservé, dans cet ordre :
   - `INI_SIZE` ou `FORM_SIZE` : message de RG-20 ;
   - toute autre erreur de réception (`PARTIAL`, `NO_TMP_DIR`, `CANT_WRITE`, `EXTENSION`) : message de **RG-58**, d'après `UploadedFile::getError()`, sans passer par les messages de Symfony ;
   - sinon contrainte `File` actuelle par `ValidatorInterface` (RG-20, RG-02).

   Les autres fichiers sont quand même lus (D1). `NO_FILE` est retiré par Symfony avant cette étape et ne compte pas comme un fichier.

Champ `fichiers`, `FileType` avec `multiple: true`, **sans contrainte**. Pour un fichier en erreur, `FileType` ajoute lui-même un message anglais au champ ; sans contrainte, rien ne le retire (constaté hors application avec `INI_SIZE`). Appeler `get('fichiers')->clearErrors()` après l'étape 2 et avant `isValid()`. Les messages sont ajoutés à la racine du formulaire, dans l'ordre ; Twig les échappe.

*Écarté :* `Assert\All([File])` sur le champ, qui bloquerait avant la lecture des autres fichiers et perdrait l'ordre de RG-53.

### D7 — Tests

**À adapter** : `TestFonctionnel::importer()` (`import[fichier]` devient `import[fichiers]`, tableau), `testRG20EnvoiRefuseParPhp`, les tests de RG-46 (titre, libellé), `testRG20EnvoiAuDessusDeLaLimiteDuServeur` et `testRG20PlusDe8Mo` (message de RG-56), les titres attendus des tests navigateur. Les autres tests d'import à un fichier restent inchangés : c'est la preuve de non-régression, notamment pour D3.

**Fonctionnels**

- `importerPlusieurs()` : `request('POST', …)` avec une liste d'`UploadedFile` en mode test ; `FileFormField` ne porte qu'un fichier.
- RG-52 : refus en premier, au milieu, en dernier. Erreur interne : les opérations ne passent plus par les événements Doctrine, donc lever l'exception au dernier `flush()` (`preUpdate` d'un `Import`), après l'insertion des lots. Puis `resetManager()` et comptage, comme `testRG32Incident`.
- RG-52, concurrence : pendant la lecture (doublure de taux) et pendant l'écriture (écouteur), `acquire(false)` sur le même verrou doit échouer.
- RG-54 : chaque cas dans les deux ordres d'envoi, dont Q3, même nom avec contenus différents, et noms ne différant que par les majuscules ; même `importeLe`, identifiants croissants.
- RG-04, RG-05, RG-36, RG-39, RG-40 : envoi groupé et imports successifs dans le même ordre donnent les mêmes opérations, lignes et nombres.
- D3 : équivalence des colonnes ; lots de 999, 1 000 et 1 001 opérations ; **nombre de requêtes** qui n'augmente pas avec le nombre d'opérations d'un lot (compté par `DebugDataHolder`), pour empêcher le retour d'une requête par opération.
- RG-58 : `UploadedFile` avec `UPLOAD_ERR_PARTIAL` et `UPLOAD_ERR_CANT_WRITE`, seul et parmi d'autres, aucun texte anglais.
- RG-22 : liste vide et POST sans champ. RG-53, RG-55, RG-57 : tous les cas limites, dont 15, 16 et 20 fichiers.

**Navigateur (Panther)** : seuls à passer par un vrai `php -S`, donc seuls à prouver D5. Plusieurs fichiers par `sendKeys()`, chemins séparés par un saut de ligne (à vérifier avec le pilote installé). Cas : deux fichiers importés ; 21 et 25 fichiers ; plus de 8 Mo, un puis plusieurs fichiers, session expirée ou non. Chaque refus **dans la boîte et sur la page de secours**, en vérifiant que la page ne contient pas « Warning ».

**Essai de charge** (accordé, round 2), une fois, par le développeur, après le code :

- dans `app_test_navigateur` uniquement, jusqu'à 150 000 opérations fictives, supprimées ensuite ; `app` et `app_test` non touchées, aucune base supprimée ni recréée ; nom de la base contrôlé sur la connexion avant d'écrire, comme `EffaceurBaseNavigateur` ;
- un envoi HTTP de 13 fichiers de 10 000 lignes (moins de 8 Mo), sur un port autre que 8000, **journal et profilage actifs**. L'environnement `test` ne collecte pas de profil : lancer le serveur d'essai en `APP_ENV=dev` avec une `DATABASE_URL` de processus visant `app_test_navigateur`. Le suffixe `_test` n'est pas ajouté en dev : **le nom complet est obligatoire** ;
- **danger : sans `-dvariables_order=EGPCS`, `php -S` ne transmet pas `DATABASE_URL` à `$_ENV` ni à `$_SERVER` (constaté), et `.env.local`, donc la base `app`, s'appliquerait.** Lancer le serveur avec cette option, comme Panther. Avant tout envoi, prouver la base **lue par le serveur** comme le garde-fou 3 de `NavigateurTestCase` : un import au nom unique, créé dans `app_test_navigateur`, doit apparaître sur `/imports` de ce serveur. Sinon, arrêt ;
- relever la durée, le pic mémoire après l'enregistrement du profil, puis la même chose pour un second envoi identique (tout ignoré). Preuves reprises dans `controle.md`.
- Seuil : moins de 450 Mo. Au-delà, retour au lead tech avant de livrer.

## Risks / Trade-offs

- [PostgreSQL non mesuré : durée de 30 à 40 s estimée, SQL de lot jamais exécuté] → D4, test d'équivalence et essai de charge ; `php -S` ne sert qu'une requête à la fois, l'application est donc indisponible pendant l'import.
- [Plus de 5 000 titres distincts dans un envoi : jusqu'à 510 Mo avec 9 999 titres et 15 fichiers] → irréaliste pour un portefeuille ; un seul fichier de ce type atteint déjà 502 Mo aujourd'hui, et 296 Mo avec D3. Aucune limite nouvelle proposée.
- [Insertion hors ORM : une colonne ajoutée à `Operation` peut être oubliée dans le SQL] → test d'équivalence qui parcourt les colonnes du mapping, hors `id` et `ratio_division`.
- [Transferts en devise : une requête à la BCE par couple devise et date, gardée aussi par le profileur] → comportement actuel, non mesuré ; si la BCE ne répond pas, jusqu'à 10 s d'attente par fichier, soit environ 150 s pour 15 fichiers (estimé). Le premier échec d'un fichier arrête ses recherches.
- [`output_buffering=0` ou `max_file_uploads` inférieur à 16 sur un autre poste] → D5 ou D6 inopérante ; prérequis dans `CLAUDE.md`.
- [`ob_clean()` masque aussi d'autres avertissements de démarrage de requête] → toujours dans la console du serveur.

## Migration Plan

Ni schéma ni données. Retour arrière : annuler le merge.

## Open Questions

Aucune.

### ÉCART FONCTIONNEL

Aucun écart ouvert : les limites de RG-20, RG-55 et RG-56 sont tenables avec D3.

- EF-1 (RG-56) : clos, les 8 Mo portent sur l'envoi entier.
- EF-2 (RG-54) : clos, Q3 tranchée par le donneur d'ordre, puis nom, puis contenu (D2).
- EF-3 (RG-22) : clos, message de RG-22 (D6, point 4).
- EF-4 (RG-58) : clos, message propre à l'application (D6, point 5).
