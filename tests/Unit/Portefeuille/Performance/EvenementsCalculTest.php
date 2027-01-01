<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\FluxRetenu;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Performance\PlacementCw8;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Effet des événements en argent et de titres sur les calculs (données fictives).
 */
final class EvenementsCalculTest extends TestCase
{
    #[TestDox('RG-23 / RG-09 — Sommes perçues et parts en argent dans le total perçu, quantité inchangée')]
    #[DataProvider('evenements')]
    public function testRG23TotalPercu(TypeOperation $type): void
    {
        $ligne = F::ligne('Alpha', coursEur: '10', coursDate: '2026-01-02');

        $performance = self::performance($ligne, [
            F::achat($ligne, '2024-01-02', '20', '-200'),
            F::operation($ligne, $type, '2025-06-12', null, '23.70'),
        ]);

        self::assertSame('23.70', $performance->totalPercu->value);
        self::assertSame('200.00', $performance->totalInvesti?->round(2)->value);
        self::assertSame('20', $performance->quantite->round(0)->value);
        self::assertCount(1, $performance->periodes->periodes);
        self::assertNull($performance->periodes->periodes[0]->fin);
    }

    /**
     * @return iterable<string, array{TypeOperation}>
     */
    public static function evenements(): iterable
    {
        foreach (TypeOperation::surTitres() as $type) {
            if (TypeOperation::Division !== $type) {
                yield $type->value => [$type];
            }
        }
    }

    #[TestDox('RG-216 / RG-09 — Événement de titres sans montant : ni quantité, ni total, ni flux, ni période')]
    public function testRG216SansMontant(): void
    {
        $ligne = F::ligne('Alpha', coursEur: '5', coursDate: '2026-01-02');

        $performance = self::performance($ligne, [
            F::achat($ligne, '2024-01-02', '1000', '-5000'),
            F::operation($ligne, TypeOperation::Regroupement, '2025-06-12', null, null),
        ]);

        self::assertSame(1000, (int) $performance->quantite->value);
        self::assertSame('5000.00', $performance->valeurActuelle?->value);
        self::assertSame(0, (int) $performance->totalPercu->value);
        self::assertCount(1, $performance->fluxOperations);
        self::assertSame(1, $performance->nombreEvenementsDeTitres);
    }

    #[TestDox('RG-23 — Scission corrigée le même jour : trois flux, total perçu augmenté de 3,45 €')]
    public function testRG23ScissionCorrigee(): void
    {
        $ligne = F::ligne('Alpha');

        $performance = self::performance($ligne, [
            F::operation($ligne, TypeOperation::Scission, '2025-03-03', null, '3.20'),
            F::operation($ligne, TypeOperation::ContrePassationScission, '2025-03-03', null, '-3.20'),
            F::operation($ligne, TypeOperation::Scission, '2025-03-03', null, '3.45'),
        ]);

        self::assertCount(3, $performance->fluxOperations);
        self::assertSame('3.45', $performance->totalPercu->value);
    }

    #[TestDox('RG-23 / RG-13 / RG-85 — Sommes perçues seules : gain égal au total perçu, rendement et performance « — », flux dans les chiffres clés')]
    #[DataProvider('totauxSeuls')]
    public function testRG23SansInvestissement(string $montant): void
    {
        $ligne = F::ligne('Alpha');

        $performance = self::performance($ligne, [F::operation($ligne, TypeOperation::ContrePassationDividende, '2025-06-12', null, $montant)]);
        $chiffres = CalculPerformance::portefeuille([$performance]);

        self::assertSame('Soldée', $performance->statut());
        self::assertSame($montant, $performance->totalPercu->value);
        self::assertSame($montant, $performance->gain?->value);
        self::assertNull($performance->rendementTotal());
        self::assertNull($performance->performance);
        self::assertSame($montant, $chiffres->totalPercu?->value);
    }

    /**
     * @return iterable<string, array{numeric-string}>
     */
    public static function totauxSeuls(): iterable
    {
        yield 'RG-23 — positif' => ['12.00'];
        yield 'RG-23 — négatif (contre-passation seule)' => ['-12.00'];
    }

    #[TestDox('RG-195 — Somme perçue après la vente totale : dans les totaux et les flux')]
    public function testRG195ApresLaVenteTotale(): void
    {
        $ligne = F::ligne('Alpha');

        $performance = self::performance($ligne, [
            F::achat($ligne, '2024-01-02', '10', '-100'),
            F::vente($ligne, '2024-06-03', '10', '110'),
            F::operation($ligne, TypeOperation::RemboursementCapital, '2025-06-12', null, '5'),
        ]);

        self::assertSame('115.00', $performance->totalPercu->value);
        self::assertSame('15.00', $performance->gain?->value);
        self::assertCount(3, $performance->fluxOperations);
        self::assertSame('2024-06-03', $performance->periodes->periodes[0]->fin?->format('Y-m-d'));
    }

    #[TestDox('RG-84 — Remboursement de capital et part en argent : capital max engagé inchangé')]
    public function testRG84CapitalMax(): void
    {
        $ligne = F::ligne('Alpha');

        $performance = self::performance($ligne, [
            F::achat($ligne, '2024-01-02', '10', '-1000'),
            F::operation($ligne, TypeOperation::RemboursementCapital, '2024-02-01', null, '100'),
            F::operation($ligne, TypeOperation::Scission, '2024-03-01', null, '50'),
            F::achat($ligne, '2024-04-02', '1', '-100'),
        ]);

        self::assertSame('1100.00', $performance->periodes->capitalMax->round(2)->value);
    }

    #[TestDox('RG-101 — Montant négatif d\'un événement : achète des parts de CW8')]
    #[DataProvider('evenementsNegatifs')]
    public function testRG101MontantNegatif(TypeOperation $type): void
    {
        $ligne = F::ligne('Alpha');
        $performance = self::performance($ligne, [F::operation($ligne, $type, '2025-06-12', null, '-50')]);

        $placement = PlacementCw8::depuis($performance->fluxOperations, F::serieCw8(['2025-06-12' => '100']));

        self::assertSame(0, $placement->parts->compare(F::nombre('0.5')));
    }

    /**
     * @return iterable<string, array{TypeOperation}>
     */
    public static function evenementsNegatifs(): iterable
    {
        yield 'contre-passation' => [TypeOperation::ContrePassationDividende];
        yield 'fusion' => [TypeOperation::Fusion];
    }

    #[TestDox('RG-90 — Libellés exacts, après achats et ventes à date égale dans l\'ordre du fichier, événement sans montant absent')]
    public function testRG90FluxRetenus(): void
    {
        $ligne = F::ligne('Alpha');
        $operations = [
            F::operation($ligne, TypeOperation::RemboursementCapital, '2025-06-12', null, '50'),
            F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null),
            F::dividende($ligne, '2025-06-12', '0'),
            F::vente($ligne, '2025-06-12', '1', '20'),
            F::achat($ligne, '2025-06-12', '2', '-30'),
            F::operation($ligne, TypeOperation::Scission, '2025-06-12', null, '-1'),
        ];

        $flux = FluxRetenu::depuis($operations, false, null, null);

        self::assertSame(
            ['Achat', 'Vente', 'Remboursement de capital', 'Dividende', 'Scission ou distribution de BSA'],
            array_map(static fn (FluxRetenu $f): string => $f->libelle, $flux),
        );
    }

    #[TestDox('RG-100 / RG-90 — Ligne n\'ayant qu\'un événement de titres sans montant : aucun flux retenu')]
    public function testRG100AucunFlux(): void
    {
        $ligne = F::ligne('Alpha');
        $operations = [F::operation($ligne, TypeOperation::Fusion, '2025-06-12', null, null)];

        self::assertSame([], self::performance($ligne, $operations)->flux);
        self::assertSame([], FluxRetenu::depuis($operations, false, null, null));
    }

    /**
     * @param list<Operation> $operations
     */
    private static function performance(Ligne $ligne, array $operations): PerformanceLigne
    {
        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }
}
