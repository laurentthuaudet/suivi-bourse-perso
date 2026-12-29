<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ActionsRecues;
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
     * Lignes que la suppression de l'import supprimera (RG-31, RG-33) : elles ont une opération ou des actions reçues de cet import, et
     * aucune d'un autre.
     *
     * @return list<int>
     */
    public function idsSupprimesAvecLImport(Import $import): array
    {
        $recues = 'SELECT 1 FROM '.ActionsRecues::class.' %1$s JOIN %1$s.operation %1$se WHERE %1$s.ligne = l AND %1$se.import %2$s :import';
        $ids = $this->getEntityManager()->createQuery(
            'SELECT l.id FROM '.Ligne::class.' l
            WHERE (EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l AND o.import = :import)
                OR EXISTS ('.\sprintf($recues, 'r', '=').'))
            AND NOT EXISTS (SELECT 1 FROM '.Operation::class.' a WHERE a.ligne = l AND a.import != :import)
            AND NOT EXISTS ('.\sprintf($recues, 's', '!=').')',
        )->setParameter('import', $import)->getSingleColumnResult();

        $entiers = array_values(array_filter($ids, is_int(...)));

        return \count($entiers) === \count($ids) ? $entiers : throw new \UnexpectedValueException('Identifiant de ligne illisible.');
    }

    /**
     * Supprime, parmi les lignes données, celles qui n'ont ni opération ni action reçue ; renvoie leur nombre (RG-33, RG-258).
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     *
     * @param list<int> $ids
     */
    public function supprimerVides(array $ids): int
    {
        if ([] === $ids) {
            return 0;
        }

        $supprimees = $this->getEntityManager()->createQuery(
            'DELETE '.Ligne::class.' l WHERE l.id IN (:ids)
            AND NOT EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l)
            AND NOT EXISTS (SELECT 1 FROM '.ActionsRecues::class.' r WHERE r.ligne = l)',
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
