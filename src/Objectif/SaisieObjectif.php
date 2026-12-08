<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Decimal\Decimal;
use App\Twig\FormatExtension;
use BcMath\Number;

/**
 * Lecture unique de la saisie d'un objectif de cours (RG-144) : la validation et l'enregistrement passent par ici, jamais par deux lectures.
 */
final class SaisieObjectif
{
    public const string MESSAGE = 'L\'objectif doit être un nombre strictement positif, inférieur à 10 000 000, avec au plus 4 décimales.';

    private const int DECIMALES = 4;

    private const string LIMITE = '10000000';

    /**
     * Espace, espace insécable (U+00A0) et fine insécable (U+202F), séparateurs de milliers affichés.
     */
    private const string ESPACES = '/[\s\x{00A0}\x{202F}]+/u';

    /**
     * Champ laissé vide (espaces seuls compris) : l'objectif est effacé.
     */
    public static function estVide(?string $saisie): bool
    {
        return '' === self::sansEspaces($saisie);
    }

    /**
     * Vide ou lisible : la saisie est acceptée.
     */
    public static function estValide(?string $saisie): bool
    {
        return self::estVide($saisie) || null !== self::lire($saisie);
    }

    /**
     * Valeur saisie, sans zéro inutile ; `null` si le champ est vide ou refusé (RG-144 : `estVide()` les distingue).
     */
    public static function lire(?string $saisie): ?Number
    {
        $texte = self::sansEspaces($saisie);
        if ('' === $texte) {
            return null;
        }

        $nombre = Decimal::depuisTexte($texte);
        if (null === $nombre || $nombre->compare(0) <= 0 || $nombre->compare(self::LIMITE) >= 0) {
            return null;
        }

        $compact = Decimal::compact($nombre);
        $decimales = str_contains($compact, '.') ? \strlen(substr($compact, strpos($compact, '.') + 1)) : 0;

        return $decimales > self::DECIMALES ? null : $nombre->round(self::DECIMALES);
    }

    /**
     * Objectif tel qu'enregistré, sans zéro inutile, avec séparateur de milliers et virgule décimale (« 10,8 », « 1 234,5 ») ; vide sans objectif.
     * Le champ de saisie reprend ce texte, que `lire()` accepte.
     */
    public static function afficher(?Number $objectif): string
    {
        return new FormatExtension()->nombre($objectif);
    }

    private static function sansEspaces(?string $saisie): string
    {
        return null === $saisie ? '' : (preg_replace(self::ESPACES, '', $saisie) ?? '');
    }
}
