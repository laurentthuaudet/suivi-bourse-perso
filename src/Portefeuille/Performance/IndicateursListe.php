<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

/**
 * Ce que seule la liste affiche en plus de la performance d'une ligne, et qui dépend de la date du jour et de la série du CW8.
 */
final readonly class IndicateursListe
{
    /**
     * @param int        $joursDetention somme des jours des périodes de détention, la période en cours comptant jusqu'à aujourd'hui (RG-88)
     * @param float|null $ecartCw8       écart avec le CW8 en points, non arrondi (RG-103) ; `null` quand la comparaison n'est pas calculable (RG-104)
     */
    public function __construct(
        public int $joursDetention,
        public ?float $ecartCw8,
    ) {
    }
}
