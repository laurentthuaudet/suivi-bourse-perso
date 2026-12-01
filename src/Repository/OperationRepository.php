<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Operation>
 */
class OperationRepository extends ServiceEntityRepository
{
    /** Ordre chronologique, puis ordre du fichier (RG-09, RG-14). */
    private const array ORDRE = ['date' => 'ASC', 'import' => 'ASC', 'ligneFichier' => 'ASC'];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Operation::class);
    }

    /**
     * Toutes les opérations, triées ; leurs lignes sont déjà chargées par la liste (D9).
     *
     * @return list<Operation>
     */
    public function toutesTriees(): array
    {
        return $this->findBy([], self::ORDRE);
    }

    /**
     * @return list<Operation>
     */
    public function deLaLigne(Ligne $ligne): array
    {
        return $this->findBy(['ligne' => $ligne], self::ORDRE);
    }

    /**
     * ID d'opération du courtier déjà importés parmi ceux donnés (RG-04).
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    public function idsCourtierExistants(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $existants = [];
        foreach ($this->findBy(['idCourtier' => $ids]) as $operation) {
            if (null !== $operation->idCourtier) {
                $existants[] = $operation->idCourtier;
            }
        }

        return $existants;
    }

    /**
     * Opérations sur titres déjà importées pour les lignes données (RG-04).
     *
     * @param list<Ligne> $lignes
     *
     * @return list<Operation>
     */
    public function operationsSurTitres(array $lignes): array
    {
        if ([] === $lignes) {
            return [];
        }

        return $this->findBy(['ligne' => $lignes, 'type' => [TypeOperation::Dividende, TypeOperation::Division]]);
    }
}
