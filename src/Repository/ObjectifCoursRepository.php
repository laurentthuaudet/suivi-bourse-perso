<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ObjectifCours;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ObjectifCours>
 */
class ObjectifCoursRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ObjectifCours::class);
    }

    /**
     * Objectifs enregistrés, indexés par identifiant de ligne ; relus en base, jamais pris dans l'état de l'`EntityManager` (RG-152).
     *
     * @return array<int, ObjectifCours>
     */
    public function parLigne(): array
    {
        $parLigne = [];
        $objectifs = $this->createQueryBuilder('o')->addSelect('l')->join('o.ligne', 'l')->getQuery()->setHint(Query::HINT_REFRESH, true)->toIterable();
        foreach ($objectifs as $objectif) {
            if (!$objectif instanceof ObjectifCours) {
                throw new \UnexpectedValueException('Objectif illisible.');
            }
            $parLigne[$objectif->ligne->getId() ?? throw new \LogicException('Ligne non enregistrée.')] = $objectif;
        }

        return $parLigne;
    }

    /**
     * @return list<int> identifiants des lignes qui ont une rangée d'objectifs (scalaires, sans entité)
     */
    public function idsLignes(): array
    {
        $ids = $this->getEntityManager()->createQuery('SELECT IDENTITY(o.ligne) FROM '.ObjectifCours::class.' o')->getSingleColumnResult();

        return array_values(array_map(static fn (mixed $id): int => \is_int($id) || \is_string($id) ? (int) $id : throw new \UnexpectedValueException('Identifiant de ligne illisible.'), $ids));
    }

    /**
     * Supprime les objectifs des lignes données (RG-153) ; renvoie leur nombre.
     *
     * @param list<int> $idsLignes
     */
    public function supprimerDesLignes(array $idsLignes): int
    {
        if ([] === $idsLignes) {
            return 0;
        }

        $supprimes = $this->getEntityManager()->createQuery('DELETE '.ObjectifCours::class.' o WHERE IDENTITY(o.ligne) IN (:ids)')
            ->setParameter('ids', $idsLignes)
            ->execute();

        return \is_int($supprimes) ? $supprimes : throw new \UnexpectedValueException('Nombre d\'objectifs supprimés illisible.');
    }
}
