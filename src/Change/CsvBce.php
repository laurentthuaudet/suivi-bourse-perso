<?php

declare(strict_types=1);

namespace App\Change;

use App\Decimal\Decimal;
use BcMath\Number;

/**
 * Lecture du format « csvdata » de l'API de données de la BCE (RG-18, RG-184).
 */
final class CsvBce
{
    private function __construct()
    {
    }

    /**
     * @return array<string, Number> taux publiés (devise pour 1 euro), par jour « AAAA-MM-JJ »
     */
    public static function lire(string $csv): array
    {
        $lignes = preg_split('/\R/', trim($csv)) ?: [];
        $entete = str_getcsv(array_shift($lignes) ?? '', escape: '');
        $colonneJour = array_search('TIME_PERIOD', $entete, true);
        $colonneTaux = array_search('OBS_VALUE', $entete, true);
        if (false === $colonneJour || false === $colonneTaux) {
            return [];
        }

        $publies = [];
        foreach ($lignes as $ligne) {
            $valeurs = str_getcsv($ligne, escape: '');
            $publication = $valeurs[$colonneJour] ?? null;
            $taux = Decimal::depuisTexte($valeurs[$colonneTaux] ?? '');
            if (null !== $publication && 1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $publication) && null !== $taux && $taux->compare(0) > 0) {
                $publies[$publication] = $taux;
            }
        }

        return $publies;
    }
}
