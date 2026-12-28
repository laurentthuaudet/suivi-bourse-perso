<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Entity\ActionsRecues;
use App\Entity\Operation;
use App\Format\FormatNombres;
use App\Portefeuille\Detention\EffetApplique;
use BcMath\Number;

/**
 * Ce qui suit le libellé d'un événement de titres traité, dont l'effet ou les actions reçues sont saisis, partout où il est nommé hors du
 * panneau d'un import (RG-242, RG-259), et le texte d'une réception (RG-260, RG-261).
 */
final class ComplementLibelle
{
    public static function de(Operation $operation, ?EffetApplique $effet, ?ActionsRecues $distribution = null): string
    {
        if (null !== $distribution) {
            $quantite = $distribution->quantite();
            $titre = $distribution->ligne === $operation->ligne ? '' : ' '.$distribution->ligne->instrument;

            return \sprintf(' (%s%s %s)', new FormatNombres()->actions($quantite), $titre, self::recues($quantite));
        }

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

    /**
     * « <n> actions reçues de <titre d'origine> ».
     */
    public static function reception(ActionsRecues $reception): string
    {
        $quantite = $reception->quantite();

        return \sprintf('%s %s de %s', new FormatNombres()->actions($quantite), self::recues($quantite), $reception->operation->ligne->instrument);
    }

    /**
     * Accord de « reçue », comme celui d'« action » (RG-109).
     */
    private static function recues(Number $quantite): string
    {
        return $quantite->compare(2) < 0 ? 'reçue' : 'reçues';
    }
}
