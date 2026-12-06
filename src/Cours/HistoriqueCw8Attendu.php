<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Demande d'historique du CW8 lancée et pas encore lue.
 */
final readonly class HistoriqueCw8Attendu
{
    /**
     * @param \Closure(): (array<string, Number>|null) $lecture
     */
    public function __construct(
        private \Closure $lecture,
    ) {
    }

    /**
     * Attend la réponse. Cours de clôture par jour « AAAA-MM-JJ », ou `null` si la source est injoignable, en erreur, illisible
     * ou sans aucun cours exploitable (RG-107).
     *
     * @return array<string, Number>|null
     */
    public function cours(): ?array
    {
        return ($this->lecture)();
    }
}
