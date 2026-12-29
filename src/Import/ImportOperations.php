<?php

declare(strict_types=1);

namespace App\Import;

use App\Change\FournisseurTauxChange;
use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Entity\OperationIgnoree;
use App\Enum\TypeImport;
use App\Enum\TypeOperation;
use App\Portefeuille\EcritureOperations;
use App\Repository\LigneRepository;
use App\Repository\OperationIgnoreeRepository;
use App\Repository\OperationRepository;
use BcMath\Number;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Import tout ou rien d'un envoi d'un ou plusieurs exports du courtier (D1) : lecture et validation de tous les fichiers,
 * taux de change, tri (RG-54), puis écriture de l'envoi entier dans une seule transaction (RG-52), par `EcritureOperations` (RG-153).
 */
final readonly class ImportOperations
{
    public function __construct(
        private LecteurExportCourtier $lecteur,
        private FournisseurTauxChange $tauxChange,
        private LigneRepository $lignes,
        private OperationRepository $operations,
        private OperationIgnoreeRepository $ignorees,
        private Dedoublonnage $dedoublonnage,
        private EntityManagerInterface $entityManager,
        private EcritureOperations $ecriture,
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
        return $this->ecriture->executerApres(
            fn (): array => $this->ordre->ordonner($this->lire($fichiers)),
            $this->enregistrer(...),
        );
    }

    /**
     * Phases 1 et 2 : lit chaque fichier sans refus, obtient les taux de tout l'envoi en une demande, puis calcule les montants des
     * transferts ; tous les refus sont réunis, dans l'ordre reçu (RG-53).
     *
     * @param non-empty-list<FichierEnvoye> $fichiers
     *
     * @return list<FichierLu>
     *
     * @throws EnvoiRefuse
     */
    private function lire(array $fichiers): array
    {
        $exports = [];
        $refus = [];
        foreach ($fichiers as $rang => $fichier) {
            if (null !== $fichier->refus) {
                $refus[$rang] = ['nom' => $fichier->nom, 'message' => $fichier->refus];
                continue;
            }

            try {
                $exports[$rang] = $this->lecteur->lire($fichier->chemin);
            } catch (ImportRefuse $exception) {
                $refus[$rang] = ['nom' => $fichier->nom, 'message' => $exception->getMessage()];
            }
        }

        $taux = $this->tauxDesTransferts($exports);
        $lus = [];
        foreach ($exports as $rang => $export) {
            $fichier = $fichiers[$rang];
            try {
                $operations = array_map(fn (OperationLue $operation): OperationLue => $this->avecMontantDeTransfert($operation, $taux), $export->operations);
                $lus[] = new FichierLu($fichier->chemin, $fichier->nom, $export->type, $operations);
            } catch (ImportRefuse $exception) {
                $refus[$rang] = ['nom' => $fichier->nom, 'message' => $exception->getMessage()];
            }
        }

        if ([] !== $refus) {
            ksort($refus);
            throw EnvoiRefuse::depuis(array_values($refus), \count($fichiers));
        }

        return $lus;
    }

    /**
     * Taux des transferts entrants en devise de tout l'envoi, en une seule demande, hors transaction (RG-07).
     *
     * @param array<int, ExportLu> $exports fichiers lus sans refus
     *
     * @return array<string, Number> taux par clé « devise|jour » ; clé absente si aucun taux ne peut être obtenu
     */
    private function tauxDesTransferts(array $exports): array
    {
        $demandes = [];
        foreach ($exports as $export) {
            foreach ($export->operations as $operation) {
                $devise = self::deviseAConvertir($operation);
                if (null !== $devise) {
                    $demandes[self::cleDuTaux($devise, $operation->date)] = [$devise, $operation->date];
                }
            }
        }

        return $this->tauxChange->tauxGroupes($demandes);
    }

    /**
     * Montant d'un transfert entrant (RG-07).
     *
     * @param array<string, Number> $taux taux obtenus pour l'envoi
     *
     * @throws ImportRefuse
     */
    private function avecMontantDeTransfert(OperationLue $operation, array $taux): OperationLue
    {
        if (TypeOperation::TransfertEntrant !== $operation->type
            || null === $operation->quantite || null === $operation->cours || null === $operation->deviseCours) {
            return $operation;
        }

        $tauxDuJour = null;
        $devise = self::deviseAConvertir($operation);
        if (null !== $devise) {
            $tauxDuJour = $taux[self::cleDuTaux($devise, $operation->date)]
                ?? throw ImportRefuse::tauxIndisponible($operation->ligneFichier, $devise, $operation->date);
        }

        return $operation->avecMontant(MontantTransfert::calculer($operation->quantite, $operation->cours, $tauxDuJour), $tauxDuJour);
    }

    /**
     * Devise à convertir en euros : celle d'un transfert entrant complet coté hors euro, sinon `null`.
     */
    private static function deviseAConvertir(OperationLue $operation): ?string
    {
        return TypeOperation::TransfertEntrant === $operation->type
            && null !== $operation->quantite && null !== $operation->cours && 'EUR' !== $operation->deviseCours
            ? $operation->deviseCours
            : null;
    }

    private static function cleDuTaux(string $devise, \DateTimeImmutable $jour): string
    {
        return $devise.'|'.$jour->format('Y-m-d');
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
            $partition = TypeImport::Operations === $fichier->type
                ? $this->dedoublonnage->operations($fichier->operations)
                : $this->dedoublonnage->operationsSurTitres($fichier->operations);

            foreach (array_chunk($partition->nouvelles, OperationRepository::TAILLE_LOT) as $lot) {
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

            // Le détail des ignorées est écrit dans la même transaction : un envoi refusé ou en erreur n'en laisse rien (RG-52, RG-134).
            foreach (array_chunk($partition->ignorees, OperationRepository::TAILLE_LOT) as $lot) {
                $this->ignorees->inserer(array_map(static fn (OperationLue $operation): OperationIgnoree => new OperationIgnoree(
                    import: $imports[$i],
                    ligneFichier: $operation->ligneFichier,
                    type: $operation->type,
                    date: $operation->date,
                    isin: $operation->isin,
                    instrument: $operation->instrument,
                    quantite: $operation->quantite,
                    montantEur: $operation->montantEur,
                ), $lot));
            }

            $importees = \count($partition->nouvelles);
            $ignorees = \count($partition->ignorees);
            if ($importees + $ignorees !== $fichier->nbOperations) {
                throw new \LogicException('Les opérations importées et ignorées ne couvrent pas toutes les opérations du fichier.');
            }
            $imports[$i]->consigner($importees, $ignorees);
            $nbImportees += $importees;
            $nbIgnorees += $ignorees;
            $fichier->liberer();
        }
        $this->entityManager->flush();

        return new ResultatImport($nbImportees, $nbIgnorees, \count($fichiers));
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
