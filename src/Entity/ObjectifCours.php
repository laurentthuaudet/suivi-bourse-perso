<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ObjectifCoursRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Objectifs de cours d'une ligne détenue et coche « N/A » (RG-144, RG-147), dans la devise du cours de la ligne.
 * Une rangée n'existe que si elle porte quelque chose. Supprimée avec sa ligne par la base (`ON DELETE CASCADE`) et,
 * quand la ligne n'est plus détenue, par `NettoyageObjectifs` (RG-153).
 */
#[ORM\Entity(repositoryClass: ObjectifCoursRepository::class)]
class ObjectifCours
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 4, nullable: true)]
    private ?string $bas = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 4, nullable: true)]
    private ?string $central = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 4, nullable: true)]
    private ?string $haut = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $nonApplicable = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
        public private(set) Ligne $ligne,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function definir(?Number $bas, ?Number $central, ?Number $haut, bool $nonApplicable): void
    {
        $this->bas = $bas?->round(4)->value;
        $this->central = $central?->round(4)->value;
        $this->haut = $haut?->round(4)->value;
        $this->nonApplicable = $nonApplicable;
    }

    public function bas(): ?Number
    {
        return null === $this->bas ? null : new Number($this->bas);
    }

    public function central(): ?Number
    {
        return null === $this->central ? null : new Number($this->central);
    }

    public function haut(): ?Number
    {
        return null === $this->haut ? null : new Number($this->haut);
    }

    public function nonApplicable(): bool
    {
        return $this->nonApplicable;
    }

    /**
     * Une rangée vide (aucun objectif, coche décochée) n'est pas conservée.
     */
    public function estVide(): bool
    {
        return null === $this->bas && null === $this->central && null === $this->haut && !$this->nonApplicable;
    }
}
