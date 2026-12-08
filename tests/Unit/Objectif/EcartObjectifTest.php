<?php

declare(strict_types=1);

namespace App\Tests\Unit\Objectif;

use App\Objectif\EcartObjectif;
use App\Tests\Support\Fabrique as F;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class EcartObjectifTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, ?string, ?string, string, string}>
     */
    public static function ecarts(): iterable
    {
        yield 'RG-148 — maquette : cours 19,04, central 28,3 (CA : Cours sous l\'objectif central)' => ['28.3', '19.04', '48.63', '+48,63 %', 'positif'];
        yield 'RG-148 — cours au-dessus du central : négatif' => ['28.3', '50', '-43.40', '-43,40 %', 'negatif'];
        yield 'RG-148 — cours égal au central' => ['28.3', '28.3', '0.00', '0,00 %', ''];
        yield 'RG-148 — écart non nul arrondi à 0,00 %' => ['100.0001', '100', '0.00', '0,00 %', ''];
        yield 'RG-148 — écart négatif non nul arrondi à -0,00 %' => ['99.9999', '100', '0.00', '0,00 %', ''];
        yield 'RG-148 — moitié positive en s\'éloignant de zéro (+43,405 % → +43,41 %)' => ['143.405', '100', '43.41', '+43,41 %', 'positif'];
        yield 'RG-148 — moitié négative en s\'éloignant de zéro (-43,405 % → -43,41 %)' => ['56.595', '100', '-43.41', '-43,41 %', 'negatif'];
        yield 'RG-148 — écart supérieur à +1 000 % avec séparateur de milliers' => ['1350', '100', '1250.00', '+1 250,00 %', 'positif'];
        yield 'RG-148 — Londres : 1234 pour 12,34 GBP, environ +9 900 %' => ['1234', '12.34', '9900.00', '+9 900,00 %', 'positif'];
        yield 'RG-148 — cours à 6 décimales conservé exact' => ['10', '3.333333', '200.00', '+200,00 %', 'positif'];
    }

    #[TestDox('RG-148 — Écart à l\'objectif central : valeur, affichage et couleur')]
    #[DataProvider('ecarts')]
    public function testRG148Ecart(string $central, string $cours, string $attendu, string $affiche, string $classe): void
    {
        $ecart = EcartObjectif::calculer(F::nombre($central), F::nombre($cours));
        $format = new FormatExtension();

        self::assertSame($attendu, $ecart?->value);
        self::assertSame($affiche, $format->ecartObjectif($ecart));
        self::assertSame($classe, $format->tendance($ecart));
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function nonCalculables(): iterable
    {
        yield 'RG-148 — sans objectif central' => [null, '19.04'];
        yield 'RG-148 — sans cours' => ['28.3', null];
        yield 'RG-148 — cours nul' => ['28.3', '0'];
        yield 'RG-148 — ni central ni cours' => [null, null];
    }

    #[TestDox('RG-148 — Écart « — » sans objectif central, sans cours ou avec un cours nul')]
    #[DataProvider('nonCalculables')]
    public function testRG148NonCalculable(?string $central, ?string $cours): void
    {
        $ecart = EcartObjectif::calculer(null === $central ? null : F::nombre($central), null === $cours ? null : F::nombre($cours));
        $format = new FormatExtension();

        self::assertNull($ecart);
        self::assertSame('—', $format->ecartObjectif($ecart));
        self::assertSame('', $format->tendance($ecart));
    }
}
