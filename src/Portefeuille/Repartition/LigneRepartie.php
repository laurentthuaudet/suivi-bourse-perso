<?php

declare(strict_types=1);

namespace App\Portefeuille\Repartition;

use App\Portefeuille\Performance\PerformanceLigne;
use BcMath\Number;

/**
 * Une ligne détenue de la page « Portefeuille actuel » (RG-117), dans l'état sans masquage (RG-128) ; le navigateur en recalcule
 * parts et ordre à partir des centimes, du rang et de l'indice de couleur.
 */
final readonly class LigneRepartie
{
    public const string RAISON_DIVISION = 'Non représentée : division d\'actions à renseigner.';
    public const string RAISON_SANS_COURS = 'Non représentée : aucun cours connu.';
    public const string NON_CALCULABLE = '—';

    /**
     * @param int|null $centimes  valeur actuelle en centimes (RG-116) ; `null` sans valeur actuelle (RG-120)
     * @param int|null $pourMille part en pour mille, arrondie à la moitié supérieure ; `null` sans valeur actuelle ou si la somme représentée est nulle (RG-126)
     * @param int      $rang      position par nom d'instrument puis code ISIN, entre toutes les lignes détenues (RG-117)
     * @param int|null $couleur   indice de couleur de 1 à 10, fixé sur l'ordre sans masquage (RG-117) ; `null` sans valeur actuelle
     */
    public function __construct(
        public PerformanceLigne $performance,
        public ?int $centimes,
        public ?int $pourMille,
        public int $rang,
        public ?int $couleur,
        public bool $coursAncien,
    ) {
    }

    public function valeur(): ?Number
    {
        return $this->performance->valeurActuelle;
    }

    /**
     * RG-116 : « 70,0 % », « moins de 0,1 % » pour une part non nulle arrondie à 0, « — » sans part calculable.
     */
    public function part(): string
    {
        return null === $this->pourMille ? self::NON_CALCULABLE : self::libellePart($this->pourMille, $this->centimes ?? 0);
    }

    public static function libellePart(int $pourMille, int $centimes): string
    {
        if (0 === $pourMille && $centimes > 0) {
            return 'moins de 0,1 %';
        }

        return \sprintf('%d,%d %%', intdiv($pourMille, 10), $pourMille % 10);
    }

    /**
     * RG-120 : mention d'une ligne sans valeur actuelle, la division sans ratio passant avant l'absence de cours.
     */
    public function raison(): ?string
    {
        return match (true) {
            null !== $this->centimes => null,
            $this->performance->divisionARenseigner => self::RAISON_DIVISION,
            default => self::RAISON_SANS_COURS,
        };
    }
}
