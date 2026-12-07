<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Tests\Support\Fabrique;
use App\Twig\FormatExtension;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FormatExtensionTest extends TestCase
{
    #[TestDox('RG-12 / RG-13 — Performance en pourcentage à 2 décimales, signe moins pour une perte, « — » si non calculable')]
    #[DataProvider('pourcentages')]
    public function testRG12Pourcentage(?float $taux, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->pourcentage($taux));
    }

    /**
     * @return iterable<string, array{?float, string}>
     */
    public static function pourcentages(): iterable
    {
        yield 'RG-12 — 10 %' => [0.1, '10,00 %'];
        yield 'RG-12 — perte' => [-0.12345, '-12,35 %'];
        yield 'RG-12 — milliers' => [12.5, '1 250,00 %'];
        yield 'RG-13 — non calculable' => [null, '—'];
    }

    #[TestDox('RG-11 / RG-23 — Montants en euros à 2 décimales, milliers séparés par une espace')]
    #[DataProvider('montants')]
    public function testMontant(?string $montant, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->montant(null === $montant ? null : Fabrique::nombre($montant)));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function montants(): iterable
    {
        yield 'milliers' => ['2400', '2 400,00 €'];
        yield 'négatif' => ['-925.3', '-925,30 €'];
        yield 'zéro' => ['0', '0,00 €'];
        yield 'million' => ['1234567.891', '1 234 567,89 €'];
        yield 'vide' => [null, ''];
    }

    #[TestDox('RG-09 / RG-25 — Quantités et ratios sans zéros inutiles, virgule décimale')]
    #[DataProvider('nombres')]
    public function testNombre(string $nombre, int $decimalesMin, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->nombre(Fabrique::nombre($nombre), $decimalesMin));
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function nombres(): iterable
    {
        yield 'entier' => ['50.000000', 0, '50'];
        yield 'décimal' => ['1.500000', 0, '1,5'];
        yield 'cours à 2 décimales' => ['200.000000', 2, '200,00'];
        yield 'négatif' => ['-30.000000', 0, '-30'];
        yield 'milliers' => ['12345.5', 0, '12 345,5'];
    }

    #[TestDox('RG-30 / RG-31 — Date d\'import enregistrée en UTC affichée à l\'heure de Paris, hiver comme été')]
    #[DataProvider('datesParis')]
    public function testRG30DateParis(string $utc, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->dateParis(new \DateTimeImmutable($utc, new \DateTimeZone('UTC'))));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function datesParis(): iterable
    {
        yield 'RG-30 — hiver, passage au jour suivant' => ['2026-12-01 23:30:00', '02/12/2026 00:30'];
        yield 'RG-30 — été' => ['2026-07-01 12:00:00', '01/07/2026 14:00'];
        yield 'RG-30 — scénario Heure de Paris' => ['2026-12-02 13:05:00', '02/12/2026 14:05'];
    }

    #[TestDox('RG-59 / RG-62 — Gain : « + » s\'il est positif une fois arrondi, « - » s\'il est négatif, ni signe ni « + » à zéro (même après arrondi), « — » sans gain')]
    #[DataProvider('gains')]
    public function testRG62Gain(?string $gain, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->gain(null === $gain ? null : Fabrique::nombre($gain)));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function gains(): iterable
    {
        yield 'RG-62 — positif' => ['226', '+226,00 €'];
        yield 'RG-62 — positif avec milliers' => ['1234.5', '+1 234,50 €'];
        yield 'RG-62 — négatif' => ['-74', '-74,00 €'];
        yield 'RG-62 — zéro' => ['0', '0,00 €'];
        yield 'RG-62 — positif arrondi à zéro' => ['0.004', '0,00 €'];
        yield 'RG-62 — négatif arrondi à zéro' => ['-0.004', '0,00 €'];
        yield 'RG-62 — non calculable' => [null, '—'];
    }

    #[TestDox('RG-62 — Couleur décidée sur la valeur affichée : vert si positive, rouge si négative, aucune à zéro ou « — »')]
    #[DataProvider('tendances')]
    public function testRG62Tendance(Number|float|null $valeur, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->tendance($valeur));
    }

    /**
     * @return iterable<string, array{Number|float|null, string}>
     */
    public static function tendances(): iterable
    {
        yield 'RG-62 — gain positif' => [Fabrique::nombre('226'), 'positif'];
        yield 'RG-62 — gain négatif' => [Fabrique::nombre('-120'), 'negatif'];
        yield 'RG-62 — gain à 0,00 €' => [Fabrique::nombre('0'), ''];
        yield 'RG-62 — gain de -0,004 € affiché 0,00 €' => [Fabrique::nombre('-0.004'), ''];
        yield 'RG-62 — gain de 0,004 € affiché 0,00 €' => [Fabrique::nombre('0.004'), ''];
        yield 'RG-62 — performance positive' => [0.1, 'positif'];
        yield 'RG-62 — performance négative' => [-0.085, 'negatif'];
        yield 'RG-62 — performance de -0,001 % affichée 0,00 %' => [-0.00001, ''];
        yield 'RG-62 — performance nulle' => [0.0, ''];
        yield 'RG-62 — « — »' => [null, ''];
    }

    #[TestDox('RG-62 — Performance positive : pas de « + », format inchangé (RG-12) ; -0,001 % affiché « 0,00 % » sans signe')]
    public function testRG62PerformanceSansPlus(): void
    {
        self::assertSame('10,00 %', new FormatExtension()->pourcentage(0.1));
        self::assertSame('0,00 %', new FormatExtension()->pourcentage(-0.00001));
    }

    #[TestDox('RG-85 — Rendement total en points, 2 décimales, sans « + » ; « — » si non calculable')]
    #[DataProvider('rendements')]
    public function testRG85Rendement(?string $rendement, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->rendement(null === $rendement ? null : Fabrique::nombre($rendement)));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function rendements(): iterable
    {
        yield 'RG-85 — gain' => ['18.83', '18,83 %'];
        yield 'RG-85 — perte' => ['-15', '-15,00 %'];
        yield 'RG-85 — nul' => ['0', '0,00 %'];
        yield 'RG-85 — milliers' => ['1250.5', '1 250,50 %'];
        yield 'RG-85 — non calculable' => [null, '—'];
    }

    #[TestDox('RG-109 — Pastille de statut : « actions » au pluriel à partir de 2, « action » en dessous, quantité décimale sans zéros inutiles')]
    #[DataProvider('pastilles')]
    public function testRG109Actions(string $quantite, string $attendu): void
    {
        self::assertSame($attendu, new FormatExtension()->actions(Fabrique::nombre($quantite)));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pastilles(): iterable
    {
        yield 'RG-109 — 9 000 actions (scénario)' => ['9000', '9 000 actions'];
        yield 'RG-109 — quantité 1 : « 1 action »' => ['1', '1 action'];
        yield 'RG-109 — quantité 1,5 (ratio 0,5 sur 3 actions) : « 1,5 action »' => ['1.5', '1,5 action'];
        yield 'RG-109 — quantité 2 : « 2 actions »' => ['2', '2 actions'];
        yield 'RG-109 — quantité 2,5 : « 2,5 actions »' => ['2.5', '2,5 actions'];
        yield 'RG-109 — quantité 0,5 : « 0,5 action »' => ['0.5', '0,5 action'];
        yield 'RG-109 — zéros inutiles supprimés' => ['5.00', '5 actions'];
    }
}
