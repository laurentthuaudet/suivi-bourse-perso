<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Format\FormatNombres;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Frise d'une ligne qui a des événements en argent ou de titres (données fictives).
 */
final class FriseEvenementsTest extends TestCase
{
    #[TestDox('RG-167 — Point d\'un événement : petit point vert avec montant, même négatif, gris sans montant')]
    #[DataProvider('points')]
    public function testRG167TypeDePoint(TypeOperation $type, ?string $montant, string $point): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100'),
            F::operation($ligne, $type, '2025-06-12', null, $montant),
        ]);

        self::assertSame([['achat'], [$point]], array_column($frise->donnees()['operations'], 't'));
    }

    /**
     * @return iterable<string, array{TypeOperation, ?string, string}>
     */
    public static function points(): iterable
    {
        yield 'remboursement' => [TypeOperation::RemboursementCapital, '50', 'dividende'];
        yield 'contre-passation négative' => [TypeOperation::ContrePassationDividende, '-5', 'dividende'];
        yield 'somme de 0,00' => [TypeOperation::DividendeOptionnel, '0', 'dividende'];
        yield 'scission avec montant' => [TypeOperation::Scission, '3.20', 'dividende'];
        yield 'scission corrigée' => [TypeOperation::ContrePassationScission, '-3.20', 'dividende'];
        yield 'fusion sans montant' => [TypeOperation::Fusion, null, 'division'];
        yield 'division' => [TypeOperation::Division, null, 'division'];
    }

    #[TestDox('RG-168 — Infobulle : « <libellé> : <montant> » ou le seul libellé')]
    #[DataProvider('infobulles')]
    public function testRG168Infobulle(TypeOperation $type, ?string $montant, string $texte): void
    {
        self::assertSame($texte, FriseLigne::texte(F::operation(F::ligne(), $type, '2025-06-12', null, $montant), new FormatNombres()));
    }

    /**
     * @return iterable<string, array{TypeOperation, ?string, string}>
     */
    public static function infobulles(): iterable
    {
        yield 'dividende' => [TypeOperation::Dividende, '12', 'Dividende : 12,00 €'];
        yield 'remboursement' => [TypeOperation::RemboursementCapital, '50', 'Remboursement de capital : 50,00 €'];
        yield 'fusion avec montant' => [TypeOperation::Fusion, '4.20', 'Fusion : 4,20 €'];
        yield 'fusion sans montant' => [TypeOperation::Fusion, null, 'Fusion'];
        yield 'regroupement sans montant' => [TypeOperation::Regroupement, null, 'Regroupement d\'actions'];
    }

    #[TestDox('RG-167 / RG-95 — Événement exclu : aucun point')]
    public function testRG167EvenementExclu(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100'),
            F::exclue(F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null)),
        ]);

        self::assertCount(1, $frise->donnees()['operations']);
        self::assertArrayNotHasKey('division', $frise->legende);
    }

    #[TestDox('RG-174 / RG-100 — Événement de titres sans montant seul : pas de frise')]
    public function testRG174SansFlux(): void
    {
        $ligne = F::ligne();

        self::assertTrue(self::frise($ligne, [F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null)])->sansFlux);
    }

    #[TestDox('RG-169 / RG-195 — Montant négatif qui augmente l\'argent net engagé, événement sans montant sans marche, somme après la vente totale hors courbe')]
    public function testRG169ArgentNetEngage(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100'),
            F::operation($ligne, TypeOperation::ContrePassationDividende, '2025-02-03', null, '-10'),
            F::operation($ligne, TypeOperation::Fusion, '2025-03-03', null, null),
            F::vente($ligne, '2025-04-01', '1', '120'),
            F::operation($ligne, TypeOperation::RemboursementCapital, '2025-05-02', null, '5'),
        ]);

        self::assertSame([
            [self::jour('2025-01-02'), 10000],
            [self::jour('2025-02-03'), 11000],
            [self::jour('2025-04-01'), 11000],
        ], $frise->donnees()['escalier']);
    }

    #[TestDox('RG-169 / RG-170 / RG-217 — Scission avec montant pendant la détention : elle baisse l\'argent net engagé et retire des parts de CW8')]
    public function testRG169ScissionAvecMontant(): void
    {
        $ligne = F::ligne();

        $donnees = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100'),
            F::operation($ligne, TypeOperation::Scission, '2025-03-03', null, '20'),
            F::vente($ligne, '2025-06-02', '1', '110'),
        ])->donnees();

        self::assertSame([[self::jour('2025-01-02'), 10000], [self::jour('2025-03-03'), 8000], [self::jour('2025-06-02'), 8000]], $donnees['escalier']);
        self::assertNotNull($donnees['cw8']);
        self::assertSame(10000, FriseLigne::valeurAu($donnees['cw8'], self::jour('2025-03-02')));
        self::assertSame(8000, FriseLigne::valeurAu($donnees['cw8'], self::jour('2025-03-03')));
    }

    #[TestDox('RG-176 — Entrées « Dividende ou autre somme » et « Division ou autre événement de titres » présentes ou absentes')]
    #[DataProvider('legendes')]
    public function testRG176Legende(?TypeOperation $type, ?string $montant, bool $somme, bool $titres): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100')];
        if (null !== $type) {
            $operations[] = F::operation($ligne, $type, '2025-06-12', null, $montant);
        }

        $legende = self::frise($ligne, $operations)->legende;

        self::assertSame($somme ? 'Dividende ou autre somme' : null, $legende['dividende'] ?? null);
        self::assertSame($titres ? 'Division ou autre événement de titres' : null, $legende['division'] ?? null);
    }

    /**
     * @return iterable<string, array{?TypeOperation, ?string, bool, bool}>
     */
    public static function legendes(): iterable
    {
        yield 'ni somme ni événement' => [null, null, false, false];
        yield 'remboursement' => [TypeOperation::RemboursementCapital, '5', true, false];
        yield 'scission avec montant' => [TypeOperation::Scission, '5', true, false];
        yield 'fusion sans montant' => [TypeOperation::Fusion, null, false, true];
    }

    #[TestDox('RG-189 — Regroupement en attente publié comme une division par la source : message existant')]
    public function testRG189RegroupementPublie(): void
    {
        $ligne = F::ligne('Alpha', coursEur: '5', coursDate: '2025-12-31');
        $operations = [
            F::achat($ligne, '2025-01-02', '1000', '-5000'),
            F::operation($ligne, TypeOperation::Regroupement, '2025-06-02', null, null),
        ];
        $retenues = OperationsLigne::depuis($operations);
        $cours = F::coursDeLaLigne(['2025-01-02' => '5', '2025-12-31' => '5'], divisions: [new DivisionPubliee('2025-06-02', new Number(1), new Number(10))]);

        $frise = FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, F::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable('2026-01-02'), $cours);

        self::assertSame(\sprintf(FriseLigne::DIVISION_NON_SUIVIE, '02/06/2025'), $frise->texteDivisionNonSuivie());
    }

    /**
     * @param list<Operation> $operations
     */
    private static function frise(Ligne $ligne, array $operations): FriseLigne
    {
        $retenues = OperationsLigne::depuis($operations);

        return FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, F::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable('2026-01-02'));
    }

    private static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }
}
