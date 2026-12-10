<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau\Frise;

use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Portefeuille\Commun\OperationsLigne;
use App\Portefeuille\Detention\PeriodeDetention;
use App\Portefeuille\Performance\Flux;
use App\Portefeuille\Performance\PerformanceLigne;

/**
 * Un tronçon de courbes de la frise (RG-191, RG-195) : une période de détention, avec les seuls flux retenus qui alimentent
 * l'argent net engagé et le placement CW8 de cette période. Calcul pur : rien n'est stocké.
 */
final readonly class TronconDeFrise
{
    /**
     * @param \DateTimeImmutable $fin  dernier jour de la période, ou fin de l'axe pour une période en cours (ou pour les périodes non calculables)
     * @param bool               $clos vrai pour une période close par une vente totale (RG-192)
     * @param list<Flux>         $flux flux retenus de la période, sans les flux des ventes du jour qui la clôt (RG-192)
     */
    private function __construct(
        public \DateTimeImmutable $debut,
        public \DateTimeImmutable $fin,
        public bool $clos,
        public array $flux,
    ) {
    }

    /**
     * Un tronçon par période de détention ; un seul, du premier flux retenu à la fin de l'axe, quand les périodes ne sont pas
     * calculables (RG-193) ; aucun quand la ligne n'a aucune période (RG-194).
     *
     * @return list<self>
     */
    public static function decouper(PerformanceLigne $performance, OperationsLigne $operations, \DateTimeImmutable $finAxe): array
    {
        $paires = self::paires($operations->retenues);

        if (!$performance->periodes->calculable) {
            if ([] === $paires) {
                return [];
            }
            $flux = array_map(static fn (array $paire): Flux => $paire[1], $paires);

            return [new self(min(array_map(static fn (Flux $f): \DateTimeImmutable => $f->date, $flux)), $finAxe, false, $flux)];
        }

        return self::pourPeriodes($performance->periodes->periodes, $paires, $finAxe);
    }

    /**
     * Opérations retenues qui sont des flux, avec leur flux.
     *
     * @param list<Operation> $retenues
     *
     * @return list<array{Operation, Flux}>
     */
    public static function paires(array $retenues): array
    {
        $paires = [];
        foreach ($retenues as $operation) {
            $montant = $operation->montantEur();
            if (!$operation->type->estUnFlux() || null === $montant) {
                continue;
            }
            $paires[] = [$operation, new Flux($operation->date, $montant)];
        }

        return $paires;
    }

    /**
     * Un tronçon par période donnée, avec les flux datés de la période (sans ceux des ventes du jour qui clôt une période close, RG-192, RG-203) ;
     * les flux hors de toute période n'y figurent pas. Les périodes sont celles d'une ligne (RG-191) ou du portefeuille (RG-197).
     *
     * @param list<PeriodeDetention>       $periodes
     * @param list<array{Operation, Flux}> $paires
     *
     * @return list<self>
     */
    public static function pourPeriodes(array $periodes, array $paires, \DateTimeImmutable $finAxe): array
    {
        $troncons = [];
        foreach ($periodes as $periode) {
            $debut = $periode->debut->format('Y-m-d');
            $clos = null !== $periode->fin;
            $fin = $periode->fin ?? $finAxe;
            $dernier = $fin->format('Y-m-d');
            $flux = [];
            foreach ($paires as [$operation, $unFlux]) {
                $jour = $unFlux->date->format('Y-m-d');
                if ($jour < $debut || $jour > $dernier || ($clos && $jour === $dernier && TypeOperation::Vente === $operation->type)) {
                    continue;
                }
                $flux[] = $unFlux;
            }
            $troncons[] = new self($periode->debut, $fin, $clos, $flux);
        }

        return $troncons;
    }
}
