<?php

declare(strict_types=1);

namespace App\Import;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Contrôles d'un fichier reçu, premier défaut conservé (RG-02, RG-20, RG-58).
 */
final readonly class ControleFichier
{
    private const array TYPES_MIME_XLSX = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/octet-stream',
    ];

    public function __construct(private ValidatorInterface $validateur)
    {
    }

    /**
     * @return ?string message de refus, null si le fichier est acceptable
     */
    public function refus(UploadedFile $fichier): ?string
    {
        return match ($fichier->getError()) {
            \UPLOAD_ERR_OK => $this->refusDeContenu($fichier),
            \UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE => ImportRefuse::FICHIER_TROP_VOLUMINEUX,
            default => ImportRefuse::FICHIER_MAL_RECU,
        };
    }

    private function refusDeContenu(UploadedFile $fichier): ?string
    {
        // La taille est contrôlée avant tout le reste (RG-20).
        $violations = $this->validateur->validate($fichier, new Assert\File(
            maxSize: LecteurExportCourtier::TAILLE_MAX_OCTETS,
            binaryFormat: false,
            extensions: ['xlsx' => self::TYPES_MIME_XLSX],
            maxSizeMessage: ImportRefuse::FICHIER_TROP_VOLUMINEUX,
            extensionsMessage: ImportRefuse::FICHIER_NON_RECONNU,
            mimeTypesMessage: ImportRefuse::FICHIER_NON_RECONNU,
            disallowEmptyMessage: ImportRefuse::FICHIER_NON_RECONNU,
        ));

        return \count($violations) > 0 ? (string) $violations->get(0)->getMessage() : null;
    }
}
