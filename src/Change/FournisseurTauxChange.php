<?php

declare(strict_types=1);

namespace App\Change;

use BcMath\Number;

/**
 * Source en ligne des taux de change de l'euro (RG-07, RG-18).
 */
interface FournisseurTauxChange
{
    /**
     * Taux de plusieurs devises et jours à la fois, obtenus en une seule demande à la source (RG-07, RG-18) : pour chacun, le taux publié
     * le jour donné ou, à défaut, le dernier publié avant (unités de devise pour 1 euro).
     *
     * @param array<string, array{string, \DateTimeImmutable}> $demandes devise et jour
     *
     * @return array<string, Number> taux par clé de demande ; clé absente si aucun taux ne peut être obtenu
     */
    public function tauxGroupes(array $demandes): array;
}
