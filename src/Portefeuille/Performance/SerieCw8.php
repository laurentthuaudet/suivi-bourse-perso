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
        $indice = $this->indiceAu($jour->format('Y-m-d'));

        return null === $indice ? null : $this->clotures[$indice];
    }

    /**
     * Plus récent jour coté conservé ; `null` si aucun cours n'est conservé (RG-170).
     */
    public function dernierJour(): ?\DateTimeImmutable
    {
        return [] === $this->jours ? null : new \DateTimeImmutable($this->jours[\count($this->jours) - 1]);
    }

    /**
     * Jours cotés compris entre deux dates, bornes incluses, avec leur clôture (RG-170) ; un jour non coté n'y figure pas.
     *
     * @return array<string, Number> clôture par jour « AAAA-MM-JJ », par ordre croissant
     */
    public function cotationsEntre(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        $premier = $debut->format('Y-m-d');
        $dernier = $fin->format('Y-m-d');
        $indice = $this->indiceAu($premier);
        if (null === $indice) {
            $indice = 0;
        } elseif ($this->jours[$indice] < $premier) {
            ++$indice;
        }

        $cotations = [];
        for ($nombre = \count($this->jours); $indice < $nombre && $this->jours[$indice] <= $dernier; ++$indice) {
            $cotations[$this->jours[$indice]] = $this->clotures[$indice];
        }

        return $cotations;
    }

    /**
     * Indice du jour coté le plus récent qui ne dépasse pas le jour donné (« AAAA-MM-JJ »), recherche dichotomique.
     */
    private function indiceAu(string $cible): ?int
    {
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

        return $trouve;
    }
}
