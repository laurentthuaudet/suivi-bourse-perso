<?php

declare(strict_types=1);

namespace App\Tests\Unit\Change;

use App\Change\SerieTaux;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SerieTauxTest extends TestCase
{
    #[TestDox('RG-07 / RG-18 — Taux du jour ou, s\'il n\'est pas publié, dernier publié avant')]
    #[DataProvider('jours')]
    public function testRG07RG18TauxApplicable(string $jour, ?string $attendu): void
    {
        $publies = [
            '2026-03-05' => new Number('1.08'),
            '2026-03-06' => new Number('1.11'),
            '2026-03-09' => new Number('1.12'),
        ];

        self::assertSame($attendu, SerieTaux::applicable($publies, new \DateTimeImmutable($jour))?->value);
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function jours(): iterable
    {
        yield 'jour publié' => ['2026-03-06', '1.11'];
        yield 'samedi : taux du vendredi' => ['2026-03-07', '1.11'];
        yield 'dimanche : taux du vendredi' => ['2026-03-08', '1.11'];
        yield 'jour du cours avant la publication du jour : dernier publié' => ['2026-03-10', '1.12'];
        yield 'aucun taux publié à cette date ou avant' => ['2026-03-01', null];
    }
}
