<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Entity\Operation;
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
        $parcours = ParcoursQuantites::parcourir($operations);

        return new self(array_last($parcours->jours)->apresVentes ?? new Number(0), $parcours->divisionARenseigner);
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
        return array_map(static fn (JourDeParcours $jour): Number => $jour->apresVentes, ParcoursQuantites::parcourir($operations)->jours);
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
}
