<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Entity\Operation;
use BcMath\Number;

/**
 * Un jour du parcours des quantités (opérations, effets ou rattachements) : ses opérations et la quantité détenue de la ligne après les
 * achats puis après les ventes.
 */
final readonly class JourDeParcours
{
    /**
     * @param list<Operation> $operations opérations du jour, dans l'ordre reçu ; vide pour un rattachement sans événement ni opération
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public array $operations,
        public Number $apresAchats,
        public Number $apresVentes,
    ) {
    }
}
