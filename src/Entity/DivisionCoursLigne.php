<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Division d'actions publiée par la source des cours pour une ligne (RG-190), avec son numérateur et son dénominateur. Jamais hydratée :
 * l'écriture et la lecture passent par CoursLigneRepository, en SQL ; elle disparaît avec sa ligne (RG-32, RG-37). La contrainte
 * CHECK (numerateur > 0 AND denominateur > 0) n'existe que dans la migration : le mapping Doctrine ne sait pas la décrire.
 */
#[ORM\Entity]
#[ORM\Table(name: 'division_cours_ligne')]
class DivisionCoursLigne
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
        public readonly string $numerateur,
        #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 6)]
        public readonly string $denominateur,
    ) {
    }
}
