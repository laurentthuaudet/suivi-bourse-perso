<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use BcMath\Number;

/**
 * Échelle commune des barres de rendement de la liste (RG-302, RG-303) : le zéro est au milieu de la piste et une moitié entière
 * correspond au plus grand rendement affiché, en valeur absolue, de toutes les lignes.
 */
final readonly class EchelleRendements
{
    private function __construct(private float $maximum)
    {
    }

    /**
     * @param list<Number|null> $rendements rendements en pourcentage de toutes les lignes de la liste, « — » compris
     */
    public static function de(array $rendements): self
    {
        $maximum = 0.0;
        foreach ($rendements as $rendement) {
            if (null !== $rendement) {
                $maximum = max($maximum, abs(self::affiche($rendement)));
            }
        }

        return new self($maximum);
    }

    /**
     * @return Barre|null `null` pour « — » comme pour « 0,00 % » (RG-303)
     */
    public function barre(?Number $rendement): ?Barre
    {
        $valeur = null === $rendement ? 0.0 : self::affiche($rendement);

        return 0.0 === $valeur ? null : Barre::surEtendue($valeur, 2 * $this->maximum);
    }

    private static function affiche(Number $rendement): float
    {
        return (float) $rendement->round(2)->value;
    }
}
