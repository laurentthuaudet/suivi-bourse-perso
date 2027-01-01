<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\BornesLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Periode\Periode;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use BcMath\Number;
use PHPUnit\Framework\TestCase;

/**
 * Calcul d'une ligne sur une période, comme le fait le portefeuille : bornes, puis performance.
 */
abstract class TestPeriode extends TestCase
{
    /**
     * @param bool $finitAujourdhui vrai quand la fin de la période est le jour du calcul
     */
    protected static function periode(string $debut, string $fin, bool $finitAujourdhui = false): Periode
    {
        return new Periode(new \DateTimeImmutable($debut), new \DateTimeImmutable($fin), $finitAujourdhui);
    }

    /**
     * @param list<Operation>     $operations
     * @param list<EffetTitres>   $effets
     * @param list<ActionsRecues> $receptions
     */
    protected static function surPeriode(Periode $periode, Ligne $ligne, array $operations, CoursDeLaLigne $cours, array $effets = [], array $receptions = []): PerformanceLigne
    {
        $operationsLigne = OperationsLigne::depuis($operations, $effets, $receptions);

        return CalculPerformance::ligne($ligne, $operationsLigne, BornesLigne::calculer($periode, $ligne, $operationsLigne, $cours));
    }

    protected static function montant(?Number $montant): ?string
    {
        return $montant?->round(2)->value;
    }

    /**
     * Total investi, total perçu, valeur à la fin, gain, rendement et capital max engagé.
     *
     * @return list<string|null>
     */
    protected static function chiffres(PerformanceLigne $ligne): array
    {
        return array_map(
            self::montant(...),
            [$ligne->totalInvesti, $ligne->totalPercu, $ligne->valeurActuelle, $ligne->gain, $ligne->rendementTotal(), $ligne->capitalMax()],
        );
    }
}
