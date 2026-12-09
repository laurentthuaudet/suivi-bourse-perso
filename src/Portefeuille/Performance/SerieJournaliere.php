<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Valeurs conservées jour par jour (cours de clôture, taux de change), triées par jour : cours du CW8 (RG-106), des lignes (RG-180)
 * et taux de la BCE (RG-184).
 *
 * La recherche est dichotomique : une liste de plusieurs milliers de jours est interrogée pour chaque flux de chaque ligne.
 */
final readonly class SerieJournaliere
{
    /**
     * @param list<string> $jours   jours « AAAA-MM-JJ », triés par ordre croissant
     * @param list<Number> $valeurs valeur de chaque jour, dans le même ordre
     */
    public function __construct(
        private array $jours,
        private array $valeurs,
    ) {
    }

    /**
     * Valeur du jour ou, s'il n'est pas coté, du dernier jour coté avant ; `null` avant la première valeur conservée.
     */
    public function valeurAu(\DateTimeImmutable $jour): ?Number
    {
        $indice = $this->indiceAu($jour->format('Y-m-d'));

        return null === $indice ? null : $this->valeurs[$indice];
    }

    /**
     * Jour de la valeur retenue pour un jour donné : ce jour s'il est coté, sinon le dernier jour coté avant ; `null` avant la première valeur.
     */
    public function jourAu(\DateTimeImmutable $jour): ?\DateTimeImmutable
    {
        $indice = $this->indiceAu($jour->format('Y-m-d'));

        return null === $indice ? null : new \DateTimeImmutable($this->jours[$indice]);
    }

    /**
     * Plus récent jour conservé ; `null` si aucune valeur n'est conservée.
     */
    public function dernierJour(): ?\DateTimeImmutable
    {
        return [] === $this->jours ? null : new \DateTimeImmutable($this->jours[\count($this->jours) - 1]);
    }

    public function estVide(): bool
    {
        return [] === $this->jours;
    }

    /**
     * Jours conservés compris entre deux dates, bornes incluses, avec leur valeur ; un jour non coté n'y figure pas.
     *
     * @return array<string, Number> valeur par jour « AAAA-MM-JJ », par ordre croissant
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
            $cotations[$this->jours[$indice]] = $this->valeurs[$indice];
        }

        return $cotations;
    }

    /**
     * Indice du jour conservé le plus récent qui ne dépasse pas le jour donné (« AAAA-MM-JJ »), recherche dichotomique.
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
