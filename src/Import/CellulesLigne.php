<?php

declare(strict_types=1);

namespace App\Import;

use App\Decimal\Decimal;
use BcMath\Number;
use OpenSpout\Common\Entity\Row;

/**
 * Accès par nom de colonne aux cellules d'une ligne d'export.
 */
final readonly class CellulesLigne
{
    /**
     * @param array<string, int> $colonnes index de chaque colonne, par en-tête normalisé
     */
    public function __construct(
        private Row $ligne,
        private array $colonnes,
    ) {
    }

    public function valeur(string $colonne): mixed
    {
        $index = $this->colonnes[$colonne] ?? null;
        if (null === $index) {
            return null;
        }

        return ($this->ligne->cells[$index] ?? null)?->getValue();
    }

    /**
     * Contenu de la cellule tel qu'il apparaît, pour les comparaisons et les messages (RG-21).
     */
    public function texte(string $colonne): string
    {
        $valeur = $this->valeur($colonne);

        return match (true) {
            \is_string($valeur) => trim($valeur),
            \is_int($valeur), \is_float($valeur) => null !== ($nombre = Decimal::depuisNombre($valeur)) ? Decimal::compact($nombre) : '',
            $valeur instanceof \DateTimeInterface => $valeur->format('d/m/Y'),
            \is_bool($valeur) => $valeur ? 'VRAI' : 'FAUX',
            default => '',
        };
    }

    public function nombre(string $colonne): ?Number
    {
        $valeur = $this->valeur($colonne);

        return match (true) {
            \is_int($valeur), \is_float($valeur) => Decimal::depuisNombre($valeur),
            \is_string($valeur) => Decimal::depuisTexte($valeur),
            default => null,
        };
    }
}
