<?php

declare(strict_types=1);

namespace App\Objectif;

use BcMath\Number;

/**
 * Écart à l'objectif central (RG-148) : objectif central ÷ cours − 1, en pourcentage.
 */
final class EcartObjectif
{
    /** Décimales du calcul du potentiel pondéré (RG-150) : l'écart y est pris aussi exact que nécessaire, jamais arrondi avant la moyenne. */
    public const int DECIMALES_POTENTIEL = 20;

    /**
     * Écart arrondi à 2 décimales, la moitié en s'éloignant de zéro (comme RG-85) ; `null` sans objectif central, sans cours ou avec un cours nul.
     */
    public static function calculer(?Number $central, ?Number $cours): ?Number
    {
        return self::exact($central, $cours, 10)?->round(2, \RoundingMode::HalfAwayFromZero);
    }

    /**
     * Écart non arrondi, à `$decimales` décimales (troncature), pour pondérer (RG-150).
     */
    public static function exact(?Number $central, ?Number $cours, int $decimales = self::DECIMALES_POTENTIEL): ?Number
    {
        if (null === $central || null === $cours || 0 === $cours->compare(0)) {
            return null;
        }

        return $central->mul(100)->div($cours, $decimales)->sub(100);
    }
}
