<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste\Frise;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Panneau\Frise\CoursDeLaLigne;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Portefeuille\Panneau\Frise\TronconDeFrise;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PlacementCw8;
use App\Portefeuille\Performance\SerieCw8;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\FriseDuPortefeuille as P;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Concordance de la frise du portefeuille avec la frise d'une ligne et avec les chiffres clés (RG-200, RG-201, RG-202, RG-207), refactorisations
 * partagées (RG-199, RG-204) et garde de volume ; nous sommes le 10/12/2026.
 */
final class FrisePortefeuilleConcordanceTest extends TestCase
{
    #[TestDox('RG-200 / RG-201 / RG-202 — Une seule ligne : l\'argent net engagé, la valeur et le placement CW8 du portefeuille sont ceux de sa frise (une période, puis deux périodes)')]
    public function testUneSeuleLigne(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578', '130', '2026-12-09');
        $operations = [
            F::achat($ligne, '2021-01-05', '10', '-1000'),
            F::dividende($ligne, '2022-05-10', '20'),
            F::vente($ligne, '2024-03-01', '10', '1500'),
            F::achat($ligne, '2025-01-02', '5', '-600'),
        ];
        $cours = P::cours(['2021-01-05' => '100', '2022-05-10' => '110', '2024-03-01' => '150', '2025-01-02' => '120', '2025-06-02' => '125', '2026-12-09' => '130']);
        $cw8 = F::serieCw8(['2021-01-05' => '100', '2022-05-10' => '104', '2024-03-01' => '130', '2025-01-02' => '140', '2026-12-09' => '150']);

        $attendu = $this->frisePropre($ligne, $operations, $cw8, $cours)->donnees();
        $obtenu = P::frise([P::entree($ligne, $operations, $cours)], $cw8)->donnees();

        self::assertSame($attendu['escalier'], $obtenu['escalier']);
        self::assertSame($attendu['ligne'], $obtenu['ligne']);
        self::assertSame($attendu['cw8'], $obtenu['cw8']);
        self::assertSame($attendu['bandes'], $obtenu['bandes']);
        self::assertSame($attendu['valeur'], $obtenu['valeur']);
        self::assertSame($attendu['operations'][0]['t'], $obtenu['operations'][0]['t']);
    }

    #[TestDox('RG-201 / RG-202 / RG-207 — Deux lignes en cours, aucune écartée : le dernier point de la valeur est le chiffre clé « Valeur actuelle », celui du placement CW8 les parts de tous les flux au cours final')]
    public function testDeuxLignesEnCours(): void
    {
        $lvmh = F::ligne('LVMH', 'FR0000121014', '551.5', '2026-12-09');
        $nvidia = F::ligne('NVIDIA Corp.', 'US67066G1040', '129.33', '2026-12-04');
        $entrees = [
            P::entree($lvmh, [F::achat($lvmh, '2025-01-02', '2', '-1000'), F::dividende($lvmh, '2025-09-02', '14.40')], P::cours(['2025-01-02' => '500', '2025-09-02' => '530'])),
            P::entree($nvidia, [F::achat($nvidia, '2025-06-02', '10', '-1100')], P::cours(['2025-06-02' => '110', '2025-08-04' => '120'])),
        ];
        $cw8 = F::serieCw8(['2025-01-02' => '500', '2025-06-02' => '550', '2026-12-09' => '590']);

        $donnees = P::frise($entrees, $cw8)->donnees();
        $chiffres = P::chiffres($entrees);

        self::assertNotNull($chiffres->valeurActuelle);
        self::assertSame(FriseLigne::centimes($chiffres->valeurActuelle), array_last($donnees['ligne']['c'] ?? []));
        self::assertSame(FriseLigne::centimes($chiffres->valeurActuelle), $donnees['valeur']['c'] ?? null);
        $flux = [
            new Flux(new \DateTimeImmutable('2025-01-02'), F::nombre('-1000')),
            new Flux(new \DateTimeImmutable('2025-09-02'), F::nombre('14.40')),
            new Flux(new \DateTimeImmutable('2025-06-02'), F::nombre('-1100')),
        ];
        $parts = PlacementCw8::depuis($flux, $cw8)->parts;
        self::assertSame(FriseLigne::centimes($parts->mul(F::nombre('590'))), array_last($donnees['cw8']['c'] ?? []));
        self::assertSame(array_last($donnees['cw8']['c'] ?? []), $donnees['valeur']['cw8'] ?? null);
    }

    #[TestDox('RG-204 — Refactorisation : TronconDeFrise::pourPeriodes() donne un tronçon par période, les flux de la période seulement, sans les ventes du jour qui la clôt ; une période en cours finit à la fin de l\'axe')]
    public function testPourPeriodes(): void
    {
        $ligne = F::ligne('A', 'FR0000000001');
        $operations = [
            F::achat($ligne, '2024-01-02', '1', '-100'),
            F::dividende($ligne, '2024-02-01', '5'),
            F::vente($ligne, '2024-03-01', '1', '110'),
            F::dividende($ligne, '2024-04-01', '7'),
            F::achat($ligne, '2024-05-02', '1', '-120'),
        ];

        $troncons = TronconDeFrise::pourPeriodes(
            [new PeriodeDetention(new \DateTimeImmutable('2024-01-02'), new \DateTimeImmutable('2024-03-01')), new PeriodeDetention(new \DateTimeImmutable('2024-05-02'), null)],
            TronconDeFrise::paires($operations),
            new \DateTimeImmutable('2026-12-10'),
        );

        self::assertCount(2, $troncons);
        self::assertTrue($troncons[0]->clos);
        self::assertSame(['-100', '5'], array_map(static fn (Flux $f): string => rtrim(rtrim($f->montant->value, '0'), '.'), $troncons[0]->flux));
        self::assertFalse($troncons[1]->clos);
        self::assertSame('2026-12-10', $troncons[1]->fin->format('Y-m-d'));
        self::assertCount(1, $troncons[1]->flux);
    }

    #[TestDox('RG-199 — Refactorisation : FriseLigne::texte() sans instrument garde le texte de la frise d\'une ligne')]
    public function testTexteSansInstrument(): void
    {
        $ligne = F::ligne('Sanofi', 'FR0000120578');
        $format = new FormatExtension();

        self::assertSame('Achat de 2 actions : -200,00 €', FriseLigne::texte(F::achat($ligne, '2025-01-02', '2', '-200'), $format));
        self::assertSame('Dividende : 5,00 €', FriseLigne::texte(F::dividende($ligne, '2025-01-02', '5'), $format));
        self::assertSame('Division d\'actions (ratio 10)', FriseLigne::texte(F::division($ligne, '2025-01-02', '10'), $format));
    }

    #[TestDox('RG-201 — Garde de volume : 10 lignes détenues chacune 4 563 jours cotés, jours cotés transmis jusqu\'à la valeur actuelle, en moins de 3 secondes')]
    public function testVolume(): void
    {
        $cours = [];
        $depart = new \DateTimeImmutable('2009-06-16');
        for ($i = 0; \count($cours) < 4563; ++$i) {
            $date = $depart->modify(\sprintf('+%d days', $i));
            if ((int) $date->format('N') < 6) {
                $cours[$date->format('Y-m-d')] = (string) (50 + $i % 70);
            }
        }
        $entrees = [];
        for ($i = 1; $i <= 10; ++$i) {
            $ligne = F::ligne(\sprintf('Ligne %02d', $i), \sprintf('FR00000000%02d', $i), '100', '2026-12-09');
            $entrees[] = P::entree($ligne, [F::achat($ligne, '2009-06-16', '10', '-500')], P::cours($cours));
        }

        $debut = hrtime(true);
        $donnees = P::frise($entrees, F::serieCw8($cours))->donnees();
        $duree = (hrtime(true) - $debut) / 1_000_000_000;

        self::assertLessThan(3.0, $duree);
        self::assertGreaterThanOrEqual(4500, \count($donnees['ligne']['j'] ?? []));
        self::assertGreaterThanOrEqual(4500, \count($donnees['cw8']['j'] ?? []));
        self::assertSame($donnees, json_decode(json_encode($donnees, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR));
    }

    /**
     * La frise de la ligne seule, calculée comme sur son panneau.
     *
     * @param list<Operation> $operations
     */
    private function frisePropre(Ligne $ligne, array $operations, SerieCw8 $cw8, CoursDeLaLigne $cours): FriseLigne
    {
        $retenues = OperationsLigne::depuis($operations);

        return FriseLigne::calculer(CalculPerformance::ligne($ligne, $retenues), $retenues, $cw8, new \DateTimeImmutable(P::AUJOURDHUI), $cours);
    }
}
