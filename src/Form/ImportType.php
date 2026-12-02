<?php

declare(strict_types=1);

namespace App\Form;

use App\Import\ImportRefuse;
use App\Import\LecteurExportCourtier;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Bouton « Importer » (RG-01) et contrôles du fichier envoyé (RG-02, RG-20, RG-22).
 *
 * @extends AbstractType<null>
 */
final class ImportType extends AbstractType
{
    public const string AUCUN_FICHIER = 'Choisissez un fichier à importer.';

    private const array TYPES_MIME_XLSX = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/octet-stream',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fichier', FileType::class, [
                'label' => 'Export du courtier (.xlsx)',
                'required' => false,
                'attr' => ['accept' => '.xlsx'],
                'constraints' => [
                    new Assert\NotNull(message: self::AUCUN_FICHIER),
                    // La taille est contrôlée avant tout le reste (RG-20).
                    new Assert\File(
                        maxSize: LecteurExportCourtier::TAILLE_MAX_OCTETS,
                        binaryFormat: false,
                        extensions: ['xlsx' => self::TYPES_MIME_XLSX],
                        maxSizeMessage: ImportRefuse::FICHIER_TROP_VOLUMINEUX,
                        uploadIniSizeErrorMessage: ImportRefuse::FICHIER_TROP_VOLUMINEUX,
                        uploadFormSizeErrorMessage: ImportRefuse::FICHIER_TROP_VOLUMINEUX,
                        extensionsMessage: ImportRefuse::FICHIER_NON_RECONNU,
                        disallowEmptyMessage: ImportRefuse::FICHIER_NON_RECONNU,
                    ),
                ],
            ])
            ->add('importer', SubmitType::class, ['label' => 'Importer']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
        // Envoi au-delà de post_max_size : PHP vide la requête, le message de RG-20 est seul (RG-20, RG-44).
        $resolver->setDefault('upload_max_size_message', static fn (): string => ImportRefuse::FICHIER_TROP_VOLUMINEUX);
    }
}
