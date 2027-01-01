<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Chiffres clés du portefeuille (RG-15, RG-19, RG-27, RG-60, RG-61, RG-63, RG-244).
 */
final readonly class PerformancePortefeuille
{
    /**
     * @param Number|null $totalInvesti     `null`, comme le total perçu, quand toutes les lignes de la période sont écartées (RG-288)
     * @param float|null  $rendementPeriode renseigné sur une période choisie seulement (RG-287)
     */
    public function __construct(
        public ?Number $totalInvesti,
        public ?Number $totalPercu,
        public ?Number $valeurActuelle,
        public ?Number $gainTotal,
        public ?float $performance,
        public bool $moinsDUnAn,
        public bool $aDesLignesDetenues,
        public ?\DateTimeImmutable $dateDerniersCours,
        public ?float $rendementPeriode = null,
    ) {
    }

    /**
     * RG-244 : l'argent sorti pour acheter et pas encore revenu, total investi moins total perçu (RG-27) ; il peut être négatif.
     */
    public function argentNetEngage(): ?Number
    {
        return null === $this->totalPercu ? null : $this->totalInvesti?->sub($this->totalPercu);
    }
}
