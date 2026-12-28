<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste\Intervention;

use App\Entity\Ligne;

/**
 * Une ligne du message des lignes à corriger (RG-246), avec ses motifs dans l'ordre d'affichage.
 */
final readonly class LigneACorriger
{
    /**
     * @param non-empty-list<string> $motifs
     */
    public function __construct(
        public Ligne $ligne,
        public array $motifs,
    ) {
    }
}
