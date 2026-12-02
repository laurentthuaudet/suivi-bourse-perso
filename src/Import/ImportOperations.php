<?php

declare(strict_types=1);

namespace App\Import;

use App\Change\FournisseurTauxChange;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Repository\LigneRepository;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Lock\LockFactory;

/**
 * Import tout ou rien d'un envoi d'un ou plusieurs exports du courtier (D1) : lecture et validation de tous les fichiers,
 * taux de change, tri (RG-54), puis écriture de l'envoi entier dans une seule transaction (RG-52).
 */
final readonly class ImportOperations
{
    /** Verrou partagé avec la suppression d'un import (RG-32). */
    public const string VERROU = 'import-operations';

    public function __construct(
        private LecteurExportCourtier $lecteur,
        private FournisseurTauxChange $tauxChange,
        private LigneRepository $lignes,
        private OperationRepository $operations,
        private EntityManagerInterface $entityManager,
        private LockFactory $verrous,
        private OrdreDeTraitement $ordre,
    ) {
    }

    /**
     * @param non-empty-list<FichierEnvoye> $fichiers fichiers de l'envoi, dans l'ordre reçu
     *
     * @throws EnvoiRefuse
     */
    public function importer(array $fichiers): ResultatImport
    {
        $verrou = $this->verrous->createLock(self::VERROU);
        $verrou->acquire(true);

        try {
            $ordonnes = $this->ordre->ordonner($this->lire($fichiers));

            return $this->entityManager->wrapInTransaction(
                fn (): ResultatImport => $this->enregistrer($ordonnes),
            );
        } finally {
            $verrou->release();
        }
    }

    /**
     * Phases 1 et 2 : lit chaque fichier sans refus ; tous les refus sont réunis, dans l'ordre reçu (RG-53).
     *
     * @param non-empty-list<FichierEnvoye> $fichiers
     *
     * @return list<FichierLu>
     *
     * @throws EnvoiRefuse
     */
    private function lire(array $fichiers): array
    {
        $lus = [];
        $refus = [];
        foreach ($fichiers as $fichier) {
            if (null !== $fichier->refus) {
                $refus[] = ['nom' => $fichier->nom, 'message' => $fichier->refus];
                continue;
            }

            try {
                $export = $this->lecteur->lire($fichier->chemin);
                $operations = array_map($this->avecMontantDeTransfert(...), $export->operations);
                $lus[] = new FichierLu($fichier->chemin, $fichier->nom, $export->type, $operations);
            } catch (ImportRefuse $exception) {
                $refus[] = ['nom' => $fichier->nom, 'message' => $exception->getMessage()];
            }
        }

        if ([] !== $refus) {
            throw EnvoiRefuse::depuis($refus, \count($fichiers));
        }

        return $lus;
    }

    /**
     * Montant d'un transfert entrant (RG-07) ; les taux sont récupérés hors transaction.
     */
    private function avecMontantDeTransfert(OperationLue $operation): OperationLue
    {
        if (TypeOperation::TransfertEntrant !== $operation->type
            || null === $operation->quantite || null === $operation->cours || null === $operation->deviseCours) {
            return $operation;
        }

        $taux = null;
        if ('EUR' !== $operation->deviseCours) {
            $taux = $this->tauxChange->taux($operation->deviseCours, $operation->date)
                ?? throw ImportRefuse::tauxIndisponible($operation->ligneFichier, $operation->deviseCours, $operation->date);
        }

        return $operation->avecMontant(MontantTransfert::calculer($operation->quantite, $operation->cours, $taux), $taux);
    }

    /**
     * Phase 3 : lignes et imports de tout l'envoi, puis opérations fichier par fichier (D3).
     *
     * @param list<FichierLu> $fichiers dans l'ordre de traitement
     */
    private function enregistrer(array $fichiers): ResultatImport
    {
        // Un seul instant pour tout l'envoi : les identifiants croissants départagent RG-30, RG-34 et RG-14 (D2).
        $importeLe = new \DateTimeImmutable();

        $isins = [];
        foreach ($fichiers as $fichier) {
            foreach ($fichier->operations as $operation) {
                $isins[$operation->isin] = true;
            }
        }
        $lignes = $this->lignes->parIsin(array_map(strval(...), array_keys($isins)));

        $imports = [];
        foreach ($fichiers as $fichier) {
            $import = new Import($fichier->type, $fichier->nom, $importeLe);
            $this->entityManager->persist($import);
            $imports[] = $import;
            $lignes = $this->lignesDesOperations($fichier->operations, $lignes);
        }
        $this->entityManager->flush();

        $nbImportees = 0;
        $nbIgnorees = 0;
        foreach ($fichiers as $i => $fichier) {
            $aImporter = TypeImport::Operations === $fichier->type
                ? $this->nouvellesOperations($fichier->operations)
                : $this->nouvellesOperationsSurTitres($fichier->operations);

            foreach (array_chunk($aImporter, OperationRepository::TAILLE_LOT) as $lot) {
                $this->operations->inserer(array_map(static fn (OperationLue $operation): Operation => new Operation(
                    ligne: $lignes[$operation->isin],
                    import: $imports[$i],
                    ligneFichier: $operation->ligneFichier,
                    type: $operation->type,
                    date: $operation->date,
                    idCourtier: $operation->idCourtier,
                    quantite: $operation->quantite,
                    cours: $operation->cours,
                    deviseCours: $operation->deviseCours,
                    montantEur: $operation->montantEur,
                    tauxChange: $operation->tauxChange,
                ), $lot));
            }

            $importees = \count($aImporter);
            $ignorees = $fichier->nbOperations - $importees;
            $imports[$i]->consigner($importees, $ignorees);
            $nbImportees += $importees;
            $nbIgnorees += $ignorees;
            $fichier->liberer();
        }
        $this->entityManager->flush();

        return new ResultatImport($nbImportees, $nbIgnorees, \count($fichiers));
    }

    /**
     * Opérations dont l'ID d'opération n'est pas déjà importé, fichiers précédents de l'envoi compris (RG-04).
     *
     * @param list<OperationLue> $operations
     *
     * @return list<OperationLue>
     */
    private function nouvellesOperations(array $operations): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (OperationLue $o): ?string => $o->idCourtier, $operations), static fn (?string $id): bool => null !== $id)));
        $connus = array_fill_keys($this->operations->idsCourtierExistants($ids), true);

        $nouvelles = [];
        foreach ($operations as $operation) {
            if (null !== $operation->idCourtier) {
                if (isset($connus[$operation->idCourtier])) {
                    continue;
                }
                $connus[$operation->idCourtier] = true;
            }
            $nouvelles[] = $operation;
        }

        return $nouvelles;
    }

    /**
     * Opérations sur titres en surnombre par rapport aux opérations identiques déjà importées (RG-04).
     *
     * @param list<OperationLue> $operations
     *
     * @return list<OperationLue>
     */
    private function nouvellesOperationsSurTitres(array $operations): array
    {
        $isins = array_values(array_unique(array_map(static fn (OperationLue $o): string => $o->isin, $operations)));
        $dejaImportees = [];
        foreach ($this->operations->operationsSurTitres($isins) as $existante) {
            $cle = OperationLue::cle($existante['date'], $existante['isin'], TypeOperation::from($existante['type']), $existante['montant']);
            $dejaImportees[$cle] = ($dejaImportees[$cle] ?? 0) + $existante['nombre'];
        }

        $nouvelles = [];
        foreach ($operations as $operation) {
            $cle = $operation->cleOperationSurTitres();
            if (($dejaImportees[$cle] ?? 0) > 0) {
                --$dejaImportees[$cle];
                continue;
            }
            $nouvelles[] = $operation;
        }

        return $nouvelles;
    }

    /**
     * Ligne de chaque code ISIN, créée à sa première opération (RG-05) ;
     * nom et symbole remplacés après une suppression d'import (RG-36, RG-39, RG-40).
     *
     * @param list<OperationLue>   $operations
     * @param array<string, Ligne> $lignes     lignes déjà connues, indexées par code ISIN
     *
     * @return array<string, Ligne> les mêmes lignes, complétées de celles créées
     */
    private function lignesDesOperations(array $operations, array $lignes): array
    {
        $aRemplacer = array_fill_keys(array_keys(array_filter($lignes, static fn (Ligne $ligne): bool => $ligne->instrumentARemplacer())), true);

        $operationsARemplacer = [];
        foreach ($operations as $operation) {
            if (isset($aRemplacer[$operation->isin])) {
                $operationsARemplacer[] = $operation;
                continue;
            }

            $ligne = $lignes[$operation->isin] ?? null;
            if (null === $ligne) {
                $ligne = new Ligne($operation->isin, $operation->instrument, $operation->symbole, $operation->date);
                $this->entityManager->persist($ligne);
                $lignes[$operation->isin] = $ligne;
            } else {
                $ligne->renseignerInstrument($operation->instrument, $operation->symbole, $operation->date);
            }
        }

        // Nom et symbole à remplacer (RG-36, RG-39) : ordre chronologique, stable (à date égale, ordre du fichier).
        usort($operationsARemplacer, static fn (OperationLue $a, OperationLue $b): int => $a->date <=> $b->date);
        foreach ($operationsARemplacer as $operation) {
            $lignes[$operation->isin]->renseignerInstrument($operation->instrument, $operation->symbole, $operation->date);
        }

        return $lignes;
    }
}
