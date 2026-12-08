<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EtatHistoriqueCw8Repository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * État de l'historique du CW8 (RG-159) : une seule rangée, qui conserve le jour du dernier rechargement complet réussi.
 * L'écriture passe par EtatHistoriqueCw8Repository::dater(), jamais par l'ORM.
 */
#[ORM\Entity(repositoryClass: EtatHistoriqueCw8Repository::class)]
#[ORM\Table(name: 'etat_historique_cw8')]
class EtatHistoriqueCw8
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id = EtatHistoriqueCw8Repository::ID;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dernierRechargementComplet = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getDernierRechargementComplet(): ?\DateTimeImmutable
    {
        return $this->dernierRechargementComplet;
    }
}
