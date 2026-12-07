<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\Xirr;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class XirrTest extends TestCase
{
    #[TestDox('RG-12 — Ligne soldée sur un an : -1 000 € puis +1 100 € un an après = 10,00 %')]
    public function testRG12LigneSoldeeSurUnAn(): void
    {
        self::assertEqualsWithDelta(0.10, Xirr::calculer(self::flux(['2025-01-01' => '-1000', '2026-01-01' => '1100'])), 1e-9);
    }

    /**
     * @param array<string, string> $flux
     */
    #[TestDox('RG-12 — XIRR calculés comme la fonction XIRR d\'un tableur, année de 365 jours')]
    #[DataProvider('casDeReference')]
    public function testRG12CasDeReference(array $flux, float $attendu): void
    {
        self::assertEqualsWithDelta($attendu, Xirr::calculer(self::flux($flux)), 1e-6);
    }

    /**
     * @return iterable<string, array{array<string, string>, float}>
     */
    public static function casDeReference(): iterable
    {
        yield 'RG-12 — exemple de référence de la fonction XIRR du tableur' => [
            ['2008-01-01' => '-10000', '2008-03-01' => '2750', '2008-10-30' => '4250', '2009-02-15' => '3250', '2009-04-01' => '2750'],
            0.373362535,
        ];
        yield 'RG-12 — année bissextile : 365 jours du 01/01/2024 au 31/12/2024 = 10 %' => [['2024-01-01' => '-1000', '2024-12-31' => '1100'], 0.10];
        yield 'RG-12 — année bissextile : 366 jours du 01/01/2024 au 01/01/2025' => [['2024-01-01' => '-1000', '2025-01-01' => '1100'], 1.1 ** (365 / 366) - 1];
        yield 'RG-12 — perte : -12,35 %' => [['2025-01-01' => '-1000', '2026-01-01' => '876.50'], -0.1235];
        yield 'RG-12 — dividendes intermédiaires' => [['2021-01-01' => '-1000', '2022-01-01' => '50', '2023-01-01' => '1050'], 0.05];
    }

    #[TestDox('RG-12 — Plusieurs flux le même jour : additionnés')]
    public function testRG12FluxDuMemeJourAdditionnes(): void
    {
        $flux = [
            new Flux(new \DateTimeImmutable('2025-01-01'), Fabrique::nombre('-600')),
            new Flux(new \DateTimeImmutable('2025-01-01'), Fabrique::nombre('-400')),
            new Flux(new \DateTimeImmutable('2026-01-01'), Fabrique::nombre('1100')),
        ];

        self::assertEqualsWithDelta(0.10, Xirr::calculer($flux), 1e-9);
    }

    /**
     * @param array<string, string> $flux
     */
    #[TestDox('RG-13 — Pas de solution : flux de même signe, une seule date ou équation sans racine')]
    #[DataProvider('sansSolution')]
    public function testRG13SansSolution(array $flux): void
    {
        self::assertNull(Xirr::calculer(self::flux($flux)));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function sansSolution(): iterable
    {
        yield 'RG-13 — flux tous de même signe (dividende seul)' => [['2025-05-10' => '100.80', '2026-05-10' => '100.80']];
        yield 'RG-13 — flux tous négatifs' => [['2025-01-01' => '-100', '2026-01-01' => '-100']];
        yield 'RG-13 — achat et vente le même jour (une seule date)' => [['2025-01-01' => '-100', '2025-01-01 ' => '120']];
        yield 'RG-13 — calcul sans solution' => [['2023-01-01' => '100', '2024-01-01' => '-300', '2025-01-01' => '250']];
        yield 'RG-13 — aucun flux' => [[]];
    }

    /**
     * @param array<string, string> $montants
     *
     * @return list<Flux>
     */
    private static function flux(array $montants): array
    {
        $flux = [];
        foreach ($montants as $date => $montant) {
            $flux[] = new Flux(new \DateTimeImmutable(trim($date)), Fabrique::nombre($montant));
        }

        return $flux;
    }
}
