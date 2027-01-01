<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Form\PageExpiree;
use App\Import\ImportRefuse;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

final class ImportTest extends TestFonctionnel
{
    // Scénarios

    #[TestDox('RG-01 — Import d\'un export « Opérations » de 9 opérations jamais importées')]
    public function testRG01ImportExportOperations(): void
    {
        $crawler = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame(['9 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-02 — Fichier CSV : « Fichier non reconnu… », aucune opération enregistrée')]
    public function testRG02FichierCsv(): void
    {
        $crawler = $this->importer(Classeur::fichierBrut("ID;Date\n1;05/01/2021\n", '.csv'));

        self::assertSame([ImportRefuse::FICHIER_NON_RECONNU], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-03 — Type d\'opération « Coupon » en ligne 4 : fichier refusé')]
    public function testRG03TypeOperationInconnu(): void
    {
        $lignes = \array_slice(Jeu::operations(), 0, 3);
        $lignes[2] = Classeur::operation('1003', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Coupon', 3, '150.00 EUR', 10);

        $crawler = $this->importer(Classeur::operations($lignes));

        self::assertSame(['Import refusé : ligne 4 du fichier, type d\'opération « Coupon » inconnu. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-03 — Dividende sans montant en ligne 3 : « montant en euros manquant »')]
    public function testRG03DividendeSansMontant(): void
    {
        $crawler = $this->importer(Classeur::titres([
            Jeu::titres()[0],
            Classeur::titre('10/05/2023', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', '-'),
        ]));

        self::assertSame(['Import refusé : ligne 3 du fichier, montant en euros manquant. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-04 — Ré-import du même export « Opérations » : 9 déjà présentes ignorées')]
    public function testRG04ReimportDuMemeFichier(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);

        $crawler = $this->importer($fichier);

        self::assertSame(['0 opération(s) importée(s), 9 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-04 — Un dividende du 10/05/2022 de 100,80 € déjà importé, deux identiques dans le fichier : un seul importé')]
    public function testRG04DividendesIdentiquesEnPartieDejaImportes(): void
    {
        $dividende = Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8);
        $this->importer(Classeur::titres([$dividende]));

        $crawler = $this->importer(Classeur::titres([$dividende, $dividende]));

        self::assertSame(['1 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(2, $this->nombreOperations());
    }

    #[TestDox('RG-05 — Deux achats du code ISIN FR0000120073 rattachés à la même ligne « Air Liquide SA »')]
    public function testRG05DeuxAchatsDuMemeTitre(): void
    {
        $crawler = $this->importer(Classeur::operations([Jeu::operations()[1], Jeu::operations()[2]]));

        self::assertCount(1, $crawler->filter('tr.ligne'));
        self::assertSame('Air Liquide SA', $crawler->filter('tr.ligne[data-isin="'.Jeu::AIR_LIQUIDE.'"] td.instrument a')->text());
        self::assertCount(2, $this->operations(Jeu::AIR_LIQUIDE));
    }

    #[TestDox('RG-06 — Achat de 5 NVIDIA Corp. à 200,00 USD pour -925,30 EUR : flux de -925,30 €')]
    public function testRG06AchatEnDollars(): void
    {
        $this->importer(Classeur::operations([Jeu::operations()[3]]));

        self::assertSame('-925.30', $this->operations(Jeu::NVIDIA)[0]->montantEur()?->value);
        $historique = $this->client->request('GET', '/ligne/'.$this->ligne(Jeu::NVIDIA)->getId());
        self::assertSame('-925,30 €', $historique->filter('tr.element td.montant')->text());
    }

    #[TestDox('RG-06 — Dividende d\'un export du PEA : accepté, flux de 100,80 € (scénario)')]
    public function testRG06DividendeExportPea(): void
    {
        $crawler = $this->importer(Classeur::creer(Classeur::ENTETES_TITRES_PEA, [
            Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8),
        ]));

        self::assertSame(['1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
        $historique = $this->client->request('GET', '/ligne/'.$this->ligne(Jeu::SANOFI)->getId());
        self::assertSame('100,80 €', $historique->filter('tr.element td.montant')->text());
    }

    #[TestDox('RG-214 — Export avec les deux colonnes de montant : message affiché, aucune opération enregistrée (scénario)')]
    public function testRG214ExportAvecLesDeuxColonnes(): void
    {
        $crawler = $this->importer(Classeur::creer(
            [...Classeur::ENTETES_OPERATIONS, 'Montant comptabilisé (EUR)'],
            [[...Jeu::operations()[0], -1]],
        ));

        self::assertSame(['Import refusé : le fichier contient à la fois les colonnes « Quantité (EUR) » et « Montant comptabilisé (EUR) ». Gardez-en une seule. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @param list<string>      $premiersEntetes
     * @param list<string>      $seconds
     * @param list<list<mixed>> $lignes
     */
    #[TestDox('RG-04 — Opération déjà importée avec une colonne de montant, puis présente avec l\'autre : ignorée')]
    #[DataProvider('memesOperationsSousLAutreColonne')]
    public function testRG04MemeOperationSousLAutreColonne(array $premiersEntetes, array $seconds, array $lignes): void
    {
        $this->importer(Classeur::creer($premiersEntetes, $lignes));

        $crawler = $this->importer(Classeur::creer($seconds, $lignes));

        self::assertSame([\sprintf('0 opération(s) importée(s), %d déjà présente(s) ignorée(s).', \count($lignes))], self::messages($crawler));
        self::assertSame(\count($lignes), $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{list<string>, list<string>, list<list<mixed>>}>
     */
    public static function memesOperationsSousLAutreColonne(): iterable
    {
        yield 'RG-04 — Opérations, CTO puis PEA' => [Classeur::ENTETES_OPERATIONS, Classeur::ENTETES_OPERATIONS_PEA, Jeu::operations()];
        yield 'RG-04 — Opérations, PEA puis CTO' => [Classeur::ENTETES_OPERATIONS_PEA, Classeur::ENTETES_OPERATIONS, Jeu::operations()];
        yield 'RG-04 — Opérations sur titres, CTO puis PEA' => [Classeur::ENTETES_TITRES, Classeur::ENTETES_TITRES_PEA, Jeu::titres()];
        yield 'RG-04 — Opérations sur titres, PEA puis CTO' => [Classeur::ENTETES_TITRES_PEA, Classeur::ENTETES_TITRES, Jeu::titres()];
    }

    #[TestDox('RG-07 — Transfert entrant de 30 Sanofi au cours de 80,00 EUR le 05/01/2021 : flux de -2 400,00 €')]
    public function testRG07TransfertEntrant(): void
    {
        $this->importer(Classeur::operations([Jeu::operations()[0]]));

        $transfert = $this->operations(Jeu::SANOFI)[0];
        self::assertSame('-2400.00', $transfert->montantEur()?->value);
        self::assertSame('2021-01-05', $transfert->date->format('Y-m-d'));
        self::assertSame([], TauxChangeEnMemoire::demandes(), 'Aucun taux de change pour un cours en euros.');
    }

    #[TestDox('RG-07 — Transfert entrant de 10 actions à 100.00 USD le samedi 07/03/2026, taux du vendredi 0,90 € pour 1 USD : -900,00 €')]
    public function testRG07TransfertEnDollarsUnSamedi(): void
    {
        TauxChangeEnMemoire::publier('USD', '2026-03-05', '1.25');
        TauxChangeEnMemoire::publier('USD', '2026-03-06', '1.11111111');

        $this->importer(Classeur::operations([self::transfertUsd('07/03/2026')]));

        $transfert = $this->operations(Jeu::NVIDIA)[0];
        self::assertSame('-900.00', $transfert->montantEur()?->value);
        self::assertSame('2026-03-07', $transfert->date->format('Y-m-d'));
    }

    #[TestDox('RG-20 — Fichier Excel de 3 Mo : « Import refusé : le fichier dépasse 2 Mo ou 10 000 lignes. »')]
    public function testRG20FichierDe3Mo(): void
    {
        $crawler = $this->importer(Classeur::aLaTaille(Classeur::operations(Jeu::operations()), 3 * 1024 * 1024));

        self::assertSame([ImportRefuse::FICHIER_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-21 — Événement « Coupon » en ligne 5 d\'un export « Opérations sur titres »')]
    public function testRG21EvenementInconnu(): void
    {
        $dividende = Jeu::titres()[0];
        $crawler = $this->importer(Classeur::titres([$dividende, $dividende, $dividende, Classeur::titre('10/05/2023', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Coupon', 10)]));

        self::assertSame(['Import refusé : ligne 5 du fichier, événement « Coupon » inconnu. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-29 — Code ISIN « FR00001205789 » (13 caractères) en ligne 2 : fichier refusé')]
    public function testRG29CodeIsinTropLong(): void
    {
        $crawler = $this->importer(Classeur::operations([
            Classeur::operation('1001', '05/01/2021', 'Sanofi', 'SAN:xpar', 'FR00001205789', 'EUR', 'Acheter', 1, '80.00 EUR', -81.0),
        ]));

        self::assertSame(['Import refusé : ligne 2 du fichier, code ISIN trop long (12 caractères au maximum). Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-20 — Envoi refusé par PHP (taille au-delà de upload_max_filesize) : message de RG-20')]
    public function testRG20EnvoiRefuseParPhp(): void
    {
        $crawler = $this->client->request('GET', '/import');
        $formulaire = $crawler->filter('#formulaire-import')->form();
        $fichier = new \Symfony\Component\HttpFoundation\File\UploadedFile(Classeur::operations([Jeu::operations()[1]]), 'export.xlsx', null, \UPLOAD_ERR_INI_SIZE, true);

        $this->client->request('POST', '/import', $formulaire->getPhpValues(), ['import' => ['fichiers' => [$fichier]]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([ImportRefuse::FICHIER_TROP_VOLUMINEUX], self::messages($this->client->getCrawler()));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-01 — Formulaire d\'import envoyé après expiration de la session : « La page a expiré… », rien importé')]
    public function testRG01PageExpiree(): void
    {
        $this->expirerLaPage();

        $crawler = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame([PageExpiree::MESSAGE], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-22 / RG-44 — C9 : import refusé, le choix des fichiers est relié au message de la boîte et signalé en erreur ; pas pour une page expirée')]
    public function testRG22ChampRelieALErreur(): void
    {
        $boite = $this->client->request('GET', '/import');
        $champ = '#import_fichiers';
        self::assertSame([null, null], self::aria($boite, $champ));
        $formulaire = $boite->filter('#formulaire-import')->form();

        $this->client->submit($formulaire);

        self::assertSame(['erreurs', 'true'], self::aria($this->resultatDeLImport(), $champ));

        $this->expirerLaPage();
        $this->client->submit($formulaire);

        self::assertSame([null, null], self::aria($this->resultatDeLImport(), $champ));
    }

    #[TestDox('RG-22 — Import sans fichier : « Choisissez un fichier à importer. », aucune opération enregistrée')]
    public function testRG22ImportSansFichier(): void
    {
        $crawler = $this->client->request('GET', '/import');
        $this->client->submit($crawler->filter('#formulaire-import')->form());
        $crawler = $this->resultatDeLImport();

        self::assertSame(['Choisissez un fichier à importer.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    // Cas limites

    #[TestDox('RG-02 — Fichier qui n\'est pas un .xlsx (.csv, .pdf) : refusé')]
    #[DataProvider('fichiersNonExcel')]
    public function testRG02FichierNonExcel(string $contenu, string $extension): void
    {
        $crawler = $this->importer(Classeur::fichierBrut($contenu, $extension));

        self::assertSame([ImportRefuse::FICHIER_NON_RECONNU], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fichiersNonExcel(): iterable
    {
        yield '.csv' => ["ID;Date\n1;05/01/2021\n", '.csv'];
        yield '.pdf' => ["%PDF-1.4\n", '.pdf'];
    }

    #[TestDox('RG-21 — ID d\'opération vide (E10) : « Import refusé : ligne 3 du fichier, ID d\'opération manquant. … »')]
    public function testRG21IdOperationManquant(): void
    {
        $crawler = $this->importer(Classeur::operations([
            Jeu::operations()[1],
            Classeur::operation('', '15/03/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 3, '150.00 EUR', -452.0),
        ]));

        self::assertSame(['Import refusé : ligne 3 du fichier, ID d\'opération manquant. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-04 — Même ID d\'opération deux fois dans un fichier : la seconde est comptée déjà présente')]
    public function testRG04IdEnDoubleDansLeFichier(): void
    {
        $achat = Jeu::operations()[1];

        $crawler = $this->importer(Classeur::operations([$achat, $achat]));

        self::assertSame(['1 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(1, $this->nombreOperations());
    }

    #[TestDox('RG-02 — Fichier .xlsx dont les en-têtes ne correspondent à aucun export : refusé')]
    public function testRG02EntetesInconnus(): void
    {
        $crawler = $this->importer(Classeur::creer(['Date', 'Libellé'], [['01/01/2025', 'x']]));

        self::assertSame([ImportRefuse::FICHIER_NON_RECONNU], self::messages($crawler));
    }

    #[TestDox('RG-02 — Fichier Excel abîmé (montant altéré, somme de contrôle fausse) : « Fichier non reconnu… », aucune opération enregistrée')]
    public function testRG02FichierAbime(): void
    {
        $valide = Classeur::operations([Classeur::operation('1001', '05/01/2021', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '150.00 EUR', -1234.56)]);

        $crawler = $this->importer(Classeur::montantAltere($valide, '-1234.56', '-1274.56'));

        self::assertSame([ImportRefuse::FICHIER_NON_RECONNU], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-02 — Fichier .xlsx vide (en-têtes seuls) : « 0 opération(s) importée(s), 0 déjà présente(s) ignorée(s). »')]
    public function testRG02FichierVide(): void
    {
        $crawler = $this->importer(Classeur::operations([]));

        self::assertSame(['0 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));
    }

    #[TestDox('RG-03 — Opération invalide en dernière ligne : aucune des opérations précédentes n\'est importée')]
    public function testRG03InvalideEnDerniereLigne(): void
    {
        $lignes = Jeu::operations();
        $lignes[] = Classeur::operation('1010', '01/07/2026', 'Air Liquide SA', 'AI:xpar', '', 'EUR', 'Acheter', 1, '170.00 EUR', -171.0);

        $crawler = $this->importer(Classeur::operations($lignes));

        self::assertSame(['Import refusé : ligne 11 du fichier, code ISIN manquant. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-03 — Opérations sur titres invalides en dernière ligne : rien n\'est importé, aucune ligne créée')]
    public function testRG03AucuneLigneCreee(): void
    {
        $crawler = $this->importer(Classeur::titres([Jeu::titres()[0], Classeur::titre('', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 10)]));

        self::assertSame(['Import refusé : ligne 3 du fichier, date manquante ou illisible. Aucune opération n\'a été importée.'], self::messages($crawler));
        $crawler = $this->client->request('GET', '/');

        self::assertSame('Aucune ligne. Importez un export de votre courtier.', $crawler->filter('#aucune-ligne')->text());
    }

    #[TestDox('RG-04 — Fichier « Opérations » couvrant une période plus longue : seules les opérations d\'ID inconnu sont ajoutées')]
    public function testRG04PeriodePlusLongue(): void
    {
        $this->importer(Classeur::operations(\array_slice(Jeu::operations(), 0, 5)));

        $crawler = $this->importer(Classeur::operations(Jeu::operations()));

        self::assertSame(['4 opération(s) importée(s), 5 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-04 — Ré-import du même fichier « Opérations sur titres » : reconnues par date, ISIN, événement et montant')]
    public function testRG04ReimportOperationsSurTitres(): void
    {
        $fichier = Classeur::titres(Jeu::titres());
        $this->importer($fichier);

        $crawler = $this->importer($fichier);

        self::assertSame(['0 opération(s) importée(s), 2 déjà présente(s) ignorée(s).'], self::messages($crawler));
    }

    #[TestDox('RG-04 — Opérations sur titres identiques : seules celles en surnombre par rapport à la base sont importées')]
    #[DataProvider('dividendesIdentiques')]
    public function testRG04DividendesIdentiques(int $enBase, int $dansLeFichier, string $message): void
    {
        $dividende = Jeu::titres()[0];
        if ($enBase > 0) {
            $this->importer(Classeur::titres(array_fill(0, $enBase, $dividende)));
        }

        $crawler = $this->importer(Classeur::titres(array_fill(0, $dansLeFichier, $dividende)));

        self::assertSame([$message], self::messages($crawler));
        self::assertSame(max($enBase, $dansLeFichier), $this->nombreOperations());
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function dividendesIdentiques(): iterable
    {
        yield 'RG-04 — deux identiques dans le même fichier : les deux importés' => [0, 2, '2 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'];
        yield 'RG-04 — un en base, deux dans le fichier : un importé, un ignoré' => [1, 2, '1 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'];
        yield 'RG-04 — deux en base, un dans le fichier : aucun importé, un ignoré' => [2, 1, '0 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'];
    }

    #[TestDox('RG-05 — Même ISIN, nom d\'instrument différent : même ligne, nom de l\'opération la plus récente')]
    public function testRG05NomLePlusRecent(): void
    {
        $ancien = Classeur::operations([Classeur::operation('1', '10/02/2021', 'Air Liquide', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '140.00 EUR', -141.0)]);
        $recent = Classeur::operations([Classeur::operation('2', '10/02/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '150.00 EUR', -151.0)]);

        $this->importer($ancien);
        $this->importer($recent);
        $crawler = $this->importer($ancien);

        self::assertCount(1, $crawler->filter('tr.ligne'));
        self::assertSame('Air Liquide SA', $crawler->filter('tr.ligne[data-isin="'.Jeu::AIR_LIQUIDE.'"] td.instrument a')->text());
    }

    #[TestDox('RG-05 — Ligne soldée puis rachetée : reste une seule ligne')]
    public function testRG05SoldeePuisRachetee(): void
    {
        $crawler = $this->importer(Classeur::operations([
            Classeur::operation('1', '10/02/2021', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 2, '140.00 EUR', -281.0),
            Classeur::operation('2', '10/02/2022', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Vendre', -2, '150.00 EUR', 299.0),
            Classeur::operation('3', '10/02/2023', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '160.00 EUR', -161.0),
        ]));

        self::assertCount(1, $crawler->filter('tr.ligne'));
        self::assertSame('1 action', self::cellule($crawler, Jeu::AIR_LIQUIDE, 'statut'));
    }

    #[TestDox('RG-05 — Dividende sur un ISIN sans achat ni transfert : ligne créée, « Soldée », sans quantité')]
    public function testRG05DividendeSeul(): void
    {
        $crawler = $this->importer(Classeur::titres([Jeu::titres()[0]]));

        self::assertSame('Soldée', self::cellule($crawler, Jeu::SANOFI, 'statut'));
    }

    #[TestDox('RG-06 — Action en devise étrangère : seul le montant en euros du fichier est utilisé')]
    public function testRG06DeviseEtrangere(): void
    {
        $this->importer(Classeur::operations([Jeu::operations()[3]]));

        $achat = $this->operations(Jeu::NVIDIA)[0];
        self::assertSame('-925.30', $achat->montantEur()?->value);
        self::assertNull($achat->tauxChange());
        self::assertSame([], TauxChangeEnMemoire::demandes());
    }

    #[TestDox('RG-06 — Vente sans frais (montant = quantité × cours) : montant pris tel quel')]
    public function testRG06VenteSansFrais(): void
    {
        $this->importer(Classeur::operations([Classeur::operation('1', '01/03/2024', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Vendre', -30, '90.00 EUR', 2700)]));

        self::assertSame('2700.00', $this->operations(Jeu::SANOFI)[0]->montantEur()?->value);
    }

    #[TestDox('RG-07 — Transfert entrant hors euro : cours converti au taux de change du jour du transfert')]
    public function testRG07TauxDuJourDuTransfert(): void
    {
        TauxChangeEnMemoire::publier('USD', '2026-03-05', '1.00');
        TauxChangeEnMemoire::publier('USD', '2026-03-06', '1.25');

        $this->importer(Classeur::operations([self::transfertUsd('06/03/2026')]));

        $transfert = $this->operations(Jeu::NVIDIA)[0];
        self::assertSame('-800.00', $transfert->montantEur()?->value);
        self::assertSame('1.25000000', $transfert->tauxChange()?->value);
    }

    #[TestDox('RG-07 — Transfert hors euro un dimanche ou un jour férié : dernier taux publié avant')]
    #[DataProvider('joursSansTaux')]
    public function testRG07JourSansTauxPublie(string $publie, string $transfert): void
    {
        TauxChangeEnMemoire::publier('USD', $publie, '1.25');

        $this->importer(Classeur::operations([self::transfertUsd($transfert)]));

        self::assertSame('-800.00', $this->operations(Jeu::NVIDIA)[0]->montantEur()?->value);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function joursSansTaux(): iterable
    {
        yield 'RG-07 — dimanche' => ['2026-03-06', '08/03/2026'];
        yield 'RG-07 — 1er mai (jour férié TARGET)' => ['2026-04-30', '01/05/2026'];
    }

    #[TestDox('RG-07 — Transfert hors euro du jour de l\'import, avant la publication du taux du jour : dernier taux publié')]
    public function testRG07TransfertDuJourAvantPublication(): void
    {
        $aujourdhui = new \DateTimeImmutable('today');
        TauxChangeEnMemoire::publier('USD', $aujourdhui->modify('-1 day')->format('Y-m-d'), '1.25');

        $this->importer(Classeur::operations([self::transfertUsd($aujourdhui->format('d/m/Y'))]));

        self::assertSame('-800.00', $this->operations(Jeu::NVIDIA)[0]->montantEur()?->value);
    }

    #[TestDox('RG-07 — Aucun taux obtenable à la date du transfert ou avant : fichier entier refusé')]
    public function testRG07TauxIndisponible(): void
    {
        $crawler = $this->importer(Classeur::operations([Jeu::operations()[1], self::transfertUsd('02/03/2026')]));

        self::assertSame(['Import refusé : ligne 3 du fichier, taux de change USD du 02/03/2026 indisponible. Aucune opération n\'a été importée.'], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    #[TestDox('RG-20 — Fichier de 2 097 152 octets accepté ; 2 097 153 octets refusé')]
    public function testRG20LimiteDeTaille(): void
    {
        $valide = Classeur::operations([Jeu::operations()[1]]);

        $crawler = $this->importer(Classeur::aLaTaille($valide, 2_097_152));
        self::assertSame(['1 opération(s) importée(s), 0 déjà présente(s) ignorée(s).'], self::messages($crawler));

        $crawler = $this->importer(Classeur::aLaTaille($valide, 2_097_153));
        self::assertSame([ImportRefuse::FICHIER_TROP_VOLUMINEUX], self::messages($crawler));
    }

    #[TestDox('RG-20 — Fichier trop volumineux refusé avant toute vérification de son contenu')]
    public function testRG20RefuseAvantLeContenu(): void
    {
        $crawler = $this->importer(Classeur::fichierBrut(str_repeat('x', 2_097_153), '.xlsx'));

        self::assertSame([ImportRefuse::FICHIER_TROP_VOLUMINEUX], self::messages($crawler));
        self::assertSame(0, $this->nombreOperations());
    }

    /**
     * @return list<mixed>
     */
    private static function transfertUsd(string $date): array
    {
        return Classeur::operation('2001', $date, 'NVIDIA Corp.', 'NVDA:xnas', Jeu::NVIDIA, 'USD', 'Transfert entrant', 10, '100.00 USD', '-');
    }
}
