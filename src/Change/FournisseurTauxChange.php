<?php

declare(strict_types=1);

namespace App\Change;

use BcMath\Number;

/**
 * Source en ligne des taux de change de l'euro (RG-07, RG-18).
 */
interface FournisseurTauxChange
{
    /**
     * Taux publié pour le jour donné ou, à défaut, le dernier publié avant (unités de devise pour 1 euro) ;
     * null si aucun taux ne peut être obtenu.
     */
    public function taux(string $devise, \DateTimeImmutable $jour): ?Number;
}
