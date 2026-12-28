<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste\Frise;

use App\Cours\DivisionPubliee;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\FriseDuPortefeuille as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Lignes écartées, messages, légende et cas dégradés de la frise du portefeuille (RG-204 à RG-206, RG-209, RG-210, RG-212, RG-213) ;
 * nous sommes le 10/12/2026.
 */
final class FrisePortefeuilleEcartsEtMessagesTest extends TestCase
{
    private const string SANOFI = 'FR0000120578';
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';

    // RG-204 — Lignes écartées des courbes

    #[TestDox('RG-204 / RG-205 — Valeur non tracée sur la frise de la ligne (cours inconnu, taux de change inconnu, ratio manquant, division introuvable) : ligne écartée, message « Valeur de … non tracée » (scénario « Ligne sans cours historique »)')]
    #[DataProvider('valeursNonTracees')]
    public function testRG204ValeurNonTracee(string $cas): void
    {
        $ecartee = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH, '100', '2026-12-09');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '130', '2026-12-09');
        $long = P::cours(['2000-01-03' => '100', '2026-12-09' => '100']);
        $entreeEcartee = match ($cas) {
            'cours inconnu' => P::entree($ecartee, [F::achat($ecartee, '2024-01-02', '1', '-100')], P::sansCours()),
            'taux inconnu' => P::entree($ecartee, [F::achat($ecartee, '2024-01-02', '1', '-100')], P::cours(['2000-01-03' => '100'], 'USD')),
            'ratio manquant' => P::entree($ecartee, [F::achat($ecartee, '2024-01-02', '1', '-100'), F::division($ecartee, '2024-06-10', null)], $long),
            'division introuvable' => P::entree($ecartee, [F::achat($ecartee, '2024-01-02', '1', '-100'), F::division($ecartee, '2024-06-10', '10')], $long),
            default => throw new \InvalidArgumentException($cas),
        };

        $frise = P::frise([$entreeEcartee, P::entree($nvidia, [F::achat($nvidia, '2025-01-02', '10', '-1380')], P::cours(['2025-01-02' => '138', '2025-03-03' => '130']))]);

        self::assertSame(['Valeur de LVMH Moët Hennessy Louis Vuitton SE non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.'], $frise->ecartees);
        $donnees = $frise->donnees();
        self::assertSame([[P::jour('2025-01-02'), P::jour('2026-12-10')]], $donnees['bandes'], 'Seules les périodes de NVIDIA Corp. comptent.');
        self::assertSame([[P::jour('2025-01-02'), 138000], [P::jour('2026-12-10'), 138000]], $donnees['escalier'], 'Les flux de LVMH n\'entrent pas dans l\'argent net engagé.');
        self::assertSame(130000, P::valeurAu($donnees['ligne'], '2026-12-09'), 'Ni dans la valeur du portefeuille.');
        self::assertSame(138000, P::valeurAu($donnees['cw8'], '2026-12-09'), 'Ni dans le placement CW8 (CW8 constant à 100,00 €).');
        self::assertContains('02/01/2024', array_column($donnees['operations'], 'd'), 'Les points d\'opérations de la ligne écartée restent affichés.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function valeursNonTracees(): iterable
    {
        yield 'cours inconnu (RG-178)' => ['cours inconnu'];
        yield 'taux de change inconnu (RG-178)' => ['taux inconnu'];
        yield 'ratio manquant (RG-179)' => ['ratio manquant'];
        yield 'division introuvable (RG-188)' => ['division introuvable'];
    }

    #[TestDox('RG-204 / RG-205 — Sanofi a un transfert entrant le 05/01/2009 et le plus ancien cours du CW8 conservé date du 16/06/2009 : écartée, message « Cours du CW8 inconnu au 05/01/2009 pour Sanofi » (scénario « Flux antérieur à l\'historique du CW8 »)')]
    public function testRG204FluxAnterieurALHistoriqueDuCw8(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $frise = P::frise([
            P::entree($sanofi, [F::transfert($sanofi, '2009-01-05', '1', '-100')]),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '1', '-100')]),
        ], F::serieCw8(['2009-06-16' => '100']));

        self::assertSame(['Cours du CW8 inconnu au 05/01/2009 pour Sanofi : la ligne est écartée des courbes.'], $frise->ecartees);
        self::assertSame([[P::jour('2025-01-02'), P::jour('2026-12-10')]], $frise->donnees()['bandes']);
    }

    #[TestDox('RG-204 — Flux retenu antérieur au CW8 même hors des périodes de la ligne (dividende) : ligne écartée, avec la date de son plus ancien flux retenu ; flux exclu antérieur : sans effet')]
    public function testRG204DividendeAnterieurEtFluxExclu(): void
    {
        $dividende = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');
        $exclu = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $frise = P::frise([
            P::entree($dividende, [F::dividende($dividende, '2009-02-01', '5'), F::achat($dividende, '2025-01-02', '1', '-100')]),
            P::entree($exclu, [F::exclue(F::dividende($exclu, '2009-02-01', '5')), F::achat($exclu, '2025-01-02', '1', '-100')]),
        ], F::serieCw8(['2009-06-16' => '100']));

        self::assertSame(['Cours du CW8 inconnu au 01/02/2009 pour Sanofi : la ligne est écartée des courbes.'], $frise->ecartees);
    }

    #[TestDox('RG-204 — Ligne sans flux retenu (opérations toutes exclues) : ni écartée ni signalée, ses opérations n\'ont pas de point')]
    public function testRG204LigneSansFluxRetenu(): void
    {
        $exclue = F::ligne('Sanofi', self::SANOFI);
        $lvmh = F::ligne('LVMH', self::LVMH, '100', '2026-12-09');

        $frise = P::frise([
            P::entree($exclue, [F::exclue(F::achat($exclue, '2023-01-02', '1', '-100')), F::exclue(F::dividende($exclue, '2023-02-02', '5'))]),
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '1', '-100')]),
        ]);

        self::assertSame([], $frise->ecartees);
        self::assertSame(['02/01/2025'], array_column($frise->donnees()['operations'], 'd'));
    }

    #[TestDox('RG-204 — Toutes les lignes écartées : axe, points et messages de RG-205 seuls ; ni courbe, ni bande, ni message de RG-210')]
    public function testRG204ToutesLesLignesEcartees(): void
    {
        $a = F::ligne('A', 'FR0000000001', '100', '2026-12-09');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $frise = P::frise([
            P::entree($a, [F::achat($a, '2024-01-02', '1', '-100')], P::sansCours()),
            P::entree($b, [F::achat($b, '2025-01-02', '1', '-100'), F::vente($b, '2025-02-03', '1', '110')], P::sansCours()),
        ]);

        $donnees = $frise->donnees();
        self::assertCount(2, $frise->ecartees);
        self::assertFalse($frise->sansPeriode);
        self::assertNull($frise->jourSansCours);
        self::assertSame([], $donnees['bandes']);
        self::assertSame([], $donnees['escalier']);
        self::assertNull($donnees['ligne']);
        self::assertNull($donnees['cw8']);
        self::assertNull($donnees['valeur']);
        self::assertCount(3, $donnees['operations']);
        self::assertSame(P::jour('2024-01-02'), $donnees['debut']);
        self::assertSame(['achat' => 'Achat ou transfert entrant', 'vente' => 'Vente'], $frise->legende);
    }

    // RG-205 — Messages des lignes écartées

    #[TestDox('RG-205 — Plusieurs lignes écartées : un message par ligne, par nom d\'instrument dans l\'ordre alphabétique, puis par code ISIN ; deux raisons : seul le message « Valeur de … non tracée »')]
    public function testRG205OrdreEtDeuxRaisons(): void
    {
        $zeta = F::ligne('Zeta', 'FR0000000001');
        $alphaCw8 = F::ligne('Alpha', 'FR0000000002');
        $alphaValeur = F::ligne('Alpha', 'FR0000000009');
        $deuxRaisons = F::ligne('Beta', 'FR0000000003');

        $frise = P::frise([
            P::entree($zeta, [F::achat($zeta, '2025-01-02', '1', '-100')], P::sansCours()),
            P::entree($alphaValeur, [F::achat($alphaValeur, '2025-01-02', '1', '-100')], P::sansCours()),
            P::entree($alphaCw8, [F::achat($alphaCw8, '2009-01-05', '1', '-100')]),
            P::entree($deuxRaisons, [F::achat($deuxRaisons, '2009-01-05', '1', '-100')], P::sansCours()),
            P::entree(F::ligne('Prise', 'FR0000000004', '100', '2026-12-09'), []),
        ], F::serieCw8(['2010-01-04' => '100']));

        self::assertSame([
            'Cours du CW8 inconnu au 05/01/2009 pour Alpha : la ligne est écartée des courbes.',
            'Valeur de Alpha non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.',
            'Valeur de Beta non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.',
            'Valeur de Zeta non tracée : la ligne est écartée des courbes. Ouvrez sa frise pour en voir la raison.',
        ], $frise->ecartees);
    }

    // RG-206 — Placement CW8 du portefeuille non tracé

    #[TestDox('RG-206 — Aucun cours du CW8 conservé, plus ancien flux d\'une période au 05/01/2021 : courbe du placement absente, message, aucune ligne écartée pour cette raison, pas de « CW8 à flux identiques » dans la légende (scénario « Cours jamais actualisés »)')]
    public function testRG206AucunCoursDuCw8(): void
    {
        $sanofi = F::ligne('Sanofi', self::SANOFI, '100', '2026-12-09');

        $frise = P::frise([P::entree($sanofi, [F::achat($sanofi, '2021-01-05', '1', '-100')])], F::serieCw8([]));

        self::assertSame('Cours du CW8 inconnu au 05/01/2021 : le placement CW8 n\'est pas tracé.', $frise->texteCw8NonTrace());
        self::assertNull($frise->donnees()['cw8']);
        self::assertNotNull($frise->donnees()['ligne']);
        self::assertNotSame([], $frise->donnees()['escalier']);
        self::assertSame([], $frise->ecartees);
        self::assertArrayNotHasKey('cw8', $frise->legende);
        self::assertSame('Valeur du portefeuille', $frise->legende['ligne']);
    }

    #[TestDox('RG-206 — La date du message est celle du plus ancien flux retenu daté d\'une période du portefeuille (un dividende antérieur à la première période ne compte pas)')]
    public function testRG206DateDuMessage(): void
    {
        $sansAchat = F::ligne('Sans achat', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002', '100', '2026-12-09');

        $frise = P::frise([
            P::entree($sansAchat, [F::exclue(F::achat($sansAchat, '2019-01-02', '1', '-100')), F::dividende($sansAchat, '2020-01-02', '5')]),
            P::entree($b, [F::achat($b, '2022-01-04', '1', '-100')]),
        ], F::serieCw8([]));

        self::assertSame('Cours du CW8 inconnu au 04/01/2022 : le placement CW8 n\'est pas tracé.', $frise->texteCw8NonTrace());
    }

    #[TestDox('RG-206 / RG-210 — Aucun cours du CW8 et aucune période du portefeuille : seul le message de RG-210')]
    public function testRG206SansPeriode(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $frise = P::frise([P::entree($ligne, [F::exclue(F::achat($ligne, '2024-01-02', '1', '-100')), F::dividende($ligne, '2025-01-02', '5')])], F::serieCw8([]));

        self::assertTrue($frise->sansPeriode);
        self::assertNull($frise->texteCw8NonTrace());
        self::assertSame([], $frise->ecartees);
        self::assertSame([], $frise->divisionsNonSuivies);
    }

    // RG-209 — Sans flux retenu

    #[TestDox('RG-209 — Aucune opération non exclue (ou seules des divisions d\'actions restent non exclues) : frise sans flux retenu, aucun point, aucune légende (scénario « Toutes les opérations exclues »)')]
    public function testRG209SansFluxRetenu(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA);

        $exclues = P::frise([P::entree($a, [F::exclue(F::achat($a, '2024-01-02', '1', '-100')), F::exclue(F::dividende($a, '2024-02-02', '5'))])]);
        $divisions = P::frise([P::entree($nvidia, [F::exclue(F::achat($nvidia, '2024-01-02', '1', '-100')), F::division($nvidia, '2024-06-10', '10')])]);

        foreach ([$exclues, $divisions] as $frise) {
            self::assertTrue($frise->sansFlux);
            self::assertSame([], $frise->donnees()['operations']);
            self::assertSame([], $frise->legende);
        }
    }

    // RG-210 — Sans période de détention

    #[TestDox('RG-210 — Achats et transferts entrants de toutes les lignes exclus, des dividendes retenus : axe et points des dividendes, sans courbe ni bande, message « Aucune période de détention » (scénario « Achats tous exclus »)')]
    public function testRG210AchatsTousExclus(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002');

        $frise = P::frise([
            P::entree($a, [F::exclue(F::achat($a, '2024-01-02', '1', '-100')), F::dividende($a, '2025-01-02', '5')]),
            P::entree($b, [F::exclue(F::transfert($b, '2024-01-02', '1', '-100')), F::dividende($b, '2025-06-02', '7')]),
        ]);

        $donnees = $frise->donnees();
        self::assertFalse($frise->sansFlux);
        self::assertTrue($frise->sansPeriode);
        self::assertSame([], $donnees['bandes']);
        self::assertSame([], $donnees['escalier']);
        self::assertNull($donnees['ligne']);
        self::assertNull($donnees['cw8']);
        self::assertNull($donnees['valeur']);
        self::assertSame(['02/01/2025', '02/06/2025'], array_column($donnees['operations'], 'd'));
        self::assertSame(['dividende' => 'Dividende ou autre somme'], $frise->legende);
        self::assertSame(P::jour('2025-01-02'), $donnees['debut']);
        self::assertSame(P::jour('2025-06-02'), $donnees['fin']);
    }

    // RG-212 — Légende

    #[TestDox('RG-212 — Lignes toutes soldées, sans division, aucune écartée : « Période de détention », « Argent net engagé », « Valeur du portefeuille », « CW8 à flux identiques », « Achat ou transfert entrant », « Vente » et « Dividende », sans « Valeur actuelle » ni « Division d\'actions » (scénario « Lignes toutes soldées, sans division »)')]
    public function testRG212LignesToutesSoldees(): void
    {
        $ligne = F::ligne('Sanofi', self::SANOFI);

        $frise = P::frise([P::entree($ligne, [F::achat($ligne, '2024-01-02', '1', '-100'), F::dividende($ligne, '2024-02-02', '5'), F::vente($ligne, '2024-03-01', '1', '110')])]);

        self::assertSame([
            'periode' => 'Période de détention',
            'argent' => 'Argent net engagé',
            'ligne' => 'Valeur du portefeuille',
            'cw8' => 'CW8 à flux identiques',
            'achat' => 'Achat ou transfert entrant',
            'vente' => 'Vente',
            'dividende' => 'Dividende ou autre somme',
        ], $frise->legende);
    }

    #[TestDox('RG-212 — Tous les signes, dans l\'ordre : valeur actuelle présente, division d\'actions présente')]
    public function testRG212TousLesSignes(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', self::NVIDIA, '100', '2026-12-09');
        $cours = P::cours(['2000-01-03' => '100', '2026-12-09' => '100'], divisions: [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $frise = P::frise([P::entree($ligne, [F::achat($ligne, '2024-01-02', '1', '-100'), F::division($ligne, '2024-06-10', '10'), F::dividende($ligne, '2024-07-10', '5'), F::vente($ligne, '2024-08-10', '2', '300'), F::achat($ligne, '2024-09-10', '1', '-100')], $cours)]);

        self::assertSame(['periode', 'argent', 'ligne', 'cw8', 'valeur', 'achat', 'vente', 'dividende', 'division'], array_keys($frise->legende));
        self::assertSame('Valeur actuelle', $frise->legende['valeur']);
        self::assertSame('Division ou autre événement de titres', $frise->legende['division']);
    }

    // RG-213 — Division des cours en ligne absente des opérations

    #[TestDox('RG-213 — La source des cours publie une division de ratio 10 de NVIDIA Corp. le 10/06/2024, pendant sa détention, et la ligne n\'a aucune division : la ligne reste prise en compte, message par instrument (scénario « Division manquante dans l\'export »)')]
    public function testRG213DivisionManquante(): void
    {
        $nvidia = F::ligne('NVIDIA Corp.', self::NVIDIA, '100', '2026-12-09');
        $cours = P::cours(['2000-01-03' => '100', '2026-12-09' => '100'], divisions: [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        $frise = P::frise([P::entree($nvidia, [F::achat($nvidia, '2024-01-02', '5', '-900')], $cours)]);

        self::assertSame(['Division d\'actions du 10/06/2024 de NVIDIA Corp. présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.'], $frise->divisionsNonSuivies);
        self::assertSame([], $frise->ecartees);
        self::assertNotNull($frise->donnees()['ligne']);
    }

    #[TestDox('RG-213 — Plusieurs lignes concernées : un message par ligne, par nom d\'instrument ; plusieurs divisions sur une ligne : un message, à la date de la plus ancienne ; division hors des périodes : aucun message ; ligne écartée : aucun message')]
    public function testRG213PlusieursLignes(): void
    {
        $zeta = F::ligne('Zeta', 'FR0000000001', '100', '2026-12-09');
        $alpha = F::ligne('Alpha', 'FR0000000002', '100', '2026-12-09');
        $hors = F::ligne('Hors période', 'FR0000000003', '100', '2026-12-09');
        $ecartee = F::ligne('Écartée', 'FR0000000004', '100', '2026-12-09');
        $cours = static fn (string ...$jours): CoursDeLaLigne => P::cours(
            ['2000-01-03' => '100', '2026-12-09' => '100'],
            divisions: array_values(array_map(static fn (string $jour): DivisionPubliee => new DivisionPubliee($jour, F::nombre('2'), F::nombre('1')), $jours)),
        );

        $frise = P::frise([
            P::entree($zeta, [F::achat($zeta, '2024-01-02', '1', '-100')], $cours('2024-06-10')),
            P::entree($alpha, [F::achat($alpha, '2024-01-02', '1', '-100')], $cours('2025-03-03', '2024-09-02')),
            P::entree($hors, [F::achat($hors, '2024-01-02', '1', '-100'), F::vente($hors, '2024-02-02', '1', '110')], $cours('2024-06-10')),
            P::entree($ecartee, [F::achat($ecartee, '2009-01-05', '1', '-100')], $cours('2024-06-10')),
        ], F::serieCw8(['2010-01-04' => '100']));

        self::assertSame([
            'Division d\'actions du 02/09/2024 de Alpha présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.',
            'Division d\'actions du 10/06/2024 de Zeta présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.',
        ], $frise->divisionsNonSuivies);
        self::assertCount(1, $frise->ecartees);
    }
}
