<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Valorisation;

use App\Cours\DivisionPubliee;
use App\Entity\EffetTitres;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\BornesLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Periode\Periode;
use App\Portefeuille\Valorisation\CoursDeLaLigne;
use App\Portefeuille\Valorisation\ValorisationLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Valeur d'une ligne à une date passée (RG-282, RG-283), données fictives.
 */
final class ValeurConnueTest extends TestCase
{
    /**
     * @param array<string, string> $cours
     */
    #[DataProvider('coursAUneDate')]
    #[TestDox('RG-282 — Cours du jour, ou du dernier jour coté avant')]
    public function testRG282CoursAUneDate(array $cours, string $jour, string $attendu): void
    {
        $valorisation = self::valorisation(F::coursDeLaLigne($cours));

        self::assertSame($attendu, $valorisation->valeurConnueAu(F::nombre('10'), $jour)?->round(2)->value);
    }

    /**
     * @return iterable<string, array{array<string, string>, string, string}>
     */
    public static function coursAUneDate(): iterable
    {
        $cours = ['2025-12-31' => '100', '2026-01-02' => '104', '2026-01-09' => '110'];
        yield 'scénario et CL-35 : jour férié, clôture de la veille' => [$cours, '2026-01-01', '1000.00'];
        yield 'jour coté' => [$cours, '2026-01-02', '1040.00'];
        yield 'CL-35 : samedi, clôture du vendredi' => [$cours, '2026-01-03', '1040.00'];
        yield 'CL-36 : après le dernier cours conservé' => [$cours, '2026-06-30', '1100.00'];
    }

    #[TestDox('RG-282 — CL-38 : entre la division du courtier et celle publiée en ligne, cours recalé')]
    public function testRG282CoursRecaleEntreDeuxDivisions(): void
    {
        $ligne = F::ligne();
        // Divisée par 2 le 10/03 chez le courtier, le 12/03 en ligne : les cours du 10 et du 11 sont encore ceux d'avant la division.
        $cours = F::coursDeLaLigne(
            ['2026-03-09' => '50', '2026-03-10' => '100', '2026-03-12' => '50'],
            divisions: [new DivisionPubliee('2026-03-12', F::nombre('2'), F::nombre('1'))],
        );
        $valorisation = self::valorisation($cours, [F::achat($ligne, '2026-01-05', '10', '-1000'), F::division($ligne, '2026-03-10', '2')]);

        self::assertSame('1000.00', $valorisation->valeurConnueAu(F::nombre('20'), '2026-03-10')?->round(2)->value);
        self::assertSame('1000.00', $valorisation->valeurConnueAu(F::nombre('20'), '2026-03-12')?->round(2)->value);
    }

    #[TestDox('RG-282 — CL-37 : taux du jour du cours retenu, ou du dernier publié avant')]
    public function testRG282TauxDuJourDuCoursRetenu(): void
    {
        $avecTauxDuJour = self::valorisation(F::coursDeLaLigne(['2026-03-06' => '110'], 'USD', ['2026-03-06' => '1.10', '2026-03-07' => '2']));
        $tauxDAvant = self::valorisation(F::coursDeLaLigne(['2026-03-06' => '120'], 'USD', ['2026-03-05' => '1.20', '2026-03-07' => '2']));

        // 10 × 110 USD / 1,10 : le taux du samedi, jour demandé, n'est pas lu.
        self::assertSame('1000.00', $avecTauxDuJour->valeurConnueAu(F::nombre('10'), '2026-03-07')?->round(2)->value);
        self::assertSame('1000.00', $tauxDAvant->valeurConnueAu(F::nombre('10'), '2026-03-07')?->round(2)->value);
    }

    #[DataProvider('valeursInconnues')]
    #[TestDox('RG-283 — Valeur inconnue à une date')]
    public function testRG283ValeurInconnue(string $cas, string $jour, ?string $attendu): void
    {
        $ligne = F::ligne();
        $achat = F::achat($ligne, '2024-01-08', '10', '-1000');
        $operations = [$achat];
        $effets = [];
        $cours = F::coursDeLaLigne(['2024-05-10' => '100']);
        if ('sans taux' === $cas) {
            $cours = F::coursDeLaLigne(['2024-05-10' => '100'], 'USD', ['2024-06-03' => '1']);
        } elseif ('taux d\'avant' === $cas) {
            $cours = F::coursDeLaLigne(['2024-05-10' => '100'], 'USD', ['2024-05-08' => '1']);
        } elseif ('ancien titre' === $cas) {
            $ancien = F::ligne('Ancien', 'FR0000000008');
            array_unshift($operations, F::achat($ancien, '2024-01-08', '10', '-1000'));
            $effets[] = EffetTitres::rattachement($ancien, $ligne, new \DateTimeImmutable('2024-06-03'), F::nombre('10'), F::nombre('10'));
        } elseif ('division sans équivalent' === $cas) {
            $operations[] = F::division($ligne, '2024-06-03', '2');
        } elseif ('division, cours du jour' === $cas || 'division, cours d\'après' === $cas) {
            $operations[] = F::division($ligne, '2024-06-03', '2');
            $cours = F::coursDeLaLigne(['division, cours du jour' === $cas ? '2024-06-03' : '2024-06-04' => '100']);
        } elseif (str_starts_with($cas, 'effet')) {
            // 10 actions regroupées en 5 : un effet que la source n'a pas publié.
            $regroupement = F::operation($ligne, TypeOperation::Regroupement, '2024-06-03', null, null);
            $operations[] = $regroupement;
            $effets[] = EffetTitres::deLEvenement($regroupement, null, F::nombre('10'), F::nombre('5'));
            if ('effet, cours du jour' === $cas) {
                $cours = F::coursDeLaLigne(['2024-06-03' => '100']);
            }
        } elseif ('événement en attente' === $cas) {
            $operations[] = F::operation($ligne, TypeOperation::Scission, '2024-06-03', null, null);
        } elseif ('aucun cours' === $cas) {
            $cours = CoursDeLaLigne::aucun();
        }

        $valeur = self::valorisation($cours, $operations, $effets)->valeurConnueAu(F::nombre('10'), $jour);

        self::assertSame($attendu, $valeur?->round(2)->value);
    }

    /**
     * @return iterable<string, array{string, string, string|null}>
     */
    public static function valeursInconnues(): iterable
    {
        yield 'scénario : plus ancien cours postérieur à la date' => ['cours', '2024-03-01', null];
        yield 'cours connu ce jour' => ['cours', '2024-05-10', '1000.00'];
        yield 'aucun cours conservé' => ['aucun cours', '2024-06-03', null];
        yield 'CL-41 : aucun taux à la date ou avant' => ['sans taux', '2024-05-31', null];
        yield 'CL-41 : aucun taux au jour du cours retenu ni avant' => ['sans taux', '2024-06-03', null];
        yield 'CL-41 : un taux publié avant' => ['taux d\'avant', '2024-05-31', '1000.00'];
        yield 'CL-42 : ancien titre rattaché après' => ['ancien titre', '2024-05-31', null];
        yield 'CL-42 : rattaché ce jour-là' => ['ancien titre', '2024-06-03', '1000.00'];
        yield 'CL-43 : division sans équivalent, date antérieure' => ['division sans équivalent', '2024-05-31', null];
        yield 'CL-43 : ce jour-là' => ['division sans équivalent', '2024-06-03', null];
        yield 'CL-43 : date postérieure, cours retenu antérieur à la division' => ['division sans équivalent', '2024-06-04', null];
        yield 'CL-43 : cours retenu du jour de la division' => ['division, cours du jour', '2024-06-04', '1000.00'];
        yield 'CL-43 : le jour de la division, avec son cours' => ['division, cours du jour', '2024-06-03', null];
        yield 'CL-43 : le jour de l\'effet, avec son cours' => ['effet, cours du jour', '2024-06-03', null];
        yield 'CL-43 : cours retenu d\'un jour suivant' => ['division, cours d\'après', '2024-06-30', '1000.00'];
        yield 'CL-43 : effet, date postérieure et cours antérieur' => ['effet', '2024-06-04', null];
        yield 'CL-43 : effet, cours retenu de son jour' => ['effet, cours du jour', '2024-06-04', '1000.00'];
        yield 'CL-45 : événement de titres en attente, sans effet' => ['événement en attente', '2024-06-03', '1000.00'];
    }

    #[TestDox('RG-283 — Deux divisions sans équivalent : valeur inconnue à une date située entre les deux')]
    public function testRG283EntreDeuxDivisionsSansEquivalent(): void
    {
        $ligne = F::ligne();
        // Le cours retenu suit la première division : seule la seconde rend la valeur inconnue.
        $valorisation = self::valorisation(F::coursDeLaLigne(['2024-06-10' => '100']), [
            F::achat($ligne, '2024-01-08', '10', '-1000'),
            F::division($ligne, '2024-06-03', '2'),
            F::division($ligne, '2024-09-02', '2'),
        ]);

        self::assertNull($valorisation->valeurConnueAu(F::nombre('20'), '2024-07-01'));
    }

    #[TestDox('RG-283 — CL-44 : ligne non détenue à la date sans cours, aucune valeur à connaître, ligne non écartée')]
    public function testRG283NonDetenueSansCours(): void
    {
        $ligne = F::ligne('Alpha', 'FR0000000001', '120', '2026-12-01');
        $operations = OperationsLigne::depuis([F::achat($ligne, '2026-02-02', '10', '-1000')]);
        $periode = new Periode(new \DateTimeImmutable('2025-12-01'), new \DateTimeImmutable('2026-12-01'), true);

        $calculee = CalculPerformance::ligne($ligne, $operations, BornesLigne::calculer($periode, $ligne, $operations, CoursDeLaLigne::aucun()));

        self::assertNull($calculee->valeurInconnueAu);
        self::assertFalse($calculee->estEcarteeDeLaPeriode());
        self::assertSame('200.00', $calculee->gain?->round(2)->value);
    }

    /**
     * @param list<Operation>|null $operations
     * @param list<EffetTitres>    $effets
     */
    private static function valorisation(CoursDeLaLigne $cours, ?array $operations = null, array $effets = []): ValorisationLigne
    {
        $ligne = F::ligne();

        return ValorisationLigne::de(OperationsLigne::depuis($operations ?? [F::achat($ligne, '2024-01-08', '10', '-1000')], $effets), $cours);
    }
}
