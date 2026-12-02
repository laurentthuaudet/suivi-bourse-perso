<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeOperation: string
{
    case Achat = 'achat';
    case Vente = 'vente';
    case TransfertEntrant = 'transfert_entrant';
    case Dividende = 'dividende';
    case Division = 'division';

    /**
     * Libellé de l'historique (RG-25), hors division dont le libellé dépend du ratio.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Achat => 'Achat',
            self::Vente => 'Vente',
            self::TransfertEntrant => 'Transfert entrant',
            self::Dividende => 'Dividende',
            self::Division => 'Division d\'actions',
        };
    }

    /**
     * Une division d'actions n'est pas un flux d'argent (RG-06).
     */
    public function estUnFlux(): bool
    {
        return self::Division !== $this;
    }
}
