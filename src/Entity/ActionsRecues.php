<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ActionsRecuesRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Actions d'un titre reçues lors d'une scission (RG-252) ou d'une émission d'actions gratuites (RG-266) : elles s'ajoutent à sa quantité détenue à la date de l'événement, sans flux
 * (RG-255, RG-256). Le titre reçu peut être celui de l'événement.
 *
 * L'unicité de l'événement et le contrôle de la quantité sont garantis en base. La clé vers le titre reçu n'a pas de cascade : supprimer un
 * titre qui a encore des actions reçues échoue (RG-33).
 * Aucun côté inverse sur Operation ni sur Ligne.
 */
#[ORM\Entity(repositoryClass: ActionsRecuesRepository::class)]
class ActionsRecues
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var numeric-string */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6)]
    private string $quantite;

    public function __construct(
        #[ORM\OneToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Operation $operation,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public private(set) Ligne $ligne,
        Number $quantite,
    ) {
        $this->quantite = $quantite->round(6)->value;
    }

    /**
     * La saisie est modifiée : titre reçu et nombre (RG-252).
     */
    public function modifier(Ligne $ligne, Number $quantite): void
    {
        $this->ligne = $ligne;
        $this->quantite = $quantite->round(6)->value;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Nombre d'actions reçues.
     */
    public function quantite(): Number
    {
        return new Number($this->quantite);
    }
}
