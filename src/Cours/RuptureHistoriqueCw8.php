<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Rupture de l'historique du CW8 (RG-160) : le cours du dernier jour conservé, obtenu de nouveau, s'écarte de plus de 20 % de celui conservé.
 */
final class RuptureHistoriqueCw8
{
    private function __construct()
    {
    }

    /**
     * @param Number $conserve cours conservé pour le dernier jour
     * @param Number $obtenu   cours obtenu de nouveau pour ce jour
     */
    public static function existe(Number $conserve, Number $obtenu): bool
    {
        $ecart = $obtenu->round(4)->sub($conserve);
        if ($ecart->compare(0) < 0) {
            $ecart = $ecart->mul(-1);
        }

        // |obtenu − conservé| ÷ conservé > 20 %, sans division ni arrondi intermédiaire.
        return $ecart->mul(5)->compare($conserve) > 0;
    }
}
