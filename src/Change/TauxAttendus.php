<?php

declare(strict_types=1);

namespace App\Change;

use BcMath\Number;

/**
 * Demande de la série des taux d'une devise lancée et pas encore lue.
 */
final readonly class TauxAttendus
{
    /**
     * @param \Closure(): (array<string, Number>|null) $lecture
     */
    public function __construct(
        private \Closure $lecture,
    ) {
    }

    /**
     * Attend la réponse. Taux publiés par jour « AAAA-MM-JJ » (vide pour une devise sans série), ou `null` si la source est injoignable,
     * en erreur ou illisible (RG-183).
     *
     * @return array<string, Number>|null
     */
    public function taux(): ?array
    {
        return ($this->lecture)();
    }
}
