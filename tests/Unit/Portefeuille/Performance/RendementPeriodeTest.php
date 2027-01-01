<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\RendementPeriode;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Performance\Xirr;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Rendement de la période du portefeuille (RG-287) et comparaison au CW8 sur une période (RG-289), valeurs attendues calculées à la main.
 */
final class RendementPeriodeTest extends TestPeriode
{
    /** Un centième de point. */
    private const float ECART_ADMIS = 0.0001;

    /**
     * @param list<array{string, string}> $flux date et montant
     */
    #[DataProvider('rendements')]
    #[TestDox('RG-287 — Rendement de la période')]
    public function testRG287Rendement(array $flux, ?float $attendu): void
    {
        $rendement = RendementPeriode::calculer(self::liste($flux));

        if (null === $attendu) {
            self::assertNull($rendement);
        } else {
            self::assertEqualsWithDelta($attendu, $rendement, self::ECART_ADMIS);
        }
    }

    /**
     * @return iterable<string, array{list<array{string, string}>, float|null}>
     */
    public static function rendements(): iterable
    {
        yield 'scénario : argent replacé pendant la période' => [[
            ['2026-01-01', '-10000'], ['2026-04-01', '5000'], ['2026-04-01', '-5000'], ['2026-07-01', '11000'],
        ], 0.10];
        // Avec v = (1 + R)^(−1/2) : 2 100 v² − 1 000 v − 1 000 = 0.
        yield 'trois flux à mi-durée' => [
            [['2026-01-01', '-1000'], ['2026-02-20', '-1000'], ['2026-04-11', '2100']],
            ((1000 + sqrt(1000 ** 2 + 4 * 2100 * 1000)) / (2 * 2100)) ** -2 - 1,
        ];
        yield 'CL-58 : 365 jours, égal à la performance annualisée' => [[['2025-12-01', '-1000'], ['2026-12-01', '1100']], 0.10];
        yield 'CL-59 : trois jours, sans performance annualisée' => [[['2026-03-02', '-1000'], ['2026-03-05', '890']], -0.11];
        yield 'CL-60 : tous les flux le même jour' => [[['2026-03-02', '-1000'], ['2026-03-02', '1100']], null];
        yield 'CL-61 : perte totale, tous de même signe' => [[['2026-01-01', '-1000'], ['2026-06-01', '0']], null];
        yield 'CL-62 : achetée puis vendue, jusqu\'au dernier flux' => [[['2026-01-01', '-1000'], ['2026-04-01', '1050']], 0.05];
        yield 'aucun flux' => [[], null];
    }

    #[TestDox('RG-287 — CL-58, CL-59 : la performance annualisée est la même sur 365 jours, et sans solution sur trois jours')]
    public function testRG287PerformanceAnnualisee(): void
    {
        self::assertEqualsWithDelta(0.10, Xirr::calculer(self::liste([['2025-12-01', '-1000'], ['2026-12-01', '1100']])), self::ECART_ADMIS);
        self::assertNull(Xirr::calculer(self::liste([['2026-03-02', '-1000'], ['2026-03-05', '890']])));
    }

    /**
     * Une ligne détenue depuis 2024 : 10 actions, valant dix fois `$debutLigne` au début de la période et dix fois `$finLigne` à sa fin.
     *
     * @param array<string, string> $cw8
     */
    #[DataProvider('comparaisons')]
    #[TestDox('RG-289 — Rendement du CW8 sur la période')]
    public function testRG289RendementCw8(string $cas, array $cw8, ?float $rendement, ?float $ecart, bool $annualisee, ?string $sansCours): void
    {
        $resultat = self::comparaison($cas, $cw8);

        if (null === $rendement) {
            self::assertNull($resultat->rendement);
            self::assertNull($resultat->ecartRendement);
        } else {
            self::assertEqualsWithDelta($rendement, $resultat->rendement, self::ECART_ADMIS);
            self::assertEqualsWithDelta($ecart, $resultat->ecartRendement, self::ECART_ADMIS * 100);
        }
        self::assertSame($annualisee, null !== $resultat->performance);
        self::assertSame($sansCours, $resultat->jourSansCours?->format('Y-m-d'));
    }

    /**
     * @return iterable<string, array{string, array<string, string>, float|null, float|null, bool, string|null}>
     */
    public static function comparaisons(): iterable
    {
        yield 'scénario : un mois' => ['un mois', ['2026-11-01' => '500', '2026-12-01' => '510'], 0.02, 1.0, true, null];
        // 2 parts achetées 500,00 € (dernier jour coté avant le début), valant 1 050,00 €.
        yield 'CL-70 : la valeur au début achète des parts' => ['un an', ['2025-11-28' => '500', '2026-12-01' => '525'], 0.05, 5.0, true, null];
        // 2 parts − 1 050 / 550 = 1/11 de part, valorisée 50,00 € au jour de la vente : gain 100,00 € pour 1 000,00 €.
        yield 'CL-71 : non détenue à la fin, au dernier flux' => ['vendue', ['2025-12-01' => '500', '2026-06-01' => '550', '2026-12-01' => '900'], 0.10, -5.0, true, null];
        yield 'CL-73 : période d\'un jour' => ['un jour', ['2026-12-01' => '510'], 0.0, 0.0, false, null];
        yield 'CL-73 : sans solution annualisée' => ['trois jours', ['2026-03-02' => '500', '2026-03-05' => '510'], 0.02, -13.0, false, null];
        yield 'CL-75 : premier cours du CW8 après le début' => ['un mois', ['2026-11-02' => '500', '2026-12-01' => '510'], null, null, false, '2026-11-01'];
        yield 'CL-76 : écart nul' => ['un mois', ['2026-11-01' => '500', '2026-12-01' => '515'], 0.03, 0.0, true, null];
    }

    /**
     * @param array<string, string> $cw8
     */
    private static function comparaison(string $cas, array $cw8): ResultatCw8
    {
        [$periode, $debut, $fin] = match ($cas) {
            'un mois' => [self::periode('2026-11-01', '2026-12-01', true), '100', '103'],
            'un an' => [self::periode('2025-11-30', '2026-12-01', true), '100', '110'],
            'vendue' => [self::periode('2025-12-01', '2026-12-01', true), '100', '105'],
            'un jour' => [self::periode('2026-12-01', '2026-12-01', true), '100', '100'],
            default => [self::periode('2026-03-02', '2026-03-05'), '100', '89'],
        };
        $ligne = F::ligne('Alpha', 'FR0000000001', $fin, '2026-12-01');
        $operations = [F::achat($ligne, '2024-01-08', '10', '-600')];
        if ('vendue' === $cas) {
            $operations[] = F::vente($ligne, '2026-06-01', '10', '1050');
        }
        $cours = F::coursDeLaLigne([$periode->debut->format('Y-m-d') => $debut, '2026-03-05' => $fin]);

        return ComparaisonCw8::ligne(self::surPeriode($periode, $ligne, $operations, $cours), F::serieCw8($cw8), $periode);
    }

    /**
     * @param list<array{string, string}> $flux
     *
     * @return list<Flux>
     */
    private static function liste(array $flux): array
    {
        return array_map(static fn (array $f): Flux => new Flux(new \DateTimeImmutable($f[0]), F::nombre($f[1])), $flux);
    }
}
