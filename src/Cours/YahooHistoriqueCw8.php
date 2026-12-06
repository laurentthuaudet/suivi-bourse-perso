<?php

declare(strict_types=1);

namespace App\Cours;

use App\Decimal\Decimal;
use BcMath\Number;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Historique quotidien du CW8 (Amundi MSCI World, « CW8.PA », coté en euros) par l'API « chart » de Yahoo Finance (RG-106).
 *
 * La requête porte sur une période explicite : « range=max » renverrait des cours mensuels. Elle part avant celles des lignes et
 * son délai propre court en parallèle du leur : l'actualisation reste bornée à DUREE_MAX secondes.
 */
#[AsAlias(FournisseurHistoriqueCw8::class)]
final readonly class YahooHistoriqueCw8 implements FournisseurHistoriqueCw8
{
    private const string SYMBOLE = 'CW8.PA';
    private const string DEVISE = 'EUR';
    private const float DUREE_MAX = 10.0;

    /** Marge avant la date demandée : un jour non coté prend le cours du dernier jour coté avant (RG-101), qui peut précéder de plusieurs jours. */
    private const string MARGE = '14 days';

    public function __construct(
        private HttpClientInterface $yahooClient,
        private ClockInterface $horloge,
    ) {
    }

    public function demander(\DateTimeImmutable $depuis): HistoriqueCw8Attendu
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $debut = new \DateTimeImmutable($depuis->format('Y-m-d'), $paris)->modify('-'.self::MARGE);
        $fin = $this->horloge->now()->modify('+1 day');

        try {
            $reponse = $this->yahooClient->request('GET', '/v8/finance/chart/'.self::SYMBOLE, [
                'query' => ['period1' => $debut->getTimestamp(), 'period2' => $fin->getTimestamp(), 'interval' => '1d'],
                'max_duration' => self::DUREE_MAX,
                'timeout' => self::DUREE_MAX,
            ]);
        } catch (ExceptionInterface) {
            return new HistoriqueCw8Attendu(static fn (): ?array => null);
        }

        return new HistoriqueCw8Attendu(static fn (): ?array => self::cours(ReponseYahoo::lire($reponse)));
    }

    /**
     * @param array<mixed>|null $reponse
     *
     * @return array<string, Number>|null
     */
    private static function cours(?array $reponse): ?array
    {
        $resultat = null === $reponse ? null : ReponseYahoo::chemin($reponse, 'chart', 'result', 0);
        if (!\is_array($resultat)) {
            return null;
        }

        $devise = ReponseYahoo::chemin($resultat, 'meta', 'currency');
        $fuseau = ReponseYahoo::chemin($resultat, 'meta', 'exchangeTimezoneName');
        $horodatages = $resultat['timestamp'] ?? null;
        $clotures = ReponseYahoo::chemin($resultat, 'indicators', 'quote', 0, 'close');
        if (self::DEVISE !== $devise || !\is_string($fuseau) || !\is_array($horodatages) || !\is_array($clotures)) {
            return null;
        }

        try {
            $fuseauBourse = new \DateTimeZone($fuseau);
        } catch (\Exception) {
            return null;
        }

        $cours = [];
        foreach ($horodatages as $rang => $horodatage) {
            $cloture = $clotures[$rang] ?? null;
            if (!\is_int($horodatage) || !(\is_int($cloture) || \is_float($cloture))) {
                continue;
            }
            $valeur = Decimal::depuisNombre($cloture);
            if (null === $valeur || $valeur->compare(0) <= 0) {
                continue;
            }
            $cours[new \DateTimeImmutable('@'.$horodatage)->setTimezone($fuseauBourse)->format('Y-m-d')] = $valeur;
        }

        return [] === $cours ? null : $cours;
    }
}
