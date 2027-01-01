<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\EffetTitres;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\BornesLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Des bornes allant de la première opération à aujourd'hui donnent les chiffres du calcul de vie : les formules sont les mêmes (D8).
 */
final class EquivalencePeriodeTest extends TestPeriode
{
    #[TestDox('RG-277 — De la première opération à aujourd\'hui : mêmes chiffres par le calcul de période')]
    public function testRG277MemesChiffres(): void
    {
        $periode = self::periode('2021-01-05', '2026-12-01', true);
        $serie = F::serieCw8(['2021-01-04' => '300', '2022-06-01' => '340', '2024-03-01' => '420', '2026-12-01' => '525']);
        $alpha = F::ligne('Alpha', 'FR0000000001', '123.45', '2026-11-30');
        $beta = F::ligne('Beta', 'FR0000000002');
        $gamma = F::ligne('Gamma', 'FR0000000003', '12.5', '2026-12-01');
        $scission = F::operation($gamma, TypeOperation::Scission, '2023-06-12', null, null);

        $cas = [
            [$alpha, [
                F::achat($alpha, '2021-01-05', '10', '-900'),
                F::dividende($alpha, '2022-06-01', '15.30'),
                F::vente($alpha, '2022-06-01', '4', '520'),
                F::exclue(F::achat($alpha, '2023-02-06', '50', '-5000')),
                F::achat($alpha, '2024-03-01', '7', '-800'),
                F::division($alpha, '2025-01-06', '2'),
            ], []],
            [$beta, [
                F::achat($beta, '2022-06-01', '5', '-400'),
                F::vente($beta, '2024-03-01', '5', '610'),
                F::dividende($beta, '2024-05-02', '12'),
            ], []],
            [$gamma, [F::achat($gamma, '2022-01-03', '60', '-3000'), $scission], [EffetTitres::deLEvenement($scission, null, F::nombre('60'), F::nombre('45'))]],
        ];

        $vie = [];
        $bornees = [];
        foreach ($cas as [$ligne, $operations, $effets]) {
            $operationsLigne = OperationsLigne::depuis($operations, $effets);
            $vie[] = CalculPerformance::ligne($ligne, $operationsLigne);
            $bornees[] = CalculPerformance::ligne($ligne, $operationsLigne, BornesLigne::calculer($periode, $ligne, $operationsLigne, CoursDeLaLigne::aucun()));
        }

        foreach ($vie as $rang => $attendue) {
            $bornee = $bornees[$rang];
            self::assertNotNull($attendue->performance);
            self::assertSame(self::resume($attendue), self::resume($bornee));
            self::assertSame(ComparaisonCw8::ligne($attendue, $serie)->ecart, ComparaisonCw8::ligne($bornee, $serie, $periode)->ecart);
        }
        $totalVie = CalculPerformance::portefeuille($vie);
        $totalBorne = CalculPerformance::portefeuille($bornees, $periode);
        self::assertSame(
            [self::montant($totalVie->totalInvesti), self::montant($totalVie->gainTotal), $totalVie->performance, ComparaisonCw8::portefeuille($vie, $totalVie, $serie)->performance],
            [self::montant($totalBorne->totalInvesti), self::montant($totalBorne->gainTotal), $totalBorne->performance, ComparaisonCw8::portefeuille($bornees, $totalBorne, $serie, $periode)->performance],
        );
    }

    /**
     * @return list<string|float|null>
     */
    private static function resume(PerformanceLigne $ligne): array
    {
        return [...self::chiffres($ligne), self::montant($ligne->quantite), $ligne->performance];
    }
}
