<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Une ligne de l'historique d'une ligne du portefeuille (RG-14, RG-25).
 */
final readonly class ElementHistorique
{
    public function __construct(
        public \DateTimeImmutable $date,
        public string $libelle,
        public ?Number $quantite,
        public ?Number $cours,
        public ?string $devise,
        public ?Number $montant,
        public Operation $operation,
    ) {
    }

    /**
     * Libellés et cases vides de RG-25 : quantité et cours vides pour un dividende, tout vide pour une division.
     */
    public static function depuisOperation(Operation $operation): self
    {
        return match ($operation->type) {
            TypeOperation::Division => new self($operation->date, self::libelleDivision($operation->ratioDivision()), null, null, null, null, $operation),
            TypeOperation::Dividende => new self($operation->date, $operation->type->libelle(), null, null, null, $operation->montantEur(), $operation),
            default => new self($operation->date, $operation->type->libelle(), $operation->quantite(), $operation->cours(), $operation->deviseCours, $operation->montantEur(), $operation),
        };
    }

    /**
     * Une division d'actions propose la saisie de son ratio (RG-24).
     */
    public function estDivision(): bool
    {
        return TypeOperation::Division === $this->operation->type;
    }

    public static function libelleDivision(?Number $ratio): string
    {
        return null === $ratio
            ? 'Division d\'actions (ratio à renseigner)'
            : \sprintf('Division d\'actions (ratio %s)', str_replace('.', ',', Decimal::compact($ratio)));
    }
}
