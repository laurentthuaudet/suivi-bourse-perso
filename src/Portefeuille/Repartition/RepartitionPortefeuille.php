<?php

declare(strict_types=1);

namespace App\Portefeuille\Repartition;

use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Répartition du portefeuille actuel entre ses lignes détenues (RG-115 à RG-120). Aucun calcul de valeur nouveau : la valeur actuelle
 * est celle de la liste des lignes (RG-11), déjà arrondie au centime.
 */
final class RepartitionPortefeuille
{
    private const int COULEURS = 10;

    /**
     * @param list<PerformanceLigne> $lignes toutes les lignes, soldées comprises
     */
    public static function composer(array $lignes): Repartition
    {
        $dateDerniersCours = CalculPerformance::portefeuille($lignes)->dateDerniersCours;
        $detenues = array_values(array_filter($lignes, static fn (PerformanceLigne $l): bool => $l->estDetenue()));

        $parNom = self::trierParNom($detenues);
        $rangs = [];
        foreach ($parNom as $rang => $ligne) {
            $rangs[spl_object_id($ligne)] = $rang;
        }

        $valorisees = array_values(array_filter($parNom, static fn (PerformanceLigne $l): bool => null !== $l->valeurActuelle));
        // Tri stable : à valeur égale, l'ordre par nom puis code ISIN est conservé.
        usort($valorisees, static fn (PerformanceLigne $a, PerformanceLigne $b): int => self::centimes($b->valeurActuelle) <=> self::centimes($a->valeurActuelle));
        $sansValeur = array_values(array_filter($parNom, static fn (PerformanceLigne $l): bool => null === $l->valeurActuelle));

        $somme = array_sum(array_map(static fn (PerformanceLigne $l): int => self::centimes($l->valeurActuelle), $valorisees));
        $nombre = \count($valorisees);

        $representees = [];
        foreach ($valorisees as $position => $ligne) {
            $centimes = self::centimes($ligne->valeurActuelle);
            $representees[] = new LigneRepartie(
                $ligne,
                $centimes,
                $somme > 0 ? intdiv(2000 * $centimes + $somme, 2 * $somme) : null,
                $rangs[spl_object_id($ligne)],
                self::couleur($position, $nombre),
                $ligne->coursPlusAncienQue($dateDerniersCours),
            );
        }

        $nonRepresentees = array_map(
            static fn (PerformanceLigne $l): LigneRepartie => new LigneRepartie($l, null, null, $rangs[spl_object_id($l)], null, $l->coursPlusAncienQue($dateDerniersCours)),
            $sansValeur,
        );

        return new Repartition(
            [...$representees, ...$nonRepresentees],
            \count($lignes),
            array_reduce($valorisees, static fn (Number $total, PerformanceLigne $l): Number => $total->add($l->valeurActuelle ?? new Number(0)), new Number('0.00')),
            $dateDerniersCours,
        );
    }

    /**
     * RG-117 : indice de 1 à 10, repris dans l'ordre ; la dernière portion ne prend jamais la couleur de la première (elles sont voisines).
     */
    private static function couleur(int $position, int $nombre): int
    {
        if ($nombre > 1 && $position === $nombre - 1 && 1 === $nombre % self::COULEURS) {
            return 2;
        }

        return $position % self::COULEURS + 1;
    }

    private static function centimes(?Number $valeur): int
    {
        return null === $valeur ? 0 : (int) $valeur->mul(100)->round(0)->value;
    }

    /**
     * RG-117 : par nom d'instrument puis code ISIN, avec le même classement que la liste des lignes.
     *
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<PerformanceLigne>
     */
    private static function trierParNom(array $lignes): array
    {
        $collator = new \Collator('fr_FR');
        usort($lignes, static fn (PerformanceLigne $a, PerformanceLigne $b): int => ($collator->compare($a->ligne->instrument, $b->ligne->instrument) ?: 0)
            ?: ($collator->compare($a->ligne->isin, $b->ligne->isin) ?: 0));

        return $lignes;
    }
}
