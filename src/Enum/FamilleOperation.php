<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Famille d'un type d'opération : ce qui décide de son effet sur les montants, les quantités et l'affichage.
 */
enum FamilleOperation
{
    /** Achat et transfert entrant : ajoute des actions. */
    case Acquisition;
    case Vente;
    /** Événement en argent : un montant, aucune action (RG-215). */
    case SommePercue;
    case Division;
    /** Événement qui change les titres, sans effet sur les quantités, avec ou sans montant (RG-216, RG-217). */
    case EvenementDeTitres;
}
