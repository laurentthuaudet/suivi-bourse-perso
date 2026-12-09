<?php

declare(strict_types=1);

namespace App\Cours;

use BcMath\Number;

/**
 * Division d'actions publiée par la source des cours (RG-190) : « numérateur:dénominateur » à une date (10:1 = ratio 10).
 */
final readonly class DivisionPubliee
{
    /** Échelle du ratio, comme celle des calculs de la frise. */
    private const int ECHELLE = 12;

    /**
     * @param string $jour « AAAA-MM-JJ », jour de la place de cotation
     */
    public function __construct(
        public string $jour,
        public Number $numerateur,
        public Number $denominateur,
    ) {
    }

    public function ratio(): Number
    {
        return $this->numerateur->div($this->denominateur, self::ECHELLE);
    }
}
