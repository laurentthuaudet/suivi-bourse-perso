<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import\Panneau;

use App\Entity\Import;
use App\Entity\Operation;
use App\Entity\OperationIgnoree;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Import\Panneau\LecturePanneauImport;
use App\Import\ResultatImport;
use App\Repository\OperationIgnoreeRepository;
use App\Repository\OperationRepository;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Contenu du panneau d'un import (RG-131 à RG-136), sans base : les opérations lues sont fournies par des doublures des dépôts.
 */
final class LecturePanneauImportTest extends TestCase
{
    #[TestDox('RG-131 — Résumé identique, mot pour mot, au message de fin d\'import ; opérations exclues comptées (scénario)')]
    public function testRG131ResumeEtExclues(): void
    {
        $ligne = F::ligne();
        $import = self::importConsigne(3, 2);
        $panneau = $this->lire($import, [
            F::achat($ligne, '2024-01-01', '1', '-10', $import),
            F::exclue(F::dividende($ligne, '2024-02-01', '5', $import)),
            F::vente($ligne, '2024-03-01', '1', '11', $import),
        ], []);

        self::assertSame(new ResultatImport(3, 2)->message(), $panneau->resume());
        self::assertSame('3 opération(s) importée(s), 2 déjà présente(s) ignorée(s).', $panneau->resume());
        self::assertSame(1, $panneau->nbExclues);
    }

    #[TestDox('RG-131 — Aucune opération exclue : nombre d\'exclues à zéro (pas de ligne)')]
    public function testRG131AucuneExclue(): void
    {
        $ligne = F::ligne();
        $import = self::importConsigne(1, 0);

        self::assertSame(0, $this->lire($import, [F::achat($ligne, '2024-01-01', '1', '-10', $import)], [])->nbExclues);
    }

    #[TestDox('RG-133 — Exclue comptée avec les opérations importées, quelle que soit sa ligne ; division exclue sans ratio : libellé « ratio à renseigner »')]
    public function testRG133ExclusAutresLignes(): void
    {
        $import = self::importConsigne(3, 0);
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002');
        $panneau = $this->lire($import, [
            F::exclue(F::achat($a, '2024-01-01', '1', '-10', $import)),
            F::exclue(F::division($b, '2024-02-01', null, $import)),
            F::achat($b, '2024-03-01', '1', '-10', $import),
        ], []);

        self::assertSame(2, $panneau->nbExclues);
        self::assertSame('Division d\'actions (ratio à renseigner)', $panneau->importees[1]->libelle);
        self::assertTrue($panneau->importees[1]->operation->exclueDuCalcul);
        self::assertFalse($panneau->importees[2]->operation->exclueDuCalcul);
    }

    /**
     * @param \Closure(Import): Operation              $operation
     * @param array{string, ?string, ?string, ?string} $attendu   libellé, quantité, cours, montant
     */
    #[DataProvider('operationsImportees')]
    #[TestDox('RG-132 — Libellés, quantité et montant des opérations importées comme dans le panneau d\'une ligne (RG-25)')]
    public function testRG132LibellesEtCases(\Closure $operation, array $attendu): void
    {
        $import = self::importConsigne(1, 0);
        $panneau = $this->lire($import, [$operation($import)], []);

        $element = $panneau->importees[0];
        self::assertSame($attendu, [$element->libelle, $element->quantite?->value, $element->cours?->value, $element->montant?->value]);
    }

    /**
     * @return iterable<string, array{\Closure(Import): Operation, array{string, ?string, ?string, ?string}}>
     */
    public static function operationsImportees(): iterable
    {
        yield 'RG-132 — achat de 10 actions' => [static fn (Import $i): Operation => F::achat(F::ligne(), '2021-01-05', '10', '-1000', $i), ['Achat', '10.000000', '10.000000', '-1000.00']];
        yield 'RG-132 — vente de 30 actions : quantité « -30 »' => [static fn (Import $i): Operation => F::vente(F::ligne(), '2024-03-01', '30', '2696.50', $i), ['Vente', '-30.000000', '10.000000', '2696.50']];
        yield 'RG-132 — transfert entrant : montant calculé, signé' => [static fn (Import $i): Operation => F::transfert(F::ligne(), '2021-01-05', '30', '-2400', $i), ['Transfert entrant', '30.000000', '10.000000', '-2400.00']];
        yield 'RG-132 — dividende sans quantité' => [static fn (Import $i): Operation => F::dividende(F::ligne(), '2022-05-10', '100.80', $i), ['Dividende', null, null, '100.80']];
        yield 'RG-132 — division avec ratio' => [static fn (Import $i): Operation => F::division(F::ligne(), '2024-06-10', '10', $i), ['Division d\'actions (ratio 10)', null, null, null]];
        yield 'RG-132 — division sans ratio' => [static fn (Import $i): Operation => F::division(F::ligne(), '2024-06-10', null, $i), ['Division d\'actions (ratio à renseigner)', null, null, null]];
        yield 'RG-132 — quantité décimale' => [static fn (Import $i): Operation => F::achat(F::ligne(), '2021-01-05', '2.5', '-25', $i), ['Achat', '2.500000', '10.000000', '-25.00']];
    }

    #[TestDox('RG-132 — Nom actuel de la ligne (RG-36, RG-40) et ratio en cours après saisie')]
    public function testRG132NomActuelEtRatioEnCours(): void
    {
        $import = self::importConsigne(1, 0);
        $ligne = F::ligne('Ancien nom', 'FR0000000001');
        $division = F::division($ligne, '2024-06-10', null, $import);
        $ligne->renseignerInstrument('Nom actuel', 'NOM:xpar', new \DateTimeImmutable('2025-01-01'));
        $division->definirRatio(F::nombre('2'));

        $element = $this->lire($import, [$division], [])->importees[0];

        self::assertSame('Nom actuel', $element->operation->ligne->instrument);
        self::assertSame('Division d\'actions (ratio 2)', $element->libelle);
    }

    #[DataProvider('ignorees')]
    #[TestDox('RG-135 / RG-136 — Section « Opérations ignorées » : tableau, texte d\'un import ancien, ou section vide')]
    public function testRG135RG136SectionIgnorees(bool $ancien, int $nbIgnorees, ?int $attenduLignes): void
    {
        $import = self::importConsigne(0, $nbIgnorees);
        if ($ancien) {
            F::importAncien($import);
        }
        $stockees = $ancien ? [] : array_map(static fn (int $i): OperationIgnoree => self::ignoree($import, $i), \array_slice(range(2, $nbIgnorees + 1), 0, $nbIgnorees));

        $panneau = $this->lire($import, [], $stockees);

        self::assertSame($attenduLignes, null === $panneau->ignorees ? null : \count($panneau->ignorees));
        self::assertSame([], $panneau->importees);
    }

    /**
     * @return iterable<string, array{bool, int, ?int}>
     */
    public static function ignorees(): iterable
    {
        yield 'RG-135 — import ancien avec 9 ignorées : pas de détail (texte RG-135)' => [true, 9, null];
        yield 'RG-135 — import ancien sans ignorée : section vide (RG-136), pas le texte de RG-135' => [true, 0, 0];
        yield 'RG-136 — import récent sans ignorée : section vide' => [false, 0, 0];
        yield 'RG-134 — import récent avec 3 ignorées : les 3 sont lues' => [false, 3, 3];
    }

    #[TestDox('RG-136 — Import sans opération importée : liste des importées vide')]
    public function testRG136SansImportee(): void
    {
        $import = self::importConsigne(0, 2);

        $panneau = $this->lire($import, [], [self::ignoree($import, 2), self::ignoree($import, 3)]);

        self::assertSame([], $panneau->importees);
        self::assertCount(2, $panneau->ignorees ?? []);
    }

    #[TestDox('RG-134 — Les opérations ignorées sont dans l\'ordre rendu par le dépôt, avec le nom du fichier même si la ligne porte un autre nom')]
    public function testRG134InstrumentDuFichier(): void
    {
        $import = self::importConsigne(0, 1);

        $panneau = $this->lire($import, [], [self::ignoree($import, 2)]);

        self::assertSame('Nom dans le fichier', $panneau->ignorees[0]->instrument ?? null);
    }

    /**
     * @param list<Operation>        $operations
     * @param list<OperationIgnoree> $ignorees
     */
    private function lire(Import $import, array $operations, array $ignorees): \App\Import\Panneau\PanneauImport
    {
        $depotOperations = $this->createStub(OperationRepository::class);
        $depotOperations->method('deLImport')->willReturn($operations);
        $depotIgnorees = $this->createStub(OperationIgnoreeRepository::class);
        $depotIgnorees->method('deLImport')->willReturn($ignorees);

        return new LecturePanneauImport($depotOperations, $depotIgnorees)->lire($import);
    }

    private static function importConsigne(int $importees, int $ignorees): Import
    {
        $import = new Import(TypeImport::Operations, 'operations.xlsx', new \DateTimeImmutable('2026-12-02 13:05:00'));
        $import->consigner($importees, $ignorees);

        return $import;
    }

    private static function ignoree(Import $import, int $ligne): OperationIgnoree
    {
        return new OperationIgnoree($import, $ligne, TypeOperation::Achat, new \DateTimeImmutable('2021-01-05'), 'FR0000120578', 'Nom dans le fichier', F::nombre('1'), F::nombre('-10'));
    }
}
