<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\CasPlanCw8;
use App\Cours\PlanHistoriqueCw8;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Demandes d'historique du CW8 décidées d'après l'état conservé ; nous sommes le mardi 08/12/2026.
 */
final class PlanHistoriqueCw8Test extends TestCase
{
    private const string JOUR = '2026-12-08';

    #[TestDox('RG-106 — Aucune opération importée : rien n\'est demandé, cours conservés ou non, rechargement daté ou non')]
    public function testRG106AucuneOperation(): void
    {
        foreach ([[null, null, null], ['2020-01-31', '2026-12-02', '2026-09-05']] as [$ancien, $dernier, $rechargement]) {
            $plan = self::plan(null, $ancien, $dernier, $rechargement);

            self::assertSame(CasPlanCw8::Rien, $plan->cas);
            self::assertNull($plan->complet);
            self::assertNull($plan->present);
            self::assertNull($plan->remontee);
        }
    }

    #[TestDox('RG-106 — Aucun cours conservé : rechargement complet depuis le dernier jour coté au plus tard le jour de la plus ancienne opération (marge de 14 jours), jusqu\'au jour même (scénario « Première actualisation »)')]
    public function testRG106AucunCoursConserve(): void
    {
        $plan = self::plan('2020-02-01', null, null, '2026-12-05');

        self::assertSame(CasPlanCw8::Complet, $plan->cas);
        self::assertSame('2020-01-18', $plan->complet?->du->format('Y-m-d'));
        self::assertNull($plan->complet->au);
        self::assertNull($plan->present);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function presentDemande(): iterable
    {
        yield 'dernier cours du jour même' => ['2026-12-08', '2026-12-08'];
        yield 'dernier cours un vendredi, actualisation le dimanche (même demande, la date du jour change)' => ['2026-12-04', '2026-12-04'];
        yield 'actualisation suivante (scénario)' => ['2026-12-02', '2026-12-02'];
    }

    #[DataProvider('presentDemande')]
    #[TestDox('RG-106 — Cas courant : seuls les cours du dernier jour conservé, inclus, jusqu\'au jour même sont demandés, sans marge')]
    public function testRG106PresentDepuisLeDernierJourConserve(string $dernier, string $attendu): void
    {
        $plan = self::plan('2020-02-01', '2020-01-31', $dernier, '2026-11-01');

        self::assertSame(CasPlanCw8::Courant, $plan->cas);
        self::assertSame($attendu, $plan->present?->du->format('Y-m-d'));
        self::assertNull($plan->present->au);
        self::assertNull($plan->remontee);
    }

    /**
     * @return iterable<string, array{string, string, ?string, ?string}>
     */
    public static function remontee(): iterable
    {
        yield 'opération le jour même du plus ancien cours : aucune remontée' => ['2020-01-31', '2020-01-31', null, null];
        yield 'opération après le plus ancien cours : aucune remontée' => ['2020-03-02', '2020-01-31', null, null];
        yield 'opération le samedi, plus ancien cours le lundi suivant : remontée depuis le vendredi précédent (avec marge)' => ['2020-02-01', '2020-02-03', '2020-01-18', '2020-02-03'];
        yield 'opération du 15/05/2019, cours depuis le 31/01/2020 (scénario)' => ['2019-05-15', '2020-01-31', '2019-05-01', '2020-01-31'];
        yield 'opération antérieure à la cotation (05/01/2009, premier cours le 16/06/2009) : remontée à chaque fois' => ['2009-01-05', '2009-06-16', '2008-12-22', '2009-06-16'];
    }

    #[DataProvider('remontee')]
    #[TestDox('RG-158 — La remontée vers le passé n\'est due que si la plus ancienne opération (exclues comprises) précède le plus ancien cours conservé ; elle s\'arrête avant lui')]
    public function testRG158Remontee(string $operation, string $plusAncienCours, ?string $du, ?string $au): void
    {
        $plan = self::plan($operation, $plusAncienCours, '2026-12-02', '2026-11-01');

        self::assertSame(CasPlanCw8::Courant, $plan->cas);
        self::assertSame($du, $plan->remontee?->du->format('Y-m-d'));
        self::assertSame($au, $plan->remontee?->au?->format('Y-m-d'));
    }

    #[TestDox('RG-158 — Remontée due la même fois qu\'un rechargement complet : le plan est complet, sans demande séparée')]
    public function testRG158RemonteeCouverteParLeRechargementComplet(): void
    {
        $plan = self::plan('2019-05-15', '2020-01-31', '2026-12-02', null);

        self::assertSame(CasPlanCw8::Complet, $plan->cas);
        self::assertNull($plan->remontee);
        self::assertNull($plan->present);
    }

    /**
     * @return iterable<string, array{string, ?string, bool}>
     */
    public static function rechargementComplet(): iterable
    {
        yield 'jamais daté' => [self::JOUR, null, true];
        yield 'il y a 90 jours exactement' => [self::JOUR, '2026-09-09', false];
        yield 'il y a 91 jours' => [self::JOUR, '2026-09-08', true];
        yield 'il y a 94 jours (scénario du 05/09/2026)' => [self::JOUR, '2026-09-05', true];
        yield 'rechargement du jour même' => [self::JOUR, self::JOUR, false];
        yield '08/03/2027 : 90 jours après le 08/12/2026' => ['2027-03-08', '2026-12-08', false];
        yield '09/03/2027 : 91 jours après le 08/12/2026' => ['2027-03-09', '2026-12-08', true];
        yield 'passage à l\'heure d\'été : 90 jours calendaires' => ['2026-06-24', '2026-03-26', false];
        yield 'passage à l\'heure d\'été : 91 jours calendaires' => ['2026-06-25', '2026-03-26', true];
        yield 'passage à l\'heure d\'hiver : 91 jours calendaires' => ['2026-12-27', '2026-09-27', true];
    }

    #[DataProvider('rechargementComplet')]
    #[TestDox('RG-159 — Rechargement complet si le dernier date de plus de 90 jours calendaires ou n\'a jamais eu lieu ; pas à 90 jours exactement')]
    public function testRG159Delai(string $jour, ?string $dernierRechargement, bool $complet): void
    {
        $plan = self::plan('2020-02-01', '2020-01-31', '2026-12-02', $dernierRechargement, $jour);

        self::assertSame($complet ? CasPlanCw8::Complet : CasPlanCw8::Courant, $plan->cas);
    }

    #[TestDox('RG-159 — Aucun cours conservé alors qu\'un rechargement complet récent est daté : rechargement complet')]
    public function testRG159AucunCoursConserveMaisRechargementRecent(): void
    {
        self::assertSame(CasPlanCw8::Complet, self::plan('2020-02-01', null, null, self::JOUR)->cas);
    }

    private static function plan(?string $operation, ?string $plusAncienCours, ?string $dernierCours, ?string $rechargement, string $jour = self::JOUR): PlanHistoriqueCw8
    {
        return new PlanHistoriqueCw8(
            null === $operation ? null : new \DateTimeImmutable($operation),
            null === $plusAncienCours ? null : new \DateTimeImmutable($plusAncienCours),
            null === $dernierCours ? null : new \DateTimeImmutable($dernierCours),
            null === $rechargement ? null : new \DateTimeImmutable($rechargement),
            new \DateTimeImmutable($jour),
        );
    }
}
