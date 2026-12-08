<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Une ligne du tableau des objectifs (RG-141 à RG-149), calculée sur les objectifs enregistrés.
 */
final readonly class LigneObjectifs
{
    public function __construct(
        public PerformanceLigne $performance,
        public ?Number $bas,
        public ?Number $central,
        public ?Number $haut,
        public bool $nonApplicable,
        public ?Number $cours,
        public ?string $devise,
        public bool $coursAncien,
        public ?Number $ecart,
        public ?Number $ecartExact,
        public ?Fourchette $fourchette,
    ) {
    }

    public function idLigne(): int
    {
        return $this->performance->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.');
    }
}
