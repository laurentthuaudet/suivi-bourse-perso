<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Import;
use App\Entity\OperationIgnoree;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OperationIgnoree>
 */
class OperationIgnoreeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OperationIgnoree::class);
    }

    /**
     * Opérations ignorées par un import, par date croissante puis dans l'ordre du fichier (RG-134).
     *
     * @return list<OperationIgnoree>
     */
    public function deLImport(Import $import): array
    {
        return $this->findBy(['import' => $import], ['date' => 'ASC', 'ligneFichier' => 'ASC']);
    }

    /**
     * Enregistre les opérations ignorées d'un lot par une seule requête, hors de l'ORM, comme OperationRepository::inserer() (RG-134).
     * L'import des opérations doit déjà être enregistré.
     *
     * @param list<OperationIgnoree> $ignorees au plus OperationRepository::TAILLE_LOT opérations
     */
    public function inserer(array $ignorees): void
    {
        if ([] === $ignorees) {
            return;
        }

        $lignes = [];
        foreach ($ignorees as $ignoree) {
            $lignes[] = [
                'import_id' => $ignoree->import->getId(),
                'ligne_fichier' => $ignoree->ligneFichier,
                'type' => $ignoree->type->value,
                'date' => $ignoree->date->format('Y-m-d'),
                'isin' => $ignoree->isin,
                'instrument' => $ignoree->instrument,
                'quantite' => $ignoree->quantite()?->value,
                'montant_eur' => $ignoree->montantEur()?->value,
            ];
        }

        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO operation_ignoree (import_id, ligne_fichier, type, date, isin, instrument, quantite, montant_eur)
            SELECT o.import_id, o.ligne_fichier, o.type, o.date, o.isin, o.instrument, o.quantite, o.montant_eur
            FROM json_to_recordset(CAST(:ignorees AS json)) AS o(
                import_id integer, ligne_fichier integer, type varchar(20), date date, isin varchar(12), instrument varchar(255),
                quantite numeric(18, 6), montant_eur numeric(14, 2)
            )
            ORDER BY o.ligne_fichier',
            ['ignorees' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        );
    }
}
