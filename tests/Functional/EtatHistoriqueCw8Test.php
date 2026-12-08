<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\EtatHistoriqueCw8Repository;
use PHPUnit\Framework\Attributes\TestDox;

/**
 * Jour du dernier rechargement complet de l'historique du CW8 (RG-159).
 */
final class EtatHistoriqueCw8Test extends TestFonctionnel
{
    #[TestDox('RG-159 — Aucun rechargement complet daté : date inconnue')]
    public function testRG159JamaisDate(): void
    {
        self::assertNull(static::getContainer()->get(EtatHistoriqueCw8Repository::class)->dernierRechargementComplet());
    }

    #[TestDox('RG-159 — Le jour du rechargement est conservé, et une nouvelle date remplace la précédente sans doublon')]
    public function testRG159DateConservee(): void
    {
        $etat = static::getContainer()->get(EtatHistoriqueCw8Repository::class);

        $etat->dater(new \DateTimeImmutable('2026-09-05'));
        self::assertSame('2026-09-05', $etat->dernierRechargementComplet()?->format('Y-m-d'));

        $etat->dater(new \DateTimeImmutable('2026-12-08'));
        self::assertSame('2026-12-08', $etat->dernierRechargementComplet()?->format('Y-m-d'));
        self::assertSame(1, $this->entityManager()->getConnection()->fetchOne('SELECT COUNT(*) FROM etat_historique_cw8'));
    }
}
