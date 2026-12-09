<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * État conservé de l'historique des cours d'une ligne (RG-180, RG-182, RG-186).
 */
final readonly class EtatHistorique
{
    public function __construct(
        public ?string $devise = null,
        public ?\DateTimeImmutable $dernierRechargementComplet = null,
        public ?\DateTimeImmutable $couvertJusquAu = null,
        public ?\DateTimeImmutable $sansResultatLe = null,
    ) {
    }
}
