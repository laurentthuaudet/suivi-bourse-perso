<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Cours\DivisionPubliee;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Liste\Frise\FrisePortefeuille;
use App\Portefeuille\Liste\Frise\LigneDeFrise;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformancePortefeuille;
use App\Portefeuille\Performance\SerieCw8;
use App\Portefeuille\Performance\SerieJournaliere;

/**
 * Construction de la frise du portefeuille à partir de lignes écrites dans un test (données fictives) ; nous sommes le 10/12/2026.
 */
final class FriseDuPortefeuille
{
    public const string AUJOURDHUI = '2026-12-10';

    /**
     * Une ligne du test : ses opérations et ses cours conservés (par défaut, 100,00 € depuis le 03/01/2000).
     *
     * @param list<Operation> $operations
     *
     * @return array{Ligne, list<Operation>, CoursDeLaLigne}
     */
    public static function entree(Ligne $ligne, array $operations, ?CoursDeLaLigne $cours = null): array
    {
        return [$ligne, $operations, $cours ?? self::cours(['2000-01-03' => '100'])];
    }

    /**
     * @param list<array{Ligne, list<Operation>, CoursDeLaLigne}> $entrees
     */
    public static function frise(array $entrees, ?SerieCw8 $cw8 = null, string $aujourdhui = self::AUJOURDHUI): FrisePortefeuille
    {
        [$lignes, $chiffres] = self::lignes($entrees, $aujourdhui);

        return FrisePortefeuille::calculer($lignes, $cw8 ?? Fabrique::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable($aujourdhui), $chiffres);
    }

    /**
     * @param list<array{Ligne, list<Operation>, CoursDeLaLigne}> $entrees
     */
    public static function chiffres(array $entrees, string $aujourdhui = self::AUJOURDHUI): PerformancePortefeuille
    {
        return self::lignes($entrees, $aujourdhui)[1];
    }

    /**
     * @param list<array{Ligne, list<Operation>, CoursDeLaLigne}> $entrees
     *
     * @return array{list<LigneDeFrise>, PerformancePortefeuille}
     */
    private static function lignes(array $entrees, string $aujourdhui): array
    {
        $performances = [];
        $lignes = [];
        foreach ($entrees as [$ligne, $operations, $cours]) {
            $retenues = OperationsLigne::depuis($operations);
            $performance = CalculPerformance::ligne($ligne, $retenues);
            $performances[] = $performance;
            $lignes[] = new LigneDeFrise($performance, $retenues, FriseLigne::valeurDeLaLigne($performance, $retenues, $cours, new \DateTimeImmutable($aujourdhui)));
        }

        return [$lignes, CalculPerformance::portefeuille($performances)];
    }

    /**
     * Cours conservés d'une ligne, jour « AAAA-MM-JJ » => clôture ; devise étrangère, taux et divisions publiées facultatifs.
     *
     * @param array<string, string> $cours
     * @param array<string, string> $taux
     * @param list<DivisionPubliee> $divisions
     */
    public static function cours(array $cours, ?string $devise = null, array $taux = [], array $divisions = []): CoursDeLaLigne
    {
        return new CoursDeLaLigne(self::serie($cours), $devise, [] === $taux ? null : self::serie($taux), $divisions);
    }

    /**
     * Ligne sans aucun cours conservé : sa valeur n'est pas tracée sur sa frise (RG-178).
     */
    public static function sansCours(): CoursDeLaLigne
    {
        return CoursDeLaLigne::aucun();
    }

    /**
     * @param array<string, string> $valeurs
     */
    public static function serie(array $valeurs): SerieJournaliere
    {
        ksort($valeurs);

        return new SerieJournaliere(array_keys($valeurs), array_values(array_map(Fabrique::nombre(...), $valeurs)));
    }

    public static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }

    /**
     * Valeur d'une courbe `{j, c}` à un jour : celle de son plus récent point qui ne le dépasse pas.
     *
     * @param array{j: list<int>, c: list<int|null>}|null $courbe
     */
    public static function valeurAu(?array $courbe, string $date): ?int
    {
        self::assertNotNull($courbe);

        return FriseLigne::valeurAu($courbe, self::jour($date));
    }

    /**
     * Points d'une courbe `{j, c}` sous la forme « AAAA-MM-JJ » => centimes, sans les marqueurs de coupure.
     *
     * @param array{j: list<int>, c: list<int|null>}|null $courbe
     *
     * @return array<string, int>
     */
    public static function points(?array $courbe): array
    {
        self::assertNotNull($courbe);
        $points = [];
        foreach ($courbe['j'] as $i => $jour) {
            $centimes = $courbe['c'][$i];
            if (null !== $centimes) {
                $points[new \DateTimeImmutable('@'.($jour * 86_400))->format('Y-m-d')] = $centimes;
            }
        }

        return $points;
    }

    /**
     * Jours de coupure (valeur `null`) d'une courbe `{j, c}`.
     *
     * @param array{j: list<int>, c: list<int|null>}|null $courbe
     *
     * @return list<int>
     */
    public static function coupures(?array $courbe): array
    {
        self::assertNotNull($courbe);

        return array_values(array_filter($courbe['j'], static fn (int $jour, int $i): bool => null === $courbe['c'][$i], \ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Dernier jour d'une courbe `{j, c}`.
     *
     * @param array{j: list<int>, c: list<int|null>}|null $courbe
     */
    public static function dernierJour(?array $courbe): int
    {
        self::assertNotNull($courbe);

        return array_last($courbe['j']) ?? throw new \LogicException('La courbe est vide.');
    }

    /**
     * L'escalier de l'argent net engagé (couples [jour, centimes]) lu comme une courbe `{j, c}`.
     *
     * @param list<array{int, int|null}> $escalier
     *
     * @return array{j: list<int>, c: list<int|null>}
     */
    public static function courbeDeLEscalier(array $escalier): array
    {
        return ['j' => array_map(static fn (array $point): int => $point[0], $escalier), 'c' => array_map(static fn (array $point): ?int => $point[1], $escalier)];
    }

    /**
     * @phpstan-assert !null $valeur
     */
    private static function assertNotNull(mixed $valeur): void
    {
        if (null === $valeur) {
            throw new \LogicException('La courbe attendue n\'est pas tracée.');
        }
    }
}
