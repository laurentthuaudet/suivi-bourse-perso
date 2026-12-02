<?php

declare(strict_types=1);

namespace App\Performance;

/**
 * Page d'historique d'une ligne : résumé (RG-28) et opérations (RG-14, RG-25).
 */
final readonly class HistoriqueLigne
{
    /**
     * @param list<ElementHistorique> $elements
     */
    public function __construct(
        public PerformanceLigne $performance,
        public array $elements,
    ) {
    }
}
