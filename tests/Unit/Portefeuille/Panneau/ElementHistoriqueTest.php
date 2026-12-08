<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau;

use App\Portefeuille\Panneau\ElementHistorique;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ElementHistoriqueTest extends TestCase
{
    #[TestDox('RG-25 — Libellés : « Achat », « Vente », « Transfert entrant », « Dividende »')]
    public function testRG25Libelles(): void
    {
        $ligne = F::ligne();
        $libelles = array_map(
            static fn ($o): string => ElementHistorique::depuisOperation($o)->libelle,
            [F::achat($ligne, '2024-01-01', '1', '-10'), F::vente($ligne, '2024-02-01', '1', '11'), F::transfert($ligne, '2024-03-01', '1', '-10'), F::dividende($ligne, '2024-04-01', '1')],
        );

        self::assertSame(['Achat', 'Vente', 'Transfert entrant', 'Dividende'], $libelles);
    }

    #[TestDox('RG-25 — Libellé d\'une division selon son ratio')]
    #[DataProvider('divisions')]
    public function testRG25LibelleDivision(?string $ratio, string $libelle): void
    {
        self::assertSame($libelle, ElementHistorique::depuisOperation(F::division(F::ligne(), '2024-06-01', $ratio))->libelle);
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function divisions(): iterable
    {
        yield 'RG-25 — division renseignée (ratio 10)' => ['10', 'Division d\'actions (ratio 10)'];
        yield 'RG-25 — division sans ratio' => [null, 'Division d\'actions (ratio à renseigner)'];
        yield 'RG-25 — ratio décimal avec la virgule' => ['0.5', 'Division d\'actions (ratio 0,5)'];
    }

    #[TestDox('RG-25 — Dividende : quantité et cours vides, montant affiché')]
    public function testRG25Dividende(): void
    {
        $element = ElementHistorique::depuisOperation(F::dividende(F::ligne(), '2022-05-10', '100.80'));

        self::assertNull($element->quantite);
        self::assertNull($element->cours);
        self::assertSame('100.80', $element->montant?->value);
    }

    #[TestDox('RG-25 — Division : quantité, cours et montant vides')]
    public function testRG25Division(): void
    {
        $element = ElementHistorique::depuisOperation(F::division(F::ligne(), '2024-06-01', '10'));

        self::assertNull($element->quantite);
        self::assertNull($element->cours);
        self::assertNull($element->montant);
        self::assertTrue($element->estDivision());
    }
}
