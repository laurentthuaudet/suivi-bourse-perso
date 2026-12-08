<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TypeOperation;
use App\Repository\OperationIgnoreeRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une opération d'un fichier ignorée parce que déjà présente (RG-04), telle que lue dans le fichier (RG-134).
 * Elle décrit le fichier, pas une ligne : aucun lien vers une ligne ni vers l'opération déjà présente.
 * Supprimée avec son import par la base (`ON DELETE CASCADE`, RG-32) ; jamais lue par la déduplication.
 */
#[ORM\Entity(repositoryClass: OperationIgnoreeRepository::class)]
class OperationIgnoree
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $quantite;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2, nullable: true)]
    private ?string $montantEur;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Import $import,
        #[ORM\Column]
        public private(set) int $ligneFichier,
        #[ORM\Column(length: 20, enumType: TypeOperation::class)]
        public private(set) TypeOperation $type,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public private(set) \DateTimeImmutable $date,
        #[ORM\Column(length: 12)]
        public private(set) string $isin,
        #[ORM\Column(length: 255)]
        public private(set) string $instrument,
        ?Number $quantite,
        ?Number $montantEur,
    ) {
        $this->quantite = $quantite?->round(6)->value;
        $this->montantEur = $montantEur?->round(2)->value;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function quantite(): ?Number
    {
        return null === $this->quantite ? null : new Number($this->quantite);
    }

    public function montantEur(): ?Number
    {
        return null === $this->montantEur ? null : new Number($this->montantEur);
    }
}
