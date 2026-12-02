<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\MontantTransfert;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class MontantTransfertTest extends TestCase
{
    #[TestDox('RG-07 — Transfert entrant : flux négatif = quantité × cours, converti hors euro')]
    #[DataProvider('transferts')]
    public function testRG07MontantTransfert(string $quantite, string $cours, ?string $taux, string $attendu): void
    {
        $montant = MontantTransfert::calculer(Fabrique::nombre($quantite), Fabrique::nombre($cours), null === $taux ? null : Fabrique::nombre($taux));

        self::assertSame($attendu, $montant->value);
    }

    /**
     * @return iterable<string, array{string, string, ?string, string}>
     */
    public static function transferts(): iterable
    {
        yield 'RG-07 — 30 × 80,00 EUR = -2 400,00 €' => ['30', '80.00', null, '-2400.00'];
        yield 'RG-07 — 10 × 100,00 USD à 0,90 € pour 1 USD = -900,00 €' => ['10', '100.00', '1.11111111', '-900.00'];
        yield 'RG-07 — arrondi unique au centime, moitié vers le haut' => ['1', '0.125', null, '-0.13'];
    }
}
