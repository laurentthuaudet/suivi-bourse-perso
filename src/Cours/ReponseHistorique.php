<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Réponse lue d'une demande d'historique d'une ligne : cours tels que cotés ce jour-là et divisions publiées (RG-180, RG-190).
 */
final readonly class ReponseHistorique
{
    /**
     * @param array<string, Number> $cours     clôture cotée par jour « AAAA-MM-JJ », dans la période demandée
     * @param list<DivisionPubliee> $divisions divisions datées à partir du début de la période demandée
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
