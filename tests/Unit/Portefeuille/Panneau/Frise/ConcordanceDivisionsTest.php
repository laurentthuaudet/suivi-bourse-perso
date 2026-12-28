<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use App\Portefeuille\Panneau\Frise\ChangementAttendu;
use App\Portefeuille\Panneau\Frise\ConcordanceDivisions;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConcordanceDivisionsTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, string>, list<array{string, string, string}>, list<array{string, string}>, list<string>, list<string>}>
     */
    public static function cas(): iterable
    {
        // [ratio du courtier par jour, divisions de la source [jour, numérateur, dénominateur], paires [courtier, source], courtier sans paire, source sans paire]
        yield 'RG-187 — Yahoo deux jours plus tôt, ratio 2' => [['2025-03-12' => '2'], [['2025-03-10', '2', '1']], [['2025-03-12', '2025-03-10']], [], []];
        yield 'RG-187 — Yahoo deux jours plus tard, ratio 2' => [['2025-03-10' => '2'], [['2025-03-12', '2', '1']], [['2025-03-10', '2025-03-12']], [], []];
        yield 'RG-187 — même date des deux côtés (NVIDIA)' => [['2024-06-10' => '10'], [['2024-06-10', '10', '1']], [['2024-06-10', '2024-06-10']], [], []];
        yield 'RG-187 — écart de 7 jours exactement : association' => [['2025-03-17' => '2'], [['2025-03-10', '2', '1']], [['2025-03-17', '2025-03-10']], [], []];
        yield 'RG-187 / RG-188 / RG-189 — écart de 8 jours : pas d\'équivalent' => [['2025-03-18' => '2'], [['2025-03-10', '2', '1']], [], ['2025-03-18'], ['2025-03-10']];
        yield 'RG-187 — écart compté en jours calendaires, week-end compris (vendredi 07/03 et vendredi 14/03)' => [['2025-03-14' => '2'], [['2025-03-07', '2', '1']], [['2025-03-14', '2025-03-07']], [], []];
        yield 'RG-187 — ratio 1,5 du courtier, 3:2 de Yahoo : même ratio' => [['2025-03-12' => '1.5'], [['2025-03-12', '3', '2']], [['2025-03-12', '2025-03-12']], [], []];
        yield 'RG-187 — ratio 10 du courtier, 5:1 de Yahoo : ratios différents' => [['2025-03-12' => '10'], [['2025-03-12', '5', '1']], [], ['2025-03-12'], ['2025-03-12']];
        yield 'RG-187 — regroupement 0,1 du courtier, 1:10 de Yahoo' => [['2025-03-12' => '0.1'], [['2025-03-10', '1', '10']], [['2025-03-12', '2025-03-10']], [], []];
        yield 'RG-187 — deux divisions de Yahoo candidates : la plus proche, l\'autre sans paire' => [['2025-03-12' => '2'], [['2025-03-08', '2', '1'], ['2025-03-11', '2', '1']], [['2025-03-12', '2025-03-11']], [], ['2025-03-08']];
        yield 'RG-187 — deux divisions de Yahoo à écart égal : la plus ancienne' => [['2025-03-12' => '2'], [['2025-03-10', '2', '1'], ['2025-03-14', '2', '1']], [['2025-03-12', '2025-03-10']], [], ['2025-03-14']];
        yield 'RG-187 — deux divisions du courtier candidates d\'une même division de Yahoo : la plus proche, l\'autre sans paire' => [['2025-03-08' => '2', '2025-03-11' => '2'], [['2025-03-12', '2', '1']], [['2025-03-11', '2025-03-12']], ['2025-03-08'], []];
        yield 'RG-188 — même date, ratios différents (10 contre 20) : sans paire des deux côtés' => [['2024-06-10' => '10'], [['2024-06-10', '20', '1']], [], ['2024-06-10'], ['2024-06-10']];
        yield 'RG-188 — aucune division chez Yahoo' => [['2024-06-10' => '10'], [], [], ['2024-06-10'], []];
        yield 'RG-188 — deux divisions du courtier sans équivalent, triées' => [['2025-05-10' => '2', '2024-06-10' => '10'], [], [], ['2024-06-10', '2025-05-10'], []];
        yield 'RG-189 — division de Yahoo sans division du courtier' => [[], [['2024-06-10', '10', '1']], [], [], ['2024-06-10']];
        yield 'RG-189 — deux divisions de Yahoo sans équivalent, triées' => [[], [['2025-05-10', '2', '1'], ['2024-06-10', '10', '1']], [], [], ['2024-06-10', '2025-05-10']];
    }

    /**
     * @param array<string, string>               $courtier
     * @param list<array{string, string, string}> $source
     * @param list<array{string, string}>         $paires
     * @param list<string>                        $courtierSansPaire
     * @param list<string>                        $sourceSansPaire
     */
    #[DataProvider('cas')]
    #[TestDox('RG-187 / RG-188 / RG-189 — Concordance des divisions du courtier et de la source')]
    public function testConcordance(array $courtier, array $source, array $paires, array $courtierSansPaire, array $sourceSansPaire): void
    {
        $concordance = ConcordanceDivisions::calculer(
            self::divisions($courtier),
            array_map(static fn (array $d): DivisionPubliee => new DivisionPubliee($d[0], F::nombre($d[1]), F::nombre($d[2])), $source),
            null,
        );

        self::assertSame($paires, array_map(static fn (array $p): array => [$p['courtier'], $p['source']], $concordance->paires));
        ksort($courtier);
        self::assertSame($courtierSansPaire, array_values(array_diff(array_keys($courtier), array_column($concordance->paires, 'courtier'))));
        self::assertSame($courtierSansPaire[0] ?? null, $concordance->premierSansPaire?->jour);
        self::assertSame($sourceSansPaire, $concordance->sourceSansPaire);
    }

    #[TestDox('RG-188 — Division du courtier postérieure au dernier jour d\'historique conservé : sans paire, même si Yahoo concorderait, et sans capter la division de Yahoo')]
    public function testRG188PosterieureAuDernierJourConserve(): void
    {
        $concordance = ConcordanceDivisions::calculer(
            self::divisions(['2026-12-08' => '2']),
            [new DivisionPubliee('2026-12-08', F::nombre('2'), F::nombre('1'))],
            '2026-12-02',
        );

        self::assertSame([], $concordance->paires);
        self::assertSame('2026-12-08', $concordance->premierSansPaire?->jour);
        self::assertSame(['2026-12-08'], $concordance->sourceSansPaire);
    }

    #[TestDox('RG-187 — Une division du courtier exclue est ignorée par l\'appelant : une division de Yahoo de même date reste sans paire (RG-189)')]
    public function testRG187DivisionExclueIgnoree(): void
    {
        $concordance = ConcordanceDivisions::calculer([], [new DivisionPubliee('2025-03-12', F::nombre('2'), F::nombre('1'))], null);

        self::assertSame([], $concordance->paires);
        self::assertSame(['2025-03-12'], $concordance->sourceSansPaire);
    }

    #[TestDox('RG-187 — Le ratio de la paire est celui de Yahoo (numérateur ÷ dénominateur)')]
    public function testRG187RatioDeYahoo(): void
    {
        $concordance = ConcordanceDivisions::calculer(self::divisions(['2025-03-12' => '1.5']), [new DivisionPubliee('2025-03-10', F::nombre('3'), F::nombre('2'))], null);

        self::assertSame(0, $concordance->paires[0]['ratio']->compare('1.5'));
    }

    /**
     * Regroupement de 1 000 actions en 142 : la source publie 1 pour 7 (ratio 0,142857…).
     *
     * @return iterable<string, array{string, string, string, string, bool}>
     */
    public static function effets(): iterable
    {
        // [avant, nombre saisi, numérateur, dénominateur, concorde]
        yield 'RG-237 — 7 pour 1 avec rompus : 142,857 obtenu pour 142' => ['1000', '142', '1', '7', true];
        yield 'RG-237 — écart de 0,999999 action' => ['1000', '100.999999', '1', '10', true];
        yield 'RG-237 — écart d\'une action exactement : pas de concordance' => ['1000', '101', '1', '10', false];
        yield 'RG-237 — écart d\'une action exactement, par défaut' => ['1000', '99', '1', '10', false];
        yield 'RG-237 — sens inverse : 1 pour 10 ne concorde pas avec une division par 10' => ['1000', '100', '10', '1', false];
    }

    #[DataProvider('effets')]
    #[TestDox('RG-237 — Effet concordant avec une division publiée à moins d\'une action près')]
    public function testRG237Concordance(string $avant, string $apres, string $numerateur, string $denominateur, bool $concorde): void
    {
        $concordance = ConcordanceDivisions::calculer(
            [ChangementAttendu::effet('2025-03-03', 'Regroupement d\'actions', F::nombre($avant), F::nombre($apres))],
            [new DivisionPubliee('2025-03-10', F::nombre($numerateur), F::nombre($denominateur))],
            null,
        );

        self::assertCount($concorde ? 1 : 0, $concordance->paires);
        self::assertSame($concorde ? null : 'Regroupement d\'actions', $concordance->premierSansPaire?->evenement);
    }

    /**
     * @param array<string, string> $ratios par jour
     *
     * @return list<ChangementAttendu>
     */
    private static function divisions(array $ratios): array
    {
        $divisions = [];
        foreach ($ratios as $jour => $ratio) {
            $divisions[] = ChangementAttendu::division($jour, F::nombre($ratio));
        }

        return $divisions;
    }
}
