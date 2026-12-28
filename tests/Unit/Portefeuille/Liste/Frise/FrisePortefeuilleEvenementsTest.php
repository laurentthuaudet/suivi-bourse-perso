<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste\Frise;

use App\Cours\DivisionPubliee;
use App\Enum\TypeOperation;
use App\Portefeuille\Liste\Frise\FrisePortefeuille;
use App\Portefeuille\Panneau\Frise\FriseLigne;
use App\Tests\Support\Fabrique as F;
use App\Tests\Support\FriseDuPortefeuille as P;
use BcMath\Number;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Frise du portefeuille avec des événements en argent et de titres (données fictives) ; nous sommes le 10/12/2026.
 */
final class FrisePortefeuilleEvenementsTest extends TestCase
{
    #[TestDox('RG-222 / RG-199 — « Remboursement de capital · Alpha : 50,00 € », « Dividende de Beta : 12,00 € » et « Fusion · Beta »')]
    public function testRG222RemboursementEtFusionLeMemeJour(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $beta = F::ligne('Beta', 'FR0000000002');

        $operations = P::frise([
            P::entree($beta, [F::dividende($beta, '2025-06-12', '12'), F::operation($beta, TypeOperation::Fusion, '2025-06-12', null, null)]),
            P::entree($alpha, [F::operation($alpha, TypeOperation::RemboursementCapital, '2025-06-12', null, '50')]),
        ])->donnees()['operations'];

        // La ligne Beta a un flux (son dividende) : sa fusion est donc sur la frise.
        self::assertSame(['Remboursement de capital · Alpha : 50,00 €', 'Dividende de Beta : 12,00 €', 'Fusion · Beta'], $operations[0]['l']);
    }

    #[TestDox('RG-198 — Somme et scission avec montant partagent un point, la fusion sans montant a le sien ; une ligne sans flux retenu n\'en a aucun')]
    public function testRG198Points(): void
    {
        $alpha = F::ligne('Alpha', 'FR0000000001');
        $beta = F::ligne('Beta', 'FR0000000002');

        $operations = P::frise([
            P::entree($alpha, [
                F::operation($alpha, TypeOperation::RemboursementCapital, '2025-06-12', null, '50'),
                F::operation($alpha, TypeOperation::Scission, '2025-06-12', null, '3'),
                F::operation($alpha, TypeOperation::Change, '2025-06-12', null, null),
            ]),
            P::entree($beta, [F::operation($beta, TypeOperation::Fusion, '2025-07-01', null, null)]),
        ])->donnees()['operations'];

        self::assertCount(1, $operations);
        self::assertSame(['dividende', 'division'], $operations[0]['t']);
    }

    #[TestDox('RG-199 — Au-delà de 10 événements le même jour : 9 puis « Et 3 autres opérations. »')]
    public function testRG199PlusDeDix(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $evenements = [];
        for ($i = 0; $i < 12; ++$i) {
            $evenements[] = F::operation($ligne, TypeOperation::RemboursementCapital, '2025-06-12', null, '1');
        }

        $lignes = P::frise([P::entree($ligne, $evenements)])->donnees()['operations'][0]['l'];

        self::assertCount(10, $lignes);
        self::assertSame('Et 3 autres opérations.', $lignes[9]);
    }

    #[TestDox('RG-200 / RG-202 / RG-217 — Scission avec montant pendant la détention : elle baisse l\'argent net engagé et retire des parts de CW8')]
    public function testRG200ScissionAvecMontant(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '100', '2026-12-09');

        $donnees = P::frise([P::entree($ligne, [
            F::achat($ligne, '2025-01-02', '1', '-100'),
            F::operation($ligne, TypeOperation::Scission, '2025-03-03', null, '20'),
        ])])->donnees();

        self::assertSame([[P::jour('2025-01-02'), 10000], [P::jour('2025-03-03'), 8000], [P::jour('2026-12-10'), 8000]], $donnees['escalier']);
        self::assertNotNull($donnees['cw8']);
        self::assertSame(10000, FriseLigne::valeurAu($donnees['cw8'], P::jour('2025-03-02')));
        self::assertSame(8000, FriseLigne::valeurAu($donnees['cw8'], P::jour('2025-03-03')));
    }

    #[TestDox('RG-212 — Les deux entrées renommées présentes ou absentes')]
    public function testRG212Legende(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001');
        $achat = F::achat($ligne, '2025-01-02', '1', '-100');

        $sans = P::frise([P::entree($ligne, [$achat])])->legende;
        $avec = P::frise([P::entree($ligne, [
            $achat,
            F::operation($ligne, TypeOperation::RemboursementPrime, '2025-02-03', null, '5'),
            F::operation($ligne, TypeOperation::PlaceBoursiere, '2025-03-03', null, null),
        ])])->legende;

        self::assertArrayNotHasKey('dividende', $sans);
        self::assertArrayNotHasKey('division', $sans);
        self::assertSame('Dividende ou autre somme', $avec['dividende']);
        self::assertSame('Division ou autre événement de titres', $avec['division']);
    }

    #[TestDox('RG-213 — Regroupement en attente publié comme une division par la source : message existant')]
    public function testRG213RegroupementPublie(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '5', '2026-12-09');

        $frise = P::frise([P::entree($ligne, [
            F::achat($ligne, '2025-01-02', '1000', '-5000'),
            F::operation($ligne, TypeOperation::Regroupement, '2025-06-02', null, null),
        ], P::cours(['2025-01-02' => '5', '2026-12-09' => '5'], divisions: [new DivisionPubliee('2025-06-02', new Number(1), new Number(10))]))]);

        self::assertSame([\sprintf(FrisePortefeuille::DIVISION_NON_SUIVIE, '02/06/2025', 'Alpha')], $frise->divisionsNonSuivies);
    }
}
