<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

/**
 * Motif de l'absence de la courbe de la valeur de la ligne ; ordre de priorité : RG-179, RG-236, RG-178 (cours, puis taux), RG-188 et RG-237.
 */
enum TypeCourbeAbsente
{
    /** RG-179 : division d'actions sans ratio. */
    case Ratio;

    /** RG-236 : la ligne a un ancien titre. */
    case AncienTitre;

    /** RG-178 : aucun cours conservé au premier jour de détention. */
    case Cours;

    /** RG-178 : aucun taux de change conservé au premier jour de détention. */
    case Taux;

    /** RG-188 : division du courtier sans division concordante chez la source des cours. */
    case Division;

    /** RG-237 : effet d'un événement sans division concordante chez la source des cours. */
    case Effet;
}
