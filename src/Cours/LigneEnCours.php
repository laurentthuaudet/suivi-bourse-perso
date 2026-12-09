<?php

declare(strict_types=1);

namespace App\Cours;

use App\Entity\Ligne;

/**
 * Demandes d'historique d'une ligne lancées par ActualisationHistoriqueLignes::lancer() et pas encore lues.
 */
final readonly class LigneEnCours
{
    public function __construct(
        public Ligne $ligne,
        public int $id,
        public PlanHistorique $plan,
        public ?BornesCours $bornes,
        public EtatHistorique $etat,
        public \DateTimeImmutable $plusAncienneOperation,
        public ?\DateTimeImmutable $finDemandee,
        public ?HistoriqueLigneAttendu $complet,
        public ?HistoriqueLigneAttendu $present,
        public ?HistoriqueLigneAttendu $remontee,
    ) {
    }

    /**
     * Ligne détenue : demandée jusqu'au jour même, sujette au rechargement périodique et à la rupture (RG-182, RG-185).
     */
    public function estDetenue(): bool
    {
        return null === $this->finDemandee;
    }
}
