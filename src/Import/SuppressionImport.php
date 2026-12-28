<?php

declare(strict_types=1);

namespace App\Import;

use App\Portefeuille\EcritureOperations;
use App\Repository\ActionsRecuesRepository;
use App\Repository\ImportRepository;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Suppression tout ou rien d'un import, de ses opérations et de leurs ratios, des lignes devenues vides (RG-32, RG-33). Les clés étrangères
 * suppriment avec elles les effets et les actions reçues des événements et les rattachements d'un titre disparu (RG-240) ; la marque « traité » part avec l'opération.
 * Sérialisée avec les imports par le même verrou, par `EcritureOperations`, qui supprime ensuite les objectifs des lignes devenues non détenues (RG-153).
 * Le détail des opérations ignorées de l'import (RG-134) n'est pas supprimé ici : la clé étrangère `ON DELETE CASCADE` de `operation_ignoree`
 * le supprime avec l'import, dans la même transaction.
 */
final readonly class SuppressionImport
{
    public const string DEJA_SUPPRIME = 'Cet import a déjà été supprimé.';

    public function __construct(
        private ImportRepository $imports,
        private OperationRepository $operations,
        private LigneRepository $lignes,
        private ActionsRecuesRepository $actionsRecues,
        private EntityManagerInterface $entityManager,
        private EcritureOperations $ecriture,
    ) {
    }

    /**
     * @return ResultatSuppression|null null si l'import n'existe plus (RG-35)
     */
    public function supprimer(int $idImport): ?ResultatSuppression
    {
        return $this->ecriture->executer(fn (): ?ResultatSuppression => $this->retirer($idImport));
    }

    /**
     * Ordre fixe, sans charger d'opération ni de ligne avant l'étape finale : le DQL ignore les entités déjà chargées (D2).
     */
    private function retirer(int $idImport): ?ResultatSuppression
    {
        $import = $this->imports->find($idImport);
        if (null === $import) {
            return null;
        }

        // Relevés avant la suppression des opérations : la cascade retire les actions reçues de leurs scissions.
        $idsLignes = $this->operations->idsLignesDeLImport($import);
        $idsRecus = $this->actionsRecues->idsTitresRecusDeLImport($import);
        $nbOperations = $this->operations->supprimerDeLImport($import);
        $nbLignes = $this->lignes->supprimerVides(array_values(array_unique([...$idsLignes, ...$idsRecus])));

        foreach ($this->lignes->parIds($idsLignes) as $ligne) {
            $ligne->remplacerInstrumentAuProchainImport();
        }

        $this->entityManager->remove($import);
        $this->entityManager->flush();

        return new ResultatSuppression($nbOperations, $nbLignes);
    }
}
