<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Entity\Ligne;
use App\Portefeuille\Performance\PerformanceLigne;
use Symfony\Component\String\UnicodeString;

/**
 * Recherche dans la liste des lignes (RG-73) : chaque mot doit figurer dans le nom de l'instrument ou le code ISIN, ou ceux d'un ancien titre,
 * sans distinction de casse ni d'accents ; ponctuation et caractères spéciaux sont cherchés tels quels.
 */
final class RechercheLignes
{
    /**
     * @param list<PerformanceLigne> $lignes
     * @param list<string>           $mots
     *
     * @return list<PerformanceLigne>
     */
    public static function filtrer(array $lignes, array $mots): array
    {
        if ([] === $mots) {
            return $lignes;
        }

        $mots = array_map(self::normaliser(...), $mots);

        return array_values(array_filter($lignes, static function (PerformanceLigne $ligne) use ($mots): bool {
            $texte = self::texte($ligne);

            foreach ($mots as $mot) {
                if (!str_contains($texte, $mot)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Texte où les mots sont cherchés : nom et code ISIN normalisés, ceux des anciens titres compris. Le navigateur cherche dans ce même texte (RG-73).
     */
    public static function texte(PerformanceLigne $ligne): string
    {
        $titres = [$ligne->ligne, ...$ligne->anciensTitres];

        return implode(' ', array_map(static fn (Ligne $t): string => self::normaliser($t->instrument).' '.self::normaliser($t->isin), $titres));
    }

    /**
     * Décomposition (NFD), suppression des signes diacritiques, minuscules : le navigateur applique la même normalisation
     * aux mots saisis (assets/controllers/liste_controller.js).
     */
    public static function normaliser(string $texte): string
    {
        return new UnicodeString($texte)
            ->normalize(UnicodeString::NFD)
            ->replaceMatches('/\p{Mn}+/u', '')
            ->lower()
            ->toString();
    }
}
