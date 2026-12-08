<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Demandes d'historique du CW8 lancées par ActualisationCw8::lancer() et pas encore lues.
 */
final readonly class EnCoursCw8
{
    public function __construct(
        public PlanHistoriqueCw8 $plan,
        public ?BornesCoursCw8 $bornes,
        public ?HistoriqueCw8Attendu $complet,
        public ?HistoriqueCw8Attendu $present,
        public ?HistoriqueCw8Attendu $remontee,
    ) {
    }
}
