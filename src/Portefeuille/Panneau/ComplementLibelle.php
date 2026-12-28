<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Entity\Operation;
use App\Format\FormatNombres;
use App\Portefeuille\Detention\EffetApplique;

/**
 * Ce qui suit le libellé d'un événement de titres traité ou dont l'effet est saisi, partout où il est nommé hors du panneau d'un import
 * (RG-242).
 */
final class ComplementLibelle
{
    public static function de(Operation $operation, ?EffetApplique $effet): string
    {
        if (null === $effet) {
            return $operation->evenementTraite ? ' (traité)' : '';
        }

        $format = new FormatNombres();
        $cible = $effet->effet->ligneCible;

        return \sprintf(
            ' (%s → %s%s)',
            $format->nombre($effet->avant->round(6)),
            $format->actions($effet->apres),
            null === $cible ? '' : ', remplacé par '.$cible->instrument,
        );
    }
}
