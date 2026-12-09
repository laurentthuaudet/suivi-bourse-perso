<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Nature des demandes d'historique du CW8 d'une actualisation (RG-106, RG-158, RG-159).
 */
enum CasPlanHistorique
{
    /** Aucune opération : rien à récupérer. */
    case Rien;

    /** Rechargement complet de l'historique. */
    case Complet;

    /** Cours manquants jusqu'au jour même, et remontée vers le passé si elle est due. */
    case Courant;
}
