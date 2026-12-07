<?php

declare(strict_types=1);

namespace App\Portefeuille\Commun;

/**
 * Écart en jours calendaires entre deux dates, sans effet de l'heure ni du fuseau.
 */
final class Jours
{
    private const int SECONDES_PAR_JOUR = 86_400;

    public static function entre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): int
    {
        return intdiv(self::minuitUtc($fin) - self::minuitUtc($debut), self::SECONDES_PAR_JOUR);
    }

    private static function minuitUtc(\DateTimeImmutable $date): int
    {
        return new \DateTimeImmutable($date->format('Y-m-d'), new \DateTimeZone('UTC'))->getTimestamp();
    }
}
