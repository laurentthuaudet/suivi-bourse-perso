<?php

declare(strict_types=1);

namespace App\Performance;

use BcMath\Number;

/**
 * Tri de la liste des lignes par colonne (RG-69, RG-70) : sur les valeurs réelles, arrondies comme à l'affichage.
 */
final class TriLignes
{
    private const int PRESENTE = 0;
    private const int NON_CALCULABLE = 1;
    private const int VIDE = 2;

    /**
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<PerformanceLigne>
     */
    public static function trier(array $lignes, ColonneTri $colonne, SensTri $sens): array
    {
        $collator = new \Collator('fr_FR');
        $collator->setStrength(\Collator::PRIMARY);
        $facteur = SensTri::Croissant === $sens ? 1 : -1;

        usort($lignes, static function (PerformanceLigne $a, PerformanceLigne $b) use ($colonne, $facteur, $collator): int {
            [$rangA, $cleA] = self::valeur($a, $colonne);
            [$rangB, $cleB] = self::valeur($b, $colonne);

            // RG-70 : « — » puis cases vides en fin de liste, quel que soit le sens.
            if ($rangA !== $rangB) {
                return $rangA <=> $rangB;
            }

            $valeurs = self::comparer($cleA, $cleB, $collator);
            if (0 !== $valeurs) {
                return $facteur * $valeurs;
            }

            // Égalité : nom puis code ISIN, toujours dans l'ordre alphabétique, quel que soit le sens.
            return ($collator->compare($a->ligne->instrument, $b->ligne->instrument) ?: $collator->compare($a->ligne->isin, $b->ligne->isin)) ?: 0;
        });

        return $lignes;
    }

    /**
     * Position de chaque ligne dans chacun des quatorze tris par colonne (de la forme « colonne-sens »), dans l'ordre des lignes
     * reçues : le navigateur trie sur ces positions, donc exactement comme le serveur (RG-69, RG-70).
     *
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<array<string, int>>
     */
    public static function positions(array $lignes): array
    {
        $positions = array_fill(0, \count($lignes), []);
        $indices = [];
        foreach ($lignes as $indice => $ligne) {
            $indices[spl_object_id($ligne)] = $indice;
        }

        foreach (ColonneTri::cases() as $colonne) {
            foreach (SensTri::cases() as $sens) {
                foreach (self::trier($lignes, $colonne, $sens) as $position => $ligne) {
                    $positions[$indices[spl_object_id($ligne)]][$colonne->value.'-'.$sens->value] = $position;
                }
            }
        }

        return $positions;
    }

    /**
     * Rang de présence de la valeur (RG-70) et clé de comparaison, arrondie comme affichée (centime, 0,01 %).
     *
     * @return array{int, Number|float|string|null}
     */
    private static function valeur(PerformanceLigne $ligne, ColonneTri $colonne): array
    {
        return match ($colonne) {
            ColonneTri::Instrument => [self::PRESENTE, $ligne->ligne->instrument],
            ColonneTri::Quantite => [self::PRESENTE, $ligne->quantite],
            ColonneTri::TotalInvesti => [self::PRESENTE, $ligne->totalInvesti->round(2)],
            ColonneTri::TotalPercu => [self::PRESENTE, $ligne->totalPercu->round(2)],
            ColonneTri::ValeurActuelle => match (true) {
                !$ligne->estDetenue() => [self::VIDE, null],
                null === $ligne->valeurActuelle => [self::NON_CALCULABLE, null],
                default => [self::PRESENTE, $ligne->valeurActuelle->round(2)],
            },
            ColonneTri::Gain => null === $ligne->gain ? [self::NON_CALCULABLE, null] : [self::PRESENTE, $ligne->gain->round(2)],
            ColonneTri::Performance => null === $ligne->performance ? [self::NON_CALCULABLE, null] : [self::PRESENTE, round($ligne->performance * 100, 2)],
        };
    }

    private static function comparer(Number|float|string|null $a, Number|float|string|null $b, \Collator $collator): int
    {
        return match (true) {
            $a instanceof Number && $b instanceof Number => $a->compare($b),
            \is_float($a) && \is_float($b) => $a <=> $b,
            \is_string($a) && \is_string($b) => $collator->compare($a, $b) ?: 0,
            default => 0,
        };
    }
}
