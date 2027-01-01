<?php

declare(strict_types=1);

namespace App\Portefeuille\Performance;

use BcMath\Number;

/**
 * Cours d'une action retenu à une date de fin passée (RG-86, RG-282), recalé comme la valeur de la ligne et non arrondi.
 */
final readonly class CoursRetenu
{
    /**
     * @param \DateTimeImmutable $jour     jour coté du cours
     * @param Number|null        $enDevise cours dans la devise de cotation, `null` pour une action cotée en euros
     */
    public function __construct(
        public Number $eur,
        public \DateTimeImmutable $jour,
        public ?Number $enDevise = null,
        public ?string $devise = null,
    ) {
    }
}
