<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Bouton « Confirmer la suppression » d'un import (RG-31, RG-32).
 *
 * @extends AbstractType<null>
 */
final class SuppressionImportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('confirmer', SubmitType::class, ['label' => 'Confirmer la suppression']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
    }
}
