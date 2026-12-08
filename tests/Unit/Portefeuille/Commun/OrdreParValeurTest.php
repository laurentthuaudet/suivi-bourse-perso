<?php

declare(strict_types=1);

namespace App\Tests\Unit\Portefeuille\Commun;

use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Commun\OrdreParValeur;
use App\Portefeuille\Performance\CalculPerformance;
use App\Portefeuille\Performance\PerformanceLigne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OrdreParValeurTest extends TestCase
{
    /**
     * @param list<PerformanceLigne> $lignes
     *
     * @return list<string> noms d'instrument dans l'ordre
     */
    private static function noms(array $lignes): array
    {
        return array_map(static fn (PerformanceLigne $l): string => $l->ligne->instrument, $lignes);
    }

    private static function ligne(string $nom, string $isin, ?string $cours, string $quantite = '1', bool $divisionSansRatio = false): PerformanceLigne
    {
        $ligne = F::ligne($nom, $isin, $cours, null === $cours ? null : '2026-12-01');
        $operations = [F::achat($ligne, '2026-01-05', $quantite, '-100')];
        if ($divisionSansRatio) {
            $operations[] = F::division($ligne, '2026-02-01', null);
        }

        return CalculPerformance::ligne($ligne, OperationsLigne::depuis($operations));
    }

    #[TestDox('RG-142 — Valeur actuelle décroissante, puis lignes sans valeur actuelle (CA : Ligne sans valeur actuelle)')]
    public function testRG142ParValeurPuisSansValeur(): void
    {
        $lignes = [
            self::ligne('Air Liquide', 'FR0000120073', null),
            self::ligne('NVIDIA Corp.', 'US67066G1040', '60', '10'),
            self::ligne('LVMH', 'FR0000121014', '700', '2'),
        ];

        self::assertSame(['LVMH', 'NVIDIA Corp.', 'Air Liquide'], self::noms(OrdreParValeur::trier($lignes)));
    }

    #[TestDox('RG-142 — À valeur actuelle égale, par nom d\'instrument puis code ISIN')]
    public function testRG142EgaliteParNomPuisIsin(): void
    {
        $lignes = [
            self::ligne('Beta', 'FR0000000003', '100'),
            self::ligne('Alpha', 'FR0000000002', '100'),
            self::ligne('Alpha', 'FR0000000001', '100'),
        ];

        $ordre = OrdreParValeur::trier($lignes);

        self::assertSame(['Alpha', 'Alpha', 'Beta'], self::noms($ordre));
        self::assertSame(['FR0000000001', 'FR0000000002', 'FR0000000003'], array_map(static fn (PerformanceLigne $l): string => $l->ligne->isin, $ordre));
    }

    #[TestDox('RG-142 — Division d\'actions sans ratio (pas de valeur actuelle) : parmi les lignes sans valeur, par nom puis ISIN, en fin de tableau')]
    public function testRG142DivisionSansRatio(): void
    {
        $lignes = [
            self::ligne('Zeta', 'FR0000000009', '10', divisionSansRatio: true),
            self::ligne('Air Liquide', 'FR0000120073', null),
            self::ligne('LVMH', 'FR0000121014', '700'),
        ];

        self::assertSame(['LVMH', 'Air Liquide', 'Zeta'], self::noms(OrdreParValeur::trier($lignes)));
    }

    #[TestDox('RG-142 — Les valeurs sont comparées au centime, comme affichées')]
    public function testRG142AuCentime(): void
    {
        $lignes = [
            self::ligne('Beta', 'FR0000000002', '100.004'),
            self::ligne('Alpha', 'FR0000000001', '100.001'),
        ];

        self::assertSame(['Alpha', 'Beta'], self::noms(OrdreParValeur::trier($lignes)));
    }
}
