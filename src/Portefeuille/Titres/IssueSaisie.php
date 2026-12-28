<?php

declare(strict_types=1);

namespace App\Portefeuille\Titres;

/**
 * Pourquoi une saisie sur un événement de titres (effet, rattachement, actions reçues) a été enregistrée ou refusée.
 */
enum IssueSaisie
{
    case Enregistree;

    /** RG-238 : l'événement ou le rattachement a disparu, ou son état ne permet plus la saisie. */
    case Disparue;

    /** RG-234 : le titre choisi n'est plus proposé. */
    case TitreRefuse;

    /** RG-234 : aucune action détenue avant l'événement ou la date. */
    case AucuneAction;

    /** RG-257 : le code ISIN du titre à créer est déjà connu. */
    case IsinConnu;
}
