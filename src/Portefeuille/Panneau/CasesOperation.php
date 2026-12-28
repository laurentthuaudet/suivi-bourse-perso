<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Cases d'une opération dans un historique (RG-25) : quantité et cours vides pour une somme perçue ou un événement de titres,
 * tout vide pour une division (RG-221).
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
        return match ($type->famille()) {
            FamilleOperation::Division => new self(null, null, null, null),
            FamilleOperation::SommePercue, FamilleOperation::EvenementDeTitres => new self(null, null, null, $montant),
            FamilleOperation::Acquisition, FamilleOperation::Vente => new self($quantite, $cours, $devise, $montant),
        };
    }
}
