<?php

declare(strict_types=1);

namespace App\Portefeuille\Periode;

/**
 * Raccourcis de période (RG-276), dans l'ordre affiché ; la valeur est celle de l'adresse. « Depuis le début » n'en est pas un : il n'a aucun
 * paramètre d'adresse (RG-277).
 */
enum Raccourci: string
{
    case CetteAnnee = 'annee';
    case UnAn = '1an';
    case TroisAns = '3ans';

    public function libelle(): string
    {
        return match ($this) {
            self::CetteAnnee => 'Cette année',
            self::UnAn => '1 an',
            self::TroisAns => '3 ans',
        };
    }

    /**
     * Premier jour de la période qui finit le jour donné.
     */
    public function debut(\DateTimeImmutable $aujourdhui): \DateTimeImmutable
    {
        return match ($this) {
            self::CetteAnnee => $aujourdhui->setDate((int) $aujourdhui->format('Y'), 1, 1),
            self::UnAn => self::anneesAvant($aujourdhui, 1),
            self::TroisAns => self::anneesAvant($aujourdhui, 3),
        };
    }

    /**
     * Même date quelques années plus tôt ; le 29 février est ramené au dernier jour du mois, sans déborder sur mars.
     */
    private static function anneesAvant(\DateTimeImmutable $jour, int $annees): \DateTimeImmutable
    {
        $mois = (int) $jour->format('n');
        $premierDuMois = $jour->setDate((int) $jour->format('Y') - $annees, $mois, 1);

        return $premierDuMois->setDate((int) $premierDuMois->format('Y'), $mois, min((int) $jour->format('j'), (int) $premierDuMois->format('t')));
    }
}
