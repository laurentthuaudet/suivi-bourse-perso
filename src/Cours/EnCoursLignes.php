<?php

declare(strict_types=1);

namespace App\Cours;

use App\Change\TauxAttendus;

/**
 * Demandes d'historique des lignes et des taux de change lancées par ActualisationHistoriqueLignes::lancer() et pas encore lues.
 */
final readonly class EnCoursLignes
{
    /**
     * @param list<LigneEnCours>                $lignes
     * @param array<string, list<TauxAttendus>> $taux    demandes de taux par devise
     * @param array<string, \DateTimeImmutable> $besoins plus ancienne opération couverte par ces demandes, par devise
     */
    public function __construct(
        public array $lignes,
        public array $taux,
        public array $besoins,
    ) {
    }
}
