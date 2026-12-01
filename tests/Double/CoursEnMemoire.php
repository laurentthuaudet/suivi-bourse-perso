<?php

declare(strict_types=1);

namespace App\Tests\Double;

use App\Cours\CoursObtenu;
use App\Cours\FournisseurCours;
use App\Tests\Support\Fabrique;

/**
 * Cours des actions, pilotés par le test ; une action sans cours défini est « indisponible ».
 *
 * L'état est statique pour survivre aux redémarrages du noyau entre deux requêtes ; il est remis à zéro par chaque test.
 */
final class CoursEnMemoire implements FournisseurCours
{
    /** @var array<string, CoursObtenu> */
    private static array $cours = [];

    /** @var list<string> */
    private static array $demandes = [];

    public static function reinitialiser(): void
    {
        self::$cours = [];
        self::$demandes = [];
    }

    public static function definir(string $isin, string $valeur, string $devise, string $jour): void
    {
        self::$cours[$isin] = new CoursObtenu(Fabrique::nombre($valeur), $devise, new \DateTimeImmutable($jour));
    }

    /**
     * @return list<string>
     */
    public static function demandes(): array
    {
        return self::$demandes;
    }

    public function coursDes(array $lignes): array
    {
        $cours = [];
        foreach ($lignes as $ligne) {
            self::$demandes[] = $ligne->isin;
            if (isset(self::$cours[$ligne->isin])) {
                $cours[$ligne->isin] = self::$cours[$ligne->isin];
            }
        }

        return $cours;
    }
}
