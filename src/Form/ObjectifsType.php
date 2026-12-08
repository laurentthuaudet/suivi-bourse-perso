<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de la page « Objectifs de cours » (RG-146) : un sous-formulaire par ligne détenue, nommé par l'identifiant de la ligne (`l<id>`),
 * jamais par sa position : les lignes peuvent apparaître ou disparaître entre l'affichage et l'envoi. Pas de `CollectionType`.
 *
 * @extends AbstractType<array<string, array{bas: ?string, central: ?string, haut: ?string, na: bool}>>
 */
final class ObjectifsType extends AbstractType
{
    public const string NOM = 'objectifs';

    public static function nomDeLaLigne(int $idLigne): string
    {
        return 'l'.$idLigne;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $ids = $options['lignes'];
        if (!\is_array($ids)) {
            throw new \InvalidArgumentException('Les lignes du formulaire sont une liste d\'identifiants.');
        }
        foreach ($ids as $id) {
            if (!\is_int($id)) {
                throw new \InvalidArgumentException('Identifiant de ligne illisible.');
            }
            $builder->add(self::nomDeLaLigne($id), ObjectifLigneType::class);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'lignes' => [],
            // Les saisies d'une ligne soldée entre-temps sont ignorées, même refusables (RG-146).
            'allow_extra_fields' => true,
            'csrf_message' => PageExpiree::MESSAGE,
        ]);
        $resolver->setAllowedTypes('lignes', 'array');
    }
}
