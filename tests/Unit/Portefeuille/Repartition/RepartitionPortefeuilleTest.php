<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Repartition;

use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Portefeuille\Repartition\LigneRepartie;
use App\Portefeuille\Repartition\Repartition;
use App\Portefeuille\Repartition\RepartitionPortefeuille;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Répartition du portefeuille actuel, état sans masquage (RG-115 à RG-120, RG-125, RG-126). Le masquage, qui vit dans le navigateur,
 * est prouvé dans tests/Navigateur/PortefeuilleActuelTest.
 */
final class RepartitionPortefeuilleTest extends TestCase
{
    // RG-115 — Camembert du portefeuille actuel

    #[TestDox('RG-115 — Deux lignes détenues et une ligne soldée : la soldée n\'est pas dans la répartition (CA : Deux lignes détenues et une ligne soldée)')]
    public function testRG115LigneSoldeeAbsente(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('LVMH', 'FR0000121014', '1400'),
            self::detenue('NVIDIA Corp.', 'US67066G1040', '600'),
            self::soldee('Sanofi', 'FR0000120578'),
        ]);

        self::assertSame(['FR0000121014', 'US67066G1040'], self::isin($repartition));
        self::assertSame(3, $repartition->nombreDeLignes);
    }

    #[TestDox('RG-115 — Une seule ligne représentée : disque plein, « 100,0 % »')]
    public function testRG115UneSeuleLigne(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('LVMH', 'FR0000121014', '1400')]);

        self::assertSame(['100,0 %'], self::partsAffichees($repartition));
        self::assertSame(1000, $repartition->lignes[0]->pourMille);
    }

    #[TestDox('RG-115 — Opération exclue (RG-95) : une ligne soldée par l\'exclusion disparaît, une ligne rendue détenue apparaît, la valeur est recalculée sans elle')]
    public function testRG115OperationExclue(): void
    {
        $detenueSansAchatExclu = F::ligne('Ligne A', 'FR0000000001', '10', '2026-12-01');
        $soldeeParLExclusion = CalculPerformance::ligne($detenueSansAchatExclu, OperationsLigne::depuis([
            F::exclue(F::achat($detenueSansAchatExclu, '2026-01-05', '1', '-100')),
            F::achat($detenueSansAchatExclu, '2026-02-05', '1', '-100'),
            F::vente($detenueSansAchatExclu, '2026-03-05', '1', '100'),
        ]));
        $rendueDetenue = F::ligne('Ligne B', 'FR0000000002', '10', '2026-12-01');
        $performanceB = CalculPerformance::ligne($rendueDetenue, OperationsLigne::depuis([
            F::achat($rendueDetenue, '2026-01-05', '3', '-300'),
            F::exclue(F::vente($rendueDetenue, '2026-03-05', '3', '300')),
        ]));
        $recalculee = F::ligne('Ligne C', 'FR0000000003', '10', '2026-12-01');
        $performanceC = CalculPerformance::ligne($recalculee, OperationsLigne::depuis([
            F::achat($recalculee, '2026-01-05', '2', '-200'),
            F::exclue(F::achat($recalculee, '2026-02-05', '5', '-500')),
        ]));

        $repartition = RepartitionPortefeuille::composer([$soldeeParLExclusion, $performanceB, $performanceC]);

        self::assertSame(['FR0000000002', 'FR0000000003'], self::isin($repartition));
        self::assertSame([3000, 2000], array_map(static fn (LigneRepartie $l): ?int => $l->centimes, $repartition->lignes));
    }

    // RG-116 — Part d'une ligne

    /**
     * @param list<string> $valeurs
     * @param list<string> $attendues
     */
    #[TestDox('RG-116 — Part en pourcentage avec 1 décimale, arrondi à la moitié supérieure, sans correction de la somme')]
    #[DataProvider('parts')]
    public function testRG116Parts(array $valeurs, array $attendues): void
    {
        $lignes = [];
        foreach ($valeurs as $i => $valeur) {
            $lignes[] = self::detenue('Ligne '.$i, \sprintf('FR%010d', $i), $valeur);
        }

        self::assertSame($attendues, self::partsAffichees(RepartitionPortefeuille::composer($lignes)));
    }

    /**
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function parts(): iterable
    {
        yield 'RG-116 — LVMH 1 400 et NVIDIA 600 : 70,0 % et 30,0 %' => [['1400', '600'], ['70,0 %', '30,0 %']];
        yield 'RG-116 — 12,25 % exactement : « 12,3 % » (moitié vers le haut)' => [['8775', '1225'], ['87,8 %', '12,3 %']];
        yield 'RG-116 — trois lignes égales : 3 × « 33,3 % », aucune correction' => [['100', '100', '100'], ['33,3 %', '33,3 %', '33,3 %']];
        yield 'RG-116 — part non nulle arrondie à 0 : « moins de 0,1 % »' => [['1000000', '0.01'], ['100,0 %', 'moins de 0,1 %']];
        yield 'RG-116 — valeur nulle avec d\'autres lignes non nulles : « 0,0 % »' => [['100', '0'], ['100,0 %', '0,0 %']];
        yield 'RG-116 — 4,96 % s\'affiche « 5,0 % »' => [['9504', '496'], ['95,0 %', '5,0 %']];
        yield 'RG-116 — 4,94 % s\'affiche « 4,9 % »' => [['9506', '494'], ['95,1 %', '4,9 %']];
    }

    #[TestDox('RG-116 — Seuil d\'écriture sur la portion : 4,96 % (5,0 %) atteint 50 pour mille, 4,94 % (4,9 %) reste à 49')]
    public function testRG116SeuilSurLaPart(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('A', 'FR0000000001', '9504'), self::detenue('B', 'FR0000000002', '496')]);
        self::assertSame(50, $repartition->lignes[1]->pourMille);

        $repartition = RepartitionPortefeuille::composer([self::detenue('A', 'FR0000000001', '9506'), self::detenue('B', 'FR0000000002', '494')]);
        self::assertSame(49, $repartition->lignes[1]->pourMille);
    }

    #[TestDox('RG-116 — Même valeur actuelle que la liste des lignes (RG-11), en centimes')]
    public function testRG116MemeValeurQueLaListe(): void
    {
        $performance = self::detenue('LVMH', 'FR0000121014', '1234.56');

        $repartition = RepartitionPortefeuille::composer([$performance]);

        self::assertSame(123456, $repartition->lignes[0]->centimes);
        self::assertSame($performance->valeurActuelle, $repartition->lignes[0]->valeur());
    }

    // RG-117 — Répartition

    #[TestDox('RG-117 — Tri par valeur actuelle décroissante ; à valeur égale, par nom d\'instrument puis code ISIN')]
    public function testRG117TriParValeurPuisNomPuisIsin(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('Zalando', 'FR0000000001', '500'),
            self::detenue('Air Liquide', 'FR0000000003', '500'),
            self::detenue('Air Liquide', 'FR0000000002', '500'),
            self::detenue('LVMH', 'FR0000000004', '900'),
        ]);

        self::assertSame(['FR0000000004', 'FR0000000002', 'FR0000000003', 'FR0000000001'], self::isin($repartition));
    }

    #[TestDox('RG-117 — Deux parts différentes affichées pareilles (12,34 % et 12,31 %) restent dans l\'ordre de leur valeur actuelle')]
    public function testRG117ParAffichageIdentiqueOrdreDesValeurs(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('Alpha', 'FR0000000001', '1231'),
            self::detenue('Zeta', 'FR0000000002', '1234'),
            self::detenue('Milieu', 'FR0000000003', '7535'),
        ]);

        self::assertSame(['FR0000000003', 'FR0000000002', 'FR0000000001'], self::isin($repartition));
        self::assertSame(['75,4 %', '12,3 %', '12,3 %'], self::partsAffichees($repartition));
    }

    #[TestDox('RG-117 — Lignes représentées d\'abord, puis lignes sans valeur actuelle par nom puis code ISIN ; rang par nom pour le navigateur')]
    public function testRG117GroupesEtRang(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('Zeta', 'FR0000000001', null),
            self::detenue('Béta', 'FR0000000002', '100'),
            self::detenue('Alpha', 'FR0000000003', null),
            self::detenue('Zorro', 'FR0000000004', '900'),
        ]);

        self::assertSame(['FR0000000004', 'FR0000000002', 'FR0000000003', 'FR0000000001'], self::isin($repartition));
        $rangs = array_column(array_map(static fn (LigneRepartie $l): array => [$l->performance->ligne->isin, $l->rang], $repartition->lignes), 1, 0);
        self::assertEquals(['FR0000000003' => 0, 'FR0000000002' => 1, 'FR0000000001' => 2, 'FR0000000004' => 3], $rangs);
    }

    /**
     * @param list<int> $attendues
     */
    #[TestDox('RG-117 — Couleurs reprises dans l\'ordre ; la dernière portion ne prend jamais la couleur de la première, sa voisine')]
    #[DataProvider('couleurs')]
    public function testRG117Couleurs(int $portions, array $attendues): void
    {
        $lignes = [];
        for ($i = 0; $i < $portions; ++$i) {
            $lignes[] = self::detenue('Ligne '.$i, \sprintf('FR%010d', $i), (string) (1000 - $i));
        }

        $repartition = RepartitionPortefeuille::composer($lignes);

        self::assertSame($attendues, array_map(static fn (LigneRepartie $l): ?int => $l->couleur, $repartition->lignes));
    }

    /**
     * @return iterable<string, array{int, list<int>}>
     */
    public static function couleurs(): iterable
    {
        yield 'RG-117 — une portion' => [1, [1]];
        yield 'RG-117 — dix portions : toutes les couleurs' => [10, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]];
        yield 'RG-117 — onze portions : la onzième diffère de la dixième et de la première' => [11, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 2]];
        yield 'RG-117 — douze portions : les couleurs reprennent' => [12, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 1, 2]];
        yield 'RG-117 — vingt et une portions : la dernière diffère de la première' => [21, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 2]];
    }

    // RG-118 — Valeur représentée

    #[TestDox('RG-118 — Valeur représentée : somme des valeurs des lignes représentées, 2 décimales, sans les lignes sans valeur actuelle')]
    public function testRG118ValeurRepresentee(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('LVMH', 'FR0000121014', '1400'),
            self::detenue('NVIDIA Corp.', 'US67066G1040', '600.5'),
            self::detenue('Air Liquide', 'FR0000120073', null),
        ]);

        self::assertSame('2000.50', $repartition->valeurRepresentee->round(2)->value);
    }

    // RG-119 — Date des cours

    #[TestDox('RG-119 — Cours de dates différentes : date du plus récent ; la ligne au cours plus ancien porte « Cours du <date> » (CA : Un cours non actualisé)')]
    public function testRG119CoursDeDatesDifferentes(): void
    {
        $repartition = RepartitionPortefeuille::composer([
            self::detenue('LVMH', 'FR0000121014', '1400', '2026-12-01'),
            self::detenue('NVIDIA Corp.', 'US67066G1040', '600', '2026-11-28'),
        ]);

        self::assertSame('2026-12-01', $repartition->dateDerniersCours?->format('Y-m-d'));
        self::assertSame([false, true], array_map(static fn (LigneRepartie $l): bool => $l->coursAncien, $repartition->lignes));
        self::assertSame('2026-11-28', $repartition->lignes[1]->performance->coursDu?->format('Y-m-d'));
    }

    #[TestDox('RG-119 — Aucune ligne détenue n\'a de cours : pas de date des derniers cours')]
    public function testRG119AucunCours(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('LVMH', 'FR0000121014', null)]);

        self::assertNull($repartition->dateDerniersCours);
    }

    // RG-120 — Ligne détenue sans valeur actuelle

    #[TestDox('RG-120 — Ligne sans cours : « — » en valeur et en part, « Non représentée : aucun cours connu. » (CA : Ligne sans cours)')]
    public function testRG120SansCours(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('Air Liquide', 'FR0000120073', null), self::detenue('LVMH', 'FR0000121014', '1400')]);

        $ligne = $repartition->lignes[1];
        self::assertSame('FR0000120073', $ligne->performance->ligne->isin);
        self::assertNull($ligne->centimes);
        self::assertNull($ligne->valeur());
        self::assertSame('—', $ligne->part());
        self::assertSame('Non représentée : aucun cours connu.', $ligne->raison());
        self::assertNull($repartition->lignes[0]->raison());
    }

    #[DataProvider('divisionsSansRatio')]
    #[TestDox('RG-120 — Division d\'actions sans ratio, avec ou sans cours : « Non représentée : division d\'actions à renseigner. », prioritaire sur l\'absence de cours')]
    public function testRG120DivisionSansRatio(?string $cours): void
    {
        $ligne = self::detenue('Air Liquide', 'FR0000120073', $cours, division: true);

        $repartition = RepartitionPortefeuille::composer([$ligne]);

        self::assertNull($repartition->lignes[0]->centimes);
        self::assertSame('Non représentée : division d\'actions à renseigner.', $repartition->lignes[0]->raison());
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function divisionsSansRatio(): iterable
    {
        yield 'RG-120 — division sans ratio, avec cours' => ['50'];
        yield 'RG-120 — division sans ratio, sans cours' => [null];
    }

    // RG-125 — Aucune ligne détenue

    #[TestDox('RG-125 — Aucune ligne : ni répartition ni message de lignes soldées')]
    public function testRG125AucuneLigne(): void
    {
        $repartition = RepartitionPortefeuille::composer([]);

        self::assertTrue($repartition->aucuneLigne());
        self::assertFalse($repartition->aucuneDetenue());
        self::assertSame([], $repartition->lignes);
    }

    #[TestDox('RG-125 — Lignes toutes soldées : aucune ligne détenue (CA : Lignes toutes soldées)')]
    public function testRG125LignesToutesSoldees(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::soldee('Sanofi', 'FR0000120578')]);

        self::assertFalse($repartition->aucuneLigne());
        self::assertTrue($repartition->aucuneDetenue());
        self::assertNull($repartition->dateDerniersCours);
    }

    // RG-126 — Aucune ligne représentée

    #[TestDox('RG-126 — Aucune ligne détenue n\'a de valeur actuelle : message dédié, répartition conservée')]
    public function testRG126AucuneValeurActuelle(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('LVMH', 'FR0000121014', null), self::detenue('Air Liquide', 'FR0000120073', null, division: true)]);

        self::assertSame(Repartition::MESSAGE_AUCUNE_VALEUR, $repartition->message());
        self::assertCount(2, $repartition->lignes);
    }

    #[TestDox('RG-126 — Lignes représentées valant ensemble 0,00 € : message dédié, parts « — », valeur représentée « 0,00 € »')]
    public function testRG126SommeNulle(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('LVMH', 'FR0000121014', '0'), self::detenue('Air Liquide', 'FR0000120073', '0')]);

        self::assertSame(Repartition::MESSAGE_SOMME_NULLE, $repartition->message());
        self::assertSame(['—', '—'], self::partsAffichees($repartition));
        self::assertSame('0.00', $repartition->valeurRepresentee->round(2)->value);
        self::assertSame([null, null], array_map(static fn (LigneRepartie $l): ?int => $l->pourMille, $repartition->lignes));
    }

    #[TestDox('RG-126 — Une ligne à 0,00 € avec d\'autres de valeur non nulle : un camembert à dessiner, pas de message')]
    public function testRG126PasDeMessageSiUneLigneNonNulle(): void
    {
        $repartition = RepartitionPortefeuille::composer([self::detenue('LVMH', 'FR0000121014', '0'), self::detenue('Air Liquide', 'FR0000120073', '10')]);

        self::assertNull($repartition->message());
    }

    private static function detenue(string $nom, string $isin, ?string $cours, string $date = '2026-12-01', bool $division = false): PerformanceLigne
    {
        $ligne = F::ligne($nom, $isin, $cours, null === $cours ? null : $date, 'SYM:xpar');
        $operations = [F::achat($ligne, '2026-01-05', '1', '-100')];
        if ($division) {
            $operations[] = F::division($ligne, '2026-02-01', null);
        }

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    private static function soldee(string $nom, string $isin): PerformanceLigne
    {
        $ligne = F::ligne($nom, $isin);

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis([F::achat($ligne, '2026-01-05', '1', '-100'), F::vente($ligne, '2026-02-05', '1', '120')]));
    }

    /**
     * @return list<string>
     */
    private static function isin(Repartition $repartition): array
    {
        return array_map(static fn (LigneRepartie $l): string => $l->performance->ligne->isin, $repartition->lignes);
    }

    /**
     * @return list<string>
     */
    private static function partsAffichees(Repartition $repartition): array
    {
        return array_map(static fn (LigneRepartie $l): string => $l->part(), $repartition->lignes);
    }
}
