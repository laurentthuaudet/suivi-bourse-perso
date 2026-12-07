<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Placement CW8 à flux identiques (RG-101 à RG-105, RG-108) : chaque flux retenu achète ou vend des parts de CW8 pour le même montant,
 * à la même date ; les parts restantes sont valorisées à la date de valorisation. Calculs purs : rien n'est stocké (D8).
 */
final class ComparaisonCw8
{
    private const int ECHELLE = 12;

    /**
     * RG-102, RG-103, RG-104 : « — » dès que la performance de la ligne est « — », puis cours manquant, puis calcul sans solution.
     */
    public static function ligne(PerformanceLigne $ligne, SerieCw8 $serie): ResultatCw8
    {
        if (null === $ligne->performance) {
            return ResultatCw8::nonCalculable();
        }

        $valorisation = $ligne->estDetenue() ? $ligne->dateValeurActuelle : self::dernierJour($ligne->fluxOperations);

        return self::calculer($ligne->fluxOperations, $valorisation, $serie, $ligne->performance);
    }

    /**
     * RG-105, RG-108 : un seul placement CW8 reçoit les flux retenus de toutes les lignes, valorisé à la valeur actuelle la plus récente
     * ou, sans ligne détenue, au dernier flux retenu.
     *
     * @param list<PerformanceLigne> $lignes
     */
    public static function portefeuille(array $lignes, PerformancePortefeuille $total, SerieCw8 $serie): ResultatCw8
    {
        if (null === $total->performance) {
            return ResultatCw8::nonCalculable();
        }

        $flux = [];
        $valorisations = [];
        foreach ($lignes as $ligne) {
            array_push($flux, ...$ligne->fluxOperations);
            if ($ligne->estDetenue() && null !== $ligne->dateValeurActuelle) {
                $valorisations[] = $ligne->dateValeurActuelle;
            }
        }
        $valorisation = [] === $valorisations ? self::dernierJour($flux) : max($valorisations);

        return self::calculer($flux, $valorisation, $serie, $total->performance);
    }

    /**
     * @param list<Flux> $flux flux des opérations retenues, valeur actuelle exclue
     */
    private static function calculer(array $flux, ?\DateTimeImmutable $valorisation, SerieCw8 $serie, float $performanceReference): ResultatCw8
    {
        if ([] === $flux || null === $valorisation) {
            return ResultatCw8::nonCalculable();
        }

        $parts = new Number(0);
        $sansCours = null;
        foreach ($flux as $unFlux) {
            $cours = $serie->coursAu($unFlux->date);
            if (null === $cours) {
                $sansCours = null === $sansCours ? $unFlux->date : min($sansCours, $unFlux->date);
                continue;
            }
            $parts = $parts->sub($unFlux->montant->div($cours, self::ECHELLE));
        }
        if (null !== $sansCours) {
            return ResultatCw8::coursInconnuAu($sansCours);
        }

        // Défensif : la valorisation n'est jamais antérieure à un flux, qui a un cours à ce stade ; seul un cours manquant se signale ici.
        $coursFinal = $serie->coursAu($valorisation);
        if (null === $coursFinal) {
            return ResultatCw8::coursInconnuAu($valorisation);
        }

        $performance = Xirr::calculer([...$flux, new Flux($valorisation, $parts->mul($coursFinal))]);

        return null === $performance ? ResultatCw8::nonCalculable() : ResultatCw8::calculee($performance, $performanceReference);
    }

    /**
     * @param list<Flux> $flux
     */
    private static function dernierJour(array $flux): ?\DateTimeImmutable
    {
        return [] === $flux ? null : max(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux));
    }
}
