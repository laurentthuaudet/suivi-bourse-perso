<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Commun;

use App\Portefeuille\Commun\OperationsLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OperationsLigneTest extends TestCase
{
    #[TestDox('RG-95 / RG-97 — Retenues sans les exclues, ordre conservé, nombre d\'exclues ; toutes conservées exclues comprises')]
    public function testRG95SeparationEtOrdre(): void
    {
        $ligne = F::ligne();
        $achat = F::achat($ligne, '2025-01-01', '10', '-1000');
        $dividende = F::exclue(F::dividende($ligne, '2025-02-01', '10'));
        $division = F::exclue(F::division($ligne, '2025-03-01', null));
        $vente = F::vente($ligne, '2025-04-01', '5', '600');

        $operations = OperationsLigne::depuis([$achat, $dividende, $division, $vente]);

        self::assertSame([$achat, $dividende, $division, $vente], $operations->toutes);
        self::assertSame([$achat, $vente], $operations->retenues);
        self::assertSame(2, $operations->nombreExclues);
    }

    #[TestDox('RG-95 / RG-97 — Ligne sans opération : objet vide, aucune exclue')]
    public function testRG95LigneSansOperation(): void
    {
        $operations = OperationsLigne::depuis([]);

        self::assertSame([], $operations->toutes);
        self::assertSame([], $operations->retenues);
        self::assertSame(0, $operations->nombreExclues);
    }

    #[TestDox('RG-97 — Une seule exclue : nombre 1 ; toutes exclues : retenues vides')]
    public function testRG97NombreExclues(): void
    {
        $ligne = F::ligne();
        $unique = F::exclue(F::achat($ligne, '2025-01-01', '10', '-1000'));

        $operations = OperationsLigne::depuis([$unique]);

        self::assertSame(1, $operations->nombreExclues);
        self::assertSame([], $operations->retenues);
    }
}
