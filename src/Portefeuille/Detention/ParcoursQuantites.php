<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Seul parcours des quantités (RG-09, RG-87), jour par jour : les divisions avec ratio multiplient la quantité, puis les achats et
 * transferts entrants du jour s'ajoutent, puis les ventes se retranchent. Une division sans ratio est ignorée et signalée. La quantité
 * peut être négative ou nulle.
 */
final readonly class ParcoursQuantites
{
    /**
     * @param array<string, JourDeParcours> $jours par jour « AAAA-MM-JJ », par ordre croissant
     */
    private function __construct(
        public array $jours,
        public bool $divisionARenseigner,
    ) {
    }

    /**
     * @param list<Operation> $operations opérations retenues pour le calcul (RG-95)
     */
    public static function parcourir(array $operations): self
    {
        $parJour = [];
        foreach ($operations as $operation) {
            $parJour[$operation->date->format('Y-m-d')][] = $operation;
        }
        ksort($parJour);

        $quantite = new Number(0);
        $divisionARenseigner = false;
        $jours = [];
        foreach ($parJour as $jour => $operationsDuJour) {
            $achats = new Number(0);
            $ventes = new Number(0);
            foreach ($operationsDuJour as $operation) {
                if (TypeOperation::Division === $operation->type) {
                    $ratio = $operation->ratioDivision();
                    if (null === $ratio) {
                        $divisionARenseigner = true;
                    } else {
                        $quantite = $quantite->mul($ratio);
                    }
                }
                match ($operation->type->famille()) {
                    FamilleOperation::Acquisition => $achats = $achats->add(self::quantite($operation)),
                    FamilleOperation::Vente => $ventes = $ventes->add(self::quantite($operation)),
                    FamilleOperation::SommePercue, FamilleOperation::Division, FamilleOperation::EvenementDeTitres => null,
                };
            }

            $apresDivisions = $quantite;
            $apresAchats = $apresDivisions->add($achats);
            $quantite = $apresAchats->sub($ventes);
            $jours[$jour] = new JourDeParcours($operationsDuJour[0]->date, $operationsDuJour, $apresDivisions, $apresAchats, $quantite);
        }

        return new self($jours, $divisionARenseigner);
    }

    private static function quantite(Operation $operation): Number
    {
        return Decimal::abs($operation->quantite() ?? new Number(0));
    }
}
