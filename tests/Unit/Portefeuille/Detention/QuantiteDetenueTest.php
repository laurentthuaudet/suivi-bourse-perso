<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class QuantiteDetenueTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function quantites(): iterable
    {
        yield 'RG-10 — quantité positive : détenue' => ['5', true];
        yield 'RG-10 — très petite quantité positive : détenue' => ['0.000001', true];
        yield 'RG-10 — quantité nulle : soldée' => ['0', false];
        yield 'RG-10 — quantité négative : soldée' => ['-3', false];
    }

    #[TestDox('RG-10 / RG-153 — Détenue si la quantité détenue est strictement positive : une seule définition')]
    #[DataProvider('quantites')]
    public function testRG10EstDetenue(string $quantite, bool $detenue): void
    {
        self::assertSame($detenue, QuantiteDetenue::estStrictementPositive(F::nombre($quantite)));
    }

    #[TestDox('RG-153 — QuantiteDetenue::estDetenue : achat puis vente totale soldée, rachat ensuite détenue')]
    public function testRG153EstDetenueSurLesOperations(): void
    {
        $ligne = F::ligne();
        $achat = F::achat($ligne, '2026-01-05', '5', '-500');
        $vente = F::vente($ligne, '2026-02-05', '5', '600');
        $rachat = F::achat($ligne, '2026-03-05', '2', '-200');

        self::assertTrue(QuantiteDetenue::depuis(ParcoursQuantites::parcourir([$achat]))->estDetenue());
        self::assertFalse(QuantiteDetenue::depuis(ParcoursQuantites::parcourir([$achat, $vente]))->estDetenue());
        self::assertTrue(QuantiteDetenue::depuis(ParcoursQuantites::parcourir([$achat, $vente, $rachat]))->estDetenue());
        self::assertFalse(QuantiteDetenue::depuis(ParcoursQuantites::parcourir([]))->estDetenue());
    }

    /**
     * @return iterable<string, array{list<array{string, string, string, string}>, array<string, string>}>
     */
    public static function quantitesParJour(): iterable
    {
        // Opérations [type, date, quantité, montant ou ratio] ; quantité attendue à la fin de chaque jour d'opération.
        yield 'RG-177 — achat puis vente partielle' => [[['achat', '2025-01-02', '10', '-1000'], ['vente', '2025-03-03', '4', '600']], ['2025-01-02' => '10', '2025-03-03' => '6']];
        yield 'RG-177 — achat et vente le même jour : quantité en fin de jour' => [[['achat', '2025-01-02', '10', '-1000'], ['vente', '2025-01-02', '3', '300']], ['2025-01-02' => '7']];
        yield 'RG-177 — vente totale puis rachat' => [[['achat', '2021-01-05', '5', '-500'], ['vente', '2024-03-01', '5', '700'], ['achat', '2026-06-01', '2', '-300']], ['2021-01-05' => '5', '2024-03-01' => '0', '2026-06-01' => '2']];
        yield 'RG-177 — transfert entrant compté comme un achat' => [[['transfert', '2025-01-02', '10', '-1000']], ['2025-01-02' => '10']];
        yield 'RG-177 — dividende : quantité inchangée' => [[['achat', '2025-01-02', '10', '-1000'], ['dividende', '2025-02-02', '', '20']], ['2025-01-02' => '10', '2025-02-02' => '10']];
        yield 'RG-177 / RG-09 — division de ratio 10 : quantité multipliée le jour de la division' => [[['achat', '2024-01-02', '5', '-500'], ['division', '2024-06-10', '', '10']], ['2024-01-02' => '5', '2024-06-10' => '50']];
        yield 'RG-177 / RG-09 — achat daté du jour d\'une division : quantité non multipliée' => [[['achat', '2024-01-02', '5', '-500'], ['achat', '2024-06-10', '2', '-200'], ['division', '2024-06-10', '', '10']], ['2024-01-02' => '5', '2024-06-10' => '52']];
        yield 'RG-177 / RG-87 — ventes supérieures aux achats : quantité négative (ramenée à zéro par l\'appelant)' => [[['achat', '2025-01-02', '2', '-200'], ['vente', '2025-02-02', '5', '500']], ['2025-01-02' => '2', '2025-02-02' => '-3']];
    }

    /**
     * @param list<array{string, string, string, string}> $definitions
     * @param array<string, string>                       $attendu
     */
    #[DataProvider('quantitesParJour')]
    #[TestDox('RG-177 / RG-09 — Quantité détenue à la fin de chaque jour d\'opération')]
    public function testRG177QuantiteParJour(array $definitions, array $attendu): void
    {
        $ligne = F::ligne();
        $operations = array_map(static fn (array $d): Operation => match ($d[0]) {
            'achat' => F::achat($ligne, $d[1], $d[2], $d[3]),
            'vente' => F::vente($ligne, $d[1], $d[2], $d[3]),
            'transfert' => F::transfert($ligne, $d[1], $d[2], $d[3]),
            'dividende' => F::dividende($ligne, $d[1], $d[3]),
            default => F::division($ligne, $d[1], $d[3]),
        }, $definitions);

        $parJour = ParcoursQuantites::parcourir($operations)->quantitesParJour();

        self::assertSame($attendu, array_map(static fn (Number $q): string => Decimal::compact($q), $parJour));
        self::assertSame(0, QuantiteDetenue::depuis(ParcoursQuantites::parcourir($operations))->quantite->compare(array_last($parJour) ?? throw new \LogicException('Aucune quantité.')));
    }

    #[TestDox('RG-177 — Sans opération : aucune quantité par jour')]
    public function testRG177SansOperation(): void
    {
        self::assertSame([], ParcoursQuantites::parcourir([])->quantitesParJour());
    }
}
