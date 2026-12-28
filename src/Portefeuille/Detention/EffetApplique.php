<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Entity\EffetTitres;
use BcMath\Number;

/**
 * Ce qu'un effet ou un rattachement a fait dans le parcours des quantités.
 */
final readonly class EffetApplique
{
    /**
     * @param Number $avant     quantité détenue juste avant
     * @param Number $apres     nombre d'actions obtenu, à jour (RG-231)
     * @param bool   $aVerifier la quantité d'avant n'est plus celle du jour de la saisie : le nombre saisi a été recalculé en proportion
     */
    public function __construct(
        public EffetTitres $effet,
        public Number $avant,
        public Number $apres,
        public bool $aVerifier,
    ) {
    }
}
