<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Performance\PerformanceLigne;

/**
 * Une ligne de la page « Lignes », avec ce dont le navigateur a besoin pour trier et filtrer sans le serveur (RG-26, RG-69, RG-70, RG-73).
 */
final readonly class LigneListee
{
    /**
     * @param int                $rang      position dans l'ordre par défaut (RG-26)
     * @param array<string, int> $positions position dans chaque tri par colonne, de la forme « colonne-sens » (RG-69, RG-70)
     * @param string             $recherche texte où chercher : nom et code ISIN normalisés (RG-73)
     */
    public function __construct(
        public PerformanceLigne $performance,
        public bool $visible,
        public int $rang,
        public array $positions,
        public string $recherche,
    ) {
    }
}
