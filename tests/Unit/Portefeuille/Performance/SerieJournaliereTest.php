<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Portefeuille\Performance\SerieJournaliere;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SerieJournaliereTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function valeurs(): iterable
    {
        yield 'jour coté' => ['2025-01-06', '510'];
        yield 'jour non coté (samedi) : dernier jour coté avant' => ['2025-01-04', '500'];
        yield 'trou de plusieurs jours : dernier cours connu avant' => ['2025-01-09', '510'];
        yield 'avant le premier jour' => ['2025-01-01', null];
        yield 'après le dernier jour' => ['2026-12-09', '530'];
    }

    #[DataProvider('valeurs')]
    #[TestDox('RG-177 / RG-178 / RG-184 — Valeur du jour ou du dernier jour coté avant, aucune avant le premier jour')]
    public function testValeurAu(string $jour, ?string $attendu): void
    {
        $serie = new SerieJournaliere(['2025-01-02', '2025-01-03', '2025-01-06', '2025-01-10'], [F::nombre('400'), F::nombre('500'), F::nombre('510'), F::nombre('530')]);

        self::assertSame($attendu, $serie->valeurAu(new \DateTimeImmutable($jour))?->value);
    }

    #[TestDox('RG-177 — Série vide : aucune valeur, aucun dernier jour')]
    public function testSerieVide(): void
    {
        $serie = new SerieJournaliere([], []);

        self::assertTrue($serie->estVide());
        self::assertNull($serie->valeurAu(new \DateTimeImmutable('2025-01-02')));
        self::assertNull($serie->dernierJour());
        self::assertSame([], $serie->cotationsEntre(new \DateTimeImmutable('2025-01-01'), new \DateTimeImmutable('2025-12-31')));
    }

    #[TestDox('RG-177 — Jours cotés entre deux dates, bornes incluses, un jour non coté n\'y figure pas')]
    public function testCotationsEntre(): void
    {
        $serie = new SerieJournaliere(['2025-01-02', '2025-01-03', '2025-01-06', '2025-01-10'], [F::nombre('400'), F::nombre('500'), F::nombre('510'), F::nombre('530')]);

        $cotations = $serie->cotationsEntre(new \DateTimeImmutable('2025-01-04'), new \DateTimeImmutable('2025-01-10'));

        self::assertSame(['2025-01-06', '2025-01-10'], array_keys($cotations));
        self::assertSame(['2025-01-03', '2025-01-06'], array_keys($serie->cotationsEntre(new \DateTimeImmutable('2025-01-03'), new \DateTimeImmutable('2025-01-08'))));
        self::assertSame('2025-01-10', $serie->dernierJour()?->format('Y-m-d'));
    }
}
