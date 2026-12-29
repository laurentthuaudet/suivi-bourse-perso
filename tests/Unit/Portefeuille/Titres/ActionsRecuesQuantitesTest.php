<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Titres;

use App\Decimal\Decimal;
use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Detention\QuantiteDetenue;
use App\Portefeuille\Titres\ChainesDeTitres;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Actions reçues lors d'une scission dans le parcours des quantités (RG-09, RG-223, RG-255), données fictives. Gamma distribue, Delta reçoit,
 * le 12/06/2023.
 */
final class ActionsRecuesQuantitesTest extends TestCase
{
    private const string JOUR = '2023-06-12';

    private Ligne $gamma;

    private Ligne $delta;

    protected function setUp(): void
    {
        $this->gamma = F::ligne('Gamma', 'FR0000000003');
        $this->delta = F::ligne('Delta', 'FR0000000004');
    }

    #[TestDox('RG-255 — Actions reçues puis vendues : ligne soldée, détention de la scission à la vente, titre d\'origine inchangé (scénario)')]
    public function testRG255ActionsRecuesPuisVendues(): void
    {
        $scission = $this->scission($this->gamma);
        $chaines = new ChainesDeTitres([], [$this->recues($scission, $this->delta, '12')]);

        $delta = $chaines->operationsLigne($this->delta, [F::vente($this->delta, '2023-09-15', '12', '330')]);
        $gamma = $chaines->operationsLigne($this->gamma, [F::achat($this->gamma, '2022-01-03', '60', '-3000'), $scission]);

        self::assertSame([self::JOUR => '12', '2023-09-15' => '0'], self::quantites($delta));
        self::assertSame([[self::JOUR, '2023-09-15']], self::periodes($delta));
        self::assertSame(['2022-01-03' => '60', self::JOUR => '60'], self::quantites($gamma));
    }

    /**
     * Opérations du titre reçu [type, date, quantité ou ratio] ; 12 actions reçues le 12/06/2023 ; quantités par jour et périodes attendues.
     *
     * @return iterable<string, array{list<array{string, string, string}>, array<string, string>, list<array{string, ?string}>}>
     */
    public static function quantitesDuTitreRecu(): iterable
    {
        yield 'RG-255 — sans aucune opération : détenues depuis la scission' => [[], [self::JOUR => '12'], [[self::JOUR, null]]];
        yield 'RG-255 — vente le jour même : après la réception' => [[['vente', self::JOUR, '12']], [self::JOUR => '0'], [[self::JOUR, self::JOUR]]];
        yield 'RG-255 — vente antérieure à la scission : quantité finale juste, sans période' => [
            [['vente', '2023-06-01', '12']],
            ['2023-06-01' => '-12', self::JOUR => '0'],
            [],
        ];
        yield 'RG-255 — division postérieure : appliquée aux actions reçues' => [
            [['division', '2023-07-03', '2']],
            [self::JOUR => '12', '2023-07-03' => '24'],
            [[self::JOUR, null]],
        ];
        yield 'RG-255 — division du même jour : pas appliquée' => [[['division', self::JOUR, '2']], [self::JOUR => '12'], [[self::JOUR, null]]];
        yield 'RG-255 — division antérieure : pas appliquée' => [
            [['achat', '2023-01-02', '10'], ['division', '2023-02-01', '2']],
            ['2023-01-02' => '10', '2023-02-01' => '20', self::JOUR => '32'],
            [['2023-01-02', null]],
        ];
        yield 'RG-255 — même jour : division, puis achats et réception, puis ventes' => [
            [['achat', '2023-01-02', '10'], ['vente', self::JOUR, '35'], ['achat', self::JOUR, '3'], ['division', self::JOUR, '2']],
            ['2023-01-02' => '10', self::JOUR => '0'],
            [['2023-01-02', self::JOUR]],
        ];
    }

    /**
     * @param list<array{string, string, string}> $definitions
     * @param array<string, string>               $quantites
     * @param list<array{string, ?string}>        $periodes
     */
    #[TestDox('RG-255 — Quantités du titre reçu')]
    #[DataProvider('quantitesDuTitreRecu')]
    public function testRG255Quantites(array $definitions, array $quantites, array $periodes): void
    {
        $ligne = $this->titreRecu($this->operations($this->delta, $definitions), [$this->recues($this->scission($this->gamma), $this->delta, '12')]);

        self::assertSame($quantites, self::quantites($ligne));
        self::assertSame($periodes, self::periodes($ligne));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function ventes(): iterable
    {
        yield 'RG-255 / RG-247 — 0,01 de plus que reçu : manque' => ['12.01', true];
        yield 'RG-255 / RG-247 — moins de 0,01 de plus : reste d\'arrondi' => ['12.009999', false];
        yield 'RG-255 / RG-247 — tout vendu' => ['12', false];
    }

    #[TestDox('RG-255 — Plus d\'actions vendues que reçues')]
    #[DataProvider('ventes')]
    public function testRG255VenduPlusQueRecu(string $vendu, bool $manque): void
    {
        $ligne = $this->titreRecu([F::vente($this->delta, '2023-09-15', $vendu, '330')], [$this->recues($this->scission($this->gamma), $this->delta, '12')]);

        self::assertSame($manque, QuantiteDetenue::manqueDesActions(QuantiteDetenue::depuis($ligne->parcours)->quantite));
    }

    /**
     * @return iterable<string, array{list<array{string, string}>, string}>
     */
    public static function plusieursScissions(): iterable
    {
        yield 'RG-255 — deux scissions le même jour' => [[[self::JOUR, '12'], [self::JOUR, '3']], '15'];
        yield 'RG-255 — deux scissions à des dates différentes' => [[['2022-03-01', '12'], [self::JOUR, '3']], '15'];
        yield 'RG-255 — nombres décimaux, à 6 décimales' => [[[self::JOUR, '0.1'], [self::JOUR, '0.2'], [self::JOUR, '0.0000014']], '0.300001'];
    }

    /**
     * @param list<array{string, string}> $recues date et nombre
     */
    #[TestDox('RG-255 — Actions reçues de plusieurs scissions vers le même titre')]
    #[DataProvider('plusieursScissions')]
    public function testRG255Additionnees(array $recues, string $attendue): void
    {
        $receptions = array_map(fn (array $r): ActionsRecues => $this->recues($this->scission($this->gamma, $r[0]), $this->delta, $r[1]), $recues);

        self::assertSame($attendue, array_last(self::quantites($this->titreRecu([], $receptions))));
    }

    #[TestDox('RG-255 — Capital max engagé : la réception ouvre la période avec un capital de 0, seuls les achats comptent')]
    public function testRG255CapitalMax(): void
    {
        $reception = [$this->recues($this->scission($this->gamma), $this->delta, '12')];

        $seule = PeriodesDetention::depuis($this->titreRecu([], $reception)->parcours);
        $avecAchats = PeriodesDetention::depuis($this->titreRecu([
            F::achat($this->delta, self::JOUR, '1', '-100'),
            F::achat($this->delta, '2023-07-03', '1', '-50'),
        ], $reception)->parcours);

        self::assertSame('0', Decimal::compact($seule->capitalMax));
        self::assertSame('150', Decimal::compact($avecAchats->capitalMax));
    }

    #[TestDox('RG-255 — Titre reçu égal au titre de l\'événement : les actions s\'ajoutent à sa ligne, la scission n\'est plus en attente')]
    public function testRG255TitreDeLEvenement(): void
    {
        $scission = $this->scission($this->delta);
        $chaines = new ChainesDeTitres([], [$this->recues($scission, $this->delta, '12')]);

        $ligne = $chaines->operationsLigne($this->delta, [$scission, F::vente($this->delta, '2023-09-15', '12', '330')]);

        self::assertSame([self::JOUR => '12', '2023-09-15' => '0'], self::quantites($ligne));
        self::assertSame(0, $ligne->nombreEvenementsDeTitres);
    }

    /**
     * Rattachement de l'ancien Delta (100 actions) au nouveau, au nombre proportionnel à 50 pour 100.
     *
     * @return iterable<string, array{string, string, string, array<string, string>}>
     */
    public static function titreRecuRattache(): iterable
    {
        yield 'RG-255 — reçues avant le rattachement : remplacées avec les autres' => [
            '2024-04-02', '112', '56',
            ['2023-01-02' => '100', self::JOUR => '112', '2024-04-02' => '56'],
        ];
        yield 'RG-255 — reçues le jour du rattachement : sans conversion' => [
            self::JOUR, '100', '50',
            ['2023-01-02' => '100', self::JOUR => '62'],
        ];
        yield 'RG-255 — reçues sous l\'ancien code après le rattachement : sans conversion' => [
            '2023-03-01', '100', '50',
            ['2023-01-02' => '100', '2023-03-01' => '50', self::JOUR => '62'],
        ];
    }

    /**
     * @param array<string, string> $quantites
     */
    #[TestDox('RG-255 — Titre reçu ancien titre d\'une chaîne')]
    #[DataProvider('titreRecuRattache')]
    public function testRG255TitreRecuAncienTitre(string $date, string $avant, string $apres, array $quantites): void
    {
        $ancien = F::ligne('Delta ancien', 'FR0000000005');
        $chaines = new ChainesDeTitres(
            [EffetTitres::rattachement($ancien, $this->delta, new \DateTimeImmutable($date), F::nombre($avant), F::nombre($apres))],
            [$this->recues($this->scission($this->gamma), $ancien, '12')],
        );

        $ligne = $chaines->operationsLigne($this->delta, [F::achat($ancien, '2023-01-02', '100', '-1000')]);

        self::assertSame($quantites, self::quantites($ligne));
        self::assertSame([], $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-255 — Titre d\'origine ancien titre d\'une chaîne : plus en attente, quantité de la chaîne inchangée, actions comptées sur le titre reçu')]
    public function testRG255TitreDOrigineAncienTitre(): void
    {
        $nouveau = F::ligne('Gamma NV', 'NL0000000002');
        $scission = $this->scission($this->gamma);
        $chaines = new ChainesDeTitres(
            [EffetTitres::rattachement($this->gamma, $nouveau, new \DateTimeImmutable('2024-04-02'), F::nombre('60'), F::nombre('30'))],
            [$this->recues($scission, $this->delta, '12')],
        );

        $origine = $chaines->operationsLigne($nouveau, [F::achat($this->gamma, '2022-01-03', '60', '-3000'), $scission]);

        self::assertSame(['2022-01-03' => '60', self::JOUR => '60', '2024-04-02' => '30'], self::quantites($origine));
        self::assertSame(0, $origine->nombreEvenementsDeTitres);
        self::assertSame([self::JOUR => '12'], self::quantites($chaines->operationsLigne($this->delta, [])));
    }

    #[TestDox('RG-255 / RG-231 — Effet postérieur déjà saisi sur le titre reçu : nombre recalculé en proportion et signalé')]
    public function testRG255EffetPosterieurRecalcule(): void
    {
        $regroupement = F::operation($this->delta, TypeOperation::Regroupement, '2024-03-01', null, null);
        $chaines = new ChainesDeTitres(
            [EffetTitres::deLEvenement($regroupement, null, F::nombre('10'), F::nombre('5'))],
            [$this->recues($this->scission($this->gamma), $this->delta, '12')],
        );

        $ligne = $chaines->operationsLigne($this->delta, [F::achat($this->delta, '2023-01-02', '10', '-100'), $regroupement]);

        self::assertSame('11', array_last(self::quantites($ligne)));
        self::assertCount(1, $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-255 / RG-231 — Rattachement postérieur déjà saisi sur le titre reçu : nombre recalculé en proportion et signalé')]
    public function testRG255RattachementPosterieurRecalcule(): void
    {
        $nouveau = F::ligne('Delta NV', 'NL0000000004');
        $chaines = new ChainesDeTitres(
            [EffetTitres::rattachement($this->delta, $nouveau, new \DateTimeImmutable('2024-04-02'), F::nombre('10'), F::nombre('5'))],
            [$this->recues($this->scission($this->gamma), $this->delta, '12')],
        );

        $ligne = $chaines->operationsLigne($nouveau, [F::achat($this->delta, '2023-01-02', '10', '-100')]);

        self::assertSame('11', array_last(self::quantites($ligne)));
        self::assertCount(1, $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-255 / RG-231 — Quantité du titre d\'origine modifiée ensuite : le nombre reçu ne change pas, rien à vérifier')]
    public function testRG255OrigineModifiee(): void
    {
        $scission = $this->scission($this->gamma);
        $chaines = new ChainesDeTitres([], [$this->recues($scission, $this->delta, '12')]);
        $chaines->operationsLigne($this->gamma, [F::achat($this->gamma, '2022-01-03', '60', '-3000'), F::achat($this->gamma, '2022-02-03', '500', '-9000'), $scission]);

        $ligne = $chaines->operationsLigne($this->delta, []);

        self::assertSame([self::JOUR => '12'], self::quantites($ligne));
        self::assertSame([], $ligne->saisiesAVerifier());
    }

    #[TestDox('RG-255 / RG-95 — Opérations du titre d\'origine toutes exclues, sauf la scission : les actions reçues restent comptées')]
    public function testRG255OrigineExclue(): void
    {
        $scission = $this->scission($this->gamma);
        $chaines = new ChainesDeTitres([], [$this->recues($scission, $this->delta, '12')]);
        $chaines->operationsLigne($this->gamma, [F::exclue(F::achat($this->gamma, '2022-01-03', '60', '-3000')), $scission]);

        self::assertSame([self::JOUR => '12'], self::quantites($chaines->operationsLigne($this->delta, [])));
    }

    #[TestDox('RG-255 / RG-95 — Actions reçues d\'un événement exclu : ignorées comme lui, sur la ligne du titre reçu comme sur celle de l\'événement')]
    public function testRG255EvenementExclu(): void
    {
        $scission = F::exclue($this->scission($this->gamma));
        $chaines = new ChainesDeTitres([], [$this->recues($scission, $this->delta, '12')]);

        self::assertSame([], self::quantites($chaines->operationsLigne($this->delta, [])));
        self::assertSame(0, $chaines->operationsLigne($this->gamma, [$scission])->nombreEvenementsDeTitres);
    }

    #[TestDox('RG-255 / RG-234 — La quantité d\'avant une saisie compte les actions reçues auparavant')]
    public function testRG255QuantiteAvantUneSaisie(): void
    {
        $achat = F::achat($this->delta, '2023-01-02', '10', '-100');
        $chaines = new ChainesDeTitres([], [$this->recues($this->scission($this->gamma), $this->delta, '12')]);
        $provisoire = EffetTitres::provisoire($this->delta, null, null, new \DateTimeImmutable('2024-03-01'));

        $effets = $chaines->avec($provisoire)->operationsLigne($this->delta, [$achat])->parcours->effets;

        self::assertSame('22', Decimal::compact($effets[0]->avant));
    }

    /**
     * RG-223 : événements de Gamma [type, état] ; nombre d'événements en attente.
     *
     * @return iterable<string, array{list<array{TypeOperation, string}>, int}>
     */
    public static function evenementsEnAttente(): iterable
    {
        yield 'RG-223 — scission sans saisie : en attente' => [[[TypeOperation::Scission, '']], 1];
        yield 'RG-223 — actions reçues saisies : plus en attente' => [[[TypeOperation::Scission, 'reçues']], 0];
        yield 'RG-223 — deux lignes, une seule saisie' => [[[TypeOperation::Scission, 'reçues'], [TypeOperation::Scission, '']], 1];
        yield 'RG-223 — saisie et marque « traité »' => [[[TypeOperation::Scission, 'reçues'], [TypeOperation::Scission, 'traité']], 0];
        yield 'RG-223 — saisie annulée : de nouveau en attente' => [[[TypeOperation::Scission, ''], [TypeOperation::PlaceBoursiere, 'traité']], 1];
    }

    /**
     * @param list<array{TypeOperation, string}> $definitions
     */
    #[TestDox('RG-223 — Événement en attente')]
    #[DataProvider('evenementsEnAttente')]
    public function testRG223EnAttente(array $definitions, int $enAttente): void
    {
        $operations = $receptions = [];
        foreach ($definitions as [$type, $etat]) {
            $operation = F::operation($this->gamma, $type, self::JOUR, null, null);
            $operations[] = 'traité' === $etat ? F::traite($operation) : $operation;
            if ('reçues' === $etat) {
                $receptions[] = $this->recues($operation, $this->delta, '12');
            }
        }

        self::assertSame($enAttente, new ChainesDeTitres([], $receptions)->operationsLigne($this->gamma, $operations)->nombreEvenementsDeTitres);
    }

    private function scission(Ligne $titre, string $date = self::JOUR): Operation
    {
        return F::operation($titre, TypeOperation::Scission, $date, null, null);
    }

    private function recues(Operation $evenement, Ligne $titre, string $nombre): ActionsRecues
    {
        return new ActionsRecues($evenement, $titre, F::nombre($nombre));
    }

    /**
     * @param list<Operation>     $operations
     * @param list<ActionsRecues> $receptions
     */
    private function titreRecu(array $operations, array $receptions): OperationsLigne
    {
        return new ChainesDeTitres([], $receptions)->operationsLigne($this->delta, $operations);
    }

    /**
     * @param list<array{string, string, string}> $definitions
     *
     * @return list<Operation>
     */
    private function operations(Ligne $titre, array $definitions): array
    {
        usort($definitions, static fn (array $a, array $b): int => $a[1] <=> $b[1]);

        return array_map(static fn (array $d): Operation => match ($d[0]) {
            'achat' => F::achat($titre, $d[1], $d[2], '-10'),
            'vente' => F::vente($titre, $d[1], $d[2], '10'),
            default => F::division($titre, $d[1], $d[2]),
        }, $definitions);
    }

    /**
     * @return array<string, string>
     */
    private static function quantites(OperationsLigne $ligne): array
    {
        return array_map(Decimal::compact(...), $ligne->parcours->quantitesParJour());
    }

    /**
     * @return list<array{string, ?string}>
     */
    private static function periodes(OperationsLigne $ligne): array
    {
        return array_map(
            static fn (PeriodeDetention $p): array => [$p->debut->format('Y-m-d'), $p->fin?->format('Y-m-d')],
            PeriodesDetention::depuis($ligne->parcours)->periodes,
        );
    }
}
