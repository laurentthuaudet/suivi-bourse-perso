<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

/**
 * Barres des chiffres clés « Performance annualisée » et « CW8 à flux identiques » (RG-300, RG-301) : même zéro, même échelle,
 * sur les valeurs affichées, à 0,01 % près.
 */
final readonly class BarresPerformance
{
    /**
     * @param float      $zero        position du zéro, en pourcentage de la largeur depuis la gauche
     * @param Barre|null $performance `null` pour une performance affichée « 0,00 % »
     * @param Barre|null $cw8         `null` pour une performance du CW8 affichée « 0,00 % »
     */
    private function __construct(
        public float $zero,
        public ?Barre $performance,
        public ?Barre $cw8,
    ) {
    }

    /**
     * Toutes les barres vont dans le même sens : le zéro est un bord de la piste.
     */
    public function zeroAuBord(): bool
    {
        return 0.0 === $this->zero || 100.0 === $this->zero;
    }

    /**
     * @param float|null $performance performance annualisée du portefeuille, en taux (0,12 pour 12 %)
     * @param float|null $cw8         performance annualisée du CW8 à flux identiques, en taux
     *
     * @return self|null `null` si l'une des deux est « — » (RG-301) ou si les deux sont affichées « 0,00 % »
     */
    public static function composer(?float $performance, ?float $cw8): ?self
    {
        if (null === $performance || null === $cw8) {
            return null;
        }
        $performance = round($performance * 100, 2);
        $cw8 = round($cw8 * 100, 2);

        $minimum = min(0.0, $performance, $cw8);
        $etendue = max(0.0, $performance, $cw8) - $minimum;
        if (0.0 === $etendue) {
            return null;
        }
        $barre = static fn (float $valeur): ?Barre => 0.0 === $valeur ? null : Barre::surEtendue($valeur, $etendue);

        return new self(round(abs($minimum) / $etendue * 100, 4), $barre($performance), $barre($cw8));
    }
}
