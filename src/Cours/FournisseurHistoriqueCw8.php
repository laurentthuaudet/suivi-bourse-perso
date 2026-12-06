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
     * @param \DateTimeImmutable $depuis plus ancienne date dont le cours est utile (la source en renvoie au moins depuis cette date)
     */
    public function demander(\DateTimeImmutable $depuis): HistoriqueCw8Attendu;
}
