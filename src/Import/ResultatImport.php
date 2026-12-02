<?php

declare(strict_types=1);

namespace App\Import;

final readonly class ResultatImport
{
    public function __construct(
        public int $nbImportees,
        public int $nbIgnorees,
        public int $nbFichiers = 1,
    ) {
    }

    /**
     * Compte rendu affiché après l'import (RG-01, RG-04, RG-57).
     */
    public function message(): string
    {
        if ($this->nbFichiers > 1) {
            return \sprintf('%d fichiers importés : %d opération(s) importée(s), %d déjà présente(s) ignorée(s).', $this->nbFichiers, $this->nbImportees, $this->nbIgnorees);
        }

        return \sprintf('%d opération(s) importée(s), %d déjà présente(s) ignorée(s).', $this->nbImportees, $this->nbIgnorees);
    }
}
