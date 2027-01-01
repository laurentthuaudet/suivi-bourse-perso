<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Rendement total d'une ligne : gain ÷ total investi, en pourcentage à 2 décimales (RG-85).
 */
final class RendementTotal
{
    /**
     * `null` si le gain ou le total investi n'est pas calculable, ou si rien n'a été investi.
     */
    public static function calculer(?Number $gain, ?Number $totalInvesti): ?Number
    {
        if (null === $gain || null === $totalInvesti || 0 === $totalInvesti->compare(0)) {
            return null;
        }

        return $gain->mul(100)->div($totalInvesti, 10)->round(2, \RoundingMode::HalfAwayFromZero);
    }
}
