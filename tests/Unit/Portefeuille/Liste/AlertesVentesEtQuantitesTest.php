<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Entity\ActionsRecues;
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
 * Vente à 0,00 € sans achat équivalent (RG-270) et quantité négative à une date passée (RG-271), sur des opérations fictives.
 */
final class AlertesVentesEtQuantitesTest extends TestCase
{
    private const string EVENEMENT = '1 événement de titres non pris en compte';
    private const string DIVISION = 'division à renseigner';
    private const string A_VERIFIER = 'nombre d\'actions à vérifier';
    private const string VENDUES = 'plus d\'actions vendues que détenues';
    private const string JOUR = '2023-06-12';
    private const string VENTE_A_ZERO = 'vente à 0,00 € du 12/06/2023 sans achat équivalent';

    /**
     * @param \Closure(Ligne): list<Operation> $operations
     * @param list<string>                     $motifs
     */
    #[TestDox('RG-270 — Vente à 0,00 € et achats équivalents du même jour')]
    #[DataProvider('ventesAZero')]
    public function testRG270(\Closure $operations, array $motifs): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame($motifs, self::motifsDe(self::performance($ligne, $operations($ligne))));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): list<Operation>, list<string>}>
     */
    public static function ventesAZero(): iterable
    {
        $achat = static fn (Ligne $l, string $quantite = '10'): Operation => F::achat($l, '2021-01-05', $quantite, '-1000');
        $sortie = static fn (Ligne $l, string $quantite = '10', string $montant = '0'): Operation => F::vente($l, self::JOUR, $quantite, $montant);
        $entree = static fn (Ligne $l, string $quantite = '10', string $montant = '0', string $jour = self::JOUR): Operation => F::achat($l, $jour, $quantite, $montant);
        $transfert = static fn (Ligne $l, string $montant): Operation => F::transfert($l, self::JOUR, '10', $montant);

        yield 'transfert sortant : sans achat' => [static fn (Ligne $l): array => [$achat($l), $sortie($l)], [self::VENTE_A_ZERO]];
        yield 'achat à 0,00 € le même jour, après la vente' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $entree($l)], []];
        yield 'achat à 0,00 € le même jour, avant la vente' => [static fn (Ligne $l): array => [$achat($l), $entree($l), $sortie($l)], []];
        yield 'achat à 0,00 € la veille' => [static fn (Ligne $l): array => [$achat($l), $entree($l, jour: '2023-06-11'), $sortie($l)], [self::VENTE_A_ZERO]];
        yield 'achat à 0,00 € le lendemain' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $entree($l, jour: '2023-06-13')], [self::VENTE_A_ZERO]];
        yield 'achat du même jour d\'un montant non nul' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $entree($l, montant: '-100')], [self::VENTE_A_ZERO]];
        yield 'achat du même jour de -0,01 €' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $entree($l, montant: '-0.01')], [self::VENTE_A_ZERO]];
        yield 'transfert entrant au cours de 0' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $transfert($l, '0')], []];
        yield 'transfert entrant à un cours non nul' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $transfert($l, '-100')], [self::VENTE_A_ZERO]];
        yield 'ventes de 10 et 5, achat de 15' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l), $sortie($l, '5'), $entree($l, '15')], []];
        yield 'vente de 10, achat de 6' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), $entree($l, '6')], [self::VENTE_A_ZERO]];
        yield 'vente de 6, achat de 10' => [static fn (Ligne $l): array => [$achat($l), $sortie($l, '6'), $entree($l, '10')], []];
        yield 'excédent vendu de 0,01' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l, '10.01'), $entree($l)], [self::VENTE_A_ZERO]];
        yield 'excédent vendu de 0,009999' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l, '10.009999'), $entree($l)], []];
        yield 'vente de 0,004 €, arrondie à 0,00 €' => [static fn (Ligne $l): array => [$achat($l), $sortie($l, montant: '0.004')], [self::VENTE_A_ZERO]];
        yield 'vente de 0,01 €' => [static fn (Ligne $l): array => [$achat($l), $sortie($l, montant: '0.01')], []];
        yield 'seule la vente à 0,00 € est comparée : l\'achat la couvre' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l), $sortie($l, '5', '60'), $entree($l)], []];
        yield 'seule la vente à 0,00 € est comparée : l\'achat ne la couvre pas' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l), $sortie($l, '5', '60'), $entree($l, '5')], [self::VENTE_A_ZERO]];
        yield 'ligne encore détenue' => [static fn (Ligne $l): array => [$achat($l, '20'), $sortie($l)], [self::VENTE_A_ZERO]];
        yield 'vente exclue' => [static fn (Ligne $l): array => [$achat($l), F::exclue($sortie($l))], []];
        yield 'achat équivalent exclu, pas la vente' => [static fn (Ligne $l): array => [$achat($l), $sortie($l), F::exclue($entree($l))], [self::VENTE_A_ZERO]];
        yield 'vente et achat équivalent exclus' => [static fn (Ligne $l): array => [$achat($l), F::exclue($sortie($l)), F::exclue($entree($l))], []];
    }

    #[TestDox('RG-270 — Transfert entrant sans montant le même jour : il n\'est pas compté à 0,00 €, la vente reste signalée')]
    public function testRG270EntreeSansMontant(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame([self::VENTE_A_ZERO], self::motifsDe(self::performance($ligne, [
            F::achat($ligne, '2021-01-05', '10', '-1000'),
            F::vente($ligne, self::JOUR, '10', '0'),
            F::operation($ligne, TypeOperation::TransfertEntrant, self::JOUR, '10', null),
        ])));
    }

    #[TestDox('RG-270 — Vente sans montant : elle n\'est pas comptée à 0,00 €, rien n\'est signalé')]
    public function testRG270VenteSansMontant(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame([], self::motifsDe(self::performance($ligne, [
            F::achat($ligne, '2021-01-05', '20', '-1000'),
            F::operation($ligne, TypeOperation::Vente, self::JOUR, '-10', null),
        ])));
    }

    #[TestDox('RG-270 — Plusieurs jours : un seul motif, au plus ancien ; ce jour corrigé, le suivant apparaît')]
    public function testRG270PlusieursJours(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $operations = [F::achat($ligne, '2021-01-05', '20', '-1000'), F::vente($ligne, '2024-02-01', '5', '0'), F::vente($ligne, self::JOUR, '5', '0')];

        self::assertSame([self::VENTE_A_ZERO], self::motifsDe(self::performance($ligne, $operations)));

        $operations[] = F::achat($ligne, self::JOUR, '5', '0');

        self::assertSame(['vente à 0,00 € du 01/02/2024 sans achat équivalent'], self::motifsDe(self::performance($ligne, $operations)));
    }

    #[TestDox('RG-270 / RG-228 — Ancien titre vendu à 0,00 €, achat à 0,00 € du titre de rattachement le même jour : pas de motif')]
    public function testRG270AncienTitre(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002', '12', '2026-12-01');
        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2024-06-03'), F::nombre('10'), F::nombre('10'))]);
        $operations = $chaines->operationsLigne($nv, [
            F::achat($alpha, '2021-01-05', '20', '-1000'),
            F::vente($alpha, self::JOUR, '10', '0'),
            F::achat($nv, self::JOUR, '10', '0'),
        ]);

        self::assertSame([], self::motifsDe(CalculPerformance::ligne($nv, $operations)));
    }

    #[TestDox('RG-270 — Achat équivalent sur une autre ligne, non rattachée : motif')]
    public function testRG270AutreLigne(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $beta = F::ligne('Beta', 'FR0000000002', '12', '2026-12-01');

        $aCorriger = LignesACorriger::composer([
            self::performance($alpha, [F::achat($alpha, '2021-01-05', '10', '-100'), F::vente($alpha, self::JOUR, '10', '0')]),
            self::performance($beta, [F::achat($beta, self::JOUR, '10', '0')]),
        ], []);

        self::assertSame([[self::VENTE_A_ZERO]], array_map(static fn (LigneACorriger $l): array => $l->motifs, $aCorriger));
    }

    #[TestDox('RG-270 / RG-255 — Actions reçues d\'une scission le même jour : pas un achat équivalent')]
    public function testRG270ActionsRecuesDUneScission(): void
    {
        $gamma = F::ligne('Gamma', 'DE0000000003');
        $delta = F::ligne('Delta', 'FR0000000004', '12', '2026-12-01');
        $scission = F::operation($gamma, TypeOperation::Scission, self::JOUR, null, null);
        $chaines = new ChainesDeTitres([], [new ActionsRecues($scission, $delta, F::nombre('10'))]);
        $operations = $chaines->operationsLigne($delta, [F::achat($delta, '2021-01-05', '10', '-100'), F::vente($delta, self::JOUR, '10', '0')]);

        self::assertSame([self::VENTE_A_ZERO], self::motifsDe(CalculPerformance::ligne($delta, $operations)));
    }

    #[TestDox('RG-270 / RG-267 — Actions gratuites le même jour : pas un achat équivalent')]
    public function testRG270ActionsGratuites(): void
    {
        $gamma = F::ligne('Gamma', 'DE0000000003', '12', '2026-12-01');
        $emission = F::operation($gamma, TypeOperation::ActionsGratuites, self::JOUR, null, null);
        $chaines = new ChainesDeTitres([], [new ActionsRecues($emission, $gamma, F::nombre('10'))]);
        $operations = $chaines->operationsLigne($gamma, [F::achat($gamma, '2021-01-05', '10', '-100'), $emission, F::vente($gamma, self::JOUR, '10', '0')]);

        self::assertSame([self::VENTE_A_ZERO], self::motifsDe(CalculPerformance::ligne($gamma, $operations)));
    }

    /**
     * @param \Closure(Ligne): Operation $autre
     */
    #[TestDox('RG-270 / RG-246 — Événement en attente ou division sans ratio : les motifs s\'ajoutent')]
    #[DataProvider('autresMotifs')]
    public function testRG270AvecUnAutreMotif(\Closure $autre, string $motif): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame([$motif, self::VENTE_A_ZERO], self::motifsDe(self::performance($ligne, [
            F::achat($ligne, '2021-01-05', '20', '-100'),
            $autre($ligne),
            F::vente($ligne, self::JOUR, '10', '0'),
        ])));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): Operation, string}>
     */
    public static function autresMotifs(): iterable
    {
        yield 'événement en attente' => [static fn (Ligne $l): Operation => F::operation($l, TypeOperation::Regroupement, '2022-03-03', null, null), self::EVENEMENT];
        yield 'division sans ratio' => [static fn (Ligne $l): Operation => F::division($l, '2022-03-03', null), self::DIVISION];
    }

    #[TestDox('RG-270 / RG-246 — Nombre d\'actions à vérifier : les motifs s\'ajoutent')]
    public function testRG270NombreAVerifier(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2022-03-03', null, null);
        $operations = OperationsLigne::depuis(
            [F::achat($ligne, '2021-01-05', '1000', '-100'), $regroupement, F::vente($ligne, self::JOUR, '10', '0')],
            [EffetTitres::deLEvenement($regroupement, null, F::nombre('500'), F::nombre('50'))],
        );

        self::assertSame([self::A_VERIFIER, self::VENTE_A_ZERO], self::motifsDe(CalculPerformance::ligne($ligne, $operations)));
    }

    #[TestDox('RG-270 / RG-247 — Vente à 0,00 € qui rend la quantité négative : les deux motifs, la vente à 0,00 € d\'abord')]
    public function testRG270EtQuantiteNegative(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');

        self::assertSame([self::VENTE_A_ZERO, self::VENDUES], self::motifsDe(self::performance($ligne, [
            F::achat($ligne, '2021-01-05', '10', '-100'),
            F::vente($ligne, self::JOUR, '12', '0'),
        ])));
    }

    /**
     * @param \Closure(Ligne): list<Operation> $operations
     * @param list<string>                     $motifs
     */
    #[TestDox('RG-271 — Quantité négative à la fin d\'un jour passé')]
    #[DataProvider('manquesPasses')]
    public function testRG271(\Closure $operations, array $motifs): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');

        self::assertSame($motifs, self::motifsDe(self::performance($ligne, $operations($ligne))));
    }

    /**
     * @return iterable<string, array{\Closure(Ligne): list<Operation>, list<string>}>
     */
    public static function manquesPasses(): iterable
    {
        $achat = static fn (Ligne $l, string $date, string $quantite = '10'): Operation => F::achat($l, $date, $quantite, '-100');
        $vente = static fn (Ligne $l, string $date, string $quantite = '10'): Operation => F::vente($l, $date, $quantite, '120');
        $evenement = static fn (Ligne $l, string $date): Operation => F::operation($l, TypeOperation::Regroupement, $date, null, null);
        $le = static fn (string $date): string => self::VENDUES.' le '.$date;

        yield 'vente puis achat le même jour, quantité nulle' => [static fn (Ligne $l): array => [$vente($l, '2024-03-01'), $achat($l, '2024-03-01')], []];
        yield 'achat puis vente le même jour, quantité nulle' => [static fn (Ligne $l): array => [$achat($l, '2024-03-01'), $vente($l, '2024-03-01')], []];
        yield 'vente et achat le même jour, quantité positive' => [static fn (Ligne $l): array => [$vente($l, '2024-03-01', '5'), $achat($l, '2024-03-01')], []];
        yield 'achat le lendemain, ligne soldée' => [static fn (Ligne $l): array => [$vente($l, '2024-03-01'), $achat($l, '2024-03-02')], [$le('01/03/2024')]];
        yield 'achat le lendemain, quantité positive' => [static fn (Ligne $l): array => [$vente($l, '2024-03-01'), $achat($l, '2024-03-02', '25')], [$le('01/03/2024')]];
        yield 'encore négative aujourd\'hui : sans date' => [static fn (Ligne $l): array => [$vente($l, '2024-03-01'), $achat($l, '2024-06-03', '5')], [self::VENDUES]];
        yield 'deux passages : le premier' => [static fn (Ligne $l): array => [$vente($l, '2024-02-01'), $achat($l, '2024-03-01'), $vente($l, '2024-05-01', '20'), $achat($l, '2024-06-03', '20')], [$le('01/02/2024')]];
        yield 'premier passage corrigé : le suivant' => [static fn (Ligne $l): array => [$achat($l, '2024-01-02'), $vente($l, '2024-02-01'), $achat($l, '2024-03-01'), $vente($l, '2024-05-01', '20'), $achat($l, '2024-06-03', '20')], [$le('01/05/2024')]];
        yield 'quantité de -0,01' => [static fn (Ligne $l): array => [$achat($l, '2024-01-02'), $vente($l, '2024-02-01', '10.01'), $achat($l, '2024-03-01')], [$le('01/02/2024')]];
        yield 'quantité de -0,009999' => [static fn (Ligne $l): array => [$achat($l, '2024-01-02'), $vente($l, '2024-02-01', '10.009999'), $achat($l, '2024-03-01')], []];
        yield 'événement en attente postérieur' => [static fn (Ligne $l): array => [$vente($l, '2024-02-01'), $achat($l, '2024-03-01'), $evenement($l, '2025-01-06')], [self::EVENEMENT]];
        yield 'division sans ratio postérieure' => [static fn (Ligne $l): array => [$vente($l, '2024-02-01'), $achat($l, '2024-03-01'), F::division($l, '2025-01-06', null)], [self::DIVISION]];
        yield 'division renseignée ensuite : le motif apparaît' => [static fn (Ligne $l): array => [$vente($l, '2024-02-01'), $achat($l, '2024-03-01'), F::division($l, '2025-01-06', '2')], [$le('01/02/2024')]];
        yield 'événement marqué comme traité' => [static fn (Ligne $l): array => [$vente($l, '2024-02-01'), $achat($l, '2024-03-01'), F::traite($evenement($l, '2025-01-06'))], [$le('01/02/2024')]];
        yield 'achat exclu' => [static fn (Ligne $l): array => [F::exclue($achat($l, '2024-01-02')), $vente($l, '2024-02-01'), $achat($l, '2024-03-01')], [$le('01/02/2024')]];
        yield 'vente en trop exclue' => [static fn (Ligne $l): array => [F::exclue($vente($l, '2024-02-01')), $achat($l, '2024-03-01')], []];
    }

    #[TestDox('RG-271 / RG-231 — Nombre d\'actions à vérifier : pas de motif ; la saisie vérifiée, il apparaît')]
    public function testRG271NombreAVerifier(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2025-03-03', null, null);
        $operations = [F::achat($ligne, '2025-01-02', '1000', '-100'), F::vente($ligne, '2025-02-03', '1100', '120'), F::achat($ligne, '2025-02-04', '200', '-20'), $regroupement];
        $performance = static fn (string $avant): PerformanceLigne => CalculPerformance::ligne(
            $ligne,
            OperationsLigne::depuis($operations, [EffetTitres::deLEvenement($regroupement, null, F::nombre($avant), F::nombre('50'))]),
        );

        self::assertSame([self::A_VERIFIER], self::motifsDe($performance('500')));
        self::assertSame([self::VENDUES.' le 03/02/2025'], self::motifsDe($performance('100')));
    }

    #[TestDox('RG-271 / RG-229 — Ancien titre : la quantité contrôlée est la somme des deux titres')]
    public function testRG271AncienTitre(): void
    {
        self::assertSame([], self::motifsAvecAncienTitre('12'), 'Les 10 actions de l\'ancien titre et les 5 du nouveau couvrent la vente.');
        self::assertSame([self::VENDUES.' le 03/03/2025'], self::motifsAvecAncienTitre('20'));
    }

    #[TestDox('RG-271 / RG-226 / RG-227 — Nouveau titre vendu avant la date du rattachement : pas de motif')]
    public function testRG271VenteDuNouveauTitreAvantLeRattachement(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002');
        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2025-06-02'), F::nombre('10'), F::nombre('10'))]);
        $operations = $chaines->operationsLigne($nv, [F::achat($alpha, '2025-01-02', '10', '-100'), F::vente($nv, '2025-03-03', '10', '120')]);

        self::assertSame([], self::motifsDe(CalculPerformance::ligne($nv, $operations)));
    }

    #[TestDox('RG-271 / RG-255 — Actions reçues le jour de la vente : comptées avant elle ; reçues après : motif à la date de la vente')]
    public function testRG271ActionsRecuesDUneScission(): void
    {
        self::assertSame([], self::motifsApresReception(self::JOUR));
        self::assertSame([self::VENDUES.' le 12/06/2023'], self::motifsApresReception('2023-06-13'));
    }

    #[TestDox('RG-271 / RG-267 — Actions gratuites le jour de la vente : pas de motif ; après : motif')]
    public function testRG271ActionsGratuites(): void
    {
        $gamma = F::ligne('Gamma', 'DE0000000003', '12', '2026-12-01');
        foreach ([[self::JOUR, []], ['2023-06-13', [self::VENDUES.' le 12/06/2023']]] as [$jour, $motifs]) {
            $emission = F::operation($gamma, TypeOperation::ActionsGratuites, $jour, null, null);
            $chaines = new ChainesDeTitres([], [new ActionsRecues($emission, $gamma, F::nombre('5'))]);
            $operations = $chaines->operationsLigne($gamma, [F::achat($gamma, '2021-01-05', '10', '-100'), F::vente($gamma, self::JOUR, '15', '120'), $emission]);

            self::assertSame($motifs, self::motifsDe(CalculPerformance::ligne($gamma, $operations)));
        }
    }

    #[TestDox('RG-271 / RG-249 — Division absente des opérations : les deux motifs s\'ajoutent')]
    public function testRG271AvecDivisionAbsente(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $performance = self::performance($ligne, [F::vente($ligne, '2024-02-01', '10', '120'), F::achat($ligne, '2024-03-01', '25', '-100')]);

        $aCorriger = LignesACorriger::composer([$performance], [spl_object_id($ligne) => new \DateTimeImmutable('2024-06-10')]);

        self::assertSame([self::VENDUES.' le 01/02/2024', 'division du 10/06/2024 absente de vos opérations'], $aCorriger[0]->motifs);
    }

    #[TestDox('RG-246 / RG-245 — Les deux nouveaux motifs : la ligne compte pour une')]
    public function testRG246DeuxNouveauxMotifs(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '12', '2026-12-01');
        $aCorriger = LignesACorriger::composer([self::performance($ligne, [
            F::vente($ligne, self::JOUR, '10', '0'),
            F::achat($ligne, '2023-07-03', '25', '-100'),
        ])], []);

        self::assertCount(1, $aCorriger);
        self::assertSame([self::VENTE_A_ZERO, self::VENDUES.' le 12/06/2023'], $aCorriger[0]->motifs);
    }

    /**
     * @return list<string>
     */
    private static function motifsAvecAncienTitre(string $vendues): array
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $nv = F::ligne('Alpha NV', 'FR0000000002', '12', '2026-12-01');
        $chaines = new ChainesDeTitres([EffetTitres::rattachement($alpha, $nv, new \DateTimeImmutable('2025-06-02'), F::nombre('10'), F::nombre('10'))]);

        return self::motifsDe(CalculPerformance::ligne($nv, $chaines->operationsLigne($nv, [
            F::achat($alpha, '2025-01-02', '10', '-100'),
            F::achat($nv, '2025-02-03', '5', '-50'),
            F::vente($nv, '2025-03-03', $vendues, '120'),
            F::achat($nv, '2025-09-01', '20', '-200'),
        ])));
    }

    /**
     * @return list<string>
     */
    private static function motifsApresReception(string $jour): array
    {
        $gamma = F::ligne('Gamma', 'DE0000000003');
        $delta = F::ligne('Delta', 'FR0000000004');
        $scission = F::operation($gamma, TypeOperation::Scission, $jour, null, null);
        $chaines = new ChainesDeTitres([], [new ActionsRecues($scission, $delta, F::nombre('12'))]);

        return self::motifsDe(CalculPerformance::ligne($delta, $chaines->operationsLigne($delta, [F::vente($delta, self::JOUR, '12', '120')])));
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
}
