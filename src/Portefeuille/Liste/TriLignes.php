<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Detention\DureeDetention;
use App\Portefeuille\Performance\PerformanceLigne;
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
     * Position de chaque ligne dans chacun des dix-huit tris par colonne (de la forme « colonne-sens »), dans l'ordre des lignes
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
     * Rang de présence de la valeur (RG-70) et clé de comparaison, arrondie comme affichée (centime, 0,01 %, 0,1 point d'écart).
     *
     * @return array{int, Number|float|int|string|null}
     */
    private static function valeur(PerformanceLigne $ligne, ColonneTri $colonne): array
    {
        return match ($colonne) {
            ColonneTri::Instrument => [self::PRESENTE, $ligne->ligne->instrument],
            // RG-110 : une ligne soldée compte pour 0 ; une ligne détenue à division sans ratio, pour la quantité affichée.
            ColonneTri::Statut => [self::PRESENTE, $ligne->estDetenue() ? $ligne->quantite : new Number(0)],
            ColonneTri::TotalInvesti => [self::PRESENTE, $ligne->totalInvesti->round(2)],
            ColonneTri::ValeurActuelle => match (true) {
                !$ligne->estDetenue() => [self::VIDE, null],
                null === $ligne->valeurActuelle => [self::NON_CALCULABLE, null],
                default => [self::PRESENTE, $ligne->valeurActuelle->round(2)],
            },
            ColonneTri::Gain => null === $ligne->gain ? [self::NON_CALCULABLE, null] : [self::PRESENTE, $ligne->gain->round(2)],
            ColonneTri::RendementTotal => self::cleDeTri($ligne->rendementTotal(), 2),
            // RG-111 : « — » (division sans ratio) puis case vide (aucune période) ; sinon la durée telle qu'affichée.
            ColonneTri::Duree => match (true) {
                !$ligne->periodes->calculable => [self::NON_CALCULABLE, null],
                [] === $ligne->periodes->periodes => [self::VIDE, null],
                default => [self::PRESENTE, DureeDetention::cleDeTri($ligne->joursDetention())],
            },
            ColonneTri::Performance => null === $ligne->performance ? [self::NON_CALCULABLE, null] : [self::PRESENTE, round($ligne->performance * 100, 2)],
            ColonneTri::EcartCw8 => self::cleDeTri($ligne->ecartCw8(), 1),
        };
    }

    /**
     * @return array{int, Number|float|null}
     */
    private static function cleDeTri(Number|float|null $valeur, int $precision): array
    {
        return match (true) {
            null === $valeur => [self::NON_CALCULABLE, null],
            $valeur instanceof Number => [self::PRESENTE, $valeur->round($precision)],
            default => [self::PRESENTE, round($valeur, $precision)],
        };
    }

    private static function comparer(Number|float|int|string|null $a, Number|float|int|string|null $b, \Collator $collator): int
    {
        return match (true) {
            $a instanceof Number && $b instanceof Number => $a->compare($b),
            \is_float($a) && \is_float($b), \is_int($a) && \is_int($b) => $a <=> $b,
            \is_string($a) && \is_string($b) => $collator->compare($a, $b) ?: 0,
            default => 0,
        };
    }
}
