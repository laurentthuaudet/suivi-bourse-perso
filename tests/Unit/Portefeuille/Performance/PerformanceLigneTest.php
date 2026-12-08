<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la liste des lignes reprend du panneau : rendement total (RG-85), durée de détention (RG-111) et écart avec le CW8 (RG-112).
 */
final class PerformanceLigneTest extends TestCase
{
    #[TestDox('RG-85 — Rendement total de la liste : gain ÷ total investi à 2 décimales, comme dans le panneau (scénario : +226,00 € sur 1 200,00 €)')]
    public function testRG85RendementTotal(): void
    {
        $ligne = F::ligne(coursEur: '1426', coursDate: '2026-12-01');

        $performance = self::calculer($ligne, [F::achat($ligne, '2026-01-05', '1', '-1200.00')]);

        self::assertSame('18.83', $performance->rendementTotal()?->value);
    }

    #[TestDox('RG-85 — Rendement total « — » (null) quand le gain est « — » ou que le total investi est nul')]
    public function testRG85RendementNonCalculable(): void
    {
        $sansCours = F::ligne();
        $dividendeSeul = F::ligne();

        self::assertNull(self::calculer($sansCours, [F::achat($sansCours, '2026-01-05', '1', '-1200.00')])->rendementTotal(), 'Ligne détenue sans cours : gain « — »');
        self::assertNull(self::calculer($dividendeSeul, [F::dividende($dividendeSeul, '2026-01-05', '10.00')])->rendementTotal(), 'Rien n\'a été investi');
    }

    /**
     * @param callable(Ligne): list<Operation> $operations
     */
    #[DataProvider('periodes')]
    #[TestDox('RG-111 — Périodes de détention de la liste : durée totale sur la somme des jours, nombre de périodes, opérations exclues ignorées (RG-95)')]
    public function testRG111Periodes(callable $operations, int $nombrePeriodes, ?string $duree, bool $calculable): void
    {
        $ligne = F::ligne(coursEur: '200', coursDate: '2026-12-04');
        $performance = self::calculer($ligne, $operations($ligne));
        $aujourdhui = new \DateTimeImmutable('2026-12-05');

        $avec = $performance->avecIndicateursListe($performance->periodes->joursTotal($aujourdhui), null);

        self::assertSame($calculable, $avec->periodes->calculable);
        self::assertSame($nombrePeriodes, $avec->nombrePeriodes());
        if (null !== $duree) {
            self::assertSame($duree, $avec->dureeTotale());
        }
    }

    /**
     * Aujourd'hui : 05/12/2026.
     *
     * @return iterable<string, array{callable(Ligne): list<Operation>, int, ?string, bool}>
     */
    public static function periodes(): iterable
    {
        yield 'RG-111 — une seule période, en cours : « 6 mois », sans nombre de périodes (scénario)' => [
            static fn (Ligne $l): array => [F::achat($l, '2026-06-01', '1', '-100')], 1, '6 mois', true,
        ];
        yield 'RG-111 — deux périodes : « 3 ans et 8 mois » (scénario)' => [
            static fn (Ligne $l): array => [F::achat($l, '2021-01-05', '10', '-1000'), F::vente($l, '2024-03-01', '10', '1500'), F::achat($l, '2026-06-01', '1', '-100')], 2, '3 ans et 8 mois', true,
        ];
        yield 'RG-111 — la période en cours compte jusqu\'à aujourd\'hui : achat du jour, « moins d\'un jour »' => [
            static fn (Ligne $l): array => [F::achat($l, '2026-12-05', '1', '-100')], 1, 'moins d\'un jour', true,
        ];
        yield 'RG-111 — 1 jour' => [static fn (Ligne $l): array => [F::achat($l, '2026-12-04', '1', '-100')], 1, '1 jour', true];
        yield 'RG-111 — 12 jours' => [static fn (Ligne $l): array => [F::achat($l, '2026-11-23', '1', '-100')], 1, '12 jours', true];
        yield 'RG-111 — 1 an' => [static fn (Ligne $l): array => [F::achat($l, '2025-12-05', '1', '-100')], 1, '1 an', true];
        yield 'RG-111 — 3 ans et 2 mois' => [static fn (Ligne $l): array => [F::achat($l, '2021-12-05', '1', '-100'), F::vente($l, '2025-02-05', '1', '100')], 1, '3 ans et 2 mois', true];
        yield 'RG-111 — ventes et dividendes seuls : aucune période, case vide' => [
            static fn (Ligne $l): array => [F::vente($l, '2026-03-01', '1', '100'), F::dividende($l, '2026-04-01', '10')], 0, null, true,
        ];
        yield 'RG-111 — toutes les opérations exclues : aucune période, case vide' => [
            static fn (Ligne $l): array => [F::exclue(F::achat($l, '2026-06-01', '1', '-100'))], 0, null, true,
        ];
        yield 'RG-111 / RG-95 — achat exclu : périodes recalculées sans lui' => [
            static fn (Ligne $l): array => [F::exclue(F::achat($l, '2021-01-05', '10', '-1000')), F::achat($l, '2026-06-01', '1', '-100')], 1, '6 mois', true,
        ];
        yield 'RG-111 — division sans ratio : « — » (non calculable), sans période' => [
            static fn (Ligne $l): array => [F::achat($l, '2026-06-01', '1', '-100'), F::division($l, '2026-07-01', null)], 0, null, false,
        ];
    }

    #[TestDox('RG-111 / RG-112 — Durée et écart renseignés par le portefeuille, la ligne d\'origine restant inchangée')]
    public function testRG112AvecIndicateursListe(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')]);

        $avec = $performance->avecIndicateursListe(187, 30.3);

        self::assertSame(187, $avec->joursDetention());
        self::assertSame(30.3, $avec->ecartCw8());
        self::assertNull($performance->indicateursListe);
        self::assertSame($performance->ligne, $avec->ligne);
    }

    #[TestDox("RG-112 — Un écart « non calculable » renseigné (null) se distingue d'un écart non renseigné")]
    public function testRG112EcartNullRenseigne(): void
    {
        $ligne = F::ligne();
        $avec = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')])->avecIndicateursListe(10, null);

        self::assertNull($avec->ecartCw8());
        self::assertSame(10, $avec->joursDetention());
    }

    #[TestDox("RG-111 — Oubli de avecIndicateursListe() : la durée de détention lève une exception au lieu d'afficher « moins d'un jour »")]
    public function testRG111OubliDesIndicateursSurLaDuree(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')]);

        $this->expectException(\LogicException::class);
        $performance->dureeTotale();
    }

    #[TestDox("RG-112 — Oubli de avecIndicateursListe() : l'écart avec le CW8 lève une exception au lieu d'afficher « — »")]
    public function testRG112OubliDesIndicateursSurEcart(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')]);

        $this->expectException(\LogicException::class);
        $performance->ecartCw8();
    }

    /**
     * @param list<Operation> $operations
     */
    private static function calculer(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }
}
