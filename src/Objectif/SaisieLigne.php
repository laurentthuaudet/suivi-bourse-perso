<?php

declare(strict_types=1);

namespace App\Objectif;

use BcMath\Number;

/**
 * Saisie validée d'une ligne : objectifs lus (`null` si le champ est vide) et coche « N/A ».
 */
final readonly class SaisieLigne
{
    public function __construct(
        public ?Number $bas,
        public ?Number $central,
        public ?Number $haut,
        public bool $nonApplicable,
    ) {
    }
}
