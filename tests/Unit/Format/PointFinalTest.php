<?php

declare(strict_types=1);

namespace App\Tests\Unit\Format;

use App\Format\PointFinal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PointFinalTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function noms(): iterable
    {
        yield 'RG-227 — nom sans point' => ['Beta', 'Beta.'];
        yield 'RG-227 — nom qui finit par un point' => ['Beta Corp.', 'Beta Corp.'];
        yield 'RG-227 — nom qui finit par plusieurs points' => ['Beta...', 'Beta...'];
        yield 'RG-227 — point ailleurs qu\'à la fin' => ['B.E.T.A Corp', 'B.E.T.A Corp.'];
        yield 'RG-258 — nom de la ligne supprimée' => ['Delta Corp.', 'Delta Corp.'];
    }

    #[DataProvider('noms')]
    #[TestDox('RG-227 / RG-258 — Le point final du nom n\'est pas doublé')]
    public function testRG227PointFinal(string $nom, string $attendu): void
    {
        self::assertSame('Titre rattaché à '.$attendu, PointFinal::ajouter('Titre rattaché à '.$nom));
    }
}
