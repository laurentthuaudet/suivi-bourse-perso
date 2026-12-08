<?php

declare(strict_types=1);

namespace App\Tests\Unit\Objectif;

use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Objectif\TableauObjectifs;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use App\Twig\FormatExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class TableauObjectifsTest extends TestCase
{
    private static int $prochainId = 1;

    /**
     * Ligne détenue au cours donné (dans la devise de cotation) et de valeur actuelle `$quantite` × `$coursEur`.
     *
     * @return array{PerformanceLigne, ?ObjectifCours}
     */
    private static function ligne(string $nom, ?string $cours, string $quantite, ?string $bas = null, ?string $central = null, ?string $haut = null, bool $na = false, string $devise = 'EUR', ?string $coursEur = null, bool $soldee = false, bool $divisionSansRatio = false): array
    {
        $ligne = F::ligne($nom, 'FR'.str_pad((string) self::$prochainId, 10, '0', \STR_PAD_LEFT));
        new \ReflectionProperty(Ligne::class, 'id')->setValue($ligne, self::$prochainId++);
        if (null !== $cours) {
            $ligne->enregistrerCours(F::nombre($coursEur ?? $cours), new \DateTimeImmutable('2026-12-01'), F::nombre($cours), $devise, F::nombre('1'));
        }
        $operations = [F::achat($ligne, '2026-01-05', $quantite, '-100')];
        if ($soldee) {
            $operations[] = F::vente($ligne, '2026-02-05', $quantite, '100');
        }
        if ($divisionSansRatio) {
            $operations[] = F::division($ligne, '2026-02-01', null);
        }

        $objectif = null;
        if (null !== $bas || null !== $central || null !== $haut || $na) {
            $objectif = new ObjectifCours($ligne);
            $objectif->definir(null === $bas ? null : F::nombre($bas), null === $central ? null : F::nombre($central), null === $haut ? null : F::nombre($haut), $na);
        }

        return [CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations)), $objectif];
    }

    /**
     * @param list<array{PerformanceLigne, ?ObjectifCours}> $lignes
     */
    private static function composer(array $lignes): TableauObjectifs
    {
        $objectifs = [];
        foreach ($lignes as [$performance, $objectif]) {
            if (null !== $objectif) {
                $objectifs[$performance->ligne->getId() ?? 0] = $objectif;
            }
        }

        return TableauObjectifs::composer(array_map(static fn (array $l): PerformanceLigne => $l[0], $lignes), $objectifs);
    }

    private static function potentiel(TableauObjectifs $tableau): string
    {
        return new FormatExtension()->ecartObjectif($tableau->potentielMoyen);
    }

    #[TestDox('RG-150 — LVMH 1 400,00 € à +10,00 % et NVIDIA Corp. 600,00 € à -20,00 % : « +1,00 % » (CA : Deux lignes retenues)')]
    public function testRG150Exemple(): void
    {
        $tableau = self::composer([
            self::ligne('LVMH', '700', '2', central: '770'),
            self::ligne('NVIDIA Corp.', '60', '10', central: '48'),
        ]);

        self::assertSame('+1,00 %', self::potentiel($tableau));
        self::assertSame('positif', new FormatExtension()->tendance($tableau->potentielMoyen));
    }

    #[TestDox('RG-150 — Une seule ligne retenue : son écart')]
    public function testRG150UneSeuleLigne(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '19.04', '1', central: '28.3'), self::ligne('Sans objectif', '10', '1')]);

        self::assertSame('+48,63 %', self::potentiel($tableau));
    }

    #[TestDox('RG-150 — Ligne avec un écart mais sans valeur actuelle (division d\'actions sans ratio) : exclue')]
    public function testRG150SansValeurActuelle(): void
    {
        $tableau = self::composer([
            self::ligne('LVMH', '700', '2', central: '770'),
            self::ligne('Division', '10', '1', central: '100', divisionSansRatio: true),
        ]);

        self::assertSame('+10,00 %', self::potentiel($tableau));
    }

    #[TestDox('RG-150 — Ligne avec un objectif central mais sans cours : exclue')]
    public function testRG150SansCours(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '700', '2', central: '770'), self::ligne('Sans cours', null, '1', central: '100')]);

        self::assertSame('+10,00 %', self::potentiel($tableau));
    }

    #[TestDox('RG-150 — Ligne sans objectif central : exclue (ne compte pas pour 0)')]
    public function testRG150SansObjectifCentral(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '700', '2', central: '770'), self::ligne('Sans central', '60', '10', bas: '40', haut: '80')]);

        self::assertSame('+10,00 %', self::potentiel($tableau));
    }

    #[TestDox('RG-150 — Aucune ligne retenue : « — »')]
    public function testRG150AucuneLigneRetenue(): void
    {
        self::assertSame('—', self::potentiel(self::composer([self::ligne('LVMH', '700', '2')])));
    }

    #[TestDox('RG-150 — Ligne de valeur actuelle 0,00 € : poids nul ; toutes les lignes retenues à 0,00 € : « — »')]
    public function testRG150PoidsNul(): void
    {
        $unePesante = self::composer([self::ligne('LVMH', '700', '2', central: '770'), self::ligne('Nulle', '0', '1', central: '100', coursEur: '0')]);
        $toutesNulles = self::composer([self::ligne('Nulle', '10', '1', central: '100', coursEur: '0')]);

        self::assertSame('+10,00 %', self::potentiel($unePesante));
        self::assertSame('—', self::potentiel($toutesNulles));
    }

    #[TestDox('RG-150 — Pondération par les valeurs actuelles arrondies au centime, écarts pris exacts, résultat arrondi à 2 décimales (moitié en s\'éloignant de zéro)')]
    public function testRG150Arrondis(): void
    {
        // Valeurs 100,00 € et 100,00 € (100,004 arrondi) ; écarts +43,405 % et +43,406 % : moyenne 43,4055 → +43,41 %.
        $tableau = self::composer([
            self::ligne('A', '100', '1', central: '143.405', coursEur: '100.004'),
            self::ligne('B', '100', '1', central: '143.406', coursEur: '100.004'),
        ]);

        self::assertSame('+43,41 %', self::potentiel($tableau));
        // Moitié négative : -43,405 % seul.
        self::assertSame('-43,41 %', self::potentiel(self::composer([self::ligne('C', '100', '1', central: '56.595')])));
    }

    #[TestDox('RG-150 — Écart nul : « 0,00 % » sans couleur')]
    public function testRG150EcartNul(): void
    {
        $tableau = self::composer([self::ligne('A', '100', '1', central: '100')]);

        self::assertSame('0,00 %', self::potentiel($tableau));
        self::assertSame('', new FormatExtension()->tendance($tableau->potentielMoyen));
    }

    #[TestDox('RG-150 / RG-147 — Une ligne cochée « N/A » est exclue du potentiel')]
    public function testRG150NonApplicableExclue(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '700', '2', central: '770'), self::ligne('NA', '10', '100', central: '1000', na: true)]);

        self::assertSame('+10,00 %', self::potentiel($tableau));
    }

    #[TestDox('RG-151 — Trois lignes détenues dont une « N/A » : « 1 / 2 » (CA : Une ligne non applicable)')]
    public function testRG151UneLigneNonApplicable(): void
    {
        $tableau = self::composer([
            self::ligne('LVMH', '700', '2', central: '770'),
            self::ligne('NVIDIA Corp.', '60', '10'),
            self::ligne('Air Liquide', '100', '1', central: '120', na: true),
        ]);

        self::assertSame(1, $tableau->avecObjectifCentral);
        self::assertSame(2, $tableau->totalRetenues);
    }

    #[TestDox('RG-151 — Bas et haut sans central : ne compte pas dans <n>, compte dans <total> ; central sans cours : compte dans <n> ; aucun central : « 0 / <total> »')]
    public function testRG151Comptes(): void
    {
        $basHaut = self::composer([self::ligne('A', '10', '1', bas: '5', haut: '20')]);
        $sansCours = self::composer([self::ligne('B', null, '1', central: '10')]);

        self::assertSame([0, 1], [$basHaut->avecObjectifCentral, $basHaut->totalRetenues]);
        self::assertSame([1, 1], [$sansCours->avecObjectifCentral, $sansCours->totalRetenues]);
    }

    #[TestDox('RG-147 / RG-151 — Toutes les lignes cochées « N/A » : « 0 / 0 » et potentiel « — »')]
    public function testRG147ToutesNonApplicables(): void
    {
        $tableau = self::composer([self::ligne('A', '10', '1', central: '20', na: true), self::ligne('B', '10', '1', na: true)]);

        self::assertSame([0, 0], [$tableau->avecObjectifCentral, $tableau->totalRetenues]);
        self::assertSame('—', self::potentiel($tableau));
        self::assertCount(2, $tableau->lignes);
    }

    private static function part(TableauObjectifs $tableau): ?string
    {
        return null === $tableau->partValeurConcernee ? null : new FormatExtension()->rendement($tableau->partValeurConcernee);
    }

    #[TestDox('RG-156 — LVMH 1 400,00 € avec central, NVIDIA Corp. 600,00 € sans, Air Liquide 5 000,00 € « N/A » : « 70,00 % » ; ligne « N/A » exclue des deux sommes (CA : Une ligne sans objectif central et une ligne non applicable)')]
    public function testRG156Exemple(): void
    {
        $tableau = self::composer([
            self::ligne('LVMH', '700', '2', central: '770'),
            self::ligne('NVIDIA Corp.', '60', '10'),
            self::ligne('Air Liquide', '1000', '5', central: '1200', na: true),
        ]);

        self::assertSame('70,00 %', self::part($tableau));
        self::assertSame([1, 2], [$tableau->avecObjectifCentral, $tableau->totalRetenues]);
    }

    /**
     * @return iterable<string, array{list<array{string, ?string, string, ?string, bool}>, ?string}>
     */
    public static function parts(): iterable
    {
        yield 'RG-156 — toutes les lignes ont un central : 100 %' => [[['A', '100', '1', '110', false], ['B', '50', '2', '55', false]], '100,00 %'];
        yield 'RG-156 — aucun central mais des valeurs : 0 %' => [[['A', '100', '1', null, false], ['B', '50', '2', null, false]], '0,00 %'];
        yield 'RG-156 — ligne sans valeur actuelle (sans cours) : ne pèse rien, avec ou sans central' => [[['A', '100', '1', '110', false], ['B', null, '1', '10', false], ['C', '100', '1', null, false], ['D', null, '1', null, false]], '50,00 %'];
        yield 'RG-156 — ligne à 0,00 € : poids nul' => [[['A', '0', '1', '10', false], ['B', '100', '1', null, false]], '0,00 %'];
        yield 'RG-156 — toutes les lignes sans valeur actuelle ou à 0,00 € : mention omise' => [[['A', '0', '1', '10', false], ['B', null, '1', '10', false]], null];
        yield 'RG-156 — toutes les lignes « N/A » (total nul) : mention omise' => [[['A', '100', '1', '110', true]], null];
        yield 'RG-156 — 88,945 % arrondi à 88,95 % (moitié en s\'éloignant de zéro)' => [[['A', '1778.90', '1', '1', false], ['B', '221.10', '1', null, false]], '88,95 %'];
        yield 'RG-156 — valeurs actuelles à plus de 2 décimales prises au centime (10,005 → 10,01 et 10,004 → 10,00 : 50,02 % et non 50,00 %)' => [[['A', '10.005', '1', '11', false], ['B', '10.004', '1', null, false]], '50,02 %'];
        yield 'RG-156 — arrondi à 100,00 % alors qu\'une ligne de faible valeur n\'a pas de central' => [[['A', '1000000', '1', '1', false], ['B', '0.01', '1', null, false]], '100,00 %'];
    }

    /**
     * @param list<array{string, ?string, string, ?string, bool}> $lignes [nom, cours, quantité, central, N/A]
     */
    #[TestDox('RG-156 — Part de la valeur concernée : cas limites')]
    #[DataProvider('parts')]
    public function testRG156Parts(array $lignes, ?string $attendu): void
    {
        $tableau = self::composer(array_map(static fn (array $l): array => self::ligne($l[0], $l[1], $l[2], central: $l[3], na: $l[4]), $lignes));

        self::assertSame($attendu, self::part($tableau));
    }

    #[TestDox('RG-156 — Ligne avec division d\'actions sans ratio (sans valeur actuelle) : ne pèse rien mais compte dans <n> / <total>')]
    public function testRG156SansValeurActuelleCompteDansLesLignes(): void
    {
        $tableau = self::composer([self::ligne('A', '100', '1', central: '110'), self::ligne('Division', '19.04', '1', central: '28.3', divisionSansRatio: true)]);

        self::assertSame('100,00 %', self::part($tableau));
        self::assertSame([2, 2], [$tableau->avecObjectifCentral, $tableau->totalRetenues]);
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function nonApplicables(): iterable
    {
        yield 'RG-157 — aucune ligne cochée' => [0, 2, 0];
        yield 'RG-157 — une ligne cochée' => [1, 2, 1];
        yield 'RG-157 — deux lignes cochées' => [2, 2, 2];
        yield 'RG-157 — toutes les lignes cochées' => [3, 0, 3];
    }

    #[TestDox('RG-157 — Nombre de lignes non applicables, avec <total> hors lignes cochées')]
    #[DataProvider('nonApplicables')]
    public function testRG157Comptage(int $cochees, int $totalAttendu, int $attendu): void
    {
        $lignes = [];
        for ($i = 0; $i < $cochees; ++$i) {
            $lignes[] = self::ligne('Cochée '.$i, '10', '1', central: '12', na: true);
        }
        for ($i = 0; $i < $totalAttendu; ++$i) {
            $lignes[] = self::ligne('Retenue '.$i, '10', '1');
        }
        $tableau = self::composer($lignes);

        self::assertSame($attendu, $tableau->nonApplicables);
        self::assertSame($totalAttendu, $tableau->totalRetenues);
    }

    #[TestDox('RG-157 — Une seule ligne détenue, cochée « N/A » : « 0 / 0 », une ligne non applicable, pas de part de la valeur concernée')]
    public function testRG157UneSeuleLigneCochee(): void
    {
        $tableau = self::composer([self::ligne('A', '10', '1', na: true)]);

        self::assertSame([0, 0, 1, null], [$tableau->avecObjectifCentral, $tableau->totalRetenues, $tableau->nonApplicables, self::part($tableau)]);
    }

    #[TestDox('RG-141 — Les lignes soldées n\'apparaissent pas ; RG-154 — messages de page vide')]
    public function testRG141RG154LignesSoldees(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '700', '2'), self::ligne('Soldée', '10', '1', soldee: true)]);
        $toutesSoldees = self::composer([self::ligne('Soldée', '10', '1', soldee: true)]);
        $aucune = self::composer([]);

        self::assertCount(1, $tableau->lignes);
        self::assertSame('LVMH', $tableau->lignes[0]->performance->ligne->instrument);
        self::assertTrue($toutesSoldees->aucuneDetenue());
        self::assertFalse($toutesSoldees->aucuneLigne());
        self::assertTrue($aucune->aucuneLigne());
        self::assertFalse($aucune->aucuneDetenue());
    }

    /**
     * @return iterable<string, array{string, string, string, ?string}>
     */
    public static function cours(): iterable
    {
        yield 'RG-143 — action cotée en euros' => ['EUR', '700', '700.00', '€'];
        yield 'RG-143 — action cotée en dollars, sans conversion en euros' => ['USD', '180', '180.00', 'USD'];
        yield 'RG-143 — Londres : livres' => ['GBP', '12.34', '12.34', 'GBP'];
        yield 'RG-143 — cours arrondi à 2 décimales' => ['EUR', '19.0449', '19.04', '€'];
        yield 'RG-143 — cours de 0,00' => ['EUR', '0', '0.00', '€'];
    }

    #[TestDox('RG-143 — Cours dans la devise de cotation, 2 décimales, « € » ou code de la devise')]
    #[DataProvider('cours')]
    public function testRG143Cours(string $devise, string $cours, string $attendu, ?string $suffixe): void
    {
        $tableau = self::composer([self::ligne('LVMH', $cours, '1', devise: $devise, coursEur: '162')]);

        self::assertSame($attendu, $tableau->lignes[0]->cours?->value);
        self::assertSame($suffixe, $tableau->lignes[0]->devise);
    }

    #[TestDox('RG-143 — Aucun cours : cours et devise absents (« — »)')]
    public function testRG143SansCours(): void
    {
        $tableau = self::composer([self::ligne('LVMH', null, '1')]);

        self::assertNull($tableau->lignes[0]->cours);
        self::assertNull($tableau->lignes[0]->devise);
        self::assertNull($tableau->lignes[0]->ecart);
    }

    #[TestDox('RG-143 — Cours récupéré avant la conservation de sa devise : cours et écart « — »')]
    public function testRG143CoursSansDevise(): void
    {
        [$performance, $objectif] = self::ligne('LVMH', '700', '1', central: '800');
        new \ReflectionProperty(Ligne::class, 'coursDevise')->setValue($performance->ligne, null);
        new \ReflectionProperty(Ligne::class, 'coursDeviseValeur')->setValue($performance->ligne, null);
        $tableau = TableauObjectifs::composer([$performance], [(int) $performance->ligne->getId() => $objectif ?? throw new \LogicException()]);

        self::assertNull($tableau->lignes[0]->cours);
        self::assertNull($tableau->lignes[0]->ecart);
        self::assertNull($tableau->lignes[0]->fourchette);
    }

    #[TestDox('RG-147 — Ligne « N/A » : objectifs affichés, écart et fourchette absents')]
    public function testRG147LigneNonApplicable(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '19.04', '1', bas: '10.8', central: '28.3', haut: '46.8', na: true)]);

        $ligne = $tableau->lignes[0];
        self::assertSame('28.3000', $ligne->central?->value);
        self::assertTrue($ligne->nonApplicable);
        self::assertNull($ligne->ecart);
        self::assertNull($ligne->fourchette);
    }

    #[TestDox('RG-148 — Ligne avec une division d\'actions sans ratio mais un cours : écart calculé normalement, valeur actuelle « — »')]
    public function testRG148DivisionSansRatio(): void
    {
        $tableau = self::composer([self::ligne('Division', '19.04', '1', central: '28.3', divisionSansRatio: true)]);

        self::assertNull($tableau->lignes[0]->performance->valeurActuelle);
        self::assertSame('48.63', $tableau->lignes[0]->ecart?->value);
    }

    #[TestDox('RG-141 — Écart, fourchette et objectifs d\'une ligne de la maquette')]
    public function testRG149Maquette(): void
    {
        $tableau = self::composer([self::ligne('LVMH', '19.04', '1', bas: '10.8', central: '28.3', haut: '46.8')]);

        $ligne = $tableau->lignes[0];
        self::assertSame('48.63', $ligne->ecart?->value);
        self::assertNotNull($ligne->fourchette);
        self::assertSame('48.6', $ligne->fourchette->positionCentral);
        self::assertSame('22.9', $ligne->fourchette->positionCours);
    }
}
