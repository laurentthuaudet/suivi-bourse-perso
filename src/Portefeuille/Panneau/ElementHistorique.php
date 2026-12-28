<?php

declare(strict_types=1);

namespace App\Portefeuille\Panneau;

use App\Decimal\Decimal;
use App\Entity\ActionsRecues;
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
        public ?ActionsRecues $distribution = null,
    ) {
    }

    /**
     * Libellés et cases vides de RG-25 (voir CasesOperation).
     *
     * @param EffetApplique|null $effet        effet saisi de l'événement
     * @param Ligne|null         $ancienTitre  titre de l'opération quand ce n'est pas celui de la ligne (RG-230)
     * @param string             $complement   ce qui suit le libellé d'un événement (RG-242), vide dans le panneau d'un import
     * @param ActionsRecues|null $distribution actions reçues saisies sur l'événement
     */
    public static function depuisOperation(Operation $operation, ?EffetApplique $effet = null, ?Ligne $ancienTitre = null, string $complement = '', ?ActionsRecues $distribution = null): self
    {
        $cases = CasesOperation::de($operation->type, $operation->quantite(), $operation->cours(), $operation->deviseCours, $operation->montantEur());
        $libelle = TypeOperation::Division === $operation->type ? self::libelleDivision($operation->ratioDivision()) : $operation->type->libelle();

        return new self($operation->date, $libelle.$complement, $cases->quantite, $cases->cours, $cases->devise, $cases->montant, $operation, $effet, $ancienTitre, $distribution);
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

    /**
     * Un événement de titres qui accepte la saisie d'actions reçues (RG-252).
     */
    public function distribueDesActions(): bool
    {
        return $this->operation->type->distribueDesActions();
    }

    public function estEvenement(): bool
    {
        return FamilleOperation::EvenementDeTitres === $this->operation->type->famille();
    }

    public static function libelleDivision(?Number $ratio): string
    {
        return null === $ratio
            ? 'Division d\'actions (ratio à renseigner)'
            : \sprintf('Division d\'actions (ratio %s)', str_replace('.', ',', Decimal::compact($ratio)));
    }
}
