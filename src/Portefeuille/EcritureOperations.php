<?php

declare(strict_types=1);

namespace App\Portefeuille;

use App\Objectif\NettoyageObjectifs;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Lock\LockFactory;

/**
 * Point d'entrée unique de toute écriture d'opérations (RG-153) : import, suppression d'import, exclusion, réintégration, ratio de division.
 * Sous un même verrou, l'écriture puis la suppression des objectifs des lignes qui ne sont plus détenues se font dans une seule transaction :
 * le statut est apprécié une fois l'action terminée, et l'échec de l'une annule l'autre. Une exclusion ou un ratio lancé pendant un import
 * attend sa fin : sans cela, deux écritures concurrentes qui ne soldent une ligne qu'ensemble laisseraient ses objectifs.
 */
final readonly class EcritureOperations
{
    /** Verrou partagé par toutes les écritures d'opérations (RG-32, RG-52). */
    public const string VERROU = 'import-operations';

    public function __construct(
        private LockFactory $verrous,
        private EntityManagerInterface $entityManager,
        private NettoyageObjectifs $nettoyage,
    ) {
    }

    /**
     * @template TResultat
     *
     * @param \Closure(): TResultat $ecriture exécutée dans la transaction
     *
     * @return TResultat
     */
    public function executer(\Closure $ecriture): mixed
    {
        return $this->executerApres(static fn (): null => null, static fn (): mixed => $ecriture());
    }

    /**
     * @template TPreparation
     * @template TResultat
     *
     * @param \Closure(): TPreparation          $preparation exécutée sous le verrou, hors transaction (lecture des fichiers, taux de change)
     * @param \Closure(TPreparation): TResultat $ecriture    exécutée dans la transaction, avec le résultat de la préparation
     *
     * @return TResultat
     */
    public function executerApres(\Closure $preparation, \Closure $ecriture): mixed
    {
        $verrou = $this->verrous->createLock(self::VERROU);
        $verrou->acquire(true);

        try {
            $preparee = $preparation();

            return $this->entityManager->wrapInTransaction(function () use ($ecriture, $preparee): mixed {
                $resultat = $ecriture($preparee);
                $this->nettoyage->apresEcriture();

                return $resultat;
            });
        } finally {
            $verrou->release();
        }
    }
}
