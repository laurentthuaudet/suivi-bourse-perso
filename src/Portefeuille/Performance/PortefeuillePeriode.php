<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Portefeuille\Periode\Periode;
use BcMath\Number;

/**
 * Le portefeuille d'une période (RG-285 à RG-293), à partir des lignes calculées sur elle : les lignes affichées, celles que la période
 * masque, celles qui sont écartées des totaux, et les chiffres clés des autres. Les formules sont celles du portefeuille entier. Calcul pur.
 */
final readonly class PortefeuillePeriode
{
    /**
     * @param list<PerformanceLigne>  $lignes           lignes affichées, avec leurs indicateurs, dans l'ordre par défaut (RG-26)
     * @param int                     $nombreMasquees   RG-290
     * @param list<string>            $nomsEcartes      instruments des lignes affichées écartées des chiffres clés (RG-288), par ordre alphabétique
     * @param Number|null             $totalAuDebut     somme des valeurs au début des lignes comptées (RG-293), `null` si aucune n'en a
     * @param \DateTimeImmutable|null $dateCoursRetenus plus récent cours des lignes affichées à la fin de la période, comparé pour RG-64
     */
    private function __construct(
        public array $lignes,
        public int $nombreMasquees,
        public array $nomsEcartes,
        public PerformancePortefeuille $chiffres,
        public ResultatCw8 $cw8,
        public ?Number $totalAuDebut,
        public ?\DateTimeImmutable $dateCoursRetenus,
    ) {
    }

    /**
     * @param list<PerformanceLigne> $lignes toutes les lignes, calculées avec les bornes de la période, dans l'ordre par défaut
     */
    public static function composer(array $lignes, SerieCw8 $serie, Periode $periode): self
    {
        $visibles = [];
        foreach ($lignes as $ligne) {
            if (!$ligne->masquee) {
                // RG-111, RG-112 : durée comptée jusqu'à la fin de la période et écart entre les rendements.
                $visibles[] = $ligne->avecIndicateursListe($ligne->periodes->joursTotal($periode->fin), ComparaisonCw8::ligne($ligne, $serie, $periode)->ecartRendement);
            }
        }
        $comptees = array_values(array_filter($visibles, static fn (PerformanceLigne $l): bool => !$l->estEcarteeDeLaPeriode()));
        $noms = array_values(array_map(
            static fn (PerformanceLigne $l): string => $l->ligne->instrument,
            array_filter($visibles, static fn (PerformanceLigne $l): bool => $l->estEcarteeDeLaPeriode()),
        ));
        $collator = new \Collator('fr_FR');
        usort($noms, static fn (string $a, string $b): int => $collator->compare($a, $b) ?: 0);

        // RG-288 : s'il ne reste aucune ligne alors que la période en affiche, tout est « — » ; sans ligne affichée, les montants sont nuls.
        $chiffres = [] === $comptees && [] !== $visibles
            ? new PerformancePortefeuille(null, null, null, null, null, false, false, null)
            : CalculPerformance::portefeuille($comptees, $periode);
        $valeursAuDebut = array_filter(
            array_map(static fn (PerformanceLigne $l): ?Number => $l->valeurAuDebut, $comptees),
            static fn (?Number $v): bool => null !== $v,
        );
        $datesDeCours = array_filter(array_map(static fn (PerformanceLigne $l): ?\DateTimeImmutable => $l->coursDu, $visibles));

        return new self(
            $visibles,
            \count($lignes) - \count($visibles),
            $noms,
            $chiffres,
            ComparaisonCw8::portefeuille($comptees, $chiffres, $serie, $periode),
            [] === $valeursAuDebut ? null : array_reduce($valeursAuDebut, static fn (Number $somme, Number $v): Number => $somme->add($v), new Number('0.00')),
            [] === $datesDeCours ? null : max($datesDeCours),
        );
    }
}
