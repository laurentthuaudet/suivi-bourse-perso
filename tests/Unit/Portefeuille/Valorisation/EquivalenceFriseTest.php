<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Valorisation;

use App\Cours\DivisionPubliee;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\ValeurDeLaLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Valorisation\ValorisationLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * La valeur à une date d'une période est le point de la courbe de la frise ce jour-là (D8), données fictives.
 */
final class EquivalenceFriseTest extends TestCase
{
    #[TestDox('RG-282 — Même valeur que la frise chaque jour tracé : autre devise, division recalée, détention interrompue')]
    public function testRG282MemeValeurQueLaFrise(): void
    {
        $ligne = F::ligne('Alpha', 'US0000000001', '31', '2026-12-01');
        $operations = OperationsLigne::depuis([
            F::achat($ligne, '2026-01-05', '10', '-900'),
            F::vente($ligne, '2026-02-02', '10', '1000'),
            F::achat($ligne, '2026-03-02', '7', '-700'),
            F::division($ligne, '2026-03-10', '3'),
            F::vente($ligne, '2026-05-04', '5', '200'),
        ]);
        $cours = F::coursDeLaLigne(
            [
                '2026-01-05' => '33.333333', '2026-01-20' => '35.7', '2026-02-02' => '36',
                '2026-03-02' => '38', '2026-03-09' => '39.1', '2026-03-11' => '117.9', '2026-03-13' => '40.2', '2026-04-01' => '41.17',
                '2026-05-04' => '43.33', '2026-06-01' => '44.44',
            ],
            'USD',
            ['2026-01-02' => '1.0837', '2026-03-05' => '1.1211', '2026-04-30' => '1.0999'],
            [new DivisionPubliee('2026-03-13', F::nombre('3'), F::nombre('1'))],
        );
        $performance = CalculPerformance::ligne($ligne, $operations);
        $courbe = ValeurDeLaLigne::calculer($performance, $operations, $cours, new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-05-04'))->courbe;
        self::assertNotNull($courbe);
        $valorisation = ValorisationLigne::de($operations, $cours);

        $compares = 0;
        foreach ($courbe['j'] as $indice => $numero) {
            $jour = new \DateTimeImmutable('@'.($numero * 86_400))->format('Y-m-d');
            // Dernier jour tracé (RG-177) et jour de clôture (RG-192) : la frise y suit d'autres règles. Le marqueur de coupure n'a pas de valeur.
            if (null === $courbe['c'][$indice] || $indice === \count($courbe['j']) - 1 || '2026-02-02' === $jour) {
                continue;
            }
            $valeur = $valorisation->valeurConnueAu($operations->parcours->quantiteAuSoir($jour), $jour);
            self::assertNotNull($valeur, $jour);
            self::assertSame($courbe['c'][$indice], (int) $valeur->round(2)->mul(100)->value, $jour);
            ++$compares;
        }
        self::assertGreaterThanOrEqual(8, $compares);
    }
}
