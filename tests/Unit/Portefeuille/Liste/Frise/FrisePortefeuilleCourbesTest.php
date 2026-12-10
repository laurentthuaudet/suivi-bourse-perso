<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste\Frise;

use App\Cours\DivisionPubliee;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PlacementCw8;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\FriseDuPortefeuille as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Argent net engagé, valeur du portefeuille, placement CW8 et valeur actuelle de la frise du portefeuille (RG-200 à RG-203, RG-207, RG-208) ;
 * nous sommes le 10/12/2026. Montants des courbes en centimes.
 */
final class FrisePortefeuilleCourbesTest extends TestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';

    // RG-200 — Argent net engagé

    #[TestDox('RG-200 — Sanofi : achat de -1 000,00 € le 02/01/2024, vente totale de 1 500,00 € le 03/03/2025 ; LVMH : achat de -1 000,00 € le 02/01/2025 : 1 000,00 €, puis 2 000,00 €, puis 500,00 €, sans remise à zéro (scénario « Vente totale d\'une ligne pendant la détention d\'une autre »)')]
    public function testRG200VenteTotalePendantLaDetentionDUneAutre(): void
    {
        self::assertSame(
            [[P::jour('2024-01-02'), 100000], [P::jour('2025-01-02'), 200000], [P::jour('2025-03-03'), 50000], [P::jour('2026-12-10'), 50000]],
            P::frise(self::sanofiEtLvmh())->donnees()['escalier'],
        );
    }

    #[TestDox('RG-200 — Dividende d\'une ligne soldée perçu pendant la détention d\'une autre ligne : il fait baisser l\'argent net engagé')]
    public function testRG200DividendeDUneLigneSoldee(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $escalier = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '10', '-1000'), F::vente($a, '2024-06-03', '10', '1100'), F::dividende($a, '2024-08-01', '50')]),
            P::entree($b, [F::achat($b, '2024-02-01', '5', '-500')]),
        ])->donnees()['escalier'];

        self::assertSame([[P::jour('2024-01-02'), 100000], [P::jour('2024-02-01'), 150000], [P::jour('2024-06-03'), 40000], [P::jour('2024-08-01'), 35000], [P::jour('2026-12-10'), 35000]], $escalier);
    }

    #[TestDox('RG-200 — Dividende perçu alors qu\'aucune ligne n\'est détenue : point affiché, aucune marche ; rachat ensuite : l\'argent net engagé repart du montant du rachat')]
    public function testRG200DividendeHorsPeriodeEtRachat(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '10', '-1000'), F::vente($a, '2024-03-01', '10', '1100'), F::dividende($a, '2024-05-01', '40')]),
            P::entree($b, [F::achat($b, '2024-09-02', '5', '-500')]),
        ])->donnees();

        self::assertSame(
            [[P::jour('2024-01-02'), 100000], [P::jour('2024-03-01'), 100000], [P::jour('2024-03-02'), null], [P::jour('2024-09-02'), 50000], [P::jour('2026-12-10'), 50000]],
            $donnees['escalier'],
        );
        self::assertContains('01/05/2024', array_column($donnees['operations'], 'd'));
    }

    #[TestDox('RG-200 — Deux flux le même jour, de lignes différentes : une seule marche, du total')]
    public function testRG200DeuxFluxLeMemeJour(): void
    {
        $a = F::ligne('A', 'FR0000000001', '100', '2026-12-09');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $escalier = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '1', '-100')]),
            P::entree($b, [F::achat($b, '2024-01-02', '2', '-200')]),
        ])->donnees()['escalier'];

        self::assertSame([[P::jour('2024-01-02'), 30000], [P::jour('2026-12-10'), 30000]], $escalier);
    }

    #[TestDox('RG-200 — Flux d\'une ligne écartée : aucune marche')]
    public function testRG200FluxDUneLigneEcartee(): void
    {
        $ecartee = F::ligne('Écartée', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $escalier = P::frise([
            P::entree($ecartee, [F::achat($ecartee, '2024-02-01', '1', '-900')], P::sansCours()),
            P::entree($b, [F::achat($b, '2024-01-02', '1', '-100')]),
        ])->donnees()['escalier'];

        self::assertSame([[P::jour('2024-01-02'), 10000], [P::jour('2026-12-10'), 10000]], $escalier);
    }

    #[TestDox('RG-200 — Division d\'actions, opération exclue : aucune marche')]
    public function testRG200DivisionEtOperationExclue(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '100', '2026-12-09');
        $cours = P::cours(['2000-01-03' => '100', '2026-12-09' => '100'], divisions: [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $escalier = P::frise([P::entree($ligne, [
            F::achat($ligne, '2024-01-02', '1', '-100'),
            F::division($ligne, '2024-06-10', '10'),
            F::exclue(F::dividende($ligne, '2024-08-01', '30')),
        ], $cours)])->donnees()['escalier'];

        self::assertSame([[P::jour('2024-01-02'), 10000], [P::jour('2026-12-10'), 10000]], $escalier);
    }

    #[TestDox('RG-200 — Période avec des ventes et dividendes supérieurs à l\'argent engagé : escalier sous zéro')]
    public function testRG200EscalierSousZero(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');

        $escalier = P::frise([P::entree($ligne, [
            F::achat($ligne, '2024-01-02', '1', '-100'),
            F::dividende($ligne, '2024-02-01', '60'),
            F::dividende($ligne, '2024-03-01', '70'),
        ])])->donnees()['escalier'];

        self::assertSame([[P::jour('2024-01-02'), 10000], [P::jour('2024-02-01'), 4000], [P::jour('2024-03-01'), -3000], [P::jour('2026-12-10'), -3000]], $escalier);
    }

    // RG-201 — Valeur du portefeuille

    #[TestDox('RG-201 — Le 03/03/2025, LVMH détient 2 actions à 550,00 € et NVIDIA Corp. 10 actions à 130,00 € : 2 400,00 € (scénario « Deux lignes détenues »)')]
    public function testRG201DeuxLignesDetenues(): void
    {
        $lvmh = F::ligne('LVMH', self::LVMH, '550', '2026-12-09');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '130', '2026-12-09');

        $courbe = P::frise([
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000')], P::cours(['2025-01-02' => '500', '2025-03-03' => '550'])),
            P::entree($nvidia, [F::achat($nvidia, '2025-01-02', '10', '-1380')], P::cours(['2025-01-02' => '138', '2025-03-03' => '130'])),
        ])->donnees()['ligne'];

        self::assertSame(240000, P::valeurAu($courbe, '2025-03-03'));
        self::assertSame(238000, P::valeurAu($courbe, '2025-01-02'));
    }

    #[TestDox('RG-201 — Ligne vendue entièrement pendant la détention d\'une autre : la courbe baisse sans s\'interrompre dès la fin de ce jour (scénario « Ligne vendue pendant la détention d\'une autre »)')]
    public function testRG201LigneVendueEntierementPendantUneAutreDetention(): void
    {
        $donnees = P::frise(self::sanofiEtLvmh())->donnees();

        self::assertSame([], P::coupures($donnees['ligne']));
        self::assertSame(100000, P::valeurAu($donnees['ligne'], '2025-01-01'), 'Sanofi seule : 10 × 100,00 €.');
        self::assertSame(200000, P::valeurAu($donnees['ligne'], '2025-03-02'), 'Sanofi (10 × 100,00 €) et LVMH (2 × 500,00 €).');
        self::assertSame(100000, P::valeurAu($donnees['ligne'], '2025-03-03'), 'Sanofi ne compte plus à la fin du 03/03/2025.');
        self::assertSame(100000, P::valeurAu($donnees['ligne'], '2026-12-09'));
    }

    #[TestDox('RG-201 — Jour non coté (samedi) : aucun point, la valeur reste celle du dernier jour coté avant')]
    public function testRG201JourNonCote(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '500', '2026-12-09');

        $courbe = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], P::cours(['2025-01-02' => '500', '2025-01-03' => '505', '2025-01-06' => '510']))])->donnees()['ligne'];

        self::assertArrayNotHasKey('2025-01-04', P::points($courbe));
        self::assertSame(101000, P::valeurAu($courbe, '2025-01-04'));
        self::assertSame(102000, P::valeurAu($courbe, '2025-01-06'));
    }

    #[TestDox('RG-201 — Action cotée en dollars : cours converti au taux de change de son jour (110,00 USD à 1,1 : 100,00 €)')]
    public function testRG201DeviseEtrangere(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $courbe = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000')], P::cours(['2025-01-02' => '110', '2025-01-03' => '121'], 'USD', ['2025-01-02' => '1.1', '2025-01-03' => '1.1']))], F::serieCw8(['2000-01-03' => '100', '2025-01-03' => '100']))->donnees()['ligne'];

        self::assertSame(100000, P::valeurAu($courbe, '2025-01-02'));
        self::assertSame(110000, P::valeurAu($courbe, '2025-01-03'));
    }

    #[TestDox('RG-201 — Division d\'actions recalée (scénario LVMH de RG-187) : appliquée ligne par ligne, sans pic ni creux')]
    public function testRG201DivisionRecalee(): void
    {
        $lvmh = F::ligne('LVMH', self::LVMH, '350', '2026-12-09');
        $autre = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');

        $courbe = P::frise([
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '10', '-7000'), F::division($lvmh, '2025-03-12', '2')], P::cours(
                ['2025-01-02' => '700', '2025-03-07' => '700', '2025-03-10' => '350', '2025-03-11' => '350', '2025-03-12' => '350', '2025-03-13' => '350'],
                divisions: [new DivisionPubliee('2025-03-10', F::nombre('2'), F::nombre('1'))],
            )),
            P::entree($autre, [F::achat($autre, '2025-01-02', '1', '-100')]),
        ])->donnees()['ligne'];

        foreach (['2025-03-07', '2025-03-10', '2025-03-11', '2025-03-12'] as $jour) {
            self::assertSame(710000, P::valeurAu($courbe, $jour), "LVMH 7 000,00 € et Sanofi 100,00 € le $jour.");
        }
    }

    #[TestDox('RG-201 — Valeur actuelle de Sanofi datée du 05/12/2026, celle de LVMH du 09/12/2026 : Sanofi est comptée pour sa valeur actuelle du 05/12 au 09/12/2026')]
    public function testRG201ValeurActuelleLaPlusAncienne(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI, '150', '2026-12-05');
        $lvmh = F::ligne('LVMH', self::LVMH, '200', '2026-12-09');

        $courbe = P::frise([
            P::entree($sanofi, [F::achat($sanofi, '2025-01-02', '1', '-100')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-200')]),
        ])->donnees()['ligne'];

        self::assertSame(30000, P::valeurAu($courbe, '2026-12-04'), 'Cours de 100,00 € chacun avant les valeurs actuelles : 100 + 200.');
        self::assertSame(35000, P::valeurAu($courbe, '2026-12-07'), 'Sanofi à sa valeur actuelle (150,00 €) et LVMH à 200,00 €.');
        self::assertSame(55000, P::valeurAu($courbe, '2026-12-09'));
        self::assertSame(P::jour('2026-12-09'), P::dernierJour($courbe));
    }

    #[TestDox('RG-201 — Ligne détenue sans valeur actuelle mais avec un historique : comptée à son plus récent cours conservé jusqu\'à la fin de la courbe')]
    public function testRG201SansValeurActuelle(): void
    {
        $sans = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($sans, [F::achat($sans, '2025-01-02', '1', '-100')], P::cours(['2000-01-03' => '100', '2026-12-04' => '120'])),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '1', '-100')]),
        ])->donnees();

        self::assertSame(22000, P::valeurAu($donnees['ligne'], '2026-12-09'));
        self::assertNull($donnees['valeur'], 'Le chiffre clé « Valeur actuelle » vaut « — » : pas de point (RG-207).');
    }

    #[TestDox('RG-201 — Ligne détenue achetée le jour de la valeur actuelle la plus récente : comptée pour sa valeur actuelle')]
    public function testRG201AchatLeJourDeLaValeurActuelle(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2026-12-09', '1', '-100')])])->donnees();

        self::assertSame(10000, P::valeurAu($donnees['ligne'], '2026-12-09'));
        self::assertSame(P::jour('2026-12-09'), $donnees['valeur']['j'] ?? null);
        self::assertSame('09/12/2026', $donnees['operations'][0]['d']);
    }

    // RG-202 — Placement CW8

    #[TestDox('RG-202 — LVMH : achat de -1 000,00 € le 02/01/2025 (CW8 à 500,00 €), NVIDIA Corp. : achat de -1 100,00 € le 02/06/2025 (CW8 à 550,00 €) : 1 000,00 €, puis 2 200,00 €, soit 4 parts (scénario « Achats de deux lignes »)')]
    public function testRG202AchatsDeDeuxLignes(): void
    {
        $lvmh = F::ligne('LVMH', self::LVMH, '500', '2026-12-09');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '110', '2026-12-09');

        $cw8 = P::frise([
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000')]),
            P::entree($nvidia, [F::achat($nvidia, '2025-06-02', '10', '-1100')]),
        ], F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '550']))->donnees()['cw8'];

        self::assertSame(100000, P::valeurAu($cw8, '2025-01-02'));
        self::assertSame(220000, P::valeurAu($cw8, '2025-06-02'));
        self::assertSame(220000, P::valeurAu($cw8, '2026-12-09'));
    }

    #[TestDox('RG-202 — Flux un samedi : il achète au cours du CW8 du vendredi ; la marche est au samedi')]
    public function testRG202FluxUnSamedi(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '500', '2026-12-09');

        $cw8 = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-04', '2', '-1000')])], F::serieCw8(['2025-01-03' => '500', '2025-01-06' => '510']))->donnees()['cw8'];

        self::assertSame(100000, P::valeurAu($cw8, '2025-01-04'));
        self::assertArrayHasKey('2025-01-04', P::points($cw8));
        self::assertSame(102000, P::valeurAu($cw8, '2025-01-06'));
    }

    #[TestDox('RG-202 — Portefeuille à plusieurs périodes : le bout de la courbe diffère de la valeur du placement du chiffre clé, calculé sur tous les flux')]
    public function testRG202PlusieursPeriodes(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');
        $operationsA = [F::achat($a, '2024-01-02', '10', '-1000'), F::vente($a, '2024-03-01', '10', '1500')];
        $operationsB = [F::achat($b, '2025-01-02', '10', '-1000')];
        $serie = F::serieCw8(['2024-01-02' => '100', '2024-03-01' => '110', '2025-01-02' => '200', '2026-12-09' => '220']);

        $cw8 = P::frise([P::entree($a, $operationsA), P::entree($b, $operationsB)], $serie)->donnees()['cw8'];
        $placement = PlacementCw8::depuis([new Flux(new \DateTimeImmutable('2024-01-02'), F::nombre('-1000')), new Flux(new \DateTimeImmutable('2024-03-01'), F::nombre('1500')), new Flux(new \DateTimeImmutable('2025-01-02'), F::nombre('-1000'))], $serie);

        self::assertSame(110000, P::valeurAu($cw8, '2026-12-09'), 'La seconde période seule : 5 parts à 220,00 €.');
        self::assertSame('300.00', $placement->parts->mul(F::nombre('220'))->round(2)->value, 'Le placement du chiffre clé porte sur tous les flux : 300,00 € au lieu de 1 100,00 €.');
    }

    #[TestDox('RG-202 — Une seule période, aucune ligne écartée, mais un dividende retenu d\'une ligne aux achats tous exclus perçu avant la première période : le bout de la courbe diffère du chiffre clé')]
    public function testRG202DividendeHorsPeriode(): void
    {
        $sansAchat = F::ligne('Sans achat', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '200', '2026-12-09');
        $serie = F::serieCw8(['2000-01-03' => '100', '2026-12-09' => '200']);

        $cw8 = P::frise([
            P::entree($sansAchat, [F::exclue(F::achat($sansAchat, '2023-01-02', '1', '-100')), F::dividende($sansAchat, '2024-01-02', '100')]),
            P::entree($b, [F::achat($b, '2025-01-02', '10', '-1000')]),
        ], $serie)->donnees()['cw8'];

        self::assertSame(200000, P::valeurAu($cw8, '2026-12-09'), '10 parts à 200,00 €, sans le dividende du 02/01/2024.');
        $tous = PlacementCw8::depuis([new Flux(new \DateTimeImmutable('2024-01-02'), F::nombre('100')), new Flux(new \DateTimeImmutable('2025-01-02'), F::nombre('-1000'))], $serie);
        self::assertSame('9', rtrim(rtrim($tous->parts->value, '0'), '.'), 'Le chiffre clé, lui, compte le dividende : 9 parts.');
    }

    #[TestDox('RG-202 — Ligne écartée détenue dont la valeur actuelle est la plus récente de toutes : elle ne prolonge pas les courbes ; la période en cours finit à la valeur actuelle la plus récente des lignes prises en compte')]
    public function testRG202LigneEcarteeDetenuePlusRecente(): void
    {
        $ecartee = F::ligne('Écartée', 'FR0000000001', '100', '2026-12-09');
        $prise = F::ligne('Prise', 'FR0000000002', '100', '2026-12-05');

        $donnees = P::frise([
            P::entree($ecartee, [F::achat($ecartee, '2025-01-02', '1', '-100')], P::sansCours()),
            P::entree($prise, [F::achat($prise, '2025-01-02', '1', '-100')]),
        ])->donnees();

        self::assertSame(P::jour('2026-12-05'), P::dernierJour($donnees['ligne']));
        self::assertSame(P::jour('2026-12-05'), P::dernierJour($donnees['cw8']));
    }

    #[TestDox('RG-202 — Aucune ligne prise en compte détenue, une ligne écartée détenue : pas de période en cours ; les courbes finissent avec la dernière période close')]
    public function testRG202SeuleUneLigneEcarteeEstDetenue(): void
    {
        $soldee = F::ligne('Soldée', 'FR0000000001');
        $ecartee = F::ligne('Écartée', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($soldee, [F::achat($soldee, '2024-01-02', '1', '-100'), F::vente($soldee, '2024-03-01', '1', '110')]),
            P::entree($ecartee, [F::achat($ecartee, '2025-01-02', '1', '-100')], P::sansCours()),
        ])->donnees();

        self::assertSame([[P::jour('2024-01-02'), P::jour('2024-03-01')]], $donnees['bandes']);
        self::assertSame(P::jour('2024-03-01'), P::dernierJour($donnees['cw8']));
        self::assertSame(P::jour('2024-03-01'), P::dernierJour($donnees['ligne']));
        self::assertNull($donnees['valeur']);
    }

    #[TestDox('RG-202 — Lignes détenues sans aucune valeur actuelle : courbes jusqu\'au plus récent cours du CW8 conservé, ou jusqu\'au dernier flux retenu s\'il est plus récent')]
    #[DataProvider('finsSansValeurActuelle')]
    public function testRG202SansValeurActuelle(string $dernierFlux, string $finAttendue): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-02', '1', '-100'), F::achat($ligne, $dernierFlux, '1', '-100')])], F::serieCw8(['2025-01-02' => '100', '2026-11-30' => '120']))->donnees();

        self::assertSame(P::jour($finAttendue), P::dernierJour($donnees['cw8']));
        self::assertSame(P::jour($finAttendue), P::dernierJour($donnees['ligne']));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function finsSansValeurActuelle(): iterable
    {
        yield 'dernier cours du CW8 plus récent' => ['2026-01-05', '2026-11-30'];
        yield 'dernier flux plus récent' => ['2026-12-03', '2026-12-03'];
    }

    #[TestDox('RG-202 — Parts négatives (ventes très rentables) : valeur du placement tracée sous zéro')]
    public function testRG202ValeurNegative(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');

        $cw8 = P::frise([P::entree($ligne, [F::achat($ligne, '2024-01-02', '10', '-1000'), F::vente($ligne, '2024-06-03', '5', '3000')])])->donnees()['cw8'];

        self::assertSame(-200000, P::valeurAu($cw8, '2024-06-03'), '10 parts achetées, 30 vendues : -20 parts à 100,00 €.');
    }

    // RG-203 — Fin d'une période du portefeuille

    #[TestDox('RG-203 — LVMH : achat de 10 actions pour -1 000,00 € le 02/01/2025, vente totale de 1 500,00 € le 02/01/2026 : le 02/01/2026, valeur 1 510,00 €, argent net engagé 1 000,00 €, placement CW8 1 100,00 € (scénario « Dernière ligne vendue avec plus-value »)')]
    public function testRG203DerniereLigneVendueAvecPlusValue(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $donnees = P::frise(
            [P::entree($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2026-01-02', '10', '1500')], P::cours(['2025-01-02' => '100', '2026-01-02' => '151']))],
            F::serieCw8(['2025-01-02' => '100', '2026-01-02' => '110']),
        )->donnees();

        self::assertSame(151000, P::valeurAu($donnees['ligne'], '2026-01-02'));
        self::assertSame(100000, $donnees['escalier'][\count($donnees['escalier']) - 1][1]);
        self::assertSame(110000, P::valeurAu($donnees['cw8'], '2026-01-02'));
        self::assertSame(P::jour('2026-01-02'), P::dernierJour($donnees['ligne']));
    }

    #[TestDox('RG-203 — Dernière ligne vendue entièrement un samedi : cours de l\'action et du CW8 du vendredi')]
    public function testRG203VenteUnSamedi(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $donnees = P::frise(
            [P::entree($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::vente($ligne, '2025-01-04', '10', '1500')], P::cours(['2025-01-02' => '100', '2025-01-03' => '150']))],
            F::serieCw8(['2025-01-02' => '100', '2025-01-03' => '110']),
        )->donnees();

        self::assertSame(150000, P::valeurAu($donnees['ligne'], '2025-01-04'));
        self::assertSame(110000, P::valeurAu($donnees['cw8'], '2025-01-04'));
        self::assertSame(100000, $donnees['escalier'][\count($donnees['escalier']) - 1][1]);
    }

    #[TestDox('RG-203 — Les deux dernières lignes vendues entièrement le même jour : les deux ventes sont écartées des valeurs de fin')]
    public function testRG203DeuxDernieresLignesLeMemeJour(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2025-01-02', '10', '-1000'), F::vente($a, '2025-03-03', '10', '1100')], P::cours(['2025-01-02' => '100', '2025-03-03' => '110'])),
            P::entree($b, [F::achat($b, '2025-01-02', '5', '-500'), F::vente($b, '2025-03-03', '5', '600')], P::cours(['2025-01-02' => '100', '2025-03-03' => '120'])),
        ])->donnees();

        self::assertSame(170000, P::valeurAu($donnees['ligne'], '2025-03-03'), '10 × 110,00 € + 5 × 120,00 €.');
        self::assertSame(150000, $donnees['escalier'][\count($donnees['escalier']) - 1][1]);
        self::assertSame(150000, P::valeurAu($donnees['cw8'], '2025-03-03'));
    }

    #[TestDox('RG-203 — Vente totale d\'une ligne le jour où une autre est achetée : la période continue, la vente compte normalement')]
    public function testRG203VenteTotaleEtAchatDUneAutreLeMemeJour(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2025-01-02', '10', '-1000'), F::vente($a, '2025-03-03', '10', '1100')]),
            P::entree($b, [F::achat($b, '2025-03-03', '5', '-500')]),
        ])->donnees();

        self::assertSame([[P::jour('2025-01-02'), P::jour('2026-12-10')]], $donnees['bandes']);
        self::assertSame(40000, P::valeurAu(P::courbeDeLEscalier($donnees['escalier']), '2025-03-03'), 'Argent net engagé : 1 000,00 € - 1 100,00 € + 500,00 €.');
        self::assertSame(50000, P::valeurAu($donnees['ligne'], '2025-03-03'), 'A ne compte plus à la fin du jour, B vaut 5 × 100,00 €.');
    }

    #[TestDox('RG-203 — Dividende perçu le jour de la dernière vente totale : compté dans l\'argent net engagé et le placement CW8 de fin de période')]
    public function testRG203DividendeLeJourDeLaVente(): void
    {
        $ligne = F::ligne('A', 'FR0000000001');

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-02', '10', '-1000'), F::dividende($ligne, '2025-03-03', '50'), F::vente($ligne, '2025-03-03', '10', '1100')])])->donnees();

        self::assertSame(95000, $donnees['escalier'][\count($donnees['escalier']) - 1][1]);
        self::assertSame(95000, P::valeurAu($donnees['cw8'], '2025-03-03'), '9,5 parts à 100,00 €.');
    }

    #[TestDox('RG-203 — Achat et vente totale de la seule ligne le même jour : période d\'un jour, chaque courbe réduite à un point de sa couleur')]
    public function testRG203PeriodeDUnJour(): void
    {
        $ligne = F::ligne('A', 'FR0000000001');

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2025-06-02', '1', '-100'), F::vente($ligne, '2025-06-02', '1', '110')])])->donnees();

        self::assertSame([[P::jour('2025-06-02'), 10000]], $donnees['escalier']);
        self::assertSame(['j' => [P::jour('2025-06-02')], 'c' => [10000]], $donnees['cw8']);
        self::assertSame(['j' => [P::jour('2025-06-02')], 'c' => [10000]], $donnees['ligne']);
    }

    // RG-207 — Valeur actuelle

    #[TestDox('RG-207 — Valeur actuelle la plus récente du 09/12/2026 : un point à cette date, au montant du chiffre clé, avec la valeur du placement CW8 ce jour-là (scénario « Comparaison au bout de la frise »)')]
    public function testRG207PointDeLaValeurActuelle(): void
    {
        $entrees = self::sanofiEtLvmh();

        $donnees = P::frise($entrees)->donnees();

        $valeur = $donnees['valeur'];
        self::assertNotNull($valeur);
        self::assertSame(P::jour('2026-12-09'), $valeur['j']);
        self::assertSame(100000, $valeur['c'], 'Le chiffre clé « Valeur actuelle » : LVMH, 2 × 500,00 €.');
        self::assertSame(P::valeurAu($donnees['cw8'], '2026-12-09'), $valeur['cw8']);
    }

    #[TestDox('RG-207 — Aucune ligne détenue : pas de point ; ligne écartée : pas de point ; courbe CW8 non tracée : point sans valeur de placement')]
    public function testRG207CasSansPoint(): void
    {
        $soldee = F::ligne('Soldée', 'FR0000000001');
        $detenue = F::ligne('Détenue', 'FR0000000002', '100', '2026-12-09');
        $ecartee = F::ligne('Écartée', 'FR0000000003');

        $aucune = P::frise([P::entree($soldee, [F::achat($soldee, '2025-01-02', '1', '-100'), F::vente($soldee, '2025-03-03', '1', '110')])])->donnees();
        $avecEcartee = P::frise([P::entree($detenue, [F::achat($detenue, '2025-01-02', '1', '-100')]), P::entree($ecartee, [F::achat($ecartee, '2025-01-02', '1', '-100')], P::sansCours())])->donnees();
        $sansCw8 = P::frise([P::entree($detenue, [F::achat($detenue, '2025-01-02', '1', '-100')])], F::serieCw8([]))->donnees();

        self::assertNull($aucune['valeur']);
        self::assertNull($avecEcartee['valeur']);
        $valeur = $sansCw8['valeur'];
        self::assertNotNull($valeur);
        self::assertSame(10000, $valeur['c']);
        self::assertNull($valeur['cw8']);
    }

    // RG-208 — Infobulle des courbes (données lues par l'infobulle)

    #[TestDox('RG-208 — Le jour qui clôt une période, les courbes finissent sur les valeurs de fin ; entre deux périodes, chaque courbe est coupée ; entre la valeur actuelle et aujourd\'hui, seul l\'argent net engagé est couvert')]
    public function testRG208JoursCouverts(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $donnees = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '10', '-1000'), F::vente($a, '2024-03-01', '10', '1500')], P::cours(['2024-01-02' => '100', '2024-03-01' => '150'])),
            P::entree($b, [F::achat($b, '2025-02-03', '5', '-500')]),
        ], F::serieCw8(['2024-01-02' => '100', '2024-03-01' => '110', '2025-02-03' => '100']))->donnees();

        self::assertSame(150000, P::valeurAu($donnees['ligne'], '2024-03-01'));
        self::assertSame(110000, P::valeurAu($donnees['cw8'], '2024-03-01'));
        foreach (['escalier' => P::courbeDeLEscalier($donnees['escalier']), 'ligne' => $donnees['ligne'], 'cw8' => $donnees['cw8']] as $nom => $courbe) {
            self::assertNull(P::valeurAu($courbe, '2024-10-15'), "Courbe « $nom » coupée entre les deux périodes.");
        }
        self::assertSame(P::jour('2026-12-09'), P::dernierJour($donnees['ligne']));
        self::assertSame(P::jour('2026-12-10'), $donnees['escalier'][\count($donnees['escalier']) - 1][0], 'L\'argent net engagé va jusqu\'à aujourd\'hui.');
    }

    #[TestDox('RG-208 — Courbe CW8 non tracée (aucun cours du CW8) : aucune valeur de placement dans les données')]
    public function testRG208CourbeCw8NonTracee(): void
    {
        $ligne = F::ligne('A', 'FR0000000001', '100', '2026-12-09');

        $donnees = P::frise([P::entree($ligne, [F::achat($ligne, '2025-01-02', '1', '-100')])], F::serieCw8([]))->donnees();

        self::assertNull($donnees['cw8']);
        self::assertNotNull($donnees['ligne']);
    }

    /**
     * Sanofi (achat de -1 000,00 € le 02/01/2024, vente totale de 1 500,00 € le 03/03/2025) et LVMH (achat de -1 000,00 € le 02/01/2025, détenue), cours constants.
     *
     * @return list<array{\App\Entity\Ligne, list<\App\Entity\Operation>, \App\Portefeuille\Panneau\Frise\CoursDeLaLigne}>
     */
    private static function sanofiEtLvmh(): array
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '500', '2026-12-09');

        return [
            P::entree($sanofi, [F::achat($sanofi, '2024-01-02', '10', '-1000'), F::vente($sanofi, '2025-03-03', '10', '1500')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000')], P::cours(['2000-01-03' => '500'])),
        ];
    }
}
