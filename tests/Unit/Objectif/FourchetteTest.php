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
     * @return iterable<string, array{string, ?string, string, ?string, string, ?string, string, ?string, ?string, ?string}>
     */
    public static function positionsDansLaFourchette(): iterable
    {
        yield 'RG-149 — maquette : central vers 49 %, point vers 23 % (CA : Fourchette de la maquette)' => ['10.8', '28.3', '46.8', '19.04', '0', '48.6', '100', '22.9', null, null];
        yield 'RG-149 — cours égal à l\'objectif bas : dans la fourchette, point sur le repère, sans trait' => ['10.8', '28.3', '46.8', '10.8', '0', '48.6', '100', '0', null, null];
        yield 'RG-149 — cours égal à l\'objectif haut : dans la fourchette, point sur le repère, sans trait' => ['10.8', '28.3', '46.8', '46.8', '0', '48.6', '100', '100', null, null];
        yield 'RG-149 — central égal au bas : repère central superposé au repère bas' => ['10', '10', '20', '15', '0', '0', '100', '50', null, null];
        yield 'RG-149 — central égal au haut : repère central superposé au repère haut' => ['10', '20', '20', '15', '0', '100', '100', '50', null, null];
        yield 'RG-149 — central absent : repères bas et haut, point sans repère central' => ['10', null, '20', '15', '0', null, '100', '50', null, null];
        yield 'RG-149 — cours absent : repères sans point ni trait' => ['10', '15', '20', null, '0', '50', '100', null, null, null];
        yield 'RG-149 — position arrondie à une décimale' => ['0.5', '1', '1.5', '0.9', '0', '50', '100', '40', null, null];
    }

    #[TestDox('RG-149 — Positions des repères et du point dans la fourchette, sans trait')]
    #[DataProvider('positionsDansLaFourchette')]
    public function testRG149Positions(string $bas, ?string $central, string $haut, ?string $cours, string $positionBas, ?string $positionCentral, string $positionHaut, ?string $positionCours, ?string $traitDe, ?string $traitA): void
    {
        self::assertPositions(self::calculer($bas, $central, $haut, $cours), $positionBas, $positionCentral, $positionHaut, $positionCours, $traitDe, $traitA);
    }

    /**
     * @return iterable<string, array{string, ?string, string, ?string, string, ?string, string, ?string, ?string, ?string}>
     */
    public static function positionsHorsFourchette(): iterable
    {
        yield 'RG-155 — cours 5,00 € : point au bord gauche, repère bas vers 14 %, central vers 56 %, haut au bord (CA : Cours sous l\'objectif bas)' => ['10.8', '28.3', '46.8', '5', '13.9', '55.7', '100', '0', '0', '13.9'];
        yield 'RG-155 — cours 50,00 € : à l\'échelle, point au bord droit, barre sur environ 92 % (CA : Cours au-dessus de l\'objectif haut)' => ['10.8', '28.3', '46.8', '50', '0', '44.6', '91.8', '100', '91.8', '100'];
        yield 'RG-155 — cours 200,00 € : barre plafonnée à la moitié, point au bord droit (CA : Cours très au-dessus de l\'objectif haut)' => ['10.8', '28.3', '46.8', '200', '0', '24.3', '50', '100', '50', '100'];
        yield 'RG-155 — cours 0,00 € : à l\'échelle, barre sur environ 77 %' => ['10.8', '28.3', '46.8', '0', '23.1', '60.5', '100', '0', '0', '23.1'];
        yield 'RG-155 — cours très sous le bas : barre plafonnée à la moitié, point au bord gauche' => ['10', '15', '20', '-100', '50', '75', '100', '0', '0', '50'];
        yield 'RG-155 — cours juste sous le bas (10,79) : distance minimale, trait court mais visible' => ['10.8', '28.3', '46.8', '10.79', '8', '52.7', '100', '0', '0', '8'];
        yield 'RG-155 — cours juste au-dessus du haut (46,81) : distance minimale, trait court mais visible' => ['10.8', '28.3', '46.8', '46.81', '0', '44.7', '92', '100', '92', '100'];
        yield 'RG-155 — cours hors fourchette et central absent : point et trait, repères bas et haut seulement' => ['10', null, '20', '5', '33.3', null, '100', '0', '0', '33.3'];
    }

    #[TestDox('RG-155 — Cours hors de la fourchette : échelle étendue jusqu\'au cours, barre entre la moitié et 92 % de la largeur, trait entre le point et la barre')]
    #[DataProvider('positionsHorsFourchette')]
    public function testRG155Positions(string $bas, ?string $central, string $haut, ?string $cours, string $positionBas, ?string $positionCentral, string $positionHaut, ?string $positionCours, ?string $traitDe, ?string $traitA): void
    {
        self::assertPositions(self::calculer($bas, $central, $haut, $cours), $positionBas, $positionCentral, $positionHaut, $positionCours, $traitDe, $traitA);
    }

    private static function assertPositions(?Fourchette $fourchette, string $positionBas, ?string $positionCentral, string $positionHaut, ?string $positionCours, ?string $traitDe, ?string $traitA): void
    {
        self::assertNotNull($fourchette);
        self::assertSame(
            [$positionBas, $positionCentral, $positionHaut, $positionCours, $traitDe, $traitA],
            [$fourchette->positionBas, $fourchette->positionCentral, $fourchette->positionHaut, $fourchette->positionCours, $fourchette->traitDe, $fourchette->traitA],
        );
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
        yield 'RG-155 — cours sous le bas' => ['10.8', '28.3', '46.8', '5', 'Cours 5,00 €, sous l\'objectif bas : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — cours au-dessus du haut' => ['10.8', '28.3', '46.8', '50', 'Cours 50,00 €, au-dessus de l\'objectif haut : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — identique quand le point est plafonné au bord' => ['10.8', '28.3', '46.8', '200', 'Cours 200,00 €, au-dessus de l\'objectif haut : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — hors fourchette sans central' => ['10', null, '20', '5', 'Cours 5,00 €, sous l\'objectif bas : objectif bas 10, haut 20.'];
        yield 'RG-155 — cours égal au bas : ni « sous » ni « au-dessus »' => ['10.8', '28.3', '46.8', '10.8', 'Cours 10,80 € : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-155 — cours égal au haut : ni « sous » ni « au-dessus »' => ['10.8', '28.3', '46.8', '46.8', 'Cours 46,80 € : objectif bas 10,8, central 28,3, haut 46,8.'];
        yield 'RG-149 — séparateur de milliers' => ['1000', '1500', '2000', '1200', 'Cours 1 200,00 € : objectif bas 1 000, central 1 500, haut 2 000.'];
    }

    #[TestDox('RG-149 / RG-155 — Texte équivalent pour lecteur d\'écran, éléments absents omis, cours hors de la fourchette')]
    #[DataProvider('libelles')]
    public function testRG149Libelle(string $bas, ?string $central, string $haut, ?string $cours, string $attendu): void
    {
        self::assertSame($attendu, self::calculer($bas, $central, $haut, $cours)?->libelle);
    }
}
