<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Liste\Barre;
use App\Portefeuille\Liste\BarresPerformance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class BarresPerformanceTest extends TestCase
{
    /**
     * @param array{float, bool}|null $attenduPerformance longueur et sens (`true` : vers la gauche)
     * @param array{float, bool}|null $attenduCw8
     */
    #[TestDox('RG-300 — Même zéro, même échelle, longueur proportionnelle à la valeur affichée')]
    #[DataProvider('barres')]
    public function testRG300Barres(float $performance, float $cw8, float $zero, ?array $attenduPerformance, ?array $attenduCw8): void
    {
        $barres = BarresPerformance::composer($performance, $cw8);

        self::assertNotNull($barres);
        self::assertEqualsWithDelta($zero, $barres->zero, 0.001);
        self::assertSame(0.0 === $zero || 100.0 === $zero, $barres->zeroAuBord(), 'Trait du zéro seulement entre les deux sens.');
        self::assertBarre($attenduPerformance, $barres->performance);
        self::assertBarre($attenduCw8, $barres->cw8);
    }

    /**
     * @return iterable<string, array{float, float, float, array{float, bool}|null, array{float, bool}|null}>
     */
    public static function barres(): iterable
    {
        yield 'RG-300 — 12 % et 8 % : la seconde aux deux tiers (scénario)' => [0.12, 0.08, 0.0, [100.0, false], [66.6667, false]];
        yield 'RG-300 — -3 % et 6 % : moitié moins longue, vers la gauche (scénario)' => [-0.03, 0.06, 33.3333, [33.3333, true], [66.6667, false]];
        yield 'RG-300 — 6 % et -3 % : l\'inverse' => [0.06, -0.03, 33.3333, [66.6667, false], [33.3333, true]];
        yield 'RG-300 — deux performances négatives : zéro à droite' => [-0.10, -0.05, 100.0, [100.0, true], [50.0, true]];
        yield 'RG-300 — performances égales' => [0.07, 0.07, 0.0, [100.0, false], [100.0, false]];
        yield 'RG-300 — performances égales et négatives' => [-0.07, -0.07, 100.0, [100.0, true], [100.0, true]];
        yield 'RG-300 — performance « 0,00 % » : l\'autre occupe toute la longueur' => [0.0, 0.08, 0.0, null, [100.0, false]];
        yield 'RG-300 — CW8 « 0,00 % » face à une perte' => [-0.08, 0.0, 100.0, [100.0, true], null];
        yield 'RG-300 — 0,004 % s\'affiche « 0,00 % » : pas de barre' => [0.00004, 0.08, 0.0, null, [100.0, false]];
        yield 'RG-300 — 900 % et 8 % : sans plafond' => [9.0, 0.08, 0.0, [100.0, false], [0.8889, false]];
        yield 'RG-300 — valeur affichée non nulle, si petite soit-elle : barre' => [9.0, 0.0001, 0.0, [100.0, false], [0.0011, false]];
        yield 'RG-300 — proportion de la valeur affichée et non de la valeur exacte' => [0.100049, 0.050001, 0.0, [100.0, false], [50.0, false]];
    }

    #[TestDox('RG-301 — Aucune barre si l\'une des deux performances manque, ni si les deux sont affichées « 0,00 % »')]
    #[DataProvider('sansBarres')]
    public function testRG301SansBarres(?float $performance, ?float $cw8): void
    {
        self::assertNull(BarresPerformance::composer($performance, $cw8));
    }

    /**
     * @return iterable<string, array{?float, ?float}>
     */
    public static function sansBarres(): iterable
    {
        yield 'RG-301 — performance « — »' => [null, null];
        yield 'RG-301 — performance seule « — »' => [null, 0.08];
        yield 'RG-301 — CW8 « — » : pas même la barre de la performance' => [0.06, null];
        yield 'RG-300 — les deux « 0,00 % » : aucune barre' => [0.0, -0.00001];
    }

    /**
     * @param array{float, bool}|null $attendu
     */
    private static function assertBarre(?array $attendu, ?Barre $barre): void
    {
        if (null === $attendu) {
            self::assertNull($barre);

            return;
        }
        self::assertNotNull($barre);
        self::assertEqualsWithDelta($attendu[0], $barre->longueur, 0.0001);
        self::assertSame($attendu[1], $barre->negative);
    }
}
