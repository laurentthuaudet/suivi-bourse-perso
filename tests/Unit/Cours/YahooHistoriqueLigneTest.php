<?php

declare(strict_types=1);

namespace App\Tests\Unit\Cours;

use App\Cours\IssueHistorique;
use App\Cours\PeriodeHistorique;
use App\Cours\ReponseHistorique;
use App\Cours\YahooHistoriqueLigne;
use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Historique d'une ligne chez Yahoo : cours tels que cotés, divisions, trois issues (RG-180, RG-183, RG-186, RG-190).
 * Réponses : fixtures de tests/Fixtures/yahoo (NVIDIA, division 10:1 du 10/06/2024) ou construites sur la même forme.
 */
final class YahooHistoriqueLigneTest extends TestCase
{
    private const string FIXTURES = __DIR__.'/../../Fixtures/yahoo/';

    // RG-180 — Requête

    #[TestDox('RG-180 — Requête : period1 = début à minuit de Paris, period2 = demain, interval=1d, events=split, jamais range ; délai propre de 10 s')]
    public function testRG180Requete(): void
    {
        $options = [];
        $url = '';
        $client = new MockHttpClient(static function (string $methode, string $adresse, array $parametres) use (&$options, &$url): MockResponse {
            $options = $parametres;
            $url = $adresse;

            return new MockResponse((string) file_get_contents(self::FIXTURES.'nvda-sans-evenements.json'));
        }, 'https://yahoo.test');

        self::lire($client, '2024-06-03');

        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);
        self::assertStringContainsString('/v8/finance/chart/NVDA?', $url);
        self::assertSame(new \DateTimeImmutable('2024-06-03', new \DateTimeZone('Europe/Paris'))->getTimestamp(), (int) $parametres['period1']);
        self::assertSame(new \DateTimeImmutable('2026-12-10 10:00:00', new \DateTimeZone('UTC'))->getTimestamp(), (int) $parametres['period2']);
        self::assertSame('1d', $parametres['interval']);
        self::assertSame('split', $parametres['events']);
        self::assertArrayNotHasKey('range', $parametres);
        self::assertEqualsWithDelta(10.0, $options['max_duration'], 1.0);
    }

    #[TestDox('RG-180 — Division de ratio 10 du 10/06/2024 publiée par Yahoo : cours du 07/06/2024 conservé à 1 208,88 (coté), pas 120,89 (corrigé) ; la division du jour même n\'est pas appliquée à son cours')]
    public function testRG180CoursTelsQueCotes(): void
    {
        $reponse = self::lire(new MockHttpClient(self::fixture('nvda-2024-06-split-10-1.json'), 'https://yahoo.test'), '2024-06-03');

        self::assertSame(IssueHistorique::Obtenu, $reponse->issue);
        self::assertSame('USD', $reponse->devise);
        self::assertSame('1208.88', Decimal::compact($reponse->cours['2024-06-07']));
        self::assertSame('1161', Decimal::compact($reponse->cours['2024-06-04']));
        self::assertSame('121.79', Decimal::compact($reponse->cours['2024-06-10']));
        self::assertSame('131.88', Decimal::compact($reponse->cours['2024-06-14']));
        self::assertCount(10, $reponse->cours);
    }

    #[TestDox('RG-180 — Deux divisions successives (4:1 du 20/07/2021 et 10:1 du 10/06/2024) : chaque cours reconstitué avec toutes les divisions postérieures à son jour (facteur 40 avant 2021)')]
    public function testRG180DeuxDivisions(): void
    {
        $reponse = self::lire(new MockHttpClient(self::fixture('nvda-2021-2024-deux-divisions.json'), 'https://yahoo.test'), '2021-07-19');

        self::assertSame('187.5', Decimal::compact($reponse->cours['2021-07-19']));
        self::assertSame('187', Decimal::compact($reponse->cours['2021-07-20']));
        self::assertSame('1208.88', Decimal::compact($reponse->cours['2024-06-07']));
    }

    #[TestDox('RG-180 — Clôtures corrigées en simple précision (0,20325000584126 et 0,013250000774860382 avec un facteur 40) : cours coté reconstitué à 8,13 et 0,53, sans arrondi avant la multiplication (D1)')]
    public function testRG180ReconstitutionSansArrondiPrealable(): void
    {
        $client = new MockHttpClient(self::construite([['2024-06-03 16:00:00', 0.20325000584126], ['2024-06-04 16:00:00', 0.013250000774860382], ['2024-06-12 16:00:00', 8.13]], 'USD', [['2024-06-10 09:30:00', 40.0, 1.0]]), 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-01');

        self::assertSame('8.13', Decimal::compact($reponse->cours['2024-06-03']));
        self::assertSame('0.53', Decimal::compact($reponse->cours['2024-06-04']));
        self::assertSame('8.13', Decimal::compact($reponse->cours['2024-06-12']));
    }

    #[TestDox('RG-180 — Réponse sans division : cours tels que rendus, aucune division conservée')]
    public function testRG180SansDivision(): void
    {
        $reponse = self::lire(new MockHttpClient(self::fixture('nvda-sans-evenements.json'), 'https://yahoo.test'), '2024-06-03');

        self::assertSame('120.888', Decimal::compact($reponse->cours['2024-06-07']));
        self::assertSame([], $reponse->divisions);
    }

    #[TestDox('RG-180 — Regroupement 1:10 (ratio inférieur à 1) : cours multiplié par 1/10 pour les jours antérieurs')]
    public function testRG180Regroupement(): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 14:30:00', 10.0], ['2025-03-10 14:30:00', 100.0]], 'USD', [['2025-03-10 14:30:00', 1.0, 10.0]]), 'https://yahoo.test'), '2025-03-01');

        self::assertSame('1', Decimal::compact($reponse->cours['2025-03-07']));
        self::assertSame('100', Decimal::compact($reponse->cours['2025-03-10']));
    }

    #[TestDox('RG-180 / RG-190 — Division 3:2 : ratio 1,5 conservé en numérateur et dénominateur')]
    public function testRG190DivisionTroisDeux(): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 14:30:00', 10.0], ['2025-03-10 14:30:00', 15.0]], 'USD', [['2025-03-10 14:30:00', 3.0, 2.0]]), 'https://yahoo.test'), '2025-03-01');

        self::assertSame('15', Decimal::compact($reponse->cours['2025-03-07']));
        self::assertCount(1, $reponse->divisions);
        self::assertSame('2025-03-10', $reponse->divisions[0]->jour);
        self::assertSame('3', Decimal::compact($reponse->divisions[0]->numerateur));
        self::assertSame('2', Decimal::compact($reponse->divisions[0]->denominateur));
        self::assertSame('1.5', rtrim($reponse->divisions[0]->ratio()->value, '0'));
    }

    #[TestDox('RG-177 / RG-180 — Action de Londres en pence (GBp) : cours ramené en livres, devise GBP')]
    public function testRG180Londres(): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 09:00:00', 2550.0]], 'GBp', [], 'Europe/London'), 'https://yahoo.test'), '2025-03-01');

        self::assertSame('GBP', $reponse->devise);
        self::assertSame('25.5', Decimal::compact($reponse->cours['2025-03-07']));
    }

    #[TestDox('RG-180 — Jour sans clôture ou à clôture non positive : non coté ; cours corrigé des dividendes (adjclose) jamais utilisé')]
    public function testRG180JourSansCloture(): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 09:00:00', 10.0], ['2025-03-10 09:00:00', null], ['2025-03-11 09:00:00', 0.0], ['2025-03-12 09:00:00', -1.0]], 'EUR', [], 'Europe/Paris'), 'https://yahoo.test'), '2025-03-01');

        self::assertSame(['2025-03-07'], array_keys($reponse->cours));
    }

    #[TestDox('RG-180 / RG-181 — Les jours hors de la période demandée sont écartés ; les divisions antérieures à son début ne sont pas conservées (RG-190)')]
    public function testRG180FiltrageSurLaPeriode(): void
    {
        $client = new MockHttpClient(self::fixture('nvda-2024-06-split-10-1.json'), 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-05', '2024-06-12');
        $apres = self::lire(new MockHttpClient(self::fixture('nvda-2024-06-split-10-1.json'), 'https://yahoo.test'), '2024-06-11');

        self::assertSame(['2024-06-05', '2024-06-06', '2024-06-07', '2024-06-10', '2024-06-11'], array_keys($reponse->cours));
        self::assertCount(1, $reponse->divisions);
        self::assertSame([], $apres->divisions);
        self::assertSame('1208.88', Decimal::compact(self::lire(new MockHttpClient(self::fixture('nvda-2024-06-split-10-1.json'), 'https://yahoo.test'), '2024-06-07', '2024-06-08')->cours['2024-06-07']));
    }

    #[TestDox('RG-180 — Ligne sans symbole : action retrouvée par son code ISIN')]
    public function testRG180CodeIsin(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return str_contains($url, '/v1/finance/search')
                ? new JsonMockResponse(['quotes' => [['quoteType' => 'EQUITY', 'symbol' => 'NVDA']]])
                : new MockResponse((string) file_get_contents(self::FIXTURES.'nvda-sans-evenements.json'));
        }, 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-03', null, null);

        self::assertSame(IssueHistorique::Obtenu, $reponse->issue);
        self::assertStringContainsString('q=US67066G1040', $urls[0]);
        self::assertStringContainsString('/v8/finance/chart/NVDA?', $urls[1]);
    }

    // RG-180 — Le délai des demandes Yahoo ne compte que l'attente de Yahoo

    #[TestDox('RG-180 — Place inconnue, BCE de 14 s entre le lancement et la lecture : la demande de cours part quand même, avec 10 s')]
    public function testRG180AttenteAvantLectureSecoursPlaceInconnue(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $journal = [];
        $attendu = self::source(self::yahoo($journal), $horloge)->demander(self::ligneDe('US0000000001', 'NVDA:xxxx'), self::periode());

        $horloge->sleep(14);

        self::assertSame(IssueHistorique::Obtenu, $attendu->reponse()->issue);
        self::assertSame(['search US0000000001', 'chart NVDA'], array_column($journal, 0));
        self::assertEqualsWithDelta(10.0, $journal[1][1], 0.001);
    }

    #[TestDox('RG-180 / RG-186 — Symbole sans cours (404), BCE de 14 s avant la lecture : recherche par code ISIN puis demande de cours partent quand même')]
    public function testRG180AttenteAvantLectureSymboleSansResultat(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $journal = [];
        $attendu = self::source(self::yahoo($journal), $horloge)->demander(self::ligneDe('US0000000001', 'MORT:xnys'), self::periode());

        $horloge->sleep(14);

        self::assertSame(IssueHistorique::Obtenu, $attendu->reponse()->issue);
        self::assertSame(['chart MORT', 'search US0000000001', 'chart NVDA'], array_column($journal, 0));
    }

    #[TestDox('RG-180 — Plusieurs lignes en secours : à la première lecture, les suites de toutes les lignes partent ensemble, par vagues, avec le même délai')]
    public function testRG180SuitesEnvoyeesEnsemble(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $journal = [];
        $source = self::source(self::yahoo($journal), $horloge);
        $attendus = [
            $source->demander(self::ligneDe('US0000000001', 'UN:xxxx'), self::periode()),
            $source->demander(self::ligneDe('US0000000002', 'MORT:xnys'), self::periode()),
            $source->demander(self::ligneDe('US0000000003', 'TROIS:xxxx'), self::periode()),
        ];

        $horloge->sleep(14);
        $premiere = $attendus[0]->reponse();

        self::assertSame([
            'search US0000000001', 'chart MORT', 'search US0000000003',
            'chart NVDA', 'search US0000000002', 'chart NVDA',
            'chart NVDA',
        ], array_column($journal, 0));
        self::assertSame(IssueHistorique::Obtenu, $premiere->issue);
        self::assertSame(IssueHistorique::Obtenu, $attendus[1]->reponse()->issue);
        self::assertSame(IssueHistorique::Obtenu, $attendus[2]->reponse()->issue);
        self::assertCount(7, $journal);
    }

    #[TestDox('RG-183 — Source muette sur les suites : le délai de 10 s est commun aux lignes, les demandes restantes sont abandonnées')]
    public function testRG183SourceMuetteDelaiCommunAuxLignes(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $demandes = [];
        $client = new MockHttpClient(static function (string $methode, string $url, array $options) use (&$demandes, $horloge): MockResponse {
            $demandes[] = $url;
            if (str_contains($url, '/v1/finance/search')) {
                return new JsonMockResponse(['quotes' => [['quoteType' => 'EQUITY', 'symbol' => 'NVDA']]]);
            }
            // La demande de cours reste sans réponse jusqu'à son échéance, comptée de son envoi : parties ensemble, elles expirent ensemble.
            self::assertIsFloat($options['max_duration']);
            $echeance = $horloge->now()->modify(\sprintf('+%d microseconds', (int) round($options['max_duration'] * 1_000_000)));

            return new MockResponse((static function () use ($horloge, $echeance): \Generator {
                $reste = (float) $echeance->format('U.u') - (float) $horloge->now()->format('U.u');
                $horloge->sleep(max(0.0, $reste));
                yield '';
            })());
        }, 'https://yahoo.test');
        $source = self::source($client, $horloge);
        $attendus = [];
        foreach (range(1, 30) as $rang) {
            $attendus[] = $source->demander(self::ligneDe('US000000'.$rang, 'A:xxxx'), self::periode());
        }

        $debut = $horloge->now();
        foreach ($attendus as $attendu) {
            self::assertSame(IssueHistorique::Echec, $attendu->reponse()->issue);
        }

        // Une seule attente de Yahoo pour les trente lignes, pas une par ligne.
        self::assertEqualsWithDelta(10.0, (float) $horloge->now()->format('U.u') - (float) $debut->format('U.u'), 0.01);
        self::assertCount(60, $demandes);
    }

    #[TestDox('RG-185 — Demande lancée après la lecture des premières (rechargement sur rupture) : elle a son propre délai')]
    public function testRG185DemandeApresLectureDelaiPropre(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $journal = [];
        $source = self::source(self::yahoo($journal), $horloge);
        $source->demander(self::ligneDe('US0000000001', 'UN:xxxx'), self::periode())->reponse();

        $horloge->sleep(20);
        $reponse = $source->demander(self::ligneDe('US0000000002', 'MORT:xnys'), self::periode())->reponse();

        self::assertSame(IssueHistorique::Obtenu, $reponse->issue);
    }

    // RG-186 — Sans résultat

    #[TestDox('RG-186 — Sans résultat : 404 de « chart », recherche par code ISIN sans action, réponse lisible sans aucun cours, période sans cours')]
    #[DataProvider('sansResultat')]
    public function testRG186SansResultat(MockHttpClient $client, ?string $symbole = 'NVDA:xnas', string $du = '2024-06-03'): void
    {
        self::assertSame(IssueHistorique::SansResultat, self::lire($client, $du, null, $symbole)->issue);
    }

    /**
     * @return iterable<string, array{0: MockHttpClient, 1?: string|null, 2?: string}>
     */
    public static function sansResultat(): iterable
    {
        $introuvable = static fn (): MockResponse => new MockResponse((string) file_get_contents(self::FIXTURES.'introuvable.json'), ['http_code' => 404]);

        yield '404 de chart (symbole et code ISIN)' => [new MockHttpClient(static fn (string $m, string $url): MockResponse => str_contains($url, '/v1/finance/search') ? new JsonMockResponse(['quotes' => []]) : $introuvable(), 'https://yahoo.test')];
        yield 'recherche par code ISIN sans action' => [new MockHttpClient(new JsonMockResponse(['quotes' => [['quoteType' => 'ETF', 'symbol' => 'XYZ']]]), 'https://yahoo.test'), null];
        yield 'réponse lisible sans aucun cours' => [new MockHttpClient(static fn (string $m, string $url): MockResponse => str_contains($url, '/v1/finance/search') ? new JsonMockResponse(['quotes' => []]) : new JsonMockResponse(['chart' => ['result' => [['meta' => ['currency' => 'USD', 'exchangeTimezoneName' => 'America/New_York']]], 'error' => null]]), 'https://yahoo.test')];
        yield 'aucun cours dans la période demandée' => [new MockHttpClient(static fn (string $m, string $url): MockResponse => str_contains($url, '/v1/finance/search') ? new JsonMockResponse(['quotes' => []]) : new MockResponse((string) file_get_contents(self::FIXTURES.'nvda-sans-evenements.json')), 'https://yahoo.test'), 'NVDA:xnas', '2030-01-01'];
    }

    #[TestDox('RG-186 — Cours reçus mais aucun dans la période demandée : sans résultat après une seule demande, sans recherche par code ISIN ni second historique')]
    public function testRG186PeriodeSansCoursUneSeuleDemande(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return new MockResponse((string) file_get_contents(self::FIXTURES.'nvda-sans-evenements.json'));
        }, 'https://yahoo.test');

        $reponse = self::lire($client, '2030-01-01');

        self::assertSame(IssueHistorique::SansResultat, $reponse->issue);
        self::assertCount(1, $urls);
        self::assertStringContainsString('/v8/finance/chart/NVDA?', $urls[0]);
    }

    #[TestDox('RG-186 — Symbole sans cours chez Yahoo (404) : le code ISIN reste le secours, deux demandes de plus')]
    public function testRG186SymboleIntrouvableSecoursParIsin(): void
    {
        $urls = [];
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return str_contains($url, '/v1/finance/search')
                ? new JsonMockResponse(['quotes' => [['quoteType' => 'EQUITY', 'symbol' => 'NVDA']]])
                : (1 === \count($urls)
                    ? new MockResponse((string) file_get_contents(self::FIXTURES.'introuvable.json'), ['http_code' => 404])
                    : new MockResponse((string) file_get_contents(self::FIXTURES.'nvda-sans-evenements.json')));
        }, 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-03');

        self::assertSame(IssueHistorique::Obtenu, $reponse->issue);
        self::assertCount(3, $urls);
    }

    #[TestDox('RG-183 — Délai propre de 10 s mesuré à l\'horloge : la seconde demande reçoit le temps restant, diminué de l\'attente de la première')]
    public function testRG183DelaiRestantDiminue(): void
    {
        $restes = [];
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $client = new MockHttpClient(static function (string $methode, string $url, array $options) use (&$restes, $horloge): MockResponse {
            self::assertIsFloat($options['max_duration']);
            self::assertIsFloat($options['timeout']);
            $restes[] = [$options['max_duration'], $options['timeout']];

            return self::lente($horloge, 0.1);
        }, 'https://yahoo.test');

        self::lire($client, '2024-06-03', null, 'NVDA:xnas', $horloge);

        // 1. « chart » par symbole, 2. recherche par code ISIN : les deux partagent le même délai.
        self::assertCount(2, $restes);
        foreach ($restes as [$maxDuration, $timeout]) {
            self::assertGreaterThan(0.0, $maxDuration);
            self::assertLessThanOrEqual(10.0, $maxDuration);
            self::assertSame($maxDuration, $timeout);
        }
        self::assertLessThan($restes[0][0] - 0.09, $restes[1][0], 'Le second temps restant tient compte de l\'attente de la première demande.');
    }

    #[TestDox('RG-183 — Borne de 10 s atteinte (horloge) après la première demande : la recherche par code ISIN n\'est pas lancée, la réponse est en échec')]
    public function testRG183BorneAtteinte(): void
    {
        $demandes = 0;
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $client = new MockHttpClient(static function () use (&$demandes, $horloge): MockResponse {
            ++$demandes;

            return self::lente($horloge, 10.5);
        }, 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-03', null, 'NVDA:xnas', $horloge);

        self::assertSame(1, $demandes);
        self::assertSame(IssueHistorique::Echec, $reponse->issue);
    }

    #[TestDox('RG-183 — Borne de 10 s atteinte pendant la recherche par code ISIN : la demande de cours n\'est pas lancée, la réponse est en échec et non « sans résultat »')]
    public function testRG183BorneAtteinteEntreRechercheEtCours(): void
    {
        $urls = [];
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $client = new MockHttpClient(static function (string $methode, string $url) use (&$urls, $horloge): MockResponse {
            $urls[] = $url;

            // La recherche trouve l'action, mais sa réponse n'est lue qu'au-delà de la borne.
            return new MockResponse((static function () use ($horloge): \Generator {
                $horloge->sleep(10.5);
                yield '{"quotes": [{"quoteType": "EQUITY", "symbol": "NVDA"}]}';
            })());
        }, 'https://yahoo.test');

        $reponse = self::lire($client, '2024-06-03', null, null, $horloge);

        self::assertCount(1, $urls);
        self::assertStringContainsString('/v1/finance/search', $urls[0]);
        self::assertSame(IssueHistorique::Echec, $reponse->issue);
    }

    // RG-183 — Échec

    #[TestDox('RG-183 — Échec : source injoignable, délai dépassé, HTTP 429 ou 500, JSON illisible, devise absente')]
    #[DataProvider('echecs')]
    public function testRG183Echec(MockResponse $reponse): void
    {
        self::assertSame(IssueHistorique::Echec, self::lire(new MockHttpClient($reponse, 'https://yahoo.test'), '2024-06-03')->issue);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function echecs(): iterable
    {
        yield 'injoignable' => [new MockResponse('', ['error' => 'Connexion impossible'])];
        yield 'délai dépassé' => [new MockResponse('', ['error' => 'Délai dépassé'])];
        yield 'HTTP 429' => [new MockResponse('Too Many Requests', ['http_code' => 429])];
        yield 'HTTP 500' => [new MockResponse('Erreur', ['http_code' => 500])];
        yield 'JSON tronqué' => [new MockResponse('{"chart": {"result": [{"meta"')];
        yield 'devise absente' => [new JsonMockResponse(['chart' => ['result' => [['meta' => ['exchangeTimezoneName' => 'Europe/Paris'], 'timestamp' => [1_700_000_000], 'indicators' => ['quote' => [['close' => [83.9]]]]]]]])];
    }

    // RG-190 — Divisions illisibles

    #[TestDox('RG-190 — Division illisible (dénominateur nul, numérateur absent ou négatif) : toute la réponse est en échec (RG-183)')]
    #[DataProvider('divisionsIllisibles')]
    public function testRG190DivisionIllisible(?float $numerateur, ?float $denominateur): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 14:30:00', 10.0], ['2025-03-10 14:30:00', 15.0]], 'USD', [['2025-03-10 14:30:00', $numerateur, $denominateur]]), 'https://yahoo.test'), '2025-03-01');

        self::assertSame(IssueHistorique::Echec, $reponse->issue);
        self::assertSame([], $reponse->cours);
    }

    /**
     * @return iterable<string, array{float|null, float|null}>
     */
    public static function divisionsIllisibles(): iterable
    {
        yield 'dénominateur nul' => [10.0, 0.0];
        yield 'numérateur nul' => [0.0, 1.0];
        yield 'numérateur négatif' => [-10.0, 1.0];
        yield 'numérateur absent' => [null, 1.0];
        yield 'dénominateur absent' => [10.0, null];
    }

    #[TestDox('RG-190 — Seule la date de la division est lue, pas la clé de l\'objet (interval=3mo : clé = début du trimestre)')]
    public function testRG190SeuleLaDateEstLue(): void
    {
        $reponse = self::lire(new MockHttpClient(self::construite([['2025-03-07 14:30:00', 10.0], ['2025-03-10 14:30:00', 15.0]], 'USD', [['2025-03-10 14:30:00', 3.0, 2.0]], 'America/New_York', '1740787200'), 'https://yahoo.test'), '2025-03-01');

        self::assertSame('2025-03-10', $reponse->divisions[0]->jour);
    }

    /**
     * « 404 » dont la lecture prend le temps donné.
     */
    private static function lente(MockClock $horloge, float $secondes): MockResponse
    {
        return new MockResponse((static function () use ($horloge, $secondes): \Generator {
            $horloge->sleep($secondes);
            yield 'Not Found';
        })(), ['http_code' => 404]);
    }

    /**
     * Yahoo répond : « MORT » introuvable, toute recherche trouve « NVDA ».
     *
     * @param list<array{string, mixed}> $journal demandes reçues et leur délai
     */
    private static function yahoo(array &$journal): MockHttpClient
    {
        return new MockHttpClient(static function (string $methode, string $url, array $options) use (&$journal): MockResponse {
            $chemin = (string) parse_url($url, \PHP_URL_PATH);
            if (str_contains($chemin, '/v1/finance/search')) {
                parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);
                self::assertIsString($parametres['q']);
                $journal[] = ['search '.$parametres['q'], $options['max_duration']];

                return new JsonMockResponse(['quotes' => [['quoteType' => 'EQUITY', 'symbol' => 'NVDA']]]);
            }
            $ticker = basename($chemin);
            $journal[] = ['chart '.$ticker, $options['max_duration']];

            return 'MORT' === $ticker ? new MockResponse('Not Found', ['http_code' => 404]) : self::fixture('nvda-sans-evenements.json');
        }, 'https://yahoo.test');
    }

    private static function source(MockHttpClient $client, MockClock $horloge): YahooHistoriqueLigne
    {
        return new YahooHistoriqueLigne($client, $horloge);
    }

    private static function ligneDe(string $isin, string $symbole): Ligne
    {
        return F::ligne('NVIDIA Corp.', $isin, null, null, $symbole);
    }

    private static function periode(): PeriodeHistorique
    {
        return new PeriodeHistorique(new \DateTimeImmutable('2024-06-03'), null);
    }

    private static function fixture(string $nom): MockResponse
    {
        return new MockResponse((string) file_get_contents(self::FIXTURES.$nom));
    }

    private static function lire(MockHttpClient $client, string $du = '2024-06-03', ?string $au = null, ?string $symbole = 'NVDA:xnas', ?MockClock $horloge = null): ReponseHistorique
    {
        $ligne = F::ligne('NVIDIA Corp.', 'US67066G1040', null, null, $symbole);
        $periode = new PeriodeHistorique(new \DateTimeImmutable($du), null === $au ? null : new \DateTimeImmutable($au));

        return new YahooHistoriqueLigne($client, $horloge ?? new MockClock('2026-12-09 10:00:00', 'UTC'))->demander($ligne, $periode)->reponse();
    }

    /**
     * Réponse sur le modèle de la réponse réelle de Yahoo.
     *
     * @param list<array{string, float|null}>             $points    heure locale de la place et clôture
     * @param list<array{string, float|null, float|null}> $divisions heure locale de la place, numérateur, dénominateur
     */
    private static function construite(array $points, string $devise, array $divisions, string $fuseau = 'America/New_York', string $cle = ''): JsonMockResponse
    {
        $zone = new \DateTimeZone($fuseau);
        $splits = [];
        foreach ($divisions as $rang => [$heure, $numerateur, $denominateur]) {
            $date = new \DateTimeImmutable($heure, $zone)->getTimestamp();
            $splits[('' !== $cle ? $cle : (string) $date).$rang] = array_filter(['date' => $date, 'numerator' => $numerateur, 'denominator' => $denominateur], static fn (mixed $v): bool => null !== $v);
        }

        return new JsonMockResponse(['chart' => ['result' => [[
            'meta' => ['currency' => $devise, 'symbol' => 'X', 'exchangeTimezoneName' => $fuseau],
            'timestamp' => array_map(static fn (array $p): int => new \DateTimeImmutable($p[0], $zone)->getTimestamp(), $points),
            'events' => [] === $splits ? [] : ['splits' => $splits],
            'indicators' => ['quote' => [['close' => array_map(static fn (array $p): ?float => $p[1], $points)]], 'adjclose' => [['adjclose' => array_map(static fn (array $p): float => ($p[1] ?? 0.0) - 1, $points)]]],
        ]], 'error' => null]]);
    }
}
