<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Portefeuille\Detention\DureeDetention;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\ResultatCw8;
use BcMath\Number;

/**
 * Tout ce que montre le panneau d'une ligne : en-tête (RG-28), chiffres clés (RG-83 à RG-86), périodes de détention (RG-87 à RG-89),
 * flux retenus (RG-90), frise des opérations (RG-166 à RG-176) et opérations importées (RG-14, RG-25).
 */
final readonly class PanneauLigne
{
    /**
     * @param list<ElementHistorique> $elements opérations importées
     * @param list<FluxRetenu>        $flux
     */
    public function __construct(
        public PerformanceLigne $performance,
        public array $elements,
        public PeriodesDetention $periodes,
        public \DateTimeImmutable $aujourdhui,
        public array $flux,
        public ?Number $rendementTotal,
        public ?Number $coursDevise,
        public ?string $devise,
        public ResultatCw8 $cw8,
        public FriseLigne $frise,
    ) {
    }

    /**
     * RG-84 : `null` (« — ») si une division d'actions n'a pas de ratio.
     */
    public function capitalMax(): ?Number
    {
        return $this->periodes->calculable ? $this->periodes->capitalMax : null;
    }

    /**
     * RG-88 : durée de la période, calculée sur ses jours.
     */
    public function duree(PeriodeDetention $periode): string
    {
        return DureeDetention::libelle($periode->jours($this->aujourdhui));
    }

    /**
     * RG-88 : durée totale, calculée sur la somme des jours des périodes.
     */
    public function dureeTotale(): string
    {
        return DureeDetention::libelle($this->periodes->joursTotal($this->aujourdhui));
    }
}
