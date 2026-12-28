<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Entity\Operation;
use BcMath\Number;

/**
 * Un jour d'opérations du parcours des quantités : ses opérations et la quantité détenue après chaque étape de la journée.
 */
final readonly class JourDeParcours
{
    /**
     * @param list<Operation> $operations opérations du jour, dans l'ordre reçu
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public array $operations,
        public Number $apresDivisions,
        public Number $apresAchats,
        public Number $apresVentes,
    ) {
    }
}
