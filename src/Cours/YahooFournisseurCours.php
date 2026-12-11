<?php

declare(strict_types=1);

namespace App\Cours;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Cours de l'API « chart » de Yahoo Finance (D5, source non officielle acceptée par QT-5).
 *
 * L'action est reconnue par son symbole et sa place de cotation, le code ISIN en secours (Q12).
 * Les requêtes de chaque étape partent toutes ensemble (HttpClient asynchrone) et l'actualisation entière
 * est bornée à DUREE_MAX secondes : une source muette ne bloque pas l'écran plus longtemps.
 */
#[AsAlias(FournisseurCours::class)]
final readonly class YahooFournisseurCours implements FournisseurCours
{
    private const float DUREE_MAX = 10.0;

    public function __construct(
        private HttpClientInterface $yahooClient,
        private ClockInterface $horloge,
    ) {
    }

    public function coursDes(array $lignes): array
    {
        $fin = $this->maintenant() + self::DUREE_MAX;

        // 1. Par symbole et place de cotation.
        $tickers = [];
        foreach ($lignes as $ligne) {
            $ticker = self::ticker($ligne->symbole);
            if (null !== $ticker) {
                $tickers[$ligne->isin] = $ticker;
            }
        }
        $cours = $this->charts($tickers, $fin);

        // 2. Code ISIN en secours, pour les actions sans cours.
        $sansCours = array_values(array_filter($lignes, static fn (Ligne $l): bool => !isset($cours[$l->isin])));
        $recherches = [];
        foreach ($sansCours as $ligne) {
            $recherches[$ligne->isin] = $this->lancer('/v1/finance/search', ['q' => $ligne->isin, 'quotesCount' => 5, 'newsCount' => 0], $fin);
        }
        $tickers = [];
        foreach ($recherches as $isin => $reponse) {
            $ticker = null === $reponse ? null : TickerYahoo::depuisRecherche(ReponseYahoo::lire($reponse));
            if (null !== $ticker) {
                $tickers[$isin] = $ticker;
            }
        }

        return $cours + $this->charts($tickers, $fin);
    }

    /**
     * « NVDA:xnas » → « NVDA », « AI:xpar » → « AI.PA » ; null si la place est inconnue.
     */
    public static function ticker(?string $symbole): ?string
    {
        return TickerYahoo::depuisSymbole($symbole);
    }

    /**
     * Lance toutes les requêtes « chart » puis lit leurs réponses.
     *
     * @param array<string, string> $tickers symbole Yahoo par code ISIN
     *
     * @return array<string, CoursObtenu>
     */
    private function charts(array $tickers, float $fin): array
    {
        $reponses = [];
        foreach ($tickers as $isin => $ticker) {
            $reponses[$isin] = $this->lancer('/v8/finance/chart/'.rawurlencode($ticker), ['range' => '5d', 'interval' => '1d'], $fin);
        }

        $cours = [];
        foreach ($reponses as $isin => $reponse) {
            $unCours = null === $reponse ? null : self::coursDeChart(ReponseYahoo::lire($reponse));
            if (null !== $unCours) {
                $cours[$isin] = $unCours;
            }
        }

        return $cours;
    }

    /**
     * @param array<string, int|string> $parametres
     */
    private function lancer(string $chemin, array $parametres, float $fin): ?ResponseInterface
    {
        $reste = $fin - $this->maintenant();
        if ($reste <= 0) {
            return null;
        }

        try {
            return $this->yahooClient->request('GET', $chemin, ['query' => $parametres, 'max_duration' => $reste, 'timeout' => $reste]);
        } catch (ExceptionInterface) {
            return null;
        }
    }

    /**
     * @param array<mixed>|null $reponse
     */
    private static function coursDeChart(?array $reponse): ?CoursObtenu
    {
        $meta = null === $reponse ? null : ReponseYahoo::chemin($reponse, 'chart', 'result', 0, 'meta');
        if (!\is_array($meta)) {
            return null;
        }
        $prix = $meta['regularMarketPrice'] ?? null;
        $horodatage = $meta['regularMarketTime'] ?? null;
        $devise = $meta['currency'] ?? null;
        $fuseau = $meta['exchangeTimezoneName'] ?? 'UTC';
        if (!(\is_int($prix) || \is_float($prix)) || !\is_int($horodatage) || !\is_string($devise) || !\is_string($fuseau)) {
            return null;
        }

        $valeur = Decimal::depuisNombre($prix);
        if (null === $valeur || $valeur->compare(0) <= 0) {
            return null;
        }
        [$valeur, $devise] = TickerYahoo::enUniteMonetaire($valeur, $devise);

        try {
            $date = new \DateTimeImmutable('@'.$horodatage)->setTimezone(new \DateTimeZone($fuseau));
        } catch (\Exception) {
            return null;
        }

        return new CoursObtenu($valeur, $devise, new \DateTimeImmutable($date->format('Y-m-d')));
    }

    private function maintenant(): float
    {
        return (float) $this->horloge->now()->format('U.u');
    }
}
