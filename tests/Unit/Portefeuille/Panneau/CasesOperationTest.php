<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau;

use App\Enum\TypeOperation;
use App\Portefeuille\Panneau\CasesOperation;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Règle des cases vides de RG-25, commune aux panneaux d'une ligne et d'un import (RG-132, RG-134).
 */
final class CasesOperationTest extends TestCase
{
    /**
     * @param array{?string, ?string, ?string, ?string} $attendu quantité, cours, devise, montant
     */
    #[DataProvider('cases')]
    #[TestDox('RG-25 — Cases vides selon le type : dividende sans quantité ni cours, division sans rien')]
    public function testRG25CasesVides(TypeOperation $type, array $attendu): void
    {
        $cases = CasesOperation::de($type, F::nombre('3'), F::nombre('10'), 'EUR', F::nombre('-30'));

        self::assertSame($attendu, [$cases->quantite?->value, $cases->cours?->value, $cases->devise, $cases->montant?->value]);
    }

    /**
     * @return iterable<string, array{TypeOperation, array{?string, ?string, ?string, ?string}}>
     */
    public static function cases(): iterable
    {
        yield 'RG-25 — achat : tout affiché' => [TypeOperation::Achat, ['3', '10', 'EUR', '-30']];
        yield 'RG-25 — vente : tout affiché' => [TypeOperation::Vente, ['3', '10', 'EUR', '-30']];
        yield 'RG-25 — transfert entrant : tout affiché' => [TypeOperation::TransfertEntrant, ['3', '10', 'EUR', '-30']];
        yield 'RG-25 — dividende : quantité et cours vides' => [TypeOperation::Dividende, [null, null, null, '-30']];
        yield 'RG-221 — remboursement : quantité et cours vides' => [TypeOperation::RemboursementCapital, [null, null, null, '-30']];
        yield 'RG-221 — fusion : quantité et cours vides' => [TypeOperation::Fusion, [null, null, null, '-30']];
        yield 'RG-25 — division : tout vide' => [TypeOperation::Division, [null, null, null, null]];
    }
}
