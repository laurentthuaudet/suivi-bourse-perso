<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Cours de clôture quotidiens du CW8 conservés (RG-106), triés par jour.
 *
 * La recherche est dichotomique : une liste de plusieurs milliers de jours est interrogée pour chaque flux de chaque ligne.
 */
final readonly class SerieCw8
{
    /**
     * @param list<string> $jours    jours « AAAA-MM-JJ », triés par ordre croissant
     * @param list<Number> $clotures clôture de chaque jour, dans le même ordre
     */
    public function __construct(
        private array $jours,
        private array $clotures,
    ) {
    }

    /**
     * Cours de clôture du jour ou, s'il n'est pas coté, du dernier jour coté avant (RG-101) ; `null` avant le premier cours conservé.
     */
    public function coursAu(\DateTimeImmutable $jour): ?Number
    {
        $cible = $jour->format('Y-m-d');
        $bas = 0;
        $haut = \count($this->jours) - 1;
        $trouve = null;
        while ($bas <= $haut) {
            $milieu = intdiv($bas + $haut, 2);
            if ($this->jours[$milieu] <= $cible) {
                $trouve = $milieu;
                $bas = $milieu + 1;
            } else {
                $haut = $milieu - 1;
            }
        }

        return null === $trouve ? null : $this->clotures[$trouve];
    }
}
