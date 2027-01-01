<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Portefeuille\Periode\Periode;
use BcMath\Number;

/**
 * Placement CW8 à flux identiques (RG-101 à RG-105, RG-108) : chaque flux retenu achète ou vend des parts de CW8 pour le même montant,
 * à la même date ; les parts restantes sont valorisées à la date de valorisation. Calculs purs : rien n'est stocké (D8).
 */
final class ComparaisonCw8
{
    private const int ECHELLE = 12;

    /**
     * RG-102, RG-103, RG-104 : « — » dès que la performance de la ligne est « — », puis cours manquant, puis calcul sans solution. Sur une
     * période, les rendements se comparent même sans performance annualisée (RG-289).
     */
    public static function ligne(PerformanceLigne $ligne, SerieCw8 $serie, ?Periode $periode = null): ResultatCw8
    {
        if (null === $periode && null === $ligne->performance) {
            return ResultatCw8::nonCalculable();
        }

        $valorisation = $ligne->estDetenue() ? $ligne->dateValeurActuelle : self::dernierJour($ligne->fluxOperations);
        $placement = self::placer($ligne->fluxOperations, $valorisation, $serie);
        if ($placement instanceof ResultatCw8) {
            return null === $ligne->performance && null !== $placement->jourSansCours ? ResultatCw8::nonCalculable() : $placement;
        }

        if (null === $periode) {
            $performance = Xirr::calculer($placement);

            return null === $performance ? ResultatCw8::nonCalculable() : ResultatCw8::calculee($performance, $ligne->performance);
        }

        // RG-289 : pour une ligne, le rendement est le gain du placement divisé par le total investi de la ligne (RG-85), sans arrondi.
        $investi = $ligne->totalInvesti;
        $rendementLigne = null;
        $rendementCw8 = null;
        if (null !== $ligne->gain && null !== $investi && 0 !== $investi->compare(0)) {
            $gainCw8 = array_reduce($placement, static fn (Number $somme, Flux $f): Number => $somme->add($f->montant), new Number(0));
            $rendementLigne = (float) $ligne->gain->div($investi, self::ECHELLE)->value;
            $rendementCw8 = (float) $gainCw8->div($investi, self::ECHELLE)->value;
        }

        return ResultatCw8::surPeriode(null === $ligne->performance ? null : Xirr::calculer($placement), $ligne->performance, $rendementCw8, $rendementLigne);
    }

    /**
     * RG-105, RG-108 : un seul placement CW8 reçoit les flux retenus de toutes les lignes, valorisé à la valeur actuelle la plus récente
     * ou, sans ligne détenue, au dernier flux retenu.
     *
     * @param list<PerformanceLigne> $lignes
     */
    public static function portefeuille(array $lignes, PerformancePortefeuille $total, SerieCw8 $serie, ?Periode $periode = null): ResultatCw8
    {
        if (null === $periode && null === $total->performance) {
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
        $placement = self::placer($flux, $valorisation, $serie);
        if ($placement instanceof ResultatCw8) {
            return null === $total->performance && null !== $placement->jourSansCours ? ResultatCw8::nonCalculable() : $placement;
        }

        if (null === $periode) {
            $performance = Xirr::calculer($placement);

            return null === $performance ? ResultatCw8::nonCalculable() : ResultatCw8::calculee($performance, $total->performance);
        }

        return ResultatCw8::surPeriode(
            null === $total->performance ? null : Xirr::calculer($placement),
            $total->performance,
            null === $total->rendementPeriode ? null : RendementPeriode::calculer($placement),
            $total->rendementPeriode,
        );
    }

    /**
     * Flux du placement CW8, sa valeur finale comprise, ou le résultat qui dit pourquoi il n'y en a pas.
     *
     * @param list<Flux> $flux flux des opérations retenues, valeur actuelle exclue
     *
     * @return list<Flux>|ResultatCw8
     */
    private static function placer(array $flux, ?\DateTimeImmutable $valorisation, SerieCw8 $serie): array|ResultatCw8
    {
        if ([] === $flux || null === $valorisation) {
            return ResultatCw8::nonCalculable();
        }

        $placement = PlacementCw8::depuis($flux, $serie);
        if (null !== $placement->sansCours) {
            return ResultatCw8::coursInconnuAu($placement->sansCours);
        }

        // Défensif : la valorisation n'est jamais antérieure à un flux, qui a un cours à ce stade ; seul un cours manquant se signale ici.
        $coursFinal = $serie->coursAu($valorisation);
        if (null === $coursFinal) {
            return ResultatCw8::coursInconnuAu($valorisation);
        }

        return [...$flux, new Flux($valorisation, $placement->parts->mul($coursFinal))];
    }

    /**
     * @param list<Flux> $flux
     */
    private static function dernierJour(array $flux): ?\DateTimeImmutable
    {
        return [] === $flux ? null : max(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux));
    }
}
