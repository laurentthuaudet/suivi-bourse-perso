<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use BcMath\Number;

/**
 * Quantité détenue d'une ligne (RG-09).
 */
final readonly class QuantiteDetenue
{
    private function __construct(
        public Number $quantite,
        public bool $divisionARenseigner,
    ) {
    }

    /**
     * Quantité détenue au bout d'un parcours (achats et transferts entrants moins ventes, divisions et effets compris) ;
     * une division sans ratio est ignorée et signalée.
     */
    public static function depuis(ParcoursQuantites $parcours): self
    {
        return new self(array_last($parcours->jours)->apresVentes ?? new Number(0), $parcours->divisionARenseigner);
    }

    /**
     * RG-10 : une ligne est détenue si sa quantité détenue est strictement positive. Seul endroit qui compare une quantité à zéro.
     */
    public static function estStrictementPositive(Number $quantite): bool
    {
        return $quantite->compare(0) > 0;
    }

    public function estDetenue(): bool
    {
        return self::estStrictementPositive($this->quantite);
    }
}
