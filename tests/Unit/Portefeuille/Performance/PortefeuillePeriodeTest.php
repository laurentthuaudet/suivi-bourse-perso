<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PortefeuillePeriode;
use App\Portefeuille\Periode\Periode;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Le portefeuille d'une période (RG-288, RG-291, RG-293), données fictives : du 01/12/2025 au 01/12/2026, Alpha passe de 1 000 à 1 100 €,
 * Beta de 2 000 à 2 100 €, et Gamma n'a aucun cours au début.
 */
final class PortefeuillePeriodeTest extends TestPeriode
{
    private const string DEBUT = '2025-12-01';
    private const string FIN = '2026-12-01';
    private const array CW8 = ['2025-12-01' => '500', '2026-12-01' => '525'];

    #[TestDox('RG-288 — Ligne écartée : absente de tous les chiffres clés et de la comparaison au CW8, annoncée par son nom (scénarios)')]
    public function testRG288LignesEcartees(): void
    {
        $portefeuille = self::composer([self::alpha(), self::beta(), self::gamma()]);

        self::assertSame(['Gamma'], $portefeuille->nomsEcartes);
        self::assertCount(3, $portefeuille->lignes);
        $chiffres = $portefeuille->chiffres;
        self::assertSame(['3000.00', '0.00', '3000.00', '3200.00', '200.00'], array_map(
            self::montant(...),
            [$chiffres->totalInvesti, $chiffres->totalPercu, $chiffres->argentNetEngage(), $chiffres->valeurActuelle, $chiffres->gainTotal],
        ));
        // 3 200 / 3 000 sur la période ; le CW8 fait 525 / 500.
        self::assertEqualsWithDelta(3200 / 3000 - 1, $chiffres->rendementPeriode, 0.0001);
        self::assertEqualsWithDelta(0.05, $portefeuille->cw8->rendement, 0.0001);
        self::assertEqualsWithDelta((3200 / 3000 - 1.05) * 100, $portefeuille->cw8->ecartRendement, 0.01);
    }

    #[TestDox('RG-288 — CL-55 : ratio manquant sur une ligne soldée qui a un flux dans la période, écartée')]
    public function testRG288RatioManquantSurUneLigneSoldee(): void
    {
        $solde = F::ligne('Delta', 'FR0000000004');
        $portefeuille = self::composer([self::alpha(), self::calculee($solde, [
            F::achat($solde, '2024-01-08', '10', '-600'),
            F::vente($solde, '2024-03-01', '10', '700'),
            F::division($solde, '2024-02-05', null),
            F::dividende($solde, '2026-05-15', '40'),
        ], [])]);

        self::assertSame(['Delta'], $portefeuille->nomsEcartes);
        self::assertSame('0.00', self::montant($portefeuille->chiffres->totalPercu));
        self::assertSame('100.00', self::montant($portefeuille->chiffres->gainTotal));
    }

    #[TestDox('RG-288 — CL-63 à CL-65 : aucun montant de l\'écartée, masquée non annoncée, sans effet sur la comparaison au CW8')]
    public function testRG288NiMontantNiCoursDuCw8(): void
    {
        $gamma = F::ligne('Gamma', 'FR0000000003', '50', self::FIN);
        // Écartée avec un dividende ; son premier flux précède le plus ancien cours du CW8.
        $ecartee = self::calculee($gamma, [F::achat($gamma, '2025-12-01', '10', '-400'), F::dividende($gamma, '2026-05-15', '40'), F::achat($gamma, '2020-01-06', '10', '-300')], []);
        $masquee = F::ligne('Epsilon', 'FR0000000005');
        $portefeuille = self::composer([
            self::alpha(),
            $ecartee,
            self::calculee($masquee, [F::achat($masquee, '2020-01-06', '10', '-300'), F::vente($masquee, '2020-02-03', '10', '350')], []),
        ]);

        self::assertSame(['Gamma'], $portefeuille->nomsEcartes);
        self::assertSame(1, $portefeuille->nombreMasquees);
        self::assertSame(['1000.00', '0.00'], [self::montant($portefeuille->chiffres->totalInvesti), self::montant($portefeuille->chiffres->totalPercu)]);
        self::assertNull($portefeuille->cw8->jourSansCours);
        self::assertEqualsWithDelta(0.05, $portefeuille->cw8->rendement, 0.0001);
    }

    #[TestDox('RG-288 — CL-68 : toutes les lignes écartées, tous les chiffres clés à « — »')]
    public function testRG288ToutesEcartees(): void
    {
        $chiffres = self::composer([self::gamma()])->chiffres;

        self::assertSame([null, null, null, null, null, null, null], [
            $chiffres->totalInvesti, $chiffres->totalPercu, $chiffres->argentNetEngage(), $chiffres->valeurActuelle, $chiffres->gainTotal,
            $chiffres->performance, $chiffres->rendementPeriode,
        ]);
    }

    #[TestDox('RG-288 — CL-72, CL-74 : mention du CW8 absente, colonne des lignes calculée quand elle le peut')]
    public function testRG288MentionCw8(): void
    {
        // Total investi nul : un dividende seul.
        $solde = F::ligne('Delta', 'FR0000000004');
        $dividende = self::composer([self::calculee($solde, [
            F::achat($solde, '2024-01-08', '10', '-600'), F::vente($solde, '2024-03-01', '10', '700'), F::dividende($solde, '2026-05-15', '40'),
        ], [])]);
        self::assertNull($dividende->cw8->rendement);
        self::assertNull($dividende->lignes[0]->ecartCw8());

        $sansCw8 = self::composer([self::alpha()], cw8: []);
        self::assertNull($sansCw8->cw8->rendement);
        self::assertNull($sansCw8->lignes[0]->ecartCw8());

        // Période d'un jour : pas de rendement du portefeuille, mais un écart par ligne.
        $periode = self::periode(self::FIN, self::FIN, true);
        $unJour = PortefeuillePeriode::composer([self::calculee(...self::definition('Alpha', '100', '110'), periode: $periode)], F::serieCw8(self::CW8), $periode);
        self::assertNull($unJour->chiffres->rendementPeriode);
        self::assertNull($unJour->cw8->rendement);
        self::assertEqualsWithDelta(0.0, $unJour->lignes[0]->ecartCw8(), 0.01);
    }

    #[TestDox('RG-287 / RG-15 — Ligne qui a tout perdu : rendement « -100,00 % » pour elle, « — » pour le portefeuille')]
    public function testRG287PerteTotale(): void
    {
        $delta = F::ligne('Delta', 'FR0000000004');
        $portefeuille = self::composer([self::calculee($delta, [
            F::achat($delta, '2024-01-08', '10', '-600'), F::vente($delta, '2026-03-02', '10', '0'),
        ], [self::DEBUT => '100'])]);

        self::assertSame('-100.00', $portefeuille->lignes[0]->rendementTotal()?->round(2)->value);
        self::assertSame('-1000.00', self::montant($portefeuille->chiffres->gainTotal));
        self::assertNull($portefeuille->chiffres->rendementPeriode);
        self::assertNull($portefeuille->chiffres->performance);
    }

    #[TestDox('RG-289 — Performance annualisée du portefeuille sans solution : l\'écart des rendements de la période est donné')]
    public function testRG289EcartSansPerformanceAnnualisee(): void
    {
        $portefeuille = self::troisJours(['2026-03-02' => '500', '2026-03-05' => '510']);

        self::assertNull($portefeuille->chiffres->performance);
        self::assertNull($portefeuille->cw8->performance);
        self::assertEqualsWithDelta(-0.11, $portefeuille->chiffres->rendementPeriode, 0.0001);
        self::assertEqualsWithDelta(0.02, $portefeuille->cw8->rendement, 0.0001);
        self::assertEqualsWithDelta(-13.0, $portefeuille->cw8->ecartRendement, 0.01);
    }

    #[TestDox('RG-104 — Performance annualisée du portefeuille sans solution et cours du CW8 manquant : « — » seul')]
    public function testRG104SansPerformanceNiCoursDuCw8(): void
    {
        $cw8 = self::troisJours(['2026-03-03' => '500', '2026-03-05' => '510'])->cw8;

        self::assertNull($cw8->jourSansCours);
        self::assertNull($cw8->performance);
        self::assertNull($cw8->rendement);
    }

    /**
     * Alpha passe de 1 000,00 à 890,00 € du 02/03 au 05/03/2026, période trop courte pour une performance annualisée.
     *
     * @param array<string, string> $cw8
     */
    private static function troisJours(array $cw8): PortefeuillePeriode
    {
        $periode = self::periode('2026-03-02', '2026-03-05');
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', self::FIN);
        $alpha = self::calculee($ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], ['2026-03-02' => '100', '2026-03-05' => '89'], $periode);

        return PortefeuillePeriode::composer([$alpha], F::serieCw8($cw8), $periode);
    }

    #[TestDox('RG-283 / RG-288 — CL-43 : division sans équivalent après le cours retenu, ligne écartée et nommée au lieu de 12 000,00 €')]
    public function testRG283DivisionApresLeCoursRetenu(): void
    {
        // 10 actions à 120,00 €, divisées par 10 le 15/06/2026 ; dernier cours conservé le 29/05 ; période à partir du 30/06.
        $periode = self::periode('2026-06-30', self::FIN, true);
        $gamma = F::ligne('Gamma', 'FR0000000003', '12', self::FIN);
        $divisee = self::calculee($gamma, [F::achat($gamma, '2024-01-08', '10', '-1000'), F::division($gamma, '2026-06-15', '10')], ['2026-05-29' => '120'], $periode);

        $portefeuille = PortefeuillePeriode::composer([$divisee], F::serieCw8(self::CW8), $periode);

        self::assertNull($divisee->valeurAuDebut);
        self::assertSame('2026-06-30', $divisee->valeurInconnueAu?->format('Y-m-d'));
        self::assertNull($divisee->gain);
        self::assertSame(['Gamma'], $portefeuille->nomsEcartes);
        self::assertNull($portefeuille->chiffres->gainTotal);
    }

    #[TestDox('RG-291 — Aucune ligne concernée : montants nuls, rendement et performances « — »')]
    public function testRG291AucuneLigneConcernee(): void
    {
        $solde = F::ligne('Delta', 'FR0000000004');
        $portefeuille = self::composer([self::calculee($solde, [F::achat($solde, '2024-01-08', '10', '-600'), F::vente($solde, '2024-03-01', '10', '700')], [])]);

        self::assertSame([], $portefeuille->lignes);
        self::assertSame(1, $portefeuille->nombreMasquees);
        $chiffres = $portefeuille->chiffres;
        self::assertSame(['0.00', '0.00', '0.00', '0.00', '0.00'], array_map(
            self::montant(...),
            [$chiffres->totalInvesti, $chiffres->totalPercu, $chiffres->argentNetEngage(), $chiffres->valeurActuelle, $chiffres->gainTotal],
        ));
        self::assertSame([null, null], [$chiffres->performance, $chiffres->rendementPeriode]);
        self::assertNull($portefeuille->cw8->performance);
        self::assertNull($portefeuille->cw8->rendement);
    }

    #[TestDox('RG-293 — Total des valeurs au début des lignes comptées (CL-66 : sans l\'écartée ; CL-88 : absent sans action détenue au début)')]
    public function testRG293TotalAuDebut(): void
    {
        // Gamma : valeur au début connue, mais sans cours aujourd'hui, donc écartée.
        $gamma = F::ligne('Gamma', 'FR0000000003');
        $ecartee = self::calculee($gamma, [F::achat($gamma, '2024-01-08', '10', '-300')], [self::DEBUT => '40']);

        self::assertSame('3000.00', self::montant(self::composer([self::alpha(), self::beta(), $ecartee])->totalAuDebut));

        $recente = F::ligne('Delta', 'FR0000000004', '50', self::FIN);
        self::assertNull(self::composer([self::calculee($recente, [F::achat($recente, '2026-02-02', '10', '-400')], [])])->totalAuDebut);
    }

    private static function annee(): Periode
    {
        return self::periode(self::DEBUT, self::FIN, true);
    }

    /**
     * @param list<PerformanceLigne> $lignes
     * @param array<string, string>  $cw8
     */
    private static function composer(array $lignes, array $cw8 = self::CW8): PortefeuillePeriode
    {
        return PortefeuillePeriode::composer($lignes, F::serieCw8($cw8), self::annee());
    }

    /**
     * @param list<Operation>       $operations
     * @param array<string, string> $cours
     */
    private static function calculee(Ligne $ligne, array $operations, array $cours, ?Periode $periode = null): PerformanceLigne
    {
        return self::surPeriode($periode ?? self::annee(), $ligne, $operations, F::coursDeLaLigne($cours));
    }

    /**
     * 10 actions achetées en 2024, au cours donné au début et aujourd'hui.
     *
     * @return array{Ligne, list<Operation>, array<string, string>}
     */
    private static function definition(string $nom, string $auDebut, string $aujourdhui): array
    {
        $ligne = F::ligne($nom, 'FR000000000'.\strlen($nom), $aujourdhui, self::FIN);

        return [$ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], [self::DEBUT => $auDebut]];
    }

    private static function alpha(): PerformanceLigne
    {
        return self::calculee(...self::definition('Alpha', '100', '110'));
    }

    private static function beta(): PerformanceLigne
    {
        return self::calculee(...self::definition('Beta', '200', '210'));
    }

    private static function gamma(): PerformanceLigne
    {
        $ligne = F::ligne('Gamma', 'FR0000000003', '50', self::FIN);

        return self::calculee($ligne, [F::achat($ligne, '2024-01-08', '10', '-300')], []);
    }
}
