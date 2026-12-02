<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Change\FournisseurTauxChange;
use App\Cours\FournisseurCours;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\Fabrique;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ReseauInterditTest extends KernelTestCase
{
    #[TestDox('D7 — Aucun appel réseau en test : toute requête HTTP échoue')]
    public function testAucunAppelReseau(): void
    {
        $client = static::getContainer()->get(HttpClientInterface::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Appel réseau interdit en test');

        $client->request('GET', 'https://query1.finance.yahoo.com/v8/finance/chart/AI.PA')->getStatusCode();
    }

    #[TestDox('D7 — Sources en ligne remplacées par des doublures en mémoire en test')]
    public function testDoublures(): void
    {
        CoursEnMemoire::reinitialiser();
        TauxChangeEnMemoire::reinitialiser();
        CoursEnMemoire::definir('FR0000000001', '12.5', 'EUR', '2026-11-30');
        TauxChangeEnMemoire::publier('USD', '2026-11-27', '1.2');

        $cours = static::getContainer()->get(FournisseurCours::class)->coursDes([Fabrique::ligne()])['FR0000000001'] ?? null;
        $taux = static::getContainer()->get(FournisseurTauxChange::class)->taux('USD', new \DateTimeImmutable('2026-11-28'));

        self::assertSame('12.5', $cours?->valeur->value);
        self::assertSame('1.2', $taux?->value);
    }
}
