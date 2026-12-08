<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Étendue des cours du CW8 conservés : plus ancien jour, dernier jour et cours de celui-ci.
 */
final readonly class BornesCoursCw8
{
    public function __construct(
        public \DateTimeImmutable $plusAncienJour,
        public \DateTimeImmutable $dernierJour,
        public Number $clotureDuDernierJour,
    ) {
    }
}
