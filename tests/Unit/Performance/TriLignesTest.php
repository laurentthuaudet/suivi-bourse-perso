<?php

declare(strict_types=1);

namespace App\Tests\Unit\Performance;

use App\Performance\ColonneTri;
use App\Performance\PerformanceLigne;
use App\Performance\SensTri;
use App\Performance\TriLignes;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class TriLignesTest extends TestCase
{
    // RG-69 — Tri par colonne

    #[TestDox('RG-69 — Premier sens : « Instrument » de A à Z, les six colonnes chiffrées du plus grand au plus petit')]
    public function testRG69PremierSens(): void
    {
        foreach (ColonneTri::cases() as $colonne) {
            self::assertSame(ColonneTri::Instrument === $colonne ? SensTri::Croissant : SensTri::Decroissant, $colonne->premierSens(), $colonne->value);
        }
    }

    #[TestDox('RG-72 — Phrase annoncée après un tri : « Instrument » alphabétique, colonnes chiffrées de la plus grande valeur à la plus petite, et inversement')]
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
        yield 'RG-69 — Quantité détenue décroissante' => [ColonneTri::Quantite, SensTri::Decroissant, ['NVIDIA', 'Danone', 'LVMH', 'Sanofi']];
        yield 'RG-69 — Total investi décroissant' => [ColonneTri::TotalInvesti, SensTri::Decroissant, ['Sanofi', 'LVMH', 'NVIDIA', 'Danone']];
        yield 'RG-69 — Total perçu décroissant' => [ColonneTri::TotalPercu, SensTri::Decroissant, ['Sanofi', 'Danone', 'LVMH', 'NVIDIA']];
        yield 'RG-69 — Valeur actuelle décroissante' => [ColonneTri::ValeurActuelle, SensTri::Decroissant, ['LVMH', 'Danone', 'NVIDIA', 'Sanofi']];
        yield 'RG-69 — Performance annualisée décroissante' => [ColonneTri::Performance, SensTri::Decroissant, ['Danone', 'Sanofi', 'LVMH', 'NVIDIA']];
    }

    #[TestDox('RG-69 — Instrument : sans distinction de casse ni d\'accents, « éco » entre « Danone » et « Faurecia »')]
    public function testRG69InstrumentSansCasseNiAccents(): void
    {
        $lignes = [self::ligne('Faurecia', 'FR3'), self::ligne('zèbre', 'FR5'), self::ligne('éco', 'FR2'), self::ligne('Danone', 'FR1'), self::ligne('abeille', 'FR4')];

        self::assertSame(['abeille', 'Danone', 'éco', 'Faurecia', 'zèbre'], self::noms(TriLignes::trier($lignes, ColonneTri::Instrument, SensTri::Croissant)));
    }

    #[TestDox('RG-69 — Quantité : « 5 (division à renseigner) » comme 5, négative à sa valeur, soldées à 0 départagées par nom')]
    public function testRG69Quantite(): void
    {
        $lignes = [
            self::ligne('Zéro B', 'FR1', quantite: '0'),
            self::ligne('Négative', 'FR2', quantite: '-3'),
            self::ligne('Cinq', 'FR3', quantite: '5', divisionARenseigner: true),
            self::ligne('Zéro A', 'FR4', quantite: '0'),
            self::ligne('Dix', 'FR5', quantite: '10'),
        ];

        self::assertSame(['Dix', 'Cinq', 'Zéro A', 'Zéro B', 'Négative'], self::noms(TriLignes::trier($lignes, ColonneTri::Quantite, SensTri::Decroissant)));
        self::assertSame(['Négative', 'Zéro A', 'Zéro B', 'Cinq', 'Dix'], self::noms(TriLignes::trier($lignes, ColonneTri::Quantite, SensTri::Croissant)));
    }

    #[TestDox('RG-69 — Total perçu à « 0,00 € » : trié comme zéro, pas comme une valeur absente')]
    public function testRG69TotalPercuZero(): void
    {
        $lignes = [self::ligne('Dix', 'FR1', percu: '10'), self::ligne('Zéro', 'FR2', percu: '0.00'), self::ligne('Vingt', 'FR3', percu: '20')];

        self::assertSame(['Zéro', 'Dix', 'Vingt'], self::noms(TriLignes::trier($lignes, ColonneTri::TotalPercu, SensTri::Croissant)));
    }

    #[TestDox('RG-69 — Gains et performances négatifs : triés à leur valeur, sous zéro')]
    public function testRG69NegatifsSousZero(): void
    {
        $lignes = [
            self::ligne('Zéro', 'FR1', gain: '0', performance: 0.0),
            self::ligne('Grosse perte', 'FR2', gain: '-500', performance: -0.30),
            self::ligne('Gain', 'FR3', gain: '397.30', performance: 0.12),
            self::ligne('Petite perte', 'FR4', gain: '-1', performance: -0.01),
        ];

        self::assertSame(['Grosse perte', 'Petite perte', 'Zéro', 'Gain'], self::noms(TriLignes::trier($lignes, ColonneTri::Gain, SensTri::Croissant)));
        self::assertSame(['Grosse perte', 'Petite perte', 'Zéro', 'Gain'], self::noms(TriLignes::trier($lignes, ColonneTri::Performance, SensTri::Croissant)));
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
            self::ligne('Charlie', 'FR3', investi: '100.004', percu: '5.001', valeur: '10.004', gain: '10.004', performance: 0.100004),
            self::ligne('Alpha', 'FR9', investi: '100.001', percu: '5.004', valeur: '10.001', gain: '10.001', performance: 0.100001),
            self::ligne('Alpha', 'FR2', investi: '100.002', percu: '5.002', valeur: '10.002', gain: '10.002', performance: 0.100002),
            self::ligne('Bravo', 'FR5', investi: '100.003', percu: '5.003', valeur: '10.003', gain: '10.003', performance: 0.100003),
        ];

        self::assertSame($attendu, self::isins(TriLignes::trier($lignes, $colonne, $sens)));
    }

    /**
     * @return iterable<string, array{ColonneTri, SensTri, list<string>}>
     */
    public static function egalitesArrondies(): iterable
    {
        foreach ([ColonneTri::TotalInvesti, ColonneTri::TotalPercu, ColonneTri::ValeurActuelle, ColonneTri::Gain, ColonneTri::Performance] as $colonne) {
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
            self::ligne('Charlie', 'FR3', investi: '100.004', percu: '5.001', valeur: '10.004', gain: '10.004', performance: 0.100004),
            self::ligne('Alpha', 'FR9', investi: '100.001', percu: '5.004', valeur: '10.001', gain: '10.001', performance: 0.100001),
            self::ligne('éco', 'FR2', investi: '100.002', percu: '5.002', valeur: '10.002', gain: '10.002', performance: 0.100002),
            self::ligne('ECO', 'FR5', investi: '100.003', percu: '5.003', valeur: '10.003', gain: '10.003', performance: 0.100003),
        ]];
        yield 'RG-69 — une seule ligne' => [[self::ligne('Seule', 'FR1')]];
    }

    /**
     * @return list<PerformanceLigne>
     */
    private static function portefeuille(): array
    {
        return [
            self::ligne('LVMH', 'FR0000121014', quantite: '2', investi: '1300', percu: '0', valeur: '793.50', gain: '-506.50', performance: -0.20),
            self::ligne('Sanofi', 'FR0000120578', quantite: '0', investi: '2400', percu: '2797.30', gain: '397.30', performance: 0.05),
            self::ligne('Danone', 'FR0000120644', quantite: '3', investi: '100', percu: '5', valeur: '115', gain: '20', performance: 0.10),
            self::ligne('NVIDIA', 'US67066G1040', quantite: '7', investi: '500', percu: '0', valeur: null, gain: null, performance: null),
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
            self::ligne('Soldée B', 'FR6', quantite: '0'),
            self::ligne('Absent B', 'FR4', quantite: '1', valeur: null),
            self::ligne('Haut', 'FR1', quantite: '1', valeur: '200', gain: '50', performance: 0.30),
            self::ligne('Soldée A', 'FR5', quantite: '0'),
            self::ligne('Absent A', 'FR3', quantite: '1', valeur: null),
            self::ligne('Bas', 'FR2', quantite: '1', valeur: '100', gain: '-5', performance: -0.05),
        ];
    }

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
            fluxOperations: [],
        );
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
