<?php

declare(strict_types=1);

namespace App\Repository;

use App\Cours\BornesCours;
use App\Cours\DivisionPubliee;
use App\Entity\CoursLigne;
use App\Portefeuille\Performance\SerieJournaliere;
use BcMath\Number;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Cours quotidiens des lignes et divisions publiées par la source (RG-180, RG-190), en SQL direct : aucune entité hydratée.
 *
 * @extends ServiceEntityRepository<CoursLigne>
 */
class CoursLigneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CoursLigne::class);
    }

    /**
     * Rechargement complet (RG-182, RG-190) : cours et divisions de la ligne sont effacés puis réinscrits, un jour ou une division
     * absents de la réponse ne sont plus conservés. À appeler dans la transaction qui met à jour l'état.
     *
     * @param array<string, Number> $cours     clôture par jour « AAAA-MM-JJ »
     * @param list<DivisionPubliee> $divisions
     */
    public function remplacerTout(int $ligneId, array $cours, array $divisions): void
    {
        $connexion = $this->getEntityManager()->getConnection();
        $connexion->executeStatement('DELETE FROM cours_ligne WHERE ligne_id = :ligne', ['ligne' => $ligneId]);
        $connexion->executeStatement('DELETE FROM division_cours_ligne WHERE ligne_id = :ligne', ['ligne' => $ligneId]);
        $this->completer($ligneId, $cours, $divisions);
    }

    /**
     * Conserve les cours et divisions, ceux déjà conservés pour un même jour étant remplacés (RG-180, RG-190).
     *
     * @param array<string, Number> $cours
     * @param list<DivisionPubliee> $divisions
     */
    public function completer(int $ligneId, array $cours, array $divisions): void
    {
        $connexion = $this->getEntityManager()->getConnection();

        if ([] !== $cours) {
            $lignes = [];
            foreach ($cours as $jour => $cloture) {
                $lignes[] = ['jour' => $jour, 'cloture' => $cloture->round(6)->value];
            }
            $connexion->executeStatement(
                'INSERT INTO cours_ligne (ligne_id, jour, cloture)
                SELECT :ligne, c.jour, c.cloture FROM json_to_recordset(CAST(:cours AS json)) AS c(jour date, cloture numeric(18, 6))
                ON CONFLICT (ligne_id, jour) DO UPDATE SET cloture = EXCLUDED.cloture',
                ['ligne' => $ligneId, 'cours' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
            );
        }

        foreach ($divisions as $division) {
            $connexion->executeStatement(
                'INSERT INTO division_cours_ligne (ligne_id, jour, numerateur, denominateur) VALUES (:ligne, :jour, :numerateur, :denominateur)
                ON CONFLICT (ligne_id, jour) DO UPDATE SET numerateur = EXCLUDED.numerateur, denominateur = EXCLUDED.denominateur',
                ['ligne' => $ligneId, 'jour' => $division->jour, 'numerateur' => $division->numerateur->round(6)->value, 'denominateur' => $division->denominateur->round(6)->value],
            );
        }
    }

    /**
     * Plus ancien jour, dernier jour et cours du dernier jour conservés de chaque ligne (RG-180 à RG-185).
     *
     * @return array<int, BornesCours> par identifiant de ligne
     */
    public function bornes(): array
    {
        $bornes = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric(
            'SELECT d.ligne_id, d.plus_ancien, c.jour, c.cloture
            FROM (SELECT ligne_id, MIN(jour) AS plus_ancien, MAX(jour) AS dernier FROM cours_ligne GROUP BY ligne_id) d
            JOIN cours_ligne c ON c.ligne_id = d.ligne_id AND c.jour = d.dernier',
        ) as [$ligne, $plusAncien, $dernier, $cloture]) {
            if (!\is_int($ligne) || !\is_string($plusAncien) || !\is_string($dernier) || !\is_string($cloture) || !is_numeric($cloture)) {
                throw new \UnexpectedValueException('Cours de ligne illisible.');
            }
            $bornes[$ligne] = new BornesCours(new \DateTimeImmutable($plusAncien), new \DateTimeImmutable($dernier), new Number($cloture));
        }

        return $bornes;
    }

    /**
     * Tous les cours conservés d'une ligne, triés par jour, en une requête.
     */
    public function serie(int $ligneId): SerieJournaliere
    {
        $jours = [];
        $clotures = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT jour, cloture FROM cours_ligne WHERE ligne_id = :ligne ORDER BY jour', ['ligne' => $ligneId]) as [$jour, $cloture]) {
            if (!\is_string($jour) || !\is_string($cloture) || !is_numeric($cloture)) {
                throw new \UnexpectedValueException('Cours de ligne illisible.');
            }
            $jours[] = $jour;
            $clotures[] = new Number($cloture);
        }

        return new SerieJournaliere($jours, $clotures);
    }

    /**
     * Les cours conservés des lignes données, triés par jour, en une seule requête (RG-249) : la liste des lignes ne fait pas une requête
     * par ligne. Une ligne sans cours n'a pas d'entrée.
     *
     * @param non-empty-list<int> $lignesIds
     *
     * @return array<int, SerieJournaliere> par identifiant de ligne
     */
    public function series(array $lignesIds): array
    {
        $jours = [];
        $clotures = [];
        $cours = $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT ligne_id, jour, cloture FROM cours_ligne WHERE ligne_id IN (:lignes) ORDER BY ligne_id, jour',
            ['lignes' => $lignesIds],
            ['lignes' => ArrayParameterType::INTEGER],
        );
        foreach ($cours->iterateNumeric() as [$ligne, $jour, $cloture]) {
            if (!\is_int($ligne) || !\is_string($jour) || !\is_string($cloture) || !is_numeric($cloture)) {
                throw new \UnexpectedValueException('Cours de ligne illisible.');
            }
            $jours[$ligne][] = $jour;
            $clotures[$ligne][] = new Number($cloture);
        }

        $series = [];
        foreach ($jours as $ligne => $joursDeLaLigne) {
            $series[$ligne] = new SerieJournaliere($joursDeLaLigne, $clotures[$ligne]);
        }

        return $series;
    }

    /**
     * Pour chaque ligne demandée, le seul cours retenu à chacun des jours demandés (le sien ou le dernier coté avant, RG-282) et le dernier
     * jour de cours conservé, en une requête : l'historique n'est pas lu. Une ligne sans cours à aucun de ses jours n'a pas d'entrée.
     *
     * @param non-empty-array<int, non-empty-list<string>> $demandes jours « AAAA-MM-JJ » par identifiant de ligne
     *
     * @return array<int, array{cours: SerieJournaliere, dernier: \DateTimeImmutable}> par identifiant de ligne
     */
    public function auxJours(array $demandes): array
    {
        $lignes = [];
        foreach ($demandes as $ligne => $jours) {
            foreach ($jours as $jour) {
                $lignes[] = ['ligne' => $ligne, 'jour' => $jour];
            }
        }

        $cours = [];
        $derniers = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric(
            'SELECT d.ligne, c.jour, c.cloture, (SELECT m.jour FROM cours_ligne m WHERE m.ligne_id = d.ligne ORDER BY m.jour DESC LIMIT 1)
            FROM json_to_recordset(CAST(:demandes AS json)) AS d(ligne integer, jour date)
            CROSS JOIN LATERAL (SELECT jour, cloture FROM cours_ligne WHERE ligne_id = d.ligne AND jour <= d.jour ORDER BY jour DESC LIMIT 1) c',
            ['demandes' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        ) as [$ligne, $jour, $cloture, $dernier]) {
            if (!\is_int($ligne) || !\is_string($jour) || !\is_string($cloture) || !is_numeric($cloture) || !\is_string($dernier)) {
                throw new \UnexpectedValueException('Cours de ligne illisible.');
            }
            $cours[$ligne][$jour] = new Number($cloture);
            $derniers[$ligne] = new \DateTimeImmutable($dernier);
        }

        $resultat = [];
        foreach ($cours as $ligne => $parJour) {
            ksort($parJour);
            $resultat[$ligne] = ['cours' => new SerieJournaliere(array_keys($parJour), array_values($parJour)), 'dernier' => $derniers[$ligne]];
        }

        return $resultat;
    }

    /**
     * Les divisions publiées par la source pour toutes les lignes (RG-190), en une seule requête ; les lignes sans division n'ont pas d'entrée.
     *
     * @return array<int, list<DivisionPubliee>> par identifiant de ligne
     */
    public function divisionsParLigne(): array
    {
        $divisions = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT ligne_id, jour, numerateur, denominateur FROM division_cours_ligne ORDER BY ligne_id, jour') as [$ligne, $jour, $numerateur, $denominateur]) {
            if (!\is_int($ligne) || !\is_string($jour) || !\is_string($numerateur) || !is_numeric($numerateur) || !\is_string($denominateur) || !is_numeric($denominateur)) {
                throw new \UnexpectedValueException('Division de ligne illisible.');
            }
            $divisions[$ligne][] = new DivisionPubliee($jour, new Number($numerateur), new Number($denominateur));
        }

        return $divisions;
    }

    /**
     * Divisions publiées par la source pour la ligne (RG-190), par date.
     *
     * @return list<DivisionPubliee>
     */
    public function divisions(int $ligneId): array
    {
        $divisions = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric('SELECT jour, numerateur, denominateur FROM division_cours_ligne WHERE ligne_id = :ligne ORDER BY jour', ['ligne' => $ligneId]) as [$jour, $numerateur, $denominateur]) {
            if (!\is_string($jour) || !\is_string($numerateur) || !is_numeric($numerateur) || !\is_string($denominateur) || !is_numeric($denominateur)) {
                throw new \UnexpectedValueException('Division de ligne illisible.');
            }
            $divisions[] = new DivisionPubliee($jour, new Number($numerateur), new Number($denominateur));
        }

        return $divisions;
    }
}
