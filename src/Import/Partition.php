<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Les opérations d'un fichier, réparties entre celles à importer et celles ignorées parce que déjà présentes (RG-04, RG-134).
 */
final readonly class Partition
{
    /**
     * @param list<OperationLue> $nouvelles dans l'ordre du fichier
     * @param list<OperationLue> $ignorees  dans l'ordre du fichier
     */
    public function __construct(
        public array $nouvelles,
        public array $ignorees,
    ) {
    }
}
