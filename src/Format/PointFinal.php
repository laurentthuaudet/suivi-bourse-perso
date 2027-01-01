<?php

declare(strict_types=1);

namespace App\Format;

/**
 * Point final d'un message qui se termine par un nom d'instrument, sans doubler celui du nom (RG-227, RG-258).
 */
final class PointFinal
{
    public static function ajouter(string $phrase): string
    {
        return str_ends_with($phrase, '.') ? $phrase : $phrase.'.';
    }
}
