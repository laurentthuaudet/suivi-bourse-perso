<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Type d'une opération ; sa valeur tient dans les 20 caractères de la colonne `type`.
 */
enum TypeOperation: string
{
    case Achat = 'achat';
    case Vente = 'vente';
    case TransfertEntrant = 'transfert_entrant';
    case Dividende = 'dividende';
    case ReinvestissementDividendes = 'reinvestissement';
    case DividendeOptionnel = 'dividende_optionnel';
    case ContrePassationDividende = 'dividende_annule';
    case RemboursementPrime = 'prime_remboursee';
    case RemboursementCapital = 'capital_rembourse';
    case Division = 'division';
    case Fusion = 'fusion';
    case Regroupement = 'regroupement';
    case Scission = 'scission';
    case ContrePassationScission = 'scission_annulee';
    case ActionsGratuites = 'actions_gratuites';
    case Change = 'change';
    case PlaceBoursiere = 'place_boursiere';

    /**
     * Libellé de l'opération partout où elle est nommée (RG-25, RG-221), hors division dont le libellé dépend du ratio.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Achat => 'Achat',
            self::Vente => 'Vente',
            self::TransfertEntrant => 'Transfert entrant',
            self::Dividende => 'Dividende',
            self::ReinvestissementDividendes => 'Réinvestissement de dividendes',
            self::DividendeOptionnel => 'Dividende optionnel',
            self::ContrePassationDividende => 'Dividende en espèces - Contre-passation',
            self::RemboursementPrime => 'Remboursement de prime d\'émission',
            self::RemboursementCapital => 'Remboursement de capital',
            self::Division => 'Division d\'actions',
            self::Fusion => 'Fusion',
            self::Regroupement => 'Regroupement d\'actions',
            self::Scission => 'Scission ou distribution de BSA',
            self::ContrePassationScission => 'Scission ou distribution de BSA - Contre-passation',
            self::ActionsGratuites => 'Émission d\'actions gratuites',
            self::Change => 'Change',
            self::PlaceBoursiere => 'Place boursière',
        };
    }

    public function famille(): FamilleOperation
    {
        return match ($this) {
            self::Achat, self::TransfertEntrant => FamilleOperation::Acquisition,
            self::Vente => FamilleOperation::Vente,
            self::Dividende, self::ReinvestissementDividendes, self::DividendeOptionnel, self::ContrePassationDividende,
            self::RemboursementPrime, self::RemboursementCapital => FamilleOperation::SommePercue,
            self::Division => FamilleOperation::Division,
            self::Fusion, self::Regroupement, self::Scission, self::ContrePassationScission, self::ActionsGratuites,
            self::Change, self::PlaceBoursiere => FamilleOperation::EvenementDeTitres,
        };
    }

    /**
     * Événement dont l'utilisateur peut saisir l'effet (RG-224) ; les scissions et les émissions d'actions gratuites n'en ont pas.
     */
    public function accepteUnEffet(): bool
    {
        return match ($this) {
            self::Fusion, self::Regroupement, self::Change, self::PlaceBoursiere => true,
            default => false,
        };
    }

    /**
     * Événement sur lequel l'utilisateur saisit les actions reçues d'un titre (RG-252, RG-266).
     */
    public function distribueDesActions(): bool
    {
        return self::Scission === $this || self::ActionsGratuites === $this;
    }

    /**
     * Le titre reçu se choisit (RG-253) ; sinon c'est celui de l'événement (RG-266).
     */
    public function titreRecuAuChoix(): bool
    {
        return self::Scission === $this;
    }

    /**
     * Types lus dans un export « Opérations sur titres » (RG-04).
     *
     * @return list<self>
     */
    public static function surTitres(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $type): bool => match ($type->famille()) {
            FamilleOperation::SommePercue, FamilleOperation::Division, FamilleOperation::EvenementDeTitres => true,
            FamilleOperation::Acquisition, FamilleOperation::Vente => false,
        }));
    }
}
