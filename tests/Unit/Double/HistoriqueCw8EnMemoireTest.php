<?php

declare(strict_types=1);

namespace App\Tests\Unit\Double;

use App\Tests\Double\HistoriqueCw8EnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/**
 * La doublure de l'historique du CW8 se comporte comme la source (RG-106, RG-107) : elle ne rend que les cours de la période demandée.
 */
final class HistoriqueCw8EnMemoireTest extends TestCase
{
    protected function setUp(): void
    {
        HistoriqueCw8EnMemoire::reinitialiser();
        Clock::set(new MockClock('2026-12-08 10:00:00', 'UTC'));
        foreach (['2020-01-02', '2020-01-03', '2020-02-03', '2026-12-07', '2026-12-08', '2026-12-09'] as $jour) {
            HistoriqueCw8EnMemoire::definir($jour, '100');
        }
    }

    protected function tearDown(): void
    {
        HistoriqueCw8EnMemoire::reinitialiser();
        Clock::set(new NativeClock());
    }

    /**
     * @param list<string>|null $attendus
     */
    #[DataProvider('periodes')]
    #[TestDox('RG-106 — Doublure : seuls les cours du jour de début (inclus) au jour de fin (exclu) sont rendus, sans fin demandée jusqu\'au jour même de l\'horloge inclus, pas au-delà')]
    public function testRG106LaPeriodeFiltreLesCours(string $du, ?string $au, ?array $attendus): void
    {
        $reponse = new HistoriqueCw8EnMemoire()->demander(new \DateTimeImmutable($du), null === $au ? null : new \DateTimeImmutable($au))->cours();

        self::assertSame($attendus, null === $reponse ? null : array_keys($reponse));
        self::assertSame([[$du, $au]], HistoriqueCw8EnMemoire::demandes());
    }

    /**
     * @return iterable<string, array{string, ?string, ?list<string>}>
     */
    public static function periodes(): iterable
    {
        yield 'sans fin : tout à partir du début, jusqu\'au jour même (le lendemain exclu)' => ['2020-01-03', null, ['2020-01-03', '2020-02-03', '2026-12-07', '2026-12-08']];
        yield 'le jour de début est inclus' => ['2020-02-03', '2026-12-08', ['2020-02-03', '2026-12-07']];
        yield 'le jour de fin est exclu' => ['2020-01-01', '2020-02-03', ['2020-01-02', '2020-01-03']];
        yield 'période sans cours : tableau vide' => ['2021-01-01', '2021-02-01', []];
    }
}
