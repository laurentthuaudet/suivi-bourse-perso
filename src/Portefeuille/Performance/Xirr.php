<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Portefeuille\Commun\Jours;

/**
 * Taux de rendement interne sur flux datés, année de 365 jours (RG-12, D8) ; le rendement d'une période prend sa durée pour base (RG-287).
 *
 * Résout Σ cᵢ · (1 + r)^(−dᵢ/base) = 0 par Newton-Raphson depuis 10 %, puis, en cas d'échec,
 * par bissection sur un intervalle de changement de signe. Renvoie null sans solution (RG-13).
 */
final class Xirr
{
    private const float TAUX_INITIAL = 0.1;
    private const int ITERATIONS_NEWTON = 50;
    private const int ITERATIONS_BISSECTION = 200;
    private const float TOLERANCE_TAUX = 1e-10;
    private const float TOLERANCE_RELATIVE = 1e-6;
    private const float TAUX_MIN = -0.999999;
    private const float TAUX_MAX = 1e6;
    private const int JOURS_PAR_AN = 365;

    /**
     * @param list<Flux>   $flux
     * @param positive-int $base nombre de jours pour lequel le taux est exprimé
     */
    public static function calculer(array $flux, int $base = self::JOURS_PAR_AN): ?float
    {
        $flux = Flux::parJour($flux);
        if (\count($flux) < 2) {
            return null;
        }

        $premier = $flux[0]->date;
        $montants = [];
        $annees = [];
        foreach ($flux as $unFlux) {
            $montants[] = (float) $unFlux->montant->value;
            $annees[] = Jours::entre($premier, $unFlux->date) / $base;
        }

        $aUnPositif = array_any($montants, static fn (float $m): bool => $m > 0);
        $aUnNegatif = array_any($montants, static fn (float $m): bool => $m < 0);
        if (!$aUnPositif || !$aUnNegatif) {
            return null;
        }

        $tolerance = self::TOLERANCE_RELATIVE * array_sum(array_map(abs(...), $montants));

        return self::newton($montants, $annees, $tolerance) ?? self::bissection($montants, $annees, $tolerance);
    }

    /**
     * @param list<float> $montants
     * @param list<float> $annees
     */
    private static function newton(array $montants, array $annees, float $tolerance): ?float
    {
        $taux = self::TAUX_INITIAL;
        for ($i = 0; $i < self::ITERATIONS_NEWTON; ++$i) {
            $valeur = self::valeurActuelleNette($montants, $annees, $taux);
            $derivee = self::derivee($montants, $annees, $taux);
            if (!is_finite($valeur) || !is_finite($derivee) || 0.0 === $derivee) {
                return null;
            }

            $suivant = $taux - $valeur / $derivee;
            if (!is_finite($suivant) || $suivant <= -1.0) {
                return null;
            }
            if (abs($suivant - $taux) < self::TOLERANCE_TAUX) {
                $residu = self::valeurActuelleNette($montants, $annees, $suivant);

                return is_finite($residu) && abs($residu) < $tolerance ? $suivant : null;
            }
            $taux = $suivant;
        }

        return null;
    }

    /**
     * @param list<float> $montants
     * @param list<float> $annees
     */
    private static function bissection(array $montants, array $annees, float $tolerance): ?float
    {
        $intervalle = self::intervalleDeChangementDeSigne($montants, $annees);
        if (null === $intervalle) {
            return null;
        }

        [$bas, $haut] = $intervalle;
        $valeurBas = self::valeurActuelleNette($montants, $annees, $bas);
        for ($i = 0; $i < self::ITERATIONS_BISSECTION; ++$i) {
            $milieu = ($bas + $haut) / 2;
            $valeurMilieu = self::valeurActuelleNette($montants, $annees, $milieu);
            if (abs($valeurMilieu) < $tolerance && ($haut - $bas) < self::TOLERANCE_TAUX) {
                return $milieu;
            }
            if (($valeurBas < 0) === ($valeurMilieu < 0)) {
                $bas = $milieu;
                $valeurBas = $valeurMilieu;
            } else {
                $haut = $milieu;
            }
        }

        $milieu = ($bas + $haut) / 2;

        return abs(self::valeurActuelleNette($montants, $annees, $milieu)) < $tolerance ? $milieu : null;
    }

    /**
     * Recherche, sur une grille logarithmique de ]−1 ; 10⁶], deux taux voisins de valeurs de signes opposés.
     *
     * @param list<float> $montants
     * @param list<float> $annees
     *
     * @return array{float, float}|null
     */
    private static function intervalleDeChangementDeSigne(array $montants, array $annees): ?array
    {
        $grille = [self::TAUX_MIN];
        foreach ([-0.99, -0.9, -0.75, -0.5, -0.25, -0.1, 0.0] as $taux) {
            $grille[] = $taux;
        }
        for ($taux = 0.01; $taux <= self::TAUX_MAX; $taux *= 1.5) {
            $grille[] = $taux;
        }

        $precedent = null;
        foreach ($grille as $taux) {
            $valeur = self::valeurActuelleNette($montants, $annees, $taux);
            if (!is_finite($valeur)) {
                $precedent = null;
                continue;
            }
            if (null !== $precedent && ($precedent[1] < 0) !== ($valeur < 0)) {
                return [$precedent[0], $taux];
            }
            $precedent = [$taux, $valeur];
        }

        return null;
    }

    /**
     * @param list<float> $montants
     * @param list<float> $annees
     */
    private static function valeurActuelleNette(array $montants, array $annees, float $taux): float
    {
        $somme = 0.0;
        foreach ($montants as $i => $montant) {
            $somme += $montant * (1 + $taux) ** -$annees[$i];
        }

        return $somme;
    }

    /**
     * @param list<float> $montants
     * @param list<float> $annees
     */
    private static function derivee(array $montants, array $annees, float $taux): float
    {
        $somme = 0.0;
        foreach ($montants as $i => $montant) {
            $somme -= $annees[$i] * $montant * (1 + $taux) ** (-$annees[$i] - 1);
        }

        return $somme;
    }
}
