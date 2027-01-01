<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Gain, chiffres clés, tri par statut, date des derniers cours (RG-59 à RG-64, RG-27, RG-15, RG-26, RG-28, RG-244).
 */
final class ChiffresClesTest extends TestCase
{
    // RG-59 — Gain d'une ligne

    /**
     * @param list<callable(Ligne): Operation> $operations
     */
    #[TestDox('RG-59 — Gain = perçu + valeur actuelle − investi, valeur actuelle comptée pour 0 sur une ligne soldée, « — » sans valeur actuelle')]
    #[DataProvider('gains')]
    public function testRG59Gain(?string $cours, array $operations, ?string $attendu): void
    {
        $ligne = F::ligne('Ligne', 'FR0000000001', $cours, null === $cours ? null : '2026-12-01');

        $performance = CalculPerformance::ligne($ligne, OperationsLigne::depuis(array_map(static fn (callable $o): Operation => $o($ligne), $operations)));

        self::assertSame($attendu, $performance->gain?->round(2)->value);
    }

    /**
     * @return iterable<string, array{?string, list<callable(Ligne): Operation>, ?string}>
     */
    public static function gains(): iterable
    {
        yield 'RG-59 — détenue : 1 200 investis, 26 perçus, 1 400 de valeur' => ['700', [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1200'),
            static fn (Ligne $l): Operation => F::dividende($l, '2026-09-01', '26'),
        ], '226.00'];
        yield 'RG-59 — soldée : 2 400 investis, 2 797,30 perçus' => [null, [
            static fn (Ligne $l): Operation => F::transfert($l, '2021-01-05', '30', '-2400'),
            static fn (Ligne $l): Operation => F::dividende($l, '2022-05-10', '100.80'),
            static fn (Ligne $l): Operation => F::vente($l, '2024-03-01', '30', '2696.50'),
        ], '397.30'];
        yield 'RG-59 — détenue sans vente ni dividende : perçu 0' => ['700', [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1300'),
        ], '100.00'];
        yield 'RG-59 — détenue sans cours : « — »' => [null, [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1300'),
        ], null];
        yield 'RG-59 — détenue avec division sans ratio, cours connu : « — »' => ['700', [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1300'),
            static fn (Ligne $l): Operation => F::division($l, '2026-07-01', null),
        ], null];
        yield 'RG-59 — soldée avec division sans ratio : « — »' => [null, [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1300'),
            static fn (Ligne $l): Operation => F::division($l, '2026-07-01', null),
            static fn (Ligne $l): Operation => F::vente($l, '2026-08-01', '2', '1500'),
        ], null];
        yield 'RG-59 — ventes supérieures aux achats connus : perçu − investi' => ['700', [
            static fn (Ligne $l): Operation => F::achat($l, '2026-06-01', '2', '-1000'),
            static fn (Ligne $l): Operation => F::vente($l, '2026-08-01', '3', '1500'),
        ], '500.00'];
    }

    #[TestDox('RG-59 — Performance « — » (flux de même signe, ou calcul sans solution) : le gain reste affiché, avec sa valeur')]
    #[DataProvider('lignesSansPerformance')]
    public function testRG59GainAvecPerformanceNonCalculable(string $gainAttendu): void
    {
        $performance = self::ligneSansPerformance($gainAttendu);

        self::assertNull($performance->performance);
        self::assertSame($gainAttendu, $performance->gain?->round(2)->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function lignesSansPerformance(): iterable
    {
        yield 'RG-59 — flux de même signe : dividende seul' => ['10.00'];
        yield 'RG-59 — calcul sans solution (+100, -300, +250)' => ['50.00'];
    }

    // RG-244 — Argent net engagé

    /**
     * @param list<callable(Ligne): Operation> $operations
     */
    #[TestDox('RG-244 — Total investi moins total perçu, toujours calculable')]
    #[DataProvider('argentsEngages')]
    public function testRG244ArgentNetEngage(?string $cours, array $operations, string $attendu): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', $cours, null === $cours ? null : '2026-12-01');
        $performance = CalculPerformance::ligne($ligne, OperationsLigne::depuis(array_map(static fn (callable $o): Operation => $o($ligne), $operations)));

        $chiffres = CalculPerformance::portefeuille([$performance]);

        self::assertSame($attendu, $chiffres->argentNetEngage()?->round(2)->value);
        // RG-60 : quand le gain total est calculable, il est la valeur actuelle moins l'argent net engagé.
        if (null !== $chiffres->gainTotal && null !== $chiffres->valeurActuelle) {
            self::assertSame($chiffres->gainTotal->round(2)->value, $chiffres->valeurActuelle->sub($chiffres->argentNetEngage())->round(2)->value);
        }
    }

    /**
     * @return iterable<string, array{?string, list<callable(Ligne): Operation>, string}>
     */
    public static function argentsEngages(): iterable
    {
        $achat = static fn (Ligne $l): Operation => F::achat($l, '2025-01-02', '10', '-1000');
        $vente = static fn (string $montant): \Closure => static fn (Ligne $l): Operation => F::vente($l, '2025-06-02', '10', $montant);
        $somme = static fn (TypeOperation $type, string $montant): \Closure => static fn (Ligne $l): Operation => F::operation($l, $type, '2025-07-01', null, $montant);

        yield 'détenue sans cours : le chiffre reste donné' => [null, [$achat], '1000.00'];
        yield 'division sans ratio : le chiffre reste donné' => ['120', [$achat, static fn (Ligne $l): Operation => F::division($l, '2025-03-03', null)], '1000.00'];
        yield 'détenue avec cours' => ['120', [$achat], '1000.00'];
        yield 'perçu égal à investi' => [null, [$achat, $vente('1000')], '0.00'];
        yield 'perçu supérieur à investi' => [null, [$achat, $vente('1500')], '-500.00'];
        yield 'vente exclue : ne compte pas' => ['120', [$achat, static fn (Ligne $l): Operation => F::exclue(F::vente($l, '2025-06-02', '5', '900'))], '1000.00'];
        yield 'toutes les opérations exclues' => [null, [
            static fn (Ligne $l): Operation => F::exclue(F::achat($l, '2025-01-02', '10', '-1000')),
            static fn (Ligne $l): Operation => F::exclue(F::dividende($l, '2025-02-03', '30')),
        ], '0.00'];
        yield 'transfert entrant compté comme un achat' => ['120', [static fn (Ligne $l): Operation => F::transfert($l, '2025-01-02', '10', '-800')], '800.00'];
        yield 'événement en argent positif' => ['120', [$achat, $somme(TypeOperation::RemboursementCapital, '50')], '950.00'];
        yield 'événement en argent négatif' => ['120', [$achat, $somme(TypeOperation::ContrePassationDividende, '-5')], '1005.00'];
        yield 'part en argent d\'un événement de titres, positive' => ['120', [$achat, $somme(TypeOperation::Scission, '50')], '950.00'];
        yield 'part en argent d\'un événement de titres, négative' => ['120', [$achat, $somme(TypeOperation::Scission, '-1')], '1001.00'];
    }

    #[TestDox('RG-244 / RG-228 — Rattachement d\'un ancien titre : argent net engagé inchangé')]
    public function testRG244Rattachement(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002', '12', '2026-12-01');
        $anciennes = [F::achat($alpha, '2024-01-02', '600', '-1000'), F::dividende($alpha, '2024-06-03', '30')];
        $nouvelles = [F::achat($nv, '2025-01-02', '10', '-200')];
        $separees = CalculPerformance::portefeuille([
            CalculPerformance::ligne($alpha, OperationsLigne::depuis($anciennes)),
            CalculPerformance::ligne($nv, OperationsLigne::depuis($nouvelles)),
        ]);

        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2024-09-02'), F::nombre('600'), F::nombre('600'))]);
        $reunies = CalculPerformance::portefeuille([CalculPerformance::ligne($nv, $chaines->operationsLigne($nv, [...$anciennes, ...$nouvelles]))]);

        self::assertSame('1170.00', $separees->argentNetEngage()?->round(2)->value);
        self::assertSame('1170.00', $reunies->argentNetEngage()?->round(2)->value);
    }

    // RG-60 — Gain total

    #[TestDox('RG-60 — Gain total : somme des gains des lignes détenues et soldées, « — » si un gain est « — »')]
    public function testRG60GainTotal(): void
    {
        $gagnante = self::detenue('700', '-1200', 'FR0000000011', quantite: '2');
        $perdante = self::detenue('500', '-1300', 'FR0000000012', quantite: '2');
        $total = CalculPerformance::portefeuille([$gagnante, $perdante]);

        self::assertSame('-100.00', $total->gainTotal?->round(2)->value);

        self::assertNull(CalculPerformance::portefeuille([$gagnante, self::detenue(null, '-100', 'FR0000000013')])->gainTotal);
    }

    #[TestDox('RG-60 — Toutes les lignes soldées : gain total = total perçu − total investi')]
    public function testRG60ToutesSoldees(): void
    {
        $total = CalculPerformance::portefeuille([self::soldee('FR0000000014'), self::soldee('FR0000000015')]);

        self::assertSame('200.00', $total->gainTotal?->round(2)->value);
        self::assertNotNull($total->totalPercu);
        self::assertNotNull($total->totalInvesti);
        self::assertSame($total->totalPercu->sub($total->totalInvesti)->round(2)->value, $total->gainTotal->round(2)->value);
    }

    #[TestDox('RG-60 — Gain total calculable = total perçu + valeur actuelle − total investi, au centime près')]
    public function testRG60Coherence(): void
    {
        $lignes = [self::soldee('FR0000000014'), self::detenue('700', '-1200.37', 'FR0000000011'), self::detenue('12.345', '-9.99', 'FR0000000012')];
        $total = CalculPerformance::portefeuille($lignes);

        self::assertNotNull($total->valeurActuelle);
        self::assertNotNull($total->totalPercu);
        self::assertNotNull($total->totalInvesti);
        self::assertSame(
            $total->totalPercu->add($total->valeurActuelle)->sub($total->totalInvesti)->round(2)->value,
            $total->gainTotal?->round(2)->value,
        );
    }

    // RG-27 / RG-15 — Ligne soldée avec division sans ratio

    #[TestDox('RG-15 / RG-27 / RG-60 — Ligne soldée avec division sans ratio : valeur actuelle, gain total et performance « — » ; investi et perçu affichés')]
    public function testRG15RG27RG60SoldeeAvecDivisionSansRatio(): void
    {
        $ligne = F::ligne('Soldée', 'FR0000000020');
        $soldeeSansRatio = CalculPerformance::ligne($ligne, OperationsLigne::depuis([
            F::achat($ligne, '2025-01-01', '2', '-1000'),
            F::division($ligne, '2025-06-01', null),
            F::vente($ligne, '2026-01-01', '2', '1200'),
        ]));

        $total = CalculPerformance::portefeuille([$soldeeSansRatio, self::soldee('FR0000000021')]);

        self::assertNull($total->valeurActuelle);
        self::assertNull($total->gainTotal);
        self::assertNull($total->performance);
        self::assertSame('2000.00', $total->totalInvesti?->round(2)->value);
        self::assertSame('2300.00', $total->totalPercu?->round(2)->value);
    }

    #[TestDox('RG-15 / RG-27 — Valeur actuelle : « 0,00 » sans ligne détenue, « — » si une détenue n\'en a pas ; performance « — » : les autres chiffres sont inchangés')]
    public function testRG15RG27ValeurActuelleEtPerformance(): void
    {
        $sansCours = CalculPerformance::portefeuille([self::soldee('FR0000000014'), self::detenue(null, '-100', 'FR0000000013')]);

        self::assertNull($sansCours->valeurActuelle);
        self::assertNull($sansCours->performance);
        self::assertSame('1100.00', $sansCours->totalPercu?->round(2)->value);
        self::assertSame('1100.00', $sansCours->totalInvesti?->round(2)->value);
        self::assertSame('0.00', CalculPerformance::portefeuille([self::soldee('FR0000000014')])->valeurActuelle?->value);
    }

    #[TestDox('RG-15 — Performance globale « — » (flux de même signe, ou calcul sans solution) : valeur actuelle, gain total, investi et perçu ne sont pas touchés, ni la mention « moins d\'un an »')]
    #[DataProvider('lignesSansPerformance')]
    public function testRG15PerformanceSansSolution(string $gain): void
    {
        $total = CalculPerformance::portefeuille([self::ligneSansPerformance($gain)]);

        self::assertNull($total->performance);
        self::assertSame('0.00', $total->valeurActuelle?->value);
        self::assertSame($gain, $total->gainTotal?->round(2)->value);
        self::assertNotNull($total->totalPercu);
        self::assertNotNull($total->totalInvesti);
        self::assertSame($gain, $total->totalPercu->sub($total->totalInvesti)->round(2)->value);
        self::assertFalse($total->moinsDUnAn);
    }

    #[TestDox('RG-19 — Performance « — » : pas de mention « moins d\'un an » sur les chiffres clés, même pour un premier flux récent')]
    public function testRG19PerformanceNonCalculableSansMentionSurLeTotal(): void
    {
        $recente = self::detenue(null, '-100', 'FR0000000013');

        $total = CalculPerformance::portefeuille([$recente]);

        self::assertNull($total->performance);
        self::assertFalse($total->moinsDUnAn);
    }

    // RG-26 — Détenues avant soldées

    #[TestDox('RG-26 — Ligne soldée à 50 % après une ligne détenue à -10 % ou à « — », puis tri par performance et par nom dans chaque groupe')]
    public function testRG26DetenuesAvantSoldees(): void
    {
        $soldee = self::soldee('FR0000000014');
        $perte = self::detenue('90', '-100', 'FR0000000011', instrument: 'Perte', quantite: '1');
        $sans = self::detenue(null, '-100', 'FR0000000012', instrument: 'Sans cours', quantite: '1');
        $autreSoldee = self::soldee('FR0000000015', instrument: 'Autre soldée', vente: '1500');

        self::assertSame(
            ['Perte', 'Sans cours', 'Autre soldée', 'Soldée fictive'],
            array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, CalculPerformance::trier([$soldee, $sans, $autreSoldee, $perte])),
        );
    }

    #[TestDox('RG-26 — Performances égales une fois arrondies à 2 décimales (10,000 % et 10,004 %) : départagées par le nom, pas par la valeur exacte')]
    public function testRG26EgaliteApresArrondi(): void
    {
        $alpha = self::soldee('FR0000000041', instrument: 'Alpha', vente: '1100.00');
        $zeta = self::soldee('FR0000000042', instrument: 'Zêta', vente: '1100.04');

        self::assertGreaterThan($alpha->performance, $zeta->performance);
        self::assertSame(
            ['Alpha', 'Zêta'],
            array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, CalculPerformance::trier([$zeta, $alpha])),
        );
    }

    private static function ligneSansPerformance(string $gain): PerformanceLigne
    {
        $ligne = F::ligne('Sans performance', 'FR0000000030');

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis('10.00' === $gain
            ? [F::dividende($ligne, '2025-01-01', '10'), F::achat($ligne, '2025-02-01', '1', '0'), F::vente($ligne, '2025-03-01', '1', '0')]
            : [F::dividende($ligne, '2023-01-01', '100'), F::achat($ligne, '2024-01-01', '1', '-300'), F::vente($ligne, '2025-01-01', '1', '250')]));
    }

    // RG-63 / RG-64 — Date des derniers cours et signalement

    #[TestDox('RG-63 — Date des derniers cours : la plus récente des seules lignes détenues, division sans ratio comprise, soldées ignorées')]
    public function testRG63DateDesDerniersCours(): void
    {
        $recente = self::detenueAuCours('2026-12-01', 'FR0000000011');
        $ancienne = self::detenueAuCours('2026-11-28', 'FR0000000012');
        $ligne = F::ligne('Division', 'FR0000000013', '10', '2026-12-02');
        $sansRatio = CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2026-01-01', '1', '-10'), F::division($ligne, '2026-02-01', null)]));
        $soldeeRecente = self::soldee('FR0000000014', coursDate: '2026-12-05');

        self::assertSame('2026-12-01', CalculPerformance::portefeuille([$ancienne, $recente, $soldeeRecente])->dateDerniersCours?->format('Y-m-d'));
        self::assertSame('2026-12-02', CalculPerformance::portefeuille([$ancienne, $recente, $sansRatio])->dateDerniersCours?->format('Y-m-d'));
    }

    #[TestDox('RG-63 — Aucune ligne détenue : aucune date ni message ; détenues toutes sans cours : message')]
    public function testRG63SansDetenueOuSansCours(): void
    {
        $sansDetenue = CalculPerformance::portefeuille([self::soldee('FR0000000014')]);
        $sansCours = CalculPerformance::portefeuille([self::detenue(null, '-100', 'FR0000000013')]);

        self::assertFalse($sansDetenue->aDesLignesDetenues);
        self::assertNull($sansDetenue->dateDerniersCours);
        self::assertTrue($sansCours->aDesLignesDetenues);
        self::assertNull($sansCours->dateDerniersCours);
    }

    #[TestDox('RG-64 — Signalement : cours plus ancien oui ; même date, sans cours, soldée non ; division sans ratio oui ; cours antérieur au dernier flux : date du cours')]
    public function testRG64Signalement(): void
    {
        $date = new \DateTimeImmutable('2026-12-01');
        $ancien = self::detenueAuCours('2026-11-28', 'FR0000000011');
        $memeDate = self::detenueAuCours('2026-12-01', 'FR0000000012');
        $sansCours = self::detenue(null, '-100', 'FR0000000013');

        self::assertTrue($ancien->coursPlusAncienQue($date));
        self::assertFalse($memeDate->coursPlusAncienQue($date));
        self::assertFalse($sansCours->coursPlusAncienQue($date));
        self::assertFalse(self::soldee('FR0000000014', coursDate: '2026-11-01')->coursPlusAncienQue($date));
        self::assertFalse($ancien->coursPlusAncienQue(null));

        $ligne = F::ligne('Division', 'FR0000000015', '10', '2026-11-30');
        $sansRatio = CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2026-01-01', '1', '-10'), F::division($ligne, '2026-02-01', null)]));
        self::assertTrue($sansRatio->coursPlusAncienQue($date));
        self::assertNull($sansRatio->valeurActuelle);

        $ligne = F::ligne('Achat récent', 'FR0000000016', '10', '2026-11-30');
        $apresCours = CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2026-12-01', '1', '-10')]));
        self::assertSame('2026-12-01', $apresCours->dateValeurActuelle?->format('Y-m-d'));
        self::assertSame('2026-11-30', $apresCours->coursDu?->format('Y-m-d'));
        self::assertTrue($apresCours->coursPlusAncienQue($date));
    }

    // RG-28 — Dernier cours

    #[TestDox('RG-28 — Dernier cours : détenue valorisée oui, détenue sans cours « — », soldée jamais, division sans ratio oui, plus de 2 décimales conservées')]
    public function testRG28DernierCours(): void
    {
        self::assertSame(0, self::detenue('700', '-100', 'FR0000000011')->dernierCours()?->compare(700));
        self::assertNull(self::detenue(null, '-100', 'FR0000000012')->dernierCours());
        self::assertNull(self::soldee('FR0000000014', coursDate: '2026-11-01')->dernierCours());

        $ligne = F::ligne('Division', 'FR0000000015', '12.3456', '2026-11-30');
        $sansRatio = CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2026-01-01', '1', '-10'), F::division($ligne, '2026-02-01', null)]));
        self::assertSame(0, $sansRatio->dernierCours()?->compare('12.3456'));
    }

    private static function soldee(string $isin, string $instrument = 'Soldée fictive', string $vente = '1100', ?string $coursDate = null): PerformanceLigne
    {
        $ligne = F::ligne($instrument, $isin, null === $coursDate ? null : '50', $coursDate);

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2025-01-01', '1', '-1000'), F::vente($ligne, '2026-01-01', '1', $vente)]));
    }

    private static function detenue(?string $cours, string $montantAchat, string $isin, string $instrument = 'Détenue fictive', string $quantite = '1'): PerformanceLigne
    {
        $ligne = F::ligne($instrument, $isin, $cours, null === $cours ? null : '2026-12-01');

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2025-01-01', $quantite, $montantAchat)]));
    }

    private static function detenueAuCours(string $date, string $isin): PerformanceLigne
    {
        $ligne = F::ligne('Détenue au '.$date, $isin, '100', $date);

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2025-01-01', '1', '-90')]));
    }
}
