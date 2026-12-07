<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Un flux d'argent daté, en euros : négatif quand l'argent sort, positif quand il rentre.
 */
final readonly class Flux
{
    public function __construct(
        public \DateTimeImmutable $date,
        public Number $montant,
    ) {
    }

    /**
     * Additionne les flux d'un même jour et les trie par date (RG-12).
     *
     * @param list<Flux> $flux
     *
     * @return list<Flux>
     */
    public static function parJour(array $flux): array
    {
        $parJour = [];
        foreach ($flux as $unFlux) {
            $jour = $unFlux->date->format('Y-m-d');
            $parJour[$jour] = new self(
                $parJour[$jour]->date ?? $unFlux->date,
                ($parJour[$jour]->montant ?? new Number(0))->add($unFlux->montant),
            );
        }
        ksort($parJour);

        return array_values($parJour);
    }
}
