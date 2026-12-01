<?php

declare(strict_types=1);

namespace App\Change;

use App\Decimal\Decimal;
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

        return self::lireCsv($csv);
    }

    /**
     * @return array<string, Number>
     */
    private static function lireCsv(string $csv): array
    {
        $lignes = preg_split('/\R/', trim($csv)) ?: [];
        $entete = str_getcsv(array_shift($lignes) ?? '', escape: '');
        $colonneJour = array_search('TIME_PERIOD', $entete, true);
        $colonneTaux = array_search('OBS_VALUE', $entete, true);
        if (false === $colonneJour || false === $colonneTaux) {
            return [];
        }

        $publies = [];
        foreach ($lignes as $ligne) {
            $valeurs = str_getcsv($ligne, escape: '');
            $publication = $valeurs[$colonneJour] ?? null;
            $taux = Decimal::depuisTexte($valeurs[$colonneTaux] ?? '');
            if (null !== $publication && 1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $publication) && null !== $taux && $taux->compare(0) > 0) {
                $publies[$publication] = $taux;
            }
        }

        return $publies;
    }
}
