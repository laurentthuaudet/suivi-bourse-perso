<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Import\FichierEnvoye;
use App\Import\ImportOperations;
use App\Repository\OperationRepository;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\JeuDEssai as Jeu;
use Doctrine\Bundle\DoctrineBundle\Middleware\BacktraceDebugDataHolder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Enregistrement des opérations par lots hors de l'ORM (D3) : mêmes colonnes qu'avec l'ORM, nombre de requêtes indépendant du volume (RG-04).
 */
final class InsertionParLotsTest extends TestFonctionnel
{
    /** Colonnes de la table « operation » : toute colonne ajoutée doit être ajoutée aussi à l'insertion par lots, ou porter un défaut en base : « exclue_du_calcul » vaut false (opération importée incluse, RG-93), « evenement_traite » aussi (événement en attente, RG-223). */
    private const array COLONNES = ['id', 'quantite', 'cours', 'montant_eur', 'taux_change', 'ratio_division', 'ligne_fichier', 'type', 'date', 'id_courtier', 'devise_cours', 'ligne_id', 'import_id', 'exclue_du_calcul', 'evenement_traite'];

    #[TestDox('RG-04 — Opération insérée par lot et opération enregistrée par l\'ORM : mêmes valeurs dans chaque colonne, pour chaque type d\'opération et avec des valeurs nulles')]
    public function testEquivalenceAvecLORM(): void
    {
        $em = $this->entityManager();
        $colonnes = array_map(static fn (\Doctrine\DBAL\Schema\Column $c): string => $c->getObjectName()->getIdentifier()->getValue(), $em->getConnection()->createSchemaManager()->introspectTableColumnsByUnquotedName('operation'));
        $attendues = self::COLONNES;
        sort($colonnes);
        sort($attendues);
        self::assertSame($attendues, $colonnes, 'Une colonne a été ajoutée à « operation » : l\'insertion par lots doit la porter.');

        $ligne = F::ligne('Sanofi', Jeu::SANOFI);
        $parLot = new Import(TypeImport::Operations, 'lot.xlsx', new \DateTimeImmutable('2026-01-01'));
        $parOrm = new Import(TypeImport::Operations, 'orm.xlsx', new \DateTimeImmutable('2026-01-01'));
        $em->persist($ligne);
        $em->persist($parLot);
        $em->persist($parOrm);
        $em->flush();

        $cas = [
            [TypeOperation::TransfertEntrant, '1', '2021-01-05', '5.1234567', '80.1234565', 'USD', '-2400.005', '1.234567891'],
            [TypeOperation::Achat, '2', '2021-02-10', '5', '140', 'EUR', '-702.5', null],
            [TypeOperation::Vente, '3', '2021-03-10', '-30', '90.5', 'EUR', '2696.5', null],
            [TypeOperation::Dividende, null, '2022-05-10', null, null, null, '100.8', null],
            [TypeOperation::Division, null, '2024-06-10', null, null, null, null, null],
        ];
        foreach ($cas as $i => [$type, $id, $date, $quantite, $cours, $devise, $montant, $taux]) {
            $construire = static fn (Import $import, string $prefixe): Operation => new Operation(
                ligne: $ligne,
                import: $import,
                ligneFichier: $i + 2,
                type: $type,
                date: new \DateTimeImmutable($date),
                idCourtier: null === $id ? null : $prefixe.$id,
                quantite: null === $quantite ? null : F::nombre($quantite),
                cours: null === $cours ? null : F::nombre($cours),
                deviseCours: $devise,
                montantEur: null === $montant ? null : F::nombre($montant),
                tauxChange: null === $taux ? null : F::nombre($taux),
            );
            static::getContainer()->get(OperationRepository::class)->inserer([$construire($parLot, 'L')]);
            $em->persist($construire($parOrm, 'O'));
        }
        $em->flush();

        $connexion = $em->getConnection();
        // L'ID du courtier est comparé sans son préfixe « L » (lot) ou « O » (ORM) : la colonne est unique.
        $comparees = [...array_values(array_diff(self::COLONNES, ['id', 'import_id', 'id_courtier', 'ratio_division'])), 'substr(id_courtier, 2) AS id_courtier'];
        foreach ($cas as $i => [$type]) {
            $requete = 'SELECT '.implode(', ', $comparees).' FROM operation WHERE import_id = :import AND ligne_fichier = :ligne';
            $lot = $connexion->fetchAssociative($requete, ['import' => $parLot->getId(), 'ligne' => $i + 2]);
            $orm = $connexion->fetchAssociative($requete, ['import' => $parOrm->getId(), 'ligne' => $i + 2]);

            self::assertNotFalse($lot, $type->value);
            self::assertSame($orm, $lot, 'Colonnes différentes pour '.$type->value);
        }
        self::assertSame(5, $connexion->fetchOne('SELECT COUNT(*) FROM operation WHERE import_id = :i AND ratio_division IS NULL', ['i' => $parLot->getId()]));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function tailles(): iterable
    {
        yield 'D3 — 999 opérations : un lot' => [999, 1];
        yield 'D3 — 1 000 opérations : un lot' => [1000, 1];
        yield 'D3 — 1 001 opérations : deux lots' => [1001, 2];
    }

    #[DataProvider('tailles')]
    #[TestDox('RG-04, D3 — Lots de 1 000 : toutes les opérations enregistrées, une requête d\'insertion par lot')]
    public function testLots(int $nombre, int $insertions): void
    {
        $this->service()->importer([new FichierEnvoye(self::classeurDe($nombre), 'gros.xlsx')]);

        self::assertSame($nombre, $this->nombreOperations());
        $this->entityManager()->clear();
        $import = $this->dernierImport();
        self::assertSame([$nombre, 0], [$import->nbImportees, $import->nbIgnorees]);
        self::assertSame($insertions, $this->requetes('INSERT INTO operation'));
    }

    #[TestDox('RG-04, D3 — Le nombre de requêtes n\'augmente pas avec le nombre d\'opérations d\'un lot')]
    public function testNombreDeRequetesIndependantDuVolume(): void
    {
        $this->service()->importer([new FichierEnvoye(self::classeurDe(1, 'W'), 'amorce.xlsx')]);

        $this->holder()->reset();
        $this->service()->importer([new FichierEnvoye(self::classeurDe(10, 'P'), 'petit.xlsx')]);
        $petit = $this->requetes('');

        $this->holder()->reset();
        $this->service()->importer([new FichierEnvoye(self::classeurDe(900, 'G'), 'grand.xlsx')]);
        $grand = $this->requetes('');

        self::assertSame($petit, $grand, 'Une requête par opération est revenue.');
    }

    #[TestDox('RG-04, D3 — Envoi de plusieurs fichiers : nombre de requêtes indépendant du nombre d\'opérations, un lot au plus par fichier')]
    public function testEnvoiDePlusieursFichiers(): void
    {
        $this->service()->importer([
            new FichierEnvoye(self::classeurDe(400, 'A', 2021), 'a.xlsx'),
            new FichierEnvoye(self::classeurDe(400, 'B', 2022), 'b.xlsx'),
            new FichierEnvoye(self::classeurDe(400, 'C', 2023), 'c.xlsx'),
        ]);

        self::assertSame(1200, $this->nombreOperations());
        self::assertSame(3, $this->requetes('INSERT INTO operation'));
        self::assertLessThan(60, $this->requetes(''));
    }

    // Aides

    private function service(): ImportOperations
    {
        return static::getContainer()->get(ImportOperations::class);
    }

    private function holder(): BacktraceDebugDataHolder
    {
        return static::getContainer()->get('doctrine.debug_data_holder');
    }

    /**
     * Nombre de requêtes consignées par le profileur de Doctrine dont le texte commence par $debut.
     */
    private function requetes(string $debut): int
    {
        $nombre = 0;
        foreach ($this->holder()->getData() as $requetes) {
            foreach ($requetes as $requete) {
                $sql = $requete['sql'] ?? null;
                if (\is_string($sql) && str_starts_with(ltrim($sql), $debut)) {
                    ++$nombre;
                }
            }
        }

        return $nombre;
    }

    /**
     * Export « Opérations » de $nombre achats d'ID « <préfixe><n> ».
     */
    private static function classeurDe(int $nombre, string $prefixe = 'L', int $annee = 2021): string
    {
        $lignes = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $lignes[] = Classeur::operation($prefixe.$i, '10/01/'.$annee, 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);
        }

        return Classeur::operations($lignes);
    }
}
