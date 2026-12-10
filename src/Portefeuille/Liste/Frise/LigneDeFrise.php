<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste\Frise;

use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\ValeurDeLaLigne;
use App\Portefeuille\Performance\PerformanceLigne;

/**
 * Ce que la frise du portefeuille (RG-196) prend d'une ligne : sa performance, ses opérations et sa valeur jour après jour,
 * calculées comme pour sa propre frise ; `valeur` est `null` pour une ligne sans flux retenu (RG-204).
 */
final readonly class LigneDeFrise
{
    public function __construct(
        public PerformanceLigne $performance,
        public OperationsLigne $operations,
        public ?ValeurDeLaLigne $valeur,
    ) {
    }
}
