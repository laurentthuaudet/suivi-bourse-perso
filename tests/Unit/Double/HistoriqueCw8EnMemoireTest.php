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
        foreach (['2020-01-02', '2020-01-03', '2020-02-03', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10'] as $jour) {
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
    #[TestDox('RG-106 — Doublure : seuls les cours du jour de début (inclus) au jour de fin (exclu) sont rendus, sans fin demandée jusqu\'à « maintenant » + 1 jour de l\'horloge (le lendemain inclus, pas le surlendemain)')]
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
        yield 'sans fin : tout à partir du début, jusqu\'à « maintenant » + 1 jour (un cours date de minuit à Paris)' => ['2020-01-03', null, ['2020-01-03', '2020-02-03', '2026-12-07', '2026-12-08', '2026-12-09']];
        yield 'le jour de début est inclus' => ['2020-02-03', '2026-12-08', ['2020-02-03', '2026-12-07']];
        yield 'le jour de fin est exclu' => ['2020-01-01', '2020-02-03', ['2020-01-02', '2020-01-03']];
        yield 'période sans cours : aucune réponse, comme la source' => ['2021-01-01', '2021-02-01', null];
    }

    #[TestDox('RG-106 — Doublure : à 23:30 UTC (déjà le lendemain à Paris), les cours des jours UTC et Paris restent dans la période sans fin, comme à la source')]
    public function testRG106CoursDuJourUtcApresMinuitAParis(): void
    {
        Clock::set(new MockClock('2026-12-08 23:30:00', 'UTC'));
        HistoriqueCw8EnMemoire::reinitialiser();
        HistoriqueCw8EnMemoire::definir('2026-12-08', '100');
        HistoriqueCw8EnMemoire::definir('2026-12-09', '101');

        $reponse = new HistoriqueCw8EnMemoire()->demander(new \DateTimeImmutable('2026-12-08'))->cours();

        self::assertSame(['2026-12-08', '2026-12-09'], null === $reponse ? null : array_keys($reponse));
    }
}
