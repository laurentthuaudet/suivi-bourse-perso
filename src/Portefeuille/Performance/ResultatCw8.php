<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

/**
 * Comparaison au CW8 à flux identiques d'une ligne ou du portefeuille (RG-102 à RG-105, RG-108).
 */
final readonly class ResultatCw8
{
    /**
     * @param float|null              $performance   performance annualisée du placement CW8, `null` si non calculable (« — »)
     * @param float|null              $ecart         performance de la ligne moins performance CW8, en points, non arrondi ; `null` sans performance CW8
     * @param \DateTimeImmutable|null $jourSansCours date du plus ancien flux retenu sans cours du CW8 conservé (RG-104, RG-108)
     */
    private function __construct(
        public ?float $performance,
        public ?float $ecart,
        public ?\DateTimeImmutable $jourSansCours,
    ) {
    }

    public static function calculee(float $performance, float $performanceReference): self
    {
        return new self($performance, ($performanceReference - $performance) * 100, null);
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
