<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\FluxRetenu;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Flux retenus pour le calcul (RG-90).
 */
final class FluxRetenuTest extends TestCase
{
    /**
     * @param list<FluxRetenu> $flux
     *
     * @return list<array{?string, string, ?string}>
     */
    private static function lire(array $flux): array
    {
        return array_map(static fn (FluxRetenu $f): array => [$f->date?->format('Y-m-d'), $f->libelle, $f->montant?->value], $flux);
    }

    #[TestDox('RG-90 — Ordre par date ; même date : achats et transferts, ventes, dividendes ; « Valeur actuelle » en dernier ; division absente')]
    public function testRG90Ordre(): void
    {
        $ligne = F::ligne();
        $flux = FluxRetenu::depuis([
            F::dividende($ligne, '2025-03-01', '5'),
            F::vente($ligne, '2025-03-01', '1', '20'),
            F::division($ligne, '2025-03-01', '2'),
            F::transfert($ligne, '2025-03-01', '1', '-10'),
            F::achat($ligne, '2025-01-01', '2', '-30'),
            F::achat($ligne, '2025-03-01', '1', '-12'),
        ], true, F::nombre('50'), new \DateTimeImmutable('2025-12-01'));

        self::assertSame([
            ['2025-01-01', 'Achat', '-30.00'],
            ['2025-03-01', 'Transfert entrant', '-10.00'],
            ['2025-03-01', 'Achat', '-12.00'],
            ['2025-03-01', 'Vente', '20.00'],
            ['2025-03-01', 'Dividende', '5.00'],
            ['2025-12-01', 'Valeur actuelle', '50'],
        ], self::lire($flux));
    }

    #[TestDox('RG-90 — Ligne détenue sans valeur actuelle : « Valeur actuelle » sans date ni montant')]
    public function testRG90SansValeurActuelle(): void
    {
        $flux = FluxRetenu::depuis([F::achat(F::ligne(), '2025-01-01', '2', '-30')], true, null, null);

        self::assertSame([['2025-01-01', 'Achat', '-30.00'], [null, 'Valeur actuelle', null]], self::lire($flux));
    }

    #[TestDox('RG-90 — Ligne soldée : pas de ligne « Valeur actuelle »')]
    public function testRG90LigneSoldee(): void
    {
        $flux = FluxRetenu::depuis([F::achat(F::ligne(), '2025-01-01', '2', '-30')], false, null, null);

        self::assertSame([['2025-01-01', 'Achat', '-30.00']], self::lire($flux));
    }

    #[TestDox('RG-90 — Valeur actuelle datée du dernier flux quand le cours est plus ancien (RG-11)')]
    public function testRG90ValeurActuelleDateeDuDernierFlux(): void
    {
        // La date et le montant viennent de RG-11 (CalculPerformance) : le flux les reprend tels quels.
        $flux = FluxRetenu::depuis([F::achat(F::ligne(), '2026-12-01', '1', '-100')], true, F::nombre('100'), new \DateTimeImmutable('2026-12-01'));

        self::assertSame('2026-12-01', self::lire($flux)[1][0]);
    }
}
