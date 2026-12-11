<?php

declare(strict_types=1);

namespace App\Tests\Unit\Format;

use App\Format\FormatNombres;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Formats des nombres et des montants à la française, hors de Twig (RG-59, RG-86, RG-109, RG-143).
 */
final class FormatNombresTest extends TestCase
{
    #[TestDox('RG-59 — Montant en euros à 2 décimales, espace des milliers, virgule ; vide si absent ; pas de « -0,00 »')]
    #[DataProvider('montants')]
    public function testRG59Montant(?string $montant, string $attendu): void
    {
        self::assertSame($attendu, new FormatNombres()->montant(null === $montant ? null : Fabrique::nombre($montant)));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function montants(): iterable
    {
        yield 'millier' => ['2400', '2 400,00 €'];
        yield 'négatif' => ['-1234567.891', '-1 234 567,89 €'];
        yield 'arrondi à zéro négatif' => ['-0.001', '0,00 €'];
        yield 'absent' => [null, ''];
    }

    #[TestDox('RG-109 / RG-86 / RG-143 — Nombre sans zéros inutiles, avec au moins les décimales demandées')]
    #[DataProvider('nombres')]
    public function testRG109RG86RG143Nombre(?string $nombre, int $decimalesMin, string $attendu): void
    {
        self::assertSame($attendu, new FormatNombres()->nombre(null === $nombre ? null : Fabrique::nombre($nombre), $decimalesMin));
    }

    /**
     * @return iterable<string, array{?string, int, string}>
     */
    public static function nombres(): iterable
    {
        yield 'entier' => ['9000', 0, '9 000'];
        yield 'zéros inutiles' => ['10.500', 0, '10,5'];
        yield 'décimales minimales' => ['10.5', 2, '10,50'];
        yield 'absent' => [null, 2, ''];
    }

    #[TestDox('RG-109 — « action » au singulier en dessous de 2, « actions » sinon')]
    #[DataProvider('quantites')]
    public function testRG109Actions(string $quantite, string $attendu): void
    {
        self::assertSame($attendu, new FormatNombres()->actions(Fabrique::nombre($quantite)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function quantites(): iterable
    {
        yield 'une' => ['1', '1 action'];
        yield 'fraction' => ['1.5', '1,5 action'];
        yield 'deux' => ['2', '2 actions'];
        yield 'milliers' => ['9000', '9 000 actions'];
    }
}
