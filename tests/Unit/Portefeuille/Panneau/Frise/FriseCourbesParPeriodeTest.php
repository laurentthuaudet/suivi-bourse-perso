<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Cours\DivisionPubliee;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\Frise\TypeCourbeAbsente;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PlacementCw8;
use App\Portefeuille\Performance\SerieJournaliere;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Courbes de la frise par période de détention (RG-169 à RG-173, RG-191 à RG-195) ; nous sommes le 09/12/2026.
 *
 * Une coupure entre deux périodes est un point de valeur `null`, placé au lendemain de la fin de la période précédente.
 */
final class FriseCourbesParPeriodeTest extends TestCase
{
    private const string AUJOURDHUI = '2026-12-09';
    private const string ISIN = 'FR0000120578';

    // RG-191 — Courbes tracées sur les seules périodes de détention

    #[TestDox('RG-191 / RG-195 / RG-192 — Deux périodes (achat 05/01/2021, vente totale 01/03/2024, rachat 01/06/2026) : trois courbes tracées par période, rien entre le 02/03/2024 et le 31/05/2026 ; fins de période et reprise à 1 250,00 € (scénarios « Deux périodes de détention » et « Rachat après une vente totale »)')]
    public function testRG191DeuxPeriodes(): void
    {
        $ligne = F::ligne('Sanofi', self::ISIN, '520', '2026-12-01');
        $operations = [
            F::achat($ligne, '2021-01-05', '10', '-1000'),
            F::vente($ligne, '2024-03-01', '10', '1500'),
            F::achat($ligne, '2026-06-01', '2.5', '-1250'),
        ];
        $cw8 = ['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500', '2026-12-01' => '520'];
        $cours = ['2021-01-05' => '100', '2024-03-01' => '150', '2026-06-01' => '500', '2026-12-01' => '520'];

        $frise = self::frise($ligne, $operations, $cw8, $cours);

        foreach (['escalier' => self::escalier($frise), 'ligne' => self::courbe($frise, 'ligne'), 'cw8' => self::courbe($frise, 'cw8')] as $nom => $points) {
            self::assertSame([], self::valeursNonNulles($points, '2024-03-02', '2026-05-31'), "Aucun point de la courbe « $nom » entre les deux périodes.");
            self::assertSame([self::jour('2024-03-02')], self::coupures($points), "Coupure de la courbe « $nom » au lendemain de la vente totale.");
            self::assertSame(self::jour('2021-01-05'), $points[0][0]);
        }
        $argent = self::valeurs(self::escalier($frise));
        self::assertSame(100000, $argent['2024-03-01']);
        self::assertSame(125000, $argent['2026-06-01']);
        $placement = self::valeurs(self::courbe($frise, 'cw8'));
        self::assertSame(110000, $placement['2024-03-01']);
        self::assertSame(125000, $placement['2026-06-01'], 'Placement CW8 neuf de 1 250,00 € : 2,5 parts à 500,00 €.');
        $valeurLigne = self::valeurs(self::courbe($frise, 'ligne'));
        self::assertSame(150000, $valeurLigne['2024-03-01']);
        self::assertSame(125000, $valeurLigne['2026-06-01']);
        self::assertNull($valeurLigne['2024-03-02']);
    }

    #[TestDox('RG-191 — Rachat le lendemain de la vente totale : deux tronçons distincts, la coupure précède le premier point du rachat')]
    public function testRG191RachatLeLendemain(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::achat($ligne, '2025-03-04', '1', '-110')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-03-04' => '112'], ['2025-01-02' => '100', '2025-03-03' => '120', '2025-03-04' => '110']);

        self::assertSame([
            [self::jour('2025-01-02'), 10000],
            [self::jour('2025-03-03'), 10000],
            [self::jour('2025-03-04'), null],
            [self::jour('2025-03-04'), 11000],
            [self::jour(self::AUJOURDHUI), 11000],
        ], self::escalier($frise));
        foreach (['ligne', 'cw8'] as $nom) {
            $points = self::courbe($frise, $nom);
            $coupure = array_search(null, array_column($points, 1), true);
            self::assertIsInt($coupure, "Courbe « $nom » coupée.");
            self::assertSame(self::jour('2025-03-04'), $points[$coupure][0]);
            self::assertSame(self::jour('2025-03-04'), $points[$coupure + 1][0]);
            self::assertNotNull($points[$coupure + 1][1]);
        }
    }

    #[TestDox('RG-191 — Vente et rachat le même jour : une seule période (RG-87), courbes continues, sans remise à zéro, valeurs de fin de jour')]
    public function testRG191VenteEtRachatLeMemeJour(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::achat($ligne, '2025-03-03', '1', '-110')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110'], ['2025-01-02' => '100', '2025-03-03' => '120']);

        self::assertSame([], self::coupures(self::escalier($frise)));
        self::assertSame([], self::coupures(self::courbe($frise, 'ligne')));
        self::assertSame([], self::coupures(self::courbe($frise, 'cw8')));
        self::assertSame(9000, self::valeurs(self::escalier($frise))['2025-03-03'], 'Les trois flux du jour comptent : 100 - 120 + 110.');
        self::assertSame(12000, self::valeurs(self::courbe($frise, 'ligne'))['2025-03-03']);
    }

    #[TestDox('RG-191 — Trois périodes : trois tronçons par courbe, chacun partant de zéro')]
    public function testRG191TroisPeriodes(): void
    {
        $ligne = F::ligne();
        $operations = [
            F::achat($ligne, '2024-01-02', '1', '-100'), F::vente($ligne, '2024-02-01', '1', '120'),
            F::achat($ligne, '2024-06-03', '1', '-200'), F::vente($ligne, '2024-07-01', '1', '260'),
            F::achat($ligne, '2025-01-02', '1', '-300'), F::vente($ligne, '2025-02-03', '1', '280'),
        ];
        $cw8 = ['2024-01-02' => '100', '2024-02-01' => '110', '2024-06-03' => '120', '2024-07-01' => '130', '2025-01-02' => '140', '2025-02-03' => '150'];

        $cours = ['2024-01-02' => '100', '2024-02-01' => '120', '2024-06-03' => '200', '2024-07-01' => '260', '2025-01-02' => '300', '2025-02-03' => '280'];

        $frise = self::frise($ligne, $operations, $cw8, $cours);

        self::assertCount(2, self::coupures(self::courbe($frise, 'ligne')));
        $valeurLigne = self::valeurs(self::courbe($frise, 'ligne'));
        self::assertSame([10000, 12000, 20000, 26000, 30000, 28000], [$valeurLigne['2024-01-02'], $valeurLigne['2024-02-01'], $valeurLigne['2024-06-03'], $valeurLigne['2024-07-01'], $valeurLigne['2025-01-02'], $valeurLigne['2025-02-03']]);
        self::assertCount(2, self::coupures(self::escalier($frise)));
        self::assertCount(2, self::coupures(self::courbe($frise, 'cw8')));
        $argent = self::valeurs(self::escalier($frise));
        self::assertSame([10000, 20000, 30000], [$argent['2024-01-02'], $argent['2024-06-03'], $argent['2025-01-02']]);
        $placement = self::valeurs(self::courbe($frise, 'cw8'));
        self::assertSame([10000, 20000, 30000], [$placement['2024-01-02'], $placement['2024-06-03'], $placement['2025-01-02']]);
    }

    #[TestDox('RG-191 — Dividende perçu après la vente totale : l\'axe va jusqu\'au dividende (RG-166), son point est affiché, aucune courbe après la vente totale (scénario « Dividende perçu après la vente totale »)')]
    public function testRG191DividendeApresLaVenteTotale(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::dividende($ligne, '2025-05-10', '5')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-05-10' => '115'], ['2025-01-02' => '100', '2025-03-03' => '120']);
        $donnees = $frise->donnees();

        self::assertSame(self::jour('2025-05-10'), $donnees['fin']);
        self::assertSame(['2025-01-02', '2025-03-03', '2025-05-10'], array_map(static fn (array $o): string => self::date($o['j']), $donnees['operations']));
        self::assertSame(self::jour('2025-03-03'), self::dernier(self::escalier($frise)));
        self::assertSame(self::jour('2025-03-03'), self::dernier(self::courbe($frise, 'ligne')));
        self::assertSame(self::jour('2025-03-03'), self::dernier(self::courbe($frise, 'cw8')), 'La courbe finit au jour de la vente totale, plus au dernier flux (RG-170).');
        self::assertNull($frise->jourSansCours);
    }

    #[TestDox('RG-191 — Axe étendu à 30 jours vers le passé (RG-166) : aucune courbe avant le premier jour de détention')]
    public function testRG191AxeEtendu(): void
    {
        $ligne = F::ligne('Sanofi', self::ISIN, '500', self::AUJOURDHUI);

        $frise = self::frise($ligne, [F::achat($ligne, self::AUJOURDHUI, '2', '-1000')], ['2026-12-09' => '500'], ['2026-12-01' => '490', '2026-12-09' => '500']);

        self::assertSame(self::jour('2026-11-09'), $frise->donnees()['debut']);
        self::assertSame(self::jour(self::AUJOURDHUI), self::escalier($frise)[0][0]);
        self::assertSame(self::jour(self::AUJOURDHUI), self::courbe($frise, 'ligne')[0][0]);
        self::assertSame(self::jour(self::AUJOURDHUI), self::courbe($frise, 'cw8')[0][0]);
    }

    #[TestDox('RG-191 — Ligne détenue : la période en cours garde ses fins (argent net engagé jusqu\'à aujourd\'hui, valeur de la ligne et placement CW8 jusqu\'à la date de la valeur actuelle) ; sans valeur actuelle, le placement CW8 finit au plus récent cours conservé')]
    public function testRG191LigneDetenue(): void
    {
        $avec = F::ligne('Sanofi', self::ISIN, '600', '2025-06-02');
        $sans = F::ligne();
        $cw8 = ['2025-01-02' => '500', '2025-06-02' => '600', '2025-12-31' => '700'];

        $friseAvec = self::frise($avec, [F::achat($avec, '2025-01-02', '2', '-1000')], $cw8, ['2025-01-02' => '500', '2025-06-02' => '600']);
        $friseSans = self::frise($sans, [F::achat($sans, '2025-01-02', '2', '-1000')], $cw8);

        self::assertSame(self::jour(self::AUJOURDHUI), self::dernier(self::escalier($friseAvec)));
        self::assertSame(self::jour('2025-06-02'), self::dernier(self::courbe($friseAvec, 'ligne')));
        self::assertSame(self::jour('2025-06-02'), self::dernier(self::courbe($friseAvec, 'cw8')));
        self::assertSame(self::jour(self::AUJOURDHUI), self::dernier(self::escalier($friseSans)));
        self::assertNull($friseSans->donnees()['ligne']);
        self::assertSame(self::jour('2025-12-31'), self::dernier(self::courbe($friseSans, 'cw8')));
    }

    #[TestDox('RG-191 / RG-192 — Période d\'un seul jour (achat et vente totale le même jour) : un point par courbe, à la valeur de RG-192')]
    public function testRG191PeriodeDUnJour(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-03-03', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120')];

        $frise = self::frise($ligne, $operations, ['2025-03-03' => '100'], ['2025-03-03' => '130']);

        self::assertSame([[self::jour('2025-03-03'), 10000]], self::escalier($frise));
        self::assertSame([[self::jour('2025-03-03'), 13000]], self::courbe($frise, 'ligne'));
        self::assertSame([[self::jour('2025-03-03'), 10000]], self::courbe($frise, 'cw8'));
    }

    #[TestDox('RG-191 — Vente partielle pendant une période : courbes continues, valeurs de fin de jour, après la vente')]
    public function testRG191VentePartielle(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-03-03', '1', '600')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '500', '2025-03-03' => '550'], ['2025-01-02' => '500', '2025-03-03' => '550']);

        self::assertSame([], self::coupures(self::escalier($frise)));
        self::assertSame([], self::coupures(self::courbe($frise, 'cw8')));
        self::assertSame(40000, self::valeurs(self::escalier($frise))['2025-03-03']);
        self::assertSame(55000, self::valeurs(self::courbe($frise, 'ligne'))['2025-03-03']);
        self::assertSame(50000, self::valeurs(self::courbe($frise, 'cw8'))['2025-03-03'], '2 parts moins 600/550 : 0,909… part à 550,00 €.');
    }

    #[TestDox('RG-191 — Achat exclu (RG-95) : les périodes sont celles calculées sans lui, un tronçon disparaît ; réintégré, il revient')]
    public function testRG191OperationExclue(): void
    {
        $ligne = F::ligne();
        $cw8 = ['2025-01-02' => '100', '2025-03-03' => '110', '2025-06-02' => '120'];
        $avec = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::achat($ligne, '2025-06-02', '1', '-110')];
        $sans = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::exclue(F::achat($ligne, '2025-06-02', '1', '-110'))];

        self::assertCount(1, self::coupures(self::escalier(self::frise($ligne, $avec, $cw8))));
        $friseSans = self::frise($ligne, $sans, $cw8);
        self::assertSame([], self::coupures(self::escalier($friseSans)));
        self::assertSame(self::jour('2025-03-03'), self::dernier(self::escalier($friseSans)));

        // Fusion : la vente totale exclue, les deux périodes n'en font plus qu'une.
        $fusion = [F::achat($ligne, '2025-01-02', '1', '-100'), F::exclue(F::vente($ligne, '2025-03-03', '1', '120')), F::achat($ligne, '2025-06-02', '1', '-110')];
        self::assertSame([], self::coupures(self::escalier(self::frise($ligne, $fusion, $cw8))));

        // Raccourcissement : le premier achat exclu, la période commence avec le suivant.
        $court = [F::exclue(F::achat($ligne, '2025-01-02', '1', '-100')), F::achat($ligne, '2025-02-03', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120')];
        self::assertSame(self::jour('2025-02-03'), self::escalier(self::frise($ligne, $court, $cw8))[0][0]);
    }

    #[TestDox('RG-191 / RG-178 — Valeur de la ligne non tracée (cours inconnu) : message inchangé, argent net engagé et placement CW8 tracés par période')]
    public function testRG191ValeurDeLaLigneNonTracee(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::achat($ligne, '2025-06-02', '1', '-110')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-06-02' => '120']);

        self::assertSame(TypeCourbeAbsente::Cours, $frise->courbeLigneAbsente?->type);
        self::assertNull($frise->donnees()['ligne']);
        self::assertCount(1, self::coupures(self::escalier($frise)));
        self::assertCount(1, self::coupures(self::courbe($frise, 'cw8')));
    }

    /**
     * @param list<string> $dates achat puis vente totale
     */
    #[DataProvider('lignesSoldeesAUnePeriode')]
    #[TestDox('RG-191 — Ligne soldée à une seule période : aucune coupure dans aucune courbe')]
    public function testRG191UneSeulePeriode(array $dates): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, $dates[0], '1', '-100'), F::vente($ligne, $dates[1], '1', '120')];

        $frise = self::frise($ligne, $operations, [$dates[0] => '100'], [$dates[0] => '100']);

        self::assertSame([], self::coupures(self::escalier($frise)));
        self::assertSame([], self::coupures(self::courbe($frise, 'ligne')));
        self::assertSame([], self::coupures(self::courbe($frise, 'cw8')));
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function lignesSoldeesAUnePeriode(): iterable
    {
        yield 'sur plusieurs mois' => [['2025-01-02', '2025-06-02']];
        yield 'le lendemain' => [['2025-01-02', '2025-01-03']];
    }

    // RG-195 — Chaque période repart de zéro

    #[TestDox('RG-195 — Dividende perçu entre deux périodes : point affiché, ignoré par l\'argent net engagé et le placement CW8 de la période suivante')]
    public function testRG195DividendeEntreDeuxPeriodes(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::dividende($ligne, '2025-04-01', '7'), F::achat($ligne, '2025-06-02', '1', '-110')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-04-01' => '115', '2025-06-02' => '120']);

        self::assertCount(4, $frise->donnees()['operations']);
        self::assertSame(11000, self::valeurs(self::escalier($frise))['2025-06-02']);
        self::assertSame(11000, self::valeurs(self::courbe($frise, 'cw8'))['2025-06-02']);
    }

    #[TestDox('RG-195 — Flux retenu antérieur au premier jour de détention (dividende avant le premier achat) : ignoré par les courbes, sans effet sur RG-171')]
    public function testRG195DividendeAvantLePremierAchat(): void
    {
        $ligne = F::ligne();
        $operations = [F::dividende($ligne, '2024-12-01', '5'), F::achat($ligne, '2025-01-02', '1', '-100')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110']);

        self::assertSame([self::jour('2025-01-02'), 10000], self::escalier($frise)[0]);
        self::assertNull($frise->jourSansCours);
        self::assertNotNull($frise->donnees()['cw8']);
        self::assertSame(self::jour('2024-12-01'), $frise->donnees()['operations'][0]['j']);
    }

    #[TestDox('RG-195 — Dividende perçu le jour du rachat : compté dans la nouvelle période')]
    public function testRG195DividendeLeJourDuRachat(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '120'), F::achat($ligne, '2025-06-02', '1', '-110'), F::dividende($ligne, '2025-06-02', '4')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-06-02' => '200']);

        self::assertSame(10600, self::valeurs(self::escalier($frise))['2025-06-02']);
        self::assertSame(10600, self::valeurs(self::courbe($frise, 'cw8'))['2025-06-02'], '110 - 4 = 106 € achetés à 200 € : 0,53 part valant 106 €.');
    }

    #[TestDox('RG-195 — Ligne à une seule période : le bout du placement CW8 vaut le placement de tous les flux (chiffre clé) ; à plusieurs périodes, il en diffère')]
    public function testRG195BoutDuPlacement(): void
    {
        $cw8 = ['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500', '2026-12-01' => '520'];
        $cours = ['2021-01-05' => '100', '2026-12-01' => '520'];
        $une = F::ligne('Sanofi', self::ISIN, '520', '2026-12-01');
        $deux = F::ligne('Sanofi', self::ISIN, '520', '2026-12-01');
        $cas = [
            [$une, [F::achat($une, '2021-01-05', '10', '-1000')], true],
            [$deux, [F::achat($deux, '2021-01-05', '10', '-1000'), F::vente($deux, '2024-03-01', '10', '1500'), F::achat($deux, '2026-06-01', '2.5', '-1250')], false],
        ];

        foreach ($cas as [$ligne, $operations, $identique]) {
            $performance = CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
            $chiffreCle = FriseLigne::centimes(PlacementCw8::depuis($performance->fluxOperations, F::serieCw8($cw8))->parts->mul('520'));

            $bout = self::dernier(self::courbe(self::frise($ligne, $operations, $cw8, $cours), 'cw8'), 1);

            self::assertSame($identique, $chiffreCle === $bout, $identique ? 'Une période : même valeur.' : 'Plusieurs périodes : la courbe repart de zéro.');
        }
    }

    // RG-169 et RG-170 — Valeurs pendant une période

    #[TestDox('RG-169 — Dividendes supérieurs à l\'argent engagé, ou vente partielle avec plus-value : l\'escalier passe sous zéro pendant la période')]
    public function testRG169SousZeroPendantUnePeriode(): void
    {
        $ligne = F::ligne();

        $dividendes = self::frise($ligne, [F::achat($ligne, '2025-01-02', '1', '-100'), F::dividende($ligne, '2025-02-03', '150')], ['2025-01-02' => '100']);
        $partielle = self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2025-02-03', '5', '1500')], ['2025-01-02' => '100']);

        self::assertSame(-5000, self::valeurs(self::escalier($dividendes))['2025-02-03']);
        self::assertSame(-50000, self::valeurs(self::escalier($partielle))['2025-02-03']);
    }

    #[TestDox('RG-170 — Vente partielle très rentable : parts négatives, courbe CW8 sous zéro pendant la période')]
    public function testRG170PartsNegatives(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2025-02-03', '1', '3000')], ['2025-01-02' => '100', '2025-02-03' => '100']);

        self::assertSame(-200000, self::valeurs(self::courbe($frise, 'cw8'))['2025-02-03']);
    }

    // RG-171 — Placement CW8 non tracé

    #[TestDox('RG-171 — Flux sans cours du CW8 hors de toute période (dividende avant le premier achat) : courbe tracée, sans message')]
    public function testRG171FluxSansCoursHorsPeriode(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::dividende($ligne, '2024-06-01', '5'), F::achat($ligne, '2025-01-02', '1', '-100')], ['2025-01-02' => '100']);

        self::assertNull($frise->jourSansCours);
        self::assertNotNull($frise->donnees()['cw8']);
    }

    #[TestDox('RG-171 — Flux sans cours du CW8 dans la première période seulement : courbe non tracée sur aucune période (tout ou rien), message avec la date de ce flux')]
    public function testRG171ToutOuRien(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2020-01-02', '1', '-100'), F::vente($ligne, '2020-06-01', '1', '120'), F::achat($ligne, '2025-03-03', '1', '-110')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110']);

        self::assertNull($frise->donnees()['cw8']);
        self::assertEquals(new \DateTimeImmutable('2020-01-02'), $frise->jourSansCours);
        self::assertCount(1, self::coupures(self::escalier($frise)));
    }

    #[TestDox('RG-171 / RG-193 — Périodes non calculables : tous les flux retenus sont pris en compte, même un dividende hors période sans cours')]
    public function testRG171PeriodesNonCalculables(): void
    {
        $ligne = F::ligne();
        $operations = [F::dividende($ligne, '2024-06-01', '5'), F::achat($ligne, '2025-01-02', '1', '-100'), F::division($ligne, '2025-02-03', null)];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100']);

        self::assertNull($frise->donnees()['cw8']);
        self::assertEquals(new \DateTimeImmutable('2024-06-01'), $frise->jourSansCours);
    }

    // RG-172 — Valeur actuelle sur la frise

    #[TestDox('RG-172 — Ligne détenue à deux périodes : le point « Valeur actuelle » porte la valeur de la courbe CW8 de la période en cours, pas celle du chiffre clé')]
    public function testRG172ValeurDeLaCourbe(): void
    {
        $ligne = F::ligne('Sanofi', self::ISIN, '520', '2026-12-01');
        $operations = [F::achat($ligne, '2021-01-05', '10', '-1000'), F::vente($ligne, '2024-03-01', '10', '1500'), F::achat($ligne, '2026-06-01', '2.5', '-1250')];

        $frise = self::frise($ligne, $operations, ['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500', '2026-12-01' => '520'], ['2026-06-01' => '500', '2026-12-01' => '520']);

        self::assertSame(['j' => self::jour('2026-12-01'), 'c' => 130000, 'cw8' => 130000], $frise->donnees()['valeur']);
    }

    // RG-192 — Fin d'une période close par une vente totale

    #[TestDox('RG-192 — Vente totale de 1 500,00 € un jour où l\'action clôt à 151,00 € et le CW8 à 110,00 € : fins à 1 510,00 € (valeur de la ligne), 1 000,00 € (argent net engagé) et 1 100,00 € (CW8) (scénario « Vente totale avec plus-value »)')]
    public function testRG192VenteTotaleAvecPlusValue(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2026-01-02', '10', '1500')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2026-01-02' => '110'], ['2025-01-02' => '100', '2026-01-02' => '151']);

        self::assertSame([151000, 100000, 110000], [
            self::valeurs(self::courbe($frise, 'ligne'))['2026-01-02'],
            self::valeurs(self::escalier($frise))['2026-01-02'],
            self::valeurs(self::courbe($frise, 'cw8'))['2026-01-02'],
        ]);
    }

    #[TestDox('RG-192 — Jour de la vente totale non coté (samedi) : cours de l\'action et du CW8 du dernier jour coté avant')]
    public function testRG192JourNonCote(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2026-01-02', '10', '-1000'), F::vente($ligne, '2026-01-03', '10', '1500')];

        $frise = self::frise($ligne, $operations, ['2026-01-02' => '100'], ['2026-01-02' => '140']);

        self::assertSame(140000, self::valeurs(self::courbe($frise, 'ligne'))['2026-01-03']);
        self::assertSame(100000, self::valeurs(self::courbe($frise, 'cw8'))['2026-01-03']);
    }

    #[TestDox('RG-192 — Achat et vente totale le même jour : quantité après l\'achat ; argent net engagé et CW8 comptent l\'achat, pas la vente')]
    public function testRG192AchatEtVenteLeMemeJour(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-03-03', '10', '-1000'), F::vente($ligne, '2025-03-03', '10', '1200')], ['2025-03-03' => '100'], ['2025-03-03' => '120']);

        self::assertSame(120000, self::valeurs(self::courbe($frise, 'ligne'))['2025-03-03']);
        self::assertSame(100000, self::valeurs(self::escalier($frise))['2025-03-03']);
        self::assertSame(100000, self::valeurs(self::courbe($frise, 'cw8'))['2025-03-03']);
    }

    #[TestDox('RG-192 — Dividende perçu le jour de la vente totale : compté dans l\'argent net engagé et le placement CW8 de fin de période')]
    public function testRG192DividendeLeJourDeLaVente(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2026-01-02', '10', '1500'), F::dividende($ligne, '2026-01-02', '20')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2026-01-02' => '110'], ['2025-01-02' => '100', '2026-01-02' => '151']);

        self::assertSame(98000, self::valeurs(self::escalier($frise))['2026-01-02']);
        self::assertSame(108000, self::valeurs(self::courbe($frise, 'cw8'))['2026-01-02']);
    }

    #[TestDox('RG-192 — Plusieurs ventes le jour qui clôt la période : toutes écartées')]
    public function testRG192PlusieursVentes(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2026-01-02', '4', '600'), F::vente($ligne, '2026-01-02', '6', '900')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2026-01-02' => '110'], ['2025-01-02' => '100', '2026-01-02' => '151']);

        self::assertSame(151000, self::valeurs(self::courbe($frise, 'ligne'))['2026-01-02']);
        self::assertSame(100000, self::valeurs(self::escalier($frise))['2026-01-02']);
        self::assertSame(110000, self::valeurs(self::courbe($frise, 'cw8'))['2026-01-02']);
    }

    #[TestDox('RG-192 — Vente totale supérieure à la quantité détenue (quantité négative ensuite) : quantité avant les ventes du jour, positive ; argent net engagé sans la vente')]
    public function testRG192VenteSuperieureALaQuantite(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-02-03', '5', '2600')], ['2025-01-02' => '500', '2025-02-03' => '520'], ['2025-01-02' => '500', '2025-02-03' => '520']);

        self::assertSame(104000, self::valeurs(self::courbe($frise, 'ligne'))['2025-02-03']);
        self::assertSame(100000, self::valeurs(self::escalier($frise))['2025-02-03']);
    }

    #[TestDox('RG-192 — Division d\'actions le jour de la vente totale : quantité multipliée par le ratio avant les ventes (RG-09)')]
    public function testRG192DivisionLeJourDeLaVente(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::division($ligne, '2025-06-02', '10'), F::vente($ligne, '2025-06-02', '100', '1500')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-06-02' => '110'], ['2025-01-02' => '100', '2025-06-02' => '15'], [new DivisionPubliee('2025-06-02', F::nombre('10'), F::nombre('1'))]);

        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame(150000, self::valeurs(self::courbe($frise, 'ligne'))['2025-06-02'], '100 actions à 15,00 €.');
    }

    #[TestDox('RG-192 — Division le jour de la vente totale, recalage de RG-187 : la division du courtier précède de deux jours celle de la source, le cours coté est ramené à l\'unité de la quantité avant les ventes')]
    public function testRG192DivisionRecalee(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::division($ligne, '2025-06-02', '10'), F::vente($ligne, '2025-06-02', '100', '1500')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-06-02' => '110'], ['2025-01-02' => '100', '2025-06-02' => '100', '2025-06-04' => '10'], [new DivisionPubliee('2025-06-04', F::nombre('10'), F::nombre('1'))]);

        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame(100000, self::valeurs(self::courbe($frise, 'ligne'))['2025-06-02'], 'Cours coté 100,00 € ramené à 10,00 € : 100 actions valent 1 000,00 €.');
    }

    #[TestDox('RG-192 / RG-184 — Action cotée hors euro : valeur de fin convertie au taux de change du jour du cours retenu')]
    public function testRG192DeviseEtrangere(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2025-03-03', '10', '1500')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110'], ['2025-01-02' => '100', '2025-03-03' => '138'], [], 'USD', ['2025-01-02' => '1.0000', '2025-03-03' => '1.0350']);

        self::assertSame(133333, self::valeurs(self::courbe($frise, 'ligne'))['2025-03-03'], '10 actions à 138,00 USD au taux de 1,0350.');
    }

    // RG-193 — Courbes sans périodes de détention calculables

    #[TestDox('RG-193 — Division sans ratio (RG-89) : argent net engagé et placement CW8 sans interruption ni remise à zéro entre les deux périodes, un seul placement, pas de valeur de la ligne (RG-179) (scénario « Division sans ratio »)')]
    public function testRG193DivisionSansRatio(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-1000'), F::vente($ligne, '2025-03-03', '1', '1500'), F::division($ligne, '2025-04-01', null), F::achat($ligne, '2025-06-02', '1', '-1200')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-06-02' => '120']);

        self::assertSame([[self::jour('2025-01-02'), 100000], [self::jour('2025-03-03'), -50000], [self::jour('2025-06-02'), 70000], [self::jour(self::AUJOURDHUI), 70000]], self::escalier($frise));
        self::assertSame([], self::coupures(self::courbe($frise, 'cw8')));
        self::assertSame(TypeCourbeAbsente::Ratio, $frise->courbeLigneAbsente?->type);
        self::assertSame([], $frise->donnees()['bandes']);
        self::assertFalse($frise->sansPeriode);
    }

    #[TestDox('RG-193 — Division sans ratio exclue (RG-95) : périodes calculables, RG-191 et RG-195 s\'appliquent')]
    public function testRG193DivisionSansRatioExclue(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2025-01-02', '1', '-1000'), F::vente($ligne, '2025-03-03', '1', '1500'), F::exclue(F::division($ligne, '2025-04-01', null)), F::achat($ligne, '2025-06-02', '1', '-1200')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100', '2025-03-03' => '110', '2025-06-02' => '120']);

        self::assertCount(1, self::coupures(self::escalier($frise)));
        self::assertSame(120000, self::valeurs(self::escalier($frise))['2025-06-02']);
    }

    // RG-194 — Frise sans période de détention

    #[TestDox('RG-194 — Transfert entrant et vente exclus, dividende retenu : axe et point du dividende seuls, ni « Période de détention », ni « Argent net engagé », ni « CW8 à flux identiques » dans la légende, aucun autre message de courbe (scénario « Achats tous exclus »)')]
    public function testRG194AchatsTousExclus(): void
    {
        $ligne = F::ligne();
        $operations = [F::exclue(F::transfert($ligne, '2025-01-02', '10', '-1000')), F::exclue(F::vente($ligne, '2025-03-03', '10', '1200')), F::dividende($ligne, '2025-05-02', '5')];

        $frise = self::frise($ligne, $operations, ['2025-01-02' => '100']);
        $donnees = $frise->donnees();

        self::assertTrue($frise->sansPeriode);
        self::assertFalse($frise->sansFlux);
        self::assertSame([], $donnees['escalier']);
        self::assertNull($donnees['ligne']);
        self::assertNull($donnees['cw8']);
        self::assertSame([], $donnees['bandes']);
        self::assertCount(1, $donnees['operations']);
        self::assertSame(['dividende'], array_keys($frise->legende));
        self::assertNull($frise->jourSansCours);
        self::assertNull($frise->courbeLigneAbsente);
        self::assertNull($frise->divisionNonSuivie);
    }

    #[TestDox('RG-194 — Aucun flux retenu : le message de RG-174 seul, pas celui de RG-194')]
    public function testRG194AucunFluxRetenu(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '1', '-100'))], ['2025-01-02' => '100']);

        self::assertTrue($frise->sansFlux);
        self::assertFalse($frise->sansPeriode);
    }

    // RG-176 — Légende

    #[TestDox('RG-176 — Ligne avec périodes : légende inchangée (période, argent net engagé, valeur de la ligne, CW8, valeur actuelle, points)')]
    public function testRG176LegendeInchangee(): void
    {
        $ligne = F::ligne('Sanofi', self::ISIN, '520', '2026-12-01');
        $operations = [F::achat($ligne, '2021-01-05', '10', '-1000'), F::vente($ligne, '2024-03-01', '10', '1500'), F::achat($ligne, '2026-06-01', '2.5', '-1250')];

        $frise = self::frise($ligne, $operations, ['2021-01-05' => '100', '2024-03-01' => '110', '2026-06-01' => '500', '2026-12-01' => '520'], ['2021-01-05' => '100', '2026-12-01' => '520']);

        self::assertSame(['periode', 'argent', 'ligne', 'cw8', 'valeur', 'achat', 'vente'], array_keys($frise->legende));
    }

    // Aides

    /**
     * @param list<Operation>            $operations
     * @param array<string, string>      $cw8        clôture du CW8 par jour
     * @param array<string, string>      $cours      clôture cotée de la ligne par jour dans la devise ; vide : aucun cours
     * @param list<DivisionPubliee>      $divisions
     * @param array<string, string>|null $taux       taux de la devise par jour ; `null` : aucun (euro)
     */
    private static function frise(Ligne $ligne, array $operations, array $cw8, array $cours = [], array $divisions = [], string $devise = 'EUR', ?array $taux = null): FriseLigne
    {
        ksort($cours);
        $retenues = OperationsLigne::depuis($operations);
        $coursDeLaLigne = [] === $cours
            ? CoursDeLaLigne::aucun()
            : new CoursDeLaLigne(
                new SerieJournaliere(array_keys($cours), array_values(array_map(F::nombre(...), $cours))),
                $devise,
                null === $taux ? null : new SerieJournaliere(array_keys($taux), array_values(array_map(F::nombre(...), $taux))),
                $divisions,
            );

        return FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, F::serieCw8($cw8), new \DateTimeImmutable(self::AUJOURDHUI), $coursDeLaLigne);
    }

    /**
     * @return list<array{int, int|null}>
     */
    private static function escalier(FriseLigne $frise): array
    {
        return $frise->donnees()['escalier'];
    }

    /**
     * @return list<array{int, int|null}>
     */
    private static function courbe(FriseLigne $frise, string $nom): array
    {
        $courbe = 'ligne' === $nom ? $frise->donnees()['ligne'] : $frise->donnees()['cw8'];
        self::assertIsArray($courbe, "La courbe « $nom » est tracée.");

        return array_map(static fn (int $jour, ?int $centimes): array => [$jour, $centimes], $courbe['j'], $courbe['c']);
    }

    /**
     * @param list<array{int, int|null}> $points
     *
     * @return list<int> jours de coupure
     */
    private static function coupures(array $points): array
    {
        return array_values(array_map(static fn (array $point): int => $point[0], array_filter($points, static fn (array $point): bool => null === $point[1])));
    }

    /**
     * Valeur par jour « AAAA-MM-JJ » ; un jour de coupure vaut `null`, sauf si un point du même jour le suit (le point est retenu).
     *
     * @param list<array{int, int|null}> $points
     *
     * @return array<string, int|null>
     */
    private static function valeurs(array $points): array
    {
        $valeurs = [];
        foreach ($points as [$jour, $centimes]) {
            $valeurs[self::date($jour)] = $centimes;
        }

        return $valeurs;
    }

    /**
     * @param list<array{int, int|null}> $points
     *
     * @return list<int> jours portant une valeur entre les deux dates incluses
     */
    private static function valeursNonNulles(array $points, string $du, string $au): array
    {
        return array_values(array_map(static fn (array $point): int => $point[0], array_filter($points, static fn (array $point): bool => null !== $point[1] && $point[0] >= self::jour($du) && $point[0] <= self::jour($au))));
    }

    /**
     * @param list<array{int, int|null}> $points
     */
    private static function dernier(array $points, int $indice = 0): ?int
    {
        return $points[\count($points) - 1][$indice];
    }

    private static function date(int $jour): string
    {
        return new \DateTimeImmutable('@'.($jour * 86_400))->format('Y-m-d');
    }

    private static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }
}
