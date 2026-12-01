<?php

declare(strict_types=1);

namespace App\Cours;

use App\Entity\Ligne;

/**
 * Source en ligne du cours des actions (RG-16, RG-17).
 */
interface FournisseurCours
{
    /**
     * Dernier cours connu de l'action de chaque ligne ; une ligne absente du résultat n'a pas de cours
     * (source injoignable ou action inconnue).
     *
     * @param list<Ligne> $lignes
     *
     * @return array<string, CoursObtenu> cours indexés par code ISIN
     */
    public function coursDes(array $lignes): array;
}
