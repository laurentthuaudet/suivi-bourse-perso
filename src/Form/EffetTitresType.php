<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Ligne;
use BcMath\Number;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Saisie de l'effet d'un événement (RG-224, RG-226) ou d'un rattachement sans événement (RG-227), qui a en plus une date.
 *
 * @extends AbstractType<array{nombre: ?string, titre: ?int, date?: ?\DateTimeImmutable}>
 */
final class EffetTitresType extends AbstractType
{
    public const string NOMBRE_INVALIDE = 'Le nombre d\'actions doit être un nombre strictement positif.';
    public const string TITRE_INVALIDE = 'Choisissez un titre de la liste.';
    public const string DATE_INVALIDE = 'Saisissez une date valide, au plus tard aujourd\'hui.';
    public const string AUCUNE_ACTION = 'Aucune action détenue avant le %s. Importez les achats manquants ou réintégrez les opérations exclues, puis recommencez.';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $evenement = true === $options['evenement'];
        $cibles = [];
        /** @var list<Ligne> $lignes */
        $lignes = $options['cibles'];
        foreach ($lignes as $ligne) {
            $cibles[$ligne->instrument.' · '.$ligne->isin] = $ligne->getId();
        }

        $titre = [
            'label' => $evenement ? 'Titre après l\'événement' : 'Nouveau titre',
            'choices' => $cibles,
            'choice_translation_domain' => false,
            'placeholder' => $evenement ? 'Même titre' : '',
            'required' => false,
            'invalid_message' => self::TITRE_INVALIDE,
        ];
        $nombre = [
            'label' => $evenement ? 'Nombre d\'actions après l\'événement' : 'Nombre d\'actions après le changement',
            'required' => false,
            'constraints' => [new Assert\Callback(self::validerLeNombre(...))],
        ];

        if ($evenement) {
            $builder->add('nombre', TextType::class, $nombre)->add('titre', ChoiceType::class, $titre);
        } else {
            $builder
                ->add('titre', ChoiceType::class, $titre + ['constraints' => [new Assert\NotNull(message: self::TITRE_INVALIDE)]])
                ->add('date', DateType::class, [
                    'label' => 'Date du changement',
                    'help' => 'Les divisions du nouveau titre postérieures à cette date s\'appliqueront aussi à ces actions.',
                    'widget' => 'single_text',
                    'input' => 'datetime_immutable',
                    'required' => false,
                    'invalid_message' => self::DATE_INVALIDE,
                    'constraints' => [
                        new Assert\NotNull(message: self::DATE_INVALIDE),
                        new Assert\LessThanOrEqual(value: $options['aujourdhui'], message: self::DATE_INVALIDE),
                    ],
                ])
                ->add('nombre', TextType::class, $nombre);
        }
        $builder->add('enregistrer', SubmitType::class, ['label' => 'Enregistrer']);
    }

    /**
     * Nombre d'un formulaire validé.
     */
    public static function nombreSaisi(mixed $saisie): Number
    {
        return RatioDivisionType::nombreAccepte($saisie) ?? throw new \LogicException('Nombre d\'actions non contrôlé.');
    }

    public static function validerLeNombre(mixed $nombre, ExecutionContextInterface $contexte): void
    {
        if (null === RatioDivisionType::nombreAccepte($nombre)) {
            $contexte->addViolation(self::NOMBRE_INVALIDE);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['csrf_message' => PageExpiree::MESSAGE, 'evenement' => true, 'cibles' => [], 'aujourdhui' => null]);
        $resolver->setAllowedTypes('evenement', 'bool');
        $resolver->setAllowedTypes('cibles', 'array');
        $resolver->setAllowedTypes('aujourdhui', ['null', \DateTimeImmutable::class]);
    }
}
