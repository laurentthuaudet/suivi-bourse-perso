<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Un fichier d'un envoi (RG-51) ; `refus` porte le message d'un défaut déjà constaté à la réception (RG-20, RG-02, RG-58).
 */
final readonly class FichierEnvoye
{
    public function __construct(
        public string $chemin,
        public string $nom,
        public ?string $refus = null,
    ) {
    }
}
