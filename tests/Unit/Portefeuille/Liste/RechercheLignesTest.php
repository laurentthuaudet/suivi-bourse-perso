<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Liste;

use App\Portefeuille\Detention\ParcoursQuantites;
use App\Portefeuille\Detention\PeriodesDetention;
use App\Portefeuille\Liste\EtatListe;
use App\Portefeuille\Liste\RechercheLignes;
use App\Portefeuille\Performance\IndicateursListe;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RechercheLignesTest extends TestCase
{
    /**
     * @param list<string> $attendu
     */
    #[DataProvider('recherches')]
    #[TestDox('RG-73 — Recherche par nom ou code ISIN')]
    public function testRG73Recherche(string $saisie, array $attendu): void
    {
        $etat = new EtatListe(recherche: $saisie);

        $noms = array_map(
            static fn (PerformanceLigne $l): string => $l->ligne->instrument,
            RechercheLignes::filtrer(self::portefeuille(), $etat->mots()),
        );

        self::assertSame($attendu, $noms);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function recherches(): iterable
    {
        $lvmh = 'LVMH Moët Hennessy Louis Vuitton SE';

        yield 'RG-73 — « moet » sans accent' => ['moet', [$lvmh]];
        yield 'RG-73 — « MOËT » en capitales accentuées' => ['MOËT', [$lvmh]];
        yield 'RG-73 — « Moët »' => ['Moët', [$lvmh]];
        yield 'RG-73 — partie d\'un mot : « vuit »' => ['vuit', [$lvmh]];
        yield 'RG-73 — partie du code ISIN : « 120578 »' => ['120578', ['Sanofi']];
        yield 'RG-73 — préfixe d\'ISIN commun : « FR0000 »' => ['FR0000', [$lvmh, 'Sanofi']];
        yield 'RG-73 — plusieurs mots dans le désordre : « vuitton lvmh »' => ['vuitton lvmh', [$lvmh]];
        yield 'RG-73 — nom et ISIN : « sanofi FR00 »' => ['sanofi FR00', ['Sanofi']];
        yield 'RG-73 — deux mots sans ligne commune : « sanofi lvmh »' => ['sanofi lvmh', []];
        yield 'RG-73 — ISIN saisi avec espaces : « FR00 0012 0578 »' => ['FR00 0012 0578', ['Sanofi']];
        yield 'RG-73 — espaces au début, à la fin et répétés' => ['   vuitton     lvmh   ', [$lvmh]];
        yield 'RG-73 — champ vide : toutes les lignes' => ['', [$lvmh, 'Sanofi', 'NVIDIA Corp.', 'L\'Oréal']];
        yield 'RG-73 — que des espaces : toutes les lignes' => ['   ', [$lvmh, 'Sanofi', 'NVIDIA Corp.', 'L\'Oréal']];
        yield 'RG-73 — ponctuation : « corp »' => ['corp', ['NVIDIA Corp.']];
        yield 'RG-73 — ponctuation : « corp. »' => ['corp.', ['NVIDIA Corp.']];
        yield 'RG-73 — « loreal » ne trouve pas « L\'Oréal »' => ['loreal', []];
        yield 'RG-73 — « l\'oreal » trouve « L\'Oréal »' => ['l\'oreal', ['L\'Oréal']];
        yield 'RG-73 — « % » sans rôle de joker' => ['%', []];
        yield 'RG-73 — « _ » sans rôle de joker' => ['_', []];
        yield 'RG-73 — « * » sans rôle de joker' => ['*', []];
        yield 'RG-73 — « ? » sans rôle de joker' => ['?', []];
        yield 'RG-73 — « s_nofi » ne trouve pas Sanofi' => ['s_nofi', []];
        yield 'RG-73 — le statut n\'est pas cherché : « soldée »' => ['soldée', []];
        yield 'RG-73 — le statut n\'est pas cherché : « détenue »' => ['détenue', []];
    }

    #[TestDox('RG-73 — Le mot « soldée » ne trouve que les lignes dont le nom le contient')]
    public function testRG73StatutNonCherche(): void
    {
        $lignes = [...self::portefeuille(), self::ligne('Ligne soldée fictive', 'FR0000000099')];

        self::assertSame(['Ligne soldée fictive'], array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, RechercheLignes::filtrer($lignes, ['soldée'])));
    }

    #[TestDox('RG-73 — Le filtre garde l\'ordre en cours des lignes')]
    public function testRG73GardeLOrdre(): void
    {
        $lignes = array_reverse(self::portefeuille());

        self::assertSame(
            ['Sanofi', 'LVMH Moët Hennessy Louis Vuitton SE'],
            array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, RechercheLignes::filtrer($lignes, ['FR0000'])),
        );
    }

    #[DataProvider('normalisations')]
    #[TestDox('RG-73 — Normalisation : décomposition, sans signes diacritiques, minuscules (le navigateur applique la même)')]
    public function testRG73Normalisation(string $texte, string $attendu): void
    {
        self::assertSame($attendu, RechercheLignes::normaliser($texte));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function normalisations(): iterable
    {
        yield 'RG-73 — « Moët »' => ['Moët', 'moet'];
        yield 'RG-73 — « É » majuscule accentuée' => ['É', 'e'];
        yield 'RG-73 — lettre déjà décomposée (e + accent combinant)' => ["e\u{0301}", 'e'];
        yield 'RG-73 — « Œuvre » : la ligature n\'est pas décomposée' => ['Œuvre', 'œuvre'];
        yield 'RG-73 — « Æ » : la ligature n\'est pas décomposée' => ['Æon', 'æon'];
        yield 'RG-73 — « ß » inchangé' => ['Straße', 'straße'];
        yield 'RG-73 — « İ » (I pointé turc) : le point disparaît' => ['İstanbul', 'istanbul'];
        yield 'RG-73 — cédille, tilde et tréma' => ['Çà Ñ Ü', 'ca n u'];
        yield 'RG-73 — grec : sigma final' => ['ΟΔΥΣΣΕΥΣ', 'οδυσσευς'];
        yield 'RG-73 — ponctuation et chiffres inchangés' => ['L\'Oréal 3.5%', 'l\'oreal 3.5%'];
    }

    #[TestDox('RG-73 — Texte de la ligne : nom et code ISIN normalisés, séparés par un espace')]
    public function testRG73Texte(): void
    {
        self::assertSame('lvmh moet hennessy louis vuitton se fr0000121014', RechercheLignes::texte(self::portefeuille()[0]));
    }

    /**
     * @return list<PerformanceLigne>
     */
    private static function portefeuille(): array
    {
        return [
            self::ligne('LVMH Moët Hennessy Louis Vuitton SE', 'FR0000121014'),
            self::ligne('Sanofi', 'FR0000120578', quantite: '0'),
            self::ligne('NVIDIA Corp.', 'US67066G1040'),
            self::ligne('L\'Oréal', 'FR0010307819'),
        ];
    }

    private static function ligne(string $nom, string $isin, string $quantite = '1'): PerformanceLigne
    {
        return new PerformanceLigne(F::ligne($nom, $isin), F::nombre($quantite), false, F::nombre('0'), F::nombre('0'), null, null, null, null, false, null, [], 0, 0, [], PeriodesDetention::depuis(ParcoursQuantites::parcourir([])), new IndicateursListe(0, null));
    }
}
