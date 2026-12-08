<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Decimal\Decimal;
use BcMath\Number;

/**
 * Fourchette d'une ligne (RG-149, RG-155) : positions, en pourcentage de la largeur de la fourchette, des repères bas, central et haut,
 * du cours (point) et du trait qui le relie à la barre quand il est hors de la fourchette.
 *
 * La barre va du repère bas au repère haut. Dans la fourchette elle occupe toute la largeur ; avec un cours dehors, l'échelle s'étend
 * jusqu'au cours et la barre raccourcit, sans descendre sous la moitié de la largeur (le point reste alors au bord) ni laisser
 * moins de la distance minimale entre le point et la barre.
 */
final readonly class Fourchette
{
    /** Part minimale de la largeur occupée par la barre quand le cours est dehors (RG-155). */
    private const int BARRE_MIN = 50;

    /** Part maximale : le reste est la distance minimale entre le point et la barre (RG-155). */
    private const int BARRE_MAX = 92;

    /**
     * @param string      $positionBas     position du repère bas (0 à 100, sans zéro inutile)
     * @param string      $positionHaut    position du repère haut
     * @param string|null $positionCentral position du repère central ; `null` sans objectif central
     * @param string|null $positionCours   position du point du cours ; `null` sans cours
     * @param string|null $traitDe         début du trait entre le point et la barre ; `null` si le cours est dans la fourchette
     * @param string|null $traitA          fin du trait
     */
    private function __construct(
        public string $positionBas,
        public string $positionHaut,
        public ?string $positionCentral,
        public ?string $positionCours,
        public ?string $traitDe,
        public ?string $traitA,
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

        $sous = null !== $cours && $cours->compare($bas) < 0;
        $dessus = null !== $cours && $cours->compare($haut) > 0;
        $ecartBarre = $haut->sub($bas);

        // Part de la largeur occupée par la barre, et position de son bord gauche.
        $part = new Number(100);
        if ($sous || $dessus) {
            $etendue = $sous ? $haut->sub($cours) : $cours->sub($bas);
            $part = $ecartBarre->mul(100)->div($etendue, 10);
            $part = match (true) {
                $part->compare(self::BARRE_MIN) < 0 => new Number(self::BARRE_MIN),
                $part->compare(self::BARRE_MAX) > 0 => new Number(self::BARRE_MAX),
                default => $part,
            };
        }
        $debut = $sous ? new Number(100)->sub($part) : new Number(0);

        $position = static fn (Number $x): string => Decimal::compact($debut->add($x->sub($bas)->mul($part)->div($ecartBarre, 10))->round(1));

        $positionBas = $position($bas);
        $positionHaut = $position($haut);
        $positionCours = match (true) {
            $sous => '0',
            $dessus => '100',
            null === $cours => null,
            default => $position($cours),
        };

        return new self(
            $positionBas,
            $positionHaut,
            null === $central ? null : $position($central),
            $positionCours,
            $sous ? '0' : ($dessus ? $positionHaut : null),
            $sous ? $positionBas : ($dessus ? '100' : null),
            self::libelle($bas, $central, $haut, $coursAffiche, $sous, $dessus),
        );
    }

    /**
     * « Cours <cours> : objectif bas <bas>, central <central>, haut <haut>. », éléments absents omis (sans cours : « Objectif bas … ») ;
     * « Cours <cours>, sous l'objectif bas : … » ou « …, au-dessus de l'objectif haut : … » hors de la fourchette (RG-155).
     */
    private static function libelle(Number $bas, ?Number $central, Number $haut, ?string $coursAffiche, bool $sous, bool $dessus): string
    {
        $objectifs = ['bas '.self::format($bas)];
        if (null !== $central) {
            $objectifs[] = 'central '.self::format($central);
        }
        $objectifs[] = 'haut '.self::format($haut);

        if (null === $coursAffiche) {
            return 'Objectif '.implode(', ', $objectifs).'.';
        }

        $situation = match (true) {
            $sous => ', sous l\'objectif bas',
            $dessus => ', au-dessus de l\'objectif haut',
            default => '',
        };

        return 'Cours '.$coursAffiche.$situation.' : objectif '.implode(', ', $objectifs).'.';
    }

    private static function format(Number $objectif): string
    {
        return SaisieObjectif::afficher($objectif);
    }
}
