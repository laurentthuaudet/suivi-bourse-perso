<?php

declare(strict_types=1);

namespace App\Repository;

use App\Cours\BornesCoursCw8;
use App\Entity\CoursCw8;
use App\Portefeuille\Performance\SerieCw8;
use BcMath\Number;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CoursCw8>
 */
class CoursCw8Repository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CoursCw8::class);
    }

    /**
     * Conserve les cours, un cours déjà conservé pour un jour étant remplacé (RG-106) : une seule requête, atomique, sans passer par l'ORM.
     * La clôture est arrondie à 4 décimales, ce qui élimine le bruit des flottants simple précision de la source.
     *
     * @param array<string, Number> $cours clôture par jour « AAAA-MM-JJ »
     */
    public function remplacer(array $cours): void
    {
        if ([] === $cours) {
            return;
        }

        $lignes = [];
        foreach ($cours as $jour => $cloture) {
            $lignes[] = ['jour' => $jour, 'cloture' => $cloture->round(4)->value];
        }

        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO cours_cw8 (jour, cloture)
            SELECT c.jour, c.cloture FROM json_to_recordset(CAST(:cours AS json)) AS c(jour date, cloture numeric(14, 4))
            ON CONFLICT (jour) DO UPDATE SET cloture = EXCLUDED.cloture',
            ['cours' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        );
    }

    /**
     * Tous les cours conservés, triés par jour, en une requête et sans hydrater d'entités.
     */
    public function serie(): SerieCw8
    {
        $jours = [];
        $clotures = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT jour, cloture FROM cours_cw8 ORDER BY jour') as [$jour, $cloture]) {
            if (!\is_string($jour) || !\is_string($cloture) || !is_numeric($cloture)) {
                throw new \UnexpectedValueException('Cours du CW8 illisible.');
            }
            $jours[] = $jour;
            $clotures[] = new Number($cloture);
        }

        return new SerieCw8($jours, $clotures);
    }

    /**
     * Dernier jour pour lequel un cours est conservé (RG-107).
     */
    public function dernierJour(): ?\DateTimeImmutable
    {
        $jour = $this->getEntityManager()->getConnection()->fetchOne('SELECT MAX(jour) FROM cours_cw8');

        return \is_string($jour) ? new \DateTimeImmutable($jour) : null;
    }

    /**
     * Plus ancien jour, dernier jour et cours du dernier jour conservés (RG-106, RG-158, RG-160) ; `null` sans aucun cours.
     */
    public function bornes(): ?BornesCoursCw8
    {
        $ligne = $this->getEntityManager()->getConnection()->fetchNumeric('SELECT (SELECT MIN(jour) FROM cours_cw8), jour, cloture FROM cours_cw8 ORDER BY jour DESC LIMIT 1');
        if (false === $ligne) {
            return null;
        }

        [$plusAncien, $dernier, $cloture] = $ligne;
        if (!\is_string($plusAncien) || !\is_string($dernier) || !\is_string($cloture) || !is_numeric($cloture)) {
            throw new \UnexpectedValueException('Cours du CW8 illisible.');
        }

        return new BornesCoursCw8(new \DateTimeImmutable($plusAncien), new \DateTimeImmutable($dernier), new Number($cloture));
    }
}
