<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Import;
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

    public function nombreDeLImport(Import $import): int
    {
        return $this->count(['import' => $import]);
    }

    /**
     * Divisions d'un import dont le ratio est saisi (RG-31).
     */
    public function nombreRatiosDeLImport(Import $import): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.import = :import')
            ->andWhere('o.ratioDivision IS NOT NULL')
            ->setParameter('import', $import)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<int> identifiants des lignes ayant au moins une opération de l'import
     */
    public function idsLignesDeLImport(Import $import): array
    {
        $ids = $this->getEntityManager()->createQuery(
            'SELECT DISTINCT l.id FROM '.Ligne::class.' l WHERE EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l AND o.import = :import)',
        )->setParameter('import', $import)->getSingleColumnResult();

        $entiers = array_values(array_filter($ids, is_int(...)));

        return \count($entiers) === \count($ids) ? $entiers : throw new \UnexpectedValueException('Identifiant de ligne illisible.');
    }

    /**
     * Supprime les opérations de l'import (leurs ratios avec elles) ; renvoie leur nombre (RG-32).
     */
    public function supprimerDeLImport(Import $import): int
    {
        $supprimees = $this->getEntityManager()->createQuery('DELETE '.Operation::class.' o WHERE o.import = :import')
            ->setParameter('import', $import)
            ->execute();

        return \is_int($supprimees) ? $supprimees : throw new \UnexpectedValueException('Nombre d\'opérations supprimées illisible.');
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
