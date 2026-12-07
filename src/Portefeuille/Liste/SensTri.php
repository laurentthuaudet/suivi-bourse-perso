<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

/**
 * Sens d'un tri par colonne (RG-69) ; la valeur est celle de l'adresse de la page.
 */
enum SensTri: string
{
    case Croissant = 'asc';
    case Decroissant = 'desc';

    public function inverse(): self
    {
        return self::Croissant === $this ? self::Decroissant : self::Croissant;
    }

    /**
     * RG-72 : valeur de l'attribut aria-sort, annoncée par les lecteurs d'écran.
     */
    public function ariaSort(): string
    {
        return self::Croissant === $this ? 'ascending' : 'descending';
    }

    /**
     * RG-72 : flèche affichée dans l'en-tête trié.
     */
    public function fleche(): string
    {
        return self::Croissant === $this ? '▲' : '▼';
    }
}
