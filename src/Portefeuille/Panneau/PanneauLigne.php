<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Entity\ActionsRecues;
use App\Portefeuille\Detention\DureeDetention;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Periode\Periode;
use BcMath\Number;

/**
 * Tout ce que montre le panneau d'une ligne : en-tête (RG-28), chiffres clés (RG-83 à RG-86), périodes de détention (RG-87 à RG-89),
 * flux retenus (RG-90), frise des opérations (RG-166 à RG-176) et opérations importées (RG-14, RG-25).
 */
final readonly class PanneauLigne
{
    /**
     * @param PerformanceLigne|null    $chiffres          ceux des chiffres clés et des flux : la performance sur la période choisie, sinon
     *                                                    `performance` ; `null` pour une ligne que la période masque (RG-295)
     * @param Periode|null             $periodeChoisie    période des chiffres, `null` pour « Depuis le début » (RG-294)
     * @param list<ElementHistorique>  $elements          opérations importées
     * @param list<FluxRetenu>         $flux
     * @param list<EffetApplique>      $anciensTitres     rattachements des anciens titres, dans l'ordre de RG-230
     * @param list<ActionsRecues>      $receptions        actions reçues d'une autre ligne, dans l'ordre de RG-260
     * @param list<\DateTimeImmutable> $datesAVerifier    dates des saisies recalculées en proportion, une fois chacune (RG-231)
     * @param bool                     $peutEtreRattachee il existe une autre ligne à laquelle rattacher celle-ci (RG-227)
     */
    public function __construct(
        public PerformanceLigne $performance,
        public ?PerformanceLigne $chiffres,
        public ?Periode $periodeChoisie,
        public array $elements,
        public PeriodesDetention $periodes,
        public \DateTimeImmutable $aujourdhui,
        public array $flux,
        public ?Number $rendementTotal,
        public ?Number $coursDevise,
        public ?string $devise,
        public ResultatCw8 $cw8,
        public FriseLigne $frise,
        public array $anciensTitres,
        public array $receptions,
        public array $datesAVerifier,
        public bool $peutEtreRattachee,
    ) {
    }

    /**
     * RG-84, RG-285 : `null` (« — ») si rien n'est calculable.
     */
    public function capitalMax(): ?Number
    {
        return $this->chiffres?->capitalMax();
    }

    /**
     * RG-260 : « <n> actions reçues de <titre d'origine> · <code ISIN> le <date> ».
     */
    public function texteReception(ActionsRecues $reception): string
    {
        return \sprintf(
            '%s · %s le %s',
            ComplementLibelle::reception($reception),
            $reception->operation->ligne->isin,
            $reception->operation->date->format('d/m/Y'),
        );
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
