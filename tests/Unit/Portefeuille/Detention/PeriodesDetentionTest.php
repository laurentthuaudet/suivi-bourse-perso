<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Entity\Operation;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Capital max engagé (RG-84) et périodes de détention (RG-87, RG-89).
 */
final class PeriodesDetentionTest extends TestCase
{
    /**
     * @param list<array{string, string, ?string, ?string}> $operations type, date, quantité, montant (ratio dans la quantité pour une division)
     */
    #[TestDox('RG-84 — Capital max engagé')]
    #[DataProvider('capitaux')]
    public function testRG84CapitalMaxEngage(array $operations, ?string $attendu): void
    {
        $periodes = PeriodesDetention::depuis(ParcoursQuantites::parcourir(self::operations($operations)));

        self::assertSame($attendu, $periodes->calculable ? $periodes->capitalMax->round(2)->value : null);
    }

    /**
     * @return iterable<string, array{list<array{string, string, ?string, ?string}>, ?string}>
     */
    public static function capitaux(): iterable
    {
        yield 'RG-84 — une période, achats seuls : le total investi' => [
            [['achat', '2025-01-01', '10', '-1000'], ['achat', '2025-02-01', '5', '-500']],
            '1500.00',
        ];
        yield 'RG-84 — vente partielle déduite du cumul (CA : 1 000, 400, 300)' => [
            [['achat', '2025-01-01', '10', '-1000'], ['vente', '2025-02-01', '4', '400'], ['achat', '2025-03-01', '3', '-300']],
            '1000.00',
        ];
        yield 'RG-84 — cumul négatif conservé puis rachat dans la période (1 000, -500, 700)' => [
            [['achat', '2025-01-01', '10', '-1000'], ['vente', '2025-02-01', '5', '1500'], ['achat', '2025-03-01', '4', '-1200']],
            '1000.00',
        ];
        yield 'RG-84 — vente totale puis rachat : chaque période repart de zéro (scénario)' => [
            [
                ['achat', '2025-01-01', '10', '-1000'],
                ['dividende', '2025-02-01', null, '100'],
                ['achat', '2025-03-01', '2', '-200'],
                ['vente', '2025-04-01', '12', '1500'],
                ['achat', '2025-05-01', '5', '-1250'],
            ],
            '1250.00',
        ];
        yield 'RG-84 — dividende seul, hors de toute période : sans effet' => [[['dividende', '2025-02-01', null, '100']], '0.00'];
        yield 'RG-84 — dividende perçu pendant une période : sans effet' => [
            [['achat', '2025-01-01', '10', '-1000'], ['dividende', '2025-02-01', null, '500']],
            '1000.00',
        ];
        yield 'RG-84 — transfert entrant compté comme un achat' => [[['transfert', '2025-01-01', '10', '-800']], '800.00'];
        yield 'RG-84 — division avec ratio : sans effet sur le montant, la quantité revient à zéro après la division' => [
            [['achat', '2025-01-01', '10', '-1000'], ['division', '2025-02-01', '2', null], ['vente', '2025-03-01', '20', '1200'], ['achat', '2025-04-01', '1', '-300']],
            '1000.00',
        ];
        yield 'RG-84 — division sans ratio : « — »' => [[['achat', '2025-01-01', '10', '-1000'], ['division', '2025-02-01', null, null]], null];
        yield 'RG-84 — même jour : achat de 1 000 € et vente totale à 1 200 €' => [
            [['achat', '2025-01-01', '10', '-1000'], ['vente', '2025-01-01', '10', '1200']],
            '1000.00',
        ];
        yield 'RG-84 — vente supérieure à la quantité connue, puis achat qui ne rend pas la quantité positive : sans effet' => [
            [['achat', '2025-01-01', '5', '-500'], ['vente', '2025-02-01', '8', '800'], ['achat', '2025-03-01', '2', '-3000']],
            '500.00',
        ];
        yield 'RG-84 — ligne sans période (une division seulement) : 0,00 €' => [[['division', '2025-02-01', '2', null]], '0.00'];
        yield 'RG-84 — plusieurs achats le même jour comptés ensemble avant la vente de ce jour (600 + 400 puis 300)' => [
            [['achat', '2025-01-01', '6', '-600'], ['achat', '2025-01-01', '4', '-400'], ['vente', '2025-01-01', '3', '300']],
            '1000.00',
        ];
    }

    /**
     * @param list<array{string, string, ?string, ?string}> $operations
     * @param list<array{string, ?string}>                  $attendues  début, fin (null : « aujourd'hui »)
     */
    #[TestDox('RG-87 — Périodes de détention')]
    #[DataProvider('periodes')]
    public function testRG87Periodes(array $operations, array $attendues): void
    {
        $periodes = PeriodesDetention::depuis(ParcoursQuantites::parcourir(self::operations($operations)));

        self::assertTrue($periodes->calculable);
        self::assertSame($attendues, array_map(
            static fn ($p): array => [$p->debut->format('Y-m-d'), $p->fin?->format('Y-m-d')],
            $periodes->periodes,
        ));
    }

    /**
     * @return iterable<string, array{list<array{string, string, ?string, ?string}>, list<array{string, ?string}>}>
     */
    public static function periodes(): iterable
    {
        yield 'RG-87 — vente totale puis rachat (scénario)' => [
            [['achat', '2021-01-05', '10', '-100'], ['vente', '2024-03-01', '10', '150'], ['achat', '2026-06-01', '5', '-80']],
            [['2021-01-05', '2024-03-01'], ['2026-06-01', null]],
        ];
        yield 'RG-87 — transfert entrant : ouvre une période' => [[['transfert', '2025-01-01', '3', '-30']], [['2025-01-01', null]]];
        yield 'RG-87 — achat complémentaire et vente partielle : la période continue' => [
            [['achat', '2025-01-01', '10', '-100'], ['achat', '2025-02-01', '5', '-60'], ['vente', '2025-03-01', '4', '50']],
            [['2025-01-01', null]],
        ];
        yield 'RG-87 — achat et vente totale le même jour : période d\'un jour' => [
            [['achat', '2025-03-12', '10', '-100'], ['vente', '2025-03-12', '10', '110']],
            [['2025-03-12', '2025-03-12']],
        ];
        yield 'RG-87 — vente totale suivie d\'un rachat le même jour : ne coupe pas la période' => [
            [['achat', '2025-01-01', '10', '-100'], ['vente', '2025-02-01', '10', '120'], ['achat', '2025-02-01', '10', '-110']],
            [['2025-01-01', null]],
        ];
        yield 'RG-87 — vente supérieure à la quantité connue : la période se termine, un achat insuffisant n\'en ouvre pas' => [
            [['achat', '2025-01-01', '5', '-50'], ['vente', '2025-02-01', '8', '80'], ['achat', '2025-03-01', '2', '-20'], ['achat', '2025-04-01', '4', '-40']],
            [['2025-01-01', '2025-02-01'], ['2025-04-01', null]],
        ];
        yield 'RG-87 — seulement des dividendes et des ventes : aucune période' => [[['dividende', '2025-01-01', null, '5'], ['vente', '2025-02-01', '2', '20']], []];
        yield 'RG-87 — opérations enregistrées dans le désordre : périodes par date de début croissante' => [
            [['achat', '2026-06-01', '5', '-80'], ['vente', '2024-03-01', '10', '150'], ['achat', '2021-01-05', '10', '-100']],
            [['2021-01-05', '2024-03-01'], ['2026-06-01', null]],
        ];
        yield 'RG-87 — division avec ratio : prise en compte dans la quantité, sans couper la période' => [
            [['achat', '2025-01-01', '10', '-100'], ['division', '2025-02-01', '2', null], ['vente', '2025-03-01', '10', '80']],
            [['2025-01-01', null]],
        ];
    }

    #[TestDox('RG-89 — Division sans ratio : périodes non calculables')]
    public function testRG89DivisionSansRatio(): void
    {
        $periodes = PeriodesDetention::depuis(ParcoursQuantites::parcourir(self::operations([['achat', '2025-01-01', '10', '-1000'], ['division', '2025-02-01', null, null]])));

        self::assertFalse($periodes->calculable);
        self::assertSame([], $periodes->periodes);
    }

    /**
     * @param list<array{string, string, ?string, ?string}> $operations
     *
     * @return list<Operation>
     */
    private static function operations(array $operations): array
    {
        $ligne = F::ligne();

        return array_map(static fn (array $o): Operation => match ($o[0]) {
            'achat' => F::achat($ligne, $o[1], (string) $o[2], (string) $o[3]),
            'vente' => F::vente($ligne, $o[1], (string) $o[2], (string) $o[3]),
            'transfert' => F::transfert($ligne, $o[1], (string) $o[2], (string) $o[3]),
            'dividende' => F::dividende($ligne, $o[1], (string) $o[3]),
            default => F::division($ligne, $o[1], $o[2]),
        }, $operations);
    }
}
