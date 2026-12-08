<?php

declare(strict_types=1);

namespace App\Import\Panneau;

use App\Entity\Import;
use App\Entity\Operation;
use App\Portefeuille\Panneau\ElementHistorique;
use App\Repository\OperationIgnoreeRepository;
use App\Repository\OperationRepository;

/**
 * Lecture seule du panneau d'un import (RG-130) : deux requêtes, aucune par opération.
 */
final readonly class LecturePanneauImport
{
    public function __construct(
        private OperationRepository $operations,
        private OperationIgnoreeRepository $ignorees,
    ) {
    }

    public function lire(Import $import): PanneauImport
    {
        $operations = $this->operations->deLImport($import);

        return new PanneauImport(
            $import,
            array_map(ElementHistorique::depuisOperation(...), $operations),
            $this->ignoreesDe($import),
            \count(array_filter($operations, static fn (Operation $operation): bool => $operation->exclueDuCalcul)),
        );
    }

    /**
     * Aucune ignorée : section vide, quel que soit l'âge de l'import (RG-136) ; import ancien : pas de détail (RG-135) ; sinon le détail (RG-134).
     *
     * @return list<ElementIgnore>|null
     */
    private function ignoreesDe(Import $import): ?array
    {
        if (0 === $import->nbIgnorees) {
            return [];
        }

        if (!$import->detailIgnoreesConserve) {
            return null;
        }

        return array_map(ElementIgnore::depuisOperation(...), $this->ignorees->deLImport($import));
    }
}
