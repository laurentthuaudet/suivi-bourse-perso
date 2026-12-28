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

    public function tauxGroupes(array $demandes): array
    {
        $demandes = array_filter($demandes, static fn (array $demande): bool => self::estUnCodeDevise($demande[0]));
        if ([] === $demandes) {
            return [];
        }

        $jours = array_column($demandes, 1);
        $series = CsvBce::lireParDevise($this->csv(array_values(array_unique(array_column($demandes, 0))), min($jours), max($jours)));

        $taux = [];
        foreach ($demandes as $cle => [$devise, $jour]) {
            // La fenêtre commune ne doit pas faire retenir un taux plus ancien que pour un jour demandé seul.
            $depuis = self::debutFenetre($jour)->format('Y-m-d');
            $publies = array_filter($series[$devise] ?? [], static fn (string $publication): bool => $publication >= $depuis, \ARRAY_FILTER_USE_KEY);
            $retenu = SerieTaux::applicable($publies, $jour);
            if (null !== $retenu) {
                $taux[$cle] = $retenu;
            }
        }

        return $taux;
    }

    /**
     * @return array<string, Number>
     */
    private function publies(string $devise, \DateTimeImmutable $jour): array
    {
        return self::estUnCodeDevise($devise) ? CsvBce::lire($this->csv([$devise], $jour, $jour)) : [];
    }

    /**
     * Séries quotidiennes des devises, de la fenêtre du premier jour au dernier jour ; vide si la BCE est en échec.
     *
     * @param non-empty-list<string> $devises
     */
    private function csv(array $devises, \DateTimeImmutable $premierJour, \DateTimeImmutable $dernierJour): string
    {
        try {
            return $this->bceClient->request('GET', \sprintf('/service/data/EXR/D.%s.EUR.SP00.A', implode('+', $devises)), [
                'query' => [
                    'startPeriod' => self::debutFenetre($premierJour)->format('Y-m-d'),
                    'endPeriod' => $dernierJour->format('Y-m-d'),
                    'format' => 'csvdata',
                ],
            ])->getContent();
        } catch (ExceptionInterface) {
            return '';
        }
    }

    private static function debutFenetre(\DateTimeImmutable $jour): \DateTimeImmutable
    {
        return $jour->modify(\sprintf('-%d days', self::JOURS_EN_ARRIERE));
    }

    private static function estUnCodeDevise(string $devise): bool
    {
        return 1 === preg_match('/^[A-Z]{3}$/', $devise);
    }
}
