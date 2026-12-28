<?php

declare(strict_types=1);

namespace App\Objectif;

use App\Entity\Ligne;
use App\Entity\ObjectifCours;
use App\Portefeuille\EcritureOperations;
use App\Portefeuille\Portefeuille;
use App\Repository\LigneRepository;
use App\Repository\ObjectifCoursRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Enregistrement tout ou rien des objectifs et des coches « N/A » des lignes envoyées (RG-146, RG-147). Sous le verrou des écritures
 * d'opérations : deux envois (double clic, deux onglets) se suivent, le dernier l'emporte, et le nettoyage de RG-153 ferme la fenêtre
 * d'une ligne soldée pendant la saisie.
 */
final readonly class EnregistrementObjectifs
{
    public function __construct(
        private EcritureOperations $ecriture,
        private EntityManagerInterface $entityManager,
        private ObjectifCoursRepository $objectifs,
        private LigneRepository $lignes,
        private Portefeuille $portefeuille,
    ) {
    }

    /**
     * @param array<int, SaisieLigne> $saisies saisie validée de chaque ligne envoyée, par identifiant de ligne
     */
    public function enregistrer(array $saisies): void
    {
        $this->ecriture->executer(function () use ($saisies): void {
            $existants = $this->objectifs->parLigne();
            // Lecture en base, pas `find()` : une ligne supprimée entre-temps reste dans l'entity manager (RG-146).
            $presentes = $this->presentes(array_keys($saisies));
            $chaines = $this->portefeuille->chaines();
            foreach ($saisies as $idLigne => $saisie) {
                $ligne = $presentes[$idLigne] ?? null;
                // Ligne supprimée, ou titre rattaché entre-temps, qui n'est plus une ligne et dont les objectifs sont gardés tels quels (RG-241).
                if (null === $ligne || $chaines->racine($ligne) !== $ligne) {
                    continue;
                }
                $objectif = $existants[$idLigne] ?? new ObjectifCours($ligne);

                $objectif->definir($saisie->bas, $saisie->central, $saisie->haut, $saisie->nonApplicable);
                if ($objectif->estVide()) {
                    if (null !== $objectif->getId()) {
                        $this->entityManager->remove($objectif);
                    }
                } else {
                    $this->entityManager->persist($objectif);
                }
            }
        });
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, Ligne> lignes encore en base, par identifiant
     */
    private function presentes(array $ids): array
    {
        $presentes = [];
        foreach ($this->lignes->parIds($ids) as $ligne) {
            $id = $ligne->getId();
            if (null !== $id) {
                $presentes[$id] = $ligne;
            }
        }

        return $presentes;
    }
}
