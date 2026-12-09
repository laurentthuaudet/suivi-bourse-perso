<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Cours de clôture quotidiens du CW8 conservés (RG-106), triés par jour.
 */
final readonly class SerieCw8
{
    private SerieJournaliere $serie;

    /**
     * @param list<string> $jours    jours « AAAA-MM-JJ », triés par ordre croissant
     * @param list<Number> $clotures clôture de chaque jour, dans le même ordre
     */
    public function __construct(array $jours, array $clotures)
    {
        $this->serie = new SerieJournaliere($jours, $clotures);
    }

    /**
     * Cours de clôture du jour ou, s'il n'est pas coté, du dernier jour coté avant (RG-101) ; `null` avant le premier cours conservé.
     */
    public function coursAu(\DateTimeImmutable $jour): ?Number
    {
        return $this->serie->valeurAu($jour);
    }

    /**
     * Plus récent jour coté conservé ; `null` si aucun cours n'est conservé (RG-170).
     */
    public function dernierJour(): ?\DateTimeImmutable
    {
        return $this->serie->dernierJour();
    }

    /**
     * Jours cotés compris entre deux dates, bornes incluses, avec leur clôture (RG-170) ; un jour non coté n'y figure pas.
     *
     * @return array<string, Number> clôture par jour « AAAA-MM-JJ », par ordre croissant
     */
    public function cotationsEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return $this->serie->cotationsEntre($debut, $fin);
    }
}
