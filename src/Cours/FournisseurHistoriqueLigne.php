<?php

declare(strict_types=1);

namespace App\Cours;

use App\Entity\Ligne;

/**
 * Source en ligne de l'historique des cours de clôture d'une ligne, tels que cotés chaque jour, avec les divisions publiées (RG-180, RG-190).
 */
interface FournisseurHistoriqueLigne
{
    /**
     * Lance la demande sans attendre la réponse, pour qu'elle progresse pendant la récupération des autres cours.
     */
    public function demander(Ligne $ligne, PeriodeHistorique $periode): HistoriqueLigneAttendu;
}
