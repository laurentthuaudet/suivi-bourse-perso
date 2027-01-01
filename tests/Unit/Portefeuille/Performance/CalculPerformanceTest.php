<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CalculPerformanceTest extends TestCase
{
    // RG-09 — Quantité détenue

    #[TestDox('RG-09 — Division d\'actions renseignée : 5 actions, ratio 10 → 50')]
    public function testRG09DivisionRenseignee(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500'), F::division($ligne, '2024-06-01', '10')]);

        self::assertSame('50', self::quantite($performance));
        self::assertFalse($performance->divisionARenseigner);
    }

    #[TestDox('RG-09 — Division sans ratio : division ignorée, quantité 5 « (division à renseigner) », valeur actuelle vide, « — »')]
    public function testRG09DivisionSansRatio(): void
    {
        $ligne = F::ligne(coursEur: '100', coursDate: '2026-11-30');
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500'), F::division($ligne, '2024-06-01', null)]);

        self::assertSame('5', self::quantite($performance));
        self::assertTrue($performance->divisionARenseigner);
        self::assertNull($performance->valeurActuelle);
        self::assertNull($performance->performance);
    }

    #[TestDox('RG-09 — Achat et vente le même jour : quantité correcte quel que soit l\'ordre dans le fichier')]
    #[DataProvider('ordres')]
    public function testRG09AchatEtVenteLeMemeJour(bool $venteDAbord): void
    {
        $ligne = F::ligne();
        $achat = F::achat($ligne, '2025-03-03', '10', '-1000');
        $vente = F::vente($ligne, '2025-03-03', '4', '420');

        self::assertSame('6', self::quantite(self::calculer($ligne, $venteDAbord ? [$vente, $achat] : [$achat, $vente])));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function ordres(): iterable
    {
        yield 'achat puis vente' => [false];
        yield 'vente puis achat' => [true];
    }

    #[TestDox('RG-09 — Achat après une division : quantité achetée non multipliée')]
    public function testRG09AchatApresDivision(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2024-01-10', '5', '-500'), F::division($ligne, '2024-06-01', '10'), F::achat($ligne, '2024-07-01', '3', '-30')];

        self::assertSame('53', self::quantite(self::calculer($ligne, $operations)));
    }

    #[TestDox('RG-09 — Achat ou vente le jour même d\'une division : quantité non multipliée')]
    public function testRG09OperationLeJourDeLaDivision(): void
    {
        $ligne = F::ligne();
        $operations = [
            F::achat($ligne, '2024-01-10', '5', '-500'),
            F::achat($ligne, '2024-06-01', '3', '-30'),
            F::vente($ligne, '2024-06-01', '1', '10'),
            F::division($ligne, '2024-06-01', '2'),
        ];

        self::assertSame('12', self::quantite(self::calculer($ligne, $operations)));
    }

    #[TestDox('RG-09 — Deux divisions : chacune son ratio ; tant que l\'un manque, « (division à renseigner) »')]
    #[DataProvider('deuxDivisions')]
    public function testRG09DeuxDivisions(?string $premier, ?string $second, string $quantite, bool $aRenseigner): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2020-01-10', '5', '-500'), F::division($ligne, '2021-01-01', $premier), F::division($ligne, '2022-01-01', $second)];
        $performance = self::calculer($ligne, $operations);

        self::assertSame($quantite, self::quantite($performance));
        self::assertSame($aRenseigner, $performance->divisionARenseigner);
    }

    /**
     * @return iterable<string, array{?string, ?string, string, bool}>
     */
    public static function deuxDivisions(): iterable
    {
        yield 'deux ratios saisis' => ['2', '3', '30', false];
        yield 'second ratio manquant' => ['2', null, '10', true];
        yield 'premier ratio manquant' => [null, '3', '15', true];
    }

    #[TestDox('RG-24 — Ratio 1 : quantité inchangée ; ratio 0,5 : quantité multipliée par 0,5')]
    #[DataProvider('ratios')]
    public function testRG24Ratios(string $ratio, string $quantite): void
    {
        $ligne = F::ligne();

        self::assertSame($quantite, self::quantite(self::calculer($ligne, [F::achat($ligne, '2024-01-10', '6', '-600'), F::division($ligne, '2024-06-01', $ratio)])));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function ratios(): iterable
    {
        yield 'RG-24 — ratio 1' => ['1', '6'];
        yield 'RG-24 — ratio de regroupement 0,5' => ['0.5', '3'];
        yield 'RG-24 — ratio décimal 1,5' => ['1.5', '9'];
    }

    #[TestDox('RG-24 — Ratio modifié ou effacé : quantité, valeur actuelle et performance recalculées')]
    public function testRG24RatioModifieOuEfface(): void
    {
        $ligne = F::ligne(coursEur: '10', coursDate: '2026-01-01');
        $division = F::division($ligne, '2024-06-01', '2');
        $operations = [F::achat($ligne, '2024-01-01', '5', '-50'), $division];

        self::assertSame('100.00', self::calculer($ligne, $operations)->valeurActuelle?->value);

        $division->definirRatio(new Number('4'));
        $performance = self::calculer($ligne, $operations);
        self::assertSame('20', self::quantite($performance));
        self::assertSame('200.00', $performance->valeurActuelle?->value);
        self::assertNotNull($performance->performance);

        $division->definirRatio(null);
        $performance = self::calculer($ligne, $operations);
        self::assertTrue($performance->divisionARenseigner);
        self::assertNull($performance->performance);
    }

    // RG-10 — Statut

    #[TestDox('RG-10 — Ligne entièrement vendue : 30 Sanofi reçues puis vendues → « Soldée »')]
    public function testRG10LigneEntierementVendue(): void
    {
        $ligne = F::ligne('Sanofi');
        $performance = self::calculer($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400'), F::vente($ligne, '2024-03-01', '30', '2696.50')]);

        self::assertSame('Soldée', $performance->statut());
    }

    #[TestDox('RG-10 — Quantité nulle : « Soldée » ; strictement positive : « Détenue »')]
    #[DataProvider('statuts')]
    public function testRG10Statut(string $vendue, string $statut): void
    {
        $ligne = F::ligne();

        self::assertSame($statut, self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500'), F::vente($ligne, '2024-02-10', $vendue, '100')])->statut());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function statuts(): iterable
    {
        yield 'quantité nulle' => ['5', 'Soldée'];
        yield 'quantité strictement positive' => ['4', 'Détenue'];
    }

    // RG-23 — Totaux

    #[TestDox('RG-23 — Totaux de la ligne Sanofi : investi 2 400,00 €, perçu 2 797,30 €')]
    public function testRG23TotauxSanofi(): void
    {
        $ligne = F::ligne('Sanofi');
        $performance = self::calculer($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400.00'),
            F::dividende($ligne, '2022-05-10', '100.80'),
            F::vente($ligne, '2024-03-01', '30', '2696.50'),
        ]);

        self::assertSame('2400.00', $performance->totalInvesti?->value);
        self::assertSame('2797.30', $performance->totalPercu->value);
    }

    #[TestDox('RG-23 — Total investi : achats et transferts, frais inclus, en positif ; total perçu sans vente ni dividende : 0,00 €')]
    public function testRG23TotalInvestiEtPercuNul(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-502.50'), F::transfert($ligne, '2024-02-10', '1', '-100.00')]);

        self::assertSame('602.50', $performance->totalInvesti?->value);
        self::assertSame(0, $performance->totalPercu->compare(0));
    }

    #[TestDox('RG-23 — Ligne n\'ayant que des dividendes : total investi 0,00 €')]
    public function testRG23DividendesSeuls(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::dividende($ligne, '2024-05-10', '12.30'), F::dividende($ligne, '2025-05-10', '13.70')]);

        self::assertSame(0, $performance->totalInvesti?->compare(0));
        self::assertSame('26.00', $performance->totalPercu->value);
    }

    #[TestDox('RG-23 — Division d\'actions : dans aucun total ; RG-05 — dividende seul : ligne « Soldée », quantité 0')]
    public function testRG23DivisionDansAucunTotal(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::dividende($ligne, '2024-05-10', '12.30'), F::division($ligne, '2024-06-01', '2')]);

        self::assertSame(0, $performance->totalInvesti?->compare(0));
        self::assertSame('12.30', $performance->totalPercu->value);
        self::assertSame('Soldée', $performance->statut());
        self::assertSame('0', self::quantite($performance));
    }

    // RG-11 — Valeur actuelle

    #[TestDox('RG-11 — Valorisation au dernier cours : 2 LVMH × 700,00 € = 1 400,00 €, « Cours du » 01/12/2026')]
    public function testRG11ValorisationAuDernierCours(): void
    {
        $ligne = F::ligne('LVMH', coursEur: '700', coursDate: '2026-12-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-06-01', '2', '-1300')]);

        self::assertSame('1400.00', $performance->valeurActuelle?->value);
        self::assertSame('2026-12-01', $performance->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-11 — Cours antérieur au dernier achat : valeur datée du 01/12/2026, « Cours du » 30/11/2026')]
    public function testRG11CoursAnterieurAuDernierAchat(): void
    {
        $ligne = F::ligne(coursEur: '100', coursDate: '2026-11-30');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-06-01', '1', '-90'), F::achat($ligne, '2026-12-01', '1', '-100')]);

        self::assertSame('2026-12-01', $performance->dateValeurActuelle?->format('Y-m-d'));
        self::assertSame('2026-11-30', $performance->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-11 — Cours du même jour que le dernier flux : valeur actuelle datée de ce jour')]
    public function testRG11CoursDuMemeJour(): void
    {
        $ligne = F::ligne(coursEur: '100', coursDate: '2026-12-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-06-01', '1', '-90'), F::achat($ligne, '2026-12-01', '1', '-100')]);

        self::assertSame('2026-12-01', $performance->dateValeurActuelle?->format('Y-m-d'));
    }

    #[TestDox('RG-11 — Ligne soldée : pas de valeur actuelle, « Cours du » vide, même avec un cours récupéré auparavant')]
    public function testRG11LigneSoldee(): void
    {
        $ligne = F::ligne(coursEur: '100', coursDate: '2026-11-30');
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500'), F::vente($ligne, '2025-01-10', '5', '600')]);

        self::assertNull($performance->valeurActuelle);
        self::assertNull($performance->coursDu);
    }

    #[TestDox('RG-11 — Ligne détenue sans aucun cours : « Valeur actuelle » et « Cours du » vides')]
    public function testRG11SansCours(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500')]);

        self::assertNull($performance->valeurActuelle);
        self::assertNull($performance->coursDu);
    }

    #[TestDox('RG-11 — Division sans ratio et cours récupéré : « Valeur actuelle » vide, « Cours du » affiché')]
    public function testRG11DivisionSansRatioAvecCours(): void
    {
        $ligne = F::ligne(coursEur: '100', coursDate: '2026-11-30');
        $performance = self::calculer($ligne, [F::achat($ligne, '2024-01-10', '5', '-500'), F::division($ligne, '2024-06-01', null)]);

        self::assertNull($performance->valeurActuelle);
        self::assertSame('2026-11-30', $performance->coursDu?->format('Y-m-d'));
    }

    // RG-12 / RG-13 — Performance d'une ligne

    #[TestDox('RG-12 — Ligne soldée : XIRR sur ses seuls flux, sans valorisation finale')]
    public function testRG12LigneSoldee(): void
    {
        $ligne = F::ligne(coursEur: '5000', coursDate: '2026-11-30');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '1', '-1000'), F::vente($ligne, '2026-01-01', '1', '1100')]);

        self::assertCount(2, $performance->flux);
        self::assertEqualsWithDelta(0.10, $performance->performance, 1e-9);
    }

    #[TestDox('RG-12 — Ligne détenue : valeur actuelle ajoutée comme flux positif à sa date')]
    public function testRG12LigneDetenue(): void
    {
        $ligne = F::ligne(coursEur: '1100', coursDate: '2026-01-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '1', '-1000')]);

        self::assertSame('1100.00', array_last($performance->flux)?->montant->value);
        self::assertEqualsWithDelta(0.10, $performance->performance, 1e-9);
    }

    #[TestDox('RG-13 — Ligne détenue jamais valorisée : « — »')]
    public function testRG13LigneDetenueJamaisValorisee(): void
    {
        $ligne = F::ligne('LVMH');

        self::assertNull(self::calculer($ligne, [F::achat($ligne, '2024-01-10', '2', '-1300')])->performance);
    }

    #[TestDox('RG-13 — Flux tous de même signe (dividende seul) : « — »')]
    public function testRG13FluxDeMemeSigne(): void
    {
        $ligne = F::ligne();

        self::assertNull(self::calculer($ligne, [F::dividende($ligne, '2024-05-10', '12.30'), F::dividende($ligne, '2025-05-10', '12.30')])->performance);
    }

    #[TestDox('RG-13 — Calcul sans solution : « — »')]
    public function testRG13CalculSansSolution(): void
    {
        $ligne = F::ligne();
        $operations = [F::dividende($ligne, '2023-01-01', '100'), F::achat($ligne, '2024-01-01', '1', '-300'), F::vente($ligne, '2025-01-01', '1', '250')];

        self::assertNull(self::calculer($ligne, $operations)->performance);
    }

    // RG-19 — Mention « moins d\'un an »

    #[TestDox('RG-19 — Ligne achetée le 01/06/2026, cours du 01/12/2026 : performance affichée telle quelle, avec la mention « moins d\'un an »')]
    public function testRG19LigneAcheteeRecemment(): void
    {
        $ligne = F::ligne('LVMH', coursEur: '700', coursDate: '2026-12-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '2', '-1300')]);

        self::assertNotNull($performance->performance);
        self::assertTrue($performance->moinsDUnAn);
    }

    #[TestDox('RG-19 — Premier flux 364 jours avant la valeur actuelle : avec la mention « moins d\'un an » ; 365 jours ou plus : normale')]
    #[DataProvider('anciennetes')]
    public function testRG19SeuilDUnAn(string $dateCours, bool $moinsDUnAn): void
    {
        $ligne = F::ligne(coursEur: '110', coursDate: $dateCours);

        self::assertSame($moinsDUnAn, self::calculer($ligne, [F::achat($ligne, '2025-01-01', '1', '-100')])->moinsDUnAn);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function anciennetes(): iterable
    {
        yield 'RG-19 — 364 jours' => ['2025-12-31', true];
        yield 'RG-19 — 365 jours' => ['2026-01-01', false];
        yield 'RG-19 — plus de 365 jours' => ['2026-06-01', false];
    }

    #[TestDox('RG-19 — Ligne soldée dont premier et dernier flux sont à moins de 365 jours : avec la mention « moins d\'un an », même vente ancienne')]
    public function testRG19LigneSoldeeSurMoinsDUnAn(): void
    {
        $ligne = F::ligne();
        $performance = self::calculer($ligne, [F::achat($ligne, '2019-01-01', '1', '-100'), F::vente($ligne, '2019-06-01', '1', '110')]);

        self::assertNotNull($performance->performance);
        self::assertTrue($performance->moinsDUnAn);
    }

    #[TestDox('RG-19 — Performance « — » : jamais avec la mention « moins d\'un an »')]
    public function testRG19PerformanceNonCalculableJamaisDeMention(): void
    {
        $ligne = F::ligne();

        self::assertFalse(self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')])->moinsDUnAn);
    }

    // RG-15 / RG-27 — Chiffres clés du portefeuille

    #[TestDox('RG-15 / RG-27 — Ligne détenue non valorisée : performance du portefeuille à « — », valeur actuelle vide')]
    public function testRG15LigneDetenueNonValorisee(): void
    {
        $total = CalculPerformance::portefeuille([self::soldee(), self::detenue(cours: null)]);

        self::assertNull($total->performance);
        self::assertNull($total->valeurActuelle);
    }

    #[TestDox('RG-15 — Ligne détenue avec division sans ratio (valorisée) : performance du portefeuille à « — »')]
    public function testRG15DivisionSansRatio(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', coursEur: '150', coursDate: '2026-11-30');
        $nvidia = self::calculer($ligne, [F::achat($ligne, '2023-01-10', '5', '-500'), F::division($ligne, '2024-06-10', null)]);

        self::assertNull(CalculPerformance::portefeuille([self::soldee(), $nvidia])->performance);
    }

    #[TestDox('RG-27 — Totaux investi et perçu : somme de toutes les lignes ; valeur actuelle : somme des lignes détenues')]
    public function testRG27Totaux(): void
    {
        $total = CalculPerformance::portefeuille([self::soldee(), self::detenue(cours: '150'), self::detenue(cours: '20', isin: 'FR0000000003')]);

        self::assertSame('1600.00', $total->totalInvesti?->value);
        self::assertSame('1100.00', $total->totalPercu?->value);
        self::assertSame('1700.00', $total->valeurActuelle?->value);
        self::assertNotNull($total->performance);
    }

    #[TestDox('RG-15 — Toutes les lignes soldées : performance globale calculée sur les seuls flux')]
    public function testRG15ToutesSoldees(): void
    {
        $total = CalculPerformance::portefeuille([self::soldee()]);

        self::assertEqualsWithDelta(0.10, $total->performance, 1e-9);
    }

    #[TestDox('RG-27 — Toutes les lignes soldées : « Valeur actuelle » du portefeuille à 0,00 €')]
    public function testRG27ValeurActuelleNulleSansLigneDetenue(): void
    {
        self::assertSame('0.00', CalculPerformance::portefeuille([self::soldee()])->valeurActuelle?->value);
    }

    #[TestDox('RG-19 — Portefeuille dont le premier flux a moins de 365 jours : mention « moins d\'un an »')]
    public function testRG19TotalMoinsDUnAn(): void
    {
        $ligne = F::ligne(coursEur: '110', coursDate: '2026-11-30');
        $recente = self::calculer($ligne, [F::achat($ligne, '2026-06-01', '1', '-100')]);

        self::assertTrue(CalculPerformance::portefeuille([$recente])->moinsDUnAn);
        self::assertFalse(CalculPerformance::portefeuille([$recente, self::soldee()])->moinsDUnAn);
    }

    // RG-26 — Tri

    #[TestDox('RG-26 — Deux lignes détenues sans performance : en fin des détenues, « LVMH… » avant « NVIDIA Corp. », puis la soldée')]
    public function testRG26DeuxLignesSansPerformance(): void
    {
        $nvidia = self::detenue(cours: null, instrument: 'NVIDIA Corp.');
        $lvmh = self::detenue(cours: null, instrument: 'LVMH Moët Hennessy Louis Vuitton SE');
        $soldee = self::soldee();

        self::assertSame(
            ['LVMH Moët Hennessy Louis Vuitton SE', 'NVIDIA Corp.', 'Soldée fictive'],
            self::noms(CalculPerformance::trier([$nvidia, $lvmh, $soldee])),
        );
    }

    #[TestDox('RG-26 — Performance décroissante, « — » en fin ; à performance égale, ordre alphabétique')]
    public function testRG26Tri(): void
    {
        $faible = self::detenue(cours: '101', instrument: 'Bêta');
        $forte = self::detenue(cours: '300', instrument: 'Zêta');
        $egaleA = self::detenue(cours: '150', instrument: 'Éclair');
        $egaleB = self::detenue(cours: '150', instrument: 'Ambre');
        $sans = self::detenue(cours: null, instrument: 'Alpha');

        self::assertSame(['Zêta', 'Ambre', 'Éclair', 'Bêta', 'Alpha'], self::noms(CalculPerformance::trier([$sans, $faible, $egaleA, $forte, $egaleB])));
    }

    /**
     * @param list<Operation> $operations
     */
    private static function calculer(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    private static function quantite(PerformanceLigne $performance): string
    {
        return \App\Decimal\Decimal::compact($performance->quantite);
    }

    private static function soldee(): PerformanceLigne
    {
        $ligne = F::ligne('Soldée fictive', 'FR0000000009');

        return self::calculer($ligne, [F::achat($ligne, '2025-01-01', '1', '-1000'), F::vente($ligne, '2026-01-01', '1', '1100')]);
    }

    private static function detenue(?string $cours, string $isin = 'FR0000000002', string $instrument = 'Détenue fictive'): PerformanceLigne
    {
        $ligne = F::ligne($instrument, $isin, $cours, null === $cours ? null : '2026-01-01');

        return self::calculer($ligne, [F::achat($ligne, '2024-01-01', '10', '-300')]);
    }

    /**
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<string>
     */
    private static function noms(array $lignes): array
    {
        return array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, $lignes);
    }
}
