<?php

declare(strict_types=1);

namespace App\Tests\Unit\Change;

use App\Change\BceHistoriqueTaux;
use App\Change\CsvBce;
use App\Change\SerieTaux;
use BcMath\Number;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Série des taux de change quotidiens de la BCE (RG-184), lue dans l'extrait « csvdata » de tests/Fixtures/bce.
 */
final class BceHistoriqueTauxTest extends TestCase
{
    private const string CSV = __DIR__.'/../../Fixtures/bce/usd-2024-12.csv';

    #[TestDox('RG-184 — Lecture du CSV de la BCE : un taux par jour publié, aucun le week-end ni les jours fériés TARGET')]
    public function testRG184LectureDuCsv(): void
    {
        $taux = CsvBce::lire((string) file_get_contents(self::CSV));

        self::assertSame(['2024-12-24', '2024-12-27', '2024-12-30', '2024-12-31'], array_keys($taux));
        self::assertSame('1.0444', $taux['2024-12-30']->value);
    }

    #[TestDox('RG-184 — Jour non publié (week-end, férié TARGET) : le dernier taux publié avant est applicable (scénario 138,00 USD au taux du jour)')]
    #[DataProvider('joursApplicables')]
    public function testRG184DernierTauxPublieAvant(string $jour, ?string $attendu): void
    {
        $taux = CsvBce::lire((string) file_get_contents(self::CSV));

        self::assertSame($attendu, SerieTaux::applicable($taux, new \DateTimeImmutable($jour))?->value);
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function joursApplicables(): iterable
    {
        yield 'jour publié' => ['2024-12-27', '1.0449'];
        yield 'samedi 28/12' => ['2024-12-28', '1.0449'];
        yield 'férié 25/12 : dernier taux publié avant (24/12)' => ['2024-12-25', '1.0405'];
        yield 'avant la première publication' => ['2024-12-20', null];
    }

    #[TestDox('RG-184 — Requête : EXR/D.<devise>.EUR.SP00.A en csvdata, startPeriod = début, endPeriod = jour de fin moins un jour ou aujourd\'hui, délai de 30 s')]
    #[DataProvider('periodes')]
    public function testRG184Requete(string $du, ?string $au, string $fin): void
    {
        $url = '';
        $options = [];
        $client = new MockHttpClient(static function (string $methode, string $adresse, array $parametres) use (&$url, &$options): MockResponse {
            $url = $adresse;
            $options = $parametres;

            return new MockResponse((string) file_get_contents(self::CSV));
        }, 'https://bce.test');

        $taux = new BceHistoriqueTaux($client, new MockClock('2026-12-09 10:00:00', 'UTC'))->demander('USD', new \DateTimeImmutable($du), null === $au ? null : new \DateTimeImmutable($au))->taux();

        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parametres);
        self::assertStringContainsString('/service/data/EXR/D.USD.EUR.SP00.A?', $url);
        self::assertSame($du, $parametres['startPeriod']);
        self::assertSame($fin, $parametres['endPeriod']);
        self::assertSame('csvdata', $parametres['format']);
        self::assertEqualsWithDelta(30.0, $options['max_duration'], 0.1);
        self::assertCount(4, $taux ?? []);
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function periodes(): iterable
    {
        yield 'jusqu\'à aujourd\'hui' => ['2024-12-01', null, '2026-12-09'];
        yield 'remontée jusqu\'à la veille du premier jour conservé' => ['2019-12-01', '2024-12-24', '2024-12-23'];
    }

    #[TestDox('RG-183 — Réponse 200 illisible (page HTML, autre format) : échec, pas une période sans taux')]
    #[DataProvider('reponsesIllisibles')]
    public function testRG183ReponseIllisible(string $corps): void
    {
        self::assertNull(self::demanderUnWeekEnd(new MockResponse($corps)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function reponsesIllisibles(): iterable
    {
        yield 'page HTML' => ['<html><body>Maintenance</body></html>'];
        yield 'JSON' => ['{"error": "indisponible"}'];
        yield 'en-têtes inattendus' => ["A,B\n1,2"];
        yield 'en-tête sans la colonne des taux' => ["KEY,TIME_PERIOD\nx,2024-12-27"];
    }

    #[TestDox('RG-183 / RG-184 — Période sans taux publié (week-end, férié) : corps vide, en-tête seul, taux vide ou 404, série vide et non un échec')]
    #[DataProvider('periodesSansTaux')]
    public function testRG184PeriodeSansTauxPublie(string $corps, int $statut): void
    {
        self::assertSame([], self::demanderUnWeekEnd(new MockResponse($corps, ['http_code' => $statut])));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function periodesSansTaux(): iterable
    {
        yield 'corps vide, réponse de la BCE pour un week-end' => ['', 200];
        yield 'corps fait d\'espaces' => [" \r\n", 200];
        yield 'en-tête seul' => ["KEY,CURRENCY,TIME_PERIOD,OBS_VALUE\n", 200];
        yield 'jour sans valeur' => ["KEY,CURRENCY,TIME_PERIOD,OBS_VALUE\nx,USD,2024-12-28,\n", 200];
        yield 'aucun résultat (404)' => ['No results found.', 404];
    }

    #[TestDox('RG-184 — Devise sans série BCE (404) : série vide, redemandée à chaque clic ; source injoignable ou HTTP 500 : échec (RG-183)')]
    public function testRG184DeviseSansSerieEtEchec(): void
    {
        $horloge = new MockClock('2026-12-09 10:00:00', 'UTC');
        $du = new \DateTimeImmutable('2024-12-01');

        self::assertSame([], new BceHistoriqueTaux(new MockHttpClient(new MockResponse('NoMatch', ['http_code' => 404]), 'https://bce.test'), $horloge)->demander('XXX', $du)->taux());
        self::assertNull(new BceHistoriqueTaux(new MockHttpClient(new MockResponse('', ['error' => 'Injoignable']), 'https://bce.test'), $horloge)->demander('USD', $du)->taux());
        self::assertNull(new BceHistoriqueTaux(new MockHttpClient(new MockResponse('Erreur', ['http_code' => 500]), 'https://bce.test'), $horloge)->demander('USD', $du)->taux());
        self::assertSame([], new BceHistoriqueTaux(new MockHttpClient(static fn (): MockResponse => throw new \LogicException('Aucune requête attendue.'), 'https://bce.test'), $horloge)->demander('usd', $du)->taux());
    }

    /**
     * @return array<string, Number>|null
     */
    private static function demanderUnWeekEnd(MockResponse $reponse): ?array
    {
        $source = new BceHistoriqueTaux(new MockHttpClient($reponse, 'https://bce.test'), new MockClock('2026-12-09 10:00:00', 'UTC'));

        return $source->demander('USD', new \DateTimeImmutable('2024-12-28'), new \DateTimeImmutable('2024-12-30'))->taux();
    }
}
