<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Cours d'une action obtenu en ligne, dans sa devise de cotation.
 */
final readonly class CoursObtenu
{
    public function __construct(
        public Number $valeur,
        public string $devise,
        public \DateTimeImmutable $date,
    ) {
    }
}
