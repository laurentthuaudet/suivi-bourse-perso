<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Réponse lue d'une demande d'historique d'une ligne : cours tels que cotés ce jour-là et divisions publiées (RG-180, RG-190).
 *
 * Le fournisseur la construit en deux temps : la lecture brute de Yahoo porte tous les cours et toutes les divisions de la réponse,
 * puis la réponse rendue à l'appelant est ramenée à la période demandée.
 */
final readonly class ReponseHistorique
{
    /**
     * @param array<string, Number> $cours     clôture cotée par jour « AAAA-MM-JJ » ; dans la réponse rendue à l'appelant, uniquement ceux de la période demandée
     * @param list<DivisionPubliee> $divisions divisions publiées ; dans la réponse rendue à l'appelant, uniquement celles datées à partir du début de la période demandée
     */
    private function __construct(
        public IssueHistorique $issue,
        public ?string $devise = null,
        public array $cours = [],
        public array $divisions = [],
    ) {
    }

    /**
     * @param array<string, Number> $cours
     * @param list<DivisionPubliee> $divisions
     */
    public static function obtenu(string $devise, array $cours, array $divisions): self
    {
        return new self(IssueHistorique::Obtenu, $devise, $cours, $divisions);
    }

    public static function sansResultat(): self
    {
        return new self(IssueHistorique::SansResultat);
    }

    public static function echec(): self
    {
        return new self(IssueHistorique::Echec);
    }

    public function estObtenu(): bool
    {
        return IssueHistorique::Obtenu === $this->issue;
    }
}
