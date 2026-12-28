<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Decimal\Decimal;
use App\Entity\Ligne;
use App\Entity\Operation;
use App\Enum\FamilleOperation;
use App\Enum\TypeOperation;
use App\Portefeuille\Detention\EffetApplique;
use BcMath\Number;

/**
 * Une ligne de l'historique d'une ligne du portefeuille (RG-14, RG-25).
 */
final readonly class ElementHistorique
{
    public function __construct(
        public \DateTimeImmutable $date,
        public string $libelle,
        public ?Number $quantite,
        public ?Number $cours,
        public ?string $devise,
        public ?Number $montant,
        public Operation $operation,
        public ?EffetApplique $effet = null,
        public ?Ligne $ancienTitre = null,
    ) {
    }

    /**
     * Libellés et cases vides de RG-25 (voir CasesOperation).
     *
     * @param EffetApplique|null $effet       effet saisi de l'événement
     * @param Ligne|null         $ancienTitre titre de l'opération quand ce n'est pas celui de la ligne (RG-230)
     * @param string             $complement  ce qui suit le libellé d'un événement (RG-242), vide dans le panneau d'un import
     */
    public static function depuisOperation(Operation $operation, ?EffetApplique $effet = null, ?Ligne $ancienTitre = null, string $complement = ''): self
    {
        $cases = CasesOperation::de($operation->type, $operation->quantite(), $operation->cours(), $operation->deviseCours, $operation->montantEur());
        $libelle = TypeOperation::Division === $operation->type ? self::libelleDivision($operation->ratioDivision()) : $operation->type->libelle();

        return new self($operation->date, $libelle.$complement, $cases->quantite, $cases->cours, $cases->devise, $cases->montant, $operation, $effet, $ancienTitre);
    }

    /**
     * Une division d'actions propose la saisie de son ratio (RG-24).
     */
    public function estDivision(): bool
    {
        return TypeOperation::Division === $this->operation->type;
    }

    /**
     * Un événement de titres qui accepte la saisie d'un effet (RG-224).
     */
    public function accepteUnEffet(): bool
    {
        return $this->operation->type->accepteUnEffet();
    }

    public function estEvenement(): bool
    {
        return FamilleOperation::EvenementDeTitres === $this->operation->type->famille();
    }

    /**
     * @param string|null $instrument nom de l'instrument, quand le libellé doit le nommer (frise du portefeuille, RG-199)
     */
    public static function libelleDivision(?Number $ratio, ?string $instrument = null): string
    {
        $de = null === $instrument ? '' : ' de '.$instrument;

        return null === $ratio
            ? \sprintf('Division d\'actions%s (ratio à renseigner)', $de)
            : \sprintf('Division d\'actions%s (ratio %s)', $de, str_replace('.', ',', Decimal::compact($ratio)));
    }
}
