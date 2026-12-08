<?php

declare(strict_types=1);

namespace App\Portefeuille\Commun;

use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Ordre des lignes détenues par valeur actuelle décroissante, lignes sans valeur actuelle à la fin ; à égalité, par nom d'instrument
 * puis code ISIN (RG-117, RG-142). Partagé par la répartition du portefeuille actuel et le tableau des objectifs.
 */
final class OrdreParValeur
{
    /**
     * Par nom d'instrument puis code ISIN, avec le même classement que la liste des lignes.
     *
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<PerformanceLigne>
     */
    public static function parNom(array $lignes): array
    {
        $collator = new \Collator('fr_FR');
        usort($lignes, static fn (PerformanceLigne $a, PerformanceLigne $b): int => ($collator->compare($a->ligne->instrument, $b->ligne->instrument) ?: 0)
            ?: ($collator->compare($a->ligne->isin, $b->ligne->isin) ?: 0));

        return $lignes;
    }

    /**
     * Lignes valorisées par valeur décroissante (au centime, comme affichée), puis lignes sans valeur actuelle ; l'ordre par nom est conservé
     * à valeur égale et entre lignes sans valeur.
     *
     * @param list<PerformanceLigne> $parNom lignes déjà classées par `parNom()`
     *
     * @return array{list<PerformanceLigne>, list<PerformanceLigne>} lignes valorisées, lignes sans valeur actuelle
     */
    public static function separer(array $parNom): array
    {
        $valorisees = array_values(array_filter($parNom, static fn (PerformanceLigne $l): bool => null !== $l->valeurActuelle));
        // Tri stable : à valeur égale, l'ordre par nom puis code ISIN est conservé.
        usort($valorisees, static fn (PerformanceLigne $a, PerformanceLigne $b): int => self::centimes($b->valeurActuelle) <=> self::centimes($a->valeurActuelle));

        return [$valorisees, array_values(array_filter($parNom, static fn (PerformanceLigne $l): bool => null === $l->valeurActuelle))];
    }

    /**
     * Les lignes dans l'ordre du tableau des objectifs (RG-142).
     *
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<PerformanceLigne>
     */
    public static function trier(array $lignes): array
    {
        [$valorisees, $sansValeur] = self::separer(self::parNom($lignes));

        return [...$valorisees, ...$sansValeur];
    }

    /**
     * Valeur actuelle en centimes entiers ; 0 sans valeur.
     */
    public static function centimes(?Number $valeur): int
    {
        return null === $valeur ? 0 : (int) $valeur->mul(100)->round(0)->value;
    }
}
