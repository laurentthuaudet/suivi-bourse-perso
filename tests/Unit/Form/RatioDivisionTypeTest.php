<?php

declare(strict_types=1);

namespace App\Tests\Unit\Form;

use App\Form\RatioDivisionType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

final class RatioDivisionTypeTest extends TestCase
{
    #[TestDox('RG-24 — Ratio accepté ou refusé avec « Le ratio doit être un nombre strictement positif. »')]
    #[DataProvider('saisies')]
    public function testRG24Validation(?string $saisie, bool $accepte): void
    {
        $violations = Validation::createValidator()->validate($saisie, new Callback(RatioDivisionType::valider(...)));

        if ($accepte) {
            self::assertCount(0, $violations);

            return;
        }
        self::assertCount(1, $violations);
        self::assertSame(RatioDivisionType::RATIO_INVALIDE, $violations->get(0)->getMessage());
    }

    /**
     * @return iterable<string, array{?string, bool}>
     */
    public static function saisies(): iterable
    {
        yield 'RG-24 — ratio entier' => ['10', true];
        yield 'RG-24 — ratio décimal avec virgule' => ['1,5', true];
        yield 'RG-24 — ratio décimal avec point' => ['1.5', true];
        yield 'RG-24 — ratio inférieur à 1' => ['0,5', true];
        yield 'RG-24 — ratio égal à 1' => ['1', true];
        yield 'RG-24 — champ vide (ratio effacé)' => [null, true];
        yield 'RG-24 — ratio nul' => ['0', false];
        yield 'RG-24 — ratio négatif' => ['-2', false];
        yield 'RG-24 — ratio « abc »' => ['abc', false];
        yield 'RG-24 — nombre hors limites' => ['10000000000000', false];
        yield 'RG-24 — ratio qui vaut 0 une fois arrondi à 6 décimales' => ['0,0000001', false];
        yield 'RG-24 — ratio de 0,000001' => ['0,000001', true];
        yield 'RG-24 — ratio à plus de 6 décimales (arrondi à l\'enregistrement)' => ['1,23456789', true];
    }
}
