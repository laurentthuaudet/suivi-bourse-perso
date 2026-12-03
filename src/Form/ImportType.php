<?php

declare(strict_types=1);

namespace App\Form;

use App\Import\ImportRefuse;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Bouton « Importer » et choix d'un ou plusieurs fichiers (RG-01, RG-46, RG-51) ; les contrôles des fichiers sont
 * faits un par un par le contrôleur (RG-02, RG-20, RG-22, RG-53, RG-58).
 *
 * @extends AbstractType<null>
 */
final class ImportType extends AbstractType
{
    public const string AUCUN_FICHIER = 'Choisissez un fichier à importer.';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fichiers', FileType::class, [
                'label' => 'Exports du courtier (.xlsx)',
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => '.xlsx'],
            ])
            ->add('importer', SubmitType::class, ['label' => 'Importer']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
        // Envoi au-delà de post_max_size : PHP vide la requête, le message de RG-56 est seul (RG-44, RG-56).
        $resolver->setDefault('upload_max_size_message', static fn (): string => ImportRefuse::ENVOI_TROP_VOLUMINEUX);
    }
}
