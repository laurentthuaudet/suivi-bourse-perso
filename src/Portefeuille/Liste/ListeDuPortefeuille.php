<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Format\PointFinal;
use App\Portefeuille\Liste\Intervention\LigneACorriger;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Periode\PeriodeResolue;
use BcMath\Number;

/**
 * Tout ce que calcule la page « Lignes » (RG-76) : lignes avec leurs indicateurs, chiffres clés (RG-61), comparaison au CW8 (RG-105) et lignes
 * à corriger (RG-245). Sur une période choisie, les lignes, chiffres et comparaison sont les siens (RG-284) ; le reste porte toujours sur
 * toutes les lignes (RG-296).
 */
final readonly class ListeDuPortefeuille
{
    /**
     * @param list<PerformanceLigne>  $lignes            lignes affichées, dans l'ordre par défaut (RG-26)
     * @param list<LigneACorriger>    $aCorriger         dans l'ordre de RG-250
     * @param PerformancePortefeuille $actuel            chiffres de toute la vie du portefeuille, pour la date sous le titre (RG-63)
     * @param PeriodeResolue          $periode           la demande confrontée à la date du jour et à la première opération
     * @param \DateTimeImmutable|null $dateCoursCompares date à laquelle comparer le cours de chaque ligne affichée (RG-64)
     * @param int                     $nombreMasquees    lignes masquées par la période (RG-290)
     * @param list<string>            $nomsEcartes       lignes écartées des chiffres clés (RG-288)
     * @param Number|null             $totalAuDebut      part du total investi venant des valeurs au début (RG-293)
     */
    public function __construct(
        public array $lignes,
        public PerformancePortefeuille $chiffres,
        public ResultatCw8 $cw8,
        public array $aCorriger,
        public PerformancePortefeuille $actuel,
        public PeriodeResolue $periode,
        public ?\DateTimeImmutable $dateCoursCompares,
        public int $nombreMasquees = 0,
        public array $nomsEcartes = [],
        public ?Number $totalAuDebut = null,
    ) {
    }

    /**
     * RG-288 : les lignes écartées des chiffres clés, nommées ; `null` s'il n'y en a pas.
     */
    public function messageLignesEcartees(): ?string
    {
        if ([] === $this->nomsEcartes) {
            return null;
        }
        $nombre = \count($this->nomsEcartes);

        return PointFinal::ajouter(\sprintf(
            'Chiffres du portefeuille calculés sans %d %s, dont la valeur est inconnue au début ou à la fin de la période : %s',
            $nombre,
            1 === $nombre ? 'ligne' : 'lignes',
            implode(', ', $this->nomsEcartes),
        ));
    }
}
