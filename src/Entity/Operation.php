<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TypeOperation;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une opération importée, rattachée à une ligne (RG-05).
 */
#[ORM\Entity(repositoryClass: OperationRepository::class)]
#[ORM\Index(name: 'idx_operation_ligne_date', columns: ['ligne_id', 'date'])]
class Operation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $quantite;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $cours;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2, nullable: true)]
    private ?string $montantEur;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 8, nullable: true)]
    private ?string $tauxChange;

    /** @var numeric-string|null */
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $ratioDivision = null;

    /**
     * Exclue du calcul (RG-93) : écrite par OperationRepository::definirExclusion(), jamais par l'entité.
     */
    #[ORM\Column(options: ['default' => false])]
    public private(set) bool $exclueDuCalcul = false;

    /**
     * Événement de titres marqué comme traité (RG-232) : écrit par une requête d'état cible, jamais par l'entité.
     */
    #[ORM\Column(options: ['default' => false])]
    public private(set) bool $evenementTraite = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public private(set) Ligne $ligne,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public private(set) Import $import,
        #[ORM\Column]
        public private(set) int $ligneFichier,
        #[ORM\Column(length: 20, enumType: TypeOperation::class)]
        public private(set) TypeOperation $type,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public private(set) \DateTimeImmutable $date,
        #[ORM\Column(length: 32, unique: true, nullable: true)]
        public private(set) ?string $idCourtier,
        ?Number $quantite,
        ?Number $cours,
        #[ORM\Column(length: 3, nullable: true)]
        public private(set) ?string $deviseCours,
        ?Number $montantEur,
        ?Number $tauxChange,
    ) {
        $this->quantite = $quantite?->round(6)->value;
        $this->cours = $cours?->round(6)->value;
        $this->montantEur = $montantEur?->round(2)->value;
        $this->tauxChange = $tauxChange?->round(8)->value;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function quantite(): ?Number
    {
        return null === $this->quantite ? null : new Number($this->quantite);
    }

    public function cours(): ?Number
    {
        return null === $this->cours ? null : new Number($this->cours);
    }

    public function montantEur(): ?Number
    {
        return null === $this->montantEur ? null : new Number($this->montantEur);
    }

    public function tauxChange(): ?Number
    {
        return null === $this->tauxChange ? null : new Number($this->tauxChange);
    }

    public function ratioDivision(): ?Number
    {
        return null === $this->ratioDivision ? null : new Number($this->ratioDivision);
    }

    /**
     * Saisit, modifie ou efface (null) le ratio d'une division d'actions (RG-24).
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     */
    public function definirRatio(?Number $ratio): void
    {
        if (TypeOperation::Division !== $this->type) {
            throw new \LogicException('Seule une division d\'actions porte un ratio.');
        }

        $this->ratioDivision = $ratio?->round(6)->value;
    }
}
