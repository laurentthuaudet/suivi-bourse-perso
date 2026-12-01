<?php

declare(strict_types=1);

namespace App\Performance;

use App\Entity\Ligne;
use BcMath\Number;

/**
 * Tout ce qu'affiche la liste pour une ligne (RG-08 à RG-13, RG-19, RG-23).
 */
final readonly class PerformanceLigne
{
    /**
     * @param list<Flux> $flux flux de la ligne, valeur actuelle comprise
     */
    public function __construct(
        public Ligne $ligne,
        public Number $quantite,
        public bool $divisionARenseigner,
        public Number $totalInvesti,
        public Number $totalPercu,
        public ?Number $valeurActuelle,
        public ?\DateTimeImmutable $dateValeurActuelle,
        public ?\DateTimeImmutable $coursDu,
        public ?float $performance,
        public bool $attenuee,
        public array $flux,
    ) {
    }

    /**
     * RG-10 : « Détenue » si la quantité détenue est strictement positive.
     */
    public function estDetenue(): bool
    {
        return $this->quantite->compare(0) > 0;
    }

    public function statut(): string
    {
        return $this->estDetenue() ? 'Détenue' : 'Soldée';
    }
}
