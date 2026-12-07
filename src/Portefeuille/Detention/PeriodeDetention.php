<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Portefeuille\Commun\Jours;

/**
 * Une période pendant laquelle la quantité détenue était strictement positive (RG-87) ; sans fin, elle court jusqu'à aujourd'hui.
 */
final readonly class PeriodeDetention
{
    public function __construct(
        public \DateTimeImmutable $debut,
        public ?\DateTimeImmutable $fin,
    ) {
    }

    public function jours(\DateTimeImmutable $aujourdhui): int
    {
        return Jours::entre($this->debut, $this->fin ?? $aujourdhui);
    }
}
