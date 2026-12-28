<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

use App\Entity\Ligne;

/**
 * Résultat d'une saisie d'effet ou de rattachement.
 */
final readonly class ResultatSaisie
{
    /**
     * @param Ligne|null $arrivee ligne affichée du titre après la saisie enregistrée
     * @param Ligne|null $cible   titre choisi de la saisie enregistrée
     */
    public function __construct(
        public IssueSaisie $issue,
        public ?Ligne $arrivee = null,
        public ?Ligne $cible = null,
    ) {
    }
}
