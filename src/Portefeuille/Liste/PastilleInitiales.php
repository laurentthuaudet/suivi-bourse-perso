<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use Symfony\Component\String\UnicodeString;

/**
 * Pastille placée devant le nom d'un instrument (RG-304, RG-305, RG-310) : un repère visuel, sans information propre.
 */
final readonly class PastilleInitiales
{
    public const int NOMBRE_DE_COULEURS = 6;

    /** Nom annoté par le courtier : « *Delisted … (<Nom>) » ou « **See … (<Nom>) » (RG-310). */
    private const string NOM_ANNOTE = '/^\s*\*+(?:delisted|see)\b/iu';

    /**
     * @param int $couleur de 1 à NOMBRE_DE_COULEURS
     */
    private function __construct(
        public string $initiales,
        public int $couleur,
    ) {
    }

    public static function de(string $instrument, string $isin): self
    {
        $initiales = 1 === preg_match(self::NOM_ANNOTE, $instrument) ? self::deuxPremiers(self::entreParentheses($instrument)) : '';
        if ('' === $initiales) {
            $initiales = self::deuxPremiers($instrument);
        }

        return new self(
            '' === $initiales ? mb_substr($isin, 0, 2) : $initiales,
            // RG-305 : le seul code ISIN décide, donc la couleur survit au tri, au réimport et au renommage.
            crc32($isin) % self::NOMBRE_DE_COULEURS + 1,
        );
    }

    /**
     * Deux premières lettres ou chiffres, en majuscules ; un accent reste avec sa lettre (RG-304).
     */
    private static function deuxPremiers(string $texte): string
    {
        preg_match_all('/[\p{L}\p{N}]\p{Mn}*/u', new UnicodeString($texte)->normalize(UnicodeString::NFC)->toString(), $caracteres);

        return mb_convert_case(implode('', \array_slice($caracteres[0], 0, 2)), \MB_CASE_UPPER_SIMPLE);
    }

    /**
     * Texte qui suit la première parenthèse ouvrante, jusqu'à sa fermeture ou, sans elle, jusqu'à la fin ; vide sans parenthèse (RG-310).
     */
    private static function entreParentheses(string $nom): string
    {
        $debut = strpos($nom, '(');
        if (false === $debut) {
            return '';
        }
        $texte = substr($nom, $debut + 1);
        $profondeur = 0;
        for ($i = 0, $longueur = \strlen($texte); $i < $longueur; ++$i) {
            if ('(' === $texte[$i]) {
                ++$profondeur;
            } elseif (')' === $texte[$i] && 0 === $profondeur--) {
                return substr($texte, 0, $i);
            }
        }

        return $texte;
    }
}
