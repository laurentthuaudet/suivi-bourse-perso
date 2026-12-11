<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ligne>
 */
class LigneRepository extends ServiceEntityRepository
{
    /** Codes ISIN par requête : PostgreSQL accepte 65 535 paramètres au plus. */
    private const int PAQUET_ISIN = 10_000;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ligne::class);
    }

    /**
     * @param list<string> $isins
     * @param positive-int $taillePaquet
     *
     * @return array<string, Ligne> lignes indexées par code ISIN
     */
    public function parIsin(array $isins, int $taillePaquet = self::PAQUET_ISIN): array
    {
        $parIsin = [];
        foreach (array_chunk($isins, $taillePaquet) as $paquet) {
            foreach ($this->findBy(['isin' => $paquet]) as $ligne) {
                $parIsin[$ligne->isin] = $ligne;
            }
        }

        return $parIsin;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Ligne>
     */
    public function parIds(array $ids): array
    {
        return [] === $ids ? [] : $this->findBy(['id' => $ids]);
    }

    /**
     * Lignes d'un import qui n'auraient plus aucune opération sans lui (RG-31).
     */
    public function nombreSansAutreOperation(Import $import): int
    {
        return (int) $this->getEntityManager()->createQuery(
            'SELECT COUNT(l.id) FROM '.Ligne::class.' l
            WHERE EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l AND o.import = :import)
            AND NOT EXISTS (SELECT 1 FROM '.Operation::class.' a WHERE a.ligne = l AND a.import != :import)',
        )->setParameter('import', $import)->getSingleScalarResult();
    }

    /**
     * Supprime, parmi les lignes données, celles qui n'ont aucune opération ; renvoie leur nombre (RG-33).
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     *
     * @param list<int> $ids
     */
    public function supprimerSansOperation(array $ids): int
    {
        if ([] === $ids) {
            return 0;
        }

        $supprimees = $this->getEntityManager()->createQuery(
            'DELETE '.Ligne::class.' l WHERE l.id IN (:ids)
            AND NOT EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l)',
        )->setParameter('ids', $ids)->execute();

        return \is_int($supprimees) ? $supprimees : throw new \UnexpectedValueException('Nombre de lignes supprimées illisible.');
    }

    /**
     * @return list<Ligne>
     */
    public function toutes(): array
    {
        return $this->findBy([], ['id' => 'ASC']);
    }
}
