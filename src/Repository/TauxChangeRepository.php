<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TauxChange;
use App\Portefeuille\Performance\SerieJournaliere;
use BcMath\Number;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Taux de change quotidiens de la BCE (RG-184), en SQL direct : aucune entité hydratée.
 *
 * @extends ServiceEntityRepository<TauxChange>
 */
class TauxChangeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TauxChange::class);
    }

    /**
     * Conserve les taux d'une devise, un taux déjà conservé pour un jour étant remplacé.
     *
     * @param array<string, Number> $taux devise pour 1 euro, par jour « AAAA-MM-JJ »
     */
    public function remplacer(string $devise, array $taux): void
    {
        if ([] === $taux) {
            return;
        }

        $lignes = [];
        foreach ($taux as $jour => $valeur) {
            $lignes[] = ['jour' => $jour, 'taux' => $valeur->round(8)->value];
        }

        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO taux_change (devise, jour, taux)
            SELECT :devise, t.jour, t.taux FROM json_to_recordset(CAST(:taux AS json)) AS t(jour date, taux numeric(18, 8))
            ON CONFLICT (devise, jour) DO UPDATE SET taux = EXCLUDED.taux',
            ['devise' => $devise, 'taux' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        );
    }

    /**
     * Premier et dernier jour conservés de chaque devise.
     *
     * @return array<string, array{\DateTimeImmutable, \DateTimeImmutable}> par devise
     */
    public function bornes(): array
    {
        $bornes = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT devise, MIN(jour), MAX(jour) FROM taux_change GROUP BY devise') as [$devise, $premier, $dernier]) {
            if (!\is_string($devise) || !\is_string($premier) || !\is_string($dernier)) {
                throw new \UnexpectedValueException('Taux de change illisible.');
            }
            $bornes[$devise] = [new \DateTimeImmutable($premier), new \DateTimeImmutable($dernier)];
        }

        return $bornes;
    }

    /**
     * Pour chaque devise demandée, le seul taux retenu à chacun des jours demandés (le sien ou le dernier publié avant, RG-184), toutes
     * devises en une requête. Une devise sans taux à aucun de ses jours n'a pas d'entrée.
     *
     * @param non-empty-array<string, non-empty-list<string>> $demandes jours « AAAA-MM-JJ » par devise
     *
     * @return array<string, SerieJournaliere> par devise
     */
    public function auxJours(array $demandes): array
    {
        $lignes = [];
        foreach ($demandes as $devise => $jours) {
            foreach ($jours as $jour) {
                $lignes[] = ['devise' => $devise, 'jour' => $jour];
            }
        }

        $taux = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric(
            'SELECT d.devise, t.jour, t.taux
            FROM json_to_recordset(CAST(:demandes AS json)) AS d(devise varchar(3), jour date)
            CROSS JOIN LATERAL (SELECT jour, taux FROM taux_change WHERE devise = d.devise AND jour <= d.jour ORDER BY jour DESC LIMIT 1) t',
            ['demandes' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        ) as [$devise, $jour, $valeur]) {
            if (!\is_string($devise) || !\is_string($jour) || !\is_string($valeur) || !is_numeric($valeur)) {
                throw new \UnexpectedValueException('Taux de change illisible.');
            }
            $taux[$devise][$jour] = new Number($valeur);
        }

        $series = [];
        foreach ($taux as $devise => $parJour) {
            ksort($parJour);
            $series[$devise] = new SerieJournaliere(array_keys($parJour), array_values($parJour));
        }

        return $series;
    }

    /**
     * Taux conservés d'une devise, triés par jour.
     */
    public function serie(string $devise): SerieJournaliere
    {
        $jours = [];
        $taux = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT jour, taux FROM taux_change WHERE devise = :devise ORDER BY jour', ['devise' => $devise]) as [$jour, $valeur]) {
            if (!\is_string($jour) || !\is_string($valeur) || !is_numeric($valeur)) {
                throw new \UnexpectedValueException('Taux de change illisible.');
            }
            $jours[] = $jour;
            $taux[] = new Number($valeur);
        }

        return new SerieJournaliere($jours, $taux);
    }
}
