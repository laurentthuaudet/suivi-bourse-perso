<?php

declare(strict_types=1);

namespace App\Portefeuille\Valorisation;

use App\Cours\DivisionPubliee;
use App\Portefeuille\Performance\SerieJournaliere;

/**
 * Ce que l'actualisation a conservé pour la valeur de la ligne (RG-180, RG-184, RG-190) : cours cotés dans leur devise, devise,
 * taux de change de cette devise et divisions publiées par la source des cours.
 */
final readonly class CoursDeLaLigne
{
    /**
     * Dernier jour de cours conservé (RG-188) ; il diffère du dernier jour de la série quand elle n'est qu'une partie de l'historique.
     */
    public ?\DateTimeImmutable $dernierJourConserve;

    /**
     * @param list<DivisionPubliee>   $divisions
     * @param \DateTimeImmutable|null $dernierJourConserve à donner quand `$cours` n'est qu'une partie de l'historique
     */
    public function __construct(
        public SerieJournaliere $cours,
        public ?string $devise = null,
        public ?SerieJournaliere $taux = null,
        public array $divisions = [],
        ?\DateTimeImmutable $dernierJourConserve = null,
    ) {
        $this->dernierJourConserve = $dernierJourConserve ?? $cours->dernierJour();
    }

    public static function aucun(): self
    {
        return new self(new SerieJournaliere([], []));
    }

    /**
     * Les cours d'une action cotée hors de l'euro sont convertis au taux de leur jour (RG-184).
     */
    public function convertit(): bool
    {
        return null !== $this->devise && 'EUR' !== $this->devise;
    }
}
