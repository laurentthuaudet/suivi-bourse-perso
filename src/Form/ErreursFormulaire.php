<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * Erreurs d'un formulaire affiché dans une boîte de dialogue (RG-44).
 */
final class ErreursFormulaire
{
    /**
     * Page expirée : seul ce message est affiché, sans les autres erreurs de la saisie (RG-22, RG-44).
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire formulaire racine, après handleRequest()
     */
    public static function isolerLaPageExpiree(FormInterface $formulaire): void
    {
        if (!$formulaire instanceof Form) {
            return;
        }

        foreach ($formulaire->getErrors() as $erreur) {
            if ($erreur->getCause() instanceof CsrfToken) {
                $formulaire->clearErrors(true);
                $formulaire->addError($erreur);

                return;
            }
        }
    }

    /**
     * Envoi incomplet (champ témoin manquant, RG-146) : traité comme une page expirée, seul son message est affiché.
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire formulaire racine, après soumission
     */
    public static function remplacerParLaPageExpiree(FormInterface $formulaire): void
    {
        if (!$formulaire instanceof Form) {
            return;
        }

        $formulaire->clearErrors(true);
        $formulaire->addError(new FormError(PageExpiree::MESSAGE));
    }

    /**
     * Le formulaire racine porte l'erreur « page expirée ».
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire formulaire racine
     */
    public static function estPageExpiree(FormInterface $formulaire): bool
    {
        foreach ($formulaire->getErrors() as $erreur) {
            if (PageExpiree::MESSAGE === $erreur->getMessage()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Efface les erreurs d'un champ, comme les messages anglais que le champ de fichiers ajoute lui-même (RG-20, RG-58).
     *
     * @template T
     *
     * @param FormInterface<T> $champ
     */
    public static function effacerLesErreursDuChamp(FormInterface $champ): void
    {
        if ($champ instanceof Form) {
            $champ->clearErrors();
        }
    }

    /**
     * Messages du formulaire lui-même, sans ceux de ses champs, qui s'affichent chacun sous le sien (RG-234).
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire
     *
     * @return list<string>
     */
    public static function messagesDeLaBoite(FormInterface $formulaire): array
    {
        $messages = [];
        foreach ($formulaire->getErrors() as $erreur) {
            $messages[] = $erreur->getMessage();
        }

        return $messages;
    }

    /**
     * Messages à afficher, dans l'ordre des champs.
     *
     * @template T
     *
     * @param FormInterface<T> $formulaire
     *
     * @return list<string>
     */
    public static function messages(FormInterface $formulaire): array
    {
        $messages = [];
        foreach ($formulaire->getErrors(true) as $erreur) {
            $messages[] = $erreur->getMessage();
        }

        return $messages;
    }
}
