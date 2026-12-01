<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TypeImport;
use App\Repository\ImportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal d'un fichier importé (RG-04) ; fixe l'ordre « du fichier » des opérations (RG-14).
 */
#[ORM\Entity(repositoryClass: ImportRepository::class)]
class Import
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    public private(set) int $nbImportees = 0;

    #[ORM\Column]
    public private(set) int $nbIgnorees = 0;

    public function __construct(
        #[ORM\Column(length: 30, enumType: TypeImport::class)]
        public private(set) TypeImport $type,
        #[ORM\Column(length: 255)]
        public private(set) string $nomFichier,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        public private(set) \DateTimeImmutable $importeLe,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function consigner(int $nbImportees, int $nbIgnorees): void
    {
        $this->nbImportees = $nbImportees;
        $this->nbIgnorees = $nbIgnorees;
    }
}
