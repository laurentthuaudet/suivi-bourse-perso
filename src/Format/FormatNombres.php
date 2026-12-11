<?php

declare(strict_types=1);

namespace App\Format;

use App\Decimal\Decimal;
use BcMath\Number;

/**
 * Formats des nombres et des montants à la française, hors de Twig : « 2 400,00 € », « 9 000 actions ». Partagé par les filtres Twig
 * et par le code qui compose des textes (frises, tableau des objectifs).
 */
final readonly class FormatNombres
{
    /**
     * Montant en euros à 2 décimales ; vide si absent.
     */
    public function montant(?Number $montant): string
    {
        return null === $montant ? '' : $this->grouper($montant->round(2)->value).' €';
    }

    /**
     * Nombre sans zéros inutiles, avec au moins le nombre de décimales demandé.
     */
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

        return $this->grouper($texte);
    }

    /**
     * Quantité détenue d'une ligne détenue, « 9 000 actions » ; « action » au singulier en dessous de 2 (RG-109).
     */
    public function actions(Number $quantite): string
    {
        return $this->nombre($quantite).' '.($quantite->compare(2) < 0 ? 'action' : 'actions');
    }

    /**
     * Sépare les milliers par une espace et remplace le point décimal par une virgule.
     */
    public function grouper(string $nombre): string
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
