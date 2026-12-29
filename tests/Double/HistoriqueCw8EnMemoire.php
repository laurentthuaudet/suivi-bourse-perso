<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Cours\FournisseurHistoriqueCw8;
use App\Cours\HistoriqueCw8Attendu;
use App\Tests\Support\Fabrique;
use BcMath\Number;
use Symfony\Component\Clock\Clock;

/**
 * Historique du CW8, piloté par le test ; sans cours défini dans la période, ou en mode « indisponible », la source ne répond pas (RG-107).
 *
 * Il ne rend que les cours définis dans la période demandée (du jour de début inclus au jour de fin exclu ; sans fin, jusqu'à « maintenant » + 1 jour d'après l'horloge),
 * comme la source, et enregistre les périodes demandées. Un scénario donne, à la place, une réponse par demande, telle quelle, dans l'ordre où l'actualisation les lance : rechargement complet ou cours du présent, remontée vers le passé,
 * puis rechargement déclenché par une rupture (RG-160). L'état est statique pour survivre aux redémarrages du noyau entre deux requêtes ;
 * il est remis à zéro par chaque test.
 */
final class HistoriqueCw8EnMemoire implements FournisseurHistoriqueCw8
{
    /** @var array<string, Number> */
    private static array $cours = [];

    private static bool $indisponible = false;

    /** @var list<array<string, Number>|null> */
    private static array $scenario = [];

    /** Nombre de demandes déjà reçues quand le scénario a été défini : il compte à partir de là. */
    private static int $debutScenario = 0;

    /** @var list<array{string, string|null}> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$cours = [];
        self::$indisponible = false;
        self::$scenario = [];
        self::$debutScenario = 0;
        self::$demandes = [];
    }

    public static function definir(string $jour, string $cloture): void
    {
        self::$cours[$jour] = Fabrique::nombre($cloture);
    }

    public static function rendreIndisponible(): void
    {
        self::$indisponible = true;
    }

    /**
     * Réponses des demandes successives : cours par jour « AAAA-MM-JJ » => clôture, ou `null` pour une demande en échec. Une demande
     * au-delà du scénario reçoit la réponse commune (cours définis ou source indisponible).
     *
     * @param list<array<string, string>|null> $reponses
     */
    public static function scenario(array $reponses): void
    {
        self::$debutScenario = \count(self::$demandes);
        self::$scenario = array_map(static fn (?array $cours): ?array => null === $cours ? null : array_map(Fabrique::nombre(...), $cours), $reponses);
    }

    /**
     * Périodes « AAAA-MM-JJ » reçues à chaque demande : jour de début (inclus) et jour de fin (exclu), `null` jusqu'au jour même.
     *
     * @return list<array{string, string|null}>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    public function demander(\DateTimeImmutable $du, ?\DateTimeImmutable $au = null): HistoriqueCw8Attendu
    {
        $rang = \count(self::$demandes) - self::$debutScenario;
        self::$demandes[] = [$du->format('Y-m-d'), $au?->format('Y-m-d')];
        $reponse = \array_key_exists($rang, self::$scenario)
            ? self::$scenario[$rang]
            : (self::$indisponible ? null : self::de($du, $au));

        return new HistoriqueCw8Attendu(static fn (): ?array => $reponse);
    }

    /**
     * Cours définis dans la période : du jour de début (inclus) au jour de fin (exclu) ; sans fin demandée, jusqu'à l'instant « maintenant » + 1 jour
     * (comme la source, qui date un cours à minuit de Paris).
     *
     * @return array<string, Number>|null `null` quand aucun cours n'est défini dans la période, comme la source
     */
    private static function de(\DateTimeImmutable $du, ?\DateTimeImmutable $au): ?array
    {
        // Comme la source : les bornes sont des instants (minuit de Paris du jour de début et de fin, ou « maintenant » + 1 jour sans fin),
        // et un cours du jour est daté de minuit à Paris.
        $paris = new \DateTimeZone('Europe/Paris');
        $debut = new \DateTimeImmutable($du->format('Y-m-d'), $paris);
        $fin = null === $au ? Clock::get()->now()->modify('+1 day') : new \DateTimeImmutable($au->format('Y-m-d'), $paris);

        $cours = array_filter(self::$cours, static function (string $jour) use ($paris, $debut, $fin): bool {
            $instant = new \DateTimeImmutable($jour, $paris);

            return $instant >= $debut && $instant < $fin;
        }, \ARRAY_FILTER_USE_KEY);

        return [] === $cours ? null : $cours;
    }
}
