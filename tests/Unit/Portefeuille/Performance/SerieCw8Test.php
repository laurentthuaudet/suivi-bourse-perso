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
}
