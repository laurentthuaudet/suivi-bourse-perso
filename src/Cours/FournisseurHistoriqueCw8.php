<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Source en ligne de l'historique des cours de clôture du CW8 (RG-106, RG-107).
 */
interface FournisseurHistoriqueCw8
{
    /**
     * Lance la demande sans attendre la réponse, pour qu'elle progresse pendant la récupération du cours des lignes.
     *
     * @param \DateTimeImmutable      $du premier jour demandé, inclus
     * @param \DateTimeImmutable|null $au jour de fin, exclu ; `null` : jusqu'au jour même
     */
    public function demander(\DateTimeImmutable $du, ?\DateTimeImmutable $au = null): HistoriqueCw8Attendu;
}
