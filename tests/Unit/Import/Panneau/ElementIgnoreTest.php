<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import\Panneau;

use App\Entity\OperationIgnoree;
use App\Enum\TypeOperation;
use App\Import\Panneau\ElementIgnore;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Ligne de la section « Opérations ignorées » (RG-134) : l'opération telle que lue dans le fichier.
 */
final class ElementIgnoreTest extends TestCase
{
    /**
     * @param array{string, ?string, ?string} $attendu libellé, quantité, montant
     */
    #[DataProvider('operations')]
    #[TestDox('RG-134 — Libellé, quantité et montant d\'une opération ignorée, cases vides de RG-25 ; division sans ratio')]
    public function testRG134LibelleEtCases(TypeOperation $type, ?string $quantite, ?string $montant, array $attendu): void
    {
        $element = ElementIgnore::depuisOperation($this->ignoree($type, $quantite, $montant));

        self::assertSame($attendu, [$element->libelle, $element->quantite?->value, $element->montant?->value]);
    }

    /**
     * @return iterable<string, array{TypeOperation, ?string, ?string, array{string, ?string, ?string}}>
     */
    public static function operations(): iterable
    {
        yield 'RG-134 — achat' => [TypeOperation::Achat, '10', '-1000', ['Achat', '10.000000', '-1000.00']];
        yield 'RG-134 — vente de 30 actions : quantité « -30 »' => [TypeOperation::Vente, '-30', '2696.5', ['Vente', '-30.000000', '2696.50']];
        yield 'RG-134 — transfert entrant : montant calculé comme à l\'import (RG-07), signé' => [TypeOperation::TransfertEntrant, '30', '-2400', ['Transfert entrant', '30.000000', '-2400.00']];
        yield 'RG-134 — dividende sans quantité' => [TypeOperation::Dividende, null, '100.8', ['Dividende', null, '100.80']];
        yield 'RG-134 — division d\'actions : « Division d\'actions » seule, sans ratio, quantité ni montant' => [TypeOperation::Division, null, null, ['Division d\'actions', null, null]];
        yield 'RG-134 / RG-221 — remboursement de capital' => [TypeOperation::RemboursementCapital, null, '50', ['Remboursement de capital', null, '50.00']];
        yield 'RG-134 / RG-221 — fusion sans montant' => [TypeOperation::Fusion, null, null, ['Fusion', null, null]];
        yield 'RG-134 — quantité décimale' => [TypeOperation::Achat, '2.5', '-25', ['Achat', '2.500000', '-25.00']];
    }

    #[TestDox('RG-134 — Instrument : nom et code ISIN tels qu\'écrits dans le fichier')]
    public function testRG134InstrumentDuFichier(): void
    {
        $element = ElementIgnore::depuisOperation($this->ignoree(TypeOperation::Achat, '1', '-10'));

        self::assertSame(['Sanofi (nom du fichier)', 'FR0000120578'], [$element->instrument, $element->isin]);
    }

    private function ignoree(TypeOperation $type, ?string $quantite, ?string $montant): OperationIgnoree
    {
        return new OperationIgnoree(
            import: F::import(),
            ligneFichier: 2,
            type: $type,
            date: new \DateTimeImmutable('2021-01-05'),
            isin: 'FR0000120578',
            instrument: 'Sanofi (nom du fichier)',
            quantite: null === $quantite ? null : F::nombre($quantite),
            montantEur: null === $montant ? null : F::nombre($montant),
        );
    }
}
