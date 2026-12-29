<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Ligne;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Saisie des actions reçues lors d'une scission (RG-252 à RG-257) : « Nom du titre » et « Code ISIN » sont toujours affichés et ne comptent
 * que pour un titre absent de la liste (RG-254). Pour une émission d'actions gratuites, le nombre est seul demandé (RG-266, RG-268) :
 * l'option `titre_au_choix` est fausse.
 *
 * @extends AbstractType<array{titre: ?int, nom: ?string, isin: ?string, nombre: ?string}>
 */
final class ActionsRecuesType extends AbstractType
{
    /** Valeur du choix « Un titre absent de la liste » : aucun titre n'a cet identifiant. */
    public const int TITRE_ABSENT = 0;

    public const string NOM_INVALIDE = 'Saisissez le nom du titre, en 255 caractères au maximum.';
    public const string ISIN_INCORRECT = 'Code ISIN incorrect : vérifiez ses 12 caractères.';
    public const string ISIN_CONNU = 'Ce code ISIN est déjà connu : choisissez son titre dans la liste.';

    private const int LONGUEUR_NOM_MAX = 255;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $aide = 'Ne comptez pas les rompus versés en argent.';
        if ($options['titre_au_choix']) {
            /** @var list<Ligne> $titres */
            $titres = $options['titres'];
            /** @var list<Ligne> $anciens */
            $anciens = $options['anciens'];
            self::ajouterLeTitre($builder, $titres, $anciens);
        } else {
            $aide = 'Indiquez seulement les actions nouvelles, pas le total détenu. '.$aide;
        }

        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre d\'actions reçues',
                'help' => $aide,
                'required' => false,
                'constraints' => [new Assert\Callback(EffetTitresType::validerLeNombre(...))],
            ])
            ->add('enregistrer', SubmitType::class, ['label' => 'Enregistrer']);
    }

    /**
     * « Titre reçu », puis « Nom du titre » et « Code ISIN » d'un titre absent de la liste (RG-253, RG-254).
     *
     * @param FormBuilderInterface<array{titre: ?int, nom: ?string, isin: ?string, nombre: ?string}|null> $builder
     * @param list<Ligne>                                                                                 $titres
     * @param list<Ligne>                                                                                 $anciens
     */
    private static function ajouterLeTitre(FormBuilderInterface $builder, array $titres, array $anciens): void
    {
        $choix = [];
        foreach ($titres as $titre) {
            $choix[$titre->instrument.' · '.$titre->isin.(\in_array($titre, $anciens, true) ? ' (ancien titre)' : '')] = $titre->getId();
        }
        $choix['Un titre absent de la liste'] = self::TITRE_ABSENT;
        /** @var list<string> $isinsConnus */
        $isinsConnus = array_map(static fn (Ligne $titre): string => $titre->isin, $titres);
        $aide = 'Seulement pour un titre absent de la liste.';

        $builder
            ->add('titre', ChoiceType::class, [
                'label' => 'Titre reçu',
                'help' => 'Si la scission est inscrite sur le titre reçu lui-même, choisissez ce titre.',
                'choices' => $choix,
                'choice_translation_domain' => false,
                'placeholder' => '',
                'required' => false,
                'invalid_message' => EffetTitresType::TITRE_INVALIDE,
                'constraints' => [new Assert\NotNull(message: EffetTitresType::TITRE_INVALIDE)],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom du titre',
                'help' => $aide,
                'required' => false,
                'invalid_message' => self::NOM_INVALIDE,
                'constraints' => [new Assert\Callback(self::validerLeNom(...))],
            ])
            ->add('isin', TextType::class, [
                'label' => 'Code ISIN',
                'help' => $aide,
                'required' => false,
                'invalid_message' => self::ISIN_INCORRECT,
                'constraints' => [new Assert\Callback(static fn (mixed $isin, ExecutionContextInterface $contexte) => self::validerLIsin($isin, $contexte, $isinsConnus))],
            ]);

        // RG-257 : en majuscules et sans espaces avant tout contrôle.
        $builder->get('isin')->addViewTransformer(new CallbackTransformer(
            static fn (mixed $isin): mixed => $isin,
            static fn (mixed $isin): mixed => \is_string($isin) ? mb_strtoupper((string) preg_replace('/\s+/u', '', $isin)) : $isin,
        ));
    }

    public static function validerLeNom(mixed $nom, ExecutionContextInterface $contexte): void
    {
        if (self::titreAbsentChoisi($contexte) && (!\is_string($nom) || '' === $nom || mb_strlen($nom) > self::LONGUEUR_NOM_MAX)) {
            $contexte->addViolation(self::NOM_INVALIDE);
        }
    }

    /**
     * @param list<string> $isinsConnus codes ISIN des lignes et des anciens titres ; revérifiés à l'écriture, sous le verrou
     */
    private static function validerLIsin(mixed $isin, ExecutionContextInterface $contexte, array $isinsConnus): void
    {
        if (!self::titreAbsentChoisi($contexte)) {
            return;
        }

        if (!\is_string($isin) || '' === $isin || \count($contexte->getValidator()->validate($isin, new Assert\Isin())) > 0) {
            $contexte->addViolation(self::ISIN_INCORRECT);
        } elseif (\in_array($isin, $isinsConnus, true)) {
            $contexte->addViolation(self::ISIN_CONNU);
        }
    }

    private static function titreAbsentChoisi(ExecutionContextInterface $contexte): bool
    {
        $racine = $contexte->getRoot();

        return $racine instanceof FormInterface && self::TITRE_ABSENT === $racine->get('titre')->getData();
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['csrf_message' => PageExpiree::MESSAGE, 'titre_au_choix' => true, 'titres' => [], 'anciens' => []]);
        $resolver->setAllowedTypes('titre_au_choix', 'bool');
        $resolver->setAllowedTypes('titres', 'array');
        $resolver->setAllowedTypes('anciens', 'array');
    }
}
