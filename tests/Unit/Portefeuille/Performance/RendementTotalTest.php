<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\RendementTotal;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Rendement total d'une ligne (RG-85).
 */
final class RendementTotalTest extends TestCase
{
    #[TestDox('RG-85 — Rendement total = gain ÷ total investi, au centième de point')]
    #[DataProvider('rendements')]
    public function testRG85Rendement(?string $gain, string $totalInvesti, ?string $attendu): void
    {
        $rendement = RendementTotal::calculer(null === $gain ? null : F::nombre($gain), F::nombre($totalInvesti));

        self::assertSame($attendu, $rendement?->value);
    }

    /**
     * @return iterable<string, array{?string, string, ?string}>
     */
    public static function rendements(): iterable
    {
        yield 'RG-85 — LVMH : 226 sur 1 200' => ['226', '1200', '18.83'];
        yield 'RG-85 — rachat après vente : 300 sur 2 000' => ['300', '2000', '15.00'];
        yield 'RG-85 — gain négatif : -150 sur 1 000' => ['-150', '1000', '-15.00'];
        yield 'RG-85 — gain nul' => ['0', '1000', '0.00'];
        yield 'RG-85 — total investi nul : « — »' => ['100', '0', null];
        yield 'RG-85 — gain « — » : « — »' => [null, '1000', null];
        yield 'RG-85 — moitié arrondie à l\'écart de zéro (positif)' => ['1.25', '1000', '0.13'];
        yield 'RG-85 — moitié arrondie à l\'écart de zéro (négatif)' => ['-1.25', '1000', '-0.13'];
    }
}
