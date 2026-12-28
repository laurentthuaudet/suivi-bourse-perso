<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\CoursObtenu;
use App\Cours\YahooFournisseurCours;
use App\Entity\Ligne;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class YahooFournisseurCoursTest extends TestCase
{
    private const string ISIN = 'FR0000120073';

    #[TestDox('RG-16 — Symbole et place de cotation de l\'export convertis en symbole Yahoo')]
    #[DataProvider('symboles')]
    public function testRG16Ticker(?string $symbole, ?string $attendu): void
    {
        self::assertSame($attendu, YahooFournisseurCours::ticker($symbole));
    }

    /**
     * @return iterable<string, array{?string, ?string}>
     */
    public static function symboles(): iterable
    {
        yield 'Paris' => ['AI:xpar', 'AI.PA'];
        yield 'Nasdaq' => ['NVDA:xnas', 'NVDA'];
        yield 'Xetra' => ['SAP:xetr', 'SAP.DE'];
        yield 'Tokyo' => ['9984:xtks', '9984.T'];
        yield 'Tokyo, code avec lettre' => ['285A:xtks', '285A.T'];
        yield 'Singapour' => ['BS6:xses', 'BS6.SI'];
        yield 'Hong Kong, cinq chiffres ramenés à quatre' => ['00992:xhkg', '0992.HK'];
        yield 'Hong Kong, zéros non significatifs complétés à quatre chiffres' => ['00005:xhkg', '0005.HK'];
        yield 'Hong Kong, quatre chiffres utiles' => ['01361:xhkg', '1361.HK'];
        yield 'Hong Kong, cinq chiffres utiles' => ['80700:xhkg', '80700.HK'];
        yield 'Toronto' => ['PXT:xtse', 'PXT.TO'];
        yield 'Toronto, classe d\'actions' => ['TECK_B:xtse', 'TECK-B.TO'];
        yield 'TSX Venture' => ['HME:xtsx', 'HME.V'];
        yield 'Australie' => ['YAL:xasx', 'YAL.AX'];
        yield 'Stockholm' => ['INVE_A:xome', 'INVE-A.ST'];
        yield 'place inconnue' => ['ABC:xzzz', null];
        yield 'sans place' => ['ABC', null];
        yield 'aucun symbole' => [null, null];
    }

    #[TestDox('RG-16 — Cours obtenu par symbole : valeur, devise de la réponse et date de la place')]
    public function testRG16CoursParSymbole(): void
    {
        $client = new MockHttpClient([self::chart(200.5, 'USD', 'America/New_York', '2026-11-30 16:00:00')], 'https://yahoo.test');

        $cours = self::coursDe($client, 'NVDA:xnas');

        self::assertNotNull($cours);
        self::assertSame('200.5', $cours->valeur->value);
        self::assertSame('USD', $cours->devise);
        self::assertSame('2026-11-30', $cours->date->format('Y-m-d'));
    }

    #[TestDox('RG-16 — Cours de Londres publié en pence ramené en livres')]
    public function testRG16PenceEnLivres(): void
    {
        $client = new MockHttpClient([self::chart(1234.5, 'GBp', 'Europe/London', '2026-11-30 16:30:00')], 'https://yahoo.test');

        $cours = self::coursDe($client, 'SHEL:xlon');

        self::assertNotNull($cours);
        self::assertSame('GBP', $cours->devise);
        self::assertSame('12.345000', $cours->valeur->value);
    }

    #[TestDox('RG-16 — Place inconnue : secours par le code ISIN')]
    public function testRG16SecoursParIsin(): void
    {
        $recherche = new JsonMockResponse(['quotes' => [['symbol' => 'FUND', 'quoteType' => 'MUTUALFUND'], ['symbol' => 'AI.PA', 'quoteType' => 'EQUITY']]]);
        $chart = self::chart(180.0, 'EUR', 'Europe/Paris', '2026-11-30 17:35:00');
        $client = new MockHttpClient([$recherche, $chart], 'https://yahoo.test');

        $cours = self::coursDe($client, 'AI:xzzz');

        self::assertNotNull($cours);
        self::assertSame('EUR', $cours->devise);
        self::assertStringContainsString('q='.self::ISIN, $recherche->getRequestUrl());
        self::assertStringContainsString('/v8/finance/chart/AI.PA', $chart->getRequestUrl());
    }

    #[TestDox('RG-16 — Plusieurs lignes : requêtes lancées ensemble, un cours par code ISIN')]
    public function testRG16PlusieursLignes(): void
    {
        $client = new MockHttpClient([
            self::chart(200.5, 'USD', 'America/New_York', '2026-11-30 16:00:00'),
            self::chart(180.0, 'EUR', 'Europe/Paris', '2026-11-30 17:35:00'),
        ], 'https://yahoo.test');

        $cours = new YahooFournisseurCours($client, new MockClock('2026-12-09 10:00:00', 'UTC'))->coursDes([
            new Ligne('US67066G1040', 'NVIDIA Corp.', 'NVDA:xnas', new \DateTimeImmutable('2026-01-01')),
            new Ligne(self::ISIN, 'Air Liquide SA', 'AI:xpar', new \DateTimeImmutable('2026-01-01')),
        ]);

        self::assertSame(['US67066G1040' => 'USD', self::ISIN => 'EUR'], array_map(static fn (CoursObtenu $c): string => $c->devise, $cours));
        self::assertSame(2, $client->getRequestsCount());
    }

    #[TestDox('RG-17 — Source injoignable, action introuvable, HTTP 429 ou réponse illisible : cours indisponible')]
    #[DataProvider('echecs')]
    public function testRG17CoursIndisponible(MockResponse ...$reponses): void
    {
        $client = new MockHttpClient($reponses, 'https://yahoo.test');

        self::assertNull(self::coursDe($client, 'NVDA:xnas'));
    }

    /**
     * @return iterable<string, list<MockResponse>>
     */
    public static function echecs(): iterable
    {
        yield 'injoignable' => [new MockResponse('', ['error' => 'Connexion impossible']), new MockResponse('', ['error' => 'Connexion impossible'])];
        yield 'symbole inconnu, ISIN introuvable' => [new JsonMockResponse(['chart' => ['result' => null, 'error' => ['code' => 'Not Found']]], ['http_code' => 404]), new JsonMockResponse(['quotes' => []])];
        yield 'HTTP 429' => [new MockResponse('Too Many Requests', ['http_code' => 429]), new MockResponse('Too Many Requests', ['http_code' => 429])];
        yield 'JSON tronqué' => [new MockResponse('{"chart": {"result": [{"meta"'), new MockResponse('{"quotes": [')];
        yield 'prix absent' => [new JsonMockResponse(['chart' => ['result' => [['meta' => ['currency' => 'USD']]]]]), new JsonMockResponse(['quotes' => []])];
    }

    #[TestDox('RG-16 / RG-17 — Actualisation bornée à 10 s au total : chaque requête reçoit le temps restant, qui diminue d\'une étape à l\'autre')]
    public function testRG16RG17ActualisationBornee(): void
    {
        $restes = [];
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $client = new MockHttpClient(static function (string $methode, string $url, array $options) use (&$restes, $horloge): MockResponse {
            self::assertIsFloat($options['max_duration']);
            self::assertIsFloat($options['timeout']);
            $restes[] = [$options['max_duration'], $options['timeout']];
            $horloge->sleep(0.1);

            return new MockResponse('', ['http_code' => 404]);
        }, 'https://yahoo.test');

        self::assertNull(self::coursDe($client, 'NVDA:xnas', $horloge));

        // 1. « chart » par symbole, 2. recherche par code ISIN : les deux partagent le même délai.
        self::assertCount(2, $restes);
        foreach ($restes as [$maxDuration, $timeout]) {
            self::assertGreaterThan(0.0, $maxDuration);
            self::assertLessThanOrEqual(10.0, $maxDuration);
            self::assertSame($maxDuration, $timeout);
        }
        self::assertLessThan($restes[0][0] - 0.09, $restes[1][0], 'Le second temps restant tient compte de l\'attente de la première étape.');
    }

    #[TestDox('RG-16 / RG-17 — Borne de 10 s atteinte après la première étape : la recherche par code ISIN n\'est pas lancée')]
    public function testRG16RG17BorneAtteinte(): void
    {
        $demandes = 0;
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $client = new MockHttpClient(static function () use (&$demandes, $horloge): MockResponse {
            ++$demandes;
            $horloge->sleep(10.5);

            return new MockResponse('', ['http_code' => 404]);
        }, 'https://yahoo.test');

        self::assertNull(self::coursDe($client, 'NVDA:xnas', $horloge));
        self::assertSame(1, $demandes);
    }

    private static function coursDe(MockHttpClient $client, string $symbole, ?MockClock $horloge = null): ?CoursObtenu
    {
        return new YahooFournisseurCours($client, $horloge ?? new MockClock('2026-12-09 10:00:00', 'UTC'))->coursDes([new Ligne(self::ISIN, 'Action fictive', $symbole, new \DateTimeImmutable('2026-01-01'))])[self::ISIN] ?? null;
    }

    private static function chart(float $prix, string $devise, string $fuseau, string $heureLocale): JsonMockResponse
    {
        $horodatage = new \DateTimeImmutable($heureLocale, new \DateTimeZone($fuseau))->getTimestamp();

        return new JsonMockResponse(['chart' => ['result' => [['meta' => [
            'regularMarketPrice' => $prix,
            'regularMarketTime' => $horodatage,
            'currency' => $devise,
            'exchangeTimezoneName' => $fuseau,
        ]]], 'error' => null]]);
    }
}
