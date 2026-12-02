<?php

declare(strict_types=1);

namespace App\Import;

final readonly class ResultatImport
{
    public function __construct(
        public int $nbImportees,
        public int $nbIgnorees,
    ) {
    }

    /**
     * Compte rendu affiché après l'import (RG-01, RG-04).
     */
    public function message(): string
    {
        return \sprintf('%d opération(s) importée(s), %d déjà présente(s) ignorée(s).', $this->nbImportees, $this->nbIgnorees);
    }
}
