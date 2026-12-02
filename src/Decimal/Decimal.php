<?php

declare(strict_types=1);

namespace App\Decimal;

use BcMath\Number;

/**
 * Conversions vers et depuis les décimaux exacts (D2) : aucun calcul monétaire en flottant.
 */
final class Decimal
{
    private const string MOTIF_NOMBRE = '/^-?\d+(\.\d+)?$/';

    /**
     * Valeur numérique d'une cellule Excel, dans sa représentation décimale la plus courte.
     */
    public static function depuisNombre(int|float $nombre): ?Number
    {
        if (\is_int($nombre)) {
            return new Number($nombre);
        }
        if (!is_finite($nombre)) {
            return null;
        }

        $texte = var_export($nombre, true);
        if (str_contains($texte, 'E')) {
            $texte = \sprintf('%.12F', $nombre);
        }

        return self::depuisTexte($texte);
    }

    /**
     * Nombre lu ou saisi en texte, avec point ou virgule décimale ; null s'il est illisible.
     */
    public static function depuisTexte(string $texte): ?Number
    {
        $texte = str_replace(',', '.', trim($texte));
        if (1 !== preg_match(self::MOTIF_NOMBRE, $texte) || !is_numeric($texte)) {
            return null;
        }

        return new Number($texte);
    }

    public static function abs(Number $nombre): Number
    {
        return $nombre->compare(0) < 0 ? new Number(0)->sub($nombre) : $nombre;
    }

    /**
     * Représentation sans zéros inutiles (« 50 », « 1.5 »).
     */
    public static function compact(Number $nombre): string
    {
        $texte = $nombre->value;
        if (str_contains($texte, '.')) {
            $texte = rtrim(rtrim($texte, '0'), '.');
        }

        return '-0' === $texte ? '0' : $texte;
    }
}
