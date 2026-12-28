<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\SerieJournaliere;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Caractérisation de la quantité avant les ventes du jour qui clôt une période (RG-192) ; cours constant de 100,00 €.
 */
final class ValeurLigneCaracterisationTest extends TestCase
{
    /**
     * Opérations [type, date, quantité (ratio pour une division)] ; valeur attendue en centimes par jour.
     *
     * @return iterable<string, array{list<array{string, string, string}>, array<string, int|null>}>
     */
    public static function periodesCloses(): iterable
    {
        yield 'RG-192 — division le jour de la vente totale' => [
            [['achat', '2025-01-02', '10'], ['division', '2025-02-03', '2'], ['vente', '2025-02-03', '20']],
            ['2025-01-02' => 100000, '2025-02-03' => 200000],
        ];
        yield 'RG-192 — achat et deux ventes le jour qui clôt la période' => [
            [['achat', '2025-01-02', '10'], ['achat', '2025-02-03', '5'], ['vente', '2025-02-03', '6'], ['vente', '2025-02-03', '9']],
            ['2025-01-02' => 100000, '2025-02-03' => 150000],
        ];
        yield 'RG-192 — ventes supérieures à la quantité détenue' => [
            [['achat', '2025-01-02', '5'], ['vente', '2025-02-03', '8']],
            ['2025-01-02' => 50000, '2025-02-03' => 50000],
        ];
        yield 'RG-192 / RG-191 — deux périodes closes, la seconde après un solde négatif' => [
            [['achat', '2025-01-02', '5'], ['vente', '2025-02-03', '8'], ['achat', '2025-03-03', '7'], ['vente', '2025-04-02', '4']],
            ['2025-01-02' => 50000, '2025-02-03' => 50000, '2025-02-04' => null, '2025-03-03' => 40000, '2025-04-02' => 40000],
        ];
    }

    /**
     * @param list<array{string, string, string}> $definitions
     * @param array<string, int|null>             $attendu
     */
    #[TestDox('RG-192 — Valeur avant les ventes le jour qui clôt une période')]
    #[DataProvider('periodesCloses')]
    public function testRG192QuantiteAvantLesVentes(array $definitions, array $attendu): void
    {
        $ligne = F::ligne();
        $operations = OperationsLigne::depuis(array_map(static fn (array $d): Operation => match ($d[0]) {
            'achat' => F::achat($ligne, $d[1], $d[2], '-100'),
            'vente' => F::vente($ligne, $d[1], $d[2], '100'),
            default => F::division($ligne, $d[1], $d[2]),
        }, $definitions));

        $donnees = FriseLigne::calculer(
            CalculPerformance::ligne($ligne, $operations),
            $operations,
            F::serieCw8(['2000-01-03' => '100']),
            new \DateTimeImmutable('2026-12-09'),
            new CoursDeLaLigne(
                new SerieJournaliere(['2025-01-02', '2025-02-03'], [F::nombre('100'), F::nombre('100')]),
                divisions: [new DivisionPubliee('2025-02-03', F::nombre('2'), F::nombre('1'))],
            ),
        )->donnees()['ligne'];
        self::assertNotNull($donnees);

        $valeurs = [];
        foreach ($donnees['j'] as $indice => $jour) {
            $valeurs[new \DateTimeImmutable('@'.($jour * 86_400))->format('Y-m-d')] = $donnees['c'][$indice];
        }

        self::assertSame($attendu, $valeurs);
    }
}
