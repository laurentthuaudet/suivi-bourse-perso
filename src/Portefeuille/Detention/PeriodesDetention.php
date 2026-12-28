<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use BcMath\Number;

/**
 * Périodes de détention d'une ligne (RG-87) et capital max engagé (RG-84), tirés d'un seul parcours des opérations.
 *
 * Jour par jour : les divisions avec ratio multiplient la quantité, puis les achats et transferts entrants du jour sont comptés
 * ensemble, puis les ventes. Une période s'ouvre quand la quantité devient strictement positive et se ferme quand elle redevient
 * nulle ou négative ; son cumul (achats moins ventes, sans plancher, sommes perçues et événements de titres exclus) repart de zéro à chaque période.
 */
final readonly class PeriodesDetention
{
    /**
     * @param list<PeriodeDetention> $periodes
     */
    private function __construct(
        public array $periodes,
        public Number $capitalMax,
        public bool $calculable,
    ) {
    }

    /**
     * RG-88 : somme des jours des périodes, la période en cours comptant jusqu'à aujourd'hui.
     */
    public function joursTotal(\DateTimeImmutable $aujourdhui): int
    {
        return array_sum(array_map(static fn (PeriodeDetention $p): int => $p->jours($aujourdhui), $this->periodes));
    }

    /**
     * @param list<Operation> $operations opérations retenues pour le calcul (RG-95)
     */
    public static function calculer(array $operations): self
    {
        $parJour = [];
        foreach ($operations as $operation) {
            $parJour[$operation->date->format('Y-m-d')][] = $operation;
        }
        ksort($parJour);

        $quantite = new Number(0);
        $calculable = true;
        $periodes = [];
        $debut = null;
        $cumul = new Number(0);
        $capitalMax = new Number(0);

        foreach ($parJour as $operationsDuJour) {
            $achats = new Number(0);
            $quantiteAchetee = new Number(0);
            $ventes = new Number(0);
            $quantiteVendue = new Number(0);
            $date = $operationsDuJour[0]->date;

            foreach ($operationsDuJour as $operation) {
                $montant = Decimal::abs($operation->montantEur() ?? new Number(0));
                $quantiteOperation = Decimal::abs($operation->quantite() ?? new Number(0));
                switch ($operation->type->famille()) {
                    case FamilleOperation::Division:
                        $ratio = $operation->ratioDivision();
                        if (null === $ratio) {
                            $calculable = false;
                        } else {
                            $quantite = $quantite->mul($ratio);
                        }
                        break;
                    case FamilleOperation::Acquisition:
                        $achats = $achats->add($montant);
                        $quantiteAchetee = $quantiteAchetee->add($quantiteOperation);
                        break;
                    case FamilleOperation::Vente:
                        $ventes = $ventes->add($montant);
                        $quantiteVendue = $quantiteVendue->add($quantiteOperation);
                        break;
                    case FamilleOperation::SommePercue:
                    case FamilleOperation::EvenementDeTitres:
                        break;
                }
            }

            $quantite = $quantite->add($quantiteAchetee);
            if (null !== $debut) {
                $cumul = $cumul->add($achats);
            } elseif (QuantiteDetenue::estStrictementPositive($quantite)) {
                $debut = $date;
                $cumul = $achats;
            }
            if (null !== $debut && $cumul->compare($capitalMax) > 0) {
                $capitalMax = $cumul;
            }

            $quantite = $quantite->sub($quantiteVendue);
            if (null !== $debut) {
                $cumul = $cumul->sub($ventes);
                if (!QuantiteDetenue::estStrictementPositive($quantite)) {
                    $periodes[] = new PeriodeDetention($debut, $date);
                    $debut = null;
                }
            }
        }

        if (null !== $debut) {
            $periodes[] = new PeriodeDetention($debut, null);
        }

        return new self($calculable ? $periodes : [], $calculable ? $capitalMax : new Number(0), $calculable);
    }
}
