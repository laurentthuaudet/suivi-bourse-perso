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
     * Le texte porte l'en-tête des taux de la BCE ; un texte non vide sans cet en-tête (page d'erreur, autre format) ne dit rien de la période demandée (RG-183).
     */
    public static function estLisible(string $csv): bool
    {
        $entete = str_getcsv(preg_split('/\R/', trim($csv), 2)[0] ?? '', escape: '');

        return \in_array('TIME_PERIOD', $entete, true) && \in_array('OBS_VALUE', $entete, true);
    }

    /**
     * @return array<string, Number> taux publiés (devise pour 1 euro), par jour « AAAA-MM-JJ »
     */
    public static function lire(string $csv): array
    {
        $publies = [];
        foreach (self::observations($csv) as [$jour, $taux]) {
            $publies[$jour] = $taux;
        }

        return $publies;
    }

    /**
     * Réponse à une demande de plusieurs devises : une devise inconnue de la BCE en est absente.
     *
     * @return array<string, array<string, Number>> par devise, taux publiés par jour « AAAA-MM-JJ »
     */
    public static function lireParDevise(string $csv): array
    {
        $publies = [];
        foreach (self::observations($csv) as [$jour, $taux, $devise]) {
            $publies[$devise][$jour] = $taux;
        }

        return $publies;
    }

    /**
     * @return iterable<array{string, Number, string}> jour, taux et devise (vide sans colonne « CURRENCY ») de chaque taux publié
     */
    private static function observations(string $csv): iterable
    {
        $lignes = preg_split('/\R/', trim($csv)) ?: [];
        $entete = str_getcsv(array_shift($lignes) ?? '', escape: '');
        $colonneJour = array_search('TIME_PERIOD', $entete, true);
        $colonneTaux = array_search('OBS_VALUE', $entete, true);
        $colonneDevise = array_search('CURRENCY', $entete, true);
        if (false === $colonneJour || false === $colonneTaux) {
            return;
        }

        foreach ($lignes as $ligne) {
            $valeurs = str_getcsv($ligne, escape: '');
            $publication = $valeurs[$colonneJour] ?? null;
            $taux = Decimal::depuisTexte($valeurs[$colonneTaux] ?? '');
            if (null !== $publication && 1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $publication) && null !== $taux && $taux->compare(0) > 0) {
                yield [$publication, $taux, false === $colonneDevise ? '' : $valeurs[$colonneDevise] ?? ''];
            }
        }
    }
}
