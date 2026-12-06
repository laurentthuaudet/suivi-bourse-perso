<?php

declare(strict_types=1);

namespace App\Performance;

use App\Entity\Ligne;
use BcMath\Number;

/**
 * Tout ce qu'affiche la liste pour une ligne (RG-08 à RG-13, RG-19, RG-23, RG-59).
 */
final readonly class PerformanceLigne
{
    /**
     * @param list<Flux> $flux           flux de la ligne, valeur actuelle comprise
     * @param list<Flux> $fluxOperations flux des seules opérations retenues (RG-90), valeur actuelle exclue : ils alimentent le placement CW8 (RG-101)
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
        public bool $moinsDUnAn,
        public ?Number $gain,
        public array $flux,
        public int $nombreExclues,
        public array $fluxOperations,
    ) {
    }

    /**
     * RG-10 : « Détenue » si la quantité détenue est strictement positive.
     */
    public function estDetenue(): bool
    {
        return $this->quantite->compare(0) > 0;
    }

    /**
     * RG-28 : dernier cours en euros d'une ligne détenue, `null` sans cours connu ou pour une ligne soldée.
     */
    public function dernierCours(): ?Number
    {
        return null === $this->coursDu ? null : $this->ligne->coursEur();
    }

    /**
     * RG-64 : le cours de cette ligne détenue est antérieur à la date des derniers cours du portefeuille (RG-63).
     */
    public function coursPlusAncienQue(?\DateTimeImmutable $dateDerniersCours): bool
    {
        return null !== $this->coursDu && null !== $dateDerniersCours && $this->coursDu < $dateDerniersCours;
    }

    public function statut(): string
    {
        return $this->estDetenue() ? 'Détenue' : 'Soldée';
    }
}
