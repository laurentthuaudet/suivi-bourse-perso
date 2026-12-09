<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Demande d'historique d'une ligne lancée et pas encore lue.
 */
final readonly class HistoriqueLigneAttendu
{
    /**
     * @param \Closure(): ReponseHistorique $lecture
     */
    public function __construct(
        private \Closure $lecture,
    ) {
    }

    /**
     * Attend la réponse (RG-183, RG-186).
     */
    public function reponse(): ReponseHistorique
    {
        return ($this->lecture)();
    }
}
