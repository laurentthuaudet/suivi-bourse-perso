<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Operation>
 */
class OperationRepository extends ServiceEntityRepository
{
    /** Taille maximale d'un lot d'insertion (D3). */
    public const int TAILLE_LOT = 1000;

    /** Ordre chronologique, puis ordre du fichier (RG-09, RG-14). */
    private const array ORDRE = ['date' => 'ASC', 'import' => 'ASC', 'ligneFichier' => 'ASC'];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Operation::class);
    }

    /**
     * Toutes les opérations, triées, en une requête ; leurs lignes ne sont pas jointes : ce sont des références que
     * la requête de LigneRepository::toutes() initialise ensuite, sans requête par ligne (D9).
     *
     * @return list<Operation>
     */
    public function toutesTriees(): array
    {
        return $this->findBy([], self::ORDRE);
    }

    /**
     * Opérations des titres d'une ligne, dans le même ordre, en une requête.
     *
     * @param list<Ligne> $titres
     *
     * @return list<Operation>
     */
    public function deTitres(array $titres): array
    {
        return $this->findBy(['ligne' => $titres], self::ORDRE);
    }

    /**
     * Opérations des lignes données, dans l'ordre de `toutesTriees()`, relues en base même si déjà en mémoire : un `UPDATE` DQL
     * (exclusion) laisse l'entité chargée périmée (RG-153).
     *
     * @param list<int> $idsLignes
     *
     * @return list<Operation>
     */
    public function desLignes(array $idsLignes): array
    {
        if ([] === $idsLignes) {
            return [];
        }

        $resultat = $this->getEntityManager()
            ->createQuery('SELECT o, l FROM '.Operation::class.' o JOIN o.ligne l WHERE l.id IN (:ids) ORDER BY o.date ASC, IDENTITY(o.import) ASC, o.ligneFichier ASC')
            ->setParameter('ids', $idsLignes)
            ->setHint(Query::HINT_REFRESH, true)
            ->toIterable();

        $operations = [];
        foreach ($resultat as $operation) {
            $operations[] = $operation instanceof Operation ? $operation : throw new \UnexpectedValueException('Opération illisible.');
        }

        return $operations;
    }

    /**
     * Opérations créées par un import, exclues comprises, avec leur ligne jointe (nom actuel, RG-132) : une requête, par date puis ordre du fichier.
     *
     * @return list<Operation>
     */
    public function deLImport(Import $import): array
    {
        $resultat = $this->getEntityManager()
            ->createQuery('SELECT o, l FROM '.Operation::class.' o JOIN o.ligne l WHERE o.import = :import ORDER BY o.date ASC, o.ligneFichier ASC')
            ->setParameter('import', $import)
            ->toIterable();

        $operations = [];
        foreach ($resultat as $operation) {
            $operations[] = $operation instanceof Operation ? $operation : throw new \UnexpectedValueException('Opération illisible.');
        }

        return $operations;
    }

    /**
     * Date de la plus ancienne opération importée, exclues comprises : l'historique du CW8 doit couvrir aussi celles qu'on réintégrerait (RG-106) ;
     * c'est aussi la borne des périodes de calcul (RG-278).
     */
    public function plusAncienneDate(): ?\DateTimeImmutable
    {
        $date = $this->getEntityManager()->getConnection()->fetchOne('SELECT MIN(date) FROM operation');

        return \is_string($date) ? new \DateTimeImmutable($date) : null;
    }

    /**
     * Plus ancienne et plus récente opération importée de chaque titre, exclues comprises (RG-180) ; la date d'une scission dont il a reçu
     * des actions compte comme celle d'une de ses opérations (RG-262).
     *
     * @return array<int, array{\DateTimeImmutable, \DateTimeImmutable}> par identifiant de ligne
     */
    public function bornesParLigne(): array
    {
        $bornes = [];
        foreach ($this->getEntityManager()->getConnection()->fetchAllNumeric(
            'SELECT ligne_id, MIN(date), MAX(date) FROM (
                SELECT ligne_id, date FROM operation
                UNION ALL
                SELECT r.ligne_id, o.date FROM actions_recues r JOIN operation o ON o.id = r.operation_id
            ) dates GROUP BY ligne_id',
        ) as [$ligne, $plusAncienne, $derniere]) {
            if (!\is_int($ligne) || !\is_string($plusAncienne) || !\is_string($derniere)) {
                throw new \UnexpectedValueException('Bornes des opérations illisibles.');
            }
            $bornes[$ligne] = [new \DateTimeImmutable($plusAncienne), new \DateTimeImmutable($derniere)];
        }

        return $bornes;
    }

    public function nombreDeLImport(Import $import): int
    {
        return $this->count(['import' => $import]);
    }

    /**
     * Divisions d'un import dont le ratio est saisi (RG-31).
     */
    public function nombreRatiosDeLImport(Import $import): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.import = :import')
            ->andWhere('o.ratioDivision IS NOT NULL')
            ->setParameter('import', $import)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Opérations d'un import exclues du calcul, toutes lignes confondues (RG-99).
     */
    public function nombreExcluesDeLImport(Import $import): int
    {
        return $this->count(['import' => $import, 'exclueDuCalcul' => true]);
    }

    /**
     * Fixe l'état d'exclusion d'une opération de la ligne par une seule requête (RG-93, RG-94) : un état cible, pas une bascule,
     * donc idempotent. `false` si l'opération n'existe plus, supprimée avec son import entre la lecture et l'écriture (RG-98).
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     */
    public function definirExclusion(Operation $operation, bool $exclue): bool
    {
        $touchees = $this->getEntityManager()
            ->createQuery('UPDATE '.Operation::class.' o SET o.exclueDuCalcul = :etat WHERE o.id = :id AND o.ligne = :ligne')
            ->setParameter('etat', $exclue)
            ->setParameter('id', $operation->getId())
            ->setParameter('ligne', $operation->ligne)
            ->execute();

        return \is_int($touchees) ? $touchees > 0 : throw new \UnexpectedValueException('Nombre d\'opérations modifiées illisible.');
    }

    /**
     * Fixe la marque « traité » d'un événement de titres (RG-232), comme l'exclusion : un état cible, pas une bascule.
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     */
    public function definirTraitement(Operation $operation, bool $traite): void
    {
        $this->getEntityManager()
            ->createQuery('UPDATE '.Operation::class.' o SET o.evenementTraite = :etat WHERE o.id = :id')
            ->setParameter('etat', $traite)
            ->setParameter('id', $operation->getId())
            ->execute();
    }

    /**
     * Réintègre dans le calcul toutes les opérations exclues des titres donnés (RG-235) ; renvoie leur nombre.
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     *
     * @param list<Ligne> $titres
     */
    public function reintegrerTout(array $titres): int
    {
        $reintegrees = $this->getEntityManager()
            ->createQuery('UPDATE '.Operation::class.' o SET o.exclueDuCalcul = false WHERE o.ligne IN (:titres) AND o.exclueDuCalcul = true')
            ->setParameter('titres', $titres)
            ->execute();

        return \is_int($reintegrees) ? $reintegrees : throw new \UnexpectedValueException('Nombre d\'opérations réintégrées illisible.');
    }

    /**
     * @return list<int> identifiants des lignes ayant au moins une opération de l'import
     */
    public function idsLignesDeLImport(Import $import): array
    {
        $ids = $this->getEntityManager()->createQuery(
            'SELECT DISTINCT l.id FROM '.Ligne::class.' l WHERE EXISTS (SELECT 1 FROM '.Operation::class.' o WHERE o.ligne = l AND o.import = :import)',
        )->setParameter('import', $import)->getSingleColumnResult();

        $entiers = array_values(array_filter($ids, is_int(...)));

        return \count($entiers) === \count($ids) ? $entiers : throw new \UnexpectedValueException('Identifiant de ligne illisible.');
    }

    /**
     * Supprime les opérations de l'import (leurs ratios avec elles) ; renvoie leur nombre (RG-32).
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     */
    public function supprimerDeLImport(Import $import): int
    {
        $supprimees = $this->getEntityManager()->createQuery('DELETE '.Operation::class.' o WHERE o.import = :import')
            ->setParameter('import', $import)
            ->execute();

        return \is_int($supprimees) ? $supprimees : throw new \UnexpectedValueException('Nombre d\'opérations supprimées illisible.');
    }

    /**
     * ID d'opération du courtier déjà importés parmi ceux donnés (RG-04) ; un seul paramètre JSON, sans charger d'entités.
     * Ne filtre jamais sur l'exclusion : une opération exclue reste « déjà importée » (RG-95).
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    public function idsCourtierExistants(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $existants = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            'SELECT id_courtier FROM operation WHERE id_courtier IN (SELECT json_array_elements_text(CAST(:ids AS json)))',
            ['ids' => json_encode($ids, \JSON_THROW_ON_ERROR)],
        );

        $chaines = array_values(array_filter($existants, is_string(...)));

        return \count($chaines) === \count($existants) ? $chaines : throw new \UnexpectedValueException('ID d\'opération illisible.');
    }

    /**
     * Opérations sur titres déjà importées pour les codes ISIN donnés, regroupées par date, ISIN, type et montant (RG-04).
     * Ne filtre jamais sur l'exclusion : une opération exclue reste « déjà importée » (RG-95).
     *
     * @param list<string> $isins
     *
     * @return list<array{date: string, isin: string, type: string, montant: numeric-string|null, nombre: int}>
     */
    public function operationsSurTitres(array $isins): array
    {
        if ([] === $isins) {
            return [];
        }

        $lignes = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            'SELECT o.date AS date, l.isin AS isin, o.type AS type, o.montant_eur AS montant, COUNT(*) AS nombre
            FROM operation o JOIN ligne l ON l.id = o.ligne_id
            WHERE o.type IN (SELECT json_array_elements_text(CAST(:types AS json))) AND l.isin IN (SELECT json_array_elements_text(CAST(:isins AS json)))
            GROUP BY o.date, l.isin, o.type, o.montant_eur',
            [
                'types' => json_encode(array_map(static fn (TypeOperation $type): string => $type->value, TypeOperation::surTitres()), \JSON_THROW_ON_ERROR),
                'isins' => json_encode($isins, \JSON_THROW_ON_ERROR),
            ],
        );

        $resultat = [];
        foreach ($lignes as $ligne) {
            $date = $ligne['date'] ?? null;
            $isin = $ligne['isin'] ?? null;
            $type = $ligne['type'] ?? null;
            $montant = $ligne['montant'] ?? null;
            $nombre = $ligne['nombre'] ?? null;
            if (!\is_string($date) || !\is_string($isin) || !\is_string($type) || !is_numeric($nombre)) {
                throw new \UnexpectedValueException('Opération sur titres illisible.');
            }
            if (null !== $montant && !(\is_string($montant) && is_numeric($montant))) {
                throw new \UnexpectedValueException('Montant d\'une opération sur titres illisible.');
            }
            $resultat[] = ['date' => $date, 'isin' => $isin, 'type' => $type, 'montant' => $montant, 'nombre' => (int) $nombre];
        }

        return $resultat;
    }

    /**
     * Enregistre les opérations d'un lot par une seule requête, hors de l'ORM : un paramètre JSON unique, les nombres en chaînes.
     * Les arrondis et contrôles restent ceux de l'entité, dont les accesseurs fournissent les valeurs (RG-04).
     * Les lignes et l'import des opérations doivent déjà être enregistrés.
     * À n'appeler que dans `EcritureOperations::executer()` (RG-153).
     *
     * @param list<Operation> $operations au plus TAILLE_LOT opérations
     */
    public function inserer(array $operations): void
    {
        if ([] === $operations) {
            return;
        }

        $lignes = [];
        foreach ($operations as $operation) {
            $lignes[] = [
                'ligne_id' => $operation->ligne->getId(),
                'import_id' => $operation->import->getId(),
                'ligne_fichier' => $operation->ligneFichier,
                'type' => $operation->type->value,
                'date' => $operation->date->format('Y-m-d'),
                'id_courtier' => $operation->idCourtier,
                'quantite' => $operation->quantite()?->value,
                'cours' => $operation->cours()?->value,
                'devise_cours' => $operation->deviseCours,
                'montant_eur' => $operation->montantEur()?->value,
                'taux_change' => $operation->tauxChange()?->value,
            ];
        }

        $this->getEntityManager()->getConnection()->executeStatement(
            'INSERT INTO operation (ligne_id, import_id, ligne_fichier, type, date, id_courtier, quantite, cours, devise_cours, montant_eur, taux_change)
            SELECT o.ligne_id, o.import_id, o.ligne_fichier, o.type, o.date, o.id_courtier, o.quantite, o.cours, o.devise_cours, o.montant_eur, o.taux_change
            FROM json_to_recordset(CAST(:operations AS json)) AS o(
                ligne_id integer, import_id integer, ligne_fichier integer, type varchar(20), date date, id_courtier varchar(32),
                quantite numeric(18, 6), cours numeric(18, 6), devise_cours varchar(3), montant_eur numeric(14, 2), taux_change numeric(18, 8)
            )
            ORDER BY o.ligne_fichier',
            ['operations' => json_encode($lignes, \JSON_THROW_ON_ERROR)],
        );
    }
}
