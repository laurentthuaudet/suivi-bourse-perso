<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Liste\PastilleInitiales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PastilleInitialesTest extends TestCase
{
    private const string ISIN = 'FR0000000001';

    #[TestDox('RG-304 — Deux premières lettres ou chiffres du nom, en majuscules')]
    #[DataProvider('noms')]
    public function testRG304Initiales(string $nom, string $attendues): void
    {
        self::assertSame($attendues, PastilleInitiales::de($nom, self::ISIN)->initiales);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function noms(): iterable
    {
        yield 'RG-304 — « Alpha » (scénario)' => ['Alpha', 'AL'];
        yield 'RG-304 — minuscules' => ['alpha', 'AL'];
        yield 'RG-304 — espace entre les deux' => ['A Beta', 'AB'];
        yield 'RG-304 — points' => ['B.E.T.A', 'BE'];
        yield 'RG-304 — apostrophe' => ['D\'Alpha', 'DA'];
        yield 'RG-304 — accent gardé' => ['Élan Beta', 'ÉL'];
        yield 'RG-304 — accent gardé, nom décomposé' => ["E\u{0301}lan", 'ÉL'];
        yield 'RG-304 — ligature' => ['Œuvre', 'ŒU'];
        yield 'RG-304 — chiffre puis lettre' => ['3Beta', '3B'];
        yield 'RG-304 — deux chiffres' => ['42 Gamma', '42'];
        yield 'RG-304 — signe au début (scénario)' => ['*3 Beta', '3B'];
        yield 'RG-304 — espaces au début' => ['   Alpha', 'AL'];
        yield 'RG-304 — un seul caractère' => ['X', 'X'];
        yield 'RG-304 — sans lettre ni chiffre : code ISIN' => ['***', 'FR'];
        yield 'RG-304 — nom vide : code ISIN' => ['', 'FR'];
    }

    #[TestDox('RG-310 — Nom annoté par le courtier : initiales du nom entre parenthèses')]
    #[DataProvider('nomsAnnotes')]
    public function testRG310NomAnnote(string $nom, string $attendues): void
    {
        self::assertSame($attendues, PastilleInitiales::de($nom, self::ISIN)->initiales);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nomsAnnotes(): iterable
    {
        yield 'RG-310 — « *Delisted … » (scénario)' => ['*Delisted 20250101 (Alpha SA)', 'AL'];
        yield 'RG-310 — « **See … »' => ['**See BETA (Beta NV)', 'BE'];
        yield 'RG-310 — sans espace avant la parenthèse' => ['*Delisted 20250101(Alpha SA)', 'AL'];
        yield 'RG-310 — sans parenthèse, « *Delisted »' => ['*Delisted Alpha', 'DE'];
        yield 'RG-310 — sans parenthèse, « **See »' => ['**See Alpha', 'SE'];
        yield 'RG-310 — parenthèse vide' => ['*Delisted 20250101 ()', 'DE'];
        yield 'RG-310 — parenthèse sans lettre ni chiffre' => ['*Delisted 20250101 (***)', 'DE'];
        yield 'RG-310 — parenthèse non fermée' => ['*Delisted 20250101 (Alpha', 'AL'];
        yield 'RG-310 — plusieurs parenthèses : la première' => ['*Delisted 20250101 (Alpha) (Beta)', 'AL'];
        yield 'RG-310 — la première compte, même vide' => ['*Delisted 20250101 () (Alpha)', 'DE'];
        yield 'RG-310 — parenthèses imbriquées' => ['*Delisted 20250101 (Alpha (Class A))', 'AL'];
        yield 'RG-310 — imbriquées en tête : jusqu\'à la fermeture de la première' => ['*Delisted ((A) Beta) Gamma', 'AB'];
        yield 'RG-310 — entre parenthèses : chiffre' => ['*Delisted 20250101 (3 Beta)', '3B'];
        yield 'RG-310 — entre parenthèses : accent' => ['*Delisted 20250101 (Élan)', 'ÉL'];
        yield 'RG-310 — entre parenthèses : un seul caractère' => ['*Delisted 20250101 (X)', 'X'];
        yield 'RG-310 — majuscules' => ['*DELISTED 20250101 (Alpha SA)', 'AL'];
        yield 'RG-310 — deux astérisques' => ['**Delisted 20250101 (Alpha SA)', 'AL'];
        yield 'RG-310 — un astérisque devant « See »' => ['*See BETA (Beta NV)', 'BE'];
        yield 'RG-310 — nom ordinaire avec parenthèses (scénario)' => ['Alpha (Class A)', 'AL'];
        yield 'RG-310 — « Delisted » sans astérisque' => ['Delisted Alpha (Beta)', 'DE'];
        yield 'RG-310 — « *Seeland », autre mot' => ['*Seeland (Beta)', 'SE'];
    }

    #[TestDox('RG-305 — Couleur parmi six, tirée du seul code ISIN : renommage sans effet, six couleurs toutes atteintes')]
    public function testRG305Couleur(): void
    {
        $couleur = PastilleInitiales::de('Alpha', self::ISIN)->couleur;

        self::assertSame($couleur, PastilleInitiales::de('Beta renommée', self::ISIN)->couleur);
        self::assertSame($couleur, PastilleInitiales::de('*Delisted 20250101 (Alpha)', self::ISIN)->couleur);

        $couleurs = [];
        for ($i = 0; $i < 60; ++$i) {
            $couleurs[] = PastilleInitiales::de('Alpha', \sprintf('FR%010d', $i))->couleur;
        }
        $distinctes = array_values(array_unique($couleurs));
        sort($distinctes);
        self::assertSame([1, 2, 3, 4, 5, 6], $distinctes);
    }

    #[TestDox('RG-305 — La couleur d\'un code ISIN ne change pas d\'une version à l\'autre de l\'application')]
    public function testRG305CouleurStable(): void
    {
        self::assertSame(crc32(self::ISIN) % 6 + 1, PastilleInitiales::de('Alpha', self::ISIN)->couleur);
    }
}
