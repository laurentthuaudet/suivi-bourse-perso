<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Liste\EchelleRendements;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Les longueurs sont en pourcentage de la piste entière : une moitié vaut 50.
 */
final class EchelleRendementsTest extends TestCase
{
    /**
     * @param list<string|null>             $rendements de toutes les lignes
     * @param list<array{float, bool}|null> $attendues  par ligne : longueur et sens (`true` : vers la gauche), `null` sans barre
     */
    #[TestDox('RG-302 — Longueur proportionnelle au rendement affiché, une moitié pour le plus grand en valeur absolue')]
    #[DataProvider('echelles')]
    public function testRG302Echelle(array $rendements, array $attendues): void
    {
        self::assertBarres($rendements, $attendues);
    }

    /**
     * @return iterable<string, array{list<string|null>, list<array{float, bool}|null>}>
     */
    public static function echelles(): iterable
    {
        yield 'RG-302 — 40 %, -20 %, 10 %' => [['40', '-20', '10'], [[50.0, false], [25.0, true], [12.5, false]]];
        yield 'RG-302 — opposés : chacun toute sa moitié' => [['50', '-50'], [[50.0, false], [50.0, true]]];
        yield 'RG-302 — le plus grand est négatif : il fixe aussi l\'échelle des positifs' => [['20', '-80'], [[12.5, false], [50.0, true]]];
        yield 'RG-302 — -100 % sans rendement au-delà de 100 % : toute la moitié gauche' => [['-100', '60'], [[50.0, true], [30.0, false]]];
        yield 'RG-302 — -100 % face à 400 % : le quart' => [['-100', '400'], [[12.5, true], [50.0, false]]];
        yield 'RG-302 / RG-23 — en dessous de -100 % : sans plafond' => [['-150', '100'], [[50.0, true], [33.3333, false]]];
        yield 'RG-302 — 2 000 % face à 10 % : sans plafond' => [['2000', '10'], [[50.0, false], [0.25, false]]];
        yield 'RG-302 — une seule ligne' => [['3.21'], [[50.0, false]]];
        yield 'RG-302 — une seule ligne avec un rendement non nul' => [['0.00', null, '-7'], [null, null, [50.0, true]]];
        yield 'RG-302 — soldée, détenue, petit montant : même échelle, les « — » ne comptent pas' => [[null, '25', '50'], [null, [25.0, false], [50.0, false]]];
    }

    /**
     * @param list<string|null>             $rendements
     * @param list<array{float, bool}|null> $attendues
     */
    #[TestDox('RG-303 — Rendement nul, absent ou très petit')]
    #[DataProvider('limites')]
    public function testRG303Limites(array $rendements, array $attendues): void
    {
        self::assertBarres($rendements, $attendues);
    }

    /**
     * @return iterable<string, array{list<string|null>, list<array{float, bool}|null>}>
     */
    public static function limites(): iterable
    {
        yield 'RG-303 — « 0,00 % » : pas de barre' => [['0', '10'], [null, [50.0, false]]];
        yield 'RG-303 — 0,004 % s\'affiche « 0,00 % » : pas de barre' => [['0.004', '-0.004', '10'], [null, null, [50.0, false]]];
        yield 'RG-303 — « — » : pas de barre' => [[null, '10'], [null, [50.0, false]]];
        yield 'RG-303 — tous nuls ou « — » : aucune barre, aucune erreur' => [['0', null, '0.001'], [null, null, null]];
        yield 'RG-303 — aucune ligne' => [[], []];
        yield 'RG-303 — 0,01 % et -0,01 % face à 2 000 % : une barre, du bon côté' => [['0.01', '-0.01', '2000'], [[0.0003, false], [0.0003, true], [50.0, false]]];
    }

    /**
     * @param list<string|null>             $rendements
     * @param list<array{float, bool}|null> $attendues
     */
    private static function assertBarres(array $rendements, array $attendues): void
    {
        $nombres = array_map(static fn (?string $texte): ?Number => null === $texte ? null : F::nombre($texte), $rendements);
        $echelle = EchelleRendements::de($nombres);

        $obtenues = [];
        foreach ($nombres as $nombre) {
            $barre = $echelle->barre($nombre);
            $obtenues[] = null === $barre ? null : [$barre->longueur, $barre->negative];
        }

        self::assertEqualsWithDelta($attendues, $obtenues, 0.0001);
        self::assertSame(array_map(is_null(...), $attendues), array_map(is_null(...), $obtenues));
    }
}
