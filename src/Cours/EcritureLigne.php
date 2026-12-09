<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Ce que l'actualisation écrit pour une ligne, décidé une fois toutes les réponses lues (RG-182, RG-185).
 */
final readonly class EcritureLigne
{
    /**
     * @param array<string, Number> $cours
     * @param list<DivisionPubliee> $divisions
     */
    public function __construct(
        public int $ligneId,
        public bool $remplacerTout,
        public array $cours,
        public array $divisions,
        public EtatHistorique $etat,
    ) {
    }
}
