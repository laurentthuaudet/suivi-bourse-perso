<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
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
        [$parJour, $divisionARenseigner] = self::parcourir($operations);

        return new self([] === $parJour ? new Number(0) : $parJour[array_key_last($parJour)], $divisionARenseigner);
    }

    /**
     * Quantité détenue à la fin de chaque jour où une opération a lieu (RG-09, RG-177) : la même définition que `calculer()`.
     * Elle peut être négative ou nulle ; l'appelant la ramène à zéro hors période de détention (RG-87).
     *
     * @param list<Operation> $operations opérations retenues pour le calcul (RG-95)
     *
     * @return array<string, Number> quantité par jour « AAAA-MM-JJ », par ordre croissant
     */
    public static function parJour(array $operations): array
    {
        return self::parcourir($operations)[0];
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

        return match ($operation->type->famille()) {
            FamilleOperation::Acquisition => $quantite,
            FamilleOperation::Vente => new Number(0)->sub($quantite),
            FamilleOperation::SommePercue, FamilleOperation::Division, FamilleOperation::EvenementDeTitres => new Number(0),
        };
    }

    /**
     * @param list<Operation> $operations
     *
     * @return array{array<string, Number>, bool} quantité en fin de chaque jour d'opération, et présence d'une division sans ratio
     */
    private static function parcourir(array $operations): array
    {
        $parJour = [];
        foreach ($operations as $operation) {
            $parJour[$operation->date->format('Y-m-d')][] = $operation;
        }
        ksort($parJour);

        $quantite = new Number(0);
        $divisionARenseigner = false;
        $fins = [];
        foreach ($parJour as $jour => $operationsDuJour) {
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
            $fins[$jour] = $quantite;
        }

        return [$fins, $divisionARenseigner];
    }
}
