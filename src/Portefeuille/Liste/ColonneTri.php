<?php

declare(strict_types=1);

namespace App\Portefeuille\Liste;

use App\Portefeuille\Periode\Periode;

/**
 * Les neuf colonnes triables de la liste des lignes (RG-69), dans l'ordre du tableau ; la valeur est celle de l'adresse de la page.
 */
enum ColonneTri: string
{
    case Instrument = 'instrument';
    case Statut = 'statut';
    case TotalInvesti = 'investi';
    case ValeurActuelle = 'valeur';
    case Gain = 'gain';
    case RendementTotal = 'rendement';
    case Duree = 'duree';
    case Performance = 'performance';
    case EcartCw8 = 'ecart';

    /**
     * @param Periode|null $periode période choisie, qui renomme les colonnes dont le sens change (RG-293)
     */
    public function libelle(?Periode $periode = null): string
    {
        return match ($this) {
            self::Instrument => 'Instrument',
            self::Statut => 'Statut',
            self::TotalInvesti => 'Total investi',
            self::ValeurActuelle => null === $periode || $periode->finitAujourdhui ? 'Valeur actuelle' : 'Valeur au '.$periode->fin->format('d/m/Y'),
            self::Gain => 'Gain',
            self::RendementTotal => null === $periode ? 'Rendement total' : 'Rendement de la période',
            self::Duree => 'Durée de détention',
            self::Performance => 'Performance annualisée',
            self::EcartCw8 => 'Écart avec le CW8',
        };
    }

    /**
     * Colonne alignée à droite ; « Instrument » et « Statut » restent à gauche (RG-08).
     */
    public function estChiffree(): bool
    {
        return self::Instrument !== $this && self::Statut !== $this;
    }

    /**
     * RG-72 : phrase annoncée par les lecteurs d'écran après un tri par cette colonne, selon le sens obtenu (clé : valeur de SensTri).
     *
     * @return array<string, string>
     */
    public function annoncesTri(?Periode $periode = null): array
    {
        $debut = 'Lignes triées par « '.$this->libelle($periode).' », ';
        $nom = self::Statut === $this ? 'quantité' : 'valeur';

        return self::Instrument === $this
            ? [
                SensTri::Croissant->value => $debut."dans l'ordre alphabétique.",
                SensTri::Decroissant->value => $debut."dans l'ordre alphabétique inverse.",
            ]
            : [
                SensTri::Decroissant->value => $debut.'de la plus grande '.$nom.' à la plus petite.',
                SensTri::Croissant->value => $debut.'de la plus petite '.$nom.' à la plus grande.',
            ];
    }

    /**
     * RG-69, RG-110 : « Instrument » de A à Z, les autres colonnes de la plus grande valeur à la plus petite.
     */
    public function premierSens(): SensTri
    {
        return self::Instrument === $this ? SensTri::Croissant : SensTri::Decroissant;
    }
}
