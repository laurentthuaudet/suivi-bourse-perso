<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

/**
 * Durée d'une période de détention en mois arrondis (RG-88), en entiers : 12 mois pour 365,25 jours, soit jours × 48 ÷ 1461 mois,
 * arrondis au plus proche.
 */
final class DureeDetention
{
    public static function mois(int $jours): int
    {
        return intdiv($jours * 96 + 1461, 2922);
    }

    /**
     * RG-111 : clé de tri qui suit la durée affichée : les jours sous un mois (« 12 jours »), puis les mois arrondis (deux durées de « 8 mois » sont égales).
     */
    public static function cleDeTri(int $jours): int
    {
        $mois = self::mois($jours);

        return 0 === $mois ? $jours : 100 * $mois;
    }

    public static function libelle(int $jours): string
    {
        $mois = self::mois($jours);
        if (0 === $mois) {
            return match ($jours) {
                0 => 'moins d\'un jour',
                1 => '1 jour',
                default => $jours.' jours',
            };
        }
        if ($mois < 12) {
            return $mois.' mois';
        }

        $ans = intdiv($mois, 12);
        $reste = $mois % 12;

        return $ans.(1 === $ans ? ' an' : ' ans').(0 === $reste ? '' : ' et '.$reste.' mois');
    }
}
