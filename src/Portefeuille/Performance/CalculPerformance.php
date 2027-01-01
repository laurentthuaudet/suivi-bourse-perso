<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\JourDeParcours;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Periode\Periode;
use BcMath\Number;

/**
 * Calculs purs de la performance d'une ligne et du portefeuille (D8) : rien n'est stocké, tout est recalculé.
 */
final class CalculPerformance
{
    private const int JOURS_PAR_AN = 365;

    /**
     * Calcul sur les seules opérations retenues (RG-95) : une opération exclue est ignorée comme si elle n'avait pas été importée.
     *
     * Avec des bornes, le même calcul porte sur la période (RG-284) : la valeur au début est un premier flux d'achat, seules les opérations
     * de la période suivent, et la valeur à une fin passée remplace la valeur actuelle.
     */
    public static function ligne(Ligne $ligne, OperationsLigne $operations, ?BornesLigne $bornes = null): PerformanceLigne
    {
        $periode = $bornes?->periode;
        $parcours = null === $periode ? $operations->parcours : $operations->parcours->entre($periode->debut, $periode->dernierJourCompte());
        $retenues = null === $periode
            ? $operations->retenues
            : array_values(array_filter($operations->retenues, static fn (Operation $o): bool => $periode->contient($o->date)));
        $divisionARenseigner = $operations->parcours->divisionARenseigner;
        $quantite = $bornes->quantiteALaFin ?? QuantiteDetenue::depuis($operations->parcours)->quantite;
        $detenue = QuantiteDetenue::estStrictementPositive($quantite);
        $detenueAuDebut = true === $bornes?->detenueAuDebut();
        $inconnueAuDebut = $detenueAuDebut && null === $bornes->valeurAuDebut;

        $totalInvesti = new Number(0);
        $totalPercu = new Number(0);
        $flux = [];
        $aUnFlux = false;
        if (null !== $periode && null !== $bornes->valeurAuDebut) {
            $flux[] = new Flux($periode->debut, new Number(0)->sub($bornes->valeurAuDebut));
            $totalInvesti = $totalInvesti->add($bornes->valeurAuDebut);
        }
        foreach ($retenues as $operation) {
            $montant = $operation->montantEur();
            if (null === $montant) {
                continue;
            }
            $aUnFlux = true;
            $flux[] = new Flux($operation->date, $montant);
            match ($operation->type->famille()) {
                FamilleOperation::Acquisition => $totalInvesti = $totalInvesti->add(Decimal::abs($montant)),
                default => $totalPercu = $totalPercu->add($montant),
            };
        }

        $fluxOperations = $flux;
        $finPassee = null !== $periode && !$periode->finitAujourdhui ? $periode->fin : null;
        [$valeurActuelle, $dateValeur] = match (true) {
            !$detenue || $divisionARenseigner => [null, null],
            null !== $finPassee => [$bornes->valeurALaFin, null === $bornes->valeurALaFin ? null : $finPassee],
            // RG-281 : la valeur d'aujourd'hui n'est pas datée d'avant le début d'une période où la ligne était détenue. La borne sert quand
            // la valeur au début est inconnue ; sinon son flux porte déjà cette date.
            default => self::valeurActuelle($ligne, $quantite, $flux, $detenueAuDebut ? $periode->debut : null),
        };
        if (null !== $valeurActuelle && null !== $dateValeur) {
            $flux[] = new Flux($dateValeur, $valeurActuelle);
        }

        $calculable = !$divisionARenseigner && !$inconnueAuDebut && (!$detenue || null !== $valeurActuelle);
        $performance = $calculable ? Xirr::calculer($flux) : null;

        $valeurInconnueAu = match (true) {
            null === $periode || $divisionARenseigner => null,
            $inconnueAuDebut => $periode->debut,
            $detenue && null === $valeurActuelle => $periode->fin,
            default => null,
        };
        $coursDu = match (true) {
            !$detenue => null,
            null !== $finPassee => $bornes->coursALaFin?->jour,
            default => $ligne->coursDate(),
        };

        return new PerformanceLigne(
            ligne: $ligne,
            quantite: $quantite,
            divisionARenseigner: $divisionARenseigner,
            totalInvesti: $inconnueAuDebut || (null !== $periode && $divisionARenseigner && $detenueAuDebut) ? null : $totalInvesti,
            totalPercu: $totalPercu,
            valeurActuelle: $valeurActuelle,
            dateValeurActuelle: $dateValeur,
            coursDu: $coursDu,
            performance: $performance,
            moinsDUnAn: null !== $performance && self::moinsDUnAn($flux, $detenue ? $periode?->fin : null),
            gain: $inconnueAuDebut ? null : self::gain($detenue, $divisionARenseigner, $totalInvesti, $totalPercu, $valeurActuelle),
            flux: $flux,
            nombreExclues: $operations->nombreExclues,
            nombreEvenementsDeTitres: $operations->nombreEvenementsDeTitres,
            fluxOperations: $fluxOperations,
            periodes: PeriodesDetention::depuis($parcours, $detenueAuDebut ? $periode->debut : null, $bornes?->valeurAuDebut),
            anciensTitres: $operations->anciensTitres,
            saisiesAVerifier: $operations->saisiesAVerifier(),
            venteSansAchat: VenteSansAchat::premierJour($operations->retenues),
            premierJourDeManque: QuantiteDetenue::premierJourDeManque($operations->parcours),
            valeurAuDebut: $bornes?->valeurAuDebut,
            valeurInconnueAu: $valeurInconnueAu,
            masquee: null !== $bornes && !$detenueAuDebut && !$aUnFlux
                && !array_any($parcours->jours, static fn (JourDeParcours $jour): bool => QuantiteDetenue::estStrictementPositive($jour->apresAchats)),
            coursALaFin: $bornes?->coursALaFin,
        );
    }

    /**
     * Chiffres clés du portefeuille (RG-15, RG-19, RG-27, RG-60, RG-63) ; avec une période, le rendement de la période s'y ajoute (RG-287)
     * et « moins d'un an » se compte jusqu'à sa fin (RG-297).
     *
     * @param list<PerformanceLigne> $lignes sur une période, les lignes qui comptent (RG-288)
     */
    public static function portefeuille(array $lignes, ?Periode $periode = null): PerformancePortefeuille
    {
        $totalInvesti = new Number(0);
        $totalPercu = new Number(0);
        $flux = [];
        foreach ($lignes as $ligne) {
            $totalInvesti = $totalInvesti->add($ligne->totalInvesti ?? throw new \LogicException('Une ligne sans total investi ne compte pas dans le portefeuille.'));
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
            moinsDUnAn: null !== $performance && self::moinsDUnAn($flux, [] === $detenues ? null : $periode?->fin),
            aDesLignesDetenues: [] !== $detenues,
            dateDerniersCours: [] === $datesDeCours ? null : max($datesDeCours),
            rendementPeriode: null !== $periode && $calculable ? RendementPeriode::calculer($flux) : null,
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
    private static function valeurActuelle(Ligne $ligne, Number $quantite, array $flux, ?\DateTimeImmutable $auPlusTot): array
    {
        $cours = $ligne->coursEur();
        $dateCours = $ligne->coursDate();
        if (null === $cours || null === $dateCours) {
            return [null, null];
        }

        $date = max($dateCours, $auPlusTot ?? $dateCours);
        foreach ($flux as $unFlux) {
            $date = max($date, $unFlux->date);
        }

        return [$quantite->mul($cours)->round(2), $date];
    }

    /**
     * Moins de 365 jours entre le premier flux et le dernier flux ou la valeur actuelle (RG-19) ; sur une période, jusqu'à sa date de fin
     * pour qui détient encore (RG-297).
     *
     * @param list<Flux> $flux
     */
    private static function moinsDUnAn(array $flux, ?\DateTimeImmutable $finDetenue): bool
    {
        if ([] === $flux) {
            return false;
        }

        $dates = array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux);

        $dernier = max($dates);

        return Jours::entre(min($dates), null === $finDetenue ? $dernier : max($dernier, $finDetenue)) < self::JOURS_PAR_AN;
    }
}
