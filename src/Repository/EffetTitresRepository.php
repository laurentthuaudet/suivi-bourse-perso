<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EffetTitres;
use App\Entity\Import;
use App\Entity\Operation;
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

    public function existePourEvenement(Operation $evenement): bool
    {
        return $this->count(['operation' => $evenement]) > 0;
    }

    /**
     * Saisies que la suppression d'un import emportera (RG-31, RG-240), chacune comptée une fois : les marques « traité » de ses événements,
     * les effets de ses événements, et tout rattachement dont un des titres n'aura plus aucune opération.
     */
    public function nombreSupprimesAvecLImport(Import $import): int
    {
        $sansAutreOperation = 'NOT EXISTS (SELECT 1 FROM operation a WHERE a.ligne_id = e.%s AND a.import_id <> :import)';
        $nombre = $this->getEntityManager()->getConnection()->fetchOne(
            \sprintf(
                'SELECT (SELECT COUNT(*) FROM operation WHERE import_id = :import AND evenement_traite)
                    + (SELECT COUNT(*) FROM effet_titres e LEFT JOIN operation o ON o.id = e.operation_id
                        WHERE o.import_id = :import OR %s OR (e.ligne_cible_id IS NOT NULL AND %s))',
                \sprintf($sansAutreOperation, 'ligne_id'),
                \sprintf($sansAutreOperation, 'ligne_cible_id'),
            ),
            ['import' => $import->getId()],
        );

        return is_numeric($nombre) ? (int) $nombre : throw new \UnexpectedValueException('Nombre d\'effets illisible.');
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
