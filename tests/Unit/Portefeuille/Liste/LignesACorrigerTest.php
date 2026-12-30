<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Liste\Intervention\LigneACorriger;
use App\Portefeuille\Liste\Intervention\LignesACorriger;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Motifs et ordre des lignes à corriger (RG-246, RG-247, RG-250), sur des opérations et des effets fictifs.
 */
final class LignesACorrigerTest extends TestCase
{
    private const string EVENEMENT = '1 événement de titres non pris en compte';
    private const string DIVISION = 'division à renseigner';
    private const string A_VERIFIER = 'nombre d\'actions à vérifier';
    private const string VENDUES = 'plus d\'actions vendues que détenues';
    private const string SANS_COURS = 'aucun cours connu';

    /**
     * @param \Closure(Ligne): list<Operation> $operations
     * @param list<string>                     $motifs
     */
    #[TestDox('RG-246 — Motifs d\'une ligne détenue ou soldée')]
    #[DataProvider('motifs')]
    public function testRG246Motifs(\Closure $operations, array $motifs): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame($motifs, self::motifsDe(self::performance($ligne, $operations($ligne))));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): list<Operation>, list<string>}>
     */
    public static function motifs(): iterable
    {
        $achat = static fn (Ligne $l): Operation => F::achat($l, '2025-01-02', '10', '-100');
        $vente = static fn (Ligne $l): Operation => F::vente($l, '2025-09-01', '10', '120');
        $evenement = static fn (Ligne $l, string $date = '2025-03-03'): Operation => F::operation($l, TypeOperation::Regroupement, $date, null, null);
        $division = static fn (Ligne $l, string $date = '2025-04-01'): Operation => F::division($l, $date, null);

        yield 'aucun motif' => [static fn (Ligne $l): array => [$achat($l)], []];
        yield 'un événement' => [static fn (Ligne $l): array => [$achat($l), $evenement($l)], [self::EVENEMENT]];
        yield 'plusieurs événements' => [static fn (Ligne $l): array => [$achat($l), $evenement($l), $evenement($l, '2025-03-04'), $evenement($l, '2025-03-05')], ['3 événements de titres non pris en compte']];
        yield 'soldée avec un événement en attente' => [static fn (Ligne $l): array => [$achat($l), $evenement($l), $vente($l)], [self::EVENEMENT]];
        yield 'soldée avec une division sans ratio' => [static fn (Ligne $l): array => [$achat($l), $division($l), $vente($l)], [self::DIVISION]];
        yield 'plusieurs divisions sans ratio : un motif' => [static fn (Ligne $l): array => [$achat($l), $division($l), $division($l, '2025-05-02')], [self::DIVISION]];
        yield 'division sans ratio exclue' => [static fn (Ligne $l): array => [$achat($l), F::exclue($division($l))], []];
        yield 'événement exclu' => [static fn (Ligne $l): array => [$achat($l), F::exclue($evenement($l))], []];
        yield 'opérations exclues' => [static fn (Ligne $l): array => [$achat($l), F::exclue(F::dividende($l, '2025-02-03', '3'))], []];
        yield 'événement marqué comme traité' => [static fn (Ligne $l): array => [$achat($l), F::traite($evenement($l))], []];
        yield 'événement remis à traiter' => [static fn (Ligne $l): array => [$achat($l), F::traite(F::traite($evenement($l)), false)], [self::EVENEMENT]];
    }

    #[TestDox('RG-246 — Plusieurs nombres d\'actions à vérifier : un seul motif, sur une ligne soldée aussi')]
    public function testRG246NombresAVerifier(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $premier = F::operation($ligne, TypeOperation::Regroupement, '2025-03-03', null, null);
        $second = F::operation($ligne, TypeOperation::Regroupement, '2025-04-03', null, null);
        // Saisies faites sur 500 puis 40 actions : la quantité d'avant est aujourd'hui de 1 000, puis de 100.
        $operations = OperationsLigne::depuis(
            [F::achat($ligne, '2025-01-02', '1000', '-100'), $premier, $second, F::vente($ligne, '2025-09-01', '80', '120')],
            [
                EffetTitres::deLEvenement($premier, null, F::nombre('500'), F::nombre('50')),
                EffetTitres::deLEvenement($second, null, F::nombre('40'), F::nombre('32')),
            ],
        );

        $performance = CalculPerformance::ligne($ligne, $operations);

        self::assertFalse($performance->estDetenue());
        self::assertCount(2, $performance->saisiesAVerifier);
        self::assertSame([self::A_VERIFIER], self::motifsDe($performance));
    }

    #[TestDox('RG-247 — Nombre d\'actions à vérifier et quantité négative : le motif à vérifier suffit')]
    public function testRG247NombreAVerifierEtQuantiteNegative(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2025-03-03', null, null);
        // Saisie faite sur 500 actions, la quantité d'avant est aujourd'hui de 1 000 : 100 actions, puis vente de 150.
        $operations = OperationsLigne::depuis(
            [F::achat($ligne, '2025-01-02', '1000', '-100'), $regroupement, F::vente($ligne, '2025-09-01', '150', '120')],
            [EffetTitres::deLEvenement($regroupement, null, F::nombre('500'), F::nombre('50'))],
        );

        $performance = CalculPerformance::ligne($ligne, $operations);

        self::assertSame(0, $performance->quantite->compare('-50'));
        self::assertSame([self::A_VERIFIER], self::motifsDe($performance));
    }

    #[TestDox('RG-246 / RG-228 — Événement en attente et division sans ratio d\'un ancien titre : signalés sous le nom de la ligne')]
    public function testRG246AncienTitre(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002', '12', '2026-12-01');
        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2025-06-02'), F::nombre('10'), F::nombre('10'))]);
        $operations = $chaines->operationsLigne($nv, [
            F::achat($alpha, '2025-01-02', '10', '-100'),
            F::operation($alpha, TypeOperation::Regroupement, '2025-03-03', null, null),
            F::division($alpha, '2025-04-01', null),
        ]);

        $aCorriger = LignesACorriger::composer([CalculPerformance::ligne($nv, $operations)], []);

        self::assertCount(1, $aCorriger);
        self::assertSame($nv, $aCorriger[0]->ligne);
        self::assertSame([self::EVENEMENT, self::DIVISION], $aCorriger[0]->motifs);
    }

    #[TestDox('RG-246 / RG-63 / RG-64 — « aucun cours connu » pour chaque ligne détenue sans cours, jamais pour un cours plus ancien ni une ligne soldée')]
    public function testRG246Cours(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $beta = F::ligne('Beta', 'FR0000000002');
        $sansCours = [
            self::performance($alpha, [F::achat($alpha, '2025-01-02', '1', '-100')]),
            self::performance($beta, [F::achat($beta, '2025-01-02', '1', '-100')]),
        ];
        self::assertSame(['Alpha' => [self::SANS_COURS], 'Beta' => [self::SANS_COURS]], self::parNom(LignesACorriger::composer($sansCours, [])));

        $ancien = F::ligne('Gamma', 'FR0000000003', '10', '2025-02-03');
        $recent = F::ligne('Delta', 'FR0000000004', '10', '2026-12-01');
        $soldee = F::ligne('Epsilon', 'FR0000000005');
        self::assertSame([], LignesACorriger::composer([
            self::performance($ancien, [F::achat($ancien, '2025-01-02', '1', '-100')]),
            self::performance($recent, [F::achat($recent, '2025-01-02', '1', '-100')]),
            self::performance($soldee, [F::achat($soldee, '2025-01-02', '1', '-100'), F::vente($soldee, '2025-02-03', '1', '110')]),
        ], []));
    }

    #[TestDox('RG-246 — Tous les motifs d\'une ligne, dans l\'ordre')]
    public function testRG246Ordre(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2025-03-03', null, null);
        $operations = OperationsLigne::depuis(
            [
                F::achat($ligne, '2025-01-02', '1000', '-100'),
                $regroupement,
                F::operation($ligne, TypeOperation::Fusion, '2025-04-03', null, null),
                F::division($ligne, '2025-05-05', null),
            ],
            [EffetTitres::deLEvenement($regroupement, null, F::nombre('500'), F::nombre('50'))],
        );

        $aCorriger = LignesACorriger::composer(
            [CalculPerformance::ligne($ligne, $operations)],
            [spl_object_id($ligne) => new \DateTimeImmutable('2024-06-10')],
        );

        self::assertSame(
            [self::EVENEMENT, self::DIVISION, self::A_VERIFIER, 'division du 10/06/2024 absente de vos opérations', self::SANS_COURS],
            $aCorriger[0]->motifs,
        );
    }

    /**
     * @param \Closure(Ligne): list<Operation> $operations
     * @param list<string>                     $motifs
     */
    #[TestDox('RG-247 — Plus d\'actions vendues que détenues, à partir de 0,01 action manquante')]
    #[DataProvider('ventes')]
    public function testRG247(\Closure $operations, array $motifs): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame($motifs, self::motifsDe(self::performance($ligne, $operations($ligne))));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): list<Operation>, list<string>}>
     */
    public static function ventes(): iterable
    {
        $achat = static fn (Ligne $l, string $quantite = '10'): Operation => F::achat($l, '2025-01-02', $quantite, '-100');
        $vente = static fn (Ligne $l, string $quantite, string $date = '2025-09-01'): Operation => F::vente($l, $date, $quantite, '120');
        $evenement = static fn (Ligne $l): Operation => F::operation($l, TypeOperation::Regroupement, '2025-03-03', null, null);

        yield 'achat jamais importé' => [static fn (Ligne $l): array => [$vente($l, '600')], [self::VENDUES]];
        yield 'quantité exactement nulle' => [static fn (Ligne $l): array => [$achat($l), $vente($l, '10')], []];
        yield 'achat exclu, pas la vente' => [static fn (Ligne $l): array => [F::exclue($achat($l)), $vente($l, '10')], [self::VENDUES]];
        yield 'vente antérieure à l\'achat, quantité finale nulle' => [static fn (Ligne $l): array => [$vente($l, '10', '2024-02-01'), $achat($l)], [self::VENDUES.' le 01/02/2024']];
        yield 'vente antérieure à l\'achat, quantité finale positive' => [static fn (Ligne $l): array => [$vente($l, '5', '2024-02-01'), $achat($l)], [self::VENDUES.' le 01/02/2024']];
        yield 'événement marqué comme traité, quantité négative' => [static fn (Ligne $l): array => [$achat($l), F::traite($evenement($l)), $vente($l, '12')], [self::VENDUES]];
        yield 'événement en attente, quantité négative : sa mention suffit' => [static fn (Ligne $l): array => [$achat($l), $evenement($l), $vente($l, '12')], [self::EVENEMENT]];
        yield 'division sans ratio, quantité négative : sa mention suffit' => [static fn (Ligne $l): array => [$achat($l), F::division($l, '2025-03-03', null), $vente($l, '12')], [self::DIVISION]];
        yield 'quantité de -0,01' => [static fn (Ligne $l): array => [$achat($l), $vente($l, '10.01')], [self::VENDUES]];
        yield 'quantité de -0,009999' => [static fn (Ligne $l): array => [$achat($l), $vente($l, '10.009999')], []];
        yield 'quantité de -0,000001' => [static fn (Ligne $l): array => [$achat($l), $vente($l, '10.000001')], []];
        yield 'demi-action manquante' => [static fn (Ligne $l): array => [$achat($l), $vente($l, '10.5')], [self::VENDUES]];
    }

    #[TestDox('RG-247 — 7 000 actions, ratio 0,142857, vente de 1 000 : -0,001, pas de motif, la ligne reste « Soldée »')]
    public function testRG247ResteDArrondi(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $performance = self::performance($ligne, [
            F::achat($ligne, '2025-01-02', '7000', '-100'),
            F::division($ligne, '2025-03-03', '0.142857'),
            F::vente($ligne, '2025-09-01', '1000', '120'),
        ]);

        self::assertSame(0, $performance->quantite->compare('-0.001'));
        self::assertSame('Soldée', $performance->statut());
        self::assertSame([], self::motifsDe($performance));
    }

    #[TestDox('RG-247 / RG-226 — Le rattachement de l\'ancien titre qui comble le manque fait disparaître le motif')]
    public function testRG247Rattachement(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002');
        $achat = F::achat($alpha, '2025-01-02', '10', '-100');
        $vente = F::vente($nv, '2025-09-01', '10', '120');

        self::assertSame([self::VENDUES], self::motifsDe(self::performance($nv, [$vente])));

        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2025-06-02'), F::nombre('10'), F::nombre('10'))]);
        self::assertSame([], self::motifsDe(CalculPerformance::ligne($nv, $chaines->operationsLigne($nv, [$achat, $vente]))));
    }

    #[TestDox('RG-250 — Lignes détenues avant les soldées, puis par nom d\'instrument, puis par code ISIN')]
    public function testRG250Ordre(): void
    {
        $performances = [];
        foreach ([['Alpha', 'FR0000000001', false], ['Zeta', 'FR0000000002', true], ['Éta', 'FR0000000004', true], ['Éta', 'FR0000000003', true]] as [$nom, $isin, $detenue]) {
            $ligne = F::ligne($nom, $isin);
            $performances[] = self::performance($ligne, [$detenue ? F::achat($ligne, '2025-01-02', '1', '-100') : F::vente($ligne, '2025-01-02', '1', '100')]);
        }

        self::assertSame(
            ['FR0000000003', 'FR0000000004', 'FR0000000002', 'FR0000000001'],
            array_map(static fn (LigneACorriger $l): string => $l->ligne->isin, LignesACorriger::composer($performances, [])),
        );
    }

    /**
     * @param list<Operation> $operations
     */
    private static function performance(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    /**
     * @return list<string>
     */
    private static function motifsDe(PerformanceLigne $performance): array
    {
        return LignesACorriger::composer([$performance], [])[0]->motifs ?? [];
    }

    /**
     * @param list<LigneACorriger> $aCorriger
     *
     * @return array<string, list<string>>
     */
    private static function parNom(array $aCorriger): array
    {
        $motifs = [];
        foreach ($aCorriger as $ligne) {
            $motifs[$ligne->ligne->instrument] = $ligne->motifs;
        }

        return $motifs;
    }
}
