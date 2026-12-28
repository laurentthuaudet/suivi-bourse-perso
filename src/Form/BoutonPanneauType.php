<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Boutons d'écriture sans saisie du panneau d'une ligne (RG-93, RG-94, RG-232, RG-233, RG-235) : le formulaire ne porte que son jeton
 * de sécurité, sous un nom constant, donc un seul jeton pour tous les boutons du panneau.
 *
 * @extends AbstractType<null>
 */
final class BoutonPanneauType extends AbstractType
{
    public const string NOM = 'panneau';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
    }
}
