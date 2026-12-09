<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\CasPlanHistorique;
use App\Cours\PlanHistorique;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Demandes d'historique d'une ligne décidées d'après l'état conservé (RG-180 à RG-182, RG-186) ; nous sommes le mardi 08/12/2026.
 */
final class PlanHistoriqueLigneTest extends TestCase
{
    private const string JOUR = '2026-12-08';

    /**
     * @param array<string, string|bool|null> $o options : fin (soldée), periodique, couvert, sansResultat
     */
    private static function plan(?string $operation, ?string $plusAncienCours, ?string $dernierCours, ?string $rechargement, array $o = []): PlanHistorique
    {
        $date = static fn (string|bool|null $v): ?\DateTimeImmutable => \is_string($v) ? new \DateTimeImmutable($v) : null;

        return new PlanHistorique(
            $date($operation),
            $date($plusAncienCours),
            $date($dernierCours),
            $date($rechargement),
            new \DateTimeImmutable(self::JOUR),
            $date($o['fin'] ?? null),
            false !== ($o['periodique'] ?? true),
            $date($o['couvert'] ?? null),
            $date($o['sansResultat'] ?? null),
        );
    }

    private static function jour(?\DateTimeImmutable $date): ?string
    {
        return $date?->format('Y-m-d');
    }

    // RG-180 — Historique d'une ligne

    #[TestDox('RG-180 — Première actualisation, plus ancienne opération le samedi 01/02/2020 : du vendredi 31/01/2020 moins la marge de 14 jours au jour même')]
    public function testRG180PremiereActualisation(): void
    {
        $plan = self::plan('2020-02-01', null, null, null);

        self::assertSame(CasPlanHistorique::Complet, $plan->cas);
        self::assertSame('2020-01-18', self::jour($plan->complet?->du));
        self::assertNull($plan->complet?->au);
    }

    #[TestDox('RG-180 — Actualisation suivante : seuls le dernier jour conservé (02/12/2026), remplacé, et les jours suivants sont demandés')]
    public function testRG180ActualisationSuivante(): void
    {
        $plan = self::plan('2025-02-03', '2025-02-03', '2026-12-02', '2026-11-01');

        self::assertSame(CasPlanHistorique::Courant, $plan->cas);
        self::assertSame('2026-12-02', self::jour($plan->present?->du));
        self::assertNull($plan->present?->au);
        self::assertNull($plan->remontee);
    }

    #[TestDox('RG-180 — Aucune opération importée : rien n\'est demandé')]
    public function testRG180AucuneOperation(): void
    {
        self::assertSame(CasPlanHistorique::Rien, self::plan(null, '2025-02-03', '2026-12-02', '2026-11-01')->cas);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string, ?string, CasPlanHistorique, ?string}>
     */
    public static function lignesSoldees(): iterable
    {
        // [dernière opération, plus ancien cours, dernier cours, couvert jusqu'au, cas attendu, fin du présent demandé (inclus)]
        yield 'soldée couverte jusqu\'à sa dernière opération : aucune demande (scénario Sanofi)' => ['2024-03-01', '2021-01-05', '2024-03-01', '2024-03-01', CasPlanHistorique::Rien, null];
        yield 'soldée dont la dernière opération tombe un samedi, couverte : plus redemandée' => ['2024-03-02', '2021-01-05', '2024-03-01', '2024-03-02', CasPlanHistorique::Rien, null];
        yield 'soldée vendue le jour même, couverte à la veille : redemandée jusqu\'à sa vente' => ['2026-12-08', '2021-01-05', '2026-12-07', '2026-12-07', CasPlanHistorique::Courant, '2026-12-08'];
        yield 'soldée vendue hier, couverte hier : plus jamais' => ['2026-12-07', '2021-01-05', '2026-12-07', '2026-12-07', CasPlanHistorique::Rien, null];
        yield 'soldée dont l\'historique s\'arrête avant sa dernière opération : du dernier jour conservé à la dernière opération' => ['2024-03-01', '2021-01-05', '2024-02-01', null, CasPlanHistorique::Courant, '2024-03-01'];
    }

    #[DataProvider('lignesSoldees')]
    #[TestDox('RG-180 — Ligne soldée : historique demandé jusqu\'à sa dernière opération, puis plus jamais')]
    public function testRG180LigneSoldee(string $derniere, ?string $plusAncien, ?string $dernierCours, ?string $couvert, CasPlanHistorique $cas, ?string $fin): void
    {
        $plan = self::plan('2021-01-05', $plusAncien, $dernierCours, null, ['fin' => $derniere, 'periodique' => false, 'couvert' => $couvert]);

        self::assertSame($cas, $plan->cas);
        if (null === $fin) {
            self::assertNull($plan->present);
        } else {
            self::assertSame($dernierCours, self::jour($plan->present?->du));
            self::assertSame(new \DateTimeImmutable($fin)->modify('+1 day')->format('Y-m-d'), self::jour($plan->present?->au));
        }
    }

    #[TestDox('RG-180 / RG-182 — Ligne soldée sans cours conservé : première demande, historique complet jusqu\'à sa dernière opération (exclues comprises)')]
    public function testRG180SoldeeSansCours(): void
    {
        $plan = self::plan('2021-01-05', null, null, null, ['fin' => '2024-03-01', 'periodique' => false]);

        self::assertSame(CasPlanHistorique::Complet, $plan->cas);
        self::assertSame('2020-12-22', self::jour($plan->complet?->du));
        self::assertSame('2024-03-02', self::jour($plan->complet?->au));
    }

    #[TestDox('RG-180 — Ligne soldée puis rachetée : détenue, demandée jusqu\'au jour même')]
    public function testRG180SoldeePuisRachetee(): void
    {
        $plan = self::plan('2021-01-05', '2021-01-05', '2024-03-01', '2026-11-01', ['couvert' => '2024-03-01']);

        self::assertSame(CasPlanHistorique::Courant, $plan->cas);
        self::assertNull($plan->present?->au);
    }

    // RG-181 — Remontée

    /**
     * @return iterable<string, array{string, string, ?string}>
     */
    public static function remontees(): iterable
    {
        yield 'opération plus ancienne que le plus ancien cours (scénario du 15/05/2024)' => ['2024-05-15', '2025-02-03', '2024-05-01'];
        yield 'opération le jour du plus ancien cours : pas de remontée' => ['2025-02-03', '2025-02-03', null];
        yield 'opération postérieure au plus ancien cours : pas de remontée' => ['2025-03-03', '2025-02-03', null];
    }

    #[DataProvider('remontees')]
    #[TestDox('RG-181 — Remontée jusqu\'à la veille du plus ancien cours conservé, avec la marge de 14 jours, seulement si une opération le précède')]
    public function testRG181Remontee(string $operation, string $plusAncien, ?string $du): void
    {
        $plan = self::plan($operation, $plusAncien, '2026-12-02', '2026-11-01');

        self::assertSame($du, self::jour($plan->remontee?->du));
        if (null !== $du) {
            self::assertSame($plusAncien, self::jour($plan->remontee?->au));
            self::assertSame('2026-12-02', self::jour($plan->present?->du));
        }
    }

    #[TestDox('RG-181 — Ligne soldée couverte mais remontée due : remontée seule, sans demande du présent')]
    public function testRG181SoldeeCouverteAvecRemontee(): void
    {
        $plan = self::plan('2024-05-15', '2025-02-03', '2025-06-01', null, ['fin' => '2025-06-01', 'periodique' => false, 'couvert' => '2025-06-01']);

        self::assertSame(CasPlanHistorique::Courant, $plan->cas);
        self::assertNull($plan->present);
        self::assertSame('2024-05-01', self::jour($plan->remontee?->du));
    }

    // RG-182 — Rechargement périodique

    /**
     * @return iterable<string, array{?string, CasPlanHistorique}>
     */
    public static function rechargements(): iterable
    {
        yield 'jamais rechargé' => [null, CasPlanHistorique::Complet];
        yield '90 jours exactement : pas de rechargement' => ['2026-09-09', CasPlanHistorique::Courant];
        yield '91 jours : rechargement' => ['2026-09-08', CasPlanHistorique::Complet];
        yield 'scénario du 05/09/2026 (94 jours)' => ['2026-09-05', CasPlanHistorique::Complet];
        yield 'lignes chargées le même jour : même échéance (08/03/2027 : non)' => ['2026-12-08', CasPlanHistorique::Courant];
    }

    #[DataProvider('rechargements')]
    #[TestDox('RG-182 — Rechargement complet d\'une ligne détenue dont le dernier rechargement date de plus de 90 jours, ou n\'a jamais eu lieu')]
    public function testRG182RechargementPeriodique(?string $rechargement, CasPlanHistorique $cas): void
    {
        self::assertSame($cas, self::plan('2025-02-03', '2025-02-03', '2026-12-02', $rechargement)->cas);
    }

    #[TestDox('RG-182 — Ligne soldée : jamais rechargée périodiquement')]
    public function testRG182SoldeeJamaisRechargee(): void
    {
        $plan = self::plan('2021-01-05', '2021-01-05', '2024-02-01', '2020-01-01', ['fin' => '2024-03-01', 'periodique' => false, 'couvert' => '2024-02-01']);

        self::assertSame(CasPlanHistorique::Courant, $plan->cas);
    }

    // RG-186 — Demande sans résultat espacée

    /**
     * @return iterable<string, array{?string, ?string, CasPlanHistorique, bool}>
     */
    public static function attentes(): iterable
    {
        // [cours conservé (plus ancien et dernier), sans résultat le, cas attendu, remontée demandée]
        yield 'aucun cours, attente de 90 jours : aucune demande' => [null, '2026-09-09', CasPlanHistorique::Rien, false];
        yield 'aucun cours, 91 jours : redemandé' => [null, '2026-09-08', CasPlanHistorique::Complet, false];
        yield 'remontée sans résultat, 90 jours : pas de remontée, jours récents demandés' => ['2025-02-03', '2026-09-09', CasPlanHistorique::Courant, false];
        yield 'remontée sans résultat, 91 jours : remontée renouvelée' => ['2025-02-03', '2026-09-08', CasPlanHistorique::Courant, true];
    }

    #[DataProvider('attentes')]
    #[TestDox('RG-186 — La demande complète ou la remontée n\'est renouvelée qu\'au bout de 90 jours ; les jours récents restent demandés')]
    public function testRG186Attente(?string $cours, string $sansResultat, CasPlanHistorique $cas, bool $remontee): void
    {
        $plan = self::plan('2024-05-15', $cours, null === $cours ? null : '2026-12-02', '2026-11-01', ['sansResultat' => $sansResultat]);

        self::assertSame($cas, $plan->cas);
        self::assertSame($remontee, null !== $plan->remontee);
        if (null !== $cours && CasPlanHistorique::Courant === $cas) {
            self::assertSame('2026-12-02', self::jour($plan->present?->du));
        }
    }

    #[TestDox('RG-186 — Attente en cours et rechargement périodique dû (RG-182) : le rechargement a lieu')]
    public function testRG186AttenteEtRechargementPeriodique(): void
    {
        self::assertSame(CasPlanHistorique::Complet, self::plan('2024-05-15', '2025-02-03', '2026-12-02', '2026-09-05', ['sansResultat' => '2026-12-01'])->cas);
    }

    #[TestDox('RG-186 — Import d\'une opération encore plus ancienne pendant l\'attente : pas de nouvelle remontée avant la fin des 90 jours')]
    public function testRG186OperationEncorePlusAncienne(): void
    {
        self::assertNull(self::plan('2020-01-01', '2025-02-03', '2026-12-02', '2026-11-01', ['sansResultat' => '2026-12-01'])->remontee);
    }
}
