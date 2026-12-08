<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Cases d'une opération dans un historique (RG-25) : quantité et cours vides pour un dividende, tout vide pour une division.
 * Règle commune au panneau d'une ligne et au panneau d'un import (RG-132, RG-134).
 */
final readonly class CasesOperation
{
    private function __construct(
        public ?Number $quantite,
        public ?Number $cours,
        public ?string $devise,
        public ?Number $montant,
    ) {
    }

    public static function de(TypeOperation $type, ?Number $quantite, ?Number $cours, ?string $devise, ?Number $montant): self
    {
        return match ($type) {
            TypeOperation::Division => new self(null, null, null, null),
            TypeOperation::Dividende => new self(null, null, null, $montant),
            default => new self($quantite, $cours, $devise, $montant),
        };
    }
}
