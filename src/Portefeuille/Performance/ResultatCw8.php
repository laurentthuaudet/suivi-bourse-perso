<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

/**
 * Comparaison au CW8 à flux identiques d'une ligne ou du portefeuille (RG-102 à RG-105, RG-108).
 */
final readonly class ResultatCw8
{
    /**
     * @param float|null              $performance    performance annualisée du placement CW8, `null` si non calculable (« — »)
     * @param float|null              $ecart          performance de la ligne moins performance CW8, en points, non arrondi ; `null` sans performance CW8
     * @param \DateTimeImmutable|null $jourSansCours  date du plus ancien flux retenu sans cours du CW8 conservé (RG-104, RG-108)
     * @param float|null              $rendement      sur une période, rendement du placement CW8 (RG-289), `null` si l'un des deux rendements
     *                                                n'est pas calculable
     * @param float|null              $ecartRendement rendement de la ligne ou du portefeuille moins celui du CW8, en points, non arrondi
     */
    private function __construct(
        public ?float $performance,
        public ?float $ecart,
        public ?\DateTimeImmutable $jourSansCours,
        public ?float $rendement = null,
        public ?float $ecartRendement = null,
    ) {
    }

    public static function calculee(float $performance, float $performanceReference): self
    {
        return new self($performance, ($performanceReference - $performance) * 100, null);
    }

    /**
     * Comparaison sur une période : la partie annualisée et celle des rendements sont calculables indépendamment (RG-289, RG-112).
     */
    public static function surPeriode(?float $performance, ?float $performanceReference, ?float $rendement, ?float $rendementReference): self
    {
        $annualisee = null === $performance || null === $performanceReference ? null : $performance;
        $deLaPeriode = null === $rendement || null === $rendementReference ? null : $rendement;

        return new self(
            $annualisee,
            null === $annualisee ? null : ($performanceReference - $annualisee) * 100,
            null,
            $deLaPeriode,
            null === $deLaPeriode ? null : ($rendementReference - $deLaPeriode) * 100,
        );
    }

    public static function coursInconnuAu(\DateTimeImmutable $jour): self
    {
        return new self(null, null, $jour);
    }

    public static function nonCalculable(): self
    {
        return new self(null, null, null);
    }
}
