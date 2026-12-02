<?php

declare(strict_types=1);

namespace App\Import;

use App\Decimal\Decimal;
use BcMath\Number;

/**
 * Flux d'un transfert entrant : quantité × cours, converti en euros hors zone euro, négatif (RG-07, D2).
 */
final class MontantTransfert
{
    private const int ECHELLE_INTERMEDIAIRE = 12;

    /**
     * @param ?Number $taux unités de devise pour 1 euro ; null pour un cours en euros
     */
    public static function calculer(Number $quantite, Number $cours, ?Number $taux): Number
    {
        $valeur = Decimal::abs($quantite->mul($cours));
        if (null !== $taux) {
            $valeur = $valeur->div($taux, self::ECHELLE_INTERMEDIAIRE);
        }

        return new Number(0)->sub($valeur->round(2));
    }
}
