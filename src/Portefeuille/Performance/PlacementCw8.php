<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Parts de CW8 achetées ou vendues par des flux (RG-101) : chaque flux achète ou vend des parts pour le même montant, au cours du jour
 * ou du dernier jour coté avant. Partagé par la comparaison au CW8 (RG-102 à RG-105) et par la frise (RG-170), pour qu'un même flux
 * donne les mêmes parts partout.
 */
final readonly class PlacementCw8
{
    private const int ECHELLE = 12;

    /**
     * @param Number                  $parts     parts détenues après tous les flux qui ont un cours ; négatives si les ventes dépassent les achats
     * @param \DateTimeImmutable|null $sansCours date du plus ancien flux sans cours du CW8 conservé à sa date ou avant (RG-104), `null` s'il n'y en a pas
     */
    private function __construct(
        public Number $parts,
        public ?\DateTimeImmutable $sansCours,
    ) {
    }

    /**
     * @param list<Flux> $flux
     */
    public static function depuis(array $flux, SerieCw8 $serie): self
    {
        $parts = new Number(0);
        $sansCours = null;
        foreach ($flux as $unFlux) {
            $cours = $serie->coursAu($unFlux->date);
            if (null === $cours) {
                $sansCours = null === $sansCours ? $unFlux->date : min($sansCours, $unFlux->date);
                continue;
            }
            $parts = self::apres($parts, $unFlux, $cours);
        }

        return new self($parts, $sansCours);
    }

    /**
     * Parts après un flux : un achat (flux négatif) en ajoute, une vente ou un dividende (flux positif) en retire.
     */
    public static function apres(Number $parts, Flux $flux, Number $cours): Number
    {
        return $parts->sub($flux->montant->div($cours, self::ECHELLE));
    }
}
