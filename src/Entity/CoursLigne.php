<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CoursLigneRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cours de clôture quotidien d'une ligne, tel que coté ce jour-là, dans sa devise de cotation (RG-180). Jamais hydraté :
 * l'écriture et la lecture passent par CoursLigneRepository, en SQL ; il disparaît avec sa ligne (RG-32, RG-37).
 */
#[ORM\Entity(repositoryClass: CoursLigneRepository::class)]
#[ORM\Table(name: 'cours_ligne')]
class CoursLigne
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Ligne::class)]
        #[ORM\JoinColumn(name: 'ligne_id', nullable: false, onDelete: 'CASCADE')]
        public readonly Ligne $ligne,
        #[ORM\Id]
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public readonly \DateTimeImmutable $jour,
        #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6)]
        public readonly string $cloture,
    ) {
    }
}
