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
     * RG-72 : phrase annoncée par les lecteurs d'écran après un tri par cette colonne, selon le sens obtenu (clé : valeur de SensTri).
     *
     * @return array<string, string>
     */
    public function annoncesTri(): array
    {
        $debut = 'Lignes triées par « '.$this->libelle().' », ';

        return $this->estChiffree()
            ? [
                SensTri::Decroissant->value => $debut.'de la plus grande valeur à la plus petite.',
                SensTri::Croissant->value => $debut.'de la plus petite valeur à la plus grande.',
            ]
            : [
                SensTri::Croissant->value => $debut."dans l'ordre alphabétique.",
                SensTri::Decroissant->value => $debut."dans l'ordre alphabétique inverse.",
            ];
    }

    /**
     * RG-69 : « Instrument » de A à Z, les colonnes chiffrées de la plus grande valeur à la plus petite.
     */
    public function premierSens(): SensTri
    {
        return $this->estChiffree() ? SensTri::Decroissant : SensTri::Croissant;
    }
}
