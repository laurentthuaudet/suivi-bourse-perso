<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Change\FournisseurTauxChange;
use App\Change\SerieTaux;
use App\Tests\Support\Fabrique;
use BcMath\Number;

/**
 * Taux de change publiés, pilotés par le test ; même règle de choix que la source réelle (SerieTaux).
 *
 * L'état est statique pour survivre aux redémarrages du noyau entre deux requêtes ; il est remis à zéro par chaque test.
 */
final class TauxChangeEnMemoire implements FournisseurTauxChange
{
    /** @var array<string, array<string, Number>> */
    private static array $publies = [];

    /** @var list<string> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$publies = [];
        self::$demandes = [];
    }

    public static function publier(string $devise, string $jour, string $taux): void
    {
        self::$publies[$devise][$jour] = Fabrique::nombre($taux);
    }

    /**
     * @return list<string>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    public function taux(string $devise, \DateTimeImmutable $jour): ?Number
    {
        self::$demandes[] = $devise.' '.$jour->format('Y-m-d');

        return SerieTaux::applicable(self::$publies[$devise] ?? [], $jour);
    }
}
