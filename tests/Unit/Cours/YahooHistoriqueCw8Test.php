<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\YahooHistoriqueCw8;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class YahooHistoriqueCw8Test extends TestCase
{
    /**
     * @return iterable<string, array{string, ?string, string, string}>
     */
    public static function periodes(): iterable
    {
        yield 'sans fin : du jour demandé à demain' => ['2020-02-01', null, '2020-02-01 00:00:00', '2026-12-07 10:00:00'];
        yield 'avec fin (remontée) : jusqu\'au jour de fin à minuit de Paris' => ['2019-05-01', '2020-01-31', '2019-05-01 00:00:00', '2020-01-31 00:00:00'];
    }

    #[DataProvider('periodes')]
    #[TestDox('RG-106 / RG-158 — Requête sur CW8.PA : period1 = jour demandé à minuit de Paris (sans marge), period2 = jour de fin à minuit de Paris ou demain, interval=1d, jamais range')]
    public function testRG106Requete(string $du, ?string $au, string $debutParis, string $fin): void
    {
        $reponse = self::historique([['2026-11-30 09:00:00', 83.92]]);
        $client = new MockHttpClient($reponse, 'https://yahoo.test');

        self::lire($client, $du, $au);

        $url = $reponse->getRequestUrl();
        self::assertStringContainsString('/v8/finance/chart/CW8.PA?', $url);
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);
        self::assertSame('1d', $parametres['interval']);
        self::assertArrayNotHasKey('range', $parametres);
        self::assertSame(new \DateTimeImmutable($debutParis, new \DateTimeZone('Europe/Paris'))->getTimestamp(), (int) $parametres['period1']);
        $fuseauFin = null === $au ? 'UTC' : 'Europe/Paris';
        self::assertSame(new \DateTimeImmutable($fin, new \DateTimeZone($fuseauFin))->getTimestamp(), (int) $parametres['period2']);
    }

    #[TestDox('RG-106 — Cours par jour de la bourse (fuseau de la place), clôture à la valeur décimale lue')]
    public function testRG106Lecture(): void
    {
        $client = new MockHttpClient(self::historique([['2026-11-27 09:00:00', 83.919998168945], ['2026-11-30 09:00:00', 84.5], ['2026-12-01 00:30:00', 85]]), 'https://yahoo.test');

        $cours = self::lire($client);

        self::assertNotNull($cours);
        self::assertSame(['2026-11-27', '2026-11-30', '2026-12-01'], array_keys($cours));
        self::assertSame('84.5', $cours['2026-11-30']->value);
        self::assertSame('83.92', $cours['2026-11-27']->round(2)->value);
    }

    #[TestDox('RG-106 — Clôture nulle ou non positive ignorée : le jour n\'a pas de cours')]
    public function testRG106ClotureNulleIgnoree(): void
    {
        $client = new MockHttpClient(self::historique([['2026-11-27 09:00:00', 83.9], ['2026-11-30 09:00:00', null], ['2026-12-01 09:00:00', 0.0], ['2026-12-02 09:00:00', -3.0]]), 'https://yahoo.test');

        $cours = self::lire($client);

        self::assertNotNull($cours);
        self::assertSame(['2026-11-27'], array_keys($cours));
    }

    #[TestDox('RG-107 — Source injoignable, HTTP 429 ou 500, JSON illisible, devise autre que l\'euro, réponse vide : aucun historique')]
    #[DataProvider('echecs')]
    public function testRG107Indisponible(MockResponse $reponse): void
    {
        self::assertNull(self::lire(new MockHttpClient($reponse, 'https://yahoo.test')));
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function echecs(): iterable
    {
        yield 'injoignable' => [new MockResponse('', ['error' => 'Connexion impossible'])];
        yield 'HTTP 429' => [new MockResponse('Too Many Requests', ['http_code' => 429])];
        yield 'HTTP 500' => [new MockResponse('Erreur', ['http_code' => 500])];
        yield 'JSON tronqué' => [new MockResponse('{"chart": {"result": [{"meta"')];
        yield 'devise autre que l\'euro' => [self::historique([['2026-11-30 09:00:00', 83.9]], 'USD')];
        yield 'aucun cours' => [self::historique([])];
        yield 'aucun cours exploitable' => [self::historique([['2026-11-30 09:00:00', null]])];
        yield 'résultat absent' => [new JsonMockResponse(['chart' => ['result' => null, 'error' => ['code' => 'Not Found']]], ['http_code' => 404])];
        yield 'fuseau inconnu' => [new JsonMockResponse(['chart' => ['result' => [['meta' => ['currency' => 'EUR', 'exchangeTimezoneName' => 'Nulle/Part'], 'timestamp' => [1_700_000_000], 'indicators' => ['quote' => [['close' => [83.9]]]]]]]])];
    }

    #[TestDox('RG-107 — Délai dépassé : aucun historique ; la requête est bornée à 10 s')]
    public function testRG107DelaiDepasse(): void
    {
        $options = [];
        $client = new MockHttpClient(static function (string $methode, string $url, array $parametres) use (&$options): MockResponse {
            $options = $parametres;

            return new MockResponse('', ['error' => 'Délai dépassé']);
        }, 'https://yahoo.test');

        self::assertNull(self::lire($client));
        self::assertSame(10.0, $options['max_duration']);
        self::assertSame(10.0, $options['timeout']);
    }

    /**
     * @return array<string, Number>|null
     */
    private static function lire(MockHttpClient $client, string $du = '2026-11-30', ?string $au = null): ?array
    {
        $horloge = new MockClock('2026-12-06 10:00:00', 'UTC');

        return new YahooHistoriqueCw8($client, $horloge)->demander(new \DateTimeImmutable($du), null === $au ? null : new \DateTimeImmutable($au))->cours();
    }

    /**
     * Réponse sur le modèle de la réponse réelle de Yahoo : un point par jour coté, horodaté à l'ouverture de la place de Paris.
     *
     * @param list<array{string, float|null}> $points heure locale de Paris et clôture
     */
    private static function historique(array $points, string $devise = 'EUR'): JsonMockResponse
    {
        $fuseau = new \DateTimeZone('Europe/Paris');

        return new JsonMockResponse(['chart' => ['result' => [[
            'meta' => ['currency' => $devise, 'symbol' => 'CW8.PA', 'exchangeTimezoneName' => 'Europe/Paris'],
            'timestamp' => array_map(static fn (array $p): int => new \DateTimeImmutable($p[0], $fuseau)->getTimestamp(), $points),
            'indicators' => ['quote' => [['close' => array_map(static fn (array $p): ?float => $p[1], $points)]]],
        ]], 'error' => null]]);
    }
}
