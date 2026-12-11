<?php

declare(strict_types=1);

namespace App\Cours;

use Symfony\Component\Clock\ClockInterface;

/**
 * Lecture de l'horloge en secondes (avec microsecondes), pour borner la durée d'une actualisation.
 */
final class HorlogeEnSecondes
{
    private function __construct()
    {
    }

    public static function maintenant(ClockInterface $horloge): float
    {
        return (float) $horloge->now()->format('U.u');
    }
}
