<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\OperationIgnoree;
use App\Import\FichierEnvoye;
use App\Import\ImportOperations;
use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Conservation du détail des opérations ignorées à l'import (RG-134, RG-135) et suppression avec l'import (RG-32, RG-134).
 */
final class OperationsIgnoreesTest extends TestFonctionnel
{
    // RG-135 — Import ancien ou récent

    #[TestDox('RG-135 — Un nouvel import conserve le détail de ses ignorées ; les imports existants, sans la colonne renseignée, prennent « non conservé »')]
    public function testRG135AncienEtRecent(): void
    {
        $connexion = $this->entityManager()->getConnection();
        $connexion->executeStatement("INSERT INTO import (type, nom_fichier, importe_le, nb_importees, nb_ignorees) VALUES ('operations', 'ancien.xlsx', '2026-01-01 10:00:00', 0, 9)");
        $this->importer(Classeur::operations(Jeu::operations()));
        $this->entityManager()->clear();

        $imports = $this->entityManager()->getRepository(Import::class)->findBy([], ['id' => 'ASC']);

        self::assertSame(['ancien.xlsx', false], [$imports[0]->nomFichier, $imports[0]->detailIgnoreesConserve]);
        self::assertSame([true], array_map(static fn (Import $i): bool => $i->detailIgnoreesConserve, \array_slice($imports, 1)));
        self::assertTrue(new Import($imports[0]->type, 'neuf.xlsx', new \DateTimeImmutable())->detailIgnoreesConserve);
    }

    // RG-134 — Enregistrement des opérations ignorées

    #[TestDox('RG-134 — Ré-import complet : les 9 opérations ignorées sont stockées, autant que « nb_ignorees » ; premier import : aucune')]
    public function testRG134ReimportComplet(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);

        [$premier, $second] = $this->imports();

        self::assertSame(0, $this->nombreIgnorees($premier));
        self::assertSame([0, 9], [$second->nbImportees, $second->nbIgnorees]);
        self::assertSame(9, $this->nombreIgnorees($second));
        self::assertSame(9, $this->nombreOperations(), 'Les opérations ignorées ne sont pas des opérations importées.');
    }

    #[TestDox('RG-134 — Ré-import partiel : seule l\'opération déjà présente est stockée, avec le nom et le code ISIN du fichier même si la ligne porte un autre nom, et le montant du transfert entrant calculé (RG-07)')]
    public function testRG134ReimportPartielNomDuFichier(): void
    {
        $this->importer(Classeur::operations(Jeu::operations()));
        $lignes = \array_slice(Jeu::operations(), 0, 2);
        $lignes[0] = Classeur::operation('1001', '05/01/2021', 'Sanofi (nom du fichier)', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Transfert entrant', 30, '80.00 EUR', '-');
        $lignes[] = Classeur::operation('2001', '10/02/2025', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '170.00 EUR', -170);

        $this->importer(Classeur::operations($lignes));

        $import = $this->dernierImport();
        self::assertSame([1, 2], [$import->nbImportees, $import->nbIgnorees]);
        $ignorees = $this->ignorees($import);
        self::assertCount(2, $ignorees);
        self::assertSame(['Sanofi (nom du fichier)', Jeu::SANOFI, 'transfert_entrant', '05/01/2021', '30.000000', '-2400.00'], [
            $ignorees[0]->instrument, $ignorees[0]->isin, $ignorees[0]->type->value, $ignorees[0]->date->format('d/m/Y'), $ignorees[0]->quantite()?->value, $ignorees[0]->montantEur()?->value,
        ]);
        self::assertSame('Air Liquide SA', $ignorees[1]->instrument);
        self::assertSame('Sanofi', $this->ligne(Jeu::SANOFI)->instrument, 'La ligne garde son nom : l\'opération ignorée décrit le fichier.');
    }

    #[TestDox('RG-134 — ID d\'opération en double plus haut dans le même fichier : la seconde est stockée comme ignorée')]
    public function testRG134DoublonDansLeFichier(): void
    {
        $achat = Classeur::operation('D1', '10/01/2021', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);

        $this->importer(Classeur::operations([$achat, $achat]));

        $import = $this->dernierImport();
        self::assertSame([1, 1], [$import->nbImportees, $import->nbIgnorees]);
        self::assertSame([3], array_map(static fn (OperationIgnoree $o): int => $o->ligneFichier, $this->ignorees($import)));
    }

    #[TestDox('RG-134, RG-54 — Opérations importées par un fichier précédent du même envoi : stockées comme ignorées du second fichier')]
    public function testRG134FichierPrecedentDuMemeEnvoi(): void
    {
        $fichier = Classeur::operations(Jeu::operations());

        $this->importerPlusieurs([self::fichier($fichier, 'a.xlsx'), self::fichier($fichier, 'b.xlsx')]);

        [$premier, $second] = $this->imports();
        self::assertSame([[9, 0, 0], [0, 9, 9]], [
            [$premier->nbImportees, $premier->nbIgnorees, $this->nombreIgnorees($premier)],
            [$second->nbImportees, $second->nbIgnorees, $this->nombreIgnorees($second)],
        ]);
    }

    #[TestDox('RG-134 — Opérations sur titres identiques en partie déjà importées : 2 dividendes identiques dont 1 déjà présent, 1 importé et 1 ignoré ; division ignorée sans ratio ni montant')]
    public function testRG134OperationsSurTitres(): void
    {
        $dividende = Classeur::titre('10/05/2022', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'Dividende en espèces', 100.8);
        $this->importer(Classeur::titres([$dividende, Jeu::titres()[1]]));

        $this->importer(Classeur::titres([$dividende, $dividende, Jeu::titres()[1]]));

        $import = $this->dernierImport();
        self::assertSame([1, 2], [$import->nbImportees, $import->nbIgnorees]);
        $ignorees = $this->ignorees($import);
        self::assertSame(
            [['dividende', '100.80'], ['division', null]],
            array_map(static fn (OperationIgnoree $o): array => [$o->type->value, $o->montantEur()?->value], $ignorees),
        );
        self::assertNull($ignorees[1]->quantite());
    }

    #[TestDox('RG-134 — Fichier entièrement déjà présent : toutes ses opérations sont stockées')]
    public function testRG134FichierEntierementPresent(): void
    {
        $fichier = Classeur::titres(Jeu::titres());
        $this->importer($fichier);
        $this->importer($fichier);

        $import = $this->dernierImport();

        self::assertSame([0, 2, 2], [$import->nbImportees, $import->nbIgnorees, $this->nombreIgnorees($import)]);
    }

    #[TestDox('RG-52, RG-134 — Envoi refusé : aucune opération ignorée enregistrée, même celles des fichiers valides')]
    public function testRG52RefusNeLaisseAucunDetail(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $refuse = Classeur::operations([Classeur::operation('X1', '10/01/2022', 'Refusé', 'REF:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]);

        $this->importerPlusieurs([self::fichier($fichier, 'deja.xlsx'), self::fichier($refuse, 'refuse.xlsx')]);

        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation_ignoree'));
    }

    #[TestDox('RG-52, RG-134 — Erreur interne pendant l\'enregistrement : le détail des ignorées déjà écrit est annulé avec l\'envoi')]
    public function testRG52ErreurInterneNeLaisseAucunDetail(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->entityManager()->getEventManager()->addEventListener(Events::preUpdate, new class {
            public function preUpdate(PreUpdateEventArgs $args): void
            {
                if ($args->getObject() instanceof Import && 'incident.xlsx' === $args->getObject()->nomFichier) {
                    throw new \RuntimeException('Incident simulé.');
                }
            }
        });

        try {
            static::getContainer()->get(ImportOperations::class)->importer([
                new FichierEnvoye($fichier, 'deja.xlsx'),
                new FichierEnvoye(Classeur::operations([Classeur::operation('N1', '10/01/2030', 'Sanofi', 'SAN:xpar', Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]), 'incident.xlsx'),
            ]);
            self::fail('L\'incident devait remonter.');
        } catch (\RuntimeException $incident) {
            self::assertSame('Incident simulé.', $incident->getMessage());
        }

        static::getContainer()->get('doctrine')->resetManager();
        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation_ignoree'));
    }

    // RG-32, RG-134 — Suppression

    #[TestDox('RG-32, RG-134 — Suppression d\'un import : son détail d\'ignorées est supprimé avec lui (cascade), celui des autres imports est conservé ; message inchangé')]
    public function testRG32SuppressionAvecLeDetail(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);
        $this->importer($fichier);
        [, $second, $troisieme] = $this->imports();

        $idSupprime = $second->getId();
        $resultat = $this->supprimerImport($second);

        self::assertNotNull($resultat);
        self::assertSame('Import supprimé : 0 opération(s) et 0 ligne(s) supprimée(s).', $resultat->message());
        self::assertSame(0, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation_ignoree WHERE import_id = ?', [$idSupprime]));
        self::assertSame(9, $this->nombreIgnorees($troisieme));
        self::assertSame(9, $this->nombreOperations());
    }

    #[TestDox('RG-04, RG-134 — Une opération ignorée supprimée avec son import ne compte pas comme déjà importée : le ré-import des opérations est possible')]
    public function testRG04IgnoreeNeCompteJamaisCommeImportee(): void
    {
        $fichier = Classeur::operations(Jeu::operations());
        $this->importer($fichier);
        $this->importer($fichier);
        [$premier] = $this->imports();
        $this->supprimerImport($premier);
        self::assertSame(0, $this->nombreOperations());

        $this->importer($fichier);

        $import = $this->dernierImport();
        self::assertSame([9, 0], [$import->nbImportees, $import->nbIgnorees]);
        self::assertSame(9, $this->nombreOperations());
    }

    /**
     * @return list<Import>
     */
    private function imports(): array
    {
        $this->entityManager()->clear();

        return $this->entityManager()->getRepository(Import::class)->findBy([], ['id' => 'ASC']);
    }

    /**
     * @return list<OperationIgnoree>
     */
    private function ignorees(Import $import): array
    {
        return $this->entityManager()->getRepository(OperationIgnoree::class)->deLImport($import);
    }

    private function nombreIgnorees(Import $import): int
    {
        $nombre = $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM operation_ignoree WHERE import_id = :import', ['import' => $import->getId()]);

        return \is_int($nombre) ? $nombre : throw new \UnexpectedValueException('Nombre illisible.');
    }
}
