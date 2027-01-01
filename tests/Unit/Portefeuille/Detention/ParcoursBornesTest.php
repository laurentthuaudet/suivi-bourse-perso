<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Detention;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Enum\TypeOperation;
use App\Portefeuille\Detention\ParcoursQuantites;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Quantités au début et à la fin d'une période (RG-280, RG-281) : 10 actions achetées le 02/03/2026, données fictives.
 */
final class ParcoursBornesTest extends TestCase
{
    private const string JOUR = '2026-06-15';

    #[DataProvider('jourDuDebut')]
    #[TestDox('RG-280 — Quantité au début : divisions et effets du jour comptés, ni achats ni ventes')]
    public function testRG280QuantiteAuDebut(string $cas, string $attendue): void
    {
        self::assertSame($attendue, self::parcours($cas)->quantiteAvantAchats(self::JOUR)->round(0)->value);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function jourDuDebut(): iterable
    {
        yield 'jour sans opération : la veille' => ['rien', '10'];
        yield 'achat ce jour, non compté' => ['achat', '10'];
        yield 'vente totale ce jour, non comptée' => ['vente', '10'];
        yield 'division de ratio 2 ce jour' => ['division', '20'];
        yield 'effet ce jour' => ['effet', '4'];
        yield 'actions reçues ce jour, non comptées' => ['reception', '10'];
    }

    #[DataProvider('jourDeFin')]
    #[TestDox('RG-281 — Quantité à la fin : toutes les opérations du jour comptées')]
    public function testRG281QuantiteALaFin(string $cas, ?string $jour, string $attendue): void
    {
        self::assertSame($attendue, self::parcours($cas)->quantiteAuSoir($jour)->round(0)->value);
    }

    /**
     * @return iterable<string, array{string, string|null, string}>
     */
    public static function jourDeFin(): iterable
    {
        yield 'achat du jour' => ['achat', self::JOUR, '15'];
        yield 'vente du jour' => ['vente', self::JOUR, '0'];
        yield 'actions reçues du jour' => ['reception', self::JOUR, '12' /* 10 + 2 */];
        yield 'la veille, sans elles' => ['achat', '2026-06-14', '10'];
        yield 'avant toute opération' => ['achat', '2026-01-01', '0'];
        yield 'sans fin : après la dernière opération' => ['vente', null, '0'];
    }

    #[TestDox('RG-281 — Jours restreints à la période, fin ouverte quand elle finit aujourd\'hui')]
    public function testRG281JoursDeLaPeriode(): void
    {
        $parcours = self::parcours('achat');
        $debut = new \DateTimeImmutable('2026-03-03');

        self::assertSame([], array_keys($parcours->entre($debut, new \DateTimeImmutable('2026-06-14'))->jours));
        self::assertSame([self::JOUR], array_keys($parcours->entre($debut, new \DateTimeImmutable(self::JOUR))->jours));
        self::assertSame([self::JOUR], array_keys($parcours->entre($debut, null)->jours));
    }

    private static function parcours(string $cas): ParcoursQuantites
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2026-03-02', '10', '-1000')];
        $effets = [];
        $receptions = [];
        if ('achat' === $cas) {
            $operations[] = F::achat($ligne, self::JOUR, '5', '-500');
        } elseif ('vente' === $cas) {
            $operations[] = F::vente($ligne, self::JOUR, '10', '1000');
        } elseif ('division' === $cas) {
            $operations[] = F::division($ligne, self::JOUR, '2');
        } elseif ('effet' === $cas) {
            $evenement = F::operation($ligne, TypeOperation::Scission, self::JOUR, null, null);
            $operations[] = $evenement;
            $effets[] = EffetTitres::deLEvenement($evenement, null, F::nombre('10'), F::nombre('4'));
        } elseif ('reception' === $cas) {
            $receptions[] = self::reception($ligne, self::JOUR, '2');
        }

        return ParcoursQuantites::parcourir($operations, $effets, $receptions);
    }

    private static function reception(Ligne $ligne, string $jour, string $nombre): ActionsRecues
    {
        $origine = F::ligne('Origine', 'FR0000000009');
        $scission = F::operation($origine, TypeOperation::Scission, $jour, null, null);

        return new ActionsRecues($scission, $ligne, F::nombre($nombre));
    }
}
