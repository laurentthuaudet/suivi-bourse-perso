<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Période d'historique à demander : du jour `$du` inclus au jour `$au` exclu, ou jusqu'au jour même si `$au` est nul.
 */
final readonly class PeriodeHistorique
{
    public function __construct(
        public \DateTimeImmutable $du,
        public ?\DateTimeImmutable $au = null,
    ) {
    }
}
