<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CoursCw8Repository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cours de clôture quotidien du CW8 (RG-106) : un cours par jour. L'écriture passe par CoursCw8Repository::remplacer(), jamais par l'ORM.
 */
#[ORM\Entity(repositoryClass: CoursCw8Repository::class)]
#[ORM\Table(name: 'cours_cw8')]
#[ORM\UniqueConstraint(name: 'uniq_cours_cw8_jour', columns: ['jour'])]
class CoursCw8
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public readonly \DateTimeImmutable $jour,
        #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
        public readonly string $cloture,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
