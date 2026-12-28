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

    /** @var (\Closure(): void)|null appelé à chaque demande de taux : permet d'agir pendant la lecture d'un envoi (RG-52) */
    private static ?\Closure $espion = null;

    public static function reinitialiser(): void
    {
        self::$publies = [];
        self::$demandes = [];
        self::$espion = null;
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

    /**
     * @param \Closure(): void $espion
     */
    public static function espionner(\Closure $espion): void
    {
        self::$espion = $espion;
    }

    public function taux(string $devise, \DateTimeImmutable $jour): ?Number
    {
        self::$demandes[] = $devise.' '.$jour->format('Y-m-d');
        if (null !== self::$espion) {
            (self::$espion)();
        }

        return SerieTaux::applicable(self::$publies[$devise] ?? [], $jour);
    }

    public function tauxGroupes(array $demandes): array
    {
        $taux = [];
        foreach ($demandes as $cle => [$devise, $jour]) {
            $retenu = $this->taux($devise, $jour);
            if (null !== $retenu) {
                $taux[$cle] = $retenu;
            }
        }

        return $taux;
    }
}
