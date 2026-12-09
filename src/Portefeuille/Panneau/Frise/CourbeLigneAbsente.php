<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

/**
 * Pourquoi la valeur de la ligne n'est pas tracée sur la frise (RG-178, RG-179, RG-188).
 */
final readonly class CourbeLigneAbsente
{
    private function __construct(
        public TypeCourbeAbsente $type,
        public ?\DateTimeImmutable $jour = null,
        public ?string $devise = null,
    ) {
    }

    public static function ratioManquant(): self
    {
        return new self(TypeCourbeAbsente::Ratio);
    }

    public static function coursInconnu(\DateTimeImmutable $jour): self
    {
        return new self(TypeCourbeAbsente::Cours, $jour);
    }

    public static function tauxInconnu(\DateTimeImmutable $jour, string $devise): self
    {
        return new self(TypeCourbeAbsente::Taux, $jour, $devise);
    }

    public static function divisionIntrouvable(\DateTimeImmutable $jour): self
    {
        return new self(TypeCourbeAbsente::Division, $jour);
    }
}
