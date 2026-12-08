<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Quantité détenue d'une ligne (RG-09).
 */
final readonly class QuantiteDetenue
{
    private function __construct(
        public Number $quantite,
        public bool $divisionARenseigner,
    ) {
    }

    /**
     * Achats et transferts entrants moins ventes ; une division multiplie par son ratio la quantité détenue
     * avant sa date (les opérations du jour même ne sont pas multipliées) ; une division sans ratio est ignorée.
     *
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
        $divisionARenseigner = false;
        foreach ($parJour as $operationsDuJour) {
            foreach ($operationsDuJour as $operation) {
                if (TypeOperation::Division !== $operation->type) {
                    continue;
                }
                $ratio = $operation->ratioDivision();
                if (null === $ratio) {
                    $divisionARenseigner = true;
                } else {
                    $quantite = $quantite->mul($ratio);
                }
            }
            foreach ($operationsDuJour as $operation) {
                $quantite = $quantite->add(self::variation($operation));
            }
        }

        return new self($quantite, $divisionARenseigner);
    }

    /**
     * RG-10 : une ligne est détenue si sa quantité détenue est strictement positive. Seul endroit qui compare une quantité à zéro.
     */
    public static function estStrictementPositive(Number $quantite): bool
    {
        return $quantite->compare(0) > 0;
    }

    public function estDetenue(): bool
    {
        return self::estStrictementPositive($this->quantite);
    }

    private static function variation(Operation $operation): Number
    {
        $quantite = Decimal::abs($operation->quantite() ?? new Number(0));

        return match ($operation->type) {
            TypeOperation::Achat, TypeOperation::TransfertEntrant => $quantite,
            TypeOperation::Vente => new Number(0)->sub($quantite),
            TypeOperation::Dividende, TypeOperation::Division => new Number(0),
        };
    }
}
