<?php

declare(strict_types=1);

namespace App\Portefeuille\Commun;

use App\Entity\Operation;
use App\Enum\FamilleOperation;

/**
 * Les opérations d'une ligne, séparées en opérations retenues pour le calcul et opérations exclues (RG-95).
 *
 * Seul endroit du code de calcul qui lit l'état d'exclusion : tout calcul part de `retenues`.
 */
final readonly class OperationsLigne
{
    /**
     * @param list<Operation> $toutes   exclues comprises, dans l'ordre reçu
     * @param list<Operation> $retenues les mêmes sans les opérations exclues
     */
    private function __construct(
        public array $toutes,
        public array $retenues,
        public int $nombreExclues,
        public int $nombreEvenementsDeTitres,
    ) {
    }

    /**
     * @param list<Operation> $operations opérations d'une ligne, dans l'ordre du dépôt
     */
    public static function depuis(array $operations): self
    {
        $retenues = array_values(array_filter($operations, static fn (Operation $o): bool => !$o->exclueDuCalcul));

        $evenements = array_filter($retenues, static fn (Operation $o): bool => FamilleOperation::EvenementDeTitres === $o->type->famille());

        return new self($operations, $retenues, \count($operations) - \count($retenues), \count($evenements));
    }
}
