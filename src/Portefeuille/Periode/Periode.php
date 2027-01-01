<?php

declare(strict_types=1);

namespace App\Portefeuille\Periode;

/**
 * Période choisie (RG-277) : elle diffère de « Depuis le début », qui n'est représentée par aucune période.
 */
final readonly class Periode
{
    public function __construct(
        public \DateTimeImmutable $debut,
        public \DateTimeImmutable $fin,
        public bool $finitAujourdhui,
    ) {
    }

    /**
     * Dernier jour dont les opérations comptent ; `null` quand la période finit aujourd'hui : une opération datée après aujourd'hui compte
     * alors (RG-281).
     */
    public function dernierJourCompte(): ?\DateTimeImmutable
    {
        return $this->finitAujourdhui ? null : $this->fin;
    }

    /**
     * Vrai si une opération de cette date compte dans la période (RG-284).
     */
    public function contient(\DateTimeImmutable $date): bool
    {
        $jour = $date->format('Y-m-d');

        return $jour >= $this->debut->format('Y-m-d') && ($this->finitAujourdhui || $jour <= $this->fin->format('Y-m-d'));
    }
}
