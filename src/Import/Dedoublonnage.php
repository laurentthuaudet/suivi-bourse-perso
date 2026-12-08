<?php

declare(strict_types=1);

namespace App\Import;

use App\Enum\TypeOperation;
use App\Repository\OperationRepository;

/**
 * Sépare les opérations d'un fichier en nouvelles et ignorées (RG-04) ; une opération ignorée est rangée à part, jamais perdue (RG-134).
 */
final readonly class Dedoublonnage
{
    public function __construct(private OperationRepository $operations)
    {
    }

    /**
     * Export « Opérations » : une opération est ignorée si son ID d'opération est déjà importé, plus haut dans le fichier
     * ou dans un fichier précédent de l'envoi (RG-04, RG-54).
     *
     * @param list<OperationLue> $operations
     */
    public function operations(array $operations): Partition
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (OperationLue $o): ?string => $o->idCourtier, $operations), static fn (?string $id): bool => null !== $id)));
        $connus = array_fill_keys($this->operations->idsCourtierExistants($ids), true);

        $nouvelles = [];
        $ignorees = [];
        foreach ($operations as $operation) {
            if (null !== $operation->idCourtier) {
                if (isset($connus[$operation->idCourtier])) {
                    $ignorees[] = $operation;
                    continue;
                }
                $connus[$operation->idCourtier] = true;
            }
            $nouvelles[] = $operation;
        }

        return new Partition($nouvelles, $ignorees);
    }

    /**
     * Export « Opérations sur titres » : les opérations en surnombre par rapport aux opérations identiques déjà importées sont nouvelles,
     * les autres ignorées (RG-04).
     *
     * @param list<OperationLue> $operations
     */
    public function operationsSurTitres(array $operations): Partition
    {
        $isins = array_values(array_unique(array_map(static fn (OperationLue $o): string => $o->isin, $operations)));
        $dejaImportees = [];
        foreach ($this->operations->operationsSurTitres($isins) as $existante) {
            $cle = OperationLue::cle($existante['date'], $existante['isin'], TypeOperation::from($existante['type']), $existante['montant']);
            $dejaImportees[$cle] = ($dejaImportees[$cle] ?? 0) + $existante['nombre'];
        }

        $nouvelles = [];
        $ignorees = [];
        foreach ($operations as $operation) {
            $cle = $operation->cleOperationSurTitres();
            if (($dejaImportees[$cle] ?? 0) > 0) {
                --$dejaImportees[$cle];
                $ignorees[] = $operation;
                continue;
            }
            $nouvelles[] = $operation;
        }

        return new Partition($nouvelles, $ignorees);
    }
}
