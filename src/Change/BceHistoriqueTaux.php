<?php

declare(strict_types=1);

namespace App\Change;

use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Série des taux de référence de la Banque centrale européenne d'une devise, sur une période (RG-184), même source que RG-18.
 */
#[AsAlias(FournisseurHistoriqueTaux::class)]
final readonly class BceHistoriqueTaux implements FournisseurHistoriqueTaux
{
    /** La BCE met jusqu'à 14 s à répondre : même borne que le client « bce.client » (config/packages/http_client.yaml). */
    private const float DUREE_MAX = 30.0;

    public function __construct(
        private HttpClientInterface $bceClient,
        private ClockInterface $horloge,
    ) {
    }

    public function demander(string $devise, \DateTimeImmutable $du, ?\DateTimeImmutable $au = null): TauxAttendus
    {
        if (1 !== preg_match('/^[A-Z]{3}$/', $devise)) {
            return new TauxAttendus(static fn (): array => []);
        }

        $fin = null === $au
            ? $this->horloge->now()->setTimezone(new \DateTimeZone('Europe/Paris'))
            : $au->modify('-1 day');

        try {
            $reponse = $this->bceClient->request('GET', \sprintf('/service/data/EXR/D.%s.EUR.SP00.A', $devise), [
                'query' => ['startPeriod' => $du->format('Y-m-d'), 'endPeriod' => $fin->format('Y-m-d'), 'format' => 'csvdata'],
                'max_duration' => self::DUREE_MAX,
                'timeout' => self::DUREE_MAX,
            ]);
        } catch (ExceptionInterface) {
            return new TauxAttendus(static fn (): ?array => null);
        }

        return new TauxAttendus(static function () use ($reponse): ?array {
            try {
                // La BCE répond 404 quand aucun taux n'est publié sur la période : devise sans série.
                return 404 === $reponse->getStatusCode() ? [] : CsvBce::lire($reponse->getContent());
            } catch (ExceptionInterface) {
                return null;
            }
        });
    }
}
