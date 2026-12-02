<?php

declare(strict_types=1);

namespace App\Performance;

use BcMath\Number;

/**
 * Ligne « Total portefeuille » (RG-15, RG-19).
 */
final readonly class PerformancePortefeuille
{
    public function __construct(
        public Number $totalInvesti,
        public Number $totalPercu,
        public ?Number $valeurActuelle,
        public ?float $performance,
        public bool $attenuee,
    ) {
    }
}
