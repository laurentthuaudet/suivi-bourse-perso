<?php

declare(strict_types=1);

namespace App\Import\Panneau;

use App\Entity\OperationIgnoree;
use App\Portefeuille\Panneau\CasesOperation;
use BcMath\Number;

/**
 * Une ligne de la section « Opérations ignorées » du panneau d'un import : l'opération telle que lue dans le fichier (RG-134).
 */
final readonly class ElementIgnore
{
    public function __construct(
        public \DateTimeImmutable $date,
        public string $instrument,
        public string $isin,
        public string $libelle,
        public ?Number $quantite,
        public ?Number $montant,
    ) {
    }

    /**
     * Libellé de l'opération (« Division d'actions » sans ratio : l'opération n'est rattachée à aucune ligne) et cases vides de RG-25.
     */
    public static function depuisOperation(OperationIgnoree $operation): self
    {
        $cases = CasesOperation::de($operation->type, $operation->quantite(), null, null, $operation->montantEur());

        return new self($operation->date, $operation->instrument, $operation->isin, $operation->type->libelle(), $cases->quantite, $cases->montant);
    }
}
