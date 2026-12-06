<?php

declare(strict_types=1);

namespace App\Form;

/**
 * Formulaire envoyé avec un jeton de sécurité invalide (session expirée) : message commun aux formulaires
 * d'import, d'actualisation des cours, de saisie du ratio et d'exclusion d'une opération (RG-01, RG-16, RG-24, RG-93).
 */
final class PageExpiree
{
    public const string MESSAGE = 'La page a expiré : rechargez-la puis recommencez.';
}
