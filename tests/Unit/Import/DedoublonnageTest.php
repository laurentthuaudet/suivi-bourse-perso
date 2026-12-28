<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Enum\TypeOperation;
use App\Import\Dedoublonnage;
use App\Import\OperationLue;
use App\Repository\OperationRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Partition des opérations d'un fichier en nouvelles et ignorées (RG-04, RG-134) ; la logique de RG-04 est inchangée,
 * chaque opération écartée est désormais rangée parmi les ignorées.
 */
final class DedoublonnageTest extends TestCase
{
    private const string SANOFI = 'FR0000120578';

    /**
     * @param list<string>                        $dejaConnus ID d'opération déjà importés (autres imports ou fichiers précédents de l'envoi, RG-54)
     * @param list<array{ligne: int, id: string}> $fichier    opérations du fichier : numéro de ligne et ID d'opération
     * @param list<int>                           $nouvelles  lignes attendues parmi les nouvelles
     * @param list<int>                           $ignorees   lignes attendues parmi les ignorées
     */
    #[DataProvider('exportsOperations')]
    #[TestDox('RG-134 — Export « Opérations » : chaque opération écartée par RG-04 est rangée parmi les ignorées')]
    public function testRG134PartitionDesOperations(array $dejaConnus, array $fichier, array $nouvelles, array $ignorees): void
    {
        $operations = $this->createStub(OperationRepository::class);
        $operations->method('idsCourtierExistants')->willReturn($dejaConnus);
        $lues = array_map(static fn (array $o): OperationLue => self::lue($o['ligne'], $o['id']), $fichier);

        $partition = new Dedoublonnage($operations)->operations($lues);

        self::assertSame($nouvelles, array_map(static fn (OperationLue $o): int => $o->ligneFichier, $partition->nouvelles));
        self::assertSame($ignorees, array_map(static fn (OperationLue $o): int => $o->ligneFichier, $partition->ignorees));
        self::assertCount(\count($lues), [...$partition->nouvelles, ...$partition->ignorees], 'Nouvelles + ignorées = opérations du fichier.');
    }

    /**
     * @return iterable<string, array{list<string>, list<array{ligne: int, id: string}>, list<int>, list<int>}>
     */
    public static function exportsOperations(): iterable
    {
        yield 'RG-134 — ID déjà connu (autre import) : ignorée' => [['A1'], [['ligne' => 2, 'id' => 'A1'], ['ligne' => 3, 'id' => 'A2']], [3], [2]];
        yield 'RG-134 — ID en double plus haut dans le même fichier : la seconde est ignorée' => [[], [['ligne' => 2, 'id' => 'A1'], ['ligne' => 3, 'id' => 'A1']], [2], [3]];
        yield 'RG-134 — ID importé par un fichier précédent du même envoi (RG-54) : ignorée' => [['P1', 'P2'], [['ligne' => 2, 'id' => 'P1'], ['ligne' => 3, 'id' => 'P2'], ['ligne' => 4, 'id' => 'N1']], [4], [2, 3]];
        yield 'RG-134 — fichier entièrement déjà présent : tout est ignoré' => [['A1', 'A2'], [['ligne' => 2, 'id' => 'A1'], ['ligne' => 3, 'id' => 'A2']], [], [2, 3]];
        yield 'RG-134 — fichier entièrement nouveau : rien d\'ignoré' => [[], [['ligne' => 2, 'id' => 'A1'], ['ligne' => 3, 'id' => 'A2']], [2, 3], []];
        yield 'RG-134 — fichier vide' => [[], [], [], []];
    }

    /**
     * @param list<array{date: string, isin: string, type: string, montant: numeric-string|null, nombre: int}> $dejaImportees
     * @param list<array{ligne: int, type: TypeOperation, date: string, montant: ?string}>                     $fichier
     * @param list<int>                                                                                        $nouvelles
     * @param list<int>                                                                                        $ignorees
     */
    #[DataProvider('exportsSurTitres')]
    #[TestDox('RG-134 — Export « Opérations sur titres » : le surnombre d\'opérations identiques est importé, le reste ignoré (RG-04)')]
    public function testRG134PartitionDesOperationsSurTitres(array $dejaImportees, array $fichier, array $nouvelles, array $ignorees): void
    {
        $operations = $this->createStub(OperationRepository::class);
        $operations->method('operationsSurTitres')->willReturn($dejaImportees);
        $lues = array_map(static fn (array $o): OperationLue => new OperationLue(
            $o['ligne'],
            $o['type'],
            new \DateTimeImmutable($o['date']),
            self::SANOFI,
            'Sanofi',
            null,
            null,
            null,
            null,
            null,
            null === $o['montant'] ? null : F::nombre($o['montant']),
        ), $fichier);

        $partition = new Dedoublonnage($operations)->operationsSurTitres($lues);

        self::assertSame($nouvelles, array_map(static fn (OperationLue $o): int => $o->ligneFichier, $partition->nouvelles));
        self::assertSame($ignorees, array_map(static fn (OperationLue $o): int => $o->ligneFichier, $partition->ignorees));
    }

    /**
     * @return iterable<string, array{list<array{date: string, isin: string, type: string, montant: numeric-string|null, nombre: int}>, list<array{ligne: int, type: TypeOperation, date: string, montant: ?string}>, list<int>, list<int>}>
     */
    public static function exportsSurTitres(): iterable
    {
        $dividende = ['date' => '2022-05-10', 'isin' => self::SANOFI, 'type' => 'dividende', 'montant' => '100.80', 'nombre' => 1];

        yield 'RG-134 — 2 dividendes identiques dont 1 déjà présent : 1 importé, 1 ignoré' => [
            [$dividende],
            [['ligne' => 2, 'type' => TypeOperation::Dividende, 'date' => '2022-05-10', 'montant' => '100.80'], ['ligne' => 3, 'type' => TypeOperation::Dividende, 'date' => '2022-05-10', 'montant' => '100.80']],
            [3],
            [2],
        ];
        yield 'RG-134 — division d\'actions déjà présente : ignorée' => [
            [['date' => '2024-06-10', 'isin' => self::SANOFI, 'type' => 'division', 'montant' => null, 'nombre' => 1]],
            [['ligne' => 2, 'type' => TypeOperation::Division, 'date' => '2024-06-10', 'montant' => null]],
            [],
            [2],
        ];
        $lue = static fn (int $ligne, TypeOperation $type, ?string $montant): array => ['ligne' => $ligne, 'type' => $type, 'date' => '2025-06-12', 'montant' => $montant];

        yield 'RG-04 — même date et montant, noms différents : deux opérations' => [
            [self::dejaImportee('dividende', '5.00')],
            [$lue(2, TypeOperation::DividendeOptionnel, '5.00'), $lue(3, TypeOperation::Dividende, '5.00')],
            [2],
            [3],
        ];
        yield 'RG-04 — montants différents, opposés compris : distinctes' => [
            [self::dejaImportee('capital_rembourse', '5.00')],
            [$lue(2, TypeOperation::RemboursementCapital, '-5.00'), $lue(3, TypeOperation::RemboursementCapital, '6.00')],
            [2, 3],
            [],
        ];
        yield 'RG-04 — événement de titres sans montant : identiques' => [
            [self::dejaImportee('fusion', null)],
            [$lue(2, TypeOperation::Fusion, null), $lue(3, TypeOperation::Fusion, null)],
            [3],
            [2],
        ];
        yield 'RG-134 — dividende d\'un autre montant : importé' => [
            [$dividende],
            [['ligne' => 2, 'type' => TypeOperation::Dividende, 'date' => '2022-05-10', 'montant' => '90.00']],
            [2],
            [],
        ];
        yield 'RG-134 — rien d\'importé avant : tout est nouveau' => [
            [],
            [['ligne' => 2, 'type' => TypeOperation::Dividende, 'date' => '2022-05-10', 'montant' => '100.80'], ['ligne' => 3, 'type' => TypeOperation::Dividende, 'date' => '2022-05-10', 'montant' => '100.80']],
            [2, 3],
            [],
        ];
    }

    /**
     * @param numeric-string|null $montant
     *
     * @return array{date: string, isin: string, type: string, montant: numeric-string|null, nombre: int}
     */
    private static function dejaImportee(string $type, ?string $montant): array
    {
        return ['date' => '2025-06-12', 'isin' => self::SANOFI, 'type' => $type, 'montant' => $montant, 'nombre' => 1];
    }

    private static function lue(int $ligne, string $id): OperationLue
    {
        return new OperationLue($ligne, TypeOperation::Achat, new \DateTimeImmutable('2021-01-05'), self::SANOFI, 'Sanofi', null, $id, F::nombre('1'), F::nombre('10'), 'EUR', F::nombre('-10'));
    }
}
