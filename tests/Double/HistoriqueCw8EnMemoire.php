<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Cours\FournisseurHistoriqueCw8;
use App\Cours\HistoriqueCw8Attendu;
use App\Tests\Support\Fabrique;
use BcMath\Number;

/**
 * Historique du CW8, piloté par le test ; sans cours défini, ou en mode « indisponible », la source ne répond pas (RG-107).
 *
 * Il rend tous les cours définis, quelle que soit la date demandée, et enregistre les dates demandées. L'état est statique pour survivre
 * aux redémarrages du noyau entre deux requêtes ; il est remis à zéro par chaque test.
 */
final class HistoriqueCw8EnMemoire implements FournisseurHistoriqueCw8
{
    /** @var array<string, Number> */
    private static array $cours = [];

    private static bool $indisponible = false;

    /** @var list<string> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$cours = [];
        self::$indisponible = false;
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
     * Dates « AAAA-MM-JJ » reçues à chaque demande.
     *
     * @return list<string>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    public function demander(\DateTimeImmutable $depuis): HistoriqueCw8Attendu
    {
        self::$demandes[] = $depuis->format('Y-m-d');
        $reponse = self::$indisponible || [] === self::$cours ? null : self::$cours;

        return new HistoriqueCw8Attendu(static fn (): ?array => $reponse);
    }
}
