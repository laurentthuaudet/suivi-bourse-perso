<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Liste\Frise\FrisePortefeuille;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\ResultatCw8;

/**
 * Tout ce que calcule la page « Lignes » sur toutes les lignes (RG-76) : lignes avec leurs indicateurs, chiffres clés (RG-61), comparaison
 * au CW8 (RG-105) et frise du portefeuille (RG-196, `null` sans ligne).
 */
final readonly class ListeDuPortefeuille
{
    /**
     * @param list<PerformanceLigne> $lignes dans l'ordre par défaut (RG-26)
     */
    public function __construct(
        public array $lignes,
        public PerformancePortefeuille $chiffres,
        public ResultatCw8 $cw8,
        public ?FrisePortefeuille $frise,
    ) {
    }
}
