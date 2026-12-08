<?php

declare(strict_types=1);

namespace App\Tests\Unit\Form;

use App\Form\ObjectifLigneType;
use App\Objectif\SaisieObjectif;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

final class ObjectifLigneTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function champs(): iterable
    {
        yield 'RG-144 — décimal' => ['28,3', true];
        yield 'RG-144 — champ vide' => [null, true];
        yield 'RG-144 — champ à espaces' => [' ', true];
        yield 'RG-144 — zéro' => ['0', false];
        yield 'RG-144 — texte' => ['abc', false];
        yield 'RG-144 — 5 décimales' => ['10,12345', false];
    }

    #[TestDox('RG-144 — Champ accepté, ou refusé avec le message « L\'objectif doit être un nombre strictement positif… »')]
    #[DataProvider('champs')]
    public function testRG144Champ(?string $saisie, bool $accepte): void
    {
        $violations = Validation::createValidator()->validate($saisie, new Callback(ObjectifLigneType::validerChamp(...)));

        self::assertCount($accepte ? 0 : 1, $violations);
        if (!$accepte) {
            self::assertSame(SaisieObjectif::MESSAGE, $violations->get(0)->getMessage());
        }
    }

    /**
     * @return iterable<string, array{?string, ?string, ?string, bool}>
     */
    public static function ordres(): iterable
    {
        yield 'RG-145 — bas < central < haut' => ['10,8', '28,3', '46,8', true];
        yield 'RG-145 — bas = central = haut accepté' => ['10', '10', '10', true];
        yield 'RG-145 — bas = central accepté' => ['10', '10', '20', true];
        yield 'RG-145 — central = haut accepté' => ['10', '20', '20', true];
        yield 'RG-145 — aucun objectif' => [null, null, null, true];
        yield 'RG-145 — un seul objectif (central)' => [null, '28,3', null, true];
        yield 'RG-145 — bas > central (CA : Objectif bas au-dessus du central)' => ['30', '28,3', null, false];
        yield 'RG-145 — central > haut, bas vide' => [null, '30', '20', false];
        yield 'RG-145 — bas > haut, central vide' => ['30', null, '20', false];
        yield 'RG-145 — bas > central > haut' => ['30', '25', '20', false];
        yield 'RG-145 — champs vides non comparés' => ['10', '', '20', true];
        yield 'RG-145 — séparateur de milliers : 1 500 > 999' => ['1 500', '999', null, false];
        yield 'RG-145 — erreur de format : seule l\'erreur de format est affichée, aucun ordre vérifié' => ['30', '28,3', 'abc', true];
        yield 'RG-145 — erreur de format sur le bas : aucun ordre vérifié' => ['abc', '30', '20', true];
    }

    #[TestDox('RG-145 — Ordre bas ≤ central ≤ haut, champs vides non comparés, ordre vérifié seulement entre valeurs valides')]
    #[DataProvider('ordres')]
    public function testRG145Ordre(?string $bas, ?string $central, ?string $haut, bool $accepte): void
    {
        $violations = Validation::createValidator()->validate(
            ['bas' => $bas, 'central' => $central, 'haut' => $haut, 'na' => false],
            new Callback(ObjectifLigneType::validerOrdre(...)),
        );

        self::assertCount($accepte ? 0 : 1, $violations);
        if (!$accepte) {
            self::assertSame(ObjectifLigneType::ORDRE_INVALIDE, $violations->get(0)->getMessage());
        }
    }

    #[TestDox('RG-145 — L\'ordre est vérifié aussi pour une ligne cochée « N/A »')]
    public function testRG145LigneNonApplicable(): void
    {
        $violations = Validation::createValidator()->validate(
            ['bas' => '30', 'central' => '28,3', 'haut' => null, 'na' => true],
            new Callback(ObjectifLigneType::validerOrdre(...)),
        );

        self::assertCount(1, $violations);
    }
}
