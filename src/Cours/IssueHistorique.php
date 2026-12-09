<?php

declare(strict_types=1);

namespace App\Cours;

/**
 * Issue d'une demande d'historique d'une ligne (RG-183, RG-186).
 */
enum IssueHistorique
{
    /** Au moins un cours lisible. */
    case Obtenu;

    /** Réponse aboutie sans résultat utile : action inconnue de la source, recherche par code ISIN vide, aucun cours (RG-186). */
    case SansResultat;

    /** Source injoignable, délai dépassé, limitation de débit, réponse ou division illisible (RG-183). */
    case Echec;
}
