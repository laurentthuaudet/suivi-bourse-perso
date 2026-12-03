<?php

declare(strict_types=1);

namespace App\Import;

use App\Enum\TypeOperation;
use BcMath\Number;

/**
 * Une opération lue et validée dans un export du courtier, pas encore enregistrée.
 */
final readonly class OperationLue
{
    public function __construct(
        public int $ligneFichier,
        public TypeOperation $type,
        public \DateTimeImmutable $date,
        public string $isin,
        public string $instrument,
        public ?string $symbole,
        public ?string $idCourtier,
        public ?Number $quantite,
        public ?Number $cours,
        public ?string $deviseCours,
        public ?Number $montantEur,
        public ?Number $tauxChange = null,
    ) {
    }

    /**
     * Montant calculé d'un transfert entrant et taux de change appliqué (RG-07).
     */
    public function avecMontant(Number $montantEur, ?Number $tauxChange): self
    {
        return clone ($this, ['montantEur' => $montantEur, 'tauxChange' => $tauxChange]);
    }

    /**
     * Clé de reconnaissance d'une opération sur titres déjà importée : date, ISIN, événement, montant (RG-04).
     */
    public function cleOperationSurTitres(): string
    {
        return self::cle($this->date->format('Y-m-d'), $this->isin, $this->type, $this->montantEur?->value);
    }

    /**
     * @param string              $date    jour au format AAAA-MM-JJ
     * @param numeric-string|null $montant montant en euros, arrondi au centime pour la comparaison
     */
    public static function cle(string $date, string $isin, TypeOperation $type, ?string $montant): string
    {
        return implode('|', [$date, $isin, $type->value, null === $montant ? '' : new Number($montant)->round(2)->value]);
    }
}
