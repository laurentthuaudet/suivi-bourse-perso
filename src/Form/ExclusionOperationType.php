<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Boutons « Exclure » et « Réintégrer » d'une opération (RG-93, RG-94) : le formulaire ne porte que son jeton de sécurité,
 * sous un nom constant, donc un seul jeton pour tous les boutons du panneau.
 *
 * @extends AbstractType<null>
 */
final class ExclusionOperationType extends AbstractType
{
    public const string NOM = 'exclusion';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
    }
}
