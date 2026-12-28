<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EffetTitres;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EffetTitres>
 */
class EffetTitresRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EffetTitres::class);
    }

    /**
     * Tous les effets et rattachements, dans l'ordre de leur saisie, avec leurs titres, en une requête ; relus en base même si déjà en
     * mémoire. Les événements ne sont pas joints : ce sont des références, que la lecture des opérations initialise.
     *
     * @return list<EffetTitres>
     */
    public function tous(): array
    {
        $resultat = $this->getEntityManager()
            ->createQuery('SELECT e, l, c FROM '.EffetTitres::class.' e JOIN e.ligne l LEFT JOIN e.ligneCible c ORDER BY e.id ASC')
            ->setHint(Query::HINT_REFRESH, true)
            ->toIterable();

        $effets = [];
        foreach ($resultat as $effet) {
            $effets[] = $effet instanceof EffetTitres ? $effet : throw new \UnexpectedValueException('Effet d\'un événement de titres illisible.');
        }

        return $effets;
    }
}
