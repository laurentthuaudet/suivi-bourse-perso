<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Detention\QuantiteDetenue;
use BcMath\Number;

/**
 * Ventes à 0,00 € sans achat équivalent (RG-270) : le courtier inscrit ainsi un transfert de titres. Calcul pur.
 */
final class VenteSansAchat
{
    /**
     * @param list<Operation> $operations opérations retenues pour le calcul (RG-95), anciens titres compris (RG-228)
     *
     * @return \DateTimeImmutable|null premier jour où les ventes à 0,00 € dépassent d'au moins 0,01 action les achats et transferts
     *                                 entrants à 0,00 €
     */
    public static function premierJour(array $operations): ?\DateTimeImmutable
    {
        $soldes = [];
        $dates = [];
        foreach ($operations as $operation) {
            $sens = match ($operation->type->famille()) {
                FamilleOperation::Acquisition => 1,
                FamilleOperation::Vente => -1,
                default => 0,
            };
            if (0 === $sens || 0 !== $operation->montantEur()?->compare(0)) {
                continue;
            }
            $jour = $operation->date->format('Y-m-d');
            $quantite = Decimal::abs($operation->quantite() ?? new Number(0));
            $soldes[$jour] = ($soldes[$jour] ?? new Number(0))->add($quantite->mul($sens));
            $dates[$jour] = $operation->date;
        }

        ksort($soldes);
        $premier = array_find_key($soldes, static fn (Number $solde): bool => QuantiteDetenue::manqueDesActions($solde));

        return null === $premier ? null : $dates[$premier];
    }
}
