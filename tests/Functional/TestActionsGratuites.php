<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Import;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\TypeOperation;
use App\Tests\Support\Fabrique as F;

/**
 * Émission d'actions gratuites, données inventées : 80 Gamma achetées 1 600 € et cotées 18 € ; 90 actions reçues gratuitement.
 */
abstract class TestActionsGratuites extends TestActionsRecues
{
    protected const string EMISSION = 'Émission d\'actions gratuites du 12/06/2023';
    protected const string SAISIR_GRATUITES = 'Saisir les actions reçues : '.self::EMISSION;
    protected const string MODIFIER_GRATUITES = 'Modifier les actions reçues : '.self::EMISSION;
    protected const string ANNULER_GRATUITES = 'Annuler les actions reçues : '.self::EMISSION;

    protected function detenteur(string $quantite = '80'): Ligne
    {
        $ligne = F::ligne('Gamma', self::GAMMA, '18', '2026-12-01');

        return $this->enregistrer($ligne, [F::achat($ligne, '2022-01-03', $quantite, '-1600', $this->import)]);
    }

    protected function emission(Ligne $titre, string $date = self::JOUR, ?string $montant = null, ?Import $import = null): Operation
    {
        return $this->evenement($titre, $date, TypeOperation::ActionsGratuites, $montant, $import);
    }
}
