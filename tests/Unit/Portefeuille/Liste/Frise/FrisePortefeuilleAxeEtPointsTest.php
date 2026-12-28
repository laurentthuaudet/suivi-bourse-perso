<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste\Frise;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\FriseDuPortefeuille as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Axe, périodes de détention du portefeuille, points et infobulles de la frise du portefeuille (RG-196 à RG-199) ; nous sommes le 10/12/2026.
 */
final class FrisePortefeuilleAxeEtPointsTest extends TestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';

    // RG-196 — Section et axe

    #[TestDox('RG-196 — Sanofi soldée (transfert 05/01/2021, vente 01/03/2024) et LVMH détenue : l\'axe va du 05/01/2021 à aujourd\'hui, même si la valeur actuelle est plus ancienne (scénario « Une ligne détenue et une ligne soldée »)')]
    public function testRG196LigneDetenueEtLigneSoldee(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '700', '2026-11-30');

        $donnees = P::frise([
            P::entree($sanofi, [F::transfert($sanofi, '2021-01-05', '30', '-2400'), F::vente($sanofi, '2024-03-01', '30', '2696.50')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-02-03', '2', '-1200')]),
        ])->donnees();

        self::assertSame(P::jour('2021-01-05'), $donnees['debut']);
        self::assertSame(P::jour('2026-12-10'), $donnees['fin']);
    }

    #[TestDox('RG-196 — Lignes toutes soldées : l\'axe finit au plus récent point d\'opération, dividende perçu après la dernière vente compris (scénario « Lignes toutes soldées »)')]
    public function testRG196LignesToutesSoldees(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);

        $donnees = P::frise([P::entree($sanofi, [
            F::transfert($sanofi, '2021-01-05', '30', '-2400'),
            F::vente($sanofi, '2024-03-01', '30', '2696.50'),
            F::dividende($sanofi, '2024-05-10', '10'),
        ])])->donnees();

        self::assertSame(P::jour('2024-05-10'), $donnees['fin']);
    }

    #[TestDox('RG-196 — Axe de moins de 30 jours : étendu à 30 jours en reculant son début')]
    #[DataProvider('axesCourts')]
    public function testRG196AxeDeMoinsDe30Jours(string $achat, ?string $vente, string $debutAttendu, string $finAttendue): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '100', '2026-12-10');
        $operations = [F::achat($ligne, $achat, '1', '-100')];
        if (null !== $vente) {
            $operations[] = F::vente($ligne, $vente, '1', '110');
        }

        $donnees = P::frise([P::entree($ligne, $operations)])->donnees();

        self::assertSame(P::jour($debutAttendu), $donnees['debut']);
        self::assertSame(P::jour($finAttendue), $donnees['fin']);
    }

    /**
     * @return iterable<string, array{string, ?string, string, string}>
     */
    public static function axesCourts(): iterable
    {
        yield 'achat d\'aujourd\'hui' => ['2026-12-10', null, '2026-11-10', '2026-12-10'];
        yield 'achat et vente à 12 jours' => ['2026-03-01', '2026-03-13', '2026-02-11', '2026-03-13'];
    }

    #[TestDox('RG-196 — Graduations par année au-delà de deux ans, par mois sinon')]
    #[DataProvider('graduations')]
    public function testRG196Graduations(string $achat, string $attendu): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '100', '2026-12-10');

        self::assertSame($attendu, P::frise([P::entree($ligne, [F::achat($ligne, $achat, '1', '-100')])])->donnees()['graduations']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function graduations(): iterable
    {
        yield 'deux ans et un jour' => ['2024-12-09', 'annee'];
        yield 'exactement deux ans' => ['2024-12-10', 'mois'];
        yield 'quelques mois' => ['2026-06-01', 'mois'];
    }

    #[TestDox('RG-196 — Division non exclue antérieure à tout flux retenu : l\'axe commence à la division')]
    public function testRG196AxeCommenceALaDivision(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $donnees = P::frise([P::entree($ligne, [F::division($ligne, '2020-06-01', '2'), F::achat($ligne, '2021-01-05', '5', '-500'), F::vente($ligne, '2021-02-01', '5', '600')])])->donnees();

        self::assertSame(P::jour('2020-06-01'), $donnees['debut']);
    }

    #[TestDox('RG-198 / RG-196 / RG-204 — Ligne sans flux retenu (achat exclu) mais division non exclue : ni point, ni place sur l\'axe, ni légende « Division ou autre événement de titres », ni message (scénario « Division d\'une ligne sans flux retenu »)')]
    public function testRG198DivisionDUneLigneSansFluxRetenu(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $frise = P::frise([
            P::entree($alpha, [F::exclue(F::achat($alpha, '2019-01-02', '1', '-100')), F::division($alpha, '2020-06-10', '2')]),
            P::entree($lvmh, [F::achat($lvmh, '2024-01-02', '1', '-100')]),
        ]);
        $donnees = $frise->donnees();

        self::assertSame([[P::jour('2024-01-02')]], array_map(static fn (array $o): array => [$o['j']], $donnees['operations']));
        self::assertSame(P::jour('2024-01-02'), $donnees['debut']);
        self::assertNotContains('Division ou autre événement de titres', $frise->legende);
        self::assertSame([], $frise->ecartees);
        self::assertSame([], $frise->divisionsNonSuivies);
    }

    #[TestDox('RG-198 / RG-196 — Ligne avec achat exclu, division non exclue en 2020 et dividende retenu en 2021 : le point de division est présent et l\'axe commence à la division')]
    public function testRG198DivisionDUneLigneAvecUnDividendeRetenu(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');

        $donnees = P::frise([P::entree($ligne, [
            F::exclue(F::achat($ligne, '2019-01-02', '1', '-100')),
            F::division($ligne, '2020-06-10', '2'),
            F::dividende($ligne, '2021-03-01', '5'),
        ])])->donnees();

        self::assertSame([['division'], ['dividende']], array_map(static fn (array $o): array => $o['t'], $donnees['operations']));
        self::assertSame(P::jour('2020-06-10'), $donnees['debut']);
    }

    #[TestDox('RG-196 — Opération exclue la plus ancienne : l\'axe commence à la plus ancienne opération non exclue')]
    public function testRG196OperationExclueLaPlusAncienne(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $donnees = P::frise([P::entree($ligne, [
            F::exclue(F::dividende($ligne, '2019-01-02', '5')),
            F::achat($ligne, '2021-01-05', '1', '-100'),
            F::vente($ligne, '2021-03-05', '1', '110'),
        ])])->donnees();

        self::assertSame(P::jour('2021-01-05'), $donnees['debut']);
    }

    #[TestDox('RG-196 — Période du portefeuille d\'un seul jour : une bande [jour, jour] (au moins 2 pixels de large au dessin, RG-166)')]
    public function testRG196PeriodeDUnJour(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2025-06-02', '1', '-100'), F::vente($ligne, '2025-06-02', '1', '110')])])->donnees();

        self::assertSame([[P::jour('2025-06-02'), P::jour('2025-06-02')]], $donnees['bandes']);
        self::assertSame([P::jour('2025-06-02')], $donnees['ligne']['j'] ?? null);
    }

    // RG-197 — Périodes de détention du portefeuille

    #[TestDox('RG-197 — Sanofi détenue du 05/01/2021 au 01/03/2024, LVMH à partir du 03/02/2025 : deux périodes (scénario « Lignes détenues l\'une après l\'autre »)')]
    public function testRG197LignesLUneApresLAutre(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($sanofi, [F::achat($sanofi, '2021-01-05', '1', '-100'), F::vente($sanofi, '2024-03-01', '1', '110')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-02-03', '1', '-100')]),
        ])->donnees();

        self::assertSame([[P::jour('2021-01-05'), P::jour('2024-03-01')], [P::jour('2025-02-03'), P::jour('2026-12-10')]], $donnees['bandes']);
    }

    #[TestDox('RG-197 — Sanofi du 05/01/2021 au 01/03/2024, LVMH à partir du 02/01/2023 : une seule période commencée le 05/01/2021 (scénario « Lignes détenues en même temps »)')]
    public function testRG197LignesEnMemeTemps(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($sanofi, [F::achat($sanofi, '2021-01-05', '1', '-100'), F::vente($sanofi, '2024-03-01', '1', '110')]),
            P::entree($lvmh, [F::achat($lvmh, '2023-01-02', '1', '-100')]),
        ])->donnees();

        self::assertSame([[P::jour('2021-01-05'), P::jour('2026-12-10')]], $donnees['bandes']);
    }

    /**
     * @param list<array{string, string}> $bandesAttendues
     * @param list<string>                $coupuresAttendues
     */
    #[TestDox('RG-197 — Ligne A vendue entièrement le 01/03/2024 : un achat de B le même jour ne coupe pas la période, le lendemain la coupe (deux tronçons distincts)')]
    #[DataProvider('achatsDeB')]
    public function testRG197MemeJourOuLendemain(string $achatDeB, array $bandesAttendues, array $coupuresAttendues): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '1', '-100'), F::vente($a, '2024-03-01', '1', '110')]),
            P::entree($b, [F::achat($b, $achatDeB, '1', '-100')]),
        ])->donnees();

        self::assertSame(array_map(static fn (array $bande): array => [P::jour($bande[0]), P::jour($bande[1])], $bandesAttendues), $donnees['bandes']);
        self::assertSame(array_map(P::jour(...), $coupuresAttendues), P::coupures($donnees['ligne']));
        self::assertSame(array_map(P::jour(...), $coupuresAttendues), array_values(array_map(static fn (array $point): int => $point[0], array_filter($donnees['escalier'], static fn (array $point): bool => null === $point[1]))));
    }

    /**
     * @return iterable<string, array{string, list<array{string, string}>, list<string>}>
     */
    public static function achatsDeB(): iterable
    {
        yield 'le même jour : une période, sans coupure' => ['2024-03-01', [['2024-01-02', '2026-12-10']], []];
        yield 'le lendemain : deux périodes, coupure au lendemain de la vente' => ['2024-03-02', [['2024-01-02', '2024-03-01'], ['2024-03-02', '2026-12-10']], ['2024-03-02']];
    }

    #[TestDox('RG-197 — Une ligne vendue entièrement puis rachetée pendant que d\'autres lignes sont détenues : aucune coupure du portefeuille')]
    public function testRG197RachatPendantUneAutreDetention(): void
    {
        $a = F::ligne('A', 'FR0000000001', '100', '2026-12-09');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '1', '-100')]),
            P::entree($b, [F::achat($b, '2024-02-01', '1', '-100'), F::vente($b, '2024-03-01', '1', '110'), F::achat($b, '2024-05-01', '1', '-100')]),
        ])->donnees();

        self::assertSame([[P::jour('2024-01-02'), P::jour('2026-12-10')]], $donnees['bandes']);
        self::assertSame([], P::coupures($donnees['ligne']));
    }

    #[TestDox('RG-197 — Ligne écartée : ses périodes ne comptent pas ; seule détenue sur un intervalle, le portefeuille n\'a pas de période sur cet intervalle')]
    public function testRG197LigneEcartee(): void
    {
        $ecartee = F::ligne('Écartée', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $frise = P::frise([
            P::entree($ecartee, [F::achat($ecartee, '2023-01-02', '1', '-100'), F::vente($ecartee, '2023-06-01', '1', '110')], P::sansCours()),
            P::entree($b, [F::achat($b, '2024-01-02', '1', '-100')]),
        ]);

        self::assertSame([[P::jour('2024-01-02'), P::jour('2026-12-10')]], $frise->donnees()['bandes']);
        self::assertCount(1, $frise->ecartees);
    }

    #[TestDox('RG-197 — Division sans ratio : ligne écartée (périodes non calculables) ; division sans ratio exclue : ligne prise en compte')]
    public function testRG197DivisionSansRatio(): void
    {
        $sans = F::ligne('Sans ratio', 'FR0000000001', '100', '2026-12-09');
        $exclue = F::ligne('Exclue', 'FR0000000002', '100', '2026-12-09');

        $frise = P::frise([
            P::entree($sans, [F::achat($sans, '2024-01-02', '1', '-100'), F::division($sans, '2024-06-01', null)]),
            P::entree($exclue, [F::achat($exclue, '2025-01-02', '1', '-100'), F::exclue(F::division($exclue, '2025-06-01', null))]),
        ]);

        self::assertCount(1, $frise->ecartees);
        self::assertStringContainsString('Sans ratio', $frise->ecartees[0]);
        self::assertSame([[P::jour('2025-01-02'), P::jour('2026-12-10')]], $frise->donnees()['bandes']);
    }

    #[TestDox('RG-197 — Ligne dont les achats sont tous exclus : prise en compte, sans période ; son dividende daté d\'une période du portefeuille entre dans l\'argent net engagé')]
    public function testRG197AchatsTousExclus(): void
    {
        $sansAchat = F::ligne('Sans achat', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $frise = P::frise([
            P::entree($sansAchat, [F::exclue(F::achat($sansAchat, '2024-01-02', '1', '-100')), F::dividende($sansAchat, '2025-03-03', '30')]),
            P::entree($b, [F::achat($b, '2025-01-02', '1', '-100')]),
        ]);

        self::assertSame([], $frise->ecartees);
        self::assertSame([[P::jour('2025-01-02'), P::jour('2026-12-10')]], $frise->donnees()['bandes']);
        self::assertSame([[P::jour('2025-01-02'), 10000], [P::jour('2025-03-03'), 7000], [P::jour('2026-12-10'), 7000]], $frise->donnees()['escalier']);
    }

    #[TestDox('RG-197 — Quantité négative d\'une ligne (ventes supérieures aux achats retenus) : compte comme nulle, la période finit à la vente')]
    public function testRG197QuantiteNegative(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2024-01-02', '1', '-100'), F::vente($ligne, '2024-03-01', '3', '330')])])->donnees();

        self::assertSame([[P::jour('2024-01-02'), P::jour('2024-03-01')]], $donnees['bandes']);
    }

    // RG-198 — Points des opérations

    #[TestDox('RG-198 — Achat de LVMH et dividende de Sanofi le même jour : un seul élément, avec un point d\'achat et un point de dividende')]
    public function testRG198MemeJourDeuxTypes(): void
    {
        $lvmh = F::ligne('LVMH', self::LVMH);
        $sanofi = F::ligne('Sanofi', self::SANOFI);

        $operations = P::frise([
            P::entree($lvmh, [F::achat($lvmh, '2025-03-03', '1', '-100'), F::vente($lvmh, '2025-04-03', '1', '110')]),
            P::entree($sanofi, [F::achat($sanofi, '2025-01-03', '1', '-100'), F::dividende($sanofi, '2025-03-03', '5'), F::vente($sanofi, '2025-05-03', '1', '110')]),
        ])->donnees()['operations'];

        self::assertSame(['2025-01-03', '2025-03-03', '2025-04-03', '2025-05-03'], array_map(static fn (array $o): string => new \DateTimeImmutable('@'.($o['j'] * 86_400))->format('Y-m-d'), $operations));
        self::assertEqualsCanonicalizing(['achat', 'dividende'], $operations[1]['t']);
    }

    #[TestDox('RG-198 — Deux achats le même jour : un seul point orange au 02/01/2025 (scénario « Deux achats le même jour »)')]
    public function testRG198DeuxAchatsLeMemeJour(): void
    {
        $lvmh = F::ligne('LVMH', self::LVMH);
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $operations = P::frise([
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000')]),
            P::entree($nvidia, [F::achat($nvidia, '2025-01-02', '10', '-1380')]),
        ])->donnees()['operations'];

        self::assertCount(1, $operations);
        self::assertSame(['achat'], $operations[0]['t']);
        self::assertSame('02/01/2025', $operations[0]['d']);
    }

    #[TestDox('RG-198 — Opération exclue, de tout type : aucun point ; opérations d\'une ligne écartée : points affichés')]
    public function testRG198ExclueEtLigneEcartee(): void
    {
        $exclue = F::ligne('Sanofi', self::SANOFI);
        $ecartee = F::ligne('LVMH', self::LVMH);

        $frise = P::frise([
            P::entree($exclue, [F::achat($exclue, '2025-01-02', '1', '-100'), F::exclue(F::dividende($exclue, '2025-02-02', '5')), F::exclue(F::vente($exclue, '2025-03-02', '1', '110'))]),
            P::entree($ecartee, [F::achat($ecartee, '2025-04-02', '1', '-100')], P::sansCours()),
        ]);

        $jours = array_map(static fn (array $o): string => $o['d'], $frise->donnees()['operations']);
        self::assertSame(['02/01/2025', '02/04/2025'], $jours);
        self::assertCount(1, $frise->ecartees);
    }

    #[TestDox('RG-198 — Transfert entrant : point orange ; division, ratio renseigné ou non : point gris')]
    public function testRG198TransfertEtDivision(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $operations = P::frise([P::entree($ligne, [
            F::transfert($ligne, '2024-01-10', '5', '-500'),
            F::division($ligne, '2024-06-10', '10'),
            F::division($ligne, '2024-07-10', null),
            F::vente($ligne, '2024-08-10', '5', '600'),
        ])])->donnees()['operations'];

        self::assertSame([['achat'], ['division'], ['division'], ['vente']], array_map(static fn (array $o): array => $o['t'], $operations));
    }

    #[TestDox('RG-198 — Plusieurs centaines de jours d\'opérations : un élément par jour, dans l\'ordre chronologique')]
    public function testRG198CentainesDeJours(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);
        $operations = [];
        $jour = new \DateTimeImmutable('2024-01-02');
        for ($i = 0; $i < 400; ++$i) {
            $operations[] = F::dividende($ligne, $jour->modify(\sprintf('+%d days', $i))->format('Y-m-d'), '1');
        }
        $operations[] = F::achat($ligne, '2024-01-02', '1', '-100');

        $points = P::frise([P::entree($ligne, $operations)])->donnees()['operations'];

        $jours = array_column($points, 'j');
        $tries = array_unique($jours);
        sort($tries);
        self::assertCount(400, $points);
        self::assertSame($tries, $jours);
    }

    // RG-199 — Infobulle d'un point

    #[TestDox('RG-199 — Achats de 2 actions LVMH Moët Hennessy Louis Vuitton SE et de 10 actions NVIDIA Corp. le 02/01/2025 : une ligne par opération, par nom d\'instrument (scénario « Deux achats le même jour »)')]
    public function testRG199DeuxAchats(): void
    {
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA);
        $lvmh = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);

        $operations = P::frise([
            P::entree($nvidia, [F::achat($nvidia, '2025-01-02', '10', '-1380')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000')]),
        ])->donnees()['operations'];

        self::assertSame('02/01/2025', $operations[0]['d']);
        self::assertSame(['Achat de 2 actions LVMH Moët Hennessy Louis Vuitton SE : -1 000,00 €', 'Achat de 10 actions NVIDIA Corp. : -1 380,00 €'], $operations[0]['l']);
    }

    #[TestDox('RG-199 — Deux opérations de la même ligne le même jour : dans l\'ordre des opérations importées ; deux instruments : triés par nom, puis par ISIN pour un même nom')]
    public function testRG199Tri(): void
    {
        $a = F::ligne('Zeta', 'FR0000000009');
        $b = F::ligne('Alpha', 'FR0000000008');
        $c = F::ligne('Alpha', 'FR0000000007');

        $operations = P::frise([
            P::entree($a, [F::dividende($a, '2025-03-03', '1')]),
            P::entree($b, [F::dividende($b, '2025-03-03', '2')]),
            P::entree($c, [F::dividende($c, '2025-03-03', '3'), F::dividende($c, '2025-03-03', '4')]),
        ])->donnees()['operations'];

        self::assertSame(['Dividende de Alpha : 3,00 €', 'Dividende de Alpha : 4,00 €', 'Dividende de Alpha : 2,00 €', 'Dividende de Zeta : 1,00 €'], $operations[0]['l']);
    }

    #[TestDox('RG-199 — 10 opérations le même jour : les 10 lignes, sans « Et … » ; 11 : 9 lignes puis « Et 2 autres opérations. » ; 12 dividendes : 9 puis « Et 3 autres opérations. »')]
    #[DataProvider('nombresDOperations')]
    public function testRG199LimiteDe10Lignes(int $nombre, int $lignesAttendues, ?string $derniere): void
    {
        $entrees = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $ligne = F::ligne(\sprintf('Ligne %02d', $i), \sprintf('FR00000000%02d', $i));
            $entrees[] = P::entree($ligne, [F::dividende($ligne, '2025-03-03', '1')]);
        }

        $infobulle = P::frise($entrees)->donnees()['operations'][0]['l'];

        self::assertCount($lignesAttendues, $infobulle);
        self::assertSame($derniere ?? \sprintf('Dividende de Ligne %02d : 1,00 €', $nombre), $infobulle[$lignesAttendues - 1]);
        self::assertSame('Dividende de Ligne 01 : 1,00 €', $infobulle[0]);
    }

    /**
     * @return iterable<string, array{int, int, ?string}>
     */
    public static function nombresDOperations(): iterable
    {
        yield '10 opérations' => [10, 10, null];
        yield '11 opérations' => [11, 10, 'Et 2 autres opérations.'];
        yield '12 dividendes' => [12, 10, 'Et 3 autres opérations.'];
    }

    /**
     * @param callable(Ligne): Operation $operation
     */
    #[TestDox('RG-199 — Quantités 1, 1,5 et 2,5, vente, transfert entrant, dividende : « Achat de 1 action Sanofi : -700,00 € », « de 1,5 action », « de 2,5 actions », « Vente de 30 actions Sanofi : 2 696,50 € », « Transfert entrant de 30 actions Sanofi : -2 400,00 € », « Dividende de Sanofi : 100,80 € »')]
    #[DataProvider('textes')]
    public function testRG199Textes(callable $operation, string $attendu): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $operations = P::frise([P::entree($ligne, [$operation($ligne)])])->donnees()['operations'];

        self::assertSame([$attendu], $operations[0]['l']);
    }

    /**
     * @return iterable<string, array{callable(Ligne): Operation, string}>
     */
    public static function textes(): iterable
    {
        yield 'quantité 1' => [static fn (Ligne $l): Operation => F::achat($l, '2025-03-03', '1', '-700'), 'Achat de 1 action Sanofi : -700,00 €'];
        yield 'quantité 1,5' => [static fn (Ligne $l): Operation => F::achat($l, '2025-03-03', '1.5', '-700'), 'Achat de 1,5 action Sanofi : -700,00 €'];
        yield 'quantité 2,5' => [static fn (Ligne $l): Operation => F::achat($l, '2025-03-03', '2.5', '-700'), 'Achat de 2,5 actions Sanofi : -700,00 €'];
        yield 'vente' => [static fn (Ligne $l): Operation => F::vente($l, '2025-03-03', '30', '2696.50'), 'Vente de 30 actions Sanofi : 2 696,50 €'];
        yield 'transfert entrant' => [static fn (Ligne $l): Operation => F::transfert($l, '2025-03-03', '30', '-2400'), 'Transfert entrant de 30 actions Sanofi : -2 400,00 €'];
        yield 'dividende' => [static fn (Ligne $l): Operation => F::dividende($l, '2025-03-03', '100.80'), 'Dividende de Sanofi : 100,80 €'];
    }

    #[TestDox('RG-199 — Division d\'actions : « Division d\'actions de NVIDIA Corp. (ratio 10) » ou « (ratio à renseigner) » ; quantité de l\'export, non multipliée par une division postérieure')]
    public function testRG199Division(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $operations = P::frise([P::entree($ligne, [
            F::achat($ligne, '2025-01-02', '5', '-500'),
            F::division($ligne, '2025-06-10', '10'),
            F::division($ligne, '2025-07-10', null),
        ])])->donnees()['operations'];

        self::assertSame(['Achat de 5 actions NVIDIA Corp. : -500,00 €'], $operations[0]['l']);
        self::assertSame(['Division d\'actions de NVIDIA Corp. (ratio 10)'], $operations[1]['l']);
        self::assertSame(['Division d\'actions de NVIDIA Corp. (ratio à renseigner)'], $operations[2]['l']);
    }

    #[TestDox('RG-199 — Deux opérations le même jour dont une exclue : seule l\'opération non exclue est listée')]
    public function testRG199OperationExclue(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $operations = P::frise([P::entree($ligne, [F::achat($ligne, '2025-03-03', '2', '-200'), F::exclue(F::dividende($ligne, '2025-03-03', '5'))])])->donnees()['operations'];

        self::assertSame(['Achat de 2 actions Sanofi : -200,00 €'], $operations[0]['l']);
    }
}
