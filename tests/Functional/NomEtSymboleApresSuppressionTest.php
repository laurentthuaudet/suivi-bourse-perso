<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Support\ClasseurExport as Classeur;
use App\Tests\Support\JeuDEssai as Jeu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Nom et symbole d'une ligne conservée après la suppression d'un import (RG-36, RG-39, RG-40) et import ordinaire (RG-05).
 */
final class NomEtSymboleApresSuppressionTest extends TestFonctionnel
{
    #[TestDox('RG-36 — Nom corrigé par un import plus ancien : « Sanofi X » avant, « Sanofi » après (scénario)')]
    public function testRG36NomCorrigeParUnImportPlusAncien(): void
    {
        $this->importer(Classeur::operations([self::achat('a1', '10/01/2021', 'Sanofi', 'SAN:xpar')]));
        $this->importer(Classeur::operations([self::achat('b1', '10/01/2023', 'Sanofi X', 'SANX:xpar')]));
        self::assertSame(['Sanofi X', 'SANX:xpar'], $this->etat(Jeu::SANOFI));

        $this->supprimerImport($this->dernierImport());
        self::assertSame(['Sanofi X', 'SANX:xpar'], $this->etat(Jeu::SANOFI));

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2020', 'Sanofi', 'SAN:xpar')]));
        self::assertSame(['Sanofi', 'SAN:xpar'], $this->etat(Jeu::SANOFI));
    }

    /**
     * @param list<list<mixed>> $fichier
     */
    #[TestDox('RG-36 / RG-39 — Plusieurs opérations de la ligne dans le prochain import : nom et symbole de la plus récente, quel que soit l\'ordre du fichier')]
    #[DataProvider('fichiersAvecPlusieursOperations')]
    public function testRG36PlusieursOperations(array $fichier, string $nom, ?string $symbole): void
    {
        $this->ligneConservee();

        $this->importer(Classeur::operations($fichier));

        self::assertSame([$nom, $symbole], $this->etat(Jeu::SANOFI));
    }

    /**
     * @return iterable<string, array{list<list<mixed>>, string, ?string}>
     */
    public static function fichiersAvecPlusieursOperations(): iterable
    {
        $n21 = self::achat('c1', '10/01/2021', 'N21', 'S21');
        $n22 = self::achat('c2', '10/01/2022', 'N22', 'S22');
        yield 'RG-36 — fichier croissant' => [[$n21, $n22], 'N22', 'S22'];
        yield 'RG-36 — fichier décroissant' => [[$n22, $n21], 'N22', 'S22'];
        yield 'RG-36 — même date : la dernière du fichier' => [[self::achat('c1', '10/01/2022', 'Premier', 'SP'), self::achat('c2', '10/01/2022', 'Dernier', 'SD')], 'Dernier', 'SD'];
        yield 'RG-39 — la plus récente sans symbole, fichier décroissant' => [[self::achat('c1', '10/01/2022', 'N22', ''), self::achat('c2', '10/01/2021', 'N21', 'SAN:xpar')], 'N22', 'SAN:xpar'];
        yield 'RG-39 — la plus récente sans symbole, fichier croissant' => [[self::achat('c2', '10/01/2021', 'N21', 'SAN:xpar'), self::achat('c1', '10/01/2022', 'N22', '')], 'N22', 'SAN:xpar'];
        yield 'RG-39 — plusieurs symboles : celui de la plus récente d\'entre elles' => [[self::achat('c1', '10/01/2020', 'N20', 'S20'), self::achat('c2', '10/01/2021', 'N21', 'S21'), self::achat('c3', '10/01/2022', 'N22', '')], 'N22', 'S21'];
    }

    #[TestDox('RG-39 — Opération de 2022 sans symbole et de 2021 au symbole « SAN:xpar » : nom de 2022, symbole « SAN:xpar » (scénario)')]
    public function testRG39ScenarioOperationLaPlusRecenteSansSymbole(): void
    {
        $this->ligneConservee();

        $this->importer(Classeur::operations([
            self::achat('c1', '10/01/2022', 'Sanofi 2022', ''),
            self::achat('c2', '10/01/2021', 'Sanofi 2021', 'SAN:xpar'),
        ]));

        self::assertSame(['Sanofi 2022', 'SAN:xpar'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-36 — Opérations de ce prochain import toutes ignorées (RG-04) : nom et symbole remplacés aussi')]
    public function testRG36OperationsToutesIgnorees(): void
    {
        $this->ligneConservee();

        $crawler = $this->importer(Classeur::operations([self::achat('a1', '10/01/2024', 'Nom corrigé', 'COR:xpar')]));

        self::assertSame(['0 opération(s) importée(s), 1 déjà présente(s) ignorée(s).'], self::messages($crawler));
        self::assertSame(['Nom corrigé', 'COR:xpar'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-39 — Aucun symbole pour cette ligne dans ce prochain import : nom remplacé, symbole conservé')]
    public function testRG39AucunSymbole(): void
    {
        $this->ligneConservee();

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2022', 'N22', '')]));

        self::assertSame(['N22', 'SYMA'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-36 — Fichier refusé : rien n\'est écrit, le nom est encore à remplacer au prochain import valide')]
    public function testRG36FichierRefuse(): void
    {
        $this->ligneConservee();

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2021', 'Refusé', 'REF:xpar'), Classeur::operation('c2', '10/01/2021', 'Refusé', 'REF:xpar', Jeu::SANOFI, 'EUR', 'Coupon', 1, '10.00 EUR', 10)]));
        self::assertSame(['Nom A', 'SYMA'], $this->etat(Jeu::SANOFI));

        $this->importer(Classeur::operations([self::achat('c3', '10/01/2021', 'Valide', 'VAL:xpar')]));
        self::assertSame(['Valide', 'VAL:xpar'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-36 — Suppression d\'un import sans opération sur la ligne : nom et symbole suivent RG-05 sans changement')]
    public function testRG36ImportSansOperationSurLaLigne(): void
    {
        $this->importer(Classeur::operations([self::achat('a1', '10/01/2024', 'Nom A', 'SYMA')]));
        $this->importer(Classeur::operations([Classeur::operation('b1', '10/01/2024', 'Air Liquide SA', 'AI:xpar', Jeu::AIR_LIQUIDE, 'EUR', 'Acheter', 1, '10.00 EUR', -10)]));
        $this->supprimerImport($this->dernierImport());

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2021', 'Plus ancien', 'OLD:xpar')]));

        self::assertSame(['Nom A', 'SYMA'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-36 — Suppressions successives : sans effet supplémentaire')]
    public function testRG36SuppressionsSuccessives(): void
    {
        $this->importer(Classeur::operations([self::achat('a1', '10/01/2024', 'Nom A', 'SYMA')]));
        $this->importer(Classeur::operations([self::achat('b1', '10/01/2023', 'Nom B', 'SYMB')]));
        $this->importer(Classeur::operations([self::achat('d1', '10/01/2022', 'Nom D', 'SYMD')]));
        $this->supprimerImport($this->dernierImport());
        $this->supprimerImport($this->dernierImport());

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2021', 'Corrigé', 'COR:xpar')]));

        self::assertSame(['Corrigé', 'COR:xpar'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-40 — Reste 2024, import de 2020 puis de 2022 : le nom et le symbole sont ceux de 2022 (scénario)')]
    public function testRG40Import2020Puis2022(): void
    {
        $this->ligneConservee();

        $this->importer(Classeur::operations([self::achat('c1', '10/01/2020', 'N20', 'S20')]));
        self::assertSame(['N20', 'S20'], $this->etat(Jeu::SANOFI));

        $this->importer(Classeur::operations([self::achat('c2', '10/01/2022', 'N22', 'S22')]));
        self::assertSame(['N22', 'S22'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-40 — Import suivant plus ancien que l\'opération qui a fourni le nom (2022 puis 2021) : nom et symbole inchangés')]
    public function testRG40ImportSuivantPlusAncien(): void
    {
        $this->ligneConservee();
        $this->importer(Classeur::operations([self::achat('c1', '10/01/2022', 'N22', 'S22')]));

        $this->importer(Classeur::operations([self::achat('c2', '10/01/2021', 'N21', 'S21')]));

        self::assertSame(['N22', 'S22'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-40 — Import suivant plus récent mais sans symbole : nom remplacé, symbole conservé')]
    public function testRG40ImportSuivantSansSymbole(): void
    {
        $this->ligneConservee();
        $this->importer(Classeur::operations([self::achat('c1', '10/01/2022', 'N22', 'S22')]));

        $this->importer(Classeur::operations([self::achat('c2', '10/01/2023', 'N23', '')]));

        self::assertSame(['N23', 'S22'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-40 — Import suivant de même date que l\'opération qui a fourni le nom : nom remplacé')]
    public function testRG40ImportSuivantMemeDate(): void
    {
        $this->ligneConservee();
        $this->importer(Classeur::operations([self::achat('c1', '10/01/2022', 'N22', 'S22')]));

        $this->importer(Classeur::operations([self::achat('c2', '10/01/2022', 'N22 bis', 'S22B')]));

        self::assertSame(['N22 bis', 'S22B'], $this->etat(Jeu::SANOFI));
    }

    #[TestDox('RG-05 — Import ordinaire : l\'ordre du fichier s\'applique toujours au symbole (non-régression RG-39)')]
    public function testRG05ImportOrdinaireOrdreDuFichier(): void
    {
        $this->importer(Classeur::operations([self::achat('a1', '10/01/2020', 'Nom A', 'SYMA')]));

        $this->importer(Classeur::operations([
            self::achat('c1', '10/01/2026', 'N26', ''),
            self::achat('c2', '10/01/2025', 'N25', 'S25'),
        ]));

        self::assertSame(['N26', 'SYMA'], $this->etat(Jeu::SANOFI));
    }

    /**
     * Ligne Sanofi conservée par l'import A (2024, « Nom A », « SYMA ») après suppression de l'import B (2023).
     */
    private function ligneConservee(): void
    {
        $this->importer(Classeur::operations([self::achat('a1', '10/01/2024', 'Nom A', 'SYMA')]));
        $this->importer(Classeur::operations([self::achat('b1', '10/01/2023', 'Nom B', 'SYMB')]));
        $this->supprimerImport($this->dernierImport());
        self::assertSame(['Nom A', 'SYMA'], $this->etat(Jeu::SANOFI));
    }

    /**
     * @return list<mixed>
     */
    private static function achat(string $id, string $date, string $nom, string $symbole): array
    {
        return Classeur::operation($id, $date, $nom, $symbole, Jeu::SANOFI, 'EUR', 'Acheter', 1, '10.00 EUR', -10);
    }

    /**
     * @return array{string, ?string} nom et symbole de la ligne, relus en base
     */
    private function etat(string $isin): array
    {
        $this->entityManager()->clear();
        $ligne = $this->ligne($isin);

        return [$ligne->instrument, $ligne->symbole];
    }
}
