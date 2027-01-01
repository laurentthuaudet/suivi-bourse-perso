<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Import\ImportRefuse;
use App\Import\LecteurExportCourtier;
use App\Tests\Support\ClasseurExport as Classeur;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LecteurExportCourtierTest extends TestCase
{
    private const string ISIN = 'FR0000120073';

    protected function tearDown(): void
    {
        Classeur::nettoyer();
    }

    #[TestDox('RG-01 — Fichier « Opérations » reconnu à ses en-têtes, quel que soit le nom du fichier')]
    public function testRG01ExportOperationsReconnuAuxEntetes(): void
    {
        $chemin = Classeur::operations([self::achat('1')]);
        $renomme = \dirname($chemin).\DIRECTORY_SEPARATOR.'nom-quelconque-'.uniqid().'.xlsx';
        copy($chemin, $renomme);

        try {
            $export = new LecteurExportCourtier()->lire($renomme);
        } finally {
            unlink($renomme);
        }

        self::assertSame(TypeImport::Operations, $export->type);
        self::assertCount(1, $export->operations);
    }

    #[TestDox('RG-01 — Fichier « Opérations sur titres » reconnu à ses en-têtes, quel que soit le nom du fichier')]
    public function testRG01ExportOperationsSurTitresReconnuAuxEntetes(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::titres([
            Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', 100.8),
            Classeur::titre('12/06/2023', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Division d\'actions', 0),
        ]));

        self::assertSame(TypeImport::OperationsSurTitres, $export->type);
        self::assertSame([TypeOperation::Dividende, TypeOperation::Division], array_map(static fn ($o) => $o->type, $export->operations));
        self::assertSame('100.80', $export->operations[0]->montantEur?->value);
    }

    #[TestDox('RG-01 — Date au format date Excel et date en texte « JJ/MM/AAAA » acceptées')]
    public function testRG01DateExcelEtDateTexte(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::operations([
            self::achat('1', date: '05/01/2021'),
            ['2', '06/01/2021', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'EUR', 'Acheter', 1, '150.00 EUR', -151.0],
        ]));

        self::assertSame(['2021-01-05', '2021-01-06'], array_map(static fn ($o) => $o->date->format('Y-m-d'), $export->operations));
    }

    #[TestDox('RG-01 — Colonnes supplémentaires tolérées : export reconnu à ses en-têtes attendus')]
    public function testRG01ColonnesSupplementairesTolerees(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::creer(
            ['Commentaire', ...Classeur::ENTETES_TITRES, 'Autre colonne'],
            [['note', ...Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', 100.8), 'x']],
        ));

        self::assertSame(TypeImport::OperationsSurTitres, $export->type);
        self::assertSame('100.80', $export->operations[0]->montantEur?->value);
    }

    #[TestDox('RG-02 — Fichier dont les en-têtes ne correspondent à aucun export : refusé')]
    public function testRG02EntetesInconnus(): void
    {
        $this->expectExceptionObject(ImportRefuse::fichierNonReconnu());

        new LecteurExportCourtier()->lire(Classeur::creer(['Date', 'Libellé', 'Montant'], [['01/01/2025', 'x', 1]]));
    }

    #[TestDox('RG-02 — Fichier qui n\'est pas un .xlsx (contenu CSV ou PDF) : refusé')]
    #[DataProvider('contenusNonExcel')]
    public function testRG02ContenuNonExcel(string $contenu): void
    {
        $this->expectExceptionMessageIs(ImportRefuse::FICHIER_NON_RECONNU);

        new LecteurExportCourtier()->lire(Classeur::fichierBrut($contenu, '.xlsx'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function contenusNonExcel(): iterable
    {
        yield 'CSV' => ["ID;Date\n1;05/01/2021\n"];
        yield 'PDF' => ["%PDF-1.4\n%âãÏÓ\n"];
    }

    #[TestDox('RG-02 — Fichier .xlsx vide (en-têtes seuls) : accepté, aucune opération')]
    public function testRG02FichierVideAccepte(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::operations([]));

        self::assertSame([], $export->operations);
    }

    /**
     * @param list<mixed> $ligne
     */
    #[TestDox('RG-03 / RG-21 — Opération invalide : fichier refusé avec le motif exact')]
    #[DataProvider('operationsInvalides')]
    public function testRG03RG21MotifsDeRefus(string $type, array $ligne, string $messageAttendu): void
    {
        $chemin = 'operations' === $type ? Classeur::operations([self::achat('1'), $ligne]) : Classeur::titres([self::dividende(), $ligne]);

        $this->expectExceptionMessageIs($messageAttendu);

        new LecteurExportCourtier()->lire($chemin);
    }

    /**
     * @return iterable<string, array{string, list<mixed>, string}>
     */
    public static function operationsInvalides(): iterable
    {
        $refus = static fn (string $motif): string => \sprintf('Import refusé : ligne 3 du fichier, %s. Aucune opération n\'a été importée.', $motif);

        yield 'RG-03 / RG-21 — type « Coupon » inconnu' => ['operations', self::achat('2', type: 'Coupon'), $refus('type d\'opération « Coupon » inconnu')];
        yield 'RG-03 / RG-21 — événement « Coupon » inconnu' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Coupon', 10), $refus('événement « Coupon » inconnu')];
        yield 'RG-21 — code ISIN vide' => ['operations', self::achat('2', isin: ''), $refus('code ISIN manquant')];
        yield 'RG-21 — code ISIN vide (opération sur titres)' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', '', 'Dividende en espèces', 10), $refus('code ISIN manquant')];
        yield 'RG-21 — date vide' => ['operations', self::achat('2', date: ''), $refus('date manquante ou illisible')];
        yield 'RG-21 — date illisible' => ['operations', self::achat('2', date: '31/02/2021'), $refus('date manquante ou illisible')];
        yield 'RG-21 — date en texte non reconnu' => ['titres', Classeur::titre('hier', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', 10), $refus('date manquante ou illisible')];
        yield 'RG-21 — quantité « abc »' => ['operations', self::achat('2', quantite: 'abc'), $refus('quantité « abc » illisible')];
        yield 'RG-21 — quantité vide' => ['operations', self::achat('2', quantite: ''), $refus('quantité «  » illisible')];
        yield 'RG-21 — achat au montant « - »' => ['operations', self::achat('2', montant: '-'), $refus('montant en euros manquant')];
        yield 'RG-21 — vente au montant vide' => ['operations', self::achat('2', type: 'Vendre', quantite: -1, montant: ''), $refus('montant en euros manquant')];
        yield 'RG-21 — dividende au montant « - »' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', '-'), $refus('montant en euros manquant')];
        yield 'RG-21 — dividende au montant vide' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', ''), $refus('montant en euros manquant')];
        yield 'RG-21 — ID d\'opération vide' => ['operations', self::achat(''), $refus('ID d\'opération manquant')];
        yield 'RG-21 — achat au montant « abc »' => ['operations', self::achat('2', montant: 'abc'), $refus('montant en euros manquant')];
        yield 'RG-21 — transfert entrant au cours « abc »' => ['operations', self::achat('2', type: 'Transfert entrant', cours: 'abc', montant: '-'), $refus('cours « abc » illisible')];
    }

    /**
     * @param list<mixed> $ligne
     */
    #[TestDox('RG-29 — Valeur trop longue : fichier refusé avec le motif exact')]
    #[DataProvider('valeursTropLongues')]
    public function testRG29ValeurTropLongue(string $type, array $ligne, string $motif): void
    {
        $chemin = 'operations' === $type ? Classeur::operations([$ligne]) : Classeur::titres([$ligne]);

        $this->expectExceptionMessageIs(\sprintf('Import refusé : ligne 2 du fichier, %s. Aucune opération n\'a été importée.', $motif));

        new LecteurExportCourtier()->lire($chemin);
    }

    /**
     * @return iterable<string, array{string, list<mixed>, string}>
     */
    public static function valeursTropLongues(): iterable
    {
        yield 'RG-29 — code ISIN de 13 caractères' => ['operations', self::achat('1', isin: 'FR00001205789'), 'code ISIN trop long (12 caractères au maximum)'];
        yield 'RG-29 — ID d\'opération de 33 caractères' => ['operations', self::achat(str_repeat('9', 33)), 'ID d\'opération trop long (32 caractères au maximum)'];
        yield 'RG-29 — symbole de 33 caractères' => ['operations', self::achat('1', symbole: str_repeat('S', 28).':xpar'), 'symbole trop long (32 caractères au maximum)'];
        yield 'RG-29 — nom d\'instrument de 256 caractères' => ['operations', self::achat('1', instrument: str_repeat('é', 256)), 'nom d\'instrument trop long (255 caractères au maximum)'];
        yield 'RG-29 — opérations sur titres : code ISIN trop long' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', 'FR00001205789', 'Dividende en espèces', 10), 'code ISIN trop long (12 caractères au maximum)'];
        yield 'RG-29 — opérations sur titres : symbole trop long' => ['titres', Classeur::titre('10/05/2022', 'Air Liquide SA', str_repeat('S', 33), self::ISIN, 'Dividende en espèces', 10), 'symbole trop long (32 caractères au maximum)'];
        yield 'RG-29 — opérations sur titres : nom d\'instrument trop long' => ['titres', Classeur::titre('10/05/2022', str_repeat('a', 256), 'AI:xpar', self::ISIN, 'Dividende en espèces', 10), 'nom d\'instrument trop long (255 caractères au maximum)'];
    }

    #[TestDox('RG-29 — Longueurs maximales acceptées (ISIN 12, ID 32, symbole 32, instrument 255), accents comptés pour 1 caractère')]
    public function testRG29LongueursMaximalesAcceptees(): void
    {
        $instrument = str_repeat('é', 255);
        $export = new LecteurExportCourtier()->lire(Classeur::operations([
            self::achat(str_repeat('9', 32), symbole: str_repeat('S', 27).':xpar', instrument: $instrument),
        ]));

        self::assertSame($instrument, $export->operations[0]->instrument);
        self::assertSame(12, mb_strlen($export->operations[0]->isin));
    }

    #[TestDox('RG-21 — Division d\'actions sans montant : acceptée')]
    public function testRG21DivisionSansMontantAcceptee(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::titres([
            Classeur::titre('12/06/2023', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Division d\'actions', '-'),
            Classeur::titre('13/06/2023', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Division d\'actions', ''),
        ]));

        self::assertCount(2, $export->operations);
        self::assertNull($export->operations[0]->montantEur);
    }

    #[TestDox('RG-03 — Numéro de ligne cité : numéro Excel, en-tête et lignes vides compris')]
    public function testRG03NumeroDeLigneExcel(): void
    {
        $this->expectExceptionMessageIsOrContains('Import refusé : ligne 5 du fichier, type d\'opération « Coupon » inconnu.');

        new LecteurExportCourtier()->lire(Classeur::operations([self::achat('1'), Classeur::LIGNE_VIDE, self::achat('2'), self::achat('3', type: 'Coupon')]));
    }

    #[TestDox('RG-03 — Opération invalide sur la première opération : « ligne 2 du fichier »')]
    public function testRG03PremiereOperationInvalide(): void
    {
        $this->expectExceptionMessageIsOrContains('Import refusé : ligne 2 du fichier, ');

        new LecteurExportCourtier()->lire(Classeur::operations([self::achat('1', isin: ''), self::achat('2')]));
    }

    #[TestDox('RG-03 — Plusieurs opérations invalides : seule la première est citée')]
    public function testRG03SeuleLaPremiereInvalideEstCitee(): void
    {
        $this->expectExceptionMessageIs('Import refusé : ligne 3 du fichier, code ISIN manquant. Aucune opération n\'a été importée.');

        new LecteurExportCourtier()->lire(Classeur::operations([self::achat('1'), self::achat('2', isin: ''), self::achat('3', type: 'Coupon')]));
    }

    #[TestDox('RG-20 — Fichier de 10 000 lignes exactement (en-tête compris) accepté ; 10 001 lignes refusé')]
    public function testRG20NombreDeLignes(): void
    {
        $lignes = array_map(static fn (int $i): array => self::achat((string) $i), range(1, 9_999));

        self::assertCount(9_999, new LecteurExportCourtier()->lire(Classeur::operations($lignes))->operations);

        $lignes[] = self::achat('10000');
        $this->expectExceptionMessageIs(ImportRefuse::FICHIER_TROP_VOLUMINEUX);
        new LecteurExportCourtier()->lire(Classeur::operations($lignes));
    }

    #[TestDox('RG-20 — Fichier de 2 097 152 octets accepté ; 2 097 153 octets refusé')]
    public function testRG20Taille(): void
    {
        $valide = Classeur::operations([self::achat('1')]);

        self::assertCount(1, new LecteurExportCourtier()->lire(Classeur::aLaTaille($valide, 2_097_152))->operations);

        $this->expectExceptionMessageIs(ImportRefuse::FICHIER_TROP_VOLUMINEUX);
        new LecteurExportCourtier()->lire(Classeur::aLaTaille($valide, 2_097_153));
    }

    #[TestDox('RG-20 — Fichier trop volumineux refusé avant toute vérification de son contenu')]
    public function testRG20RefuseAvantLeContenu(): void
    {
        $this->expectExceptionMessageIs(ImportRefuse::FICHIER_TROP_VOLUMINEUX);

        new LecteurExportCourtier()->lire(Classeur::fichierBrut(str_repeat('x', 2_097_153), '.xlsx'));
    }

    #[TestDox('RG-20 — Fichier de 10 001 lignes au contenu invalide : refusé pour son volume')]
    public function testRG20LignesAvantLeContenu(): void
    {
        $lignes = array_map(static fn (int $i): array => self::achat((string) $i, type: 'Coupon'), range(1, 10_000));

        $this->expectExceptionMessageIs(ImportRefuse::FICHIER_TROP_VOLUMINEUX);
        new LecteurExportCourtier()->lire(Classeur::operations($lignes));
    }

    #[TestDox('RG-20 — Fichier refusé pour ses 10 001 lignes : il n\'est plus ouvert, on peut le renommer aussitôt (Windows)')]
    public function testRG20FichierLibereApresLeRefus(): void
    {
        $lignes = array_map(static fn (int $i): array => self::achat((string) $i), range(1, 10_000));
        $chemin = Classeur::operations($lignes);

        try {
            new LecteurExportCourtier()->lire($chemin);
            self::fail('Le fichier de 10 001 lignes doit être refusé.');
        } catch (ImportRefuse) {
        }

        $renomme = $chemin.'.refuse';
        self::assertTrue(rename($chemin, $renomme), 'Le fichier refusé est encore ouvert.');
        self::assertTrue(unlink($renomme));
    }

    /**
     * @param list<string> $entetes
     * @param list<mixed>  $ligne
     */
    #[TestDox('RG-06 — Chaque export accepté avec chacune des deux colonnes de montant, mêmes montants')]
    #[DataProvider('exportsAvecChaqueColonne')]
    public function testRG06ChaqueExportAvecChaqueColonne(array $entetes, array $ligne, string $montantAttendu): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::creer($entetes, [$ligne]));

        self::assertSame($montantAttendu, $export->operations[0]->montantEur?->value);
    }

    /**
     * @return iterable<string, array{list<string>, list<mixed>, string}>
     */
    public static function exportsAvecChaqueColonne(): iterable
    {
        yield 'RG-06 — Opérations, « Quantité (EUR) »' => [Classeur::ENTETES_OPERATIONS, self::achat('1'), '-151.00'];
        yield 'RG-06 — Opérations, « Montant comptabilisé (EUR) »' => [Classeur::ENTETES_OPERATIONS_PEA, self::achat('1'), '-151.00'];
        yield 'RG-06 — Opérations sur titres, « Quantité (EUR) »' => [Classeur::ENTETES_TITRES, self::dividende(), '10.00'];
        yield 'RG-06 — Opérations sur titres, « Montant comptabilisé (EUR) »' => [Classeur::ENTETES_TITRES_PEA, self::dividende(), '10.00'];
    }

    #[TestDox('RG-06 — Export « Opérations » du PEA, en-têtes réels complets : montant lu dans « Montant comptabilisé (EUR) »')]
    public function testRG06EnTetesReelsOperationsPea(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::creer(
            ['ID client', 'Date d\'opération', 'Date de valeur', 'Instrument ', 'Code ISIN de l\'instrument', 'Devise de l\'instrument', 'Description de la place boursière', 'Symbole', 'Produit', 'Achat/Vente', 'Ouv./Clôture', 'Quantité', 'Cours', 'Valeur négociée', 'Compte ID', 'Ordre ID ', 'ID d\'opération', 'Taux de change', 'Montant comptabilisé (EUR)', 'B/P réalisés (EUR)', 'Coût total (EUR)', 'De dérivés', 'Type d\'actif sous-jacent'],
            [['0', new \DateTimeImmutable('2021-01-05'), new \DateTimeImmutable('2021-01-07'), 'Air Liquide SA', self::ISIN, 'EUR', 'Euronext Paris', 'AI:xpar', 'Actions', 'Acheter', 'Ouverture', 1, '150.00 EUR', -150.0, '0', '555', '1001', 1, -151.0, 0, 151.0, 'Non', '']],
        ));

        self::assertSame(TypeImport::Operations, $export->type);
        self::assertSame('-151.00', $export->operations[0]->montantEur?->value);
        self::assertSame('Air Liquide SA', $export->operations[0]->instrument);
        self::assertSame('1001', $export->operations[0]->idCourtier);
    }

    #[TestDox('RG-06 — Export « Opérations sur titres » du PEA, en-têtes réels complets : montant lu dans « Montant comptabilisé (EUR) »')]
    public function testRG06EnTetesReelsOperationsSurTitresPea(): void
    {
        $export = new LecteurExportCourtier()->lire(Classeur::creer(
            ['ID client', 'Instrument', 'Code ISIN de l\'instrument', 'Devise de l\'instrument', 'Description de la place boursière', 'Symbole', 'Date de paiement', 'Événement', 'Devise', 'Taux de change', 'Montant dividende (EUR)', 'Total taxes (EUR)', 'Montant comptabilisé (EUR)'],
            [['0', 'Air Liquide SA', self::ISIN, 'EUR', 'Euronext Paris', 'AI:xpar', new \DateTimeImmutable('2022-05-10'), 'Dividende en espèces', 'EUR', 1, 120.0, -19.2, 100.8]],
        ));

        self::assertSame(TypeImport::OperationsSurTitres, $export->type);
        self::assertSame('100.80', $export->operations[0]->montantEur?->value);
    }

    /**
     * @param list<string> $entetes
     * @param list<mixed>  $ligne
     */
    #[TestDox('RG-214 — Export avec les deux colonnes de montant : refusé, même si l\'une est vide ou si les montants sont égaux')]
    #[DataProvider('exportsAvecLesDeuxColonnes')]
    public function testRG214DeuxColonnesDeMontant(array $entetes, array $ligne): void
    {
        $this->expectExceptionObject(ImportRefuse::deuxColonnesDeMontant());

        new LecteurExportCourtier()->lire(Classeur::creer($entetes, [$ligne]));
    }

    /**
     * @return iterable<string, array{list<string>, list<mixed>}>
     */
    public static function exportsAvecLesDeuxColonnes(): iterable
    {
        $exports = [
            'Opérations' => [Classeur::ENTETES_OPERATIONS, self::achat('1', montant: -151.0), -151.0],
            'Opérations sur titres' => [Classeur::ENTETES_TITRES, self::dividende(), 10],
        ];
        foreach ($exports as $nom => [$entetes, $ligne, $montant]) {
            $entetes = [...$entetes, 'Montant comptabilisé (EUR)'];
            $sansMontant = \array_slice($ligne, 0, -1);
            yield \sprintf('RG-214 — %s, montants égaux', $nom) => [$entetes, [...$ligne, $montant]];
            yield \sprintf('RG-214 — %s, montants différents', $nom) => [$entetes, [...$ligne, 1]];
            yield \sprintf('RG-214 — %s, « Montant comptabilisé (EUR) » vide', $nom) => [$entetes, [...$ligne, '']];
            yield \sprintf('RG-214 — %s, « Quantité (EUR) » vide', $nom) => [$entetes, [...$sansMontant, '', $montant]];
        }
    }

    /**
     * @param list<string> $entetes
     */
    #[TestDox('RG-214 / RG-02 — Deux colonnes de montant mais une autre colonne requise manquante : « Fichier non reconnu »')]
    #[DataProvider('exportsSansColonneRequise')]
    public function testRG214ColonneRequiseManquante(array $entetes): void
    {
        $this->expectExceptionObject(ImportRefuse::fichierNonReconnu());

        new LecteurExportCourtier()->lire(Classeur::creer([...$entetes, 'Montant comptabilisé (EUR)'], []));
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function exportsSansColonneRequise(): iterable
    {
        yield 'RG-214 — Opérations sans « Symbole »' => [array_values(array_diff(Classeur::ENTETES_OPERATIONS, ['Symbole']))];
        yield 'RG-214 — Opérations sur titres sans « Événement »' => [array_values(array_diff(Classeur::ENTETES_TITRES, ['Événement']))];
    }

    /**
     * @param list<string> $entetes
     */
    #[TestDox('RG-02 — Aucune des deux colonnes de montant : « Fichier non reconnu »')]
    #[DataProvider('exportsSansMontant')]
    public function testRG02AucuneColonneDeMontant(array $entetes): void
    {
        $this->expectExceptionObject(ImportRefuse::fichierNonReconnu());

        new LecteurExportCourtier()->lire(Classeur::creer($entetes, []));
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function exportsSansMontant(): iterable
    {
        yield 'RG-02 — Opérations' => [\array_slice(Classeur::ENTETES_OPERATIONS, 0, -1)];
        yield 'RG-02 — Opérations sur titres' => [\array_slice(Classeur::ENTETES_TITRES, 0, -1)];
    }

    /**
     * @param list<string> $entetes
     * @param list<mixed>  $ligne
     */
    #[TestDox('RG-21 — Montant absent ou illisible dans « Montant comptabilisé (EUR) » : « montant en euros manquant »')]
    #[DataProvider('montantsComptabilisesInvalides')]
    public function testRG21MontantComptabiliseInvalide(array $entetes, array $ligne): void
    {
        $this->expectExceptionMessageIs('Import refusé : ligne 2 du fichier, montant en euros manquant. Aucune opération n\'a été importée.');

        new LecteurExportCourtier()->lire(Classeur::creer($entetes, [$ligne]));
    }

    /**
     * @return iterable<string, array{list<string>, list<mixed>}>
     */
    public static function montantsComptabilisesInvalides(): iterable
    {
        foreach (['vide' => '', '« - »' => '-', '« abc »' => 'abc'] as $cas => $montant) {
            yield \sprintf('RG-21 — achat au montant %s', $cas) => [Classeur::ENTETES_OPERATIONS_PEA, self::achat('1', montant: $montant)];
            yield \sprintf('RG-21 — dividende au montant %s', $cas) => [Classeur::ENTETES_TITRES_PEA, Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', $montant)];
        }
    }

    /**
     * @return list<mixed>
     */
    private static function achat(string $id, string $type = 'Acheter', string $isin = self::ISIN, string $date = '05/01/2021', int|float|string $quantite = 1, string $cours = '150.00 EUR', int|float|string $montant = -151.0, string $instrument = 'Air Liquide SA', string $symbole = 'AI:xpar'): array
    {
        return Classeur::operation($id, $date, $instrument, $symbole, $isin, 'EUR', $type, $quantite, $cours, $montant);
    }

    /**
     * @return list<mixed>
     */
    private static function dividende(): array
    {
        return Classeur::titre('10/05/2022', 'Air Liquide SA', 'AI:xpar', self::ISIN, 'Dividende en espèces', 10);
    }
}
