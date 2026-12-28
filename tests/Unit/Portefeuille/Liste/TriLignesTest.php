<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Liste\ColonneTri;
use App\Portefeuille\Liste\SensTri;
use App\Portefeuille\Liste\TriLignes;
use App\Portefeuille\Performance\IndicateursListe;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class TriLignesTest extends TestCase
{
    // RG-69 — Tri par colonne

    #[TestDox('RG-69 — Premier sens : « Instrument » de A à Z, les huit autres colonnes du plus grand au plus petit')]
    public function testRG69PremierSens(): void
    {
        foreach (ColonneTri::cases() as $colonne) {
            self::assertSame(ColonneTri::Instrument === $colonne ? SensTri::Croissant : SensTri::Decroissant, $colonne->premierSens(), $colonne->value);
        }
    }

    #[TestDox('RG-72 / RG-110 — Phrase annoncée après un tri : « Instrument » alphabétique, « Statut » par quantité, les autres colonnes de la plus grande valeur à la plus petite, et inversement')]
    public function testRG72AnnoncesTri(): void
    {
        self::assertSame([
            'asc' => 'Lignes triées par « Instrument », dans l\'ordre alphabétique.',
            'desc' => 'Lignes triées par « Instrument », dans l\'ordre alphabétique inverse.',
        ], ColonneTri::Instrument->annoncesTri());
        self::assertSame([
            'desc' => 'Lignes triées par « Performance annualisée », de la plus grande valeur à la plus petite.',
            'asc' => 'Lignes triées par « Performance annualisée », de la plus petite valeur à la plus grande.',
        ], ColonneTri::Performance->annoncesTri());
        self::assertSame([
            'desc' => 'Lignes triées par « Statut », de la plus grande quantité à la plus petite.',
            'asc' => 'Lignes triées par « Statut », de la plus petite quantité à la plus grande.',
        ], ColonneTri::Statut->annoncesTri());
    }

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('triParColonne')]
    #[TestDox('RG-69 — Tri sur la vraie valeur de chaque colonne, détenues et soldées mêlées')]
    public function testRG69TriParColonne(ColonneTri $colonne, SensTri $sens, array $attendu): void
    {
        self::assertSame($attendu, self::noms(TriLignes::trier(self::portefeuille(), $colonne, $sens)));
    }

    /**
     * Soldée à +397,30 € (Sanofi), détenue à -506,50 € (LVMH), détenue à +20,00 € (Danone), détenue sans cours (NVIDIA).
     *
     * @return iterable<string, array{ColonneTri, SensTri, list<string>}>
     */
    public static function triParColonne(): iterable
    {
        yield 'RG-69 — Gain décroissant : Sanofi (soldée) avant LVMH (détenue)' => [ColonneTri::Gain, SensTri::Decroissant, ['Sanofi', 'Danone', 'LVMH', 'NVIDIA']];
        yield 'RG-69 — Gain croissant (inversion du sens)' => [ColonneTri::Gain, SensTri::Croissant, ['LVMH', 'Danone', 'Sanofi', 'NVIDIA']];
        yield 'RG-69 — Instrument de A à Z' => [ColonneTri::Instrument, SensTri::Croissant, ['Danone', 'LVMH', 'NVIDIA', 'Sanofi']];
        yield 'RG-69 — Instrument de Z à A' => [ColonneTri::Instrument, SensTri::Decroissant, ['Sanofi', 'NVIDIA', 'LVMH', 'Danone']];
        yield 'RG-110 — Statut décroissant : détenues par quantité, puis soldée' => [ColonneTri::Statut, SensTri::Decroissant, ['NVIDIA', 'Danone', 'LVMH', 'Sanofi']];
        yield 'RG-110 — Statut croissant : soldée d\'abord (nouveau clic)' => [ColonneTri::Statut, SensTri::Croissant, ['Sanofi', 'LVMH', 'Danone', 'NVIDIA']];
        yield 'RG-69 — Total investi décroissant' => [ColonneTri::TotalInvesti, SensTri::Decroissant, ['Sanofi', 'LVMH', 'NVIDIA', 'Danone']];
        yield 'RG-85 — Rendement total décroissant : « — » en dernier' => [ColonneTri::RendementTotal, SensTri::Decroissant, ['Danone', 'Sanofi', 'LVMH', 'NVIDIA']];
        yield 'RG-85 — Rendement total croissant : « — » en dernier aussi' => [ColonneTri::RendementTotal, SensTri::Croissant, ['LVMH', 'Sanofi', 'Danone', 'NVIDIA']];
        yield 'RG-111 — Durée de détention décroissante : « — » en dernier' => [ColonneTri::Duree, SensTri::Decroissant, ['Sanofi', 'LVMH', 'Danone', 'NVIDIA']];
        yield 'RG-112 — Écart avec le CW8 décroissant : « — » en dernier' => [ColonneTri::EcartCw8, SensTri::Decroissant, ['Sanofi', 'Danone', 'LVMH', 'NVIDIA']];
        yield 'RG-112 — Écart avec le CW8 croissant : « — » en dernier aussi' => [ColonneTri::EcartCw8, SensTri::Croissant, ['LVMH', 'Danone', 'Sanofi', 'NVIDIA']];
        yield 'RG-69 — Valeur actuelle décroissante' => [ColonneTri::ValeurActuelle, SensTri::Decroissant, ['LVMH', 'Danone', 'NVIDIA', 'Sanofi']];
        yield 'RG-69 — Performance annualisée décroissante' => [ColonneTri::Performance, SensTri::Decroissant, ['Danone', 'Sanofi', 'LVMH', 'NVIDIA']];
    }

    #[TestDox('RG-69 — Instrument : sans distinction de casse ni d\'accents, « éco » entre « Danone » et « Faurecia »')]
    public function testRG69InstrumentSansCasseNiAccents(): void
    {
        $lignes = [self::ligne('Faurecia', 'FR3'), self::ligne('zèbre', 'FR5'), self::ligne('éco', 'FR2'), self::ligne('Danone', 'FR1'), self::ligne('abeille', 'FR4')];

        self::assertSame(['abeille', 'Danone', 'éco', 'Faurecia', 'zèbre'], self::noms(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Croissant)));
    }

    #[TestDox('RG-110 — Statut : « 5 (division à renseigner) » trié sur 5, quantité négative comme une ligne soldée (0), soldées départagées par nom')]
    public function testRG110Statut(): void
    {
        $lignes = [
            self::ligne('Zéro B', 'FR1', quantite: '0'),
            self::ligne('Négative', 'FR2', quantite: '-3'),
            self::ligne('Cinq', 'FR3', quantite: '5', divisionARenseigner: true),
            self::ligne('Zéro A', 'FR4', quantite: '0'),
            self::ligne('Dix', 'FR5', quantite: '10'),
            self::ligne('Cinq bis', 'FR6', quantite: '5'),
        ];

        self::assertSame(['Dix', 'Cinq', 'Cinq bis', 'Négative', 'Zéro A', 'Zéro B'], self::noms(TriLignes::trier($lignes, ColonneTri::Statut, SensTri::Decroissant)));
        self::assertSame(['Négative', 'Zéro A', 'Zéro B', 'Cinq', 'Cinq bis', 'Dix'], self::noms(TriLignes::trier($lignes, ColonneTri::Statut, SensTri::Croissant)));
    }

    #[TestDox('RG-110 — Égalités de quantité : départagées par nom puis code ISIN, dans l\'ordre alphabétique quel que soit le sens')]
    public function testRG110EgalitesDeQuantite(): void
    {
        $lignes = [self::ligne('Même', 'FR2', quantite: '4'), self::ligne('Autre', 'FR9', quantite: '4'), self::ligne('Même', 'FR1', quantite: '4')];

        self::assertSame(['FR9', 'FR1', 'FR2'], self::isins(TriLignes::trier($lignes, ColonneTri::Statut, SensTri::Decroissant)));
        self::assertSame(['FR9', 'FR1', 'FR2'], self::isins(TriLignes::trier($lignes, ColonneTri::Statut, SensTri::Croissant)));
    }

    #[TestDox('RG-69 / RG-112 — Gains, performances et écarts négatifs : triés à leur valeur, sous zéro')]
    public function testRG69NegatifsSousZero(): void
    {
        $lignes = [
            self::ligne('Zéro', 'FR1', gain: '0', performance: 0.0, ecart: 0.0),
            self::ligne('Grosse perte', 'FR2', gain: '-500', performance: -0.30, ecart: -106.0),
            self::ligne('Gain', 'FR3', gain: '397.30', performance: 0.12, ecart: 30.3),
            self::ligne('Petite perte', 'FR4', gain: '-1', performance: -0.01, ecart: -0.4),
        ];

        self::assertSame(['Grosse perte', 'Petite perte', 'Zéro', 'Gain'], self::noms(TriLignes::trier($lignes, ColonneTri::Gain, SensTri::Croissant)));
        self::assertSame(['Grosse perte', 'Petite perte', 'Zéro', 'Gain'], self::noms(TriLignes::trier($lignes, ColonneTri::Performance, SensTri::Croissant)));
        self::assertSame(['Grosse perte', 'Petite perte', 'Zéro', 'Gain'], self::noms(TriLignes::trier($lignes, ColonneTri::EcartCw8, SensTri::Croissant)));
    }

    #[TestDox('RG-69 — Une seule ligne : le tri n\'a aucun effet visible')]
    public function testRG69UneSeuleLigne(): void
    {
        foreach (ColonneTri::cases() as $colonne) {
            self::assertSame(['Seule'], self::noms(TriLignes::trier([self::ligne('Seule', 'FR1')], $colonne, SensTri::Decroissant)));
        }
    }

    // RG-70 — Valeurs absentes et égalités

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('valeursAbsentes')]
    #[TestDox('RG-70 — « — » après les valeurs puis les cases vides, dans les deux sens')]
    public function testRG70ValeursAbsentes(ColonneTri $colonne, SensTri $sens, array $attendu): void
    {
        self::assertSame($attendu, self::noms(TriLignes::trier(self::absents(), $colonne, $sens)));
    }

    /**
     * @return iterable<string, array{ColonneTri, SensTri, list<string>}>
     */
    public static function valeursAbsentes(): iterable
    {
        yield 'RG-70 — Performance croissante : NVIDIA « — » en dernier' => [ColonneTri::Performance, SensTri::Croissant, ['Bas', 'Haut', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-70 — Performance décroissante : « — » en dernier aussi' => [ColonneTri::Performance, SensTri::Decroissant, ['Haut', 'Bas', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-70 — Gain croissant' => [ColonneTri::Gain, SensTri::Croissant, ['Bas', 'Haut', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-70 — Gain décroissant' => [ColonneTri::Gain, SensTri::Decroissant, ['Haut', 'Bas', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-70 — Valeur actuelle croissante : « — » puis case vide (soldée)' => [ColonneTri::ValeurActuelle, SensTri::Croissant, ['Bas', 'Haut', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-85 — Rendement total croissant : « — » puis soldées sans investissement' => [ColonneTri::RendementTotal, SensTri::Croissant, ['Bas', 'Haut', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-112 — Écart croissant : « — » en dernier' => [ColonneTri::EcartCw8, SensTri::Croissant, ['Bas', 'Haut', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-112 — Écart décroissant : « — » en dernier aussi' => [ColonneTri::EcartCw8, SensTri::Decroissant, ['Haut', 'Bas', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
        yield 'RG-70 — Valeur actuelle décroissante : même fin de liste' => [ColonneTri::ValeurActuelle, SensTri::Decroissant, ['Haut', 'Bas', 'Absent A', 'Absent B', 'Soldée A', 'Soldée B']];
    }

    /**
     * @param list<string> $attendu
     */
    #[DataProvider('egalitesArrondies')]
    #[TestDox('RG-70 — Valeurs égales une fois arrondies comme affichées : départagées par nom puis ISIN, dans l\'ordre alphabétique quel que soit le sens')]
    public function testRG70EgalitesArrondies(ColonneTri $colonne, SensTri $sens, array $attendu): void
    {
        $lignes = [
            self::ligne('Charlie', 'FR3', investi: '100.004', valeur: '10.004', gain: '10.004', performance: 0.100004, ecart: 3.04, jours: 243),
            self::ligne('Alpha', 'FR9', investi: '100.001', valeur: '10.001', gain: '10.001', performance: 0.100001, ecart: 3.01, jours: 240),
            self::ligne('Alpha', 'FR2', investi: '100.002', valeur: '10.002', gain: '10.002', performance: 0.100002, ecart: 3.02, jours: 241),
            self::ligne('Bravo', 'FR5', investi: '100.003', valeur: '10.003', gain: '10.003', performance: 0.100003, ecart: 3.03, jours: 242),
        ];

        self::assertSame($attendu, self::isins(TriLignes::trier($lignes, $colonne, $sens)));
    }

    /**
     * @return iterable<string, array{ColonneTri, SensTri, list<string>}>
     */
    public static function egalitesArrondies(): iterable
    {
        foreach ([ColonneTri::TotalInvesti, ColonneTri::ValeurActuelle, ColonneTri::Gain, ColonneTri::RendementTotal, ColonneTri::Duree, ColonneTri::Performance, ColonneTri::EcartCw8] as $colonne) {
            yield 'RG-70 — '.$colonne->value.' décroissant' => [$colonne, SensTri::Decroissant, ['FR2', 'FR9', 'FR5', 'FR3']];
            yield 'RG-70 — '.$colonne->value.' croissant' => [$colonne, SensTri::Croissant, ['FR2', 'FR9', 'FR5', 'FR3']];
        }
    }

    #[TestDox('RG-70 — Deux lignes de même nom : départagées par ISIN en tri par « Instrument », dans les deux sens')]
    public function testRG70MemeNom(): void
    {
        $lignes = [self::ligne('Même nom', 'FR2'), self::ligne('Autre', 'FR7'), self::ligne('Même nom', 'FR1')];

        self::assertSame(['FR7', 'FR1', 'FR2'], self::isins(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Croissant)));
        self::assertSame(['FR1', 'FR2', 'FR7'], self::isins(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Decroissant)));
    }

    #[TestDox('RG-69 / RG-70 — Noms qui ne diffèrent que par la casse ou un accent : égaux, départagés par ISIN (tri « Instrument » et égalité de valeur)')]
    public function testRG70NomsEgauxACasseEtAccentPres(): void
    {
        $lignes = [self::ligne('eco', 'FR3', gain: '5'), self::ligne('Éco', 'FR1', gain: '5'), self::ligne('ECO', 'FR2', gain: '5')];

        self::assertSame(['FR1', 'FR2', 'FR3'], self::isins(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Croissant)));
        self::assertSame(['FR1', 'FR2', 'FR3'], self::isins(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Decroissant)));
        self::assertSame(['FR1', 'FR2', 'FR3'], self::isins(TriLignes::trier($lignes, ColonneTri::Gain, SensTri::Decroissant)));
    }

    #[TestDox('RG-70 — Plusieurs « — » ou plusieurs cases vides : départagés par nom puis ISIN')]
    public function testRG70PlusieursAbsents(): void
    {
        $lignes = [
            self::ligne('Zèbre', 'FR1', valeur: null, quantite: '1'),
            self::ligne('Zèbre', 'FR0', valeur: null, quantite: '1'),
            self::ligne('Abeille', 'FR9', valeur: null, quantite: '1'),
            self::ligne('Soldée Z', 'FR5', quantite: '0'),
            self::ligne('Soldée A', 'FR6', quantite: '0'),
        ];

        self::assertSame(['FR9', 'FR0', 'FR1', 'FR6', 'FR5'], self::isins(TriLignes::trier($lignes, ColonneTri::ValeurActuelle, SensTri::Decroissant)));
    }

    // RG-69 / RG-70 — Positions fournies au navigateur

    /**
     * @param list<PerformanceLigne> $lignes
     */
    #[DataProvider('jeuxDeLignes')]
    #[TestDox('RG-69 / RG-70 — Trier sur les positions de chaque colonne et de chaque sens donne l\'ordre du serveur (« — », cases vides et égalités compris)')]
    public function testRG69RG70PositionsDonnentLOrdreDuServeur(array $lignes): void
    {
        $positions = TriLignes::positions($lignes);

        self::assertCount(\count($lignes), $positions);
        foreach (ColonneTri::cases() as $colonne) {
            foreach (SensTri::cases() as $sens) {
                $cle = $colonne->value.'-'.$sens->value;
                $parPosition = [];
                foreach ($lignes as $indice => $ligne) {
                    $parPosition[$positions[$indice][$cle]] = $ligne;
                }
                ksort($parPosition);

                self::assertSame(range(0, \count($lignes) - 1), array_keys($parPosition), 'Positions toutes différentes : '.$cle);
                self::assertSame(self::isins(TriLignes::trier($lignes, $colonne, $sens)), self::isins(array_values($parPosition)), $cle);
            }
        }
    }

    /**
     * @return iterable<string, array{list<PerformanceLigne>}>
     */
    public static function jeuxDeLignes(): iterable
    {
        yield 'RG-69 — portefeuille complet' => [self::portefeuille()];
        yield 'RG-70 — « — », cases vides et lignes soldées' => [self::absents()];
        yield 'RG-70 — valeurs égales une fois arrondies, noms égaux à la casse et à l\'accent près' => [[
            self::ligne('Charlie', 'FR3', investi: '100.004', valeur: '10.004', gain: '10.004', performance: 0.100004, ecart: 3.04, jours: 243),
            self::ligne('Alpha', 'FR9', investi: '100.001', valeur: '10.001', gain: '10.001', performance: 0.100001, ecart: 3.01, jours: 240),
            self::ligne('éco', 'FR2', investi: '100.002', valeur: '10.002', gain: '10.002', performance: 0.100002, ecart: 3.02, jours: 241),
            self::ligne('ECO', 'FR5', investi: '100.003', valeur: '10.003', gain: '10.003', performance: 0.100003, ecart: 3.03, jours: 242),
        ]];
        yield 'RG-69 — une seule ligne' => [[self::ligne('Seule', 'FR1')]];
    }

    /**
     * @return list<PerformanceLigne>
     */
    private static function portefeuille(): array
    {
        return [
            self::ligne('LVMH', 'FR0000121014', quantite: '2', investi: '1300', valeur: '793.50', gain: '-506.50', performance: -0.20, ecart: -5.0, jours: 100),
            self::ligne('Sanofi', 'FR0000120578', quantite: '0', investi: '2400', percu: '2797.30', gain: '397.30', performance: 0.05, ecart: 12.3, jours: 400),
            self::ligne('Danone', 'FR0000120644', quantite: '3', investi: '100', percu: '5', valeur: '115', gain: '20', performance: 0.10, ecart: 0.4, jours: 10),
            self::ligne('NVIDIA', 'US67066G1040', quantite: '7', investi: '500', valeur: null, gain: null, performance: null, periodes: 'division'),
        ];
    }

    /**
     * Deux « — » (Absent A, B), deux soldées (case vide en valeur actuelle, « — » en gain et performance ici) et deux lignes valorisées.
     *
     * @return list<PerformanceLigne>
     */
    private static function absents(): array
    {
        return [
            self::ligne('Soldée B', 'FR6', quantite: '0', periodes: 'aucune'),
            self::ligne('Absent B', 'FR4', quantite: '1', valeur: null, periodes: 'division'),
            self::ligne('Haut', 'FR1', quantite: '1', investi: '100', valeur: '200', gain: '50', performance: 0.30, ecart: 4.0),
            self::ligne('Soldée A', 'FR5', quantite: '0', periodes: 'aucune'),
            self::ligne('Absent A', 'FR3', quantite: '1', valeur: null, periodes: 'division'),
            self::ligne('Bas', 'FR2', quantite: '1', investi: '100', valeur: '100', gain: '-5', performance: -0.05, ecart: -2.0),
        ];
    }

    /**
     * @param 'aucune'|'une'|'division' $periodes périodes de détention : aucune (case vide), une, ou division sans ratio (« — »)
     */
    private static function ligne(
        string $nom,
        string $isin,
        string $quantite = '1',
        string $investi = '0',
        string $percu = '0',
        ?string $valeur = null,
        ?string $gain = null,
        ?float $performance = null,
        bool $divisionARenseigner = false,
        ?float $ecart = null,
        int $jours = 0,
        string $periodes = 'une',
    ): PerformanceLigne {
        return new PerformanceLigne(
            ligne: F::ligne($nom, $isin),
            quantite: F::nombre($quantite),
            divisionARenseigner: $divisionARenseigner,
            totalInvesti: F::nombre($investi),
            totalPercu: F::nombre($percu),
            valeurActuelle: null === $valeur ? null : F::nombre($valeur),
            dateValeurActuelle: null,
            coursDu: null,
            performance: $performance,
            moinsDUnAn: false,
            gain: null === $gain ? null : F::nombre($gain),
            flux: [],
            nombreExclues: 0,
            nombreEvenementsDeTitres: 0,
            fluxOperations: [],
            periodes: self::periodes($periodes),
            indicateursListe: new IndicateursListe($jours, $ecart),
        );
    }

    /**
     * @param 'aucune'|'une'|'division' $type aucune période (case vide), une période, ou division sans ratio (« — »)
     */
    private static function periodes(string $type): PeriodesDetention
    {
        $ligne = F::ligne();

        return PeriodesDetention::depuis(ParcoursQuantites::parcourir(match ($type) {
            'aucune' => [],
            'une' => [F::achat($ligne, '2025-01-01', '1', '-100')],
            'division' => [F::achat($ligne, '2025-01-01', '1', '-100'), F::division($ligne, '2025-02-01', null)],
        }));
    }

    /**
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<string>
     */
    private static function noms(array $lignes): array
    {
        return array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, $lignes);
    }

    /**
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<string>
     */
    private static function isins(array $lignes): array
    {
        return array_map(static fn (PerformanceLigne $l): string => $l->ligne->isin, $lignes);
    }
}
