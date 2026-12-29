<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Change\FournisseurHistoriqueTaux;
use App\Change\TauxAttendus;
use App\Tests\Support\Fabrique;
use BcMath\Number;

/**
 * Série des taux de change de la BCE, pilotée par le test (RG-184) ; une devise sans taux publié rend une série vide, une devise en échec rend `null`.
 * L'état est statique pour survivre aux redémarrages du noyau entre deux requêtes ; il est remis à zéro par chaque test.
 */
final class HistoriqueTauxEnMemoire implements FournisseurHistoriqueTaux
{
    /** @var array<string, array<string, Number>> */
    private static array $publies = [];

    /** @var list<string> */
    private static array $enEchec = [];

    /** @var list<array{string, string}> */
    private static array $enEchecDepuis = [];

    /** @var list<array{string, string, string|null}> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$publies = [];
        self::$enEchec = [];
        self::$enEchecDepuis = [];
        self::$demandes = [];
    }

    public static function publier(string $devise, string $jour, string $taux): void
    {
        self::$publies[$devise][$jour] = Fabrique::nombre($taux);
    }

    public static function rendreEnEchec(string $devise): void
    {
        self::$enEchec[] = $devise;
    }

    /**
     * Met en échec la seule demande qui commence ce jour-là.
     */
    public static function rendreEnEchecDepuis(string $devise, string $du): void
    {
        self::$enEchecDepuis[] = [$devise, $du];
    }

    /**
     * La source répond de nouveau à toutes les demandes.
     */
    public static function retablir(): void
    {
        self::$enEchec = [];
        self::$enEchecDepuis = [];
    }

    /**
     * Demandes reçues : devise, jour de début (inclus) et jour de fin (exclu), `null` jusqu'au jour même.
     *
     * @return list<array{string, string, string|null}>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    public function demander(string $devise, \DateTimeImmutable $du, ?\DateTimeImmutable $au = null): TauxAttendus
    {
        self::$demandes[] = [$devise, $du->format('Y-m-d'), $au?->format('Y-m-d')];
        if (\in_array($devise, self::$enEchec, true) || \in_array([$devise, $du->format('Y-m-d')], self::$enEchecDepuis, true)) {
            return new TauxAttendus(static fn (): ?array => null);
        }

        $debut = $du->format('Y-m-d');
        $fin = $au?->format('Y-m-d');
        $taux = array_filter(self::$publies[$devise] ?? [], static fn (Number $t, string $jour): bool => $jour >= $debut && (null === $fin || $jour < $fin), \ARRAY_FILTER_USE_BOTH);

        return new TauxAttendus(static fn (): array => $taux);
    }
}
