<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EtatHistoriqueLigneRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * État de l'historique des cours d'une ligne : devise de cotation, jour du dernier rechargement complet (RG-182), dernier jour couvert
 * (RG-180) et jour de la dernière demande sans résultat (RG-186). Jamais hydraté : l'écriture passe par EtatHistoriqueLigneRepository ;
 * il disparaît avec sa ligne (RG-32, RG-37).
 */
#[ORM\Entity(repositoryClass: EtatHistoriqueLigneRepository::class)]
#[ORM\Table(name: 'etat_historique_ligne')]
class EtatHistoriqueLigne
{
    #[ORM\Column(length: 3, nullable: true)]
    private ?string $devise = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dernierRechargementComplet = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $couvertJusquAu = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $sansResultatLe = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Ligne::class)]
        #[ORM\JoinColumn(name: 'ligne_id', nullable: false, onDelete: 'CASCADE')]
        public readonly Ligne $ligne,
    ) {
    }
}
