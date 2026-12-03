<?php

declare(strict_types=1);

namespace App\Performance;

/**
 * Les sept colonnes triables de la liste des lignes (RG-69) ; la valeur est celle de l'adresse de la page.
 */
enum ColonneTri: string
{
    case Instrument = 'instrument';
    case Quantite = 'quantite';
    case TotalInvesti = 'investi';
    case TotalPercu = 'percu';
    case ValeurActuelle = 'valeur';
    case Gain = 'gain';
    case Performance = 'performance';

    public function libelle(): string
    {
        return match ($this) {
            self::Instrument => 'Instrument',
            self::Quantite => 'Quantité détenue',
            self::TotalInvesti => 'Total investi',
            self::TotalPercu => 'Total perçu',
            self::ValeurActuelle => 'Valeur actuelle',
            self::Gain => 'Gain',
            self::Performance => 'Performance annualisée',
        };
    }

    public function estChiffree(): bool
    {
        return self::Instrument !== $this;
    }

    /**
     * RG-69 : « Instrument » de A à Z, les colonnes chiffrées de la plus grande valeur à la plus petite.
     */
    public function premierSens(): SensTri
    {
        return $this->estChiffree() ? SensTri::Decroissant : SensTri::Croissant;
    }
}
