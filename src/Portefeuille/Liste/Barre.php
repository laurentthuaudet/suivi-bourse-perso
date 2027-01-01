<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

/**
 * Barre horizontale partant d'un zéro (RG-300, RG-302) : vers la gauche pour une valeur négative, vers la droite sinon.
 */
final readonly class Barre
{
    /**
     * @param float $longueur en pourcentage de la largeur de la piste
     */
    public function __construct(
        public float $longueur,
        public bool $negative,
    ) {
    }

    /**
     * @param float $valeur  valeur affichée, non nulle
     * @param float $etendue valeur que représente toute la largeur de la piste, strictement positive
     */
    public static function surEtendue(float $valeur, float $etendue): self
    {
        return new self(round(abs($valeur) / $etendue * 100, 4), $valeur < 0);
    }
}
