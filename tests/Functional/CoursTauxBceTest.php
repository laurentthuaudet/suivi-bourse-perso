<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Change\BceFournisseurTauxChange;
use App\Tests\Double\CoursEnMemoire;
use App\Tests\Double\TauxChangeEnMemoire;
use App\Tests\Support\Fabrique as F;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * « Actualiser les cours » avec la vraie source des taux de la BCE, sa réponse étant simulée (RG-16, RG-17, RG-18).
 */
final class CoursTauxBceTest extends TestFonctionnel
{
    private const string LVMH = 'FR0000121014';
    private const string NVIDIA = 'US67066G1040';
    private const string APPLE = 'US0378331005';
    private const string VOLVO = 'SE0000115446';
    private const string TSMC = 'TW0002330008';

    private const string CSV = <<<'CSV'
        KEY,FREQ,CURRENCY,CURRENCY_DENOM,EXR_TYPE,EXR_SUFFIX,TIME_PERIOD,OBS_VALUE
        EXR.D.SEK.EUR.SP00.A,D,SEK,EUR,SP00,A,2026-11-27,11.5
        EXR.D.SEK.EUR.SP00.A,D,SEK,EUR,SP00,A,2026-11-30,11
        EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,2026-11-26,1.5
        EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,2026-11-27,1.2
        EXR.D.USD.EUR.SP00.A,D,USD,EUR,SP00,A,2026-12-01,1.25
        CSV;

    /** @var list<string> */
    private array $requetes = [];

    #[TestDox('RG-16 / RG-18 — Plusieurs devises et jours de cours : une seule demande à la BCE, chaque ligne au taux de son jour ou du dernier publié avant')]
    public function testRG16RG18UneSeuleDemandePourToutesLesDevises(): void
    {
        $this->detenueCotee('NVIDIA Corp.', self::NVIDIA, '180', 'USD', '2026-11-28');
        $this->detenueCotee('Apple Inc.', self::APPLE, '250', 'USD', '2026-12-01');
        $this->detenueCotee('Volvo AB', self::VOLVO, '220', 'SEK', '2026-11-30');
        $this->detenueCotee('LVMH', self::LVMH, '700', 'EUR', '2026-12-01');
        $this->bce(new MockResponse(self::CSV));

        $crawler = $this->actualiserLesCours();

        self::assertCount(1, $this->requetes);
        self::assertStringContainsString('/service/data/EXR/D.', $this->requetes[0]);
        self::assertMatchesRegularExpression('#/D\.(USD\+SEK|SEK\+USD)\.EUR\.SP00\.A\?#', $this->requetes[0]);
        parse_str((string) parse_url($this->requetes[0], \PHP_URL_QUERY), $parametres);
        self::assertSame('2026-11-14', $parametres['startPeriod']);
        self::assertSame('2026-12-01', $parametres['endPeriod']);
        self::assertSame(['Cours actualisés : 4 sur 4.'], self::messages($crawler));
        // Samedi 28/11 : taux du vendredi 27/11.
        self::assertSame('150.000000', $this->ligne(self::NVIDIA)->coursEur()?->value);
        self::assertSame('200.000000', $this->ligne(self::APPLE)->coursEur()?->value);
        self::assertSame('20.000000', $this->ligne(self::VOLVO)->coursEur()?->value);
        self::assertSame('700.000000', $this->ligne(self::LVMH)->coursEur()?->value);
    }

    #[TestDox('RG-17 / RG-18 — Devise absente de la réponse de la BCE : seule sa ligne est indisponible')]
    public function testRG17RG18DeviseAbsenteDeLaReponse(): void
    {
        $this->detenueCotee('NVIDIA Corp.', self::NVIDIA, '180', 'USD', '2026-11-27');
        $this->detenueCotee('TSMC', self::TSMC, '1000', 'TWD', '2026-11-27');
        $this->bce(new MockResponse(self::CSV));

        $crawler = $this->actualiserLesCours();

        self::assertCount(1, $this->requetes);
        self::assertSame(['Cours actualisés : 1 sur 2.', 'Cours indisponible pour TSMC : aucun cours connu.'], self::messages($crawler));
        self::assertSame('150.000000', $this->ligne(self::NVIDIA)->coursEur()?->value);
    }

    #[TestDox('RG-17 / RG-18 — BCE en échec : cours étrangers indisponibles, cours en euros enregistrés')]
    #[DataProvider('echecs')]
    public function testRG17RG18BceEnEchec(MockResponse $reponse): void
    {
        $this->detenueCotee('NVIDIA Corp.', self::NVIDIA, '180', 'USD', '2026-11-27');
        $this->detenueCotee('LVMH', self::LVMH, '700', 'EUR', '2026-12-01');
        $this->bce($reponse);

        $crawler = $this->actualiserLesCours();

        self::assertSame(['Cours actualisés : 1 sur 2.', 'Cours indisponible pour NVIDIA Corp. : aucun cours connu.'], self::messages($crawler));
        self::assertSame('700.000000', $this->ligne(self::LVMH)->coursEur()?->value);
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function echecs(): iterable
    {
        yield 'injoignable ou délai dépassé' => [new MockResponse('', ['error' => 'Idle timeout reached'])];
        yield 'erreur serveur' => [new MockResponse('', ['http_code' => 503])];
        yield 'aucune devise connue : réponse vide' => [new MockResponse('')];
    }

    #[TestDox('RG-18 — Aucune devise étrangère : aucune demande à la BCE')]
    public function testRG18AucuneDeviseEtrangereAucuneDemande(): void
    {
        $this->detenueCotee('LVMH', self::LVMH, '700', 'EUR', '2026-12-01');
        $this->bce(new MockResponse(self::CSV));

        $crawler = $this->actualiserLesCours();

        self::assertSame([], $this->requetes);
        self::assertSame(['Cours actualisés : 1 sur 1.'], self::messages($crawler));
    }

    private function bce(MockResponse $reponse): void
    {
        $client = new MockHttpClient(function (string $methode, string $url) use ($reponse): MockResponse {
            $this->requetes[] = $url;

            return $reponse;
        }, 'https://bce.test');
        $this->client->disableReboot();
        static::getContainer()->set(TauxChangeEnMemoire::class, new BceFournisseurTauxChange($client));
    }

    private function detenueCotee(string $instrument, string $isin, string $valeur, string $devise, string $jour): void
    {
        $ligne = F::ligne($instrument, $isin);
        $this->enregistrer($ligne, [F::achat($ligne, '2025-06-01', '5', '-500', self::nouvelImport())]);
        CoursEnMemoire::definir($isin, $valeur, $devise, $jour);
    }
}
