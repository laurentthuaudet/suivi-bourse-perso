<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ligne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ligne>
 */
class LigneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ligne::class);
    }

    /**
     * @param list<string> $isins
     *
     * @return array<string, Ligne> lignes indexées par code ISIN
     */
    public function parIsin(array $isins): array
    {
        if ([] === $isins) {
            return [];
        }

        $parIsin = [];
        foreach ($this->findBy(['isin' => $isins]) as $ligne) {
            $parIsin[$ligne->isin] = $ligne;
        }

        return $parIsin;
    }

    /**
     * @return list<Ligne>
     */
    public function toutes(): array
    {
        return $this->findBy([], ['id' => 'ASC']);
    }
}
