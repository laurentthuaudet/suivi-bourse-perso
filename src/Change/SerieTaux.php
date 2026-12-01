<?php

declare(strict_types=1);

namespace App\Change;

use BcMath\Number;

/**
 * Choix du taux applicable dans une série de taux publiés (RG-07, RG-18).
 */
final class SerieTaux
{
    /**
     * Taux publié le jour donné ou, s'il n'est pas publié ce jour-là, le dernier publié avant.
     *
     * @param array<string, Number> $publies taux indexés par jour de publication (AAAA-MM-JJ)
     */
    public static function applicable(array $publies, \DateTimeImmutable $jour): ?Number
    {
        $limite = $jour->format('Y-m-d');
        $retenu = null;
        $jourRetenu = '';
        foreach ($publies as $publication => $taux) {
            if ($publication <= $limite && $publication > $jourRetenu) {
                $retenu = $taux;
                $jourRetenu = $publication;
            }
        }

        return $retenu;
    }
}
