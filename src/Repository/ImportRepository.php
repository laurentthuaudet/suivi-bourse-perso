<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Import;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Import>
 */
class ImportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Import::class);
    }

    /**
     * Du plus récent au plus ancien : date d'import, puis identifiant (RG-30).
     *
     * @return list<Import>
     */
    public function duPlusRecentAuPlusAncien(): array
    {
        return $this->findBy([], ['importeLe' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Un import plus récent du même export a-t-il ignoré au moins une opération ? (RG-34).
     */
    public function aUnPlusRecentAvecDesIgnorees(Import $import): bool
    {
        $nombre = $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->where('i.type = :type')
            ->andWhere('i.nbIgnorees > 0')
            ->andWhere('i.importeLe > :le OR (i.importeLe = :le AND i.id > :id)')
            ->setParameter('type', $import->type)
            ->setParameter('le', $import->importeLe)
            ->setParameter('id', $import->getId())
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $nombre > 0;
    }
}
