<?php

declare(strict_types=1);

namespace App\Import;

use App\Enum\TypeImport;

/**
 * Un fichier lu et validé, prêt à être trié puis enregistré (RG-54).
 */
final class FichierLu
{
    public private(set) ?\DateTimeImmutable $plusRecente = null;
    public private(set) ?\DateTimeImmutable $plusAncienne = null;
    public private(set) int $nbOperations;

    /**
     * @param list<OperationLue> $operations
     */
    public function __construct(
        public readonly string $chemin,
        public readonly string $nom,
        public readonly TypeImport $type,
        public private(set) array $operations,
    ) {
        $this->nbOperations = \count($operations);
        foreach ($operations as $operation) {
            if (null === $this->plusRecente || $operation->date > $this->plusRecente) {
                $this->plusRecente = $operation->date;
            }
            if (null === $this->plusAncienne || $operation->date < $this->plusAncienne) {
                $this->plusAncienne = $operation->date;
            }
        }
    }

    /**
     * Libère la mémoire des opérations d'un fichier une fois enregistré.
     */
    public function liberer(): void
    {
        $this->operations = [];
    }
}
