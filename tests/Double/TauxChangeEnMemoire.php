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

    /** @var list<int> nombre de taux de chaque demande à la source */
    private static array $appels = [];

    /** @var (\Closure(): void)|null appelé à chaque demande à la source : permet d'agir pendant la lecture d'un envoi (RG-52) */
    private static ?\Closure $espion = null;

    public static function reinitialiser(): void
    {
        self::$publies = [];
        self::$demandes = [];
        self::$appels = [];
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
     * Demandes faites à la source : le nombre de taux de chacune.
     *
     * @return list<int>
     */
    public static function appels(): array
    {
        return self::$appels;
    }

    /**
     * @param \Closure(): void $espion
     */
    public static function espionner(\Closure $espion): void
    {
        self::$espion = $espion;
    }

    public function tauxGroupes(array $demandes): array
    {
        // Comme la source réelle : rien à demander, pas de demande.
        if ([] === $demandes) {
            return [];
        }
        self::$appels[] = \count($demandes);
        if (null !== self::$espion) {
            (self::$espion)();
        }

        $taux = [];
        foreach ($demandes as $cle => [$devise, $jour]) {
            self::$demandes[] = $devise.' '.$jour->format('Y-m-d');
            $retenu = SerieTaux::applicable(self::$publies[$devise] ?? [], $jour);
            if (null !== $retenu) {
                $taux[$cle] = $retenu;
            }
        }

        return $taux;
    }
}
