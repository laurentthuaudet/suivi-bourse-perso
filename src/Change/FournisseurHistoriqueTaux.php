<?php

declare(strict_types=1);

namespace App\Change;

/**
 * Source en ligne de la série des taux de change quotidiens d'une devise (RG-184).
 */
interface FournisseurHistoriqueTaux
{
    /**
     * Lance la demande sans attendre la réponse.
     *
     * @param \DateTimeImmutable      $du premier jour demandé, inclus
     * @param \DateTimeImmutable|null $au jour de fin, exclu ; `null` : jusqu'au jour même
     */
    public function demander(string $devise, \DateTimeImmutable $du, ?\DateTimeImmutable $au = null): TauxAttendus;
}
