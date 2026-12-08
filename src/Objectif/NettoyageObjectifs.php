<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Portefeuille\Portefeuille;
use App\Repository\ObjectifCoursRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Supprime les objectifs et la coche « N/A » des lignes qui ne sont plus détenues (RG-153), sans message : appelé à la fin de chaque écriture
 * d'opérations, dans sa transaction (voir `EcritureOperations`). Travaille en scalaires et en DQL, sans charger d'entité `ObjectifCours`.
 */
final readonly class NettoyageObjectifs
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ObjectifCoursRepository $objectifs,
        private Portefeuille $portefeuille,
    ) {
    }

    /**
     * Le `flush()` écrit d'abord les changements en mémoire (un ratio modifié) : la relecture des opérations ne doit pas les écraser.
     *
     * @return int nombre de rangées supprimées
     */
    public function apresEcriture(): int
    {
        $this->entityManager->flush();

        $ids = $this->objectifs->idsLignes();
        if ([] === $ids) {
            return 0;
        }

        $nonDetenues = array_keys(array_filter($this->portefeuille->detenues($ids), static fn (bool $detenue): bool => !$detenue));

        return $this->objectifs->supprimerDesLignes($nonDetenues);
    }
}
