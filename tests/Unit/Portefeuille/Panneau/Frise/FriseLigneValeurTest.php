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
use App\Portefeuille\Performance\SerieJournaliere;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Valeur de la ligne sur la frise (RG-173, RG-176 à RG-179, RG-184, RG-187 à RG-189) ; nous sommes le 09/12/2026.
 */
final class FriseLigneValeurTest extends TestCase
{
    private const string AUJOURDHUI = '2026-12-09';
    private const string LVMH = 'FR0000121014';

    // RG-177 — Valeur de la ligne

    #[TestDox('RG-177 — Achat de 2 actions le 02/01/2025 (500,00 €) puis 550,00 € le 03/03/2025 : 1 000,00 € puis 1 100,00 € (scénario « Achat puis hausse du cours »)')]
    public function testRG177AchatPuisHausse(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], ['2025-01-02' => '500', '2025-03-03' => '550']);

        self::assertSame(['2025-01-02' => 100000, '2025-03-03' => 110000], self::valeurs($frise));
        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame('Valeur de la ligne', $frise->legende['ligne']);
    }

    #[TestDox('RG-177 — Jour non coté (samedi) sans opération : aucun point, la valeur reste celle du dernier jour coté avant')]
    public function testRG177JourNonCote(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], ['2025-01-02' => '500', '2025-01-03' => '505', '2025-01-06' => '510']));

        self::assertSame(['2025-01-02' => 100000, '2025-01-03' => 101000, '2025-01-06' => 102000], $valeurs);
        self::assertArrayNotHasKey('2025-01-04', $valeurs);
    }

    #[TestDox('RG-177 — Achat un samedi : la valeur change au samedi, au cours du vendredi')]
    public function testRG177AchatUnSamedi(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::achat($ligne, '2025-01-04', '1', '-505')], ['2025-01-02' => '500', '2025-01-03' => '505', '2025-01-06' => '510']));

        self::assertSame(101000, $valeurs['2025-01-03']);
        self::assertSame(151500, $valeurs['2025-01-04']);
        self::assertSame(153000, $valeurs['2025-01-06']);
    }

    #[TestDox('RG-177 — Achat et vente le même jour : quantité à la fin du jour, après les deux')]
    public function testRG177AchatEtVenteLeMemeJour(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-5000'), F::vente($ligne, '2025-01-02', '4', '2000')], ['2025-01-02' => '500']));

        self::assertSame(300000, $valeurs['2025-01-02']);
    }

    #[TestDox('RG-177 / RG-192 — Vente totale : la courbe finit le jour de la vente sur la valeur des actions détenues avant la vente, et n\'est pas tracée ensuite')]
    public function testRG177VenteTotale(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-03-03', '2', '1100')], ['2025-01-02' => '500', '2025-02-03' => '520', '2025-03-03' => '550', '2025-04-01' => '560']));

        self::assertSame(['2025-01-02' => 100000, '2025-02-03' => 104000, '2025-03-03' => 110000], $valeurs);
    }

    #[TestDox('RG-177 / RG-191 — Vente totale puis rachat : fin à la valeur avant la vente, coupure jusqu\'au rachat, reprise au rachat (scénario « Vente totale puis rachat »)')]
    public function testRG177VenteTotalePuisRachat(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [
            F::achat($ligne, '2021-01-05', '5', '-2500'),
            F::vente($ligne, '2024-03-01', '5', '3000'),
            F::achat($ligne, '2026-06-01', '2', '-1400'),
        ], ['2021-01-05' => '500', '2024-02-01' => '600', '2024-03-01' => '610', '2024-09-02' => '650', '2026-06-01' => '700', '2026-07-01' => '710']);

        $valeurs = self::valeurs($frise);

        self::assertSame(250000, $valeurs['2021-01-05']);
        self::assertSame(305000, $valeurs['2024-03-01']);
        self::assertNull($valeurs['2024-03-02'], 'Coupure au lendemain de la vente totale.');
        self::assertArrayNotHasKey('2024-09-02', $valeurs);
        self::assertSame(140000, $valeurs['2026-06-01']);
        self::assertSame(142000, $valeurs['2026-07-01']);
    }

    #[TestDox('RG-177 — Vente partielle : la valeur baisse de la quantité vendue ce jour-là')]
    public function testRG177VentePartielle(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-5000'), F::vente($ligne, '2025-02-03', '4', '2100')], ['2025-01-02' => '500', '2025-02-03' => '525']));

        self::assertSame(['2025-01-02' => 500000, '2025-02-03' => 315000], $valeurs);
    }

    #[TestDox('RG-177 — Transfert entrant : compte comme un achat dans la quantité')]
    public function testRG177TransfertEntrant(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        self::assertSame(['2025-01-02' => 300000], self::valeurs(self::frise($ligne, [F::transfert($ligne, '2025-01-02', '6', '-3000')], ['2025-01-02' => '500'])));
    }

    #[TestDox('RG-177 — Dividende : ne modifie pas la courbe (cours non corrigé des dividendes)')]
    public function testRG177Dividende(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::dividende($ligne, '2025-02-03', '12')], ['2025-01-02' => '500', '2025-03-03' => '550']));

        self::assertSame(['2025-01-02' => 100000, '2025-03-03' => 110000], $valeurs);
    }

    #[TestDox('RG-177 — Division de ratio 10 le 10/06/2024 : quantité × 10 ce jour-là, cours tel que coté divisé par 10, pas de saut')]
    public function testRG177DivisionSansSaut(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $valeurs = self::valeurs(self::frise(
            $ligne,
            [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', '10')],
            ['2024-01-02' => '600', '2024-06-07' => '1208', '2024-06-10' => '121'],
            [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))],
        ));

        self::assertSame(604000, $valeurs['2024-06-07']);
        self::assertSame(605000, $valeurs['2024-06-10']);
    }

    #[TestDox('RG-177 / RG-09 — Achat daté du jour d\'une division : quantité non multipliée')]
    public function testRG177AchatLeJourDUneDivision(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $valeurs = self::valeurs(self::frise(
            $ligne,
            [F::achat($ligne, '2024-01-02', '5', '-3000'), F::achat($ligne, '2024-06-10', '2', '-240'), F::division($ligne, '2024-06-10', '10')],
            ['2024-01-02' => '600', '2024-06-10' => '121'],
            [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))],
        ));

        self::assertSame(52 * 12100, $valeurs['2024-06-10']);
    }

    #[TestDox('RG-177 / RG-95 — Opération exclue : ignorée dans la quantité, un achat exclu décale le début de la courbe')]
    public function testRG177OperationExclue(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::exclue(F::achat($ligne, '2025-01-02', '2', '-1000')), F::achat($ligne, '2025-02-03', '1', '-520')], ['2025-01-02' => '500', '2025-02-03' => '520', '2025-03-03' => '550']));

        self::assertSame(['2025-02-03' => 52000, '2025-03-03' => 55000], $valeurs);
    }

    #[TestDox('RG-177 — Ligne détenue valorisée : la courbe s\'arrête à la date de la valeur actuelle et y vaut exactement la valeur actuelle, même en pleine séance')]
    public function testRG177LigneDetenueValorisee(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '560.123', '2026-12-08');

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], ['2025-01-02' => '500', '2026-12-07' => '555', '2026-12-08' => '558', '2026-12-09' => '559']);
        $valeurs = self::valeurs($frise);

        self::assertSame('2026-12-08', array_key_last($valeurs));
        self::assertSame(112025, $valeurs['2026-12-08']);
        self::assertArrayNotHasKey('2026-12-09', $valeurs);
        self::assertSame(self::jour(self::AUJOURDHUI), $frise->donnees()['fin']);
    }

    #[TestDox('RG-177 — Valeur actuelle datée du jour du dernier achat : la courbe y vaut exactement la valeur actuelle')]
    public function testRG177ValeurActuelleLeJourDuDernierAchat(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '600', '2025-01-02');

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], ['2025-01-02' => '500']));

        self::assertSame(['2025-01-02' => 120000], $valeurs);
    }

    #[TestDox('RG-177 — Ligne détenue sans valeur actuelle mais avec historique : courbe jusqu\'au plus récent cours, ou au dernier flux retenu s\'il est plus récent')]
    public function testRG177DetenueSansValeurActuelle(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000')], ['2025-01-02' => '500', '2025-03-03' => '550']));
        $plusTard = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::achat($ligne, '2025-04-01', '1', '-560')], ['2025-01-02' => '500', '2025-03-03' => '550']));

        self::assertSame('2025-03-03', array_key_last($valeurs));
        self::assertSame('2025-04-01', array_key_last($plusTard));
        self::assertSame(165000, $plusTard['2025-04-01']);
    }

    #[TestDox('RG-177 / RG-191 — Ligne soldée : courbe jusqu\'à la vente totale, rien ensuite même jusqu\'à un dividende perçu après (l\'axe va jusqu\'au dividende)')]
    public function testRG177LigneSoldee(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-03-03', '2', '1100'), F::dividende($ligne, '2025-06-02', '10')], ['2025-01-02' => '500', '2025-03-03' => '550', '2025-04-01' => '560']);

        self::assertSame(['2025-01-02' => 100000, '2025-03-03' => 110000], self::valeurs($frise));
        self::assertSame(self::jour('2025-06-02'), $frise->donnees()['fin']);
    }

    #[TestDox('RG-177 / RG-192 — Quantité devenue négative (ventes supérieures aux achats retenus) : la période finit sur la quantité détenue avant les ventes du jour, positive')]
    public function testRG177QuantiteNegative(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-02-03', '5', '2600')], ['2025-01-02' => '500', '2025-02-03' => '520', '2025-03-03' => '540']));

        self::assertSame(['2025-01-02' => 100000, '2025-02-03' => 104000], $valeurs);
    }

    #[TestDox('RG-177 — Axe étendu à 30 jours vers le passé (RG-166) : pas de courbe avant le premier jour de détention')]
    public function testRG177AxeEtenduSansCourbeAvantLaDetention(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '500', '2026-12-09');

        $frise = self::frise($ligne, [F::achat($ligne, '2026-12-09', '2', '-1000')], ['2026-12-01' => '490', '2026-12-09' => '500']);
        $donnees = $frise->donnees();

        self::assertLessThan(self::jour('2026-12-09'), $donnees['debut']);
        self::assertSame(['2026-12-09' => 100000], self::valeurs($frise));
    }

    #[TestDox('RG-177 — Action cotée à Londres : cours en livres (déjà ramené des pence) converti en euros au taux de son jour (RG-184)')]
    public function testRG177LondresEnLivres(): void
    {
        $ligne = F::ligne('Shell plc', 'GB00BP6MXD84');

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '10', '-300')], ['2025-01-02' => '25.5'], [], 'GBP', ['2025-01-02' => '0.85']));

        self::assertSame(30000, $valeurs['2025-01-02']);
    }

    #[TestDox('RG-177 — Ligne de 4 500 jours : courbe complète, un point par jour coté, sans sous-échantillonnage')]
    public function testRG177QuatreMilleCinqCentsJours(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);
        $cours = [];
        $jour = new \DateTimeImmutable('2014-01-01');
        for ($i = 0; $i < 4500; ++$i) {
            $cours[$jour->modify(\sprintf('+%d days', $i))->format('Y-m-d')] = '100';
        }

        $frise = self::frise($ligne, [F::achat($ligne, '2014-01-01', '1', '-100')], $cours);

        self::assertCount(4500, $frise->donnees()['ligne']['j'] ?? []);
        self::assertSame($frise->donnees(), json_decode(json_encode($frise->donnees(), \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR));
    }

    // RG-184 — Conversion en euros

    #[TestDox('RG-184 — Cours en dollars du 02/01/2025 (138,00 USD) au taux du jour de 1,0350 : 133,33 € l\'action ; taux du dernier jour publié avant un jour sans taux')]
    public function testRG184ConversionAuTauxDuJour(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333')], ['2025-01-02' => '138', '2025-01-04' => '140'], [], 'USD', ['2025-01-02' => '1.0350', '2025-01-03' => '1.0400']));

        self::assertSame(1333333, $valeurs['2025-01-02']);
        self::assertSame(1346154, self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333'), F::achat($ligne, '2025-01-04', '0.000001', '0')], ['2025-01-02' => '138', '2025-01-03' => '140'], [], 'USD', ['2025-01-02' => '1.0350', '2025-01-03' => '1.0400']))['2025-01-04']);
    }

    #[TestDox('RG-184 — Point un jour non coté où la BCE publie (03/01/2025) : le cours du 02/01/2025 est converti au taux du 02/01/2025 (1,0350), pas à celui du 03/01/2025 (1,0400)')]
    public function testRG184TauxDuJourDuCoursRetenu(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $valeurs = self::valeurs(self::frise($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333'), F::achat($ligne, '2025-01-03', '0.000001', '0')], ['2025-01-02' => '138'], [], 'USD', ['2025-01-02' => '1.0350', '2025-01-03' => '1.0400']));

        self::assertSame(1333333, $valeurs['2025-01-03']);
    }

    #[TestDox('RG-178 / RG-184 — Achat le 20/01/2025, cours du 06/01 et du 03/02, taux conservés à partir du 13/01 : le cours retenu (06/01) n\'a pas de taux, message de taux avec la date du 20/01/2025, sans exception')]
    public function testRG178TauxAbsentAuJourDuCoursRetenu(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-20', '10', '-1000')], ['2025-01-06' => '100', '2025-02-03' => '110'], [], 'USD', ['2025-01-13' => '1.03', '2025-02-03' => '1.04']);

        self::assertSame(TypeCourbeAbsente::Taux, $frise->courbeLigneAbsente?->type);
        self::assertSame('Taux de change USD inconnu au 20/01/2025 : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('NVIDIA Corp.'));
    }

    #[TestDox('RG-184 / RG-178 — Devise sans taux conservé : courbe non tracée, message de taux')]
    public function testRG184DeviseSansTaux(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333')], ['2025-01-02' => '138'], [], 'USD', []);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame(TypeCourbeAbsente::Taux, $frise->courbeLigneAbsente?->type);
        self::assertSame('Taux de change USD inconnu au 02/01/2025 : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('NVIDIA Corp.'));
    }

    // RG-178 — Cours ou taux manquant

    #[TestDox('RG-178 — Aucun cours conservé : message avec le premier jour de détention, courbe non tracée, légende et reste de la frise intacts (scénario « Cours jamais actualisés »)')]
    public function testRG178AucunCours(): void
    {
        $ligne = F::ligne('LVMH Moët Hennessy Louis Vuitton SE', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-02-03', '2', '-1000')], []);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame('Cours de LVMH Moët Hennessy Louis Vuitton SE inconnu au 03/02/2025 : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('LVMH Moët Hennessy Louis Vuitton SE'));
        self::assertArrayNotHasKey('ligne', $frise->legende);
        self::assertArrayHasKey('argent', $frise->legende);
        self::assertNull($frise->divisionNonSuivie);
    }

    #[TestDox('RG-178 — Historique commençant après le premier achat : message avec la date de ce premier achat')]
    public function testRG178HistoriqueTropRecent(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-02-03', '2', '-1000')], ['2025-02-10' => '500']);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame('Cours de LVMH inconnu au 03/02/2025 : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('LVMH'));
    }

    #[TestDox('RG-178 — Trou de plusieurs jours au milieu de l\'historique : courbe tracée au dernier cours connu avant, sans message')]
    public function testRG178TrouAuMilieu(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-01-08', '1', '500')], ['2025-01-02' => '500', '2025-01-10' => '520']);

        self::assertSame(['2025-01-02' => 100000, '2025-01-08' => 50000, '2025-01-10' => 52000], self::valeurs($frise));
        self::assertNull($frise->courbeLigneAbsente);
    }

    #[TestDox('RG-178 — Cours et taux manquants tous deux : seul le message de cours est affiché')]
    public function testRG178CoursEtTauxManquants(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2025-01-02', '100', '-13333')], [], [], 'USD', []);

        self::assertSame(TypeCourbeAbsente::Cours, $frise->courbeLigneAbsente?->type);
    }

    // RG-179 — Division sans ratio

    #[TestDox('RG-179 — Division sans ratio : courbe non tracée, message de saisie du ratio, qui prime sur celui de RG-178 (scénario « Division sans ratio »)')]
    public function testRG179DivisionSansRatio(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', null)], []);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame(TypeCourbeAbsente::Ratio, $frise->courbeLigneAbsente?->type);
        self::assertSame('Valeur de la ligne non tracée : saisissez le ratio de la division d\'actions.', $frise->texteCourbeLigneAbsente('NVIDIA Corp.'));
    }

    #[TestDox('RG-179 — Division sans ratio exclue (RG-95) : courbe tracée')]
    public function testRG179DivisionSansRatioExclue(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::exclue(F::division($ligne, '2024-06-10', null))], ['2024-01-02' => '600']);

        self::assertNotNull($frise->donnees()['ligne']);
        self::assertNull($frise->courbeLigneAbsente);
    }

    // RG-187 — Division recalée

    #[TestDox('RG-187 — Division de ratio 2 le 12/03/2025 chez le courtier, le 10/03/2025 chez la source : 7 000,00 € les 10, 11 et 12/03/2025, sans pic ni creux (scénario LVMH)')]
    public function testRG187SourcePlusTot(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise(
            $ligne,
            [F::achat($ligne, '2025-01-02', '10', '-7000'), F::division($ligne, '2025-03-12', '2')],
            ['2025-01-02' => '700', '2025-03-07' => '700', '2025-03-10' => '350', '2025-03-11' => '350', '2025-03-12' => '350', '2025-03-13' => '350'],
            [new DivisionPubliee('2025-03-10', F::nombre('2'), F::nombre('1'))],
        );
        $valeurs = self::valeurs($frise);

        self::assertNull($frise->courbeLigneAbsente);
        self::assertNull($frise->divisionNonSuivie);
        self::assertSame(700000, $valeurs['2025-03-07']);
        self::assertSame(700000, $valeurs['2025-03-10']);
        self::assertSame(700000, $valeurs['2025-03-11']);
        self::assertSame(700000, $valeurs['2025-03-12']);
    }

    #[TestDox('RG-187 — Division du courtier le 10/03/2025, de la source le 12/03/2025, ratio 2 : les 10 et 11/03, cours coté divisé par 2, aucune marche')]
    public function testRG187SourcePlusTard(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $valeurs = self::valeurs(self::frise(
            $ligne,
            [F::achat($ligne, '2025-01-02', '10', '-7000'), F::division($ligne, '2025-03-10', '2')],
            ['2025-01-02' => '700', '2025-03-07' => '700', '2025-03-10' => '700', '2025-03-11' => '700', '2025-03-12' => '350', '2025-03-13' => '350'],
            [new DivisionPubliee('2025-03-12', F::nombre('2'), F::nombre('1'))],
        ));

        self::assertSame(700000, $valeurs['2025-03-07']);
        self::assertSame(700000, $valeurs['2025-03-10']);
        self::assertSame(700000, $valeurs['2025-03-11']);
        self::assertSame(700000, $valeurs['2025-03-12']);
    }

    #[TestDox('RG-187 — Même date des deux côtés (NVIDIA, 10/06/2024) : aucun recalage')]
    public function testRG187MemeDate(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise(
            $ligne,
            [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', '10')],
            ['2024-01-02' => '600', '2024-06-07' => '1208', '2024-06-10' => '121'],
            [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))],
        );

        self::assertSame([self::jour('2024-01-02'), self::jour('2024-06-07'), self::jour('2024-06-10')], self::jours($frise));
    }

    #[TestDox('RG-187 — Recalage limité à la courbe : la valeur actuelle et les cours conservés sont inchangés')]
    public function testRG187RecalageLimiteALaCourbe(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH, '350', '2025-03-13');

        $frise = self::frise(
            $ligne,
            [F::achat($ligne, '2025-01-02', '10', '-7000'), F::division($ligne, '2025-03-12', '2')],
            ['2025-01-02' => '700', '2025-03-07' => '700', '2025-03-10' => '350', '2025-03-13' => '350'],
            [new DivisionPubliee('2025-03-10', F::nombre('2'), F::nombre('1'))],
        );

        self::assertSame(700000, self::valeurs($frise)['2025-03-13']);
        self::assertSame(700000, $frise->donnees()['valeur']['c'] ?? null);
    }

    // RG-188 — Division introuvable

    #[TestDox('RG-188 — Division de ratio 10 le 10/06/2024 sans division de ratio 10 chez la source : courbe non tracée, message avec sa date ; le reste de la frise est tracé (scénario « Division absente des cours en ligne »)')]
    public function testRG188DivisionIntrouvable(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040', '120', '2026-12-08');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', '10')], ['2024-01-02' => '600', '2024-06-10' => '121']);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame(TypeCourbeAbsente::Division, $frise->courbeLigneAbsente?->type);
        self::assertSame('Division d\'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('NVIDIA Corp.'));
        self::assertArrayNotHasKey('ligne', $frise->legende);
        self::assertNotNull($frise->donnees()['valeur']);
        self::assertNotNull($frise->donnees()['cw8']);
        self::assertNotSame([], $frise->donnees()['escalier']);
    }

    #[TestDox('RG-188 — Même date, ratios différents (courtier 10, source 20) : courbe non tracée, la division de la source n\'ajoute pas de message (RG-189)')]
    public function testRG188RatiosDifferents(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', '10')], ['2024-01-02' => '600', '2024-06-10' => '121'], [new DivisionPubliee('2024-06-10', F::nombre('20'), F::nombre('1'))]);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame(TypeCourbeAbsente::Division, $frise->courbeLigneAbsente?->type);
        self::assertNull($frise->divisionNonSuivie);
    }

    #[TestDox('RG-188 — Division du courtier postérieure au dernier jour d\'historique conservé : courbe retirée')]
    public function testRG188PosterieureAuDernierJourConserve(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2026-12-08', '10')], ['2024-01-02' => '600', '2026-12-02' => '121'], [new DivisionPubliee('2026-12-08', F::nombre('10'), F::nombre('1'))]);

        self::assertNull($frise->donnees()['ligne']);
        self::assertSame(TypeCourbeAbsente::Division, $frise->courbeLigneAbsente?->type);
    }

    #[TestDox('RG-188 — Deux divisions du courtier sans équivalent : un seul message, à la date de la plus ancienne')]
    public function testRG188DeuxDivisionsSansEquivalent(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2025-05-10', '2'), F::division($ligne, '2024-06-10', '10')], ['2024-01-02' => '600']);

        self::assertSame('Division d\'actions du 10/06/2024 introuvable dans les cours en ligne : la valeur de la ligne n\'est pas tracée.', $frise->texteCourbeLigneAbsente('LVMH'));
    }

    #[TestDox('RG-188 — Division sans ratio : message de RG-179 seul ; aucun cours conservé : message de RG-178 seul')]
    public function testRG188Priorites(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $sansRatio = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', null)], ['2024-01-02' => '600']);
        $sansCours = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::division($ligne, '2024-06-10', '10')], []);

        self::assertSame(TypeCourbeAbsente::Ratio, $sansRatio->courbeLigneAbsente?->type);
        self::assertSame(TypeCourbeAbsente::Cours, $sansCours->courbeLigneAbsente?->type);
    }

    // RG-189 — Division des cours en ligne absente des opérations

    #[TestDox('RG-189 — Division de ratio 10 publiée le 10/06/2024 pendant la détention, aucune division chez le courtier : courbe tracée selon la quantité détenue, avec le message d\'alerte (scénario « Division manquante dans l\'export »)')]
    public function testRG189DivisionManquanteDansLExport(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000')], ['2024-01-02' => '600', '2024-06-07' => '1208', '2024-06-10' => '121'], [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        self::assertNotNull($frise->donnees()['ligne']);
        self::assertNull($frise->courbeLigneAbsente);
        self::assertSame('Division d\'actions du 10/06/2024 présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.', $frise->texteDivisionNonSuivie());
        self::assertSame(60500, self::valeurs($frise)['2024-06-10']);
    }

    /**
     * @return iterable<string, array{list<array{string, string, string, string}>, string, bool}>
     */
    public static function divisionsDeLaSource(): iterable
    {
        // Opérations [type, date, quantité, montant] ; jour de la division de la source ; message attendu.
        yield 'entre deux périodes de détention' => [[['achat', '2024-01-02', '5', '-3000'], ['vente', '2024-03-01', '5', '3100'], ['achat', '2024-09-02', '5', '-3200']], '2024-06-10', false];
        yield 'avant le premier achat' => [[['achat', '2024-07-02', '5', '-3000']], '2024-06-10', false];
        yield 'le jour d\'une vente totale (le jour de fin compte)' => [[['achat', '2024-01-02', '5', '-3000'], ['vente', '2024-06-10', '5', '3100']], '2024-06-10', true];
        yield 'le lendemain d\'une vente totale' => [[['achat', '2024-01-02', '5', '-3000'], ['vente', '2024-06-09', '5', '3100']], '2024-06-10', false];
        yield 'le jour du premier achat' => [[['achat', '2024-06-10', '5', '-3000']], '2024-06-10', true];
        yield 'antérieure à la plus ancienne opération, dans la marge de récupération' => [[['achat', '2024-06-12', '5', '-3000']], '2024-06-05', false];
    }

    /**
     * @param list<array{string, string, string, string}> $definitions
     */
    #[DataProvider('divisionsDeLaSource')]
    #[TestDox('RG-189 — Division de la source datée pendant une période de détention seulement, jours de début et de fin compris')]
    public function testRG189Periodes(array $definitions, string $jourDivision, bool $message): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');
        $operations = array_map(static fn (array $d): Operation => 'achat' === $d[0] ? F::achat($ligne, $d[1], $d[2], $d[3]) : F::vente($ligne, $d[1], $d[2], $d[3]), $definitions);

        $frise = self::frise($ligne, $operations, ['2024-01-02' => '600', '2024-06-05' => '700', '2024-06-12' => '710', '2024-07-02' => '720', '2024-09-02' => '730'], [new DivisionPubliee($jourDivision, F::nombre('10'), F::nombre('1'))]);

        self::assertSame($message ? \sprintf('Division d\'actions du %s présente dans les cours en ligne mais absente de vos opérations : la quantité détenue n\'en tient pas compte.', new \DateTimeImmutable($jourDivision)->format('d/m/Y')) : null, $frise->texteDivisionNonSuivie());
    }

    #[TestDox('RG-189 — Division du courtier exclue par l\'utilisateur et publiée par la source : message affiché')]
    public function testRG189DivisionExclue(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2024-01-02', '5', '-3000'), F::exclue(F::division($ligne, '2024-06-10', '10'))], ['2024-01-02' => '600'], [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1'))]);

        self::assertNotNull($frise->donnees()['ligne']);
        self::assertNotNull($frise->divisionNonSuivie);
    }

    #[TestDox('RG-189 — Deux divisions de la source sans équivalent : un seul message, à la date de la plus ancienne')]
    public function testRG189DeuxDivisions(): void
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040');

        $frise = self::frise($ligne, [F::achat($ligne, '2021-01-02', '5', '-3000')], ['2021-01-02' => '600'], [new DivisionPubliee('2024-06-10', F::nombre('10'), F::nombre('1')), new DivisionPubliee('2021-07-20', F::nombre('4'), F::nombre('1'))]);

        self::assertStringContainsString('du 20/07/2021', $frise->texteDivisionNonSuivie() ?? '');
    }

    // RG-173, RG-176 — Données de l'infobulle et légende

    #[TestDox('RG-173 / RG-191 — Entre deux périodes de détention : coupure (valeur absente) dans les données ; avant le premier jour de détention, aucun point')]
    public function testRG173DonneesDeLInfobulle(): void
    {
        $ligne = F::ligne('LVMH', self::LVMH);

        $ligneDonnees = self::frise($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::vente($ligne, '2025-03-03', '2', '1100'), F::achat($ligne, '2025-06-02', '1', '-560')], ['2025-01-02' => '500', '2025-03-03' => '550', '2025-06-02' => '560'])->donnees()['ligne'];

        self::assertNotNull($ligneDonnees);
        self::assertSame(self::jour('2025-01-02'), $ligneDonnees['j'][0]);
        $parJour = array_combine($ligneDonnees['j'], $ligneDonnees['c']);
        self::assertSame(110000, $parJour[self::jour('2025-03-03')]);
        self::assertNull($parJour[self::jour('2025-03-04')]);
        self::assertSame(56000, $parJour[self::jour('2025-06-02')]);
    }

    #[TestDox('RG-176 — Légende avec la courbe : « Valeur de la ligne » entre « Argent net engagé » et « CW8 à flux identiques » (scénario « Ligne soldée sans division »)')]
    public function testRG176Legende(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');

        $frise = self::frise($ligne, [F::transfert($ligne, '2021-01-05', '30', '-2400'), F::dividende($ligne, '2022-05-10', '100.80'), F::vente($ligne, '2024-03-01', '30', '2696.50')], ['2021-01-05' => '80', '2024-03-01' => '90']);

        self::assertSame(['periode', 'argent', 'ligne', 'cw8', 'achat', 'vente', 'dividende'], array_keys($frise->legende));
    }

    /**
     * Valeur de la ligne par jour « AAAA-MM-JJ », en centimes.
     *
     * @return array<string, int|null> `null` : coupure entre deux périodes de détention
     */
    private static function valeurs(FriseLigne $frise): array
    {
        $ligne = $frise->donnees()['ligne'];
        self::assertNotNull($ligne);

        $valeurs = [];
        foreach ($ligne['j'] as $indice => $jour) {
            $valeurs[new \DateTimeImmutable('@'.($jour * 86_400))->format('Y-m-d')] = $ligne['c'][$indice];
        }

        return $valeurs;
    }

    /**
     * @return list<int>
     */
    private static function jours(FriseLigne $frise): array
    {
        return $frise->donnees()['ligne']['j'] ?? [];
    }

    private static function jour(string $date): int
    {
        return Jours::numero(new \DateTimeImmutable($date));
    }

    /**
     * @param list<Operation>            $operations
     * @param array<string, string>      $cours      clôture cotée par jour dans la devise
     * @param list<DivisionPubliee>      $divisions
     * @param array<string, string>|null $taux       taux de la devise par jour ; `null` : aucun (euro)
     */
    private static function frise(Ligne $ligne, array $operations, array $cours, array $divisions = [], string $devise = 'EUR', ?array $taux = null): FriseLigne
    {
        ksort($cours);
        $retenues = OperationsLigne::depuis($operations);
        $coursDeLaLigne = new CoursDeLaLigne(
            new SerieJournaliere(array_keys($cours), array_values(array_map(F::nombre(...), $cours))),
            [] === $cours && 'EUR' === $devise ? null : $devise,
            null === $taux ? null : new SerieJournaliere(array_keys($taux), array_values(array_map(F::nombre(...), $taux))),
            $divisions,
        );

        return FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, F::serieCw8(['2000-01-03' => '100']), new \DateTimeImmutable(self::AUJOURDHUI), $coursDeLaLigne);
    }
}
