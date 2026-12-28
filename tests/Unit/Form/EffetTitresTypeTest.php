<?php

declare(strict_types=1);

namespace App\Tests\Unit\Form;

use App\Form\EffetTitresType;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

final class EffetTitresTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, ?string}> saisie, nombre retenu ou `null` si refusée
     */
    public static function nombres(): iterable
    {
        yield 'RG-224 — entier' => ['142', '142'];
        yield 'RG-224 — virgule' => ['142,5', '142.5'];
        yield 'RG-224 — point' => ['142.5', '142.5'];
        yield 'RG-224 — 0,000001' => ['0,000001', '0.000001'];
        yield 'RG-234 — vide' => [null, null];
        yield 'RG-234 — zéro' => ['0', null];
        yield 'RG-234 — négatif' => ['-1', null];
        yield 'RG-234 — illisible' => ['abc', null];
        yield 'RG-234 — vaut 0 une fois arrondi' => ['0,0000001', null];
        yield 'RG-234 — hors limites' => ['10000000000000', null];
    }

    #[DataProvider('nombres')]
    #[TestDox('RG-224 / RG-234 — Nombre d\'actions accepté ou refusé avec « Le nombre d\'actions doit être un nombre strictement positif. »')]
    public function testRG234Nombre(?string $saisie, ?string $attendu): void
    {
        $violations = Validation::createValidator()->validate($saisie, new Callback(EffetTitresType::validerLeNombre(...)));

        self::assertCount(null === $attendu ? 1 : 0, $violations);
        if (null === $attendu) {
            self::assertSame(EffetTitresType::NOMBRE_INVALIDE, $violations->get(0)->getMessage());

            return;
        }
        self::assertSame(0, EffetTitresType::nombreSaisi($saisie)->compare(Fabrique::nombre($attendu)));
    }
}
