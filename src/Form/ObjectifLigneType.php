<?php

declare(strict_types=1);

namespace App\Form;

use App\Objectif\SaisieObjectif;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Saisie des objectifs d'une ligne et sa coche « N/A » (RG-144, RG-145, RG-147), nommée par l'identifiant de la ligne.
 *
 * @extends AbstractType<array{bas: ?string, central: ?string, haut: ?string, na: bool}>
 */
final class ObjectifLigneType extends AbstractType
{
    public const string ORDRE_INVALIDE = 'Les objectifs doivent aller du plus bas au plus haut : bas, central, haut.';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        foreach (['bas', 'central', 'haut'] as $objectif) {
            $builder->add($objectif, TextType::class, [
                'required' => false,
                'constraints' => [new Assert\Callback(self::validerChamp(...))],
            ]);
        }
        $builder->add('na', CheckboxType::class, ['required' => false]);
    }

    /**
     * RG-144 : vide, ou un nombre lisible par `SaisieObjectif`.
     */
    public static function validerChamp(mixed $saisie, ExecutionContextInterface $contexte): void
    {
        if ((null !== $saisie && !\is_string($saisie)) || !SaisieObjectif::estValide($saisie)) {
            $contexte->addViolation(SaisieObjectif::MESSAGE);
        }
    }

    /**
     * RG-145 : bas ≤ central ≤ haut, les champs vides n'étant pas comparés. Pas de comparaison tant qu'un champ de la ligne est refusé :
     * seule l'erreur de format est alors affichée.
     *
     * @param array{bas: ?string, central: ?string, haut: ?string, na: bool}|null $objectifs
     */
    public static function validerOrdre(?array $objectifs, ExecutionContextInterface $contexte): void
    {
        $saisies = [$objectifs['bas'] ?? null, $objectifs['central'] ?? null, $objectifs['haut'] ?? null];
        if (array_any($saisies, static fn (?string $s): bool => !SaisieObjectif::estValide($s))) {
            return;
        }

        $presents = array_values(array_filter(array_map(SaisieObjectif::lire(...), $saisies), static fn (mixed $n): bool => null !== $n));
        for ($i = 1; $i < \count($presents); ++$i) {
            if ($presents[$i - 1]->compare($presents[$i]) > 0) {
                $contexte->addViolation(self::ORDRE_INVALIDE);

                return;
            }
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => false,
            'error_bubbling' => false,
            'constraints' => [new Assert\Callback(self::validerOrdre(...))],
        ]);
    }
}
