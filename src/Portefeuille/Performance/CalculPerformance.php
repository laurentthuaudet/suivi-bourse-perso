<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Enum\FamilleOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Detention\QuantiteDetenue;
use BcMath\Number;

/**
 * Calculs purs de la performance d'une ligne et du portefeuille (D8) : rien n'est stocké, tout est recalculé.
 */
final class CalculPerformance
{
    private const int JOURS_PAR_AN = 365;

    /**
     * Calcul sur les seules opérations retenues (RG-95) : une opération exclue est ignorée comme si elle n'avait pas été importée.
     */
    public static function ligne(Ligne $ligne, OperationsLigne $operations): PerformanceLigne
    {
        $quantite = QuantiteDetenue::depuis($operations->parcours);
        $detenue = $quantite->estDetenue();

        $totalInvesti = new Number(0);
        $totalPercu = new Number(0);
        $flux = [];
        foreach ($operations->retenues as $operation) {
            $montant = $operation->montantEur();
            if (null === $montant) {
                continue;
            }
            $flux[] = new Flux($operation->date, $montant);
            match ($operation->type->famille()) {
                FamilleOperation::Acquisition => $totalInvesti = $totalInvesti->add(Decimal::abs($montant)),
                default => $totalPercu = $totalPercu->add($montant),
            };
        }

        $fluxOperations = $flux;
        [$valeurActuelle, $dateValeur] = $detenue && !$quantite->divisionARenseigner
            ? self::valeurActuelle($ligne, $quantite->quantite, $flux)
            : [null, null];
        if (null !== $valeurActuelle && null !== $dateValeur) {
            $flux[] = new Flux($dateValeur, $valeurActuelle);
        }

        $calculable = !$quantite->divisionARenseigner && (!$detenue || null !== $valeurActuelle);
        $performance = $calculable ? Xirr::calculer($flux) : null;

        return new PerformanceLigne(
            ligne: $ligne,
            quantite: $quantite->quantite,
            divisionARenseigner: $quantite->divisionARenseigner,
            totalInvesti: $totalInvesti,
            totalPercu: $totalPercu,
            valeurActuelle: $valeurActuelle,
            dateValeurActuelle: $dateValeur,
            coursDu: $detenue ? $ligne->coursDate() : null,
            performance: $performance,
            moinsDUnAn: null !== $performance && self::moinsDUnAn($flux),
            gain: self::gain($detenue, $quantite->divisionARenseigner, $totalInvesti, $totalPercu, $valeurActuelle),
            flux: $flux,
            nombreExclues: $operations->nombreExclues,
            nombreEvenementsDeTitres: $operations->nombreEvenementsDeTitres,
            fluxOperations: $fluxOperations,
            periodes: PeriodesDetention::depuis($operations->parcours),
            anciensTitres: $operations->anciensTitres,
            saisiesAVerifier: $operations->saisiesAVerifier(),
            venteSansAchat: VenteSansAchat::premierJour($operations->retenues),
            premierJourDeManque: QuantiteDetenue::premierJourDeManque($operations->parcours),
        );
    }

    /**
     * Chiffres clés du portefeuille (RG-15, RG-19, RG-27, RG-60, RG-63).
     *
     * @param list<PerformanceLigne> $lignes
     */
    public static function portefeuille(array $lignes): PerformancePortefeuille
    {
        $totalInvesti = new Number(0);
        $totalPercu = new Number(0);
        $flux = [];
        foreach ($lignes as $ligne) {
            $totalInvesti = $totalInvesti->add($ligne->totalInvesti);
            $totalPercu = $totalPercu->add($ligne->totalPercu);
            array_push($flux, ...$ligne->flux);
        }

        $detenues = array_values(array_filter($lignes, static fn (PerformanceLigne $l): bool => $l->estDetenue()));
        $toutesValorisees = array_all($detenues, static fn (PerformanceLigne $l): bool => null !== $l->valeurActuelle);
        $divisionARenseigner = array_any($lignes, static fn (PerformanceLigne $l): bool => $l->divisionARenseigner);
        $calculable = $toutesValorisees && !$divisionARenseigner;

        $valeurActuelle = $calculable
            ? array_reduce(
                $detenues,
                static fn (Number $somme, PerformanceLigne $l): Number => $somme->add($l->valeurActuelle ?? new Number(0)),
                new Number('0.00'),
            )
            : null;

        $gainTotal = array_all($lignes, static fn (PerformanceLigne $l): bool => null !== $l->gain)
            ? array_reduce($lignes, static fn (Number $somme, PerformanceLigne $l): Number => $somme->add($l->gain ?? new Number(0)), new Number('0.00'))
            : null;

        $performance = $calculable ? Xirr::calculer($flux) : null;
        $datesDeCours = array_filter(array_map(static fn (PerformanceLigne $l): ?\DateTimeImmutable => $l->coursDu, $detenues));

        return new PerformancePortefeuille(
            totalInvesti: $totalInvesti,
            totalPercu: $totalPercu,
            valeurActuelle: $valeurActuelle,
            gainTotal: $gainTotal,
            performance: $performance,
            moinsDUnAn: null !== $performance && self::moinsDUnAn($flux),
            aDesLignesDetenues: [] !== $detenues,
            dateDerniersCours: [] === $datesDeCours ? null : max($datesDeCours),
        );
    }

    /**
     * Tri de la liste (RG-26) : lignes détenues d'abord, puis performance décroissante, « — » en fin, puis nom d'instrument.
     *
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<PerformanceLigne>
     */
    public static function trier(array $lignes): array
    {
        $collator = new \Collator('fr_FR');
        usort($lignes, static function (PerformanceLigne $a, PerformanceLigne $b) use ($collator): int {
            if ($a->estDetenue() !== $b->estDetenue()) {
                return $a->estDetenue() ? -1 : 1;
            }

            $parPerformance = match (true) {
                null === $a->performance && null === $b->performance => 0,
                null === $a->performance => 1,
                null === $b->performance => -1,
                default => round($b->performance * 100, 2) <=> round($a->performance * 100, 2),
            };

            return 0 !== $parPerformance ? $parPerformance : ($collator->compare($a->ligne->instrument, $b->ligne->instrument) ?: 0);
        });

        return $lignes;
    }

    /**
     * RG-59 : total perçu + valeur actuelle − total investi, la valeur actuelle d'une ligne soldée comptant pour 0 ;
     * `null` si une ligne détenue n'a pas de valeur actuelle ou si une division est sans ratio.
     */
    private static function gain(bool $detenue, bool $divisionARenseigner, Number $totalInvesti, Number $totalPercu, ?Number $valeurActuelle): ?Number
    {
        if ($divisionARenseigner || ($detenue && null === $valeurActuelle)) {
            return null;
        }

        return $totalPercu->add($valeurActuelle ?? new Number(0))->sub($totalInvesti);
    }

    /**
     * Valeur actuelle et sa date : la plus tardive entre la date du cours et le dernier flux (RG-11).
     *
     * @param list<Flux> $flux
     *
     * @return array{?Number, ?\DateTimeImmutable}
     */
    private static function valeurActuelle(Ligne $ligne, Number $quantite, array $flux): array
    {
        $cours = $ligne->coursEur();
        $dateCours = $ligne->coursDate();
        if (null === $cours || null === $dateCours) {
            return [null, null];
        }

        $date = $dateCours;
        foreach ($flux as $unFlux) {
            $date = max($date, $unFlux->date);
        }

        return [$quantite->mul($cours)->round(2), $date];
    }

    /**
     * Moins de 365 jours entre le premier flux et le dernier flux ou la valeur actuelle (RG-19).
     *
     * @param list<Flux> $flux
     */
    private static function moinsDUnAn(array $flux): bool
    {
        if ([] === $flux) {
            return false;
        }

        $dates = array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux);

        return Jours::entre(min($dates), max($dates)) < self::JOURS_PAR_AN;
    }
}
