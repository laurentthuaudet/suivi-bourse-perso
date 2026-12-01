<?php

declare(strict_types=1);

namespace App\Performance;

use App\Entity\Ligne;
use App\Entity\Operation;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;

/**
 * Charge les lignes et leurs opérations (deux requêtes, D9) et en déduit leur performance.
 */
final readonly class Portefeuille
{
    public function __construct(
        private LigneRepository $lignes,
        private OperationRepository $operations,
    ) {
    }

    /**
     * Lignes triées (RG-08, RG-26).
     *
     * @return list<PerformanceLigne>
     */
    public function lignes(): array
    {
        $operationsParLigne = [];
        foreach ($this->operations->toutesTriees() as $operation) {
            $operationsParLigne[spl_object_id($operation->ligne)][] = $operation;
        }

        $performances = array_map(
            static fn (Ligne $ligne): PerformanceLigne => CalculPerformance::ligne($ligne, $operationsParLigne[spl_object_id($ligne)] ?? []),
            $this->lignes->toutes(),
        );

        return CalculPerformance::trier($performances);
    }

    /**
     * @return list<Ligne>
     */
    public function lignesDetenues(): array
    {
        return array_values(array_map(
            static fn (PerformanceLigne $p): Ligne => $p->ligne,
            array_filter($this->lignes(), static fn (PerformanceLigne $p): bool => $p->estDetenue()),
        ));
    }

    /**
     * Résumé et historique chronologique d'une ligne, valeur actuelle en dernier (RG-14, RG-25, RG-28) :
     * une seule lecture des opérations.
     */
    public function historique(Ligne $ligne): HistoriqueLigne
    {
        $operations = $this->operations->deLaLigne($ligne);
        $elements = array_map(static fn (Operation $o): ElementHistorique => ElementHistorique::depuisOperation($o), $operations);

        $performance = CalculPerformance::ligne($ligne, $operations);
        if (null !== $performance->valeurActuelle && null !== $performance->dateValeurActuelle) {
            $elements[] = new ElementHistorique(
                $performance->dateValeurActuelle,
                'Valeur actuelle',
                $performance->quantite,
                $ligne->coursEur(),
                'EUR',
                $performance->valeurActuelle,
            );
        }

        return new HistoriqueLigne($performance, $elements);
    }
}
