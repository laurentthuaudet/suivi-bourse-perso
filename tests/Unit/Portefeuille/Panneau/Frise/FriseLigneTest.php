<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Panneau\Frise;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\Jours;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\SerieCw8;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FriseLigneTest extends TestCase
{
    private const string AUJOURDHUI = '2026-12-09';

    // RG-166 — Section et axe

    #[TestDox('RG-166 — Ligne soldée (Sanofi) : l\'axe va du 05/01/2021 au 01/03/2024 et une bande couvre la période (scénario « Ligne soldée »)')]
    public function testRG166LigneSoldee(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $frise = self::frise($ligne, [
            F::transfert($ligne, '2021-01-05', '30', '-2400'),
            F::dividende($ligne, '2022-05-10', '100.80'),
            F::vente($ligne, '2024-03-01', '30', '2696.50'),
        ]);

        $donnees = $frise->donnees();
        self::assertFalse($frise->sansFlux);
        self::assertSame(self::jour('2021-01-05'), $donnees['debut']);
        self::assertSame(self::jour('2024-03-01'), $donnees['fin']);
        self::assertSame([[self::jour('2021-01-05'), self::jour('2024-03-01')]], $donnees['bandes']);
    }

    #[TestDox('RG-166 — Ligne détenue (LVMH, achat du 03/02/2025, ouverte le 09/12/2026) : l\'axe va jusqu\'à aujourd\'hui, même si la valeur actuelle est antérieure (scénario « Ligne détenue »)')]
    public function testRG166LigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-11-30');

        $donnees = self::frise($ligne, [F::achat($ligne, '2025-02-03', '2', '-1200')])->donnees();

        self::assertSame(self::jour('2025-02-03'), $donnees['debut']);
        self::assertSame(self::jour(self::AUJOURDHUI), $donnees['fin']);
        self::assertSame([[self::jour('2025-02-03'), self::jour(self::AUJOURDHUI)]], $donnees['bandes']);
    }

    #[TestDox('RG-166 — Ligne soldée puis rachetée : deux bandes, la seconde jusqu\'à aujourd\'hui')]
    public function testRG166SoldeePuisRachetee(): void
    {
        $ligne = F::ligne();

        $donnees = self::frise($ligne, [
            F::achat($ligne, '2024-01-02', '1', '-100'),
            F::vente($ligne, '2024-06-03', '1', '120'),
            F::achat($ligne, '2025-01-02', '1', '-110'),
        ])->donnees();

        self::assertSame([
            [self::jour('2024-01-02'), self::jour('2024-06-03')],
            [self::jour('2025-01-02'), self::jour(self::AUJOURDHUI)],
        ], $donnees['bandes']);
    }

    #[TestDox('RG-166 — Axe de moins de 30 jours (un seul flux acheté aujourd\'hui, ou achat le 01/03/2026 et vente le 13/03/2026) : début reculé pour couvrir 30 jours')]
    #[DataProvider('axesCourts')]
    public function testRG166AxeDe30JoursAuMoins(string $achat, ?string $vente, string $debutAttendu, string $finAttendue): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, $achat, '1', '-100')];
        if (null !== $vente) {
            $operations[] = F::vente($ligne, $vente, '1', '110');
        }

        $donnees = self::frise($ligne, $operations)->donnees();

        self::assertSame(self::jour($debutAttendu), $donnees['debut']);
        self::assertSame(self::jour($finAttendue), $donnees['fin']);
        self::assertSame(30, $donnees['fin'] - $donnees['debut']);
    }

    /**
     * @return iterable<string, array{string, ?string, string, string}>
     */
    public static function axesCourts(): iterable
    {
        yield 'détenue achetée aujourd\'hui' => [self::AUJOURDHUI, null, '2026-11-09', self::AUJOURDHUI];
        yield 'soldée en 12 jours' => ['2026-03-01', '2026-03-13', '2026-02-11', '2026-03-13'];
    }

    #[TestDox('RG-166 — Période de détention d\'un seul jour (achat et vente totale le même jour) : bande [jour, jour], élargie à 2 pixels par le dessin')]
    public function testRG166PeriodeDUnJour(): void
    {
        $ligne = F::ligne();

        $donnees = self::frise($ligne, [F::achat($ligne, '2025-03-03', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '110')])->donnees();

        self::assertSame([[self::jour('2025-03-03'), self::jour('2025-03-03')]], $donnees['bandes']);
    }

    #[TestDox('RG-166 — Division sans ratio (RG-89) : aucune bande ni « Période de détention » dans la légende ; le reste est tracé')]
    public function testRG166DivisionSansRatio(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::division($ligne, '2025-06-01', null)]);

        self::assertSame([], $frise->donnees()['bandes']);
        self::assertArrayNotHasKey('periode', $frise->legende);
        self::assertSame([[self::jour('2025-01-02'), 100000]], $frise->donnees()['escalier']);
        self::assertCount(2, $frise->donnees()['operations']);
    }

    #[TestDox('RG-166 — Division sans ratio exclue (RG-95) : les bandes sont tracées')]
    public function testRG166DivisionSansRatioExclue(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::exclue(F::division($ligne, '2025-06-01', null))]);

        self::assertSame([[self::jour('2025-01-02'), self::jour(self::AUJOURDHUI)]], $frise->donnees()['bandes']);
        self::assertArrayHasKey('periode', $frise->legende);
    }

    #[TestDox('RG-166 — Graduations par année au-delà de deux ans, par mois sinon (exactement deux ans : par mois)')]
    #[DataProvider('graduations')]
    public function testRG166Graduations(string $achat, string $vente, string $attendu): void
    {
        $ligne = F::ligne();

        $donnees = self::frise($ligne, [F::achat($ligne, $achat, '1', '-100'), F::vente($ligne, $vente, '1', '110')])->donnees();

        self::assertSame($attendu, $donnees['graduations']);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function graduations(): iterable
    {
        yield 'trois ans' => ['2021-01-05', '2024-03-01', 'annee'];
        yield 'deux ans et un jour' => ['2024-01-01', '2026-01-02', 'annee'];
        yield 'exactement deux ans' => ['2024-01-01', '2026-01-01', 'mois'];
        yield 'un an' => ['2025-03-01', '2026-03-01', 'mois'];
    }

    #[TestDox('RG-166 — Plus ancien point d\'opération : une division non exclue antérieure à tout flux retenu (achat exclu) : l\'axe commence à la division')]
    public function testRG166AxeCommenceALaDivision(): void
    {
        $ligne = F::ligne();

        $donnees = self::frise($ligne, [
            F::division($ligne, '2024-01-01', '10'),
            F::exclue(F::achat($ligne, '2024-06-03', '1', '-100')),
            F::dividende($ligne, '2025-03-03', '5'),
        ])->donnees();

        self::assertSame(self::jour('2024-01-01'), $donnees['debut']);
        self::assertSame(self::jour('2025-03-03'), $donnees['fin']);
    }

    // RG-167 — Points des opérations

    #[TestDox('RG-167 — Opération exclue, de tout type, division comprise : aucun point (scénario « Dividende exclu »)')]
    #[DataProvider('operationsExclues')]
    public function testRG167OperationExclue(int $exclue, string $jourExclu): void
    {
        $ligne = F::ligne();
        $operations = [
            F::achat($ligne, '2025-01-02', '10', '-1000'),
            F::dividende($ligne, '2025-03-03', '20'),
            F::division($ligne, '2025-04-04', '2'),
            F::vente($ligne, '2025-05-05', '10', '1100'),
        ];
        F::exclue($operations[$exclue]);

        $jours = array_map(static fn (array $o): int => $o['j'], self::frise($ligne, $operations)->donnees()['operations']);

        self::assertCount(3, $jours);
        self::assertNotContains(self::jour($jourExclu), $jours);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function operationsExclues(): iterable
    {
        yield 'achat' => [0, '2025-01-02'];
        yield 'dividende' => [1, '2025-03-03'];
        yield 'division' => [2, '2025-04-04'];
        yield 'vente' => [3, '2025-05-05'];
    }

    #[TestDox('RG-167 — Types des points : transfert entrant comme un achat, division renseignée ou non en gris, dividende et vente à part')]
    public function testRG167TypesDesPoints(): void
    {
        $ligne = F::ligne();

        $operations = self::frise($ligne, [
            F::transfert($ligne, '2025-01-02', '10', '-1000'),
            F::division($ligne, '2025-02-03', '2'),
            F::division($ligne, '2025-03-03', null),
            F::dividende($ligne, '2025-04-04', '20'),
            F::vente($ligne, '2025-05-05', '1', '110'),
        ])->donnees()['operations'];

        self::assertSame([['achat'], ['division'], ['division'], ['dividende'], ['vente']], array_column($operations, 't'));
    }

    #[TestDox('RG-167 — Achat et dividende le même jour : un seul jour, deux points superposés et une seule infobulle listant les deux')]
    public function testRG167MemeJour(): void
    {
        $ligne = F::ligne();

        $operations = self::frise($ligne, [F::achat($ligne, '2025-03-03', '2', '-200'), F::dividende($ligne, '2025-03-03', '5')])->donnees()['operations'];

        self::assertCount(1, $operations);
        self::assertSame(['achat', 'dividende'], $operations[0]['t']);
        self::assertSame(['Achat de 2 actions : -200,00 €', 'Dividende : 5,00 €'], $operations[0]['l']);
    }

    // RG-168 — Infobulle d'un point d'opération

    #[TestDox('RG-168 — Textes d\'infobulle : vente, achat d\'une action, quantités décimales, transfert entrant, dividende (scénario « Survol d\'une vente »)')]
    #[DataProvider('textes')]
    public function testRG168Textes(TypeOperation $type, ?string $quantite, string $montant, string $attendu): void
    {
        $ligne = F::ligne();

        $operations = self::frise($ligne, [F::operation($ligne, $type, '2024-03-01', $quantite, $montant)])->donnees()['operations'];

        self::assertSame('01/03/2024', $operations[0]['d']);
        self::assertSame([$attendu], $operations[0]['l']);
    }

    /**
     * @return iterable<string, array{TypeOperation, ?string, string, string}>
     */
    public static function textes(): iterable
    {
        yield 'vente de 30 actions' => [TypeOperation::Vente, '-30', '2696.50', 'Vente de 30 actions : 2 696,50 €'];
        yield 'achat d\'une action' => [TypeOperation::Achat, '1', '-700', 'Achat de 1 action : -700,00 €'];
        yield 'quantité 1,5 : singulier' => [TypeOperation::Achat, '1.5', '-700', 'Achat de 1,5 action : -700,00 €'];
        yield 'quantité 2,5 : pluriel' => [TypeOperation::Achat, '2.5', '-700', 'Achat de 2,5 actions : -700,00 €'];
        yield 'transfert entrant' => [TypeOperation::TransfertEntrant, '30', '-2400', 'Transfert entrant de 30 actions : -2 400,00 €'];
        yield 'dividende' => [TypeOperation::Dividende, null, '100.80', 'Dividende : 100,80 €'];
    }

    #[TestDox('RG-168 — Division d\'actions avec ratio 10, ou sans ratio (scénario « Survol d\'une division »)')]
    #[DataProvider('divisions')]
    public function testRG168Division(?string $ratio, string $attendu): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $operations = self::frise($ligne, [F::achat($ligne, '2024-01-10', '5', '-900'), F::division($ligne, '2024-06-10', $ratio)])->donnees()['operations'];

        self::assertSame('10/06/2024', $operations[1]['d']);
        self::assertSame([$attendu], $operations[1]['l']);
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function divisions(): iterable
    {
        yield 'ratio 10' => ['10', 'Division d\'actions (ratio 10)'];
        yield 'ratio à renseigner' => [null, 'Division d\'actions (ratio à renseigner)'];
    }

    #[TestDox('RG-168 — Achat antérieur à une division de ratio 10 : quantité de l\'export, non multipliée')]
    public function testRG168QuantiteNonMultipliee(): void
    {
        $ligne = F::ligne();

        $operations = self::frise($ligne, [F::achat($ligne, '2025-01-02', '5', '-500'), F::division($ligne, '2025-06-01', '10')])->donnees()['operations'];

        self::assertSame(['Achat de 5 actions : -500,00 €'], $operations[0]['l']);
    }

    #[TestDox('RG-168 — Deux opérations le même jour dont une exclue : seule l\'opération non exclue est listée ; deux non exclues : une ligne chacune, dans l\'ordre importé')]
    public function testRG168MemeJour(): void
    {
        $ligne = F::ligne();

        $avecExclue = self::frise($ligne, [F::achat($ligne, '2025-03-03', '2', '-200'), F::exclue(F::dividende($ligne, '2025-03-03', '5'))])->donnees()['operations'];
        $sansExclue = self::frise($ligne, [F::dividende($ligne, '2025-03-03', '5'), F::achat($ligne, '2025-03-03', '2', '-200')])->donnees()['operations'];

        self::assertSame(['Achat de 2 actions : -200,00 €'], $avecExclue[0]['l']);
        self::assertSame(['Dividende : 5,00 €', 'Achat de 2 actions : -200,00 €'], $sansExclue[0]['l']);
    }

    // RG-169 — Argent net engagé

    #[TestDox('RG-169 — Achat de -1 000 €, dividende de 100 €, achat de 200 € : 1 000, 900 puis 1 100 (scénario « Achat puis dividende »)')]
    public function testRG169AchatDividendeAchat(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-1000'),
            F::dividende($ligne, '2025-02-03', '100'),
            F::achat($ligne, '2025-03-03', '1', '-200'),
        ])->donnees()['escalier'];

        self::assertSame([[self::jour('2025-01-02'), 100000], [self::jour('2025-02-03'), 90000], [self::jour('2025-03-03'), 110000]], $escalier);
    }

    #[TestDox('RG-169 — Achat de -1 000 € puis vente totale de 1 500 € : -500 € après la vente, sous zéro (scénario « Vente avec plus-value »)')]
    public function testRG169VenteAvecPlusValue(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [F::achat($ligne, '2025-01-02', '1', '-1000'), F::vente($ligne, '2025-06-02', '1', '1500')])->donnees()['escalier'];

        self::assertSame([[self::jour('2025-01-02'), 100000], [self::jour('2025-06-02'), -50000]], $escalier);
    }

    #[TestDox('RG-169 — Vente totale puis rachat : l\'escalier ne repart pas de zéro au rachat')]
    public function testRG169RachatSansRepartirDeZero(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-1000'),
            F::vente($ligne, '2025-06-02', '1', '1500'),
            F::achat($ligne, '2025-09-01', '1', '-1000'),
        ])->donnees()['escalier'];

        self::assertSame([100000, -50000, 50000], array_column($escalier, 1));
    }

    #[TestDox('RG-169 — Deux flux le même jour : une seule marche, du total des deux')]
    public function testRG169DeuxFluxLeMemeJour(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [F::achat($ligne, '2025-01-02', '1', '-1000'), F::achat($ligne, '2025-01-02', '1', '-500')])->donnees()['escalier'];

        self::assertSame([[self::jour('2025-01-02'), 150000]], $escalier);
    }

    #[TestDox('RG-169 — Division d\'actions ou opération exclue : aucune marche')]
    public function testRG169DivisionEtExclue(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-1000'),
            F::division($ligne, '2025-02-03', '2'),
            F::exclue(F::dividende($ligne, '2025-03-03', '50')),
        ])->donnees()['escalier'];

        self::assertSame([[self::jour('2025-01-02'), 100000]], $escalier);
    }

    #[TestDox('RG-169 — Ligne n\'ayant que des dividendes retenus (achats exclus) : escalier négatif dès le premier dividende')]
    public function testRG169DividendesSeuls(): void
    {
        $ligne = F::ligne();

        $escalier = self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '1', '-1000')), F::dividende($ligne, '2025-02-03', '100')])->donnees()['escalier'];

        self::assertSame([[self::jour('2025-02-03'), -10000]], $escalier);
    }

    // RG-170 — Placement CW8

    #[TestDox('RG-170 — Achat de -1 000 € à 500 € puis dividende de 60 € à 600 € : 1 000 € puis 1 140 € ; seuls les jours cotés, de flux et de fin sont des points (scénario « Achat puis dividende »)')]
    public function testRG170AchatPuisDividende(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-06-02');
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-01-03' => '500', '2025-01-06' => '510', '2025-06-02' => '600', '2025-12-31' => '700']);

        $courbe = self::present(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::dividende($ligne, '2025-06-02', '60')], $serie)->donnees()['cw8']);

        self::assertSame([self::jour('2025-01-02'), self::jour('2025-01-03'), self::jour('2025-01-06'), self::jour('2025-06-02')], $courbe['j']);
        self::assertSame([100000, 100000, 102000, 114000], $courbe['c']);
    }

    #[TestDox('RG-170 — Flux un samedi : parts au cours du vendredi, marche au samedi ; ligne soldée : la courbe s\'arrête au dernier flux')]
    public function testRG170FluxUnSamediEtLigneSoldee(): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-01-31' => '100', '2025-02-03' => '110', '2025-02-10' => '120', '2025-03-03' => '130']);

        $courbe = self::present(self::frise($ligne, [F::achat($ligne, '2025-02-01', '10', '-1000'), F::vente($ligne, '2025-02-10', '10', '1200')], $serie)->donnees()['cw8']);

        self::assertSame([self::jour('2025-02-01'), self::jour('2025-02-03'), self::jour('2025-02-10')], $courbe['j']);
        self::assertSame([100000, 110000, 0], $courbe['c']);
    }

    #[TestDox('RG-170 — Jour non coté au milieu de l\'historique (jour férié) : valeur au cours du dernier jour coté avant')]
    public function testRG170JourNonCote(): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-12-24' => '100', '2025-12-26' => '110']);

        $courbe = self::present(self::frise($ligne, [F::achat($ligne, '2025-12-25', '10', '-1000'), F::vente($ligne, '2025-12-26', '10', '1100')], $serie)->donnees()['cw8']);

        self::assertSame([self::jour('2025-12-25'), self::jour('2025-12-26')], $courbe['j']);
        self::assertSame([100000, 0], $courbe['c']);
    }

    #[TestDox('RG-170 — Ligne détenue valorisée : la courbe s\'arrête à la date de la valeur actuelle, l\'axe va jusqu\'à aujourd\'hui')]
    public function testRG170DetenueValorisee(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-06-02');
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '600', '2025-12-31' => '700']);

        $donnees = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], $serie)->donnees();

        self::assertSame(self::jour('2025-06-02'), self::dernier(self::present($donnees['cw8'])['j']));
        self::assertSame(self::jour(self::AUJOURDHUI), $donnees['fin']);
    }

    #[TestDox('RG-170 — Valeur actuelle datée après le plus récent cours du CW8 conservé : la courbe va jusqu\'à cette date, au dernier cours conservé')]
    public function testRG170ValeurApresLeDernierCours(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-07-01');
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '600']);

        $courbe = self::present(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], $serie)->donnees()['cw8']);

        self::assertSame([self::jour('2025-01-02'), self::jour('2025-06-02'), self::jour('2025-07-01')], $courbe['j']);
        self::assertSame([100000, 120000, 120000], $courbe['c']);
    }

    #[TestDox('RG-170 — Ligne soldée plus rentable que le CW8 (achat de -1 000 € à 100 €, vente de 1 500 € à 110 €) : la courbe finit à -400 €')]
    public function testRG170SoldeeSousZero(): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        $courbe = self::present(self::frise($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::vente($ligne, '2026-01-01', '10', '1500')], $serie)->donnees()['cw8']);

        self::assertSame(-40000, self::dernier($courbe['c']));
    }

    #[TestDox('RG-170 — Ligne détenue sans aucun cours (performance « — ») : courbe jusqu\'au plus récent cours du CW8, ou au dernier flux s\'il est plus récent')]
    #[DataProvider('detenueSansCours')]
    public function testRG170DetenueSansCours(string $dernierCours, string $finAttendue): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-01-02' => '500', $dernierCours => '600']);
        $operations = [F::achat($ligne, '2025-01-02', '2', '-1000'), F::dividende($ligne, '2025-02-03', '10')];

        $frise = self::frise($ligne, $operations, $serie);

        self::assertNull(self::performance($ligne, $operations)->performance);
        self::assertNull($frise->jourSansCours);
        self::assertSame(self::jour($finAttendue), self::dernier(self::present($frise->donnees()['cw8'])['j']));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function detenueSansCours(): iterable
    {
        yield 'dernier cours plus récent' => ['2025-06-02', '2025-06-02'];
        yield 'dernier flux plus récent' => ['2025-01-10', '2025-02-03'];
    }

    #[TestDox('RG-170 — Ligne avec une division sans ratio (performance « — ») : courbe tracée comme pour une ligne sans valeur actuelle')]
    public function testRG170DivisionSansRatio(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-03-03');
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '600']);
        $operations = [F::achat($ligne, '2025-01-02', '2', '-1000'), F::division($ligne, '2025-02-03', null)];

        $donnees = self::frise($ligne, $operations, $serie)->donnees();

        self::assertNull(self::performance($ligne, $operations)->performance);
        self::assertSame(self::jour('2025-06-02'), self::dernier(self::present($donnees['cw8'])['j']));
        self::assertNull($donnees['valeur']);
    }

    #[TestDox('RG-170 — Flux tous du même signe (calcul sans solution, RG-13) : courbe tracée')]
    public function testRG170FluxDuMemeSigne(): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-03-03' => '600']);

        $frise = self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '1', '-1000')), F::dividende($ligne, '2025-03-03', '60')], $serie);

        self::assertNotNull($frise->donnees()['cw8']);
        self::assertSame([-6000], self::present($frise->donnees()['cw8'])['c']);
    }

    // RG-171 — Placement CW8 non tracé

    #[TestDox('RG-171 — Flux antérieur à l\'historique du CW8 : pas de courbe, date du flux, légende sans « CW8 à flux identiques » ; le reste est tracé (scénario « Flux antérieur à l\'historique du CW8 »)')]
    public function testRG171FluxAnterieurALHistorique(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $serie = F::serieCw8(['2009-06-16' => '60', '2010-01-04' => '62']);

        $frise = self::frise($ligne, [F::transfert($ligne, '2009-01-05', '30', '-2400'), F::vente($ligne, '2010-01-04', '30', '2500')], $serie);

        self::assertSame('2009-01-05', $frise->jourSansCours?->format('Y-m-d'));
        self::assertNull($frise->donnees()['cw8']);
        self::assertArrayNotHasKey('cw8', $frise->legende);
        self::assertCount(2, $frise->donnees()['escalier']);
        self::assertCount(2, $frise->donnees()['operations']);
        self::assertCount(1, $frise->donnees()['bandes']);
    }

    #[TestDox('RG-171 — Aucun cours du CW8 conservé : message avec la date du premier flux retenu')]
    public function testRG171AucunCoursConserve(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-02-03', '1', '110')], new SerieCw8([], []));

        self::assertSame('2025-01-02', $frise->jourSansCours?->format('Y-m-d'));
        self::assertNull($frise->donnees()['cw8']);
    }

    #[TestDox('RG-171 — Le seul flux sans cours est exclu : courbe tracée, pas de message')]
    public function testRG171FluxSansCoursExclu(): void
    {
        $ligne = F::ligne();
        $serie = F::serieCw8(['2025-01-02' => '100', '2025-03-03' => '110']);

        $frise = self::frise($ligne, [F::exclue(F::achat($ligne, '2008-01-02', '1', '-100')), F::achat($ligne, '2025-01-02', '1', '-100'), F::vente($ligne, '2025-03-03', '1', '110')], $serie);

        self::assertNull($frise->jourSansCours);
        self::assertNotNull($frise->donnees()['cw8']);
    }

    #[TestDox('RG-171 — Ligne détenue jamais valorisée (performance « — ») et flux antérieur à l\'historique : la frise porte le message de RG-171')]
    public function testRG171PerformanceTiretEtFluxAnterieur(): void
    {
        $ligne = F::ligne();
        $operations = [F::achat($ligne, '2009-01-05', '1', '-100')];

        $frise = self::frise($ligne, $operations, F::serieCw8(['2009-06-16' => '60']));

        self::assertNull(self::performance($ligne, $operations)->performance);
        self::assertSame('2009-01-05', $frise->jourSansCours?->format('Y-m-d'));
    }

    // RG-172 — Valeur actuelle

    #[TestDox('RG-172 — Ligne détenue valorisée : point à la date et au montant de la valeur actuelle, avec la valeur du placement CW8 à cette date (scénario « Comparaison au bout de la frise »)')]
    public function testRG172ValeurActuelle(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $serie = F::serieCw8(['2026-01-02' => '500', '2026-12-01' => '760']);

        $frise = self::frise($ligne, [F::achat($ligne, '2026-01-02', '2', '-1000')], $serie);

        self::assertSame(['j' => self::jour('2026-12-01'), 'c' => 140000, 'cw8' => 152000], $frise->donnees()['valeur']);
        self::assertArrayHasKey('valeur', $frise->legende);
    }

    #[TestDox('RG-172 — Courbe non tracée (RG-171) : le point a sa valeur sans valeur CW8')]
    public function testRG172CourbeNonTracee(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');

        $valeur = self::present(self::frise($ligne, [F::achat($ligne, '2020-01-02', '2', '-1000')], F::serieCw8(['2026-01-02' => '500']))->donnees()['valeur']);

        self::assertSame(140000, $valeur['c']);
        self::assertNull($valeur['cw8']);
    }

    #[TestDox('RG-172 — Ligne détenue sans valeur actuelle (aucun cours, division sans ratio) ou ligne soldée : pas de point, pas de « Valeur actuelle » dans la légende')]
    public function testRG172SansPoint(): void
    {
        $sansCours = F::ligne();
        $divisee = F::ligne('LVMH', 'FR0000121014', '700', '2026-12-01');
        $soldee = F::ligne('Sanofi', 'FR0000120578', '700', '2026-12-01');

        foreach ([
            self::frise($sansCours, [F::achat($sansCours, '2025-01-02', '1', '-100')]),
            self::frise($divisee, [F::achat($divisee, '2025-01-02', '1', '-100'), F::division($divisee, '2025-02-03', null)]),
            self::frise($soldee, [F::achat($soldee, '2025-01-02', '1', '-100'), F::vente($soldee, '2025-02-03', '1', '110')]),
        ] as $frise) {
            self::assertNull($frise->donnees()['valeur']);
            self::assertArrayNotHasKey('valeur', $frise->legende);
        }
    }

    #[TestDox('RG-172 — Valeur actuelle datée du jour d\'un achat (cours antérieur au dernier achat, RG-11) : le point et le point d\'opération sont à la même date')]
    public function testRG172MemeJourQuUnAchat(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-11-30');

        $donnees = self::frise($ligne, [F::achat($ligne, '2026-12-01', '2', '-1400')])->donnees();

        self::assertSame(self::jour('2026-12-01'), self::present($donnees['valeur'])['j']);
        self::assertSame(self::jour('2026-12-01'), $donnees['operations'][0]['j']);
    }

    // RG-173 — Données de l'infobulle des courbes (la recherche du jour sous le pointeur est vérifiée dans le navigateur)

    #[TestDox('RG-173 — Jours couverts : premier flux (escalier) jusqu\'à la fin de l\'axe, courbe CW8 jusqu\'à la valeur actuelle seulement, courbe absente si non tracée (scénario « Survol d\'un jour entre deux opérations »)')]
    public function testRG173Couverture(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-06-02');
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-03-03' => '550', '2025-06-02' => '600']);

        $donnees = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], $serie)->donnees();
        $sansCourbe = self::frise($ligne, [F::achat($ligne, '2020-01-02', '2', '-1000')], $serie)->donnees();

        self::assertSame(self::jour('2025-01-02'), $donnees['escalier'][0][0]);
        self::assertSame(self::jour(self::AUJOURDHUI), $donnees['fin']);
        self::assertSame([self::jour('2025-01-02'), self::jour('2025-03-03'), self::jour('2025-06-02')], self::present($donnees['cw8'])['j']);
        self::assertSame(110000, self::present($donnees['cw8'])['c'][1]);
        self::assertNull($sansCourbe['cw8']);
    }

    // RG-174 — Sans flux retenu

    #[TestDox('RG-174 — Toutes les opérations exclues, ou seule une division non exclue : aucun flux retenu, ni données ni légende (scénario « Toutes les opérations exclues »)')]
    public function testRG174SansFlux(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');

        foreach ([
            self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '1', '-100')), F::exclue(F::dividende($ligne, '2025-02-03', '5'))]),
            self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '1', '-100')), F::division($ligne, '2025-02-03', '2')]),
            self::frise($ligne, []),
        ] as $frise) {
            self::assertTrue($frise->sansFlux);
            self::assertSame([], $frise->donnees()['operations']);
            self::assertSame([], $frise->donnees()['escalier']);
            self::assertNull($frise->donnees()['cw8']);
            self::assertNull($frise->donnees()['valeur']);
            self::assertSame([], $frise->legende);
            self::assertNull($frise->jourSansCours);
        }
    }

    // RG-176 — Légende

    #[TestDox('RG-176 — Ligne soldée sans division : légende sans « Valeur actuelle » ni « Division d\'actions » (scénario « Ligne soldée sans division »)')]
    public function testRG176LigneSoldeeSansDivision(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $serie = F::serieCw8(['2021-01-05' => '60', '2024-03-01' => '90']);

        $frise = self::frise($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400'), F::dividende($ligne, '2022-05-10', '100.80'), F::vente($ligne, '2024-03-01', '30', '2696.50')], $serie);

        self::assertSame(
            ['Période de détention', 'Argent net engagé', 'CW8 à flux identiques', 'Achat ou transfert entrant', 'Vente', 'Dividende'],
            array_values($frise->legende),
        );
    }

    #[TestDox('RG-176 — Ligne détenue valorisée avec division, dividende, vente : tous les signes, dans l\'ordre de la légende')]
    public function testRG176TousLesSignes(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '700', '2026-11-30');
        $serie = F::serieCw8(['2025-01-02' => '500']);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '4', '-100'), F::division($ligne, '2025-02-03', '2'), F::dividende($ligne, '2025-03-03', '5'), F::vente($ligne, '2025-04-04', '1', '110')], $serie);

        self::assertSame(
            ['periode', 'argent', 'cw8', 'valeur', 'achat', 'vente', 'dividende', 'division'],
            array_keys($frise->legende),
        );
    }

    #[TestDox('RG-176 — Ligne sans dividende : pas de « Dividende » ; transferts entrants seuls : « Achat ou transfert entrant »')]
    public function testRG176SansDividendeEtTransferts(): void
    {
        $ligne = F::ligne();

        $frise = self::frise($ligne, [F::transfert($ligne, '2025-01-02', '4', '-100'), F::vente($ligne, '2025-04-04', '4', '110')], F::serieCw8(['2025-01-02' => '500']));

        self::assertArrayNotHasKey('dividende', $frise->legende);
        self::assertSame('Achat ou transfert entrant', $frise->legende['achat']);
    }

    // Format compact

    #[TestDox('RG-170 — Ligne entrée en 2009 : 4 500 jours cotés, tous transmis, en moins de 200 ms ; le JSON se décode sans perte')]
    public function testRG170Volume(): void
    {
        $cours = [];
        $depart = new \DateTimeImmutable('2009-06-16');
        for ($i = 0; \count($cours) < 4500; ++$i) {
            $date = $depart->modify(\sprintf('+%d days', $i));
            if ((int) $date->format('N') < 6) {
                $cours[$date->format('Y-m-d')] = (string) (50 + $i % 70);
            }
        }
        $ligne = F::ligne('Ancienne', 'FR0000000009', '100', '2026-12-09');
        $serie = F::serieCw8($cours);

        $debut = hrtime(true);
        $donnees = self::frise($ligne, [F::achat($ligne, '2009-06-16', '10', '-500')], $serie)->donnees();
        $duree = (hrtime(true) - $debut) / 1_000_000;

        self::assertLessThan(200, $duree);
        self::assertGreaterThanOrEqual(4500, \count(self::present($donnees['cw8'])['j']));
        self::assertCount(\count(self::present($donnees['cw8'])['j']), self::present($donnees['cw8'])['c']);
        self::assertSame($donnees, json_decode(json_encode($donnees, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR));
    }

    /**
     * @param list<Operation> $operations
     */
    private static function frise(Ligne $ligne, array $operations, ?SerieCw8 $serie = null): FriseLigne
    {
        $retenues = OperationsLigne::depuis($operations);

        return FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, $serie ?? F::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable(self::AUJOURDHUI));
    }

    /**
     * @param list<Operation> $operations
     */
    private static function performance(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    /**
     * @param list<int> $liste
     */
    private static function dernier(array $liste): int
    {
        return $liste[\count($liste) - 1];
    }

    /**
     * @template T of array<mixed>
     *
     * @param T|null $valeur
     *
     * @return T
     */
    private static function present(?array $valeur): array
    {
        self::assertNotNull($valeur);

        return $valeur;
    }

    private static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }
}
