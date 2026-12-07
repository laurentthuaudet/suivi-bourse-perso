<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\ComparaisonCw8;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\ResultatCw8;
use App\Portefeuille\Performance\SerieCw8;
use App\Portefeuille\Performance\Xirr;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ComparaisonCw8Test extends TestCase
{
    private const float DELTA = 1e-9;

    // RG-101 — Placement CW8 à flux identiques

    #[TestDox('RG-101 — Achat de 1 000 € à 500 € puis dividende de 60 € à 600 € : 2 parts puis 1,9 part, valorisées à la date de la valeur actuelle')]
    public function testRG101AchatPuisDividende(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '600', '2025-12-31');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-02', '2', '-1000'), F::dividende($ligne, '2025-06-02', '60')]);
        $serie = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '600', '2025-12-31' => '700']);

        $resultat = ComparaisonCw8::ligne($performance, $serie);

        // 2 parts après l'achat, 2 - 60 / 600 = 1,9 part après le dividende, valorisées 1,9 × 700 = 1 330 €.
        $attendu = Xirr::calculer([self::flux('2025-01-02', '-1000'), self::flux('2025-06-02', '60'), self::flux('2025-12-31', '1330')]);
        self::assertEqualsWithDelta($attendu, $resultat->performance, self::DELTA);
        self::assertNull($resultat->jourSansCours);
    }

    #[TestDox('RG-101 — Flux un samedi, un dimanche, un jour férié, ou le premier jour de la série : cours du dernier jour coté avant (ou du jour même)')]
    #[DataProvider('joursNonCotes')]
    public function testRG101JourNonCote(string $jourDuFlux, string $jourDeValeur, string $jourCotePrecedent): void
    {
        // Le cours du dernier jour coté avant vaut 100 et celui du lendemain 300 : un mauvais choix de jour change la performance.
        $suivant = new \DateTimeImmutable($jourDuFlux)->modify('+1 weekday')->format('Y-m-d');
        $serie = F::serieCw8([$jourCotePrecedent => '100', $suivant => '300', $jourDeValeur => '100']);
        $ligne = F::ligne('Fictive', 'FR0000000001', '200', $jourDeValeur);
        $performance = self::calculer($ligne, [F::achat($ligne, $jourDuFlux, '10', '-1000')]);

        $resultat = ComparaisonCw8::ligne($performance, $serie);

        self::assertEqualsWithDelta(0.0, $resultat->performance, self::DELTA);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function joursNonCotes(): iterable
    {
        yield 'samedi' => ['2025-02-01', '2026-02-02', '2025-01-31'];
        yield 'dimanche' => ['2025-02-02', '2026-02-02', '2025-01-31'];
        yield 'jour férié' => ['2025-12-25', '2026-12-25', '2025-12-24'];
        yield 'premier jour de la série' => ['2025-06-16', '2026-06-16', '2025-06-16'];
    }

    #[TestDox('RG-101 — Vente supérieure à la valeur des parts détenues : le solde de parts devient négatif et est valorisé (négatif)')]
    public function testRG101SoldeDePartsNegatif(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::vente($ligne, '2026-01-01', '10', '1500')]);
        $serie = F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']);

        $resultat = ComparaisonCw8::ligne($performance, $serie);

        // 10 parts - 1 500 / 110 = -3,63… part, soit -400 € au cours de 110 € : le même jour que la vente, 1 500 - 400 = 1 100 €.
        self::assertEqualsWithDelta(0.10, $resultat->performance, self::DELTA);
    }

    #[TestDox('RG-101 — Plusieurs flux le même jour : résultat identique quel que soit l\'ordre')]
    public function testRG101PlusieursFluxLeMemeJour(): void
    {
        $serie = F::serieCw8(['2025-03-03' => '100', '2025-09-01' => '120', '2026-03-03' => '130']);
        $resultats = [];
        foreach ([false, true] as $inverse) {
            $ligne = F::ligne('Fictive', 'FR0000000001', '50', '2026-03-03');
            $operations = [F::achat($ligne, '2025-03-03', '10', '-500'), F::achat($ligne, '2025-03-03', '5', '-300'), F::vente($ligne, '2025-03-03', '3', '200'), F::dividende($ligne, '2025-03-03', '12')];
            $resultats[] = ComparaisonCw8::ligne(self::calculer($ligne, $inverse ? array_reverse($operations) : $operations), $serie)->performance;
        }

        self::assertNotNull($resultats[0]);
        self::assertSame($resultats[0], $resultats[1]);
    }

    #[TestDox('RG-101 — Transfert entrant : traité comme un achat de son montant')]
    public function testRG101TransfertEntrant(): void
    {
        $serie = F::serieCw8(['2025-01-02' => '100', '2026-01-02' => '120']);
        $transfert = F::ligne('Fictive', 'FR0000000001', '50', '2026-01-02');
        $achat = F::ligne('Autre', 'FR0000000002', '50', '2026-01-02');

        $avecTransfert = ComparaisonCw8::ligne(self::calculer($transfert, [F::transfert($transfert, '2025-01-02', '20', '-1600')]), $serie);
        $avecAchat = ComparaisonCw8::ligne(self::calculer($achat, [F::achat($achat, '2025-01-02', '20', '-1600')]), $serie);

        self::assertEqualsWithDelta(0.20, $avecTransfert->performance, self::DELTA);
        self::assertSame($avecAchat->performance, $avecTransfert->performance);
    }

    #[TestDox('RG-101 — Division d\'actions : sans effet sur le placement CW8 (ce n\'est pas un flux)')]
    public function testRG101DivisionSansEffet(): void
    {
        $serie = F::serieCw8(['2025-01-02' => '100', '2026-01-02' => '120']);
        $sans = F::ligne('Fictive', 'FR0000000001', '50', '2026-01-02');
        $avec = F::ligne('Autre', 'FR0000000002', '50', '2026-01-02');

        $resultatSans = ComparaisonCw8::ligne(self::calculer($sans, [F::achat($sans, '2025-01-02', '10', '-1000')]), $serie);
        $resultatAvec = ComparaisonCw8::ligne(self::calculer($avec, [F::achat($avec, '2025-01-02', '10', '-1000'), F::division($avec, '2025-06-01', '10')]), $serie);

        self::assertNotNull($resultatSans->performance);
        self::assertSame($resultatSans->performance, $resultatAvec->performance);
    }

    #[TestDox('RG-101 — Parts fractionnaires : 100 € à 3 € puis valorisées à 6 € donnent exactement +100 %, sans arrondi à l\'unité')]
    public function testRG101PartsFractionnaires(): void
    {
        $ligne = F::ligne('Fictive', 'FR0000000001', '50', '2026-01-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-100')]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2025-01-01' => '3', '2026-01-01' => '6']));

        self::assertEqualsWithDelta(1.0, $resultat->performance, self::DELTA);
    }

    // RG-102 — Performance CW8 à flux identiques d'une ligne

    #[TestDox('RG-102 — Ligne détenue : achat de 1 000 € à 100 €, valeur actuelle au 01/01/2026 à 110 € : 10 %')]
    public function testRG102LigneDetenue(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '120', '2026-01-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000')]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']));

        self::assertEqualsWithDelta(0.10, $resultat->performance, self::DELTA);
        self::assertEqualsWithDelta(($performance->performance - 0.10) * 100, $resultat->ecart, self::DELTA);
    }

    #[TestDox('RG-102 — Valeur actuelle au 05/12/2026, dernier cours CW8 conservé au 04/12/2026 : parts valorisées au cours du 04/12/2026')]
    public function testRG102DernierCoursConserveAvantLaValeur(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '120', '2026-12-05');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-12-05', '10', '-1000')]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2025-12-05' => '100', '2026-12-04' => '150']));

        self::assertEqualsWithDelta(0.50, $resultat->performance, self::DELTA);
    }

    #[TestDox('RG-102 — Ligne soldée : parts restantes (positives, nulles ou négatives) valorisées au cours du CW8 à la date du dernier flux retenu')]
    #[DataProvider('ventesFinales')]
    public function testRG102LigneSoldee(string $montantDeLaVente): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::vente($ligne, '2026-01-01', '10', $montantDeLaVente)]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110', '2026-06-01' => '500']));

        // Quelle que soit la vente, le même jour : vente + parts restantes × 110 = 10 parts × 110 = 1 100 €.
        self::assertEqualsWithDelta(0.10, $resultat->performance, self::DELTA);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ventesFinales(): iterable
    {
        yield 'parts restantes positives' => ['400'];
        yield 'parts restantes nulles' => ['1100'];
        yield 'parts restantes négatives' => ['1500'];
    }

    // RG-104 — Comparaison au CW8 non calculable

    #[TestDox('RG-104 — Performance de la ligne « — » (sans valeur actuelle, division sans ratio) : « — », sans écart ni date, même si le calcul CW8 serait possible')]
    public function testRG104PerformanceDeLaLigneAbsente(): void
    {
        $serie = F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']);
        $sansValeur = F::ligne('Sans cours', 'FR0000000001');
        $sansRatio = F::ligne('Division', 'FR0000000002', '120', '2026-01-01');

        $resultats = [
            ComparaisonCw8::ligne(self::calculer($sansValeur, [F::achat($sansValeur, '2025-01-01', '10', '-1000')]), $serie),
            ComparaisonCw8::ligne(self::calculer($sansRatio, [F::achat($sansRatio, '2025-01-01', '10', '-1000'), F::division($sansRatio, '2025-06-01', null)]), $serie),
        ];

        foreach ($resultats as $resultat) {
            self::assertNull($resultat->performance);
            self::assertNull($resultat->ecart);
            self::assertNull($resultat->jourSansCours);
        }
    }

    #[TestDox('RG-104 — Ligne dont toutes les opérations sont exclues : « — », sans écart ni date')]
    public function testRG104ToutesLesOperationsExclues(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $performance = self::calculer($ligne, [F::exclue(F::achat($ligne, '2025-01-01', '10', '-1000')), F::exclue(F::vente($ligne, '2026-01-01', '10', '1100'))]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']));

        self::assertNull($resultat->performance);
        self::assertNull($resultat->jourSansCours);
    }

    #[TestDox('RG-104 — Aucun cours du CW8 conservé : « — » et la date du plus ancien flux retenu')]
    public function testRG104AucunCoursConserve(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '120', '2026-01-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-06-01', '5', '-500'), F::achat($ligne, '2025-01-01', '10', '-1000')]);

        $resultat = ComparaisonCw8::ligne($performance, new SerieCw8([], []));

        self::assertNull($resultat->performance);
        self::assertNull($resultat->ecart);
        self::assertSame('2025-01-01', $resultat->jourSansCours?->format('Y-m-d'));
    }

    #[TestDox('RG-104 — Flux le 05/01/2009, avant le premier cours conservé du 16/06/2009 : « — » et « Cours du CW8 inconnu au 05/01/2009 »')]
    public function testRG104FluxAvantLHistorique(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $performance = self::calculer($ligne, [F::transfert($ligne, '2009-01-05', '10', '-500'), F::vente($ligne, '2026-01-01', '10', '900')]);

        $resultat = ComparaisonCw8::ligne($performance, F::serieCw8(['2009-06-16' => '30', '2026-01-01' => '110']));

        self::assertNull($resultat->performance);
        self::assertSame('2009-01-05', $resultat->jourSansCours?->format('Y-m-d'));
    }

    #[TestDox('RG-104 — Calcul sans solution : « — », sans écart ni date')]
    public function testRG104SansSolution(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '120', '2026-01-01');
        $performance = self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::dividende($ligne, '2025-07-01', '60')]);
        // Un dividende à 0,01 € retire 6 000 parts : le solde négatif, valorisé à 100 €, ne laisse que des flux négatifs ou trop faibles.
        $serie = F::serieCw8(['2025-01-01' => '100', '2025-07-01' => '0.01', '2026-01-01' => '100']);

        self::assertNotNull($performance->performance);
        $resultat = ComparaisonCw8::ligne($performance, $serie);

        self::assertNull($resultat->performance);
        self::assertNull($resultat->ecart);
        self::assertNull($resultat->jourSansCours);
    }

    // RG-105, RG-108 — Comparaison du portefeuille au CW8

    #[TestDox('RG-105 — Toutes les lignes soldées : un seul placement, valorisé à la date du dernier flux retenu du portefeuille')]
    public function testRG105ToutesLesLignesSoldees(): void
    {
        $a = F::ligne('A', 'FR0000000001');
        $b = F::ligne('B', 'FR0000000002');
        $lignes = [
            self::calculer($a, [F::achat($a, '2025-01-01', '10', '-1000'), F::vente($a, '2025-07-01', '10', '1100')]),
            self::calculer($b, [F::achat($b, '2025-03-01', '5', '-500'), F::vente($b, '2026-01-01', '5', '520')]),
        ];
        $serie = F::serieCw8(['2025-01-01' => '100', '2025-03-01' => '110', '2025-07-01' => '120', '2026-01-01' => '130']);

        $resultat = ComparaisonCw8::portefeuille($lignes, CalculPerformance::portefeuille($lignes), $serie);

        $parts = F::nombre('1000')->div(100, 12)->add(F::nombre('500')->div(110, 12))->sub(F::nombre('1100')->div(120, 12))->sub(F::nombre('520')->div(130, 12));
        $attendu = Xirr::calculer([
            self::flux('2025-01-01', '-1000'), self::flux('2025-03-01', '-500'), self::flux('2025-07-01', '1100'), self::flux('2026-01-01', '520'),
            new Flux(new \DateTimeImmutable('2026-01-01'), $parts->mul(130)),
        ]);
        self::assertEqualsWithDelta($attendu, $resultat->performance, self::DELTA);
    }

    #[TestDox('RG-105 — Lignes détenues valorisées à des dates différentes : placement valorisé à la plus récente')]
    public function testRG105DatesDeValeurDifferentes(): void
    {
        $a = F::ligne('A', 'FR0000000001', '120', '2026-03-01');
        $b = F::ligne('B', 'FR0000000002', '60', '2026-09-01');
        $lignes = [
            self::calculer($a, [F::achat($a, '2025-01-01', '10', '-1000')]),
            self::calculer($b, [F::achat($b, '2025-03-01', '10', '-500')]),
        ];
        $serie = F::serieCw8(['2025-01-01' => '100', '2025-03-01' => '110', '2026-03-01' => '125', '2026-09-01' => '140']);

        $resultat = ComparaisonCw8::portefeuille($lignes, CalculPerformance::portefeuille($lignes), $serie);

        $parts = F::nombre('1000')->div(100, 12)->add(F::nombre('500')->div(110, 12));
        $attendu = Xirr::calculer([self::flux('2025-01-01', '-1000'), self::flux('2025-03-01', '-500'), new Flux(new \DateTimeImmutable('2026-09-01'), $parts->mul(140))]);
        self::assertEqualsWithDelta($attendu, $resultat->performance, self::DELTA);
    }

    #[TestDox('RG-108 — Chiffre clé « Performance annualisée » « — » (ligne détenue sans valeur actuelle, division sans ratio, flux de même signe) : « — », sans écart ni date')]
    #[DataProvider('portefeuillesSansPerformance')]
    public function testRG108PerformanceDuPortefeuilleAbsente(string $cas): void
    {
        $serie = F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']);
        $a = F::ligne('A', 'FR0000000001', '120', '2026-01-01');
        $lignes = [self::calculer($a, [F::achat($a, '2025-01-01', '10', '-1000')])];
        $autre = F::ligne('B', 'FR0000000002', 'sansCours' === $cas ? null : '120', 'sansCours' === $cas ? null : '2026-01-01');
        $lignes[] = match ($cas) {
            'sansCours' => self::calculer($autre, [F::achat($autre, '2025-02-01', '1', '-100')]),
            'divisionSansRatio' => self::calculer($autre, [F::achat($autre, '2025-02-01', '1', '-100'), F::division($autre, '2025-03-01', null)]),
            default => throw new \LogicException($cas),
        };
        $total = CalculPerformance::portefeuille($lignes);
        self::assertNull($total->performance);

        $resultat = ComparaisonCw8::portefeuille($lignes, $total, $serie);

        self::assertNull($resultat->performance);
        self::assertNull($resultat->ecart);
        self::assertNull($resultat->jourSansCours);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function portefeuillesSansPerformance(): iterable
    {
        yield 'ligne détenue sans valeur actuelle' => ['sansCours'];
        yield 'division sans ratio' => ['divisionSansRatio'];
    }

    #[TestDox('RG-108 — XIRR du portefeuille sans solution, flux de signes opposés : « Performance annualisée » « — », donc « — » sans écart ni date')]
    public function testRG108XirrDuPortefeuilleSansSolution(): void
    {
        $ligne = F::ligne('Fictive', 'FR0000000001');
        $lignes = [self::calculer($ligne, [
            F::achat($ligne, '2025-01-01', '10', '-1000'), F::vente($ligne, '2025-07-01', '10', '60'),
            F::achat($ligne, '2025-08-01', '1', '-599000'), F::vente($ligne, '2025-09-01', '1', '1'),
        ])];
        $total = CalculPerformance::portefeuille($lignes);
        self::assertNull($total->performance);

        $resultat = ComparaisonCw8::portefeuille($lignes, $total, F::serieCw8(['2025-01-01' => '100', '2025-09-01' => '110']));

        self::assertNull($resultat->performance);
        self::assertNull($resultat->ecart);
        self::assertNull($resultat->jourSansCours);
    }

    #[TestDox('RG-108 — Flux du portefeuille de même signe : performance annualisée « — », donc « — » sans écart')]
    public function testRG108FluxDeMemeSigne(): void
    {
        $ligne = F::ligne('Dividende seul', 'FR0000000001');
        $lignes = [self::calculer($ligne, [F::dividende($ligne, '2025-01-01', '60')])];
        $total = CalculPerformance::portefeuille($lignes);
        self::assertNull($total->performance);

        $resultat = ComparaisonCw8::portefeuille($lignes, $total, F::serieCw8(['2025-01-01' => '100']));

        self::assertNull($resultat->performance);
        self::assertNull($resultat->jourSansCours);
    }

    #[TestDox('RG-108 — Flux retenu d\'une ligne sans cours du CW8 : « — » et la date du plus ancien flux sans cours, toutes lignes confondues')]
    public function testRG108CoursManquantPourUneLigne(): void
    {
        $a = F::ligne('A', 'FR0000000001', '120', '2026-01-01');
        $b = F::ligne('B', 'FR0000000002', '60', '2026-01-01');
        $lignes = [
            self::calculer($a, [F::achat($a, '2009-03-01', '10', '-1000')]),
            self::calculer($b, [F::achat($b, '2009-01-05', '10', '-500')]),
        ];

        $resultat = ComparaisonCw8::portefeuille($lignes, CalculPerformance::portefeuille($lignes), F::serieCw8(['2009-06-16' => '30', '2026-01-01' => '110']));

        self::assertNull($resultat->performance);
        self::assertSame('2009-01-05', $resultat->jourSansCours?->format('Y-m-d'));
    }

    #[TestDox('RG-108 / RG-95 — Ligne entièrement exclue : le chiffre clé est calculé sans elle')]
    public function testRG108LigneEntierementExclue(): void
    {
        $serie = F::serieCw8(['2025-01-01' => '100', '2026-01-01' => '110']);
        $a = F::ligne('A', 'FR0000000001', '120', '2026-01-01');
        $sanofi = F::ligne('Sanofi', 'FR0000120578');
        $seule = [self::calculer($a, [F::achat($a, '2025-01-01', '10', '-1000')])];
        $avecExclue = [...$seule, self::calculer($sanofi, [F::exclue(F::achat($sanofi, '2025-01-01', '3', '-300')), F::exclue(F::vente($sanofi, '2025-06-01', '3', '330'))])];

        $resultat = ComparaisonCw8::portefeuille($avecExclue, CalculPerformance::portefeuille($avecExclue), $serie);

        self::assertNotNull($resultat->performance);
        self::assertSame(ComparaisonCw8::portefeuille($seule, CalculPerformance::portefeuille($seule), $serie)->performance, $resultat->performance);
    }

    #[TestDox('RG-108 — Ligne sans performance propre mais flux du portefeuille calculables : chiffre clé calculé avec les flux de cette ligne')]
    public function testRG108LigneSansPerformancePropre(): void
    {
        $serie = F::serieCw8(['2025-01-01' => '100', '2025-04-01' => '105', '2026-01-01' => '110']);
        $a = F::ligne('A', 'FR0000000001', '120', '2026-01-01');
        $dividende = F::ligne('Dividende seul', 'FR0000000002');
        $seule = [self::calculer($a, [F::achat($a, '2025-01-01', '10', '-1000')])];
        $avec = [...$seule, self::calculer($dividende, [F::dividende($dividende, '2025-04-01', '60')])];
        self::assertNull($avec[1]->performance);

        $resultat = ComparaisonCw8::portefeuille($avec, CalculPerformance::portefeuille($avec), $serie);

        self::assertNotNull($resultat->performance);
        self::assertNotSame(ComparaisonCw8::portefeuille($seule, CalculPerformance::portefeuille($seule), $serie)->performance, $resultat->performance);
    }

    #[TestDox('RG-108 — Placement CW8 du portefeuille sans solution : « — », sans écart ni date')]
    public function testRG108SansSolution(): void
    {
        $ligne = F::ligne('LVMH', 'FR0000121014', '120', '2026-01-01');
        $lignes = [self::calculer($ligne, [F::achat($ligne, '2025-01-01', '10', '-1000'), F::dividende($ligne, '2025-07-01', '60')])];
        $total = CalculPerformance::portefeuille($lignes);
        self::assertNotNull($total->performance);

        $resultat = ComparaisonCw8::portefeuille($lignes, $total, F::serieCw8(['2025-01-01' => '100', '2025-07-01' => '0.01', '2026-01-01' => '100']));

        self::assertNull($resultat->performance);
        self::assertNull($resultat->jourSansCours);
    }

    // RG-103 — Écart avec le CW8

    #[TestDox('RG-103 — Écart calculé sur les performances non arrondies : 12,2499 % et 4,00 % donnent 8,2 points, pas 8,25')]
    public function testRG103EcartSurValeursNonArrondies(): void
    {
        $resultat = ResultatCw8::calculee(0.04, 0.122499);

        self::assertEqualsWithDelta(8.2499, $resultat->ecart, self::DELTA);
    }

    /**
     * @param list<Operation> $operations
     */
    private static function calculer(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    private static function flux(string $jour, string $montant): Flux
    {
        return new Flux(new \DateTimeImmutable($jour), F::nombre($montant));
    }
}
