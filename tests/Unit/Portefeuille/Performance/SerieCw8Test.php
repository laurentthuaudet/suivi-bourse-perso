<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\SerieCw8;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SerieCw8Test extends TestCase
{
    #[TestDox('RG-101 — Cours du jour, ou du dernier jour coté avant, sinon aucun')]
    #[DataProvider('recherches')]
    public function testRG101CoursAu(string $jour, ?string $attendu): void
    {
        $serie = F::serieCw8([
            '2025-01-30' => '100.00', '2025-01-31' => '101.50', '2025-02-03' => '103',
            '2025-12-24' => '110', '2025-12-26' => '112',
        ]);

        self::assertSame($attendu, $serie->coursAu(new \DateTimeImmutable($jour))?->value);
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function recherches(): iterable
    {
        yield 'jour coté' => ['2025-01-31', '101.50'];
        yield 'samedi : clôture du vendredi' => ['2025-02-01', '101.50'];
        yield 'dimanche : clôture du vendredi' => ['2025-02-02', '101.50'];
        yield 'jour férié : clôture de la veille' => ['2025-12-25', '110'];
        yield 'premier jour de la série utilisé' => ['2025-01-30', '100.00'];
        yield 'avant le premier jour : aucun cours' => ['2025-01-29', null];
        yield 'après le dernier jour : dernier cours' => ['2026-06-01', '112'];
    }

    #[TestDox('RG-101 — Série vide : aucun cours')]
    public function testRG101SerieVide(): void
    {
        self::assertNull(new SerieCw8([], [])->coursAu(new \DateTimeImmutable('2025-01-31')));
    }

    /**
     * @param array<string, string> $attendu
     */
    #[TestDox('RG-170 — Jours cotés entre deux dates, bornes incluses, jour non coté absent ; intervalle sans cotation ou hors historique : vide')]
    #[DataProvider('intervalles')]
    public function testRG170CotationsEntre(string $debut, string $fin, array $attendu): void
    {
        $serie = F::serieCw8(['2025-01-30' => '100', '2025-01-31' => '101.5', '2025-02-03' => '103', '2025-12-24' => '110']);

        $cotations = $serie->cotationsEntre(new \DateTimeImmutable($debut), new \DateTimeImmutable($fin));

        self::assertSame($attendu, array_map(static fn ($cloture): string => $cloture->value, $cotations));
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>}>
     */
    public static function intervalles(): iterable
    {
        yield 'bornes cotées incluses' => ['2025-01-31', '2025-02-03', ['2025-01-31' => '101.5', '2025-02-03' => '103']];
        yield 'bornes non cotées (samedi, dimanche)' => ['2025-02-01', '2025-02-02', []];
        yield 'début un samedi' => ['2025-02-01', '2025-02-10', ['2025-02-03' => '103']];
        yield 'avant le premier jour' => ['2024-01-01', '2025-01-30', ['2025-01-30' => '100']];
        yield 'après le dernier jour' => ['2026-01-01', '2026-06-01', []];
        yield 'toute la série' => ['2000-01-01', '2030-01-01', ['2025-01-30' => '100', '2025-01-31' => '101.5', '2025-02-03' => '103', '2025-12-24' => '110']];
    }

    #[TestDox('RG-170 — Série vide : aucune cotation, aucun dernier jour ; sinon dernier jour coté')]
    public function testRG170DernierJourEtSerieVide(): void
    {
        self::assertSame([], new SerieCw8([], [])->cotationsEntre(new \DateTimeImmutable('2025-01-01'), new \DateTimeImmutable('2025-12-31')));
        self::assertNull(new SerieCw8([], [])->dernierJour());
        self::assertSame('2025-12-24', F::serieCw8(['2025-01-30' => '100', '2025-12-24' => '110'])->dernierJour()?->format('Y-m-d'));
    }
}
