<?php

declare(strict_types=1);

namespace App\Portefeuille\Commun;

use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\ParcoursQuantites;

/**
 * Les opérations d'une ligne, anciens titres compris, séparées en opérations retenues pour le calcul et opérations exclues (RG-95),
 * avec ses effets et rattachements et le parcours de ses quantités.
 *
 * Seul endroit du code de calcul qui lit l'état d'exclusion : tout calcul part de `retenues`.
 */
final readonly class OperationsLigne
{
    /**
     * @param list<Operation> $toutes                   exclues comprises, dans l'ordre reçu
     * @param list<Operation> $retenues                 les mêmes sans les opérations exclues
     * @param int             $nombreEvenementsDeTitres événements de titres en attente (RG-223)
     * @param list<Ligne>     $anciensTitres            titres rattachés à la ligne (RG-228)
     */
    private function __construct(
        public array $toutes,
        public array $retenues,
        public int $nombreExclues,
        public int $nombreEvenementsDeTitres,
        public array $anciensTitres,
        public ParcoursQuantites $parcours,
    ) {
    }

    /**
     * @param list<Operation>   $operations opérations d'une ligne, dans l'ordre du dépôt
     * @param list<EffetTitres> $effets     effets et rattachements de la ligne ; ceux d'un même jour dans l'ordre d'application
     */
    public static function depuis(array $operations, array $effets = []): self
    {
        $retenues = array_values(array_filter($operations, static fn (Operation $o): bool => !$o->exclueDuCalcul));

        // L'effet d'un événement exclu est ignoré comme lui (RG-95) ; les événements sont comparés sans être chargés un à un.
        $identifiants = array_flip(array_map(spl_object_id(...), $retenues));
        $effets = array_values(array_filter($effets, static fn (EffetTitres $e): bool => null === $e->operation || isset($identifiants[spl_object_id($e->operation)])));

        $pourvus = [];
        $anciensTitres = [];
        foreach ($effets as $effet) {
            if (null !== $effet->operation) {
                $pourvus[spl_object_id($effet->operation)] = true;
            }
            if (null !== $effet->ligneCible) {
                $anciensTitres[] = $effet->ligne;
            }
        }

        $enAttente = array_filter($retenues, static fn (Operation $o): bool => FamilleOperation::EvenementDeTitres === $o->type->famille()
            && !$o->evenementTraite && !isset($pourvus[spl_object_id($o)]));

        return new self($operations, $retenues, \count($operations) - \count($retenues), \count($enAttente), $anciensTitres, ParcoursQuantites::parcourir($retenues, $effets));
    }

    /**
     * Effets et rattachements dont le nombre d'actions a été recalculé en proportion (RG-231), par date.
     *
     * @return list<EffetApplique>
     */
    public function saisiesAVerifier(): array
    {
        return array_values(array_filter($this->parcours->effets, static fn (EffetApplique $e): bool => $e->aVerifier));
    }
}
