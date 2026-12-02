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
 * Import tout ou rien d'un export du courtier (D4) : lecture et validation, taux de change, puis écriture.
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
    ) {
    }

    /**
     * @throws ImportRefuse
     */
    public function importer(string $chemin, string $nomFichier): ResultatImport
    {
        $verrou = $this->verrous->createLock(self::VERROU);
        $verrou->acquire(true);

        try {
            $export = $this->lecteur->lire($chemin);
            $operations = array_map($this->avecMontantDeTransfert(...), $export->operations);

            return $this->entityManager->wrapInTransaction(
                fn (): ResultatImport => $this->enregistrer($export->type, $operations, $nomFichier),
            );
        } finally {
            $verrou->release();
        }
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
     * @param list<OperationLue> $operations
     */
    private function enregistrer(TypeImport $type, array $operations, string $nomFichier): ResultatImport
    {
        $import = new Import($type, $nomFichier, new \DateTimeImmutable());
        $this->entityManager->persist($import);

        $aImporter = TypeImport::Operations === $type
            ? $this->nouvellesOperations($operations)
            : $this->nouvellesOperationsSurTitres($operations);

        $lignes = $this->lignesDesOperations($operations);
        foreach ($aImporter as $operation) {
            $this->entityManager->persist(new Operation(
                ligne: $lignes[$operation->isin],
                import: $import,
                ligneFichier: $operation->ligneFichier,
                type: $operation->type,
                date: $operation->date,
                idCourtier: $operation->idCourtier,
                quantite: $operation->quantite,
                cours: $operation->cours,
                deviseCours: $operation->deviseCours,
                montantEur: $operation->montantEur,
                tauxChange: $operation->tauxChange,
            ));
        }

        $resultat = new ResultatImport(\count($aImporter), \count($operations) - \count($aImporter));
        $import->consigner($resultat->nbImportees, $resultat->nbIgnorees);
        $this->entityManager->flush();

        return $resultat;
    }

    /**
     * Opérations dont l'ID d'opération n'est pas déjà importé (RG-04).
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
        foreach ($this->operations->operationsSurTitres(array_values($this->lignes->parIsin($isins))) as $existante) {
            $cle = OperationLue::cle($existante->date, $existante->ligne->isin, $existante->type, $existante->montantEur());
            $dejaImportees[$cle] = ($dejaImportees[$cle] ?? 0) + 1;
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
     * nom et symbole remplacés après une suppression d'import (RG-36, RG-39).
     *
     * @param list<OperationLue> $operations
     *
     * @return array<string, Ligne>
     */
    private function lignesDesOperations(array $operations): array
    {
        $isins = array_values(array_unique(array_map(static fn (OperationLue $o): string => $o->isin, $operations)));
        $lignes = $this->lignes->parIsin($isins);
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
