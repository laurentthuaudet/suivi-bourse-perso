<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PlacementCw8;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PlacementCw8Test extends TestCase
{
    #[TestDox('RG-101 — Achat de 1 000 € à 500 € puis dividende de 60 € à 600 € : 2 parts puis 1,9 part')]
    public function testRG101AchatPuisDividende(): void
    {
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '600']);

        $placement = PlacementCw8::depuis([self::flux('2025-01-02', '-1000'), self::flux('2025-06-02', '60')], $serie);

        self::assertSame('1.9', rtrim($placement->parts->value, '0'));
        self::assertNull($placement->sansCours);
    }

    #[TestDox('RG-101 — Flux un samedi : parts au cours du vendredi ; vente supérieure aux parts : solde négatif')]
    public function testRG101SamediEtPartsNegatives(): void
    {
        $serie = F::serieCw8(['2025-01-31' => '100', '2025-02-03' => '110']);

        $placement = PlacementCw8::depuis([self::flux('2025-02-01', '-1000'), self::flux('2025-02-03', '1650')], $serie);

        // 10 parts achetées à 100 €, puis 1 650 / 110 = 15 parts vendues : solde de -5 parts.
        self::assertSame(0, $placement->parts->compare('-5'));
    }

    #[TestDox('RG-104 — Flux sans cours du CW8 (avant l\'historique) : ignoré dans les parts, plus ancien jour sans cours retenu')]
    public function testRG104FluxSansCours(): void
    {
        $serie = F::serieCw8(['2025-01-02' => '100']);

        $placement = PlacementCw8::depuis([self::flux('2024-06-01', '-500'), self::flux('2024-03-01', '-500'), self::flux('2025-01-02', '-1000')], $serie);

        self::assertSame('2024-03-01', $placement->sansCours?->format('Y-m-d'));
        self::assertSame(0, $placement->parts->compare('10'));
    }

    #[TestDox('RG-101 — Aucun flux : aucune part, aucun jour sans cours')]
    public function testRG101SansFlux(): void
    {
        $placement = PlacementCw8::depuis([], F::serieCw8(['2025-01-02' => '100']));

        self::assertSame(0, $placement->parts->compare('0'));
        self::assertNull($placement->sansCours);
    }

    private static function flux(string $jour, string $montant): Flux
    {
        return new Flux(new \DateTimeImmutable($jour), F::nombre($montant));
    }
}
