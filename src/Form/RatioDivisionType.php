<?php

declare(strict_types=1);

namespace App\Form;

use App\Decimal\Decimal;
use BcMath\Number;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Saisie du ratio d'une division d'actions (RG-24) : vide = ratio effacé.
 *
 * @extends AbstractType<array{ratio: ?string}>
 */
final class RatioDivisionType extends AbstractType
{
    public const string RATIO_INVALIDE = 'Le ratio doit être un nombre strictement positif.';

    /** Le ratio est enregistré à 6 décimales : un nombre qui s'arrondit à 0 n'est pas strictement positif. */
    private const int DECIMALES = 6;

    /** Partie entière maximale admise par la colonne NUMERIC(18,6). */
    private const int CHIFFRES_ENTIERS_MAX = 12;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ratio', TextType::class, [
                'label' => 'Nombre d\'actions obtenues pour 1 action',
                'required' => false,
                'constraints' => [new Assert\Callback(self::valider(...))],
            ])
            ->add('enregistrer', SubmitType::class, ['label' => 'Enregistrer']);
    }

    public static function valider(mixed $ratio, ExecutionContextInterface $contexte): void
    {
        if (null === $ratio || '' === $ratio) {
            return;
        }

        if (null === self::nombreAccepte($ratio)) {
            $contexte->addViolation(self::RATIO_INVALIDE);
        }
    }

    /**
     * Nombre strictement positif qu'une colonne NUMERIC(18,6) conserve : la règle du ratio, aussi celle d'un nombre d'actions (RG-234).
     */
    public static function nombreAccepte(mixed $saisie): ?Number
    {
        $nombre = \is_string($saisie) ? Decimal::depuisTexte($saisie) : null;
        if (null === $nombre || $nombre->round(self::DECIMALES)->compare(0) <= 0 || \strlen(ltrim(explode('.', $nombre->value)[0], '-0')) > self::CHIFFRES_ENTIERS_MAX) {
            return null;
        }

        return $nombre;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', PageExpiree::MESSAGE);
    }
}
