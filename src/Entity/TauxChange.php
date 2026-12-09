<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Taux de change de référence de la BCE d'un jour, en devise pour 1 euro (RG-184). Jamais hydraté : l'écriture et la lecture passent
 * par TauxChangeRepository, en SQL.
 */
#[ORM\Entity]
#[ORM\Table(name: 'taux_change')]
class TauxChange
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 3)]
        public readonly string $devise,
        #[ORM\Id]
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public readonly \DateTimeImmutable $jour,
        #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8)]
        public readonly string $taux,
    ) {
    }
}
