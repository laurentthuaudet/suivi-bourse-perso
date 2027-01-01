<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Cours\DivisionPubliee;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\BornesLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Periode\Periode;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Chiffres d'une ligne sur une période (RG-280 à RG-286, RG-290, RG-292, RG-297), données fictives : sauf mention, période « 1 an » du
 * 01/12/2025 au 01/12/2026, 10 actions achetées 600,00 €, cotées 100,00 € au début et 120,00 € aujourd'hui.
 */
final class PerformanceLignePeriodeTest extends TestPeriode
{
    private const string DEBUT = '2025-12-01';
    private const string FIN = '2026-12-01';

    #[TestDox('RG-286 — Flux retenus : valeur au début en négatif, flux de la période, valeur à la fin (scénario)')]
    public function testRG286FluxRetenus(): void
    {
        $ligne = self::alpha();
        $flux = self::flux(self::annee(), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::dividende($ligne, '2025-06-02', '7'),
            F::dividende($ligne, '2026-05-15', '50'),
        ], self::cours());

        self::assertSame([
            ['2025-12-01', 'Valeur au début de la période', '-1000.00'],
            ['2026-05-15', 'Dividende', '50.00'],
            ['2026-12-01', 'Valeur actuelle', '1200.00'],
        ], $flux);
    }

    #[TestDox('RG-286 — CL-56 : aucun flux ni valeur dans la période')]
    public function testRG286AucunFlux(): void
    {
        $ligne = self::alpha();

        self::assertSame([], self::flux(self::annee(), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::vente($ligne, '2024-03-01', '10', '700'),
        ], self::cours()));
    }

    #[TestDox('RG-286 — CL-57 : fin passée, « Valeur au <fin> » ; valeur inconnue sans montant ni date à la fin, avec sa date au début')]
    public function testRG286FinPassee(): void
    {
        $ligne = self::alpha();
        $achat = F::achat($ligne, '2024-01-08', '10', '-600');
        $periode = self::periode(self::DEBUT, '2026-06-30');

        self::assertSame([
            ['2025-12-01', 'Valeur au début de la période', '-1000.00'],
            ['2026-06-30', 'Valeur au 30/06/2026', '1100.00'],
        ], self::flux($periode, $ligne, [$achat], self::cours()));
        self::assertSame([
            ['2025-12-01', 'Valeur au début de la période', null],
            [null, 'Valeur au 30/06/2026', null],
        ], self::flux($periode, $ligne, [$achat], CoursDeLaLigne::aucun()));
    }

    /**
     * @param list<string|null> $attendu valeur au début, total investi, total perçu, gain
     */
    #[DataProvider('valeursAuDebut')]
    #[TestDox('RG-280 — Valeur au début de la période')]
    public function testRG280ValeurAuDebut(string $cas, array $attendu): void
    {
        $ligne = self::alpha();
        $achat = F::achat($ligne, '2024-01-08', '10', '-600');
        $effets = [];
        $receptions = [];
        $cours = self::cours();
        $scission = F::operation($ligne, TypeOperation::Scission, self::DEBUT, null, null);
        $operations = match ($cas) {
            'achetée avant' => [$achat],
            'achat le jour du début' => [$achat, F::achat($ligne, self::DEBUT, '5', '-510')],
            'CL-24' => [F::achat($ligne, self::DEBUT, '10', '-1010')],
            'CL-25' => [$achat, F::vente($ligne, self::DEBUT, '10', '1010')],
            'CL-26' => [$achat, F::division($ligne, self::DEBUT, '2')],
            'CL-27' => [$achat, $scission],
            'CL-29' => [F::achat($ligne, '2024-01-08', '5', '-300'), F::vente($ligne, '2024-02-05', '8', '500')],
            default => [$achat],
        };
        if ('CL-26' === $cas) {
            $cours = F::coursDeLaLigne([self::DEBUT => '50'], divisions: [new DivisionPubliee(self::DEBUT, F::nombre('2'), F::nombre('1'))]);
        } elseif ('CL-27' === $cas) {
            $effets = [EffetTitres::deLEvenement($scission, null, F::nombre('10'), F::nombre('4'))];
            $cours = F::coursDeLaLigne([self::DEBUT => '250'], divisions: [new DivisionPubliee(self::DEBUT, F::nombre('2'), F::nombre('5'))]);
        } elseif ('CL-28' === $cas) {
            $receptions = [self::reception($ligne, self::DEBUT, '12')];
        }

        $calculee = self::surPeriode(self::annee(), $ligne, $operations, $cours, $effets, $receptions);

        self::assertSame($attendu, array_map(self::montant(...), [$calculee->valeurAuDebut, $calculee->totalInvesti, $calculee->totalPercu, $calculee->gain]));
    }

    /**
     * @return iterable<string, array{string, list<string|null>}>
     */
    public static function valeursAuDebut(): iterable
    {
        yield 'scénario : action achetée avant la période' => ['achetée avant', ['1000.00', '1000.00', '0.00', '200.00']];
        // 15 × 120 = 1 800,00 € à la fin.
        yield 'scénario : achat le jour du début' => ['achat le jour du début', ['1000.00', '1510.00', '0.00', '290.00']];
        yield 'CL-24 : non détenue avant les opérations du jour' => ['CL-24', [null, '1010.00', '0.00', '190.00']];
        yield 'CL-25 : vendue le jour du début' => ['CL-25', ['1000.00', '1000.00', '1010.00', '10.00']];
        // 20 actions à 50,00 € au début, puis 20 × 120 = 2 400,00 €.
        yield 'CL-26 : division le jour du début' => ['CL-26', ['1000.00', '1000.00', '0.00', '1400.00']];
        // 4 actions à 250,00 € au début, puis 4 × 120 = 480,00 €.
        yield 'CL-27 : effet le jour du début' => ['CL-27', ['1000.00', '1000.00', '0.00', '-520.00']];
        // 22 × 120 = 2 640,00 € à la fin, les 12 reçues sans flux.
        yield 'CL-28 : actions reçues le jour du début' => ['CL-28', ['1000.00', '1000.00', '0.00', '1640.00']];
        yield 'CL-29 : quantité négative au début' => ['CL-29', [null, '0.00', '0.00', '0.00']];
    }

    #[TestDox('RG-281 — Ligne vendue après la période : valeur à la fin, vente ignorée (scénario)')]
    public function testRG281ValeurALaFin(): void
    {
        $ligne = self::alpha();
        $operations = [F::achat($ligne, '2026-01-05', '10', '-450'), F::vente($ligne, '2026-09-15', '10', '900')];
        $calculee = self::surPeriode(self::periode('2026-01-05', '2026-06-30'), $ligne, $operations, F::coursDeLaLigne(['2026-06-30' => '50']));

        self::assertSame(['450.00', '0.00', '500.00', '50.00'], [self::montant($calculee->totalInvesti), self::montant($calculee->totalPercu), self::montant($calculee->valeurActuelle), self::montant($calculee->gain)]);
        self::assertSame('2026-06-30', $calculee->dateValeurActuelle?->format('Y-m-d'));
    }

    #[TestDox('RG-281 — CL-30 : achat, vente et dividende le jour de la fin comptés, quantité d\'après')]
    public function testRG281OperationsDuJourDeFin(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::periode(self::DEBUT, '2026-06-30'), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::achat($ligne, '2026-06-30', '5', '-600'),
            F::vente($ligne, '2026-06-30', '3', '360'),
            F::dividende($ligne, '2026-06-30', '20'),
        ], F::coursDeLaLigne([self::DEBUT => '100', '2026-06-30' => '120']));

        // 12 actions à 120,00 € ; total investi 1 000 + 600.
        self::assertSame(['1600.00', '380.00', '1440.00', '220.00'], [self::montant($calculee->totalInvesti), self::montant($calculee->totalPercu), self::montant($calculee->valeurActuelle), self::montant($calculee->gain)]);
        self::assertSame('12', $calculee->quantite->round(0)->value);
    }

    #[TestDox('RG-281 — CL-31 : non détenue après les opérations de la fin, sans valeur à la fin ni cours')]
    public function testRG281NonDetenueALaFin(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::periode(self::DEBUT, '2026-06-30'), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::vente($ligne, '2026-06-30', '10', '1150'),
        ], self::cours());

        self::assertNull($calculee->valeurActuelle);
        self::assertNull($calculee->coursDu);
        self::assertNull($calculee->dernierCours());
        self::assertSame('150.00', self::montant($calculee->gain));
    }

    #[TestDox('RG-281 — CL-32 : fin aujourd\'hui, même montant et même date que la valeur actuelle, cours non actualisé')]
    public function testRG281FinAujourdhui(): void
    {
        $ligne = self::alpha('120', '2026-11-20');
        $achat = F::achat($ligne, '2024-01-08', '10', '-600');
        $calculee = self::surPeriode(self::annee(), $ligne, [$achat], self::cours());
        $deVie = CalculPerformance::ligne($ligne, OperationsLigne::depuis([$achat]));

        self::assertSame([self::montant($deVie->valeurActuelle), $deVie->dateValeurActuelle?->format('Y-m-d')], [self::montant($calculee->valeurActuelle), $calculee->dateValeurActuelle?->format('Y-m-d')]);
        self::assertSame('2026-11-20', $calculee->dateValeurActuelle?->format('Y-m-d'));
        self::assertSame('2026-11-20', $calculee->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-281 — CL-33 : cours d\'aujourd\'hui plus ancien que le début, valeur datée du début, performance « — »')]
    public function testRG281CoursPlusAncienQueLeDebut(): void
    {
        $ligne = self::alpha('120', '2026-11-20');
        $calculee = self::surPeriode(self::periode('2026-11-25', self::FIN, true), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], F::coursDeLaLigne(['2026-11-20' => '120']));

        self::assertSame('2026-11-25', $calculee->dateValeurActuelle?->format('Y-m-d'));
        self::assertSame('0.00', self::montant($calculee->gain));
        self::assertNull($calculee->performance);
    }

    #[TestDox('RG-281 — CL-33 : valeur au début inconnue et cours d\'aujourd\'hui plus ancien, la valeur reste datée du début')]
    public function testRG281CoursPlusAncienEtValeurAuDebutInconnue(): void
    {
        $ligne = self::alpha('120', '2026-11-20');
        // Aucun cours conservé à la date de début ni avant : aucun flux de valeur au début ne porte cette date.
        $calculee = self::surPeriode(self::periode('2026-11-25', self::FIN, true), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], F::coursDeLaLigne(['2026-11-30' => '120']));

        self::assertNull($calculee->valeurAuDebut);
        self::assertSame('2026-11-25', $calculee->dateValeurActuelle?->format('Y-m-d'));
    }

    #[TestDox('RG-283 — CL-43 : à une fin passée, division sans équivalent après le cours retenu, valeur à la fin inconnue')]
    public function testRG283DivisionApresLeCoursRetenuALaFin(): void
    {
        $ligne = self::alpha('12');
        $calculee = self::surPeriode(
            self::periode('2026-01-05', '2026-06-30'),
            $ligne,
            // Achetée pendant la période : aucune valeur au début, seule celle de la fin est en cause.
            [F::achat($ligne, '2026-02-02', '10', '-1000'), F::division($ligne, '2026-06-15', '10')],
            F::coursDeLaLigne(['2026-05-29' => '120']),
        );

        self::assertNull($calculee->valeurActuelle);
        self::assertSame('2026-06-30', $calculee->valeurInconnueAu?->format('Y-m-d'));
        self::assertNull($calculee->dernierCours());
    }

    #[TestDox('RG-281 — CL-34 : opération datée après aujourd\'hui, comptée si la période finit aujourd\'hui, ignorée sinon')]
    public function testRG281OperationDateeApresAujourdhui(): void
    {
        $ligne = self::alpha();
        $operations = [F::achat($ligne, '2024-01-08', '10', '-600'), F::dividende($ligne, '2026-12-15', '30')];

        self::assertSame('30.00', self::montant(self::surPeriode(self::annee(), $ligne, $operations, self::cours())->totalPercu));
        self::assertSame('0.00', self::montant(self::surPeriode(self::periode(self::DEBUT, '2026-06-30'), $ligne, $operations, self::cours())->totalPercu));
    }

    #[TestDox('RG-280 / RG-282 — CL-40 : période d\'un jour, aujourd\'hui, même cours au début et à la fin, gain nul')]
    public function testRG281PeriodeDUnJour(): void
    {
        $ligne = self::alpha();
        // Le cours conservé du jour (90,00 €) n'est pas celui d'aujourd'hui (120,00 €) : il n'est pas lu.
        $calculee = self::surPeriode(self::periode(self::FIN, self::FIN, true), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], F::coursDeLaLigne([self::FIN => '90']));

        self::assertSame(['1200.00', '1200.00', '0.00'], [self::montant($calculee->valeurAuDebut), self::montant($calculee->valeurActuelle), self::montant($calculee->gain)]);
    }

    #[TestDox('RG-284 — Dividende pendant la période : gain, rendement et performance sur la période (scénario)')]
    public function testRG284ChiffresDeLaPeriode(): void
    {
        $ligne = self::alpha('105', self::FIN);
        $calculee = self::surPeriode(self::annee(), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600'), F::dividende($ligne, self::FIN, '50')], self::cours());

        self::assertSame(['1000.00', '50.00', '1050.00', '100.00', '10.00', '1000.00'], self::chiffres($calculee));
        // 365 jours exactement entre les deux dates.
        self::assertEqualsWithDelta(0.10, $calculee->performance, 0.00001);
    }

    #[TestDox('RG-284 — CL-46 : opération exclue avant ou pendant la période, ignorée y compris dans la quantité au début')]
    public function testRG284OperationExclue(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::annee(), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::exclue(F::achat($ligne, '2024-02-05', '5', '-300')),
            F::exclue(F::dividende($ligne, '2026-05-15', '50')),
        ], self::cours());

        self::assertSame(['1000.00', '0.00', '1200.00', '200.00', '20.00', '1000.00'], self::chiffres($calculee));
    }

    #[TestDox('RG-284 — CL-47 : la valeur au début ouvre la première période de détention dans le capital max engagé')]
    public function testRG284CapitalMax(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::annee(), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::achat($ligne, '2026-02-02', '5', '-500'),
        ], self::cours());

        self::assertSame('1500.00', self::montant($calculee->capitalMax()));
        self::assertSame(1, $calculee->nombrePeriodes());
        self::assertSame(self::DEBUT, $calculee->periodes->periodes[0]->debut->format('Y-m-d'));
    }

    #[TestDox('RG-284 — CL-48 : un seul dividende dans la période, total investi nul, rendement et performance « — »')]
    public function testRG284DividendeSeul(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::annee(), $ligne, [
            F::achat($ligne, '2024-01-08', '10', '-600'),
            F::vente($ligne, '2025-11-28', '10', '990'),
            F::dividende($ligne, '2025-12-10', '50'),
        ], self::cours());

        self::assertSame(['0.00', '50.00', null, '50.00', null, '0.00'], self::chiffres($calculee));
        self::assertNull($calculee->performance);
    }

    #[TestDox('RG-284 — CL-49 : actions reçues pendant la période, un gain ; reçues avant, une valeur au début')]
    public function testRG284ActionsRecues(): void
    {
        $delta = self::alpha('30', self::FIN);
        $cours = F::coursDeLaLigne([self::DEBUT => '25']);

        $pendant = self::surPeriode(self::annee(), $delta, [], $cours, [], [self::reception($delta, '2026-03-02', '12')]);
        self::assertSame(['0.00', '0.00', '360.00', '360.00', null, '0.00'], self::chiffres($pendant));

        $avant = self::surPeriode(self::annee(), $delta, [], $cours, [], [self::reception($delta, '2025-03-03', '12')]);
        self::assertSame(['300.00', '0.00', '360.00', '60.00', '20.00', '300.00'], self::chiffres($avant));
    }

    #[TestDox('RG-284 — CL-50 : période passée d\'un jour sans opération, gain nul, rendement 0,00 %, performance « — »')]
    public function testRG284UnJourSansOperation(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::periode(self::DEBUT, self::DEBUT), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600')], self::cours());

        self::assertSame(['1000.00', '0.00', '1000.00', '0.00', '0.00', '1000.00'], self::chiffres($calculee));
        self::assertNull($calculee->performance);
    }

    /**
     * @param list<string|null> $attendus
     */
    #[DataProvider('lignesSansValeur')]
    #[TestDox('RG-285 — Ligne sans valeur connue sur la période')]
    public function testRG285LigneSansValeur(string $cas, array $attendus, ?string $inconnueAu): void
    {
        // Le plus ancien cours conservé est postérieur au début dans les cas « inconnue au début ».
        $ligne = \in_array($cas, ['CL-52', 'CL-53'], true) ? self::alpha(null, null) : self::alpha();
        $cours = \in_array($cas, ['CL-51', 'CL-53', 'scénario'], true) ? F::coursDeLaLigne(['2026-01-05' => '100']) : self::cours();
        // L'achat pendant la période donne un flux d'achat : sans la règle, un taux calculé sur les seuls flux connus s'afficherait.
        $operations = [F::achat($ligne, '2024-01-08', '10', '-600'), F::achat($ligne, '2026-02-02', '1', '-100'), F::dividende($ligne, '2026-05-15', '50')];
        $calculee = self::surPeriode(self::annee(), $ligne, $operations, $cours);

        self::assertSame($attendus, self::chiffres($calculee));
        self::assertSame($inconnueAu, $calculee->valeurInconnueAu?->format('Y-m-d'));
        self::assertNull($calculee->performance);
        self::assertTrue($calculee->estEcarteeDeLaPeriode());
    }

    /**
     * @return iterable<string, array{string, list<string|null>, string}>
     */
    public static function lignesSansValeur(): iterable
    {
        yield 'scénario : inconnue au début' => ['scénario', [null, '50.00', '1320.00', null, null, null], self::DEBUT];
        yield 'CL-51 : au début seulement, total perçu et valeur à la fin affichés' => ['CL-51', [null, '50.00', '1320.00', null, null, null], self::DEBUT];
        yield 'CL-52 : à la fin seulement, total investi et capital max affichés' => ['CL-52', ['1100.00', '50.00', null, null, null, '1100.00'], self::FIN];
        yield 'CL-53 : aux deux dates, la date de début' => ['CL-53', [null, '50.00', null, null, null, null], self::DEBUT];
    }

    #[TestDox('RG-285 — CL-54 : ratio manquant, total investi « — » seulement si la ligne est détenue au début')]
    public function testRG285RatioManquant(): void
    {
        $ligne = self::alpha();
        $detenue = self::surPeriode(self::annee(), $ligne, [F::achat($ligne, '2024-01-08', '10', '-600'), F::division($ligne, '2024-06-03', null)], self::cours());
        $achetee = self::surPeriode(self::annee(), $ligne, [F::achat($ligne, '2026-02-02', '10', '-600'), F::division($ligne, '2026-03-02', null)], self::cours());

        self::assertSame([null, '0.00', null, null, null, null], self::chiffres($detenue));
        self::assertSame(['600.00', '0.00', null, null, null, null], self::chiffres($achetee));
        foreach ([$detenue, $achetee] as $calculee) {
            self::assertNull($calculee->valeurInconnueAu);
            self::assertNull($calculee->performance);
            self::assertTrue($calculee->estEcarteeDeLaPeriode());
        }
    }

    #[DataProvider('visibilites')]
    #[TestDox('RG-290 — Lignes masquées par la période')]
    public function testRG290Visibilite(string $cas, bool $masquee): void
    {
        $ligne = self::alpha();
        $achat = F::achat($ligne, '2024-01-08', '10', '-600');
        $vente = F::vente($ligne, '2024-03-01', '10', '700');
        $operations = match ($cas) {
            'vendue avant' => [$achat, $vente],
            'dividende après la vente' => [$achat, F::vente($ligne, '2025-11-28', '10', '990'), F::dividende($ligne, '2025-12-10', '50')],
            'vendue le jour du début' => [$achat, F::vente($ligne, self::DEBUT, '10', '990')],
            'achetée le jour de la fin' => [F::achat($ligne, self::FIN, '10', '-1200')],
            'achetée et vendue le même jour' => [F::achat($ligne, '2026-02-02', '10', '-1000'), F::vente($ligne, '2026-02-02', '10', '1000')],
            'division sans montant' => [$achat, $vente, F::division($ligne, '2026-02-02', '2')],
            'événement sans montant' => [$achat, $vente, F::operation($ligne, TypeOperation::Scission, '2026-02-02', null, null)],
            'tout exclu' => [F::exclue(F::achat($ligne, '2026-02-02', '10', '-1000'))],
            'actions reçues' => [],
            default => [$achat, F::division($ligne, '2024-06-03', null)],
        };

        $receptions = 'actions reçues' === $cas ? [self::reception($ligne, '2026-03-02', '12')] : [];

        self::assertSame($masquee, self::surPeriode(self::annee(), $ligne, $operations, self::cours(), [], $receptions)->masquee);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function visibilites(): iterable
    {
        yield 'scénario : vendue avant la période' => ['vendue avant', true];
        yield 'scénario : dividende après la vente' => ['dividende après la vente', false];
        yield 'CL-77 : vendue le jour du début' => ['vendue le jour du début', false];
        yield 'CL-77 : achetée le jour de la fin' => ['achetée le jour de la fin', false];
        yield 'CL-78 : achetée et vendue le même jour' => ['achetée et vendue le même jour', false];
        yield 'CL-79 : division sans montant, non détenue' => ['division sans montant', true];
        yield 'CL-79 : événement sans montant, non détenue' => ['événement sans montant', true];
        yield 'CL-80 : toutes les opérations exclues' => ['tout exclu', true];
        yield 'détenue sans ratio : écartée, non masquée' => ['sans ratio', false];
        yield 'seulement des actions reçues pendant la période' => ['actions reçues', false];
    }

    #[TestDox('RG-292 — Statut, quantité et durée à la date de fin (scénario, CL-85)')]
    public function testRG292StatutEtDuree(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(
            self::periode('2026-01-01', '2026-06-30'),
            $ligne,
            [F::achat($ligne, '2021-01-05', '10', '-600'), F::vente($ligne, '2026-09-15', '10', '900')],
            F::coursDeLaLigne(['2025-12-31' => '100', '2026-06-30' => '110']),
        );

        self::assertTrue($calculee->estDetenue());
        self::assertSame('10', $calculee->quantite->round(0)->value);
        self::assertSame(180, $calculee->periodes->joursTotal(new \DateTimeImmutable('2026-06-30')));
        self::assertSame('110.00', self::montant($calculee->dernierCours()));
        self::assertSame('2026-06-30', $calculee->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-292 — CL-86 : détenue aujourd\'hui mais pas à la fin, « Soldée » sans cours')]
    public function testRG292SoldeeALaFin(): void
    {
        $ligne = self::alpha();
        $calculee = self::surPeriode(self::periode('2026-01-01', '2026-06-30'), $ligne, [
            F::achat($ligne, '2021-01-05', '10', '-600'),
            F::vente($ligne, '2026-03-02', '10', '900'),
            F::achat($ligne, '2026-09-15', '4', '-400'),
        ], self::cours());

        self::assertSame('Soldée', $calculee->statut());
        self::assertNull($calculee->coursDu);
        self::assertNull($calculee->dernierCours());
    }

    #[TestDox('RG-292 / RG-88 — CL-87 : durée d\'un jour ; deux détentions dont une seule dans la période')]
    public function testRG292Durees(): void
    {
        $ligne = self::alpha();
        $operations = [
            F::achat($ligne, '2021-01-05', '10', '-600'),
            F::vente($ligne, '2024-03-01', '10', '700'),
            F::achat($ligne, '2026-06-01', '10', '-1000'),
        ];

        $unJour = self::surPeriode(self::periode(self::FIN, self::FIN, true), $ligne, $operations, self::cours());
        self::assertSame(0, $unJour->periodes->joursTotal(new \DateTimeImmutable(self::FIN)));

        $unAn = self::surPeriode(self::annee(), $ligne, $operations, self::cours());
        self::assertSame(1, $unAn->nombrePeriodes());
        self::assertSame(183, $unAn->periodes->joursTotal(new \DateTimeImmutable(self::FIN)));
    }

    #[TestDox('RG-297 — « moins d\'un an » jusqu\'à la fin : absent avec un cours de la veille (scénario), présent pour un achat de deux mois (CL-97)')]
    public function testRG297MoinsDUnAn(): void
    {
        $ligne = self::alpha('120', '2026-11-30');
        $detenueToutDuLong = self::surPeriode(self::annee(), $ligne, [F::achat($ligne, '2021-01-05', '10', '-600')], self::cours());
        self::assertNotNull($detenueToutDuLong->performance);
        self::assertFalse($detenueToutDuLong->moinsDUnAn);

        $troisAns = self::periode('2023-12-01', self::FIN, true);
        $recente = self::surPeriode($troisAns, $ligne, [F::achat($ligne, '2026-10-01', '10', '-1000')], self::cours());
        $autre = self::alpha();
        $ancienne = self::surPeriode($troisAns, $autre, [F::achat($autre, '2021-01-05', '10', '-600')], F::coursDeLaLigne(['2023-12-01' => '80']));

        self::assertTrue($recente->moinsDUnAn);
        self::assertFalse(CalculPerformance::portefeuille([$recente, $ancienne], $troisAns)->moinsDUnAn);

        // Soldée avant la fin : jusqu'au dernier flux.
        $soldee = self::surPeriode($troisAns, $ligne, [F::achat($ligne, '2024-01-08', '10', '-600'), F::vente($ligne, '2024-03-01', '10', '700')], self::cours());
        self::assertTrue($soldee->moinsDUnAn);
    }

    private static function annee(): Periode
    {
        return self::periode(self::DEBUT, self::FIN, true);
    }

    private static function alpha(?string $cours = '120', ?string $jour = self::FIN): Ligne
    {
        return F::ligne('Alpha', 'FR0000000001', $cours, $jour);
    }

    private static function cours(): CoursDeLaLigne
    {
        return F::coursDeLaLigne([self::DEBUT => '100', '2026-06-30' => '110']);
    }

    private static function reception(Ligne $ligne, string $jour, string $nombre): ActionsRecues
    {
        $origine = F::ligne('Origine', 'FR0000000009');

        return new ActionsRecues(F::operation($origine, TypeOperation::Scission, $jour, null, null), $ligne, F::nombre($nombre));
    }

    /**
     * @param list<Operation> $operations
     *
     * @return list<array{string|null, string, string|null}>
     */
    private static function flux(Periode $periode, Ligne $ligne, array $operations, CoursDeLaLigne $cours): array
    {
        $operationsLigne = OperationsLigne::depuis($operations);
        $bornes = BornesLigne::calculer($periode, $ligne, $operationsLigne, $cours);
        $calculee = CalculPerformance::ligne($ligne, $operationsLigne, $bornes);

        return array_map(
            static fn (FluxRetenu $f): array => [$f->date?->format('Y-m-d'), $f->libelle, self::montant($f->montant)],
            FluxRetenu::depuis($operationsLigne->retenues, $calculee->estDetenue(), $calculee->valeurActuelle, $calculee->dateValeurActuelle, bornes: $bornes),
        );
    }
}
