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
     * RG-10 : une ligne est détenue si sa quantité détenue est strictement positive. Seule la classe compare une quantité à zéro.
     */
    public static function estStrictementPositive(Number $quantite): bool
    {
        return $quantite->compare(0) > 0;
    }

    /**
     * RG-247 : il manque au moins 0,01 action ; en deçà, le reste vient des arrondis d'un ratio.
     */
    public static function manqueDesActions(Number $quantite): bool
    {
        return $quantite->compare('-0.01') <= 0;
    }

    /**
     * RG-271 : premier jour à la fin duquel il manquait des actions ; `null` s'il n'y en a pas.
     */
    public static function premierJourDeManque(ParcoursQuantites $parcours): ?\DateTimeImmutable
    {
        return array_find($parcours->jours, static fn (JourDeParcours $jour): bool => self::manqueDesActions($jour->apresVentes))?->date;
    }

    public function estDetenue(): bool
    {
        return self::estStrictementPositive($this->quantite);
    }
}
