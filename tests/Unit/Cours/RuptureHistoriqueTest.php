<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\RuptureHistorique;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RuptureHistoriqueTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function ecarts(): iterable
    {
        yield 'écart de 25 % à la baisse' => ['600', '450', true];
        yield 'écart de 25 % à la hausse' => ['600', '750', true];
        yield 'division des parts : 600 devient 60' => ['600', '60', true];
        yield '20 % exactement à la baisse' => ['600', '480', false];
        yield '20 % exactement à la hausse' => ['600', '720', false];
        yield '20,01 % à la baisse' => ['600', '479.94', true];
        yield '20,01 % à la hausse' => ['600', '720.06', true];
        yield 'cours inchangé' => ['600', '600', false];
        yield 'clôture lue en pleine séance, écart de 2 %' => ['83.92', '85.6', false];
        yield 'obtenu arrondi à 4 décimales avant comparaison' => ['100', '120.00004', false];
        yield 'RG-185 — historique de ligne réécrit par la source : 700,00 devient 70,00 (scénario)' => ['700', '70', true];
    }

    #[DataProvider('ecarts')]
    #[TestDox('RG-160 — Rupture si le cours obtenu s\'écarte de plus de 20 % du cours conservé, à la hausse comme à la baisse ; pas à 20 % exactement')]
    public function testRG160Seuil(string $conserve, string $obtenu, bool $rupture): void
    {
        self::assertSame($rupture, RuptureHistorique::existe(Fabrique::nombre($conserve), Fabrique::nombre($obtenu)));
    }
}
