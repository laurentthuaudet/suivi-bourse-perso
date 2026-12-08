<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Decimal\Decimal;
use BcMath\Number;

/**
 * Fourchette d'une ligne (RG-149) : positions, en pourcentage de la barre, de l'objectif central (trait) et du cours (point).
 */
final readonly class Fourchette
{
    /**
     * @param string|null $positionCentral position du trait en pourcentage de la barre (0 à 100, sans zéro inutile) ; `null` sans objectif central
     * @param string|null $positionCours   position du point en pourcentage de la barre ; `null` sans cours
     */
    private function __construct(
        public ?string $positionCentral,
        public ?string $positionCours,
        public bool $coursHorsFourchette,
        public string $libelle,
    ) {
    }

    /**
     * `null` (case vide) sans objectif bas ou haut, avec bas = haut, ou pour une ligne « N/A ».
     *
     * @param string|null $coursAffiche cours tel qu'affiché, pour le texte équivalent
     */
    public static function calculer(?Number $bas, ?Number $central, ?Number $haut, ?Number $cours, ?string $coursAffiche, bool $nonApplicable): ?self
    {
        if ($nonApplicable || null === $bas || null === $haut || 0 === $bas->compare($haut)) {
            return null;
        }

        $position = static fn (?Number $x): ?string => null === $x ? null : self::borner($x->sub($bas)->mul(100)->div($haut->sub($bas), 10)->round(1));

        return new self(
            $position($central),
            $position($cours),
            null !== $cours && ($cours->compare($bas) < 0 || $cours->compare($haut) > 0),
            self::libelle($bas, $central, $haut, $coursAffiche),
        );
    }

    /**
     * « Cours <cours> : objectif bas <bas>, central <central>, haut <haut>. », éléments absents omis (sans cours : « Objectif bas … »).
     */
    private static function libelle(Number $bas, ?Number $central, Number $haut, ?string $coursAffiche): string
    {
        $objectifs = ['bas '.self::format($bas)];
        if (null !== $central) {
            $objectifs[] = 'central '.self::format($central);
        }
        $objectifs[] = 'haut '.self::format($haut);

        return null === $coursAffiche
            ? 'Objectif '.implode(', ', $objectifs).'.'
            : 'Cours '.$coursAffiche.' : objectif '.implode(', ', $objectifs).'.';
    }

    private static function format(Number $objectif): string
    {
        return SaisieObjectif::afficher($objectif);
    }

    private static function borner(Number $position): string
    {
        return match (true) {
            $position->compare(0) < 0 => '0',
            $position->compare(100) > 0 => '100',
            default => Decimal::compact($position),
        };
    }
}
