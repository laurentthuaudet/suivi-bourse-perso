<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ActionsRecues;
use App\Entity\Import;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActionsRecues>
 */
class ActionsRecuesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActionsRecues::class);
    }

    /**
     * @return list<int> identifiants des titres qui ont reçu des actions d'une scission de l'import
     */
    public function idsTitresRecusDeLImport(Import $import): array
    {
        $ids = $this->getEntityManager()
            ->createQuery('SELECT DISTINCT IDENTITY(r.ligne) FROM '.ActionsRecues::class.' r JOIN r.operation o WHERE o.import = :import')
            ->setParameter('import', $import)
            ->getSingleColumnResult();

        $entiers = array_values(array_filter($ids, is_int(...)));

        return \count($entiers) === \count($ids) ? $entiers : throw new \UnexpectedValueException('Identifiant de ligne illisible.');
    }

    /**
     * Toutes les actions reçues, dans l'ordre de leur saisie, avec leur événement, son titre et le titre reçu, en une requête ; relues en
     * base même si déjà en mémoire.
     *
     * @return list<ActionsRecues>
     */
    public function toutes(): array
    {
        $resultat = $this->getEntityManager()
            ->createQuery('SELECT r, o, t, l FROM '.ActionsRecues::class.' r JOIN r.operation o JOIN o.ligne t JOIN r.ligne l ORDER BY r.id ASC')
            ->setHint(Query::HINT_REFRESH, true)
            ->toIterable();

        $receptions = [];
        foreach ($resultat as $reception) {
            $receptions[] = $reception instanceof ActionsRecues ? $reception : throw new \UnexpectedValueException('Actions reçues illisibles.');
        }

        return $receptions;
    }
}
