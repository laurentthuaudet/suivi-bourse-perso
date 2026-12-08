<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Portefeuille\Detention\QuantiteDetenue;
use App\Tests\Support\Fabrique as F;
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

        self::assertTrue(QuantiteDetenue::calculer([$achat])->estDetenue());
        self::assertFalse(QuantiteDetenue::calculer([$achat, $vente])->estDetenue());
        self::assertTrue(QuantiteDetenue::calculer([$achat, $vente, $rachat])->estDetenue());
        self::assertFalse(QuantiteDetenue::calculer([])->estDetenue());
    }
}
