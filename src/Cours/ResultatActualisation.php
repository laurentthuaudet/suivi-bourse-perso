<?php

declare(strict_types=1);

namespace App\Cours;

final readonly class ResultatActualisation
{
    /**
     * @param list<string> $indisponibles un message par ligne dont le cours n'a pas été obtenu (RG-17)
     */
    public function __construct(
        public int $obtenus,
        public int $total,
        public array $indisponibles,
    ) {
    }

    /**
     * RG-16.
     */
    public function message(): string
    {
        return \sprintf('Cours actualisés : %d sur %d.', $this->obtenus, $this->total);
    }
}
