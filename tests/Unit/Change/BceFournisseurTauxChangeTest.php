<?php

declare(strict_types=1);

namespace App\Tests\Unit\Change;

use App\Change\BceFournisseurTauxChange;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class BceFournisseurTauxChangeTest extends TestCase
{
    private const string CSV = <<<'CSV'
        KEY,FREQ,CURRENCY,CURRENCY_DENOM,EXR_TYPE,EXR_SUFFIX,TIME_PERIOD,OBS_VALUE,OBS_STATUS
        EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,2026-03-05,1.0800,A
        EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,2026-03-06,1.1111,A
        CSV;

    #[TestDox('RG-07 / RG-18 — Taux BCE du jour, et dernier publié avant un samedi')]
    #[DataProvider('jours')]
    public function testRG07RG18TauxBce(string $jour, string $attendu): void
    {
        $client = new MockHttpClient(new MockResponse(self::CSV), 'https://bce.test');

        $taux = self::tauxUsd($client, $jour);

        self::assertSame($attendu, $taux?->value);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function jours(): iterable
    {
        yield 'jour publié' => ['2026-03-06', '1.1111'];
        yield 'samedi sans taux publié' => ['2026-03-07', '1.1111'];
    }

    #[TestDox('RG-07 / RG-18 — Requête BCE : série quotidienne de la devise, fenêtre se terminant au jour demandé')]
    public function testRG07RG18Requete(): void
    {
        $reponse = new MockResponse(self::CSV);
        self::tauxUsd(new MockHttpClient($reponse, 'https://bce.test'), '2026-03-07');

        self::assertStringStartsWith('https://bce.test/service/data/EXR/D.USD.EUR.SP00.A?', $reponse->getRequestUrl());
        self::assertStringContainsString('endPeriod=2026-03-07', $reponse->getRequestUrl());
        self::assertStringContainsString('format=csvdata', $reponse->getRequestUrl());
    }

    #[TestDox('RG-18 — Demande groupée : au plus 14 jours avant le jour du cours, comme pour un jour seul ; code de devise invalide sans demande')]
    public function testRG18DemandeGroupeeBorneeParJourDeCours(): void
    {
        $fournisseur = new BceFournisseurTauxChange(new MockHttpClient(new MockResponse(self::CSV), 'https://bce.test'));

        $taux = $fournisseur->tauxGroupes([
            'quatorze jours' => ['USD', new \DateTimeImmutable('2026-03-20')],
            'quinze jours' => ['USD', new \DateTimeImmutable('2026-03-21')],
            'code invalide' => ['GBp', new \DateTimeImmutable('2026-03-06')],
        ]);

        self::assertSame(['quatorze jours'], array_keys($taux));
        self::assertSame('1.1111', $taux['quatorze jours']->value);
        self::assertSame([], new BceFournisseurTauxChange(new MockHttpClient([], 'https://bce.test'))->tauxGroupes(['x' => ['GBp', new \DateTimeImmutable('2026-03-06')]]));
    }

    #[TestDox('RG-07 / RG-18 — Source injoignable, erreur HTTP ou réponse vide : taux indisponible')]
    #[DataProvider('echecs')]
    public function testRG07RG18TauxIndisponible(MockResponse $reponse): void
    {
        $taux = self::tauxUsd(new MockHttpClient($reponse, 'https://bce.test'), '2026-03-02');

        self::assertNull($taux);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function echecs(): iterable
    {
        yield 'injoignable' => [new MockResponse('', ['error' => 'Connexion impossible'])];
        yield 'aucun résultat (404)' => [new MockResponse('No results found.', ['http_code' => 404])];
        yield 'erreur serveur' => [new MockResponse('', ['http_code' => 503])];
        yield 'réponse vide' => [new MockResponse('')];
        yield 'en-têtes inattendus' => [new MockResponse("A,B\n1,2")];
    }

    private static function tauxUsd(MockHttpClient $client, string $jour): ?Number
    {
        return new BceFournisseurTauxChange($client)->tauxGroupes(['usd' => ['USD', new \DateTimeImmutable($jour)]])['usd'] ?? null;
    }
}
