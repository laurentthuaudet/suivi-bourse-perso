<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Portefeuille\Detention\JourDeParcours;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ParcoursQuantitesTest extends TestCase
{
    #[TestDox('RG-09 / RG-87 — Chaque jour : quantité après les divisions, après les achats, puis après les ventes')]
    public function testRG09QuantitesDeChaqueEtape(): void
    {
        $ligne = F::ligne();
        $vente = F::vente($ligne, '2025-02-03', '4', '160');
        $achat = F::achat($ligne, '2025-02-03', '2', '-80');
        $division = F::division($ligne, '2025-02-03', '3');
        $premier = F::achat($ligne, '2025-01-02', '10', '-1000');

        $parcours = ParcoursQuantites::parcourir([$vente, $achat, $division, $premier]);

        self::assertFalse($parcours->divisionARenseigner);
        self::assertSame(
            ['2025-01-02' => ['0', '10', '10'], '2025-02-03' => ['30', '32', '28']],
            array_map(static fn (JourDeParcours $j): array => array_map(Decimal::compact(...), [$j->apresDivisions, $j->apresAchats, $j->apresVentes]), $parcours->jours),
        );
        self::assertSame('2025-02-03', $parcours->jours['2025-02-03']->date->format('Y-m-d'));
        self::assertSame([$vente, $achat, $division], $parcours->jours['2025-02-03']->operations);
    }

    #[TestDox('RG-09 — Division sans ratio : ignorée et signalée')]
    public function testRG09DivisionSansRatio(): void
    {
        $ligne = F::ligne();

        $parcours = ParcoursQuantites::parcourir([F::achat($ligne, '2025-01-02', '10', '-1000'), F::division($ligne, '2025-02-03', null)]);

        self::assertTrue($parcours->divisionARenseigner);
        self::assertSame('10', Decimal::compact($parcours->jours['2025-02-03']->apresDivisions));
    }

    #[TestDox('RG-09 — Sans opération : aucun jour')]
    public function testRG09SansOperation(): void
    {
        self::assertSame([], ParcoursQuantites::parcourir([])->jours);
    }
}
