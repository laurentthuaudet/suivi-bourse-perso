<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Portefeuille\Detention\DureeDetention;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Durée d'une période de détention (RG-88).
 */
final class DureeDetentionTest extends TestCase
{
    #[TestDox('RG-88 — Durée affichée selon le nombre de jours')]
    #[DataProvider('durees')]
    public function testRG88Duree(int $jours, string $attendu): void
    {
        self::assertSame($attendu, DureeDetention::libelle($jours));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function durees(): iterable
    {
        yield 'RG-88 — 0 jour' => [0, 'moins d\'un jour'];
        yield 'RG-88 — 1 jour au singulier' => [1, '1 jour'];
        yield 'RG-88 — 12 jours (scénario)' => [12, '12 jours'];
        yield 'RG-88 — 15 jours : moins d\'un mois une fois arrondi' => [15, '15 jours'];
        yield 'RG-88 — 16 jours : un mois' => [16, '1 mois'];
        yield 'RG-88 — 45 jours : 1 mois' => [45, '1 mois'];
        yield 'RG-88 — 46 jours : 2 mois' => [46, '2 mois'];
        yield 'RG-88 — 337 jours : 11 mois' => [337, '11 mois'];
        yield 'RG-88 — 350 jours : 11 mois' => [350, '11 mois'];
        yield 'RG-88 — 351 jours : 12 mois soit 1 an' => [351, '1 an'];
        yield 'RG-88 — 365 jours : 1 an' => [365, '1 an'];
        yield 'RG-88 — 396 jours : 1 an et 1 mois' => [396, '1 an et 1 mois'];
        yield 'RG-88 — 730 jours : 2 ans' => [730, '2 ans'];
        yield 'RG-88 — 3 ans et 2 mois (05/01/2021 → 01/03/2024 : 1151 jours)' => [1151, '3 ans et 2 mois'];
        yield 'RG-88 — 6 mois (01/06/2026 → 05/12/2026 : 187 jours)' => [187, '6 mois'];
    }

    #[TestDox('RG-88 — Durée totale calculée sur la somme des jours, pas sur la somme des durées arrondies')]
    public function testRG88DureeTotaleSurLaSommeDesJours(): void
    {
        // Trois périodes de 16 jours : 1 mois chacune (3 mois arrondis), mais 48 jours en tout = 2 mois.
        self::assertSame('2 mois', DureeDetention::libelle(3 * 16));
        self::assertSame(1, DureeDetention::mois(16));
    }

    #[TestDox('RG-111 — Clé de tri : « 12 jours » avant « 1 mois », « 8 mois » à 240 et 245 jours à égalité')]
    #[DataProvider('ordresDeTri')]
    public function testRG111CleDeTri(int $joursA, int $joursB, int $attendu): void
    {
        self::assertSame($attendu, DureeDetention::cleDeTri($joursA) <=> DureeDetention::cleDeTri($joursB));
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function ordresDeTri(): iterable
    {
        yield 'RG-111 — 12 jours avant 1 mois (16 jours)' => [12, 16, -1];
        yield 'RG-111 — 15 jours avant 1 mois (16 jours)' => [15, 16, -1];
        yield 'RG-111 — moins d\'un jour avant 1 jour' => [0, 1, -1];
        yield 'RG-111 — 240 et 245 jours : « 8 mois » tous deux, égaux' => [240, 245, 0];
        yield 'RG-111 — 1 an et 11 mois avant 2 ans' => [700, 730, -1];
        yield 'RG-111 — 3 ans et 2 mois après 1 an' => [1151, 365, 1];
    }
}
