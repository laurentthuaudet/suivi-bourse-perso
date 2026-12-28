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
 * Les quantités viennent de ParcoursQuantites ; les achats et transferts entrants d'un jour sont comptés ensemble, avant ses ventes.
 * Une période s'ouvre quand la quantité devient strictement positive et se ferme quand elle redevient nulle ou négative ; son cumul
 * (achats moins ventes, sans plancher, sommes perçues et événements de titres exclus) repart de zéro à chaque période.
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
        $parcours = ParcoursQuantites::parcourir($operations);
        $calculable = !$parcours->divisionARenseigner;
        $periodes = [];
        $debut = null;
        $cumul = new Number(0);
        $capitalMax = new Number(0);

        foreach ($parcours->jours as $jour) {
            $achats = new Number(0);
            $ventes = new Number(0);

            foreach ($jour->operations as $operation) {
                $montant = Decimal::abs($operation->montantEur() ?? new Number(0));
                match ($operation->type->famille()) {
                    FamilleOperation::Acquisition => $achats = $achats->add($montant),
                    FamilleOperation::Vente => $ventes = $ventes->add($montant),
                    FamilleOperation::SommePercue, FamilleOperation::Division, FamilleOperation::EvenementDeTitres => null,
                };
            }

            if (null !== $debut) {
                $cumul = $cumul->add($achats);
            } elseif (QuantiteDetenue::estStrictementPositive($jour->apresAchats)) {
                $debut = $jour->date;
                $cumul = $achats;
            }
            if (null !== $debut && $cumul->compare($capitalMax) > 0) {
                $capitalMax = $cumul;
            }

            if (null !== $debut) {
                $cumul = $cumul->sub($ventes);
                if (!QuantiteDetenue::estStrictementPositive($jour->apresVentes)) {
                    $periodes[] = new PeriodeDetention($debut, $jour->date);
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
