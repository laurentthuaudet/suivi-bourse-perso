<?php

declare(strict_types=1);

namespace App\Tests\Unit\Objectif;

use App\Objectif\SaisieObjectif;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SaisieObjectifTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function saisiesAcceptees(): iterable
    {
        yield 'RG-144 — virgule' => ['28,3', '28.3000'];
        yield 'RG-144 — point, identique à la virgule' => ['28.3', '28.3000'];
        yield 'RG-144 — séparateur de milliers' => ['1 234,5', '1234.5000'];
        yield 'RG-144 — espace en début et en fin' => ['  12,5  ', '12.5000'];
        yield 'RG-144 — espace insécable (U+00A0) comme séparateur' => ["1\u{00A0}234,5", '1234.5000'];
        yield 'RG-144 — espace fine insécable (U+202F) comme séparateur' => ["1\u{202F}234,5", '1234.5000'];
        yield 'RG-144 — 4 décimales' => ['10,1234', '10.1234'];
        yield 'RG-144 — zéros finaux non comptés (5 décimales écrites)' => ['10,12340', '10.1234'];
        yield 'RG-144 — zéros finaux non comptés (6 décimales écrites)' => ['10,123400', '10.1234'];
        yield 'RG-144 — borne haute' => ['9999999,9999', '9999999.9999'];
        yield 'RG-144 — entier' => ['46', '46.0000'];
        yield 'RG-144 — plus petite valeur' => ['0,0001', '0.0001'];
        yield 'RG-144 — objectif de la maquette' => ['10,8', '10.8000'];
    }

    #[TestDox('RG-144 — Saisie acceptée et valeur lue (CA : Objectif décimal)')]
    #[DataProvider('saisiesAcceptees')]
    public function testRG144Acceptees(string $saisie, string $attendu): void
    {
        self::assertTrue(SaisieObjectif::estValide($saisie));
        self::assertFalse(SaisieObjectif::estVide($saisie));
        self::assertSame($attendu, SaisieObjectif::lire($saisie)?->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function saisiesRefusees(): iterable
    {
        yield 'RG-144 — zéro (CA : Objectif nul)' => ['0'];
        yield 'RG-144 — zéro décimal' => ['0,0000'];
        yield 'RG-144 — négatif' => ['-5'];
        yield 'RG-144 — texte' => ['abc'];
        yield 'RG-144 — deux virgules' => ['12,34,5'];
        yield 'RG-144 — notation scientifique' => ['1e3'];
        yield 'RG-144 — 5 décimales' => ['10,12345'];
        yield 'RG-144 — 5 décimales significatives après des zéros' => ['0,00001'];
        yield 'RG-144 — dix millions' => ['10000000'];
        yield 'RG-144 — au-delà de dix millions' => ['10000000,5'];
        yield 'RG-144 — signe plus' => ['+5'];
        yield 'RG-144 — virgule finale' => ['5,'];
        yield 'RG-144 — virgule initiale' => [',5'];
        yield 'RG-144 — deux nombres séparés par une espace puis un texte' => ['12 abc'];
    }

    #[TestDox('RG-144 — Saisie refusée')]
    #[DataProvider('saisiesRefusees')]
    public function testRG144Refusees(string $saisie): void
    {
        self::assertFalse(SaisieObjectif::estValide($saisie));
        self::assertNull(SaisieObjectif::lire($saisie));
        self::assertFalse(SaisieObjectif::estVide($saisie));
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function saisiesVides(): iterable
    {
        yield 'RG-144 — champ vide' => [''];
        yield 'RG-144 — champ absent' => [null];
        yield 'RG-144 — espaces seuls' => ['   '];
        yield 'RG-144 — espaces insécables seuls' => ["\u{00A0}\u{202F}"];
    }

    #[TestDox('RG-144 — Champ vidé : valide, aucun objectif (l\'objectif est effacé)')]
    #[DataProvider('saisiesVides')]
    public function testRG144Vides(?string $saisie): void
    {
        self::assertTrue(SaisieObjectif::estVide($saisie));
        self::assertTrue(SaisieObjectif::estValide($saisie));
        self::assertNull(SaisieObjectif::lire($saisie));
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function affichages(): iterable
    {
        yield 'RG-144 — « 10,80 » saisi s\'affiche « 10,8 »' => ['10.8000', '10,8'];
        yield 'RG-144 — « 46 » s\'affiche « 46 »' => ['46.0000', '46'];
        yield 'RG-144 — séparateur de milliers' => ['1234.5000', '1 234,5'];
        yield 'RG-144 — 4 décimales' => ['10.1234', '10,1234'];
        yield 'RG-144 — sans objectif' => [null, ''];
    }

    #[TestDox('RG-144 — Objectif affiché tel qu\'enregistré, sans zéro inutile')]
    #[DataProvider('affichages')]
    public function testRG144Affichage(?string $enregistre, string $attendu): void
    {
        self::assertSame($attendu, SaisieObjectif::afficher(null === $enregistre ? null : F::nombre($enregistre)));
    }

    #[TestDox('RG-144 — Le texte affiché dans le champ est relu à l\'identique (séparateur de milliers compris)')]
    public function testRG144AfficheRelu(): void
    {
        $affiche = SaisieObjectif::afficher(F::nombre('1234.5'));

        self::assertSame('1234.5000', SaisieObjectif::lire($affiche)?->value);
    }
}
