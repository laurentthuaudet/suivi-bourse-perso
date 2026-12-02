<?php

declare(strict_types=1);

namespace App\Import;

final readonly class ResultatSuppression
{
    public function __construct(
        public int $nbOperations,
        public int $nbLignes,
    ) {
    }

    /**
     * Compte rendu affiché après la suppression d'un import (RG-32).
     */
    public function message(): string
    {
        return \sprintf('Import supprimé : %d opération(s) et %d ligne(s) supprimée(s).', $this->nbOperations, $this->nbLignes);
    }
}
