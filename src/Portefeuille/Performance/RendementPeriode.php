<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Portefeuille\Commun\Jours;

/**
 * Rendement de la période (RG-287) : le taux de la performance annualisée, exprimé pour le nombre de jours du premier au dernier flux au lieu
 * d'une année. Calcul pur.
 */
final class RendementPeriode
{
    private const int JOURS_PAR_AN = 365;

    /**
     * `null` sans solution ou si tous les flux sont du même jour.
     *
     * @param list<Flux> $flux valeurs au début et à la fin comprises
     */
    public static function calculer(array $flux): ?float
    {
        $parJour = Flux::parJour($flux);
        if ([] === $parJour) {
            return null;
        }
        $jours = Jours::entre(array_first($parJour)->date, array_last($parJour)->date);
        if ($jours <= 0) {
            return null;
        }

        // Déduit de la performance annualisée quand elle existe : les deux pourcentages décrivent alors la même solution.
        $annualisee = Xirr::calculer($flux);

        return null === $annualisee ? Xirr::calculer($flux, $jours) : (1 + $annualisee) ** ($jours / self::JOURS_PAR_AN) - 1;
    }
}
