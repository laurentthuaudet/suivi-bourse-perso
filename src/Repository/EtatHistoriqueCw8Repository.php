<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EtatHistoriqueCw8;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EtatHistoriqueCw8>
 */
class EtatHistoriqueCw8Repository extends ServiceEntityRepository
{
    public const int ID = 1;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EtatHistoriqueCw8::class);
    }

    /**
     * Jour (de Paris) du dernier rechargement complet réussi ; `null` s'il n'a jamais eu lieu (RG-159).
     */
    public function dernierRechargementComplet(): ?\DateTimeImmutable
    {
        $jour = $this->getEntityManager()->getConnection()->fetchOne('SELECT dernier_rechargement_complet FROM etat_historique_cw8 WHERE id = :id', ['id' => self::ID]);

        return \is_string($jour) ? new \DateTimeImmutable($jour) : null;
    }

    /**
     * Retient le jour du dernier rechargement complet : une requête, utilisable dans la transaction qui écrit les cours.
     */
    public function dater(\DateTimeImmutable $jour): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO etat_historique_cw8 (id, dernier_rechargement_complet) VALUES (:id, :jour)
            ON CONFLICT (id) DO UPDATE SET dernier_rechargement_complet = EXCLUDED.dernier_rechargement_complet',
            ['id' => self::ID, 'jour' => $jour->format('Y-m-d')],
        );
    }
}
