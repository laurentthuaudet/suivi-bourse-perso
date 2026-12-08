<?php

declare(strict_types=1);

namespace App\Import\Panneau;

use App\Entity\Import;
use App\Import\ResultatImport;
use App\Portefeuille\Panneau\ElementHistorique;

/**
 * Tout ce que montre le panneau d'un import : en-tête (RG-131), opérations importées (RG-132, RG-133) et ignorées (RG-134 à RG-136).
 */
final readonly class PanneauImport
{
    /**
     * @param list<ElementHistorique>  $importees opérations créées par l'import
     * @param list<ElementIgnore>|null $ignorees  opérations ignorées ; `null` si le détail n'a pas été conservé (RG-135)
     */
    public function __construct(
        public Import $import,
        public array $importees,
        public ?array $ignorees,
        public int $nbExclues,
    ) {
    }

    /**
     * Résumé de l'en-tête, mot pour mot celui du message de fin d'import (RG-131).
     */
    public function resume(): string
    {
        return new ResultatImport($this->import->nbImportees, $this->import->nbIgnorees)->message();
    }
}
