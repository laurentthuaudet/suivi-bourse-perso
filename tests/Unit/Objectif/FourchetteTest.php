<?php

declare(strict_types=1);

namespace App\Tests\Unit\Objectif;

use App\Objectif\Fourchette;
use App\Tests\Support\Fabrique as F;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FourchetteTest extends TestCase
{
    private static function nombre(?string $valeur): ?\BcMath\Number
    {
        return null === $valeur ? null : F::nombre($valeur);
    }

    private static function calculer(?string $bas, ?string $central, ?string $haut, ?string $cours, bool $na = false): ?Fourchette
    {
        return Fourchette::calculer(self::nombre($bas), self::nombre($central), self::nombre($haut), self::nombre($cours), null === $cours ? null : new FormatExtension()->nombre(self::nombre($cours), 2).' €', $na);
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string, ?string, ?string, ?string, bool}>
     */
    public static function positions(): iterable
    {
        yield 'RG-149 — maquette : trait vers 49 %, point vers 23 % (CA : Fourchette de la maquette)' => ['10.8', '28.3', '46.8', '19.04', '48.6', '22.9', false];
        yield 'RG-149 — cours au-dessus de l\'objectif haut : point évidé à l\'extrémité droite (CA)' => ['10.8', '28.3', '46.8', '50', '48.6', '100', true];
        yield 'RG-149 — cours sous l\'objectif bas : point évidé à l\'extrémité gauche' => ['10.8', '28.3', '46.8', '5', '48.6', '0', true];
        yield 'RG-149 — cours égal à l\'objectif bas : point plein sur l\'extrémité' => ['10.8', '28.3', '46.8', '10.8', '48.6', '0', false];
        yield 'RG-149 — cours égal à l\'objectif haut : point plein sur l\'extrémité' => ['10.8', '28.3', '46.8', '46.8', '48.6', '100', false];
        yield 'RG-149 — central égal au bas : trait sur l\'extrémité gauche' => ['10', '10', '20', '15', '0', '50', false];
        yield 'RG-149 — central égal au haut : trait sur l\'extrémité droite' => ['10', '20', '20', '15', '100', '50', false];
        yield 'RG-149 — bas et haut saisis, central absent : point sans trait' => ['10', null, '20', '15', null, '50', false];
        yield 'RG-149 — bas et haut saisis, cours absent : trait sans point' => ['10', '15', '20', null, '50', null, false];
        yield 'RG-149 — position arrondie à une décimale' => ['0.5', '1', '1.5', '0.9', '50', '40', false];
    }

    #[TestDox('RG-149 — Positions du trait central et du point du cours, point évidé hors de la fourchette')]
    #[DataProvider('positions')]
    public function testRG149Positions(string $bas, ?string $central, string $haut, ?string $cours, ?string $positionCentral, ?string $positionCours, bool $hors): void
    {
        $fourchette = self::calculer($bas, $central, $haut, $cours);

        self::assertNotNull($fourchette);
        self::assertSame($positionCentral, $fourchette->positionCentral);
        self::assertSame($positionCours, $fourchette->positionCours);
        self::assertSame($hors, $fourchette->coursHorsFourchette);
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string, ?string, bool}>
     */
    public static function caseVide(): iterable
    {
        yield 'RG-149 — objectif bas absent' => [null, '15', '20', '12', false];
        yield 'RG-149 — objectif haut absent' => ['10', '15', null, '12', false];
        yield 'RG-149 — bas = haut' => ['10', '10', '10', '10', false];
        yield 'RG-149 — seul le central saisi' => [null, '15', null, '12', false];
        yield 'RG-149 — ligne cochée « N/A »' => ['10', '15', '20', '12', true];
    }

    #[TestDox('RG-149 — Case vide : pas de barre')]
    #[DataProvider('caseVide')]
    public function testRG149CaseVide(?string $bas, ?string $central, ?string $haut, ?string $cours, bool $na): void
    {
        self::assertNull(self::calculer($bas, $central, $haut, $cours, $na));
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string, ?string, string}>
     */
    public static function libelles(): iterable
    {
        yield 'RG-149 — texte équivalent complet' => ['10.8', '28.3', '46.8', '19.04', 'Cours 19,04 € : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-149 — central absent omis' => ['10', null, '20', '15', 'Cours 15,00 € : objectif bas 10, haut 20.'];
        yield 'RG-149 — cours absent omis' => ['10', '15', '20', null, 'Objectif bas 10, central 15, haut 20.'];
        yield 'RG-149 — séparateur de milliers' => ['1000', '1500', '2000', '1200', 'Cours 1 200,00 € : objectif bas 1 000, central 1 500, haut 2 000.'];
    }

    #[TestDox('RG-149 — Texte équivalent pour lecteur d\'écran, éléments absents omis')]
    #[DataProvider('libelles')]
    public function testRG149Libelle(string $bas, ?string $central, string $haut, ?string $cours, string $attendu): void
    {
        self::assertSame($attendu, self::calculer($bas, $central, $haut, $cours)?->libelle);
    }
}
