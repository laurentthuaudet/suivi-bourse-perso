<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Liste\Intervention\LigneACorriger;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\ResultatCw8;

/**
 * Tout ce que calcule la page « Lignes » sur toutes les lignes (RG-76) : lignes avec leurs indicateurs, chiffres clés (RG-61), comparaison
 * au CW8 (RG-105) et lignes à corriger (RG-245).
 */
final readonly class ListeDuPortefeuille
{
    /**
     * @param list<PerformanceLigne> $lignes    dans l'ordre par défaut (RG-26)
     * @param list<LigneACorriger>   $aCorriger dans l'ordre de RG-250
     */
    public function __construct(
        public array $lignes,
        public PerformancePortefeuille $chiffres,
        public ResultatCw8 $cw8,
        public array $aCorriger,
    ) {
    }
}
