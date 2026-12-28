<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Decimal\Decimal;
use App\Entity\Operation;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Caractérisation du parcours des quantités : mêmes opérations, mêmes quantités, périodes et capital max engagé (RG-09, RG-84, RG-87).
 */
final class ParcoursCaracterisationTest extends TestCase
{
    /**
     * Opérations [type, date, quantité (ratio pour une division), montant].
     *
     * @return iterable<string, array{list<array{string, string, ?string, ?string}>, array<string, string>, bool, list<array{string, ?string}>, string}>
     */
    public static function parcours(): iterable
    {
        yield 'RG-09 — division le jour d\'un achat et d\'une vente : la division d\'abord' => [
            [['achat', '2025-01-02', '10', '-1000'], ['achat', '2025-02-03', '2', '-80'], ['vente', '2025-02-03', '4', '160'], ['division', '2025-02-03', '3', null]],
            ['2025-01-02' => '10', '2025-02-03' => '28'],
            false,
            [['2025-01-02', null]],
            '1080.00',
        ];
        yield 'RG-09 — deux divisions le même jour, ratios décimaux' => [
            [['achat', '2025-01-02', '7', '-700'], ['division', '2025-02-03', '0.5', null], ['division', '2025-02-03', '1.5', null], ['vente', '2025-03-03', '1.25', '150']],
            ['2025-01-02' => '7', '2025-02-03' => '5.25', '2025-03-03' => '4'],
            false,
            [['2025-01-02', null]],
            '700.00',
        ];
        yield 'RG-09 — division sans ratio : ignorée dans la quantité, périodes non calculables' => [
            [['achat', '2025-01-02', '10', '-1000'], ['division', '2025-02-03', null, null], ['vente', '2025-03-03', '4', '500']],
            ['2025-01-02' => '10', '2025-02-03' => '10', '2025-03-03' => '6'],
            true,
            [],
            '0.00',
        ];
        yield 'RG-87 — ventes supérieures à la quantité : le solde négatif est conservé pour la suite' => [
            [['achat', '2025-01-02', '5', '-500'], ['vente', '2025-02-03', '8', '800'], ['achat', '2025-03-03', '2', '-200'], ['achat', '2025-04-02', '4', '-400']],
            ['2025-01-02' => '5', '2025-02-03' => '-3', '2025-03-03' => '-1', '2025-04-02' => '3'],
            false,
            [['2025-01-02', '2025-02-03'], ['2025-04-02', null]],
            '500.00',
        ];
        yield 'RG-87 — sortie puis rachat le même jour : la période n\'est pas coupée' => [
            [['achat', '2025-01-02', '10', '-1000'], ['vente', '2025-02-03', '10', '1200'], ['achat', '2025-02-03', '10', '-1100']],
            ['2025-01-02' => '10', '2025-02-03' => '10'],
            false,
            [['2025-01-02', null]],
            '2100.00',
        ];
        yield 'RG-87 — opérations dans le désordre : parcourues par date' => [
            [['vente', '2025-03-03', '10', '900'], ['achat', '2025-04-02', '1', '-50'], ['achat', '2025-01-02', '10', '-1000']],
            ['2025-01-02' => '10', '2025-03-03' => '0', '2025-04-02' => '1'],
            false,
            [['2025-01-02', '2025-03-03'], ['2025-04-02', null]],
            '1000.00',
        ];
    }

    /**
     * @param list<array{string, string, ?string, ?string}> $definitions
     * @param array<string, string>                         $quantites
     * @param list<array{string, ?string}>                  $periodes
     */
    #[TestDox('RG-09 / RG-84 / RG-87 — Parcours des quantités')]
    #[DataProvider('parcours')]
    public function testRG09ParcoursDesQuantites(array $definitions, array $quantites, bool $divisionARenseigner, array $periodes, string $capitalMax): void
    {
        $ligne = F::ligne();
        $operations = array_map(static fn (array $d): Operation => match ($d[0]) {
            'achat' => F::achat($ligne, $d[1], (string) $d[2], (string) $d[3]),
            'vente' => F::vente($ligne, $d[1], (string) $d[2], (string) $d[3]),
            default => F::division($ligne, $d[1], $d[2]),
        }, $definitions);

        $quantite = QuantiteDetenue::depuis(ParcoursQuantites::parcourir($operations));
        $detention = PeriodesDetention::depuis(ParcoursQuantites::parcourir($operations));

        self::assertSame($quantites, array_map(static fn (Number $q): string => Decimal::compact($q), ParcoursQuantites::parcourir($operations)->quantitesParJour()));
        self::assertSame(array_last($quantites), Decimal::compact($quantite->quantite));
        self::assertSame($divisionARenseigner, $quantite->divisionARenseigner);
        self::assertSame(!$divisionARenseigner, $detention->calculable);
        self::assertSame($periodes, array_map(static fn (PeriodeDetention $p): array => [$p->debut->format('Y-m-d'), $p->fin?->format('Y-m-d')], $detention->periodes));
        self::assertSame($capitalMax, $detention->capitalMax->round(2)->value);
    }
}
