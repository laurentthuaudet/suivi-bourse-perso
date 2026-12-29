<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EffetTitres;
use App\Entity\Import;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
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
     * Saisies que la suppression d'un import emportera (RG-31, RG-240), chacune comptée une fois : les marques « traité » de ses événements,
     * les actions reçues et les effets de ses événements, et tout rattachement dont un des titres sera supprimé.
     *
     * @param list<int> $idsSupprimes titres que la suppression de l'import supprimera
     */
    public function nombreSupprimesAvecLImport(Import $import, array $idsSupprimes): int
    {
        $nombre = $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT (SELECT COUNT(*) FROM operation WHERE import_id = :import AND evenement_traite)
                + (SELECT COUNT(*) FROM actions_recues r JOIN operation s ON s.id = r.operation_id WHERE s.import_id = :import)
                + (SELECT COUNT(*) FROM effet_titres e LEFT JOIN operation o ON o.id = e.operation_id
                    WHERE o.import_id = :import OR e.ligne_id IN (:supprimes) OR e.ligne_cible_id IN (:supprimes))',
            ['import' => $import->getId(), 'supprimes' => $idsSupprimes],
            ['supprimes' => ArrayParameterType::INTEGER],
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
