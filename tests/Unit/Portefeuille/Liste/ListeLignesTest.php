<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Liste\ColonneTri;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Liste\LigneListee;
use App\Portefeuille\Liste\ListeLignes;
use App\Portefeuille\Liste\SensTri;
use App\Portefeuille\Performance\IndicateursListe;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ListeLignesTest extends TestCase
{
    #[TestDox('RG-26 — Ordre par défaut : lignes dans l\'ordre reçu, rang 0, 1, 2 ; aucune écartée')]
    public function testRG26OrdreParDefaut(): void
    {
        $liste = ListeLignes::composer(self::portefeuille(), new EtatListe());

        self::assertSame(['FR1', 'FR2', 'FR3'], self::isins($liste));
        self::assertSame([0, 1, 2], array_map(static fn (LigneListee $l): int => $l->rang, $liste));
        self::assertSame([true, true, true], array_map(static fn (LigneListee $l): bool => $l->visible, $liste));
    }

    #[TestDox('RG-69 / RG-73 — Tri et recherche : toutes les lignes dans l\'ordre du tri, celles que la recherche écarte marquées invisibles, rang par défaut conservé')]
    public function testRG69RG73TriEtRecherche(): void
    {
        $liste = ListeLignes::composer(self::portefeuille(), new EtatListe(ColonneTri::Instrument, SensTri::Decroissant, 'oreal fr3'));

        self::assertSame(['FR3', 'FR2', 'FR1'], self::isins($liste));
        self::assertSame([true, false, false], array_map(static fn (LigneListee $l): bool => $l->visible, $liste));
        self::assertSame([2, 1, 0], array_map(static fn (LigneListee $l): int => $l->rang, $liste));
        self::assertSame('oreal fr3', $liste[0]->recherche);
        self::assertSame(0, $liste[0]->positions['instrument-desc']);
    }

    #[TestDox('RG-73 — Recherche de mots vides ou espaces : toutes les lignes sont visibles')]
    public function testRG73EspacesSeuls(): void
    {
        $liste = ListeLignes::composer(self::portefeuille(), new EtatListe(recherche: '   '));

        self::assertSame([true, true, true], array_map(static fn (LigneListee $l): bool => $l->visible, $liste));
    }

    /**
     * @return list<PerformanceLigne>
     */
    private static function portefeuille(): array
    {
        return [
            self::ligne('Danone', 'FR1'),
            self::ligne('LVMH', 'FR2'),
            self::ligne('Oréal', 'FR3'),
        ];
    }

    private static function ligne(string $nom, string $isin): PerformanceLigne
    {
        return new PerformanceLigne(F::ligne($nom, $isin), F::nombre('1'), false, F::nombre('0'), F::nombre('0'), null, null, null, null, false, null, [], 0, 0, [], PeriodesDetention::depuis(ParcoursQuantites::parcourir([])), new IndicateursListe(0, null));
    }

    /**
     * @param list<LigneListee> $liste
     *
     * @return list<string>
     */
    private static function isins(array $liste): array
    {
        return array_map(static fn (LigneListee $l): string => $l->performance->ligne->isin, $liste);
    }
}
