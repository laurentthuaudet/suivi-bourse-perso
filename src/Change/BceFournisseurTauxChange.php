<?php

declare(strict_types=1);

namespace App\Change;

use BcMath\Number;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Taux de référence officiels de la Banque centrale européenne (D6), exprimés en devise pour 1 euro.
 */
#[AsAlias(FournisseurTauxChange::class)]
final class BceFournisseurTauxChange implements FournisseurTauxChange
{
    /** Fenêtre de recherche du dernier taux publié : couvre week-ends et jours fériés TARGET consécutifs. */
    private const int JOURS_EN_ARRIERE = 14;

    /** @var array<string, ?Number> */
    private array $memoire = [];

    public function __construct(
        private readonly HttpClientInterface $bceClient,
    ) {
    }

    public function taux(string $devise, \DateTimeImmutable $jour): ?Number
    {
        $cle = $devise.'|'.$jour->format('Y-m-d');

        return \array_key_exists($cle, $this->memoire)
            ? $this->memoire[$cle]
            : $this->memoire[$cle] = SerieTaux::applicable($this->publies($devise, $jour), $jour);
    }

    /**
     * @return array<string, Number>
     */
    private function publies(string $devise, \DateTimeImmutable $jour): array
    {
        if (1 !== preg_match('/^[A-Z]{3}$/', $devise)) {
            return [];
        }

        try {
            $csv = $this->bceClient->request('GET', \sprintf('/service/data/EXR/D.%s.EUR.SP00.A', $devise), [
                'query' => [
                    'startPeriod' => $jour->modify(\sprintf('-%d days', self::JOURS_EN_ARRIERE))->format('Y-m-d'),
                    'endPeriod' => $jour->format('Y-m-d'),
                    'format' => 'csvdata',
                ],
            ])->getContent();
        } catch (ExceptionInterface) {
            return [];
        }

        return CsvBce::lire($csv);
    }
}
