<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

/**
 * Pourquoi la valeur de la ligne n'est pas tracée sur la frise (RG-178, RG-179, RG-188, RG-236, RG-237).
 */
final readonly class CourbeLigneAbsente
{
    private function __construct(
        public TypeCourbeAbsente $type,
        public ?\DateTimeImmutable $jour = null,
        public ?string $devise = null,
        public ?string $nom = null,
    ) {
    }

    public static function ratioManquant(): self
    {
        return new self(TypeCourbeAbsente::Ratio);
    }

    /**
     * @param string $instrument nom de l'ancien titre du rattachement le plus ancien
     */
    public static function ancienTitre(string $instrument, \DateTimeImmutable $jour): self
    {
        return new self(TypeCourbeAbsente::AncienTitre, $jour, nom: $instrument);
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

    /**
     * @param string $evenement libellé de l'événement dont l'effet ne concorde avec aucune division
     */
    public static function effetIntrouvable(string $evenement, \DateTimeImmutable $jour): self
    {
        return new self(TypeCourbeAbsente::Effet, $jour, nom: $evenement);
    }
}
