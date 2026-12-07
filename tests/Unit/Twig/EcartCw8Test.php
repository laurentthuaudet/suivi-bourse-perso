<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Portefeuille\Performance\ResultatCw8;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class EcartCw8Test extends TestCase
{
    #[TestDox('RG-103 / RG-105 — Écart en points, 1 décimale, signé, vert si positif, rouge si négatif, sans signe ni couleur s\'il est nul une fois arrondi')]
    #[DataProvider('ecarts')]
    public function testRG103Ecart(float $performanceLigne, float $performanceCw8, string $texte, string $classe): void
    {
        $ecart = ResultatCw8::calculee($performanceCw8, $performanceLigne)->ecart;
        $format = new FormatExtension();

        self::assertSame($texte, $format->ecart($ecart));
        self::assertSame($classe, $format->tendanceEcart($ecart));
    }

    /**
     * @return iterable<string, array{float, float, string, string}>
     */
    public static function ecarts(): iterable
    {
        yield 'RG-103 — ligne plus performante (86,13 % et 16,74 %)' => [0.8613, 0.1674, '+69,4', 'positif'];
        yield 'RG-105 — portefeuille moins performant (6,00 % et 8,00 %)' => [0.06, 0.08, '-2,0', 'negatif'];
        yield 'RG-103 — écart nul' => [0.1, 0.1, '0,0', ''];
        yield 'RG-103 — écart de 0,04 point arrondi à 0,0 : ni signe ni couleur' => [0.1004, 0.1, '0,0', ''];
        yield 'RG-103 — écart de -0,04 point arrondi à 0,0 : ni signe ni couleur' => [0.0996, 0.1, '0,0', ''];
        yield 'RG-103 — calculé sur les valeurs non arrondies (12,2499 % et 4,00 %)' => [0.122499, 0.04, '+8,2', 'positif'];
        yield 'RG-103 — milliers' => [12.5, 0.0, '+1 250,0', 'positif'];
    }

    #[TestDox('RG-104 — Sans écart : « — », sans couleur')]
    public function testRG104SansEcart(): void
    {
        $format = new FormatExtension();

        self::assertSame('—', $format->ecart(null));
        self::assertSame('', $format->tendanceEcart(null));
    }
}
