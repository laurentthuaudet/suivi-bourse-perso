<?php

declare(strict_types=1);

namespace App\Portefeuille\Commun;

use App\Entity\ActionsRecues;
use App\Entity\EffetTitres;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Portefeuille\Detention\EffetApplique;
use App\Portefeuille\Detention\ParcoursQuantites;

/**
 * Les opérations d'une ligne, anciens titres compris, séparées en opérations retenues pour le calcul et opérations exclues (RG-95),
 * avec ses effets et rattachements, ses actions reçues et le parcours de ses quantités.
 *
 * Seul endroit du code de calcul qui lit l'état d'exclusion : tout calcul part de `retenues`.
 */
final readonly class OperationsLigne
{
    /**
     * @param list<Operation>     $toutes                   exclues comprises, dans l'ordre reçu
     * @param list<Operation>     $retenues                 les mêmes sans les opérations exclues
     * @param int                 $nombreEvenementsDeTitres événements de titres en attente (RG-223)
     * @param list<EffetApplique> $rattachements            ceux des anciens titres, par date, puis nom et code ISIN de l'ancien titre (RG-230)
     * @param list<Ligne>         $anciensTitres            titres rattachés à la ligne (RG-228), dans le même ordre
     * @param list<ActionsRecues> $receptions               actions reçues d'une autre ligne, dans l'ordre de RG-260
     * @param list<ActionsRecues> $distributions            actions reçues saisies sur un événement retenu de la ligne
     */
    private function __construct(
        public array $toutes,
        public array $retenues,
        public int $nombreExclues,
        public int $nombreEvenementsDeTitres,
        public array $rattachements,
        public array $anciensTitres,
        public ParcoursQuantites $parcours,
        public array $receptions,
        public array $distributions,
    ) {
    }

    /**
     * @param list<Operation>     $operations    opérations d'une ligne, dans l'ordre du dépôt
     * @param list<EffetTitres>   $effets        effets et rattachements de la ligne ; ceux d'un même jour dans l'ordre d'application
     * @param list<ActionsRecues> $receptions    actions reçues par un titre de la ligne (RG-255)
     * @param list<ActionsRecues> $distributions actions reçues saisies sur un événement d'un titre de la ligne (RG-223)
     */
    public static function depuis(array $operations, array $effets = [], array $receptions = [], array $distributions = []): self
    {
        $retenues = array_values(array_filter($operations, static fn (Operation $o): bool => !$o->exclueDuCalcul));

        // L'effet d'un événement exclu est ignoré comme lui (RG-95) ; les événements sont comparés sans être chargés un à un.
        $identifiants = array_flip(array_map(spl_object_id(...), $retenues));
        $effets = array_values(array_filter($effets, static fn (EffetTitres $e): bool => null === $e->operation || isset($identifiants[spl_object_id($e->operation)])));

        // Actions reçues d'un événement exclu : ignorées comme lui (RG-95). L'événement peut être celui d'une autre ligne.
        $receptions = array_values(array_filter($receptions, static fn (ActionsRecues $r): bool => !$r->operation->exclueDuCalcul));

        $distributions = array_values(array_filter($distributions, static fn (ActionsRecues $r): bool => isset($identifiants[spl_object_id($r->operation)])));

        $pourvus = [];
        foreach ($distributions as $distribution) {
            $pourvus[spl_object_id($distribution->operation)] = true;
        }
        foreach ($effets as $effet) {
            if (null !== $effet->operation) {
                $pourvus[spl_object_id($effet->operation)] = true;
            }
        }

        $enAttente = array_filter($retenues, static fn (Operation $o): bool => FamilleOperation::EvenementDeTitres === $o->type->famille()
            && !$o->evenementTraite && !isset($pourvus[spl_object_id($o)]));

        $parcours = ParcoursQuantites::parcourir($retenues, $effets, $receptions);
        $rattachements = self::parAnciennete(array_values(array_filter($parcours->effets, static fn (EffetApplique $e): bool => null !== $e->effet->ligneCible)));
        $anciensTitres = array_map(static fn (EffetApplique $e): Ligne => $e->effet->ligne, $rattachements);

        // Titre reçu et titre d'origine dans la même ligne : l'événement figure déjà dans ses opérations (RG-260, RG-261, RG-267).
        $externes = array_values(array_filter($receptions, static fn (ActionsRecues $r): bool => !\in_array($r, $distributions, true)));

        return new self($operations, $retenues, \count($operations) - \count($retenues), \count($enAttente), $rattachements, $anciensTitres, $parcours, self::parOrigine($externes), $distributions);
    }

    /**
     * Ce que l'effet saisi d'un événement a fait, s'il en a un.
     */
    public function effetDe(Operation $operation): ?EffetApplique
    {
        return array_find($this->parcours->effets, static fn (EffetApplique $e): bool => $e->effet->operation === $operation);
    }

    /**
     * Actions reçues saisies sur un événement de la ligne.
     */
    public function distributionDe(Operation $operation): ?ActionsRecues
    {
        return array_find($this->distributions, static fn (ActionsRecues $r): bool => $r->operation === $operation);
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

    /**
     * @param list<ActionsRecues> $receptions
     *
     * @return list<ActionsRecues> par date, puis nom et code ISIN du titre d'origine
     */
    private static function parOrigine(array $receptions): array
    {
        $collator = new \Collator('fr_FR');
        usort($receptions, static fn (ActionsRecues $a, ActionsRecues $b): int => ($a->operation->date <=> $b->operation->date)
            ?: ($collator->compare($a->operation->ligne->instrument, $b->operation->ligne->instrument) ?: 0)
            ?: ($a->operation->ligne->isin <=> $b->operation->ligne->isin));

        return $receptions;
    }

    /**
     * @param list<EffetApplique> $rattachements
     *
     * @return list<EffetApplique> par date, puis nom et code ISIN de l'ancien titre
     */
    private static function parAnciennete(array $rattachements): array
    {
        $collator = new \Collator('fr_FR');
        usort($rattachements, static fn (EffetApplique $a, EffetApplique $b): int => ($a->effet->date <=> $b->effet->date)
            ?: ($collator->compare($a->effet->ligne->instrument, $b->effet->ligne->instrument) ?: 0)
            ?: ($a->effet->ligne->isin <=> $b->effet->ligne->isin));

        return $rattachements;
    }
}
