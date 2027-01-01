<?php

declare(strict_types=1);

namespace App\Portefeuille\Detention;

use App\Entity\Operation;
use BcMath\Number;

/**
 * Un jour du parcours des quantités (opérations, effets, rattachements ou actions reçues) : ses opérations et la quantité détenue de la ligne
 * avant les achats, divisions et effets du jour compris (RG-280), puis après les achats, actions reçues comprises, puis après les ventes.
 */
final readonly class JourDeParcours
{
    /**
     * @param list<Operation> $operations opérations du jour, dans l'ordre reçu ; vide un jour sans opération (rattachement sans événement, actions reçues)
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public array $operations,
        public Number $avantAchats,
        public Number $apresAchats,
        public Number $apresVentes,
    ) {
    }
}
