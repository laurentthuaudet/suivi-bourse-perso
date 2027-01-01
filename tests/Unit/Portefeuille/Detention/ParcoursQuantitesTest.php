<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Enum\TypeOperation;
use App\Portefeuille\Detention\JourDeParcours;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ParcoursQuantitesTest extends TestCase
{
    #[TestDox('RG-09 / RG-87 — Chaque jour : quantité après les achats (division comprise), puis après les ventes')]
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
            ['2025-01-02' => ['10', '10'], '2025-02-03' => ['32', '28']],
            array_map(static fn (JourDeParcours $j): array => array_map(Decimal::compact(...), [$j->apresAchats, $j->apresVentes]), $parcours->jours),
        );
        self::assertSame('2025-02-03', $parcours->jours['2025-02-03']->date->format('Y-m-d'));
        self::assertSame([$vente, $achat, $division], $parcours->jours['2025-02-03']->operations);
    }

    #[TestDox('RG-280 / RG-225 — Solde avant les achats d\'un jour : divisions et effets du jour compris, sans les achats, les actions reçues ni les ventes')]
    public function testRG280SoldeAvantAchats(): void
    {
        $ligne = F::ligne();
        $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2025-03-03', null, null);
        $emission = F::operation($ligne, TypeOperation::ActionsGratuites, '2025-03-03', null, null);

        $parcours = ParcoursQuantites::parcourir(
            [
                F::achat($ligne, '2025-01-02', '10', '-1000'),
                F::division($ligne, '2025-02-03', '2'),
                F::achat($ligne, '2025-02-03', '5', '-250'),
                F::vente($ligne, '2025-02-03', '4', '200'),
                $regroupement,
                $emission,
                F::achat($ligne, '2025-03-03', '1', '-50'),
            ],
            [EffetTitres::deLEvenement($regroupement, null, F::nombre('21'), F::nombre('7'))],
            [new ActionsRecues($emission, $ligne, F::nombre('3'))],
        );

        self::assertSame(
            ['2025-01-02' => ['0', '10', '10'], '2025-02-03' => ['20', '25', '21'], '2025-03-03' => ['7', '11', '11']],
            array_map(static fn (JourDeParcours $j): array => array_map(Decimal::compact(...), [$j->avantAchats, $j->apresAchats, $j->apresVentes]), $parcours->jours),
        );
    }

    #[TestDox('RG-09 — Division sans ratio : ignorée et signalée')]
    public function testRG09DivisionSansRatio(): void
    {
        $ligne = F::ligne();

        $parcours = ParcoursQuantites::parcourir([F::achat($ligne, '2025-01-02', '10', '-1000'), F::division($ligne, '2025-02-03', null)]);

        self::assertTrue($parcours->divisionARenseigner);
        self::assertSame('10', Decimal::compact($parcours->jours['2025-02-03']->apresAchats));
    }

    #[TestDox('RG-09 — Sans opération : aucun jour')]
    public function testRG09SansOperation(): void
    {
        self::assertSame([], ParcoursQuantites::parcourir([])->jours);
    }
}
