<?php

declare(strict_types=1);

namespace App\Twig;

use App\Decimal\Decimal;
use BcMath\Number;
use Twig\Attribute\AsTwigFilter;

/**
 * Formats d'affichage à la française : « 2 400,00 € », « 10,00 % », « 1,5 ».
 */
final class FormatExtension
{
    public const string NON_CALCULABLE = '—';

    /**
     * Montant en euros à 2 décimales ; vide si absent.
     */
    #[AsTwigFilter('montant')]
    public function montant(?Number $montant): string
    {
        return null === $montant ? '' : self::grouper($montant->round(2)->value).' €';
    }

    /**
     * Gain en euros à 2 décimales, précédé de « + » s'il est positif une fois arrondi (RG-59, RG-62) ; « — » si non calculable.
     */
    #[AsTwigFilter('gain')]
    public function gain(?Number $gain): string
    {
        if (null === $gain) {
            return self::NON_CALCULABLE;
        }

        return ($gain->round(2)->compare(0) > 0 ? '+' : '').$this->montant($gain);
    }

    /**
     * Classe de couleur d'un gain ou d'une performance, décidée sur la valeur affichée après arrondi (RG-62) :
     * « positif », « negatif », ou vide pour zéro et « — ».
     */
    #[AsTwigFilter('tendance')]
    public function tendance(Number|float|null $valeur): string
    {
        $signe = match (true) {
            null === $valeur => 0,
            $valeur instanceof Number => $valeur->round(2)->compare(0),
            default => round($valeur * 100, 2) <=> 0.0,
        };

        return match (true) {
            $signe > 0 => 'positif',
            $signe < 0 => 'negatif',
            default => '',
        };
    }

    /**
     * Performance annualisée en pourcentage à 2 décimales (RG-12) ; « — » si non calculable (RG-13).
     */
    #[AsTwigFilter('pourcentage')]
    public function pourcentage(?float $taux): string
    {
        if (null === $taux) {
            return self::NON_CALCULABLE;
        }
        $pourcentage = round($taux * 100, 2);

        return number_format(0.0 === $pourcentage ? 0.0 : $pourcentage, 2, ',', ' ').' %';
    }

    /**
     * Écart avec le CW8 en points, 1 décimale, précédé de « + » s'il est positif une fois arrondi (RG-103).
     */
    #[AsTwigFilter('ecart')]
    public function ecart(?float $points): string
    {
        if (null === $points) {
            return self::NON_CALCULABLE;
        }
        $arrondi = round($points, 1);

        return ($arrondi > 0 ? '+' : '').number_format(0.0 === $arrondi ? 0.0 : $arrondi, 1, ',', ' ');
    }

    /**
     * Classe de couleur d'un écart avec le CW8, décidée sur la valeur affichée après arrondi (RG-103) : vert si positif, rouge si négatif,
     * vide s'il est nul.
     */
    #[AsTwigFilter('tendance_ecart')]
    public function tendanceEcart(?float $points): string
    {
        return match (true) {
            null === $points => '',
            round($points, 1) > 0 => 'positif',
            round($points, 1) < 0 => 'negatif',
            default => '',
        };
    }

    /**
     * Pourcentage déjà exprimé en points (rendement total, RG-85), à 2 décimales ; « — » si non calculable.
     */
    #[AsTwigFilter('rendement')]
    public function rendement(?Number $pourcentage): string
    {
        return null === $pourcentage ? self::NON_CALCULABLE : self::grouper($pourcentage->round(2)->value).' %';
    }

    /**
     * Écart à l'objectif central (RG-148) : pourcentage à 2 décimales, précédé de « + » s'il est positif une fois arrondi ; « — » si non calculable.
     * La couleur se décide avec `tendance`.
     */
    #[AsTwigFilter('ecart_objectif')]
    public function ecartObjectif(?Number $ecart): string
    {
        if (null === $ecart) {
            return self::NON_CALCULABLE;
        }

        return ($ecart->round(2)->compare(0) > 0 ? '+' : '').$this->rendement($ecart);
    }

    /**
     * Nombre sans zéros inutiles, avec au moins le nombre de décimales demandé.
     */
    #[AsTwigFilter('nombre')]
    public function nombre(?Number $nombre, int $decimalesMin = 0): string
    {
        if (null === $nombre) {
            return '';
        }

        $texte = Decimal::compact($nombre);
        $decimales = str_contains($texte, '.') ? \strlen(substr($texte, strpos($texte, '.') + 1)) : 0;
        if ($decimales < $decimalesMin) {
            $texte = $nombre->round($decimalesMin)->value;
        }

        return self::grouper($texte);
    }

    /**
     * Quantité détenue d'une ligne détenue, « 9 000 actions » ; « action » au singulier en dessous de 2 (RG-109).
     */
    #[AsTwigFilter('actions')]
    public function actions(Number $quantite): string
    {
        return $this->nombre($quantite).' '.($quantite->compare(2) < 0 ? 'action' : 'actions');
    }

    /**
     * Date et heure de Paris, « 02/12/2026 14:05 » (RG-30, RG-31) ; les dates enregistrées sont en UTC.
     */
    #[AsTwigFilter('date_paris')]
    public function dateParis(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m/Y H:i');
    }

    /**
     * Sépare les milliers par une espace et remplace le point décimal par une virgule.
     */
    private static function grouper(string $nombre): string
    {
        $signe = str_starts_with($nombre, '-') ? '-' : '';
        $parties = explode('.', ltrim($nombre, '-'), 2);
        $entier = $parties[0];
        $decimales = $parties[1] ?? null;
        $entier = ltrim(strrev(chunk_split(strrev($entier), 3, ' ')), ' ');
        $texte = $signe.$entier.(null === $decimales ? '' : ','.$decimales);

        return \in_array($texte, ['-0', '-0,00'], true) ? ltrim($texte, '-') : $texte;
    }
}
